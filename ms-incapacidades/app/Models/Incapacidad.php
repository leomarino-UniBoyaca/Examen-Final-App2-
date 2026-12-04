<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Modelo de la tabla incapacidades (lo usara IncapacidadController)
class Incapacidad extends Model
{
    protected $table = 'incapacidades';

    // Valores permitidos, iguales a los ENUM de la base de datos
    const TIPOS = [
        'enfermedad_general',
        'accidente_laboral',
        'licencia_medica',
        'incapacidad_temporal'
    ];

    const ESTADOS = [
        'registrada',
        'en_revision',
        'aprobada',
        'rechazada',
        'finalizada'
    ];

    protected $fillable = [
        'empleado_id',
        'fecha_inicio',
        'fecha_fin',
        'tipo',
        'diagnostico_general',
        'entidad_medica',
        'observaciones',
        'dias_incapacidad',
        'estado'
    ];

    protected $casts = [
        'empleado_id' => 'integer',
        'dias_incapacidad' => 'integer'
    ];
}
