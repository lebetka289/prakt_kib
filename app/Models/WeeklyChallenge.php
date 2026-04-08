<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyChallenge extends Model
{
    protected $fillable = [
        'child_id',
        'title',
        'description',
        'week_start',
        'points',
        'reward_badge',
        'is_completed',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }
}
