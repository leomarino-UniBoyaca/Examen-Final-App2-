<?php

namespace App\Config;

// Lee el archivo .env y guarda cada valor en $_ENV
class Env
{
    public static function cargar($ruta)
    {
        if (!file_exists($ruta)) {
            return;
        }

        $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lineas as $linea) {
            $linea = trim($linea);

            // Se omiten los comentarios y las lineas sin signo igual
            if (str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                continue;
            }

            $partes = explode('=', $linea, 2);
            $nombre = trim($partes[0]);
            $valor = trim($partes[1], " \t\"'");

            $_ENV[$nombre] = $valor;
        }
    }

    // Devuelve un valor del .env o el valor por defecto si no existe
    public static function obtener($nombre, $defecto = null)
    {
        if (isset($_ENV[$nombre])) {
            return $_ENV[$nombre];
        }

        return $defecto;
    }
}
