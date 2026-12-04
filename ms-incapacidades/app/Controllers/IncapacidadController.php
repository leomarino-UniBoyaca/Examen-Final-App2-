<?php

namespace App\Controllers;

use App\Models\Empleado;
use App\Models\Incapacidad;

// Controlador de incapacidades (las rutas se registran en app/Routes/web.php)
class IncapacidadController
{
    // GET /incapacidades: lista las incapacidades, con filtros opcionales por empleado, fechas, estado y tipo
    public function listar($req, $res)
    {
        $filtros = $req->getQueryParams();
        $consulta = Incapacidad::query();

        $empleadoId = $this->texto($filtros, 'empleado_id');
        $empleado = $this->texto($filtros, 'empleado');
        $desde = $this->texto($filtros, 'fecha_desde');
        $hasta = $this->texto($filtros, 'fecha_hasta');
        $estado = $this->texto($filtros, 'estado');
        $tipo = $this->texto($filtros, 'tipo');

        // Por empleado: id exacto, o texto que se busca en documento, nombres y apellidos (base de empleados)
        if ($empleadoId != '') {
            if (!ctype_digit($empleadoId)) {
                return $this->responder($res, false, 'El empleado debe ser un número', null, 422);
            }

            $consulta->where('empleado_id', $empleadoId);
        }

        if ($empleado != '') {
            $like = '%' . $empleado . '%';

            $ids = Empleado::where('documento', 'like', $like)
                ->orWhere('nombres', 'like', $like)
                ->orWhere('apellidos', 'like', $like)
                ->orWhereRaw("CONCAT(nombres, ' ', apellidos) like ?", [$like])
                ->pluck('id')
                ->toArray();

            $consulta->whereIn('empleado_id', $ids);
        }

        // Por fecha: trae las incapacidades que se cruzan con el rango (con una sola fecha trae las que la cubren)
        if ($desde != '') {
            if (!$this->fechaReal($desde)) {
                return $this->responder($res, false, 'La fecha desde debe ser real y tener formato AAAA-MM-DD', null, 422);
            }

            $consulta->where('fecha_fin', '>=', $desde);
        }

        if ($hasta != '') {
            if (!$this->fechaReal($hasta)) {
                return $this->responder($res, false, 'La fecha hasta debe ser real y tener formato AAAA-MM-DD', null, 422);
            }

            $consulta->where('fecha_inicio', '<=', $hasta);
        }

        if ($estado != '') {
            if (!in_array($estado, Incapacidad::ESTADOS)) {
                return $this->responder($res, false, 'El estado no es válido', null, 422);
            }

            $consulta->where('estado', $estado);
        }

        if ($tipo != '') {
            if (!in_array($tipo, Incapacidad::TIPOS)) {
                return $this->responder($res, false, 'El tipo no es válido', null, 422);
            }

            $consulta->where('tipo', $tipo);
        }

        $filas = $consulta->orderBy('id', 'desc')->get()->toArray();

        return $this->responder($res, true, 'Listado de incapacidades', $this->agregarEmpleados($filas), 200);
    }


    // POST /incapacidades: registra una incapacidad nueva (siempre inicia como "registrada")
    public function crear($req, $res)
    {
        $datos = $req->getParsedBody();

        // Si el JSON llega vacio o mal formado, Slim entrega null
        if (!is_array($datos)) {
            return $this->responder($res, false, 'El cuerpo de la petición debe ser un JSON válido', null, 400);
        }

        $limpios = $this->limpiarCampos($datos);

        $errores = $this->validarDatos($limpios, null);

        if (count($errores) > 0) {
            return $this->responder($res, false, 'Los datos enviados no son válidos', null, 422, $errores);
        }

        // Las observaciones son opcionales: si vienen vacias se guarda null
        if ($limpios['observaciones'] == '') {
            $limpios['observaciones'] = null;
        }

        $limpios['dias_incapacidad'] = $this->contarDias($limpios['fecha_inicio'], $limpios['fecha_fin']);
        $limpios['estado'] = 'registrada';

        $incapacidad = Incapacidad::create($limpios)->fresh();

        $datosRespuesta = $this->agregarEmpleados([$incapacidad->toArray()])[0];

        return $this->responder($res, true, 'Incapacidad registrada correctamente', $datosRespuesta, 201);
    }


    // Toma del cuerpo solo los siete campos de la incapacidad, ya sin espacios sobrantes
    private function limpiarCampos($datos)
    {
        $campos = ['empleado_id', 'fecha_inicio', 'fecha_fin', 'tipo', 'diagnostico_general', 'entidad_medica', 'observaciones'];
        $limpios = [];

        foreach ($campos as $campo) {
            $limpios[$campo] = $this->texto($datos, $campo);
        }

        return $limpios;
    }


