<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherProfile extends Model
{
    protected $fillable = ['user_id', 'specialization', 'work_days'];

    protected function casts(): array
    {
        return [
            'work_days' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
