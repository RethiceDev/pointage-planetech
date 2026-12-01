<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'prenoms',
        'email',
        'matricule',
        'poste',
        'telephone',
        'service',
        'date_embauche',
        'mac_address',
        'mac_address_2',
        'photo',
        'type_contrat',
    ];

    protected function casts(): array
    {
        return [
            'date_embauche' => 'date:Y-m-d',
        ];
    }
}
