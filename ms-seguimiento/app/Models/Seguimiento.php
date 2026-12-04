<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Modelo de la tabla seguimientos (lo usara SeguimientoController)
class Seguimiento extends Model
{
    protected $table = 'seguimientos';

    // Valores permitidos, iguales al ENUM de la base de datos
    const ESTADOS = [
        'registrada',
        'en_revision',
        'aprobada',
        'rechazada',
        'finalizada'
    ];

    protected $fillable = [
        'incapacidad_id',
        'fecha',
        'comentario',
        'estado',
        'usuario_responsable'
    ];

    protected $casts = [
        'incapacidad_id' => 'integer'
    ];
}
