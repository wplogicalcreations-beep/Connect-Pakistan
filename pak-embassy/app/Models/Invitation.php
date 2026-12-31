<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** CR-002: the registration link sent to an individual or a company. */
class Invitation extends Model
{
    protected $fillable = ['user_id', 'invited_by', 'token', 'sent_at', 'expires_at', 'started_at', 'completed_at'];

    protected $hidden = ['token'];

    protected $casts = [
        'sent_at' => 'datetime',
        'expires_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending($query)
    {
        return $query->whereNull('completed_at');
    }

    public static function findByToken(string $token): ?self
    {
        return self::where('token', hash('sha256', $token))->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
