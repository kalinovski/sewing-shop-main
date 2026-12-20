<?php

namespace App\Payments;

use App\Models\Order;
use App\Services\Cart;
use App\Services\GiftCards;
use Illuminate\Support\Facades\DB;

class OrderPayments
{
    public static function gateway(): PaymentGateway
    {
        $driver = config('shop.payments.driver');

        return match (true) {
            $driver === 'test' && ! app()->isProduction() => new TestGateway,
            default => throw new \RuntimeException('No payment provider is set up (SHOP_PAYMENT_DRIVER).'),
        };
    }

    /** The provider that took this order's money, if it can refund by itself. */
    public static function refunder(Order $order): ?RefundsPayments
    {
        $gateway = rescue(fn () => self::gateway(), null, false);

        return $gateway instanceof RefundsPayments && $gateway->key() === $order->payment_provider ? $gateway : null;
    }

    public static function enabled(): bool
    {
        return rescue(fn () => (bool) self::gateway(), false, false);
    }

    /** Safe to call more than once (return page and webhook may both arrive). */
    public static function markPaid(Order $order, ?string $reference = null): Order
    {
        $justPaid = DB::transaction(function () use ($order, $reference) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($order->isPaid()) {
                return false;
            }

            $order->forceFill([
                'status' => Order::PAID,
                'paid_at' => now(),
                'payment_reference' => $reference ?? $order->payment_reference,
            ])->save();

            // Bought patterns leave the cart.
            if ($order->user) {
                $order->user->cartProducts()->detach($order->items()->pluck('product_id')->filter()->all());
            }

            return true;
        });

        $order->refresh();

        // Покупатели: a paid site order counts for its buyer right away.
        if ($justPaid) {
            rescue(fn () => app(\App\Services\Customers::class)->syncSiteOrder($order));
        }

        // A bought gift card goes live and is emailed only once the money is in.
        if ($justPaid && $order->isGiftCardPurchase()) {
            app(GiftCards::class)->activateForOrder($order);
        }

        // Patterns: the confirmation with the contract copy (only once; it can be sent again from the order).
        if ($justPaid && ! $order->isGiftCardPurchase()) {
            self::sendConfirmation($order);
        }

        return $order;
    }

    /** Emails the order confirmation with the contract copy; a failure is logged and can be retried. */
    public static function sendConfirmation(Order $order): bool
    {
        try {
            $notification = new \App\Notifications\OrderConfirmed($order);
            if ($order->user) {
                $order->user->notify($notification);
            } else {
                \Illuminate\Support\Facades\Notification::route('mail', $order->email)
                    ->notify($notification->locale(\App\Support\Locales::valid($order->consent_locale)));
            }
            $order->forceFill(['confirmation_sent_at' => now()])->save();

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Order confirmation not sent', ['order' => $order->id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /** Payment abandoned or cancelled: the order closes and any gift card money goes back. */
    public static function cancel(Order $order): void
    {
        $closed = DB::transaction(function () use ($order) {
            $fresh = Order::query()->lockForUpdate()->find($order->id);
            if (! $fresh || $fresh->status !== Order::PENDING) {
                return false;
            }
            $fresh->update(['status' => Order::CANCELLED]);

            return true;
        });

        if ($closed) {
            app(GiftCards::class)->release($order->refresh());
        }
    }
}
