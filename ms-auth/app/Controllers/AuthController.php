<?php

namespace App\Controllers;

use App\Models\Usuario;

// Controlador de autenticacion (las rutas se registran en app/Routes/web.php)
class AuthController
{
    // POST /login: valida las credenciales y entrega un token de sesion
    public function login($req, $res)
    {
        $datos = $req->getParsedBody();

        // Si el JSON llega vacio o mal formado, Slim entrega null
        if (!is_array($datos)) {
            return $this->responder($res, false, 'El cuerpo de la petición debe ser un JSON válido', null, 400);
        }

        $identificador = '';
        $clave = '';

        if (isset($datos['usuario']) && is_string($datos['usuario'])) {
            $identificador = trim($datos['usuario']);
        }

        if (isset($datos['contrasena']) && is_string($datos['contrasena'])) {
            $clave = $datos['contrasena'];
        }

        if ($identificador == '' || $clave == '') {
            return $this->responder($res, false, 'Debe ingresar el usuario o correo y la contraseña', null, 422);
        }

        // Se busca por nombre de usuario o por correo
        $usuario = Usuario::where('usuario', $identificador)->orWhere('correo', $identificador)->first();

        if (!$usuario) {
            return $this->responder($res, false, 'Credenciales incorrectas', null, 401);
        }

        // La contrasena puede estar guardada en texto plano o con hash
        $valida = hash_equals($usuario->contrasena, $clave);
        if (!$valida) {
            $valida = password_verify($clave, $usuario->contrasena);
        }

        if (!$valida) {
            return $this->responder($res, false, 'Credenciales incorrectas', null, 401);
        }

        if ($usuario->estado != 'activo') {
            return $this->responder($res, false, 'El usuario se encuentra inactivo', null, 403);
        }

        // Token simple: se guarda en la base y se marca la sesion como activa
        $token = bin2hex(random_bytes(32));
        $usuario->token = $token;
        $usuario->sesion_activa = true;
        $usuario->save();

        $datosRespuesta = [
            'token' => $token,
            'usuario' => $this->datosUsuario($usuario)
        ];

        return $this->responder($res, true, 'Inicio de sesión exitoso', $datosRespuesta, 200);
    }


    // POST /logout: invalida el token del usuario (ruta protegida por TokenMiddleware)
    public function logout($req, $res)
    {
        $usuario = $req->getAttribute('usuario');

        $usuario->token = null;
        $usuario->sesion_activa = false;
        $usuario->save();

        return $this->responder($res, true, 'Sesión cerrada correctamente', null, 200);
    }


    // GET /validar: confirma que el token sigue vigente (el frontend lo usa al cargar la pagina)
    public function validar($req, $res)
    {
        $usuario = $req->getAttribute('usuario');

        return $this->responder($res, true, 'Sesión válida', ['usuario' => $this->datosUsuario($usuario)], 200);
    }


    // Datos del usuario que se pueden mostrar (login y validar los usan)
    private function datosUsuario($usuario)
    {
        return [
            'id' => $usuario->id,
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'usuario' => $usuario->usuario,
            'rol' => $usuario->rol
        ];
    }


    // Arma la respuesta JSON con el formato comun: exito, mensaje y datos
    private function responder($res, $exito, $mensaje, $datos, $codigo)
    {
        $cuerpo = ['exito' => $exito, 'mensaje' => $mensaje];

        if ($datos !== null) {
            $cuerpo['datos'] = $datos;
        }

        $res->getBody()->write(json_encode($cuerpo, JSON_UNESCAPED_UNICODE));

        return $res->withHeader('Content-Type', 'application/json')->withStatus($codigo);
    }
}
