<?php

namespace App\Controllers;

use App\Models\Empleado;

// Controlador de empleados (las rutas se registran en app/Routes/web.php)
class EmpleadoController
{
    // GET /empleados: lista los empleados, con filtros opcionales por documento, area y estado
    public function listar($req, $res)
    {
        $filtros = $req->getQueryParams();
        $consulta = Empleado::query();

        $documento = $this->texto($filtros, 'documento');
        $area = $this->texto($filtros, 'area');
        $estado = $this->texto($filtros, 'estado');

        if ($documento != '') {
            $consulta->where('documento', 'like', '%' . $documento . '%');
        }

        if ($area != '') {
            $consulta->where('area', 'like', '%' . $area . '%');
        }

        if ($estado != '') {
            if ($estado != 'activo' && $estado != 'inactivo') {
                return $this->responder($res, false, 'El estado debe ser "activo" o "inactivo"', null, 422);
            }

            $consulta->where('estado', $estado);
        }

        $empleados = $consulta->orderBy('id', 'desc')->get()->toArray();

        return $this->responder($res, true, 'Listado de empleados', $empleados, 200);
    }


    // POST /empleados: registra un empleado nuevo
    public function crear($req, $res)
    {
        $datos = $req->getParsedBody();

        // Si el JSON llega vacio o mal formado, Slim entrega null
        if (!is_array($datos)) {
            return $this->responder($res, false, 'El cuerpo de la petición debe ser un JSON válido', null, 400);
        }

        $campos = ['nombres', 'apellidos', 'documento', 'correo', 'telefono', 'cargo', 'area', 'fecha_ingreso'];
        $limpios = [];

        foreach ($campos as $campo) {
            $limpios[$campo] = $this->texto($datos, $campo);
        }

        $limpios['correo'] = mb_strtolower($limpios['correo']);

        $errores = $this->validarDatos($limpios, null);

        if (count($errores) > 0) {
            return $this->responder($res, false, 'Los datos enviados no son válidos', null, 422, $errores);
        }

        // El estado queda "activo" por defecto en la base; fresh() lo trae ya cargado
        $empleado = Empleado::create($limpios)->fresh();

        return $this->responder($res, true, 'Empleado registrado correctamente', $empleado->toArray(), 201);
    }


    // Revisa los campos y devuelve un arreglo campo => mensaje (vacio si todo esta bien)
    // $idActual sirve para ignorar al propio empleado en la busqueda de duplicados (lo usara la edicion)
    private function validarDatos($d, $idActual)
    {
        $errores = [];

        // Campos obligatorios
        foreach ($d as $campo => $valor) {
            if ($valor == '') {
                $errores[$campo] = 'Este campo es obligatorio';
            }
        }

        // Longitud maxima segun la base de datos
        $maximos = [
            'nombres' => 100,
            'apellidos' => 100,
            'documento' => 30,
            'correo' => 150,
            'telefono' => 30,
            'cargo' => 100,
            'area' => 100
        ];

        foreach ($maximos as $campo => $maximo) {
            if (!isset($errores[$campo]) && mb_strlen($d[$campo]) > $maximo) {
                $errores[$campo] = 'No puede superar los ' . $maximo . ' caracteres';
            }
        }

        // Formato del documento, el correo y el telefono
        if (!isset($errores['documento']) && !preg_match('/^[0-9A-Za-z]{5,30}$/', $d['documento'])) {
            $errores['documento'] = 'Debe tener entre 5 y 30 caracteres alfanuméricos';
        }

        if (!isset($errores['correo']) && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'El correo electrónico no es válido';
        }

        if (!isset($errores['telefono']) && !preg_match('/^\+?[0-9]{7,15}$/', $d['telefono'])) {
            $errores['telefono'] = 'Debe tener entre 7 y 15 dígitos (puede iniciar con +)';
        }

        // La fecha debe existir de verdad, no ser futura y no ser anterior a 1950
        if (!isset($errores['fecha_ingreso'])) {
            $fecha = \DateTime::createFromFormat('Y-m-d', $d['fecha_ingreso']);

            if (!$fecha || $fecha->format('Y-m-d') != $d['fecha_ingreso']) {
                $errores['fecha_ingreso'] = 'Debe ser una fecha real con formato AAAA-MM-DD';
            } elseif ($d['fecha_ingreso'] > date('Y-m-d')) {
                $errores['fecha_ingreso'] = 'La fecha de ingreso no puede ser futura';
            } elseif ($d['fecha_ingreso'] < '1950-01-01') {
                $errores['fecha_ingreso'] = 'La fecha de ingreso no puede ser anterior a 1950';
            }
        }

        // Documento y correo no se pueden repetir
        if (!isset($errores['documento'])) {
            $consulta = Empleado::where('documento', $d['documento']);

            if ($idActual !== null) {
                $consulta->where('id', '!=', $idActual);
            }

            if ($consulta->exists()) {
                $errores['documento'] = 'Ya existe un empleado con este documento';
            }
        }

        if (!isset($errores['correo'])) {
            $consulta = Empleado::where('correo', $d['correo']);

            if ($idActual !== null) {
                $consulta->where('id', '!=', $idActual);
            }

            if ($consulta->exists()) {
                $errores['correo'] = 'Ya existe un empleado con este correo';
            }
        }

        return $errores;
    }


    // Devuelve el valor de un campo como texto sin espacios, o '' si no existe o no es texto
    private function texto($datos, $campo)
    {
        if (isset($datos[$campo]) && is_string($datos[$campo])) {
            return trim($datos[$campo]);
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
