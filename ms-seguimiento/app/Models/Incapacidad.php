<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Modelo de la tabla incapacidades de ms_incapacidades_db (sirve para validar que existe y para cambiar su estado)
class Incapacidad extends Model
{
    protected $connection = 'incapacidades';

    protected $table = 'incapacidades';

    protected $fillable = [
        'estado'
    ];
}
