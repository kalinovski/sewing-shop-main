<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Payments\OrderPayments;
use App\Services\Cart;
use App\Services\GiftCards;
use App\Services\Legal\CheckoutConsents;
use App\Services\Legal\LegalData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Checkout needs an account, so the patterns are always waiting in "My patterns". */
class CheckoutController extends Controller
{
    public function __construct(private readonly GiftCards $giftCards) {}

    public function show(Request $request): View|RedirectResponse
    {
        $cart = Cart::current();
        $products = $cart->products();

        if ($products->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $user = $request->user();
        $owned = $user->ownedProductIds();
        $toBuy = $products->reject(fn ($p) => in_array($p->id, $owned, true));
        $total = $cart->total($toBuy);
        $gift = $this->giftCards->quote($total);
        $dueLabel = '$'.number_format(max(0, $gift['due']), 2).' USD';

        return view('checkout.show', [
            'activeNav' => null,
            'products' => $products,
            'owned' => $owned,
            'total' => $total,
            'gift' => $gift,
            'paymentsReady' => OrderPayments::enabled(),
            'legalReady' => LegalData::ready(),
            'consentLanguages' => CheckoutConsents::languages(),
            'consentTexts' => collect(CheckoutConsents::languages())->keys()
                ->mapWithKeys(fn ($l) => [$l => CheckoutConsents::texts($l, $user, $dueLabel)])->all(),
            'fingerprint' => CheckoutConsents::fingerprint($user, $toBuy),
        ]);
    }

    public function place(Request $request): Response
    {
        $user = $request->user();
        $owned = $user->ownedProductIds();
        $products = Cart::current()->products()->reject(fn ($p) => in_array($p->id, $owned, true));

        if ($products->isEmpty()) {
            return redirect()->route('cart.index')->with('cart_status', __('You already own everything in your cart.'));
        }

        // No sale without published terms and seller details.
        if (! LegalData::ready()) {
            return redirect()->route('checkout.show')->with('status', __('Checkout is not open yet. Please try again later.'));
        }

        // Both consents are required, each on its own, checked here (not only in the browser).
        $lang = array_key_exists((string) $request->input('consent_locale'), CheckoutConsents::languages())
            ? (string) $request->input('consent_locale') : app()->getLocale();
        $errors = CheckoutConsents::texts($lang, $user, '');
        $request->validate([
            'privacy_consent' => ['accepted'],
            'digital_consent' => ['accepted'],
        ], [
            'privacy_consent.accepted' => html_entity_decode($errors['error_privacy'], ENT_QUOTES),
            'digital_consent.accepted' => html_entity_decode($errors['error_digital'], ENT_QUOTES),
        ]);

        // Name, lines, prices or the documents changed since the boxes were ticked: ask again.
        if (! hash_equals(CheckoutConsents::fingerprint($user, $products), (string) $request->input('fingerprint'))) {
            return redirect()->route('checkout.show')->with('status', __('Your order or our terms have changed. Please check the order and confirm again.'));
        }

        $total = round((float) $products->sum(fn ($p) => (float) $p->price), 2);
        $quote = $this->giftCards->quote($total);

        // Without a payment provider only an order fully covered by a gift card can go through.
        if ($quote['due'] > 0 && ! OrderPayments::enabled()) {
            return redirect()->route('checkout.show')->with('status', __('Online payment is coming soon. For now please buy on Etsy.'));
        }

        // An earlier unfinished order would still be holding gift card money: let it go first.
        $user->orders()->where('status', Order::PENDING)->get()->each(fn (Order $o) => OrderPayments::cancel($o));

        $gateway = $quote['due'] > 0 ? OrderPayments::gateway() : null;
        $card = $quote['problem'] ? null : $quote['card'];

        $order = DB::transaction(function () use ($user, $products, $gateway, $total, $card) {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'kind' => Order::KIND_PATTERNS,
                'email' => $user->email,
                'name' => $user->name,
                'status' => Order::PENDING,
                'currency' => 'USD',
                'subtotal' => $total,
                'total' => $total,
                'payment_provider' => $gateway?->key() ?? 'gift_card',
            ]);

            foreach ($products as $product) {
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->displayName(),
                    'price' => $product->price,
                ]);
            }

            if ($card) {
                $held = $this->giftCards->hold($card, $order, $total);
                if ($held > 0) {
                    $order->update([
                        'gift_card_id' => $card->id,
                        'gift_card_amount' => $held,
                        'total' => round($total - $held, 2),
                    ]);
                }
            }

            $this->splitPayment($order->fresh('items'));

            return $order;
        });

        CheckoutConsents::record($order, $request, $user, $lang, '$'.number_format((float) $order->total, 2).' USD');

        // Paid in full by the gift card: nothing to charge.
        if ((float) $order->total <= 0) {
            OrderPayments::markPaid($order, 'gift-card');
            $this->giftCards->forget();

            return redirect()->route('account.order', $order)->with('thanks', true);
        }

        // The card's balance changed meanwhile and no longer covers what we promised: still fine,
        // the customer pays the rest — but a missing provider means we must stop here.
        if (! $gateway) {
            OrderPayments::cancel($order);

            return redirect()->route('checkout.show')->with('status', __('The gift card balance has changed. Please check the total and try again.'));
        }

        return $gateway->start($order);
    }

    /**
     * What each line really costs the customer: money and gift card share, split by price,
     * so a withdrawn line is refunded exactly what was paid for it (the last line takes the rounding).
     */
    private function splitPayment(Order $order): void
    {
        $subtotal = (float) $order->subtotal;
        $giftLeft = (float) $order->gift_card_amount;
        $moneyLeft = (float) $order->total;
        $items = $order->items->values();

        foreach ($items as $i => $item) {
            $last = $i === $items->count() - 1;
            $share = $last ? $giftLeft : ($subtotal > 0 ? round((float) $order->gift_card_amount * (float) $item->price / $subtotal, 2) : 0);
            $paid = $last ? $moneyLeft : round((float) $item->price - $share, 2);
            $giftLeft = round($giftLeft - $share, 2);
            $moneyLeft = round($moneyLeft - $paid, 2);
            $item->forceFill(['gift_card_share' => $share, 'paid_amount' => $paid, 'status' => OrderItem::ACTIVE])->save();
        }
    }
}
