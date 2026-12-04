<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Modelo de la tabla empleados (lo usa EmpleadoController)
class Empleado extends Model
{
    protected $table = 'empleados';

    protected $fillable = [
        'nombres',
        'apellidos',
        'documento',
        'correo',
        'telefono',
        'cargo',
        'area',
        'fecha_ingreso',
        'estado'
    ];
}
