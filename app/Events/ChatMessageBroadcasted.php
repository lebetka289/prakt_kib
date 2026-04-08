<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageBroadcasted implements ShouldBroadcastNow
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ChatMessage $message)
    {
        $this->message->loadMissing('sender');
    }

    public function broadcastOn(): array
    {
        $channels = [];
        if ($this->message->channel === 'parent_group' && $this->message->group_id) {
            $channels[] = new Channel('chat.group.'.$this->message->group_id);
        }
        if ($this->message->channel === 'manager') {
            if ($this->message->recipient_id) {
                $channels[] = new Channel('chat.user.'.$this->message->recipient_id);
            }
            if ($this->message->sender_id) {
                $channels[] = new Channel('chat.user.'.$this->message->sender_id);
            }
        }
        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'chat.message';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => (int) $this->message->id,
            'channel' => $this->message->channel,
            'group_id' => $this->message->group_id ? (int) $this->message->group_id : null,
            'sender_id' => (int) $this->message->sender_id,
            'sender_name' => $this->message->sender?->name,
            'body' => $this->message->message,
            'created_at' => $this->message->created_at->translatedFormat('d.m H:i'),
        ];
    }
}
