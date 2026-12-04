<?php

namespace App\Config;

use Slim\Exception\HttpException;

// Convierte cualquier error de la aplicacion en una respuesta JSON (se registra en index.php)
class ManejadorErrores
{
    private $fabrica;
    private $detalle;

    public function __construct($fabrica, $detalle)
    {
        $this->fabrica = $fabrica;
        $this->detalle = $detalle;
    }

    public function __invoke($req, $error, $mostrarDetalle, $registrar, $registrarDetalle)
    {
        $datos = ['exito' => false];

        // Los errores de ruta (404, 405) ya traen su propio codigo HTTP
        if ($error instanceof HttpException) {
            $codigo = $error->getCode();

            if ($codigo == 404) {
                $datos['mensaje'] = 'Ruta no encontrada';
            } elseif ($codigo == 405) {
                $datos['mensaje'] = 'Método no permitido para esta ruta';
            } else {
                $datos['mensaje'] = 'No se pudo procesar la solicitud';
            }
        } else {
            $codigo = 500;
            $datos['mensaje'] = 'Error interno del servidor';

            // El motivo real solo se muestra cuando APP_DEBUG es true
            if ($this->detalle) {
                $datos['detalle'] = $error->getMessage();
            }
        }

        $res = $this->fabrica->createResponse($codigo);
        $res->getBody()->write(json_encode($datos, JSON_UNESCAPED_UNICODE));

        return $res->withHeader('Content-Type', 'application/json');
    }
}
