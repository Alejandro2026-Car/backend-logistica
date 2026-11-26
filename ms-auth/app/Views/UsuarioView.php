<?php

namespace App\Views;

use App\Models\Usuario;

/** VISTA  decide qué datos del usuario se muestran al frontend */
class UsuarioView
{
    public static function item(Usuario $usuario): array
    {
        return [
            'id'      => $usuario->id,
            'nombre'  => $usuario->nombre,
            'correo'  => $usuario->correo,
            'usuario' => $usuario->usuario,
            'rol'     => $usuario->rol,
        ];
    }
}
