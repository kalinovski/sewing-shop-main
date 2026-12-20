<?php

namespace App\Payments;

use App\Models\Order;
use Symfony\Component\HttpFoundation\Response;

/**
 * A way to take payment for an order. start() sends the customer to the payment page;
 * the gateway then calls OrderPayments::markPaid() when the money has arrived
 * (from its return URL or, for real providers, its webhook).
 */
interface PaymentGateway
{
    public function key(): string;

    public function start(Order $order): Response;
}
