<?php

namespace App\Http\Controllers;

use App\Models\GiftCard;
use App\Models\Order;
use App\Payments\OrderPayments;
use App\Services\GiftCards;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Buying a gift card, checking its balance, and using one in the cart. */
class GiftCardController extends Controller
{
    public function __construct(private readonly GiftCards $giftCards) {}

    public function index(): View
    {
        return view('gift-cards.index', [
            'activeNav' => null,
            'amounts' => config('shop.gift_cards.amounts'),
            'min' => config('shop.gift_cards.min'),
            'max' => config('shop.gift_cards.max'),
            'paymentsReady' => OrderPayments::enabled(),
        ]);
    }

    /** "Sign in to buy": come back to the gift card page afterwards. */
    public function signIn(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('gift-cards.index');
        }
        session()->put('url.intended', route('gift-cards.index').'#buy');

        return redirect()->route($request->query('new') ? 'register' : 'login');
    }

    public function buy(Request $request): Response
    {
        $min = config('shop.gift_cards.min');
        $max = config('shop.gift_cards.max');

        $data = $request->validate([
            'amount' => ['required', 'string'],
            'custom_amount' => ['exclude_unless:amount,other', 'required', 'integer', "min:{$min}", "max:{$max}"],
            'send_to' => ['required', 'in:recipient,me'],
            'recipient_name' => ['nullable', 'string', 'max:100'],
            'recipient_email' => ['exclude_unless:send_to,recipient', 'required', 'email', 'max:255'],
            'sender_name' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:500'],
        ], [
            'custom_amount.required' => __('Please type the amount.'),
            'custom_amount.integer' => __('Please type a whole number of dollars, for example 30.'),
            'custom_amount.min' => __('The smallest gift card is :amount.', ['amount' => '$'.$min]),
            'custom_amount.max' => __('The largest gift card is :amount.', ['amount' => '$'.$max]),
            'recipient_email.required' => __('Please type the email of the person who gets the gift card.'),
            'recipient_email.email' => __('This does not look like an email address. Please check it.'),
            'message.max' => __('The message can be up to 500 characters.'),
        ]);

        $amount = $data['amount'] === 'other' ? (int) $data['custom_amount'] : (int) $data['amount'];
        if ($data['amount'] !== 'other' && ! in_array($amount, config('shop.gift_cards.amounts'), true)) {
            throw ValidationException::withMessages(['amount' => __('Please choose an amount.')]);
        }

        if (! OrderPayments::enabled()) {
            return back()->withInput()->with('status', __('Online payment is coming soon, so gift cards can not be bought just yet.'));
        }

        $user = $request->user();
        $toMe = $data['send_to'] === 'me';
        $details = [
            'recipient_name' => $toMe ? null : ($data['recipient_name'] ?? null),
            'recipient_email' => $toMe ? $user->email : $data['recipient_email'],
            'sender_name' => $data['sender_name'] ?? $user->name,
            'message' => $data['message'] ?? null,
        ];

        // An earlier unfinished order would still be holding gift card money: let it go.
        $user->orders()->where('status', Order::PENDING)->get()->each(fn (Order $o) => OrderPayments::cancel($o));

        $gateway = OrderPayments::gateway();

        $order = DB::transaction(function () use ($user, $amount, $details, $gateway, $toMe) {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'kind' => Order::KIND_GIFT_CARD,
                'email' => $user->email,
                'name' => $user->name,
                'status' => Order::PENDING,
                'currency' => 'USD',
                'subtotal' => $amount,
                'total' => $amount,
                'payment_provider' => $gateway->key(),
            ]);

            $order->items()->create([
                'product_id' => null,
                'product_name' => 'Gift card '.GiftCard::money($amount).' — '
                    .($toMe ? 'sent to you' : 'for '.($details['recipient_name'] ?: $details['recipient_email'])),
                'price' => $amount,
            ]);

            $this->giftCards->createForOrder($order, $amount, $details);

            return $order;
        });

        return $gateway->start($order);
    }

    public function balance(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:40']], ['code.required' => __('Please type the gift card code.')]);
        $card = $this->giftCards->find($request->input('code'));

        $to = redirect()->to(route('gift-cards.index').'#balance')->withInput();

        if (! $card || $card->status === GiftCard::PENDING) {
            return $to->withErrors(['code' => __('We could not find this code. Please check it — it looks like ABCD-EFGH-JKMN-PQRS.')], 'balance');
        }

        $text = $card->problem() ?? ($card->expires_at
            ? __('This gift card has :amount left and is valid until :date.', ['amount' => GiftCard::money($card->balance), 'date' => $card->expires_at->translatedFormat('j F Y')])
            : __('This gift card has :amount left.', ['amount' => GiftCard::money($card->balance)]));

        return $to->with('balance_status', $text);
    }

    public function apply(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:40']], ['code.required' => __('Please type the gift card code.')]);
        $card = $this->giftCards->find($request->input('code'));

        if (! $card || $card->status === GiftCard::PENDING) {
            return back()->withInput()->withErrors(['code' => __('We could not find this code. Please check it — it looks like ABCD-EFGH-JKMN-PQRS.')], 'giftcard');
        }
        if ($problem = $card->problem()) {
            return back()->withInput()->withErrors(['code' => $problem], 'giftcard');
        }

        $this->giftCards->remember($card);

        return back()->with('cart_status', __('Gift card added. It has :amount on it.', ['amount' => GiftCard::money($card->balance)]));
    }

    public function remove(): RedirectResponse
    {
        $this->giftCards->forget();

        return back()->with('cart_status', __('Gift card removed from this order. Its balance is kept.'));
    }
}
