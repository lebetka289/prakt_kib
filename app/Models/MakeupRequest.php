<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MakeupRequest extends Model
{
    protected $fillable = [
        'child_id',
        'location_id',
        'requested_for',
        'status',
        'parent_comment',
        'reviewed_by',
    ];

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }
}
