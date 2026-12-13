<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;

/**
 * Common shape for every online payment gateway.
 *
 * initiate() starts the payment and returns the URL the customer is sent to.
 * handleCallback() is called from the gateway return/IPN route. It must verify
 * the transaction and amount SERVER-SIDE against the gateway API (never trust
 * the redirect), then call $order->transitionTo('paid') once.
 */
interface Gateway
{
    public function __construct(PaymentGateway $config);

    public function initiate(Order $order): string;

    public function handleCallback(Request $request): ?Order;
}
