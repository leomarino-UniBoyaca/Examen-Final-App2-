<?php

use Slim\Factory\AppFactory;
use App\Config\Env;
use App\Config\Database;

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
$app->addErrorMiddleware($detalle, true, true);

// Registro de rutas (las define app/Routes/web.php)
$rutas = require __DIR__ . '/../app/Routes/web.php';
$rutas($app);

$app->run();
