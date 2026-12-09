<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = ['name', 'public_alias', 'category_id', 'country', 'state', 'city', 'products', 'about', 'moq', 'years_in_business', 'workers', 'gstin', 'iec', 'docs_status', 'field_score', 'visited_on', 'is_verified', 'is_public', 'approval', 'internal_notes', 'signup_source'];

    protected $casts = ['is_verified' => 'boolean', 'is_public' => 'boolean', 'visited_on' => 'date', 'field_score' => 'integer'];

    public const DOCS = ['pending' => 'Documents pending', 'verified' => 'Documents verified', 'rejected' => 'Documents rejected'];

    // Buyers never see the real company name: that stops them bypassing us before an order.
    public function displayName(): string
    {
        return $this->public_alias ?: trim(($this->category?->name ?? 'Manufacturer') . ' factory, ' . ($this->city ?: 'India'));
    }

    public function docsLabel(): string
    {
        return self::DOCS[$this->docs_status] ?? $this->docs_status;
    }

    public function isLive(): bool
    {
        return $this->approval === 'approved' && $this->is_public;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
