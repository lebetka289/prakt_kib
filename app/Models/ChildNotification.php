<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChildNotification extends Model
{
    protected $fillable = [
        'child_id',
        'title',
        'body',
        'channel',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
}
