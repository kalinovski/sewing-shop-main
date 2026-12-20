<?php

namespace App\Services;

use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Models\Order;
use App\Notifications\GiftCardDelivery;
use App\Support\Locales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Gift cards: issuing, looking up a typed code, and moving balances.
 *
 * Money from a card is held as soon as an order is placed (so two tabs can't spend
 * it twice) and given back if that order is cancelled or never paid.
 */
class GiftCards
{
    /** No 0/O, 1/I/L: easy to read aloud and type from a printed card. */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const SESSION_KEY = 'gift_card_code';

    public function newCode(): string
    {
        do {
            $raw = '';
            for ($i = 0; $i < 16; $i++) {
                $raw .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = implode('-', str_split($raw, 4));
        } while (GiftCard::query()->where('code', $code)->exists());

        return $code;
    }

    /** "abcd efgh ijkl mnop" or without dashes → "ABCD-EFGH-IJKL-MNOP". */
    public function normalize(string $input): ?string
    {
        $raw = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');

        return strlen($raw) === 16 ? implode('-', str_split($raw, 4)) : null;
    }

    public function find(string $input): ?GiftCard
    {
        $code = $this->normalize($input);

        return $code ? GiftCard::query()->where('code', $code)->first() : null;
    }

    /** A gift card bought on the site: waits for the payment of its order. */
    public function createForOrder(Order $order, float $amount, array $details): GiftCard
    {
        return GiftCard::query()->create([
            'code' => $this->newCode(),
            'initial_amount' => $amount,
            'balance' => $amount,
            'status' => GiftCard::PENDING,
            'order_id' => $order->id,
            'purchaser_id' => $order->user_id,
            'recipient_name' => $details['recipient_name'] ?? null,
            'recipient_email' => Str::lower($details['recipient_email']),
            'sender_name' => $details['sender_name'] ?? null,
            'message' => $details['message'] ?? null,
            'expires_at' => $this->expiry(),
            // The letter goes out in the language the card was bought in.
            'locale' => app()->getLocale(),
        ]);
    }

    /** Issued by hand in the manager (a present, an apology…): active at once. */
    public function issue(float $amount, array $details, bool $send): GiftCard
    {
        $card = GiftCard::query()->create([
            'code' => $this->newCode(),
            'initial_amount' => $amount,
            'balance' => $amount,
            'status' => GiftCard::ACTIVE,
            'recipient_name' => $details['recipient_name'] ?? null,
            'recipient_email' => Str::lower($details['recipient_email']),
            'sender_name' => $details['sender_name'] ?? null,
            'message' => $details['message'] ?? null,
            'expires_at' => $this->expiry(),
        ]);

        if ($send) {
            $this->deliver($card);
        }

        return $card;
    }

    /** Called when a gift card order is paid. */
    public function activateForOrder(Order $order): void
    {
        foreach ($order->purchasedGiftCards()->where('status', GiftCard::PENDING)->get() as $card) {
            $card->update(['status' => GiftCard::ACTIVE]);
            $this->deliver($card);
        }
    }

    public function deliver(GiftCard $card): void
    {
        Notification::route('mail', $card->recipient_email)
            ->notify((new GiftCardDelivery($card))->locale(Locales::valid($card->locale)));
        $card->forceFill(['delivered_at' => now()])->save();
    }

    /**
     * Take up to $wanted from the card for this order. Must run inside the order's
     * DB transaction. Returns the amount actually taken.
     */
    public function hold(GiftCard $card, Order $order, float $wanted): float
    {
        $card = GiftCard::query()->lockForUpdate()->findOrFail($card->id);
        if (! $card->isUsable()) {
            return 0.0;
        }

        $amount = round(min((float) $card->balance, $wanted), 2);
        if ($amount <= 0) {
            return 0.0;
        }

        $card->balance = round((float) $card->balance - $amount, 2);
        $card->save();

        GiftCardTransaction::query()->create([
            'gift_card_id' => $card->id,
            'order_id' => $order->id,
            'amount' => $amount,
            'note' => 'Order '.$order->number,
        ]);

        return $amount;
    }

    /** Give back whatever this order took from a card (cancelled / never paid). Safe to repeat. */
    public function release(Order $order): void
    {
        if (! $order->gift_card_id || (float) $order->gift_card_amount <= 0) {
            return;
        }

        DB::transaction(function () use ($order) {
            $card = GiftCard::query()->lockForUpdate()->find($order->gift_card_id);
            $net = (float) GiftCardTransaction::query()
                ->where('gift_card_id', $order->gift_card_id)
                ->where('order_id', $order->id)
                ->sum('amount');

            if (! $card || $net <= 0) {
                return;
            }

            $card->balance = round((float) $card->balance + $net, 2);
            $card->save();

            GiftCardTransaction::query()->create([
                'gift_card_id' => $card->id,
                'order_id' => $order->id,
                'amount' => -$net,
                'note' => 'Returned: order '.$order->number.' was not paid',
            ]);
        });
    }

    /** Puts the gift card share of a withdrawn order line back on the card. */
    public function refundShare(Order $order, float $amount, string $note): void
    {
        if (! $order->gift_card_id || $amount <= 0) {
            return;
        }

        DB::transaction(function () use ($order, $amount, $note) {
            $card = GiftCard::query()->lockForUpdate()->find($order->gift_card_id);
            if (! $card) {
                return;
            }
            $card->balance = round((float) $card->balance + $amount, 2);
            $card->save();

            GiftCardTransaction::query()->create([
                'gift_card_id' => $card->id,
                'order_id' => $order->id,
                'amount' => -round($amount, 2),
                'note' => $note,
            ]);
        });
    }

    // ---- the code typed in the cart (kept in the session) ----

    public function sessionCard(): ?GiftCard
    {
        $code = session(self::SESSION_KEY);

        return $code ? GiftCard::query()->where('code', $code)->first() : null;
    }

    public function remember(GiftCard $card): void
    {
        session()->put(self::SESSION_KEY, $card->code);
    }

    public function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * How a card in the session affects a cart total.
     *
     * @return array{card: ?GiftCard, applied: float, due: float, problem: ?string}
     */
    public function quote(float $total): array
    {
        $card = $this->sessionCard();
        if (! $card) {
            return ['card' => null, 'applied' => 0.0, 'due' => $total, 'problem' => null];
        }

        if ($problem = $card->problem()) {
            return ['card' => $card, 'applied' => 0.0, 'due' => $total, 'problem' => $problem];
        }

        $applied = round(min((float) $card->balance, $total), 2);

        return ['card' => $card, 'applied' => $applied, 'due' => round($total - $applied, 2), 'problem' => null];
    }

    private function expiry(): ?\Illuminate\Support\Carbon
    {
        $months = config('shop.gift_cards.expire_months');

        return $months ? now()->addMonths($months)->endOfDay() : null;
    }
}
