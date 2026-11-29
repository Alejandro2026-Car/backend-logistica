<?php

namespace App\Views;

use App\Models\ProgramacionViaje;
use Illuminate\Support\Collection;

/** VISTA  forma en que una programación sale hacia el frontend (ya con nombres legibles) */
class ProgramacionView
{
    public static function item(ProgramacionViaje $p): array
    {
        return [
            'id'                     => $p->id,
            'conductor_id'           => $p->conductor_id,
            'vehiculo_id'            => $p->vehiculo_id,
            'ruta_id'                => $p->ruta_id,
            'conductor'              => $p->conductor ? trim($p->conductor->nombres . ' ' . $p->conductor->apellidos) : null,
            'vehiculo'               => $p->vehiculo?->placa,
            'ruta'                   => $p->ruta ? $p->ruta->ciudad_origen . ' → ' . $p->ruta->ciudad_destino : null,
            'tiempo_estimado'        => $p->ruta?->tiempo_estimado,
            'fecha_salida'           => (string) $p->fecha_salida,
            'hora_salida'            => substr((string) $p->hora_salida, 0, 5),
            'fecha_estimada_llegada' => (string) $p->fecha_estimada_llegada,
            'observaciones'          => $p->observaciones,
            'estado'                 => $p->estado,
        ];
    }

    public static function coleccion(Collection $programaciones): array
    {
        return $programaciones->map(fn (ProgramacionViaje $p) => self::item($p))->values()->all();
    }
}
