<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderClaim;
use App\Models\OrderItem;
use App\Notifications\ClaimReceived;
use App\Services\Orders\Withdrawals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Online withdrawal and problem reports, for signed-in customers and guests alike:
 * 1) name, order number and email (prefilled from the order page), 2) the lines and the amount
 * to confirm, 3) a copy of the notice by email at once. The reason is optional.
 */
class WithdrawalController extends Controller
{
    private const SESSION = 'withdrawal';

    public function __construct(private readonly Withdrawals $withdrawals) {}

    public function start(Request $request): View|RedirectResponse
    {
        $kind = $request->query('kind') === 'problem' ? OrderClaim::PROBLEM : OrderClaim::WITHDRAWAL;
        $user = $request->user();
        $order = $request->query('order') ? Order::query()->where('number', $request->query('order'))->first() : null;

        // From the customer's own order: straight to the confirmation of that line.
        if ($user && $order && $order->user_id === $user->id && $order->isPaid()) {
            $request->session()->put(self::SESSION, [
                'kind' => $kind,
                'order_id' => $order->id,
                'name' => $user->name,
                'email' => $user->email,
                'items' => array_filter([(int) $request->query('item')]),
            ]);

            return redirect()->route('withdrawal.confirm');
        }

        return view('withdrawal.start', [
            'activeNav' => null,
            'kind' => $kind,
            'prefill' => ['name' => $user?->name, 'email' => $user?->email, 'order' => $request->query('order')],
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in([OrderClaim::WITHDRAWAL, OrderClaim::PROBLEM])],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'order' => ['nullable', 'string', 'max:40'],
            'reason' => ['nullable', Rule::in(array_keys(ClaimReceived::reasons()))],
            'details' => ['nullable', 'string', 'max:3000'],
        ]);
        $email = Str::lower($data['email']);
        $number = Str::upper(trim((string) ($data['order'] ?? '')));

        // The order must match the email it was bought with; otherwise the notice is still taken and checked by hand.
        $order = $number !== ''
            ? Order::query()->where('number', $number)->whereRaw('LOWER(email) = ?', [$email])->whereIn('status', [Order::PAID, Order::REFUNDED])->first()
            : null;

        if (! $order) {
            $claim = $this->withdrawals->submit($data['kind'], null, collect(), $data['name'], $email,
                trim(($number !== '' ? __('Order number given: :number', ['number' => $number])."\n" : '').($data['details'] ?? '')) ?: null,
                $data['reason'] ?? null, $request->user(), $request->ip());

            return $this->done($request, $claim);
        }

        $request->session()->put(self::SESSION, [
            'kind' => $data['kind'],
            'order_id' => $order->id,
            'name' => $data['name'],
            'email' => $email,
            'reason' => $data['reason'] ?? null,
            'details' => $data['details'] ?? null,
            'items' => [],
        ]);

        return redirect()->route('withdrawal.confirm');
    }

    /** Step 2: choose the lines; the amount is shown before confirming. */
    public function confirm(Request $request): View|RedirectResponse
    {
        $state = $request->session()->get(self::SESSION);
        $order = $state ? Order::query()->with('items')->find($state['order_id']) : null;
        if (! $order) {
            return redirect()->route('withdrawal.start');
        }

        $lines = $order->items->where('status', '!=', OrderItem::REFUNDED)->values()->each(fn ($i) => $i->setRelation('order', $order));

        return view('withdrawal.confirm', [
            'activeNav' => null,
            'state' => $state,
            'order' => $order,
            'lines' => $lines,
            'eligible' => $lines->filter(fn ($i) => $this->withdrawals->autoEligible($i))->pluck('id')->all(),
            'reasons' => ClaimReceived::reasons(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $state = $request->session()->get(self::SESSION);
        $order = $state ? Order::query()->with('items')->find($state['order_id']) : null;
        if (! $order) {
            return redirect()->route('withdrawal.start');
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer'],
            'reason' => ['nullable', Rule::in(array_keys(ClaimReceived::reasons()))],
            'details' => ['nullable', 'string', 'max:3000'],
        ], ['items.required' => __('Please choose at least one pattern.')]);

        $items = $order->items->whereIn('id', $data['items'])->where('status', '!=', OrderItem::REFUNDED)->values();
        if ($items->isEmpty()) {
            return back()->withErrors(['items' => __('Please choose at least one pattern.')]);
        }

        $claim = $this->withdrawals->submit(
            $state['kind'], $order, $items, $state['name'], $state['email'],
            $data['details'] ?? ($state['details'] ?? null), $data['reason'] ?? ($state['reason'] ?? null),
            $request->user(), $request->ip(),
        );
        $request->session()->forget(self::SESSION);

        return $this->done($request, $claim);
    }

    public function received(Request $request): View|RedirectResponse
    {
        $claim = OrderClaim::query()->find($request->session()->get('withdrawal_claim'));
        if (! $claim) {
            return redirect()->route('withdrawal.start');
        }

        return view('withdrawal.received', ['activeNav' => null, 'claim' => $claim]);
    }

    private function done(Request $request, OrderClaim $claim): RedirectResponse
    {
        $request->session()->put('withdrawal_claim', $claim->id);

        return redirect()->route('withdrawal.received');
    }
}
