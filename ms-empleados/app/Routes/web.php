<?php

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use Illuminate\Database\Capsule\Manager as Capsule;
use App\Controllers\EmpleadoController;
use App\Middleware\TokenMiddleware;

// Aqui se registran todas las rutas del microservicio
return function (App $app) {

    // Ruta de estado: confirma que el servicio responde y que ambas conexiones funcionan
    $app->get('/estado', function ($req, $res) {
        $datos = ['servicio' => 'ms-empleados'];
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

        $res->getBody()->write(json_encode($datos));

        return $res->withHeader('Content-Type', 'application/json')->withStatus($codigo);
    });

    // Rutas de empleados: todas exigen token valido (TokenMiddleware)
    $app->group('/empleados', function (RouteCollectorProxy $grupo) {
        $grupo->get('', [EmpleadoController::class, 'listar']);
        $grupo->post('', [EmpleadoController::class, 'crear']);
        $grupo->get('/{id}', [EmpleadoController::class, 'obtener']);
        $grupo->put('/{id}', [EmpleadoController::class, 'actualizar']);
        $grupo->patch('/{id}/estado', [EmpleadoController::class, 'cambiarEstado']);
    })->add(new TokenMiddleware());

};
