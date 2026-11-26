<?php

namespace App\Middleware;

use App\Models\Usuario;
use App\Views\JsonView;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response;

/**
 * Valida el header "Authorization: Bearer <token>":
 *  1. que el token exista
 *  2. que la sesión esté activa
 *  3. que el usuario esté activo
 * Idéntico en los 5 microservicios; cada uno lee la tabla usuarios (db_auth).
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandler $handler): ResponseInterface
    {
        $token = null;

        if (preg_match('/^Bearer\s+(.+)$/i', $request->getHeaderLine('Authorization'), $m)) {
            $token = trim($m[1]);
        }

        if (!$token) {
            return $this->noAutorizado('Token no proporcionado');
        }

        $usuario = Usuario::where('token', $token)->first();

        if (!$usuario || !$usuario->sesion_activa || $usuario->estado !== 'activo') {
            return $this->noAutorizado('Sesión inválida o expirada');
        }

        return $handler->handle($request->withAttribute('usuario', $usuario));
    }

    private function noAutorizado(string $mensaje): ResponseInterface
    {
        return JsonView::error(new Response(), $mensaje, 401);
    }
}
