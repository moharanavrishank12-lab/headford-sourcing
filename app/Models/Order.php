<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = ['order_number', 'user_id', 'rfq_id', 'quote_id', 'product_name', 'quantity', 'fob_total_usd', 'estimated_landed_total_usd', 'service_fee_usd', 'fee_status', 'status', 'inspection_result', 'shipping_mode', 'tracking_ref', 'eta', 'last_update_at'];

    protected $casts = ['eta' => 'date', 'last_update_at' => 'datetime', 'fob_total_usd' => 'float', 'estimated_landed_total_usd' => 'float', 'service_fee_usd' => 'float'];

    // The path of an India-to-US order.
    public const STAGES = [
        'confirmed' => 'Order confirmed',
        'sample_approved' => 'Sample approved',
        'advance_paid' => 'Advance paid to factory',
        'in_production' => 'In production',
        'inspection' => 'Pre-shipment inspection',
        'shipped' => 'Shipped from India',
        'us_port' => 'Arrived at US port',
        'customs_cleared' => 'Cleared US customs',
        'delivered' => 'Delivered',
    ];

    public const FEE = ['unpaid' => 'Fee unpaid', 'half' => 'First 50% paid', 'paid' => 'Fee paid'];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_number ??= 'HFS-' . now()->format('ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $order->last_update_at ??= now();
        });
    }

    public function statusLabel(): string
    {
        return self::STAGES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function stageIndex(): int
    {
        $i = array_search($this->status, array_keys(self::STAGES), true);

        return $i === false ? -1 : $i;
    }

    // Weekly update rule from the Operating Manual.
    public function updateOverdue(): bool
    {
        return $this->status !== 'delivered' && (! $this->last_update_at || $this->last_update_at->lt(now()->subDays(7)));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->latest()->latest('id');
    }
}
