<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Payments\OrderPayments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Stand-in for a real payment page while developing. */
class TestPaymentController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $this->guard($request, $order);

        return view('checkout.test-pay', ['order' => $order->load('items')]);
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        $this->guard($request, $order);
        OrderPayments::markPaid($order, 'test-'.now()->format('YmdHis'));

        return redirect()->route('account.order', $order)->with('thanks', true);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->guard($request, $order);
        OrderPayments::cancel($order);

        if ($order->isGiftCardPurchase()) {
            return redirect()->route('gift-cards.index')->with('status', __('Payment was cancelled. No gift card was sent.'));
        }

        return redirect()->route('checkout.show')->with('status', __('Payment was cancelled. Your cart is still here.'));
    }

    private function guard(Request $request, Order $order): void
    {
        abort_if(app()->isProduction() || config('shop.payments.driver') !== 'test', 404);
        abort_unless($order->user_id === $request->user()->id && $order->payment_provider === 'test', 404);
    }
}
