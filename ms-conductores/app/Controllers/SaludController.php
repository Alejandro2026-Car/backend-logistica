<?php

namespace App\Controllers;

use App\Helpers\Respuesta;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * GET /api/<servicio>/salud
 * Sirve para comprobar que el servicio y su base de datos están arriba.
 */
class SaludController
{
    public function __invoke(Request $request, Response $response): Response
    {
        $conectada = true;
        $detalle = 'conectada';

        try {
            Capsule::connection()->getPdo();
        } catch (\Throwable $e) {
            $conectada = false;
            $detalle = 'sin conexión';
        }

        return Respuesta::json(
            $response,
            $conectada,
            $conectada ? 'Servicio en línea' : 'Servicio activo, pero sin conexión a la base de datos',
            [
                'servicio'   => $_ENV['APP_NAME'] ?? 'ms',
                'base_datos' => $detalle,
            ],
            $conectada ? 200 : 503
        );
    }
}
