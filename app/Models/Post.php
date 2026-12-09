<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    protected $fillable = ['type', 'title', 'slug', 'excerpt', 'body', 'cover_image', 'meta_title', 'meta_description', 'status', 'published_at', 'author_id'];
    protected $casts = ['published_at' => 'datetime'];

    // Live = published and its publish time has come (scheduled posts stay hidden until then).
    public function scopeLive($q)
    {
        return $q->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    public function url(): string
    {
        return $this->type === 'page' ? route('page.show', $this->slug) : route('blog.show', $this->slug);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? asset('uploads/' . $this->cover_image) : null;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
