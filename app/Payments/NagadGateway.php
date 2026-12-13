<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\PaymentGateway;
use Illuminate\Http\Request;

/**
 * Nagad checkout.
 * Credentials: merchant_id, merchant_number, nagad_public_key, merchant_private_key.
 *
 * TODO (needs sandbox credentials): initialize + complete checkout, verify the
 * payment reference on callback, compare amount, then transitionTo('paid').
 * If the server is outside Bangladesh, Nagad must whitelist the server IP and
 * the callback URL.
 */
class NagadGateway implements Gateway
{
    public function __construct(protected PaymentGateway $config)
    {
    }

    public function initiate(Order $order): string
    {
        throw new NotImplementedYet('Nagad integration is waiting for sandbox credentials.');
    }

    public function handleCallback(Request $request): ?Order
    {
        throw new NotImplementedYet('Nagad integration is waiting for sandbox credentials.');
    }
}