    // Revisa los campos y devuelve un arreglo campo => mensaje (vacio si todo esta bien)
    // $idActual sirve para ignorar a la propia incapacidad en la busqueda de cruces (lo usara la edicion)
    private function validarDatos($d, $idActual)
    {
        $errores = [];

        // Campos obligatorios (las observaciones son opcionales)
        foreach ($d as $campo => $valor) {
            if ($valor == '' && $campo != 'observaciones') {
                $errores[$campo] = 'Este campo es obligatorio';
            }
        }

        // Longitud maxima
        $maximos = [
            'diagnostico_general' => 1000,
            'entidad_medica' => 150,
            'observaciones' => 1000
        ];

        foreach ($maximos as $campo => $maximo) {
            if (!isset($errores[$campo]) && mb_strlen($d[$campo]) > $maximo) {
                $errores[$campo] = 'No puede superar los ' . $maximo . ' caracteres';
            }
        }

        // El tipo debe ser uno de los permitidos
        if (!isset($errores['tipo']) && !in_array($d['tipo'], Incapacidad::TIPOS)) {
            $errores['tipo'] = 'El tipo de incapacidad no es válido';
        }

        // El empleado debe existir (en la base de ms-empleados) y estar activo
        if (!isset($errores['empleado_id'])) {
            if (!ctype_digit($d['empleado_id'])) {
                $errores['empleado_id'] = 'El empleado debe ser un número';
            } else {
                $empleado = Empleado::find($d['empleado_id']);

                if (!$empleado) {
                    $errores['empleado_id'] = 'El empleado no existe';
                } elseif ($empleado->estado != 'activo') {
                    $errores['empleado_id'] = 'El empleado se encuentra inactivo';
                }
            }
        }

        // Las fechas deben existir de verdad y la final no puede ser menor a la inicial
        $errores = array_merge($errores, $this->validarFechas($d['fecha_inicio'], $d['fecha_fin'], $errores));

        // No se permite cruzar fechas con otra incapacidad del mismo empleado (las rechazadas no cuentan)
        if (!isset($errores['empleado_id']) && !isset($errores['fecha_inicio']) && !isset($errores['fecha_fin'])) {
            $consulta = Incapacidad::where('empleado_id', $d['empleado_id'])
                ->where('estado', '!=', 'rechazada')
                ->where('fecha_inicio', '<=', $d['fecha_fin'])
                ->where('fecha_fin', '>=', $d['fecha_inicio']);

            if ($idActual !== null) {
                $consulta->where('id', '!=', $idActual);
            }

            $cruce = $consulta->first();

            if ($cruce) {
                $errores['fecha_inicio'] = 'El empleado ya tiene una incapacidad entre ' . $cruce->fecha_inicio . ' y ' . $cruce->fecha_fin;
            }
        }

        return $errores;
    }


    // Valida las dos fechas y devuelve solo los errores de fecha_inicio y fecha_fin
    // $previos trae los errores ya encontrados (por ejemplo "obligatorio") para no repetirlos
    private function validarFechas($inicio, $fin, $previos)
    {
        $errores = [];

        if (!isset($previos['fecha_inicio'])) {
            if (!$this->fechaReal($inicio)) {
                $errores['fecha_inicio'] = 'Debe ser una fecha real con formato AAAA-MM-DD';
            } elseif ($inicio < '2000-01-01') {
                $errores['fecha_inicio'] = 'La fecha de inicio no puede ser anterior al año 2000';
            }
        }

        if (!isset($previos['fecha_fin'])) {
            if (!$this->fechaReal($fin)) {
                $errores['fecha_fin'] = 'Debe ser una fecha real con formato AAAA-MM-DD';
            }
        }

        // Solo se compara si las dos fechas son validas
        if (!isset($previos['fecha_inicio']) && !isset($previos['fecha_fin']) && !isset($errores['fecha_inicio']) && !isset($errores['fecha_fin'])) {
            if ($fin < $inicio) {
                $errores['fecha_fin'] = 'La fecha fin no puede ser menor a la fecha inicio';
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


    // Cuenta los dias de la incapacidad incluyendo el primero y el ultimo (del 1 al 5 son 5 dias)
    private function contarDias($inicio, $fin)
    {
        $diferencia = (new \DateTime($inicio))->diff(new \DateTime($fin));

        return $diferencia->days + 1;
    }


    // Agrega a cada incapacidad el nombre y el documento del empleado, consultando la base de ms-empleados una sola vez
    private function agregarEmpleados($filas)
    {
        $ids = [];

        foreach ($filas as $fila) {
            $ids[] = $fila['empleado_id'];
        }

        $empleados = Empleado::whereIn('id', array_unique($ids))->get()->keyBy('id');

        foreach ($filas as $i => $fila) {
            $empleado = $empleados->get($fila['empleado_id']);

            if ($empleado) {
                $filas[$i]['empleado'] = $empleado->nombres . ' ' . $empleado->apellidos;
                $filas[$i]['empleado_documento'] = $empleado->documento;
            } else {
                $filas[$i]['empleado'] = 'Empleado no disponible';
                $filas[$i]['empleado_documento'] = null;
            }
        }

        return $filas;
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
