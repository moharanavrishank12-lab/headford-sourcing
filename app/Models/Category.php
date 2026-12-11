<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** Illustration for the category (public/images/categories/<slug>.jpg), or null when none is added. */
    public function imageUrl(): ?string
    {
        $file = 'images/categories/' . $this->slug . '.jpg';

        return is_file(public_path($file)) ? asset($file) . '?v=' . filemtime(public_path($file)) : null;
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: $this->name . ' from India';
    }

    public function seoDescription(): string
    {
        return $this->seo_description ?: \Illuminate\Support\Str::limit(rtrim((string) $this->short_description, '. ') . ' made by verified factories in India. FOB prices in USD, MOQs and full US landed cost on request.', 165);
    }

    protected $fillable = ['name', 'slug', 'short_description', 'hts_hint', 'us_mfn_rate', 'china_list_rate', 'compliance', 'compliance_note', 'seo_title', 'seo_description', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean', 'us_mfn_rate' => 'float', 'china_list_rate' => 'float'];

    public const COMPLIANCE = [
        'standard' => 'Standard import',
        'labeling' => 'Extra US labeling rules',
        'restricted' => 'Not accepted',
    ];

    public function complianceLabel(): string
    {
        return self::COMPLIANCE[$this->compliance] ?? $this->compliance;
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->where('compliance', '!=', 'restricted')->orderBy('sort_order')->orderBy('name');
    }
}
