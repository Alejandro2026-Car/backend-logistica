<?php

namespace App\Views;

use App\Models\Vehiculo;
use Illuminate\Support\Collection;

/** VISTA  forma en que un vehículo sale hacia el frontend */
class VehiculoView
{
    public static function item(Vehiculo $v): array
    {
        return [
            'id'              => $v->id,
            'placa'           => $v->placa,
            'tipo_vehiculo'   => $v->tipo_vehiculo,
            'capacidad_carga' => (float) $v->capacidad_carga,
            'modelo'          => $v->modelo,
            'marca'           => $v->marca,
            'estado'          => $v->estado,
        ];
    }

    public static function coleccion(Collection $vehiculos): array
    {
        return $vehiculos->map(fn (Vehiculo $v) => self::item($v))->values()->all();
    }
}
