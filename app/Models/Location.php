<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Location extends Model
{
    protected $fillable = ['name', 'address', 'city'];

    public function groups()
    {
        return $this->hasMany(Group::class);
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(ManagerProfile::class, 'location_manager');
    }
}
