<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    // Les colonnes *_distance existent encore en base (historique) mais ne sont plus écrites.
    protected $fillable = [
        'user_id', 'date', 'check_in_at', 'check_out_at', 'status',
        'check_in_method', 'check_out_method',
    ];

    protected function casts(): array
    {
        return [
            'date'         => 'date',
            'check_in_at'  => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
