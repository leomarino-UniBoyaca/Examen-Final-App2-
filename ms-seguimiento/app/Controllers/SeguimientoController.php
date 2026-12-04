<?php

namespace App\Controllers;

use App\Models\Incapacidad;
use App\Models\Seguimiento;
use App\Models\Usuario;

// Controlador de seguimientos (las rutas se registran en app/Routes/web.php)
class SeguimientoController
{
    // GET /seguimientos: lista el historial, con filtros opcionales por incapacidad, estado, fechas y usuario
    public function listar($req, $res)
    {
        $filtros = $req->getQueryParams();
        $consulta = Seguimiento::query();

        $incapacidadId = $this->texto($filtros, 'incapacidad_id');
        $estado = $this->texto($filtros, 'estado');
        $desde = $this->texto($filtros, 'fecha_desde');
        $hasta = $this->texto($filtros, 'fecha_hasta');
        $usuario = $this->texto($filtros, 'usuario');

        if ($incapacidadId != '') {
            if (!ctype_digit($incapacidadId)) {
                return $this->responder($res, false, 'La incapacidad debe ser un número', null, 422);
            }

            $consulta->where('incapacidad_id', $incapacidadId);
        }

        if ($estado != '') {
            if (!in_array($estado, Seguimiento::ESTADOS)) {
                return $this->responder($res, false, 'El estado no es válido', null, 422);
            }

            $consulta->where('estado', $estado);
        }

        // Por fecha: con solo una de las dos se trae desde o hasta ese dia
        if ($desde != '') {
            if (!$this->fechaReal($desde)) {
                return $this->responder($res, false, 'La fecha desde debe ser real y tener formato AAAA-MM-DD', null, 422);
            }

            $consulta->where('fecha', '>=', $desde);
        }

        if ($hasta != '') {
            if (!$this->fechaReal($hasta)) {
                return $this->responder($res, false, 'La fecha hasta debe ser real y tener formato AAAA-MM-DD', null, 422);
            }

            $consulta->where('fecha', '<=', $hasta);
        }

        if ($usuario != '') {
            $consulta->where('usuario_responsable', 'like', '%' . $usuario . '%');
        }

        // Lo mas reciente primero
        $filas = $consulta->orderBy('fecha', 'desc')->orderBy('id', 'desc')->get()->toArray();

        return $this->responder($res, true, 'Historial de seguimientos', $filas, 200);
    }


    // POST /seguimientos: registra un seguimiento y deja la incapacidad con el estado indicado
    public function crear($req, $res)
    {
        $datos = $req->getParsedBody();

        // Si el JSON llega vacio o mal formado, Slim entrega null
        if (!is_array($datos)) {
            return $this->responder($res, false, 'El cuerpo de la petición debe ser un JSON válido', null, 400);
        }

        $limpios = $this->limpiarCampos($datos);

        // Si no se indica responsable se toma al usuario que tiene la sesion iniciada
        if ($limpios['usuario_responsable'] == '') {
            $limpios['usuario_responsable'] = $req->getAttribute('usuario')->usuario;
        }

        // Se buscan la incapacidad y el responsable antes de validar, porque las reglas dependen de ellos
        $incapacidad = null;

        if (ctype_digit($limpios['incapacidad_id'])) {
            $incapacidad = Incapacidad::find($limpios['incapacidad_id']);
        }

        $responsable = Usuario::where('usuario', $limpios['usuario_responsable'])
            ->where('estado', 'activo')
            ->first();

        $errores = $this->validarDatos($limpios, $incapacidad, $responsable);

        if (count($errores) > 0) {
            return $this->responder($res, false, 'Los datos enviados no son válidos', null, 422, $errores);
        }

        // Una incapacidad finalizada queda cerrada y ya no recibe seguimientos
        if ($incapacidad->estado == 'finalizada') {
            return $this->responder($res, false, 'La incapacidad ya está finalizada y no admite más seguimientos', null, 409);
        }

        // Se guarda el nombre de usuario tal como esta registrado en ms-auth
        $limpios['usuario_responsable'] = $responsable->usuario;

        $seguimiento = Seguimiento::create($limpios);

        // El estado de la incapacidad vive en otra base de datos, por eso no hay transaccion compartida
        // Si la actualizacion falla se elimina el seguimiento para no dejar el historial inconsistente
        try {
            $incapacidad->estado = $limpios['estado'];
            $incapacidad->save();
        } catch (\Exception $e) {
            $seguimiento->delete();

            throw $e;
        }

        $datosRespuesta = $seguimiento->fresh()->toArray();
        $datosRespuesta['incapacidad_estado'] = $incapacidad->estado;

        return $this->responder($res, true, 'Seguimiento registrado correctamente', $datosRespuesta, 201);
    }


