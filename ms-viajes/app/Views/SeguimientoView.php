<?php

namespace App\Views;

use App\Models\Seguimiento;
use Illuminate\Support\Collection;

/** VISTA  forma en que un evento del historial sale hacia el frontend */
class SeguimientoView
{
    public static function item(Seguimiento $s): array
    {
        [$codigo, $nombre, $descripcion] = $s->desglosarNovedad();

        return [
            'id'          => $s->id,
            'fecha'       => (string) $s->fecha,
            'hora'        => substr((string) $s->hora, 0, 5),
            'estado'      => $s->estado,
            'tipo'        => $codigo,
            'tipo_texto'  => $nombre,
            'descripcion' => $descripcion,
        ];
    }

    public static function coleccion(Collection $eventos): array
    {
        return $eventos->map(fn (Seguimiento $s) => self::item($s))->values()->all();
    }
}
