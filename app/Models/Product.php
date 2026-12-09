<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = ['supplier_id', 'category_id', 'name', 'description', 'price_usd_min', 'price_usd_max', 'moq', 'unit', 'image_path', 'is_active', 'flagged'];

    protected $casts = ['is_active' => 'boolean', 'flagged' => 'boolean', 'price_usd_min' => 'float', 'price_usd_max' => 'float'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function priceLabel(): string
    {
        if (! $this->price_usd_min) {
            return 'Price on request';
        }
        $min = '$' . number_format($this->price_usd_min, 2);

        return $this->price_usd_max && $this->price_usd_max > $this->price_usd_min ? $min . ' - $' . number_format($this->price_usd_max, 2) : $min;
    }

    // Public catalogue: active, not flagged, from an approved and public supplier, in an active category.
    public function scopeVisible($q)
    {
        return $q->where('is_active', true)->where('flagged', false)
            ->whereHas('supplier', fn ($s) => $s->where('is_public', true)->where('approval', 'approved'))
            ->whereHas('category', fn ($c) => $c->where('is_active', true)->where('compliance', '!=', 'restricted'));
    }
}
