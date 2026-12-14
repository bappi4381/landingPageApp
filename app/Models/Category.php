<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset($this->image) : null;
    }

    /**
     * All categories as a flat list in tree order (parent, then its children).
     * Each item gets ->depth and ->label ("— Child") so views can indent it.
     */
    public static function tree(bool $onlyActive = false)
    {
        $all = static::query()->orderBy('sort_order')->orderBy('name')->get();
        $byParent = $all->groupBy(fn ($c) => $c->parent_id ?? 0);
        $out = collect();
        $walk = function ($parentId, $depth) use (&$walk, $byParent, $out, $onlyActive) {
            foreach ($byParent->get($parentId, []) as $c) {
                if ($onlyActive && ! $c->is_active) {
                    continue;
                }
                $c->depth = $depth;
                $c->label = str_repeat('— ', $depth).$c->name;
                $out->push($c);
                $walk($c->id, $depth + 1);
            }
        };
        $walk(0, 0);

        // Orphans (parent was removed some other way) still show up at the top level.
        foreach ($all->diff($out) as $c) {
            $c->depth = 0;
            $c->label = $c->name;
            $out->push($c);
        }

        return $out;
    }

    /** The category id plus every id below it. */
    public static function withDescendants(int $id): array
    {
        $ids = [$id];
        $queue = [$id];
        while ($queue) {
            $children = static::whereIn('parent_id', $queue)->pluck('id')->all();
            $children = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $children);
            $queue = $children;
        }

        return $ids;
    }
}
