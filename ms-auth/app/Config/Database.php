<?php

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

// Prepara la conexion de Eloquent con los datos del .env
class Database
{
    public static function conectar()
    {
        $capsule = new Capsule();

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

        // Con esto los modelos usan esta conexion sin pasarla a mano
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }
}
