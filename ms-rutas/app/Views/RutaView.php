<?php

namespace App\Views;

use App\Models\Ruta;
use Illuminate\Support\Collection;

/** VISTA  forma en que una ruta sale hacia el frontend */
class RutaView
{
    public static function item(Ruta $r): array
    {
        return [
            'id'              => $r->id,
            'ciudad_origen'   => $r->ciudad_origen,
            'ciudad_destino'  => $r->ciudad_destino,
            'nombre'          => $r->ciudad_origen . ' → ' . $r->ciudad_destino,
            'distancia'       => (float) $r->distancia,
            'tiempo_estimado' => $r->tiempo_estimado,
            'observaciones'   => $r->observaciones,
        ];
    }

    public static function coleccion(Collection $rutas): array
    {
        return $rutas->map(fn (Ruta $r) => self::item($r))->values()->all();
    }
}
