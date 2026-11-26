<?php

namespace App\Views;

use Psr\Http\Message\ResponseInterface;

/**
 * VISTA base del backend.
 * Como la API no devuelve HTML, la "vista" es la representación JSON.
 * Los controladores nunca arman JSON a mano: siempre pasan por aquí.
 *
 * Formato:  { "success": bool, "message": string, "data": mixed, "errors": {campo: mensaje}? }
 */
class JsonView
{
    public static function exito(ResponseInterface $response, string $mensaje, mixed $data = null, int $status = 200): ResponseInterface
    {
        return self::responder($response, true, $mensaje, $data, null, $status);
    }

    public static function error(ResponseInterface $response, string $mensaje, int $status = 400, ?array $errores = null): ResponseInterface
    {
        return self::responder($response, false, $mensaje, null, $errores, $status);
    }

    public static function responder(
        ResponseInterface $response,
        bool $exito,
        string $mensaje,
        mixed $data = null,
        ?array $errores = null,
        int $status = 200
    ): ResponseInterface {
        $cuerpo = ['success' => $exito, 'message' => $mensaje, 'data' => $data];

        if ($errores !== null) {
            $cuerpo['errors'] = $errores;
        }

        $response->getBody()->write(json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
