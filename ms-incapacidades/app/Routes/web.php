<?php

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use Illuminate\Database\Capsule\Manager as Capsule;
use App\Controllers\IncapacidadController;
use App\Middleware\TokenMiddleware;

// Aqui se registran todas las rutas del microservicio
return function (App $app) {

    // Ruta de estado: confirma que el servicio responde y que las tres conexiones funcionan
    $app->get('/estado', function ($req, $res) {
        $datos = ['servicio' => 'ms-incapacidades'];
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
            Capsule::connection('empleados')->getPdo();
            $datos['base_empleados'] = 'conectada';
        } catch (\Exception $e) {
            $datos['base_empleados'] = 'sin conexion';
            $codigo = 500;
        }

        $res->getBody()->write(json_encode($datos));

        return $res->withHeader('Content-Type', 'application/json')->withStatus($codigo);
    });

    // Rutas de incapacidades: todas exigen token valido (TokenMiddleware)
    $app->group('/incapacidades', function (RouteCollectorProxy $grupo) {
        $grupo->get('', [IncapacidadController::class, 'listar']);
        $grupo->post('', [IncapacidadController::class, 'crear']);
        $grupo->get('/{id}', [IncapacidadController::class, 'obtener']);
        $grupo->put('/{id}', [IncapacidadController::class, 'actualizar']);
        $grupo->patch('/{id}/finalizar', [IncapacidadController::class, 'finalizar']);
    })->add(new TokenMiddleware());

};
