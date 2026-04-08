<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Child extends Model
{
    protected $fillable = ['full_name', 'birth_date', 'parent_profile_id', 'user_id', 'group_id', 'cyber_coins'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function parentProfile()
    {
        return $this->belongsTo(ParentProfile::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function monthPayments()
    {
        return $this->hasMany(ChildMonthPayment::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class, 'group_id', 'group_id');
    }

    public function projects()
    {
        return $this->hasMany(StudentProject::class);
    }

    public function roadmapItems()
    {
        return $this->hasMany(StudentRoadmapItem::class);
    }

    public function weeklyChallenges()
    {
        return $this->hasMany(WeeklyChallenge::class);
    }

    public function notifications()
    {
        return $this->hasMany(ChildNotification::class);
    }
}
