<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpsRun extends Model
{
    protected $fillable = ['job', 'run_date', 'status', 'headline', 'data'];
    protected $casts = ['data' => 'array', 'run_date' => 'date'];
}
