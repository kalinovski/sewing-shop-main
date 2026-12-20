<?php

namespace App\Payments;

use App\Models\Order;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pretend payment for development: a page with "Pay" and "Cancel" buttons.
 * Never available in production.
 */
class TestGateway implements PaymentGateway, RefundsPayments
{
    public function key(): string
    {
        return 'test';
    }

    /** Pretend refund: succeeds at once; config shop.payments.test_refund_fails=true simulates a failure. */
    public function refund(Order $order, float $amount, string $key): string
    {
        if (config('shop.payments.test_refund_fails')) {
            throw new \RuntimeException('Test refund failed (simulated).');
        }

        return 'test-refund-'.substr($key, 0, 12);
    }

    public function start(Order $order): Response
    {
        return redirect()->route('payments.test.show', $order);
    }
}
