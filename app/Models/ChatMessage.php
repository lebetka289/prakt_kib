<?php

namespace App\Models;

use App\Events\ChatMessageBroadcasted;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['sender_id', 'recipient_id', 'group_id', 'channel', 'message'];

    protected static function booted(): void
    {
        static::created(function (ChatMessage $message) {
            if (in_array($message->channel, ['manager', 'parent_group'], true)) {
                ChatMessageBroadcasted::dispatch($message);
            }
        });
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
