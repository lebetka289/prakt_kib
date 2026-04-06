<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Homework extends Model
{
    protected $table = 'homework';

    protected $fillable = ['lesson_id', 'description', 'due_date'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }
}
