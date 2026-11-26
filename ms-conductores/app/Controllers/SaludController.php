<?php

namespace App\Controllers;

use App\Views\JsonView;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * CONTROLADOR  GET /api/<servicio>/salud
 * Comprueba que el servicio y su base de datos están arriba.
 */
class SaludController
{
    public function __invoke(Request $request, Response $response): Response
    {
        $conectada = true;

        try {
            Capsule::connection()->getPdo();
        } catch (\Throwable $e) {
            $conectada = false;
        }

        return JsonView::responder(
            $response,
            $conectada,
            $conectada ? 'Servicio en línea' : 'Servicio activo, pero sin conexión a la base de datos',
            [
                'servicio'   => $_ENV['APP_NAME'] ?? 'ms',
                'base_datos' => $conectada ? 'conectada' : 'sin conexión',
            ],
            null,
            $conectada ? 200 : 503
        );
    }
}
