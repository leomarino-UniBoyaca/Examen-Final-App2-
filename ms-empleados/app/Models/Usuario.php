<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Modelo de solo lectura de la tabla usuarios de ms_auth_db (lo usa TokenMiddleware)
class Usuario extends Model
{
    protected $connection = 'auth';

    protected $table = 'usuarios';

    protected $hidden = ['contrasena', 'token'];

    protected $casts = [
        'sesion_activa' => 'boolean'
    ];
}
