<?php

namespace App\Views;

use App\Models\ProgramacionViaje;
use Illuminate\Support\Collection;

/** VISTA  forma en que un viaje sale hacia el frontend (con nombres legibles) */
class ViajeView
{
    public static function item(ProgramacionViaje $v): array
    {
        return [
            'id'                     => $v->id,
            'conductor'              => $v->conductor ? trim($v->conductor->nombres . ' ' . $v->conductor->apellidos) : null,
            'vehiculo'               => $v->vehiculo?->placa,
            'ruta'                   => $v->ruta ? $v->ruta->ciudad_origen . ' → ' . $v->ruta->ciudad_destino : null,
            'fecha_salida'           => (string) $v->fecha_salida,
            'hora_salida'            => substr((string) $v->hora_salida, 0, 5),
            'fecha_estimada_llegada' => (string) $v->fecha_estimada_llegada,
            'observaciones'          => $v->observaciones,
            'estado'                 => $v->estado,
        ];
    }

    public static function coleccion(Collection $viajes): array
    {
        return $viajes->map(fn (ProgramacionViaje $v) => self::item($v))->values()->all();
    }
}
