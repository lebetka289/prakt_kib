<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = ['child_id', 'lesson_id', 'is_present', 'status', 'note'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }
}
