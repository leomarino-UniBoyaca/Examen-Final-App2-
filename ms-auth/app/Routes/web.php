<?php

use Slim\App;
use Illuminate\Database\Capsule\Manager as Capsule;
use App\Controllers\AuthController;
use App\Middleware\TokenMiddleware;

// Aqui se registran todas las rutas del microservicio
return function (App $app) {

    // Ruta de estado: confirma que el servicio responde y que la base de datos conecta
    $app->get('/estado', function ($req, $res) {
        try {
            Capsule::connection()->getPdo();
            $datos = ['servicio' => 'ms-auth', 'base_datos' => 'conectada'];
            $codigo = 200;
        } catch (\Exception $e) {
            $datos = ['servicio' => 'ms-auth', 'base_datos' => 'sin conexion'];
            $codigo = 500;
        }

        $res->getBody()->write(json_encode($datos));

        return $res->withHeader('Content-Type', 'application/json')->withStatus($codigo);
    });

    // Inicio de sesion (publica, la resuelve AuthController::login)
    $app->post('/login', [AuthController::class, 'login']);

    // Cierre de sesion (exige token valido)
    $app->post('/logout', [AuthController::class, 'logout'])->add(new TokenMiddleware());

    // Validacion de sesion (exige token valido)
    $app->get('/validar', [AuthController::class, 'validar'])->add(new TokenMiddleware());

};
