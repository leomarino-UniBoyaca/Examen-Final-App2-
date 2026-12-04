<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Modelo de solo lectura de la tabla empleados de ms_empleados_db (sirve para validar que el empleado existe)
class Empleado extends Model
{
    protected $connection = 'empleados';

    protected $table = 'empleados';
}
