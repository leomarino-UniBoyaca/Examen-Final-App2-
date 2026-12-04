<?php

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

// Prepara las tres conexiones de Eloquent: la propia y las dos de consulta (sesiones e incapacidades)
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

        // Conexion "auth": se usa para leer la tabla usuarios, validar tokens y comprobar al usuario responsable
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

        // Conexion "incapacidades": se usa para comprobar que la incapacidad existe y para actualizar su estado
        $capsule->addConnection([
            'driver' => 'mysql',
            'host' => Env::obtener('DB_HOST', '127.0.0.1'),
            'port' => Env::obtener('DB_PORT', '3306'),
            'database' => Env::obtener('INCAPACIDADES_DB_NAME', 'ms_incapacidades_db'),
            'username' => Env::obtener('DB_USER', 'root'),
            'password' => Env::obtener('DB_PASS', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => ''
        ], 'incapacidades');

        // Con esto los modelos usan la conexion principal sin indicarla
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }
}
