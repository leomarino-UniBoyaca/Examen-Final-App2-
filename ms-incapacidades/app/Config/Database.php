<?php

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

// Prepara las tres conexiones de Eloquent: la propia y las dos de consulta (sesiones y empleados)
class Database
{
    public static function conectar()
    {
        $capsule = new Capsule();

        // Conexion principal: base de datos de este microservicio
        $capsule->addConnection([
            'driver' => 'mysql',
            'host' => Env::obtener('DB_HOST', '127.0.0.1'),
            'port' => Env::obtener('DB_PORT', '3306'),
            'database' => Env::obtener('DB_NAME'),
            'username' => Env::obtener('DB_USER', 'root'),
            'password' => Env::obtener('DB_PASS', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => ''
        ]);

        // Conexion "auth": solo se usa para leer la tabla usuarios y validar tokens
        $capsule->addConnection([
            'driver' => 'mysql',
            'host' => Env::obtener('DB_HOST', '127.0.0.1'),
            'port' => Env::obtener('DB_PORT', '3306'),
            'database' => Env::obtener('AUTH_DB_NAME', 'ms_auth_db'),
            'username' => Env::obtener('DB_USER', 'root'),
            'password' => Env::obtener('DB_PASS', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => ''
        ], 'auth');

        // Conexion "empleados": solo se usa para comprobar que el empleado de una incapacidad existe
        $capsule->addConnection([
            'driver' => 'mysql',
            'host' => Env::obtener('DB_HOST', '127.0.0.1'),
            'port' => Env::obtener('DB_PORT', '3306'),
            'database' => Env::obtener('EMPLEADOS_DB_NAME', 'ms_empleados_db'),
            'username' => Env::obtener('DB_USER', 'root'),
            'password' => Env::obtener('DB_PASS', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => ''
        ], 'empleados');

        // Con esto los modelos usan la conexion principal sin indicarla
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }
}
