<?php

namespace App\Services\Orders;

use App\Models\DownloadEvent;
use App\Models\Order;
use App\Models\OrderClaim;
use App\Models\OrderItem;
use App\Models\User;
use App\Notifications\ClaimReceived;
use App\Notifications\RefundIssued;
use App\Payments\OrderPayments;
use App\Services\GiftCards;
use App\Support\Locales;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Withdrawals and problem reports.
 *
 * A pattern line whose files were never downloaded is withdrawn automatically: its files stop
 * being handed out at once (old links too), and what was paid for that line alone (after the
 * gift card share) goes back to the original payment method. Anything else — a line already
 * downloaded, a doubtful transfer, a provider that cannot refund by itself, a failed refund —
 * goes to the manager for review. The customer gets a copy of every notice straight away.
 */
class Withdrawals
{
    /** A transfer that began this recently and sent nothing yet may still be starting. */
    private const IN_FLIGHT_SECONDS = 120;

    public function __construct(private readonly GiftCards $giftCards) {}

    /** Can this line be withdrawn automatically right now? */
    public function autoEligible(OrderItem $item): bool
    {
        return $item->order->isPaid() && $item->isActive() && ! $this->transferStarted($item);
    }

    /** Content sent, or a transfer just begun (treated as doubtful, so never auto-refunded). */
    public function transferStarted(OrderItem $item): bool
    {
        return DownloadEvent::query()->where('order_item_id', $item->id)
            ->where(fn ($q) => $q->where('bytes_sent', '>', 0)->orWhere('started_at', '>', now()->subSeconds(self::IN_FLIGHT_SECONDS)))
            ->exists();
    }

    /**
     * Records a withdrawal notice or problem report, sends its copy, and processes what can be.
     *
     * @param  Collection<int, OrderItem>  $items
     */
    public function submit(string $kind, ?Order $order, Collection $items, string $name, string $email, ?string $details, ?string $reason, ?User $user, ?string $ip): OrderClaim
    {
        $claim = OrderClaim::query()->create([
            'order_id' => $order?->id,
            'user_id' => $user?->id,
            'kind' => $kind,
            'status' => $kind === OrderClaim::WITHDRAWAL && $order ? OrderClaim::RECEIVED : OrderClaim::UNDER_REVIEW,
            'name' => $name,
            'email' => $email,
            'order_number' => $order?->number,
            'item_ids' => $items->pluck('id')->values()->all(),
            'amount' => $items->sum(fn (OrderItem $i) => $i->chargedTotal()),
            'reason' => $reason,
            'details' => $details,
            'locale' => app()->getLocale(),
            'received_at' => now(),
            'ip' => $ip,
        ]);
        $claim->log('received', $order ? null : 'Order not matched: check by hand');

        $this->sendReceipt($claim);

        if ($kind === OrderClaim::WITHDRAWAL && $order && $items->isNotEmpty()) {
            $this->process($claim);
        }

        return $claim->refresh();
    }

    public function sendReceipt(OrderClaim $claim): void
    {
        try {
            Notification::route('mail', $claim->email)
                ->notify((new ClaimReceived($claim))->locale(Locales::valid($claim->locale)));
            $claim->forceFill(['receipt_sent_at' => now()])->save();
            $claim->log('receipt_sent');
        } catch (Throwable $e) {
            Log::warning('Claim receipt not sent', ['claim' => $claim->id, 'error' => $e->getMessage()]);
            $claim->log('receipt_failed', $e->getMessage());
        }
    }

