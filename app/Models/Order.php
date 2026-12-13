<?php

namespace App\Models;

use App\Services\DeliveryService;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'stock_deducted' => 'boolean',
        'subtotal' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public const STATUSES = ['pending', 'paid', 'confirmed', 'shipped', 'delivered', 'returned', 'cancelled', 'failed', 'refunded'];

    /** Manual moves the admin may make. 'refunded' is set only by RefundService. */
    public const NEXT = [
        'pending' => ['confirmed', 'paid', 'cancelled', 'failed'],
        'paid' => ['confirmed', 'shipped', 'delivered', 'cancelled'],
        'confirmed' => ['shipped', 'paid', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
    ];

    public const COLORS = [
        'pending' => 'bg-amber-100 text-amber-800', 'paid' => 'bg-emerald-100 text-emerald-800',
        'confirmed' => 'bg-sky-100 text-sky-800', 'shipped' => 'bg-indigo-100 text-indigo-800',
        'delivered' => 'bg-green-100 text-green-800', 'returned' => 'bg-purple-100 text-purple-800',
        'cancelled' => 'bg-slate-200 text-slate-700', 'failed' => 'bg-red-100 text-red-800',
        'refunded' => 'bg-rose-100 text-rose-800',
    ];

    public function canRefund(): bool
    {
        return $this->status !== 'refunded'
            && ($this->payment_status === 'paid' || in_array($this->status, ['delivered', 'returned'], true));
    }

    /** Statuses that count as a sale in reports. */
    public const SALE_STATUSES = ['paid', 'confirmed', 'shipped', 'delivered'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function landingPage(): BelongsTo
    {
        return $this->belongsTo(LandingPage::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function scopeSales(Builder $query): Builder
    {
        return $query->whereIn('status', self::SALE_STATUSES);
    }

    public static function nextNumber(): string
    {
        do {
            $number = 'SP'.now()->format('ymd').strtoupper(Str::random(4));
        } while (static::where('number', $number)->exists());

        return $number;
    }

    public function isDigital(): bool
    {
        return $this->items->contains(fn ($item) => $item->product?->isDigital());
    }

    /**
     * Move the order to a new status and apply the side effects:
     * stock goes down on confirm/paid and comes back on cancel/return,
     * digital orders are delivered as soon as they are paid.
     */
    public function transitionTo(string $status): void
    {
        $stock = app(StockService::class);

        if (in_array($status, ['paid', 'confirmed', 'shipped', 'delivered'], true) && ! $this->stock_deducted) {
            $stock->deduct($this);
        }

        if (in_array($status, ['cancelled', 'returned', 'failed'], true) && $this->stock_deducted) {
            $stock->restore($this, $status === 'returned' ? 'return' : 'cancel');
        }

        $data = ['status' => $status];
        if (in_array($status, ['paid', 'delivered'], true)) {
            $data['payment_status'] = 'paid';
        }
        if ($status === 'failed') {
            $data['payment_status'] = 'failed';
        }
        $this->update($data);

        if ($status === 'paid') {
            $this->payments()->where('status', 'pending')->update(['status' => 'paid']);
            if ($this->load('items.product')->isDigital()) {
                app(DeliveryService::class)->issueDigital($this);
                $this->update(['status' => 'delivered']);
            }
        }
    }
}
