<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rfq extends Model
{
    protected $fillable = ['reference', 'user_id', 'category_id', 'product_id', 'product_name', 'description', 'quantity', 'unit', 'target_price_usd', 'reference_link', 'image_path', 'ship_to_state', 'needed_by', 'status', 'admin_note'];

    protected $casts = ['needed_by' => 'date', 'target_price_usd' => 'float'];

    public const STATUS = [
        'new' => 'Under review',
        'sourcing' => 'Finding factories',
        'quoted' => 'Quotes ready',
        'accepted' => 'Quote accepted',
        'closed' => 'Closed',
        'cancelled' => 'Cancelled',
    ];

    protected static function booted(): void
    {
        static::creating(function (Rfq $rfq) {
            $rfq->reference ??= 'RFQ-' . now()->format('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        });
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    // Quotes the buyer may see: reviewed by HeadFord Sourcing first.
    public function visibleQuotes(): HasMany
    {
        return $this->hasMany(Quote::class)->whereIn('status', ['sent', 'accepted', 'rejected']);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }
}
