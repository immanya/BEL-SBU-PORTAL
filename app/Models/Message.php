<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sender_id', 'parent_message_id', 'thread_key', 'subject', 'body',
        'is_draft', 'is_forwarded', 'sender_starred', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'is_draft' => 'boolean',
            'is_forwarded' => 'boolean',
            'sender_starred' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_id'); }
    public function parent(): BelongsTo { return $this->belongsTo(Message::class, 'parent_message_id'); }
    public function recipients(): HasMany { return $this->hasMany(MessageRecipient::class); }
    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable'); }
}