    /** Pauses and refunds the lines of a withdrawal that qualify. Safe to call again (the refund happens once). */
    public function process(OrderClaim $claim): void
    {
        $lock = Cache::lock('order-claim:'.$claim->id, 60);
        if (! $lock->get()) {
            return;
        }

        try {
            $order = $claim->order;
            $eligible = collect();
            $review = collect();

            foreach ((array) $claim->item_ids as $id) {
                // Under the same lock as the download start, so the two cannot overlap.
                DB::transaction(function () use ($id, $order, $eligible, $review) {
                    $item = OrderItem::query()->lockForUpdate()->find($id);
                    if (! $item || $item->order_id !== $order->id || $item->status === OrderItem::REFUNDED) {
                        return;
                    }
                    $item->setRelation('order', $order);
                    if ($item->status === OrderItem::WITHDRAWING || $this->autoEligible($item)) {
                        $item->forceFill(['status' => OrderItem::WITHDRAWING])->save();
                        $eligible->push($item);
                    } else {
                        $review->push($item);
                    }
                });
            }

            if ($review->isNotEmpty()) {
                $claim->log('needs_review', 'Downloaded or in progress: '.$review->pluck('product_name')->implode(', '));
            }
            if ($eligible->isNotEmpty()) {
                $claim->log('access_paused', $eligible->pluck('product_name')->implode(', '));
                $this->refund($claim, $eligible, $review->isEmpty());
            } elseif ($review->isNotEmpty()) {
                $claim->forceFill(['status' => OrderClaim::UNDER_REVIEW])->save();
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Money back for paused lines: provider refund (once per claim) and the gift card share.
     *
     * @param  Collection<int, OrderItem>  $items
     */
    private function refund(OrderClaim $claim, Collection $items, bool $complete): void
    {
        $order = $claim->order;
        $money = round($items->sum(fn ($i) => (float) ($i->paid_amount ?? $i->price)), 2);
        $gift = round($items->sum(fn ($i) => (float) $i->gift_card_share), 2);

        if ($money > 0 && ! $claim->refund_reference) {
            $refunder = OrderPayments::refunder($order);
            if (! $refunder) {
                $claim->forceFill(['status' => OrderClaim::UNDER_REVIEW])->save();
                $claim->log('manual_refund_needed', '$'.number_format($money, 2).' — the payment provider cannot refund automatically');

                return;
            }
            try {
                $reference = $refunder->refund($order, $money, 'claim-'.$claim->id);
                $claim->forceFill(['refund_reference' => $reference])->save();
                $claim->log('refund_sent', '$'.number_format($money, 2).' · '.$reference);
            } catch (Throwable $e) {
                $claim->forceFill(['status' => OrderClaim::REFUND_FAILED])->save();
                $claim->log('refund_failed', $e->getMessage());

                return;
            }
        }

        $this->finish($claim, $items, $gift, $complete, automatic: true);
    }

    /** The manager refunded by hand (or confirmed the provider's refund). */
    public function confirmManualRefund(OrderClaim $claim, ?string $reference, string $by): void
    {
        $items = OrderItem::query()->whereIn('id', (array) $claim->item_ids)->where('status', OrderItem::WITHDRAWING)->get();
        $claim->forceFill(['refund_reference' => $reference ?: ($claim->refund_reference ?? 'manual')])->save();
        $claim->log('refund_confirmed', $reference, $by);
        $gift = round($items->sum(fn ($i) => (float) $i->gift_card_share), 2);
        $this->finish($claim, $items, $gift, true, automatic: false);
    }

    /** Lines refunded: access to those lines only stays closed, the customer is told. */
    private function finish(OrderClaim $claim, Collection $items, float $gift, bool $complete, bool $automatic): void
    {
        $order = $claim->order;

        if ($gift > 0) {
            $this->giftCards->refundShare($order, $gift, 'Withdrawal: order '.$order->number);
            $claim->log('gift_card_credited', '$'.number_format($gift, 2));
        }

        OrderItem::query()->whereIn('id', $items->pluck('id'))->update(['status' => OrderItem::REFUNDED, 'refunded_at' => now()]);

        if ($order->items()->where('status', '!=', OrderItem::REFUNDED)->doesntExist()) {
            $order->forceFill(['status' => Order::REFUNDED])->save();
        }
        // Покупатели: the refund comes off the buyer's totals.
        rescue(fn () => app(\App\Services\Customers::class)->syncSiteOrder($order->refresh()));

        $claim->forceFill([
            'status' => $complete ? OrderClaim::REFUNDED : OrderClaim::UNDER_REVIEW,
            'automatic' => $automatic && $complete,
        ])->save();
        $claim->log('refunded', $items->pluck('product_name')->implode(', '));

        {
            try {
                Notification::route('mail', $claim->email)
                    ->notify((new RefundIssued($claim, $items, round($items->sum(fn ($i) => $i->chargedTotal()), 2)))->locale(Locales::valid($claim->locale)));
            } catch (Throwable $e) {
                $claim->log('refund_email_failed', $e->getMessage());
            }
        }
    }
}
