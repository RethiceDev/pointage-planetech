<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    // Seul late_time est utilisé. Les anciennes colonnes GPS restent en base mais sont ignorées.
    protected $fillable = ['late_time'];

    /** Retourne l'unique ligne de paramètres (la crée depuis config/attendance.php si absente). */
    public static function current(): self
    {
        return static::query()->first() ?? static::create([
            'late_time' => config('attendance.late_time').':00',
        ]);
    }
}