    // Toma del cuerpo solo los cinco campos del seguimiento, ya sin espacios sobrantes
    private function limpiarCampos($datos)
    {
        $campos = ['incapacidad_id', 'fecha', 'comentario', 'estado', 'usuario_responsable'];
        $limpios = [];

        foreach ($campos as $campo) {
            $limpios[$campo] = $this->texto($datos, $campo);
        }

        return $limpios;
    }


    // Revisa los campos y devuelve un arreglo campo => mensaje (vacio si todo esta bien)
    // $incapacidad y $responsable llegan ya consultados (son null si no existen)
    private function validarDatos($d, $incapacidad, $responsable)
    {
        $errores = [];

        // Todos los campos son obligatorios, por eso no se admite un comentario en blanco
        foreach ($d as $campo => $valor) {
            if ($valor == '') {
                $errores[$campo] = 'Este campo es obligatorio';
            }
        }

        if (!isset($errores['comentario']) && mb_strlen($d['comentario']) > 1000) {
            $errores['comentario'] = 'No puede superar los 1000 caracteres';
        }

        if (!isset($errores['estado']) && !in_array($d['estado'], Seguimiento::ESTADOS)) {
            $errores['estado'] = 'El estado no es válido';
        }

        // La incapacidad debe existir (en la base de ms-incapacidades)
        if (!isset($errores['incapacidad_id'])) {
            if (!ctype_digit($d['incapacidad_id'])) {
                $errores['incapacidad_id'] = 'La incapacidad debe ser un número';
            } elseif (!$incapacidad) {
                $errores['incapacidad_id'] = 'La incapacidad no existe';
            }
        }

        // Una incapacidad rechazada no tuvo efecto, por eso no puede pasar a finalizada (igual que en ms-incapacidades)
        if (!isset($errores['estado']) && !isset($errores['incapacidad_id']) && $incapacidad->estado == 'rechazada' && $d['estado'] == 'finalizada') {
            $errores['estado'] = 'Una incapacidad rechazada no se puede finalizar';
        }

        // El responsable debe ser un usuario activo de ms-auth
        if (!isset($errores['usuario_responsable'])) {
            if (mb_strlen($d['usuario_responsable']) > 100) {
                $errores['usuario_responsable'] = 'No puede superar los 100 caracteres';
            } elseif (!$responsable) {
                $errores['usuario_responsable'] = 'El usuario responsable no existe o está inactivo';
            }
        }

        if (!isset($errores['fecha'])) {
            if (!$this->fechaReal($d['fecha'])) {
                $errores['fecha'] = 'Debe ser una fecha real con formato AAAA-MM-DD';
            } elseif ($d['fecha'] < '2000-01-01') {
                $errores['fecha'] = 'La fecha no puede ser anterior al año 2000';
            }
        }

        return $errores;
    }


    // Revisa que el texto sea una fecha que existe en el calendario con formato AAAA-MM-DD
    private function fechaReal($texto)
    {
        $fecha = \DateTime::createFromFormat('Y-m-d', $texto);

        return $fecha && $fecha->format('Y-m-d') == $texto;
    }


    // Devuelve el valor de un campo como texto sin espacios, o '' si no existe o no es texto ni numero entero
    private function texto($datos, $campo)
    {
        if (isset($datos[$campo]) && (is_string($datos[$campo]) || is_int($datos[$campo]))) {
            return trim((string) $datos[$campo]);
        }

        return '';
    }


    // Arma la respuesta JSON con el formato comun: exito, mensaje, datos y errores
    private function responder($res, $exito, $mensaje, $datos, $codigo, $errores = null)
    {
        $cuerpo = ['exito' => $exito, 'mensaje' => $mensaje];

        if ($datos !== null) {
            $cuerpo['datos'] = $datos;
        }

        if ($errores !== null) {
            $cuerpo['errores'] = $errores;
        }

        $res->getBody()->write(json_encode($cuerpo, JSON_UNESCAPED_UNICODE));

        return $res->withHeader('Content-Type', 'application/json')->withStatus($codigo);
    }
}
