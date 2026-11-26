<?php

namespace App\Controllers;

use App\Models\Usuario;
use App\Views\JsonView;
use App\Views\UsuarioView;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/** CONTROLADOR  recibe la petición, usa el modelo y responde con la vista */
class AuthController
{
    /** POST /api/auth/login  { "usuario": "admin|correo", "contrasena": "..." } */
    public function login(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];
        $identificador = trim((string) ($datos['usuario'] ?? ''));
        $contrasena = (string) ($datos['contrasena'] ?? '');

        if ($identificador === '' || $contrasena === '') {
            return JsonView::error($response, 'Usuario y contraseña son obligatorios', 422);
        }

        $usuario = Usuario::where('usuario', $identificador)
            ->orWhere('correo', $identificador)
            ->first();

        if (!$usuario || !$this->contrasenaValida($contrasena, $usuario->contrasena)) {
            return JsonView::error($response, 'Credenciales incorrectas', 401);
        }

        if ($usuario->estado !== 'activo') {
            return JsonView::error($response, 'El usuario está inactivo', 403);
        }

        $usuario->token = bin2hex(random_bytes(32));
        $usuario->sesion_activa = true;
        $usuario->save();

        return JsonView::exito($response, 'Inicio de sesión correcto', [
            'token'   => $usuario->token,
            'usuario' => UsuarioView::item($usuario),
        ]);
    }

    /** POST /api/auth/logout  (requiere token) */
    public function logout(Request $request, Response $response): Response
    {
        $usuario = $request->getAttribute('usuario');

        $usuario->token = null;
        $usuario->sesion_activa = false;
        $usuario->save();

        return JsonView::exito($response, 'Sesión cerrada correctamente');
    }

    /** GET /api/auth/validar  (requiere token) */
    public function validar(Request $request, Response $response): Response
    {
        return JsonView::exito($response, 'Sesión activa', [
            'usuario' => UsuarioView::item($request->getAttribute('usuario')),
        ]);
    }

    /**
     * El script entregado guarda contraseñas en texto plano ('admin123').
     * Si más adelante se guardan con password_hash, también funciona.
     */
    private function contrasenaValida(string $ingresada, string $guardada): bool
    {
        if (str_starts_with($guardada, '$2y$') || str_starts_with($guardada, '$argon')) {
            return password_verify($ingresada, $guardada);
        }

        return hash_equals($guardada, $ingresada);
    }
}
