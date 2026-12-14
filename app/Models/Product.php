<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'offer_price' => 'decimal:2',
        'is_active' => 'boolean',
        'gallery' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(ProductFile::class);
    }

    public function licenseKeys(): HasMany
    {
        return $this->hasMany(LicenseKey::class);
    }

    public function landingPages(): HasMany
    {
        return $this->hasMany(LandingPage::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset($this->image) : null;
    }

    public function isDigital(): bool
    {
        return $this->type === 'digital';
    }

    /** Price the customer pays when no variant override exists. */
    public function sellingPrice(): float
    {
        return (float) ($this->offer_price ?? $this->price);
    }

    public function totalStock(): int
    {
        return (int) $this->variants->sum('stock');
    }

    /** Physical product is sold out when it has variants and none has stock. */
    public function isOutOfStock(): bool
    {
        if ($this->isDigital()) {
            return $this->licenseKeys()->count() > 0 && $this->licenseKeys()->whereNull('order_id')->count() === 0;
        }

        return $this->variants->isNotEmpty() && $this->variants->sum('stock') <= 0;
    }
}
