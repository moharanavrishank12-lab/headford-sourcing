<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = ['page', 'question', 'answer', 'sort_order', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public const PAGES = ['home' => 'Home page', 'how' => 'How it works page', 'supplier' => 'Factory sign-up page'];

    public function scopeFor($q, string $page)
    {
        return $q->where('page', $page)->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
