<?php

namespace App\Payments;

use App\Models\Order;

/**
 * A payment provider that can return money (fully or for one order line) by itself.
 * Without it, withdrawals are accepted but the refund is a task for the shop manager.
 */
interface RefundsPayments
{
    /**
     * Returns $amount of the order's payment to the original payment method.
     * $key is the same for retries of one refund, so the provider pays out only once.
     *
     * @return string the provider's refund reference
     */
    public function refund(Order $order, float $amount, string $key): string;
}
