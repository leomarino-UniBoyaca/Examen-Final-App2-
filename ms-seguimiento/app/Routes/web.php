<?php

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use Illuminate\Database\Capsule\Manager as Capsule;
use App\Controllers\SeguimientoController;
use App\Middleware\TokenMiddleware;

// Aqui se registran todas las rutas del microservicio
return function (App $app) {

    // Ruta de estado: confirma que el servicio responde y que las tres conexiones funcionan
    $app->get('/estado', function ($req, $res) {
        $datos = ['servicio' => 'ms-seguimiento'];
        $codigo = 200;

        try {
            Capsule::connection()->getPdo();
            $datos['base_datos'] = 'conectada';
        } catch (\Exception $e) {
            $datos['base_datos'] = 'sin conexion';
            $codigo = 500;
        }

        try {
            Capsule::connection('auth')->getPdo();
            $datos['base_auth'] = 'conectada';
        } catch (\Exception $e) {
            $datos['base_auth'] = 'sin conexion';
            $codigo = 500;
        }

        try {
            Capsule::connection('incapacidades')->getPdo();
            $datos['base_incapacidades'] = 'conectada';
        } catch (\Exception $e) {
            $datos['base_incapacidades'] = 'sin conexion';
            $codigo = 500;
        }

        $res->getBody()->write(json_encode($datos));

        return $res->withHeader('Content-Type', 'application/json')->withStatus($codigo);
    });

    // Rutas de seguimientos: todas exigen token valido (TokenMiddleware)
    $app->group('/seguimientos', function (RouteCollectorProxy $grupo) {
        $grupo->get('', [SeguimientoController::class, 'listar']);
        $grupo->post('', [SeguimientoController::class, 'crear']);
    })->add(new TokenMiddleware());

};
