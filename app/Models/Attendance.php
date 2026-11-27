<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'user_id', 'date', 'check_in_at', 'check_out_at', 'status',
        'check_in_method', 'check_out_method', 'check_in_distance', 'check_out_distance',
    ];

    protected function casts(): array
    {
        return [
            'date'               => 'date',
            'check_in_at'        => 'datetime',
            'check_out_at'       => 'datetime',
            'check_in_distance'  => 'float',
            'check_out_distance' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
