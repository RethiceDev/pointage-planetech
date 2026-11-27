<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = ['office_latitude', 'office_longitude', 'radius_m', 'max_accuracy_m', 'late_time'];

    protected function casts(): array
    {
        return [
            'office_latitude'  => 'float',
            'office_longitude' => 'float',
            'radius_m'         => 'integer',
            'max_accuracy_m'   => 'integer',
        ];
    }

    /** Retourne l'unique ligne de paramètres (la crée depuis config/attendance.php si absente). */
    public static function current(): self
    {
        return static::query()->first() ?? static::create([
            'office_latitude'  => config('attendance.office_latitude'),
            'office_longitude' => config('attendance.office_longitude'),
            'radius_m'         => config('attendance.radius_m'),
            'max_accuracy_m'   => config('attendance.max_accuracy_m'),
            'late_time'        => config('attendance.late_time'),
        ]);
    }
}
