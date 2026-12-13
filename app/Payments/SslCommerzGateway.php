<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;

/**
 * SSLCommerz hosted checkout. Also serves Rocket: pass the Rocket
 * (dbblmobilebanking) gateway key so only that option is shown.
 * Credentials: store_id, store_password.
 *
 * TODO (needs sandbox credentials): create session, redirect to GatewayPageURL,
 * on IPN/return call the validation API and compare amount + tran_id before
 * transitionTo('paid'). Confirm Rocket is active on the client's merchant account.
 */
class SslCommerzGateway implements Gateway
{
    public function __construct(protected PaymentGateway $config)
    {
    }

    public function initiate(Order $order): string
    {
        throw new NotImplementedYet('SSLCommerz integration is waiting for sandbox credentials.');
    }

    public function handleCallback(Request $request): ?Order
    {
        throw new NotImplementedYet('SSLCommerz integration is waiting for sandbox credentials.');
    }
}
