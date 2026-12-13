<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    protected $guarded = [];

    protected $casts = [
        'credentials' => 'encrypted:array',
        'is_enabled' => 'boolean',
    ];

    /** Credential fields each gateway needs from the client. */
    public const FIELDS = [
        'bkash' => ['app_key', 'app_secret', 'username', 'password'],
        'nagad' => ['merchant_id', 'merchant_number', 'nagad_public_key', 'merchant_private_key'],
        'sslcommerz' => ['store_id', 'store_password'], // Rocket runs through SSLCommerz
        'rocket' => [],
        'manual' => ['number', 'instructions'],
        'cod' => [],
    ];

    /** Gateways that need no credentials to appear at checkout. */
    public const NO_CREDENTIALS = ['cod', 'manual', 'rocket'];

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function fields(): array
    {
        return self::FIELDS[$this->type] ?? [];
    }

    /** A gateway shows at checkout only when it is on and has its credentials. */
    public function isUsable(): bool
    {
        if (! $this->is_enabled) {
            return false;
        }
        if ($this->type === 'rocket') {
            // Rocket is served by the SSLCommerz merchant account.
            return (bool) optional(static::where('type', 'sslcommerz')->first())->isConfigured();
        }
        if ($this->type === 'cod') {
            return true;
        }
        if ($this->type === 'manual') {
            return filled($this->credentials['number'] ?? null);
        }

        return $this->isConfigured();
    }

    public function isConfigured(): bool
    {
        $creds = $this->credentials ?? [];
        foreach ($this->fields() as $field) {
            if (blank($creds[$field] ?? null)) {
                return false;
            }
        }

        return $this->fields() !== [];
    }
}
