<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'details', 'ip', 'user_agent'];

    public static function record(string $action, ?string $details = null, ?int $userId = null): void
    {
        $req = request();
        static::create([
            'user_id' => $userId ?? $req?->user()?->id,
            'action' => $action,
            'details' => $details ? mb_substr($details, 0, 500) : null,
            'ip' => $req?->ip(),
            'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 255) : null,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
