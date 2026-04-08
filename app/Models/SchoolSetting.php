<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = ['monthly_price_rub', 'lessons_per_month'];

    public static function current(): self
    {
        $row = static::query()->first();
        if ($row) {
            if ((int) $row->monthly_price_rub !== 5800) {
                $row->update(['monthly_price_rub' => 5800]);
            }
            return $row;
        }

        return static::query()->create([
            'monthly_price_rub' => 5800,
            'lessons_per_month' => 8,
        ]);
    }
}
