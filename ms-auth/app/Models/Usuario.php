<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Modelo de la tabla usuarios (lo usaran el login y el logout)
class Usuario extends Model
{
    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'correo',
        'usuario',
        'contrasena',
        'rol',
        'token',
        'sesion_activa',
        'estado'
    ];

    // La contrasena y el token no salen en el JSON a menos que se agreguen a mano
    protected $hidden = ['contrasena', 'token'];

    protected $casts = [
        'sesion_activa' => 'boolean'
    ];
}
