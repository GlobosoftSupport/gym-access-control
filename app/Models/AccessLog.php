<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessLog extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'membership_id',
        'access_type',
        'access_method',
        'status',
        'reason',
        'device_id',
        'device_response',
        'location',
        'subscription_valid',
        'mindbody_check_result',
        'payment_amount',
        'payment_status',
        'skipcash_transaction_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device_response' => 'array',
            'subscription_valid' => 'boolean',
            'payment_amount' => 'decimal:2',
        ];
    }

    /**
     * Get the user that owns the access log.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for granted access.
     */
    public function scopeGranted($query)
    {
        return $query->where('status', 'granted');
    }

    /**
     * Scope for denied access.
     */
    public function scopeDenied($query)
    {
        return $query->where('status', 'denied');
    }

    /**
     * Scope for punch in logs.
     */
    public function scopePunchIn($query)
    {
        return $query->where('access_type', 'punch_in');
    }

    /**
     * Scope for punch out logs.
     */
    public function scopePunchOut($query)
    {
        return $query->where('access_type', 'punch_out');
    }
}
