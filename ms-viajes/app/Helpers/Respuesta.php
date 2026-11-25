<?php

namespace App\Helpers;

use Psr\Http\Message\ResponseInterface;

/**
 * Formato único de respuesta para todos los microservicios:
 * { "success": bool, "message": string, "data": mixed }
 */
class Respuesta
{
    public static function json(
        ResponseInterface $response,
        bool $exito,
        string $mensaje,
        mixed $data = null,
        int $status = 200
    ): ResponseInterface {
        $response->getBody()->write(json_encode([
            'success' => $exito,
            'message' => $mensaje,
            'data'    => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
