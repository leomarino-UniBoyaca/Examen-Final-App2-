<?php

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response;

// Permite que el frontend (otro puerto) consuma este servicio desde el navegador
class CorsMiddleware implements MiddlewareInterface
{
    public function process(Request $req, Handler $handler): ResponseInterface
    {
        // Las peticiones OPTIONS (preflight) se responden aqui sin llegar a las rutas
        if ($req->getMethod() == 'OPTIONS') {
            $res = new Response(204);
        } else {
            $res = $handler->handle($req);
        }

        // Cabeceras que se agregan a todas las respuestas, incluidas las de error
        $res = $res->withHeader('Access-Control-Allow-Origin', '*');
        $res = $res->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        $res = $res->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $res = $res->withHeader('Access-Control-Max-Age', '86400');

        return $res;
    }
}
