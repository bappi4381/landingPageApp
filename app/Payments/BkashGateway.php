<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;

/**
 * bKash tokenized checkout.
 * Credentials: $config->credentials = app_key, app_secret, username, password.
 * $config->mode: sandbox | live.
 *
 * TODO (needs sandbox credentials from the client):
 *  1. grant token  2. create payment (amount, order number as merchantInvoiceNumber)
 *  3. return bkashURL  4. on callback: execute payment, then QUERY the payment
 *  and compare trxID + amount before calling $order->transitionTo('paid').
 */
class BkashGateway implements Gateway
{
    public function __construct(protected PaymentGateway $config)
    {
    }

    public function initiate(Order $order): string
    {
        throw new NotImplementedYet('bKash integration is waiting for sandbox credentials.');
    }

    public function handleCallback(Request $request): ?Order
    {
        throw new NotImplementedYet('bKash integration is waiting for sandbox credentials.');
    }
}
