<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enquiry extends Model
{
    protected $fillable = ['name', 'company', 'email', 'phone', 'message', 'source', 'is_handled'];

    protected $casts = ['is_handled' => 'boolean'];
}
