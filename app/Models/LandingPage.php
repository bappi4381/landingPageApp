<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LandingPage extends Model
{
    protected $guarded = [];

    protected $casts = ['offer_ends_at' => 'datetime'];

    /** Section types the builder offers (order form is always shown last). */
    public const SECTION_TYPES = [
        'hero' => 'Hero banner',
        'video' => 'Product video',
        'features' => 'Features',
        'gallery' => 'Gallery',
        'offer' => 'Price & offer timer',
        'reviews' => 'Customer reviews',
        'faq' => 'FAQ',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order');
    }

    public function gateways(): BelongsToMany
    {
        return $this->belongsToMany(PaymentGateway::class, 'landing_page_gateway');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function effectivePixelId(): ?string
    {
        return $this->pixel_id ?: Setting::get('default_pixel_id');
    }

    /** Create the default section rows for a new page. */
    public function seedSections(): void
    {
        $i = 0;
        foreach (array_keys(self::SECTION_TYPES) as $type) {
            $this->sections()->create(['type' => $type, 'content' => [], 'is_active' => in_array($type, ['hero', 'features']), 'sort_order' => ++$i]);
        }
    }
}
