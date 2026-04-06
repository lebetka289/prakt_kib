<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['child_id', 'teacher_profile_id', 'content'];

    public function teacherProfile()
    {
        return $this->belongsTo(TeacherProfile::class);
    }
}
