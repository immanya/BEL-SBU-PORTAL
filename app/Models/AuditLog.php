<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'sbu_id',
        'event_type',
        'auditable_type',
        'auditable_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function sbu(): BelongsTo
    {
        return $this->belongsTo(Sbu::class);
    }

    /**
     * Immutability guard: audit logs must never be updated or deleted via Eloquent.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new \LogicException('Audit logs are immutable and cannot be modified.');
        });

        static::deleting(function () {
            throw new \LogicException('Audit logs are immutable and cannot be deleted.');
        });
    }
}
