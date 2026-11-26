<?php

namespace App\Views;

use App\Models\Conductor;
use Illuminate\Support\Collection;

/** VISTA  forma en que un conductor sale hacia el frontend */
class ConductorView
{
    public static function item(Conductor $c): array
    {
        return [
            'id'                         => $c->id,
            'nombres'                    => $c->nombres,
            'apellidos'                  => $c->apellidos,
            'nombre_completo'            => trim($c->nombres . ' ' . $c->apellidos),
            'documento'                  => $c->documento,
            'telefono'                   => $c->telefono,
            'correo'                     => $c->correo,
            'numero_licencia'            => $c->numero_licencia,
            'categoria_licencia'         => $c->categoria_licencia,
            'fecha_vencimiento_licencia' => (string) $c->fecha_vencimiento_licencia,
            'licencia_vigente'           => (string) $c->fecha_vencimiento_licencia >= date('Y-m-d'),
            'estado'                     => $c->estado,
        ];
    }

    public static function coleccion(Collection $conductores): array
    {
        return $conductores->map(fn (Conductor $c) => self::item($c))->values()->all();
    }
}
