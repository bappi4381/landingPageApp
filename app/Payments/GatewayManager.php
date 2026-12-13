<?php

namespace App\Payments;

use App\Models\PaymentGateway;
use InvalidArgumentException;

class GatewayManager
{
    /** Online gateways with a driver. Rocket uses the SSLCommerz driver. */
    protected array $drivers = [
        'bkash' => BkashGateway::class,
        'nagad' => NagadGateway::class,
        'sslcommerz' => SslCommerzGateway::class,
        'rocket' => SslCommerzGateway::class,
    ];

    public function isOnline(string $type): bool
    {
        return isset($this->drivers[$type]);
    }

    public function driver(string $type): Gateway
    {
        if (! $this->isOnline($type)) {
            throw new InvalidArgumentException("No online driver for [$type].");
        }

        // Rocket borrows the SSLCommerz credentials.
        $config = PaymentGateway::where('type', $type === 'rocket' ? 'sslcommerz' : $type)->firstOrFail();

        return new $this->drivers[$type]($config);
    }
}
