<?php

use Slim\Factory\AppFactory;
use App\Config\Env;
use App\Config\Database;
use App\Config\ManejadorErrores;
use App\Middleware\CorsMiddleware;

require __DIR__ . '/../vendor/autoload.php';

// Carga de variables y conexion a la base de datos
Env::cargar(__DIR__ . '/../.env');
Database::conectar();

// Creacion de la aplicacion Slim
$app = AppFactory::create();
$app->addRoutingMiddleware();
$app->addBodyParsingMiddleware();

// El detalle de los errores solo se muestra si APP_DEBUG es true
if (Env::obtener('APP_DEBUG', 'false') == 'true') {
    $detalle = true;
} else {
    $detalle = false;
}

// Los errores se devuelven siempre en JSON (ver app/Config/ManejadorErrores.php)
$errores = $app->addErrorMiddleware($detalle, true, true);
$errores->setDefaultErrorHandler(new ManejadorErrores($app->getResponseFactory(), $detalle));

// CORS se agrega al final para que envuelva a los demas middleware y a los errores
$app->add(new CorsMiddleware());

// Registro de rutas (las define app/Routes/web.php)
$rutas = require __DIR__ . '/../app/Routes/web.php';
$rutas($app);

$app->run();
