<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quote extends Model
{
    protected $fillable = ['rfq_id', 'supplier_id', 'submitted_by', 'option_label', 'price_currency', 'price_original', 'unit_price_usd', 'moq', 'lead_time_days', 'sample_cost_usd', 'landed_cost_per_unit_usd', 'service_fee_usd', 'notes', 'flagged', 'status'];

    protected $casts = ['unit_price_usd' => 'float', 'price_original' => 'float', 'sample_cost_usd' => 'float', 'landed_cost_per_unit_usd' => 'float', 'service_fee_usd' => 'float', 'flagged' => 'boolean'];

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
