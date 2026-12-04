<?php

namespace App\Middleware;

use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response;

// Protege las rutas: exige un token existente con sesion activa (la consulta va a ms_auth_db por el modelo Usuario)
class TokenMiddleware implements MiddlewareInterface
{
    public function process(Request $req, Handler $handler): ResponseInterface
    {
        // El token llega en la cabecera Authorization con el formato: Bearer token
        $cabecera = $req->getHeaderLine('Authorization');
        $token = '';

        if (str_starts_with($cabecera, 'Bearer ')) {
            $token = trim(substr($cabecera, 7));
        }

        if ($token == '') {
            return $this->rechazar('Token no proporcionado');
        }

        // Debe existir el token, la sesion debe estar activa y el usuario habilitado
        $usuario = Usuario::where('token', $token)
            ->where('sesion_activa', true)
            ->where('estado', 'activo')
            ->first();

        if (!$usuario) {
            return $this->rechazar('Token inválido o sesión inactiva');
        }

        // El controlador recupera el usuario con $req->getAttribute('usuario')
        $req = $req->withAttribute('usuario', $usuario);

        return $handler->handle($req);
    }


    // Respuesta 401 en el formato comun del proyecto
    private function rechazar($mensaje)
    {
        $res = new Response(401);
        $res->getBody()->write(json_encode(['exito' => false, 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE));

        return $res->withHeader('Content-Type', 'application/json');
    }
}
