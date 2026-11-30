<?php

namespace App\Services;

use App\Models\ProgramacionViaje;

/**
 * Único lugar donde ms-viajes escribe en las bases de conductores y vehículos.
 * Se puede desactivar con SINCRONIZAR_RECURSOS=false en el .env.
 */
class SincronizadorRecursos
{
    public static function activo(): bool
    {
        return filter_var($_ENV['SINCRONIZAR_RECURSOS'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
    }

    /** Al iniciar el viaje: conductor y vehículo pasan a "en_ruta". */
    public function marcarEnRuta(ProgramacionViaje $viaje): void
    {
        if (!self::activo()) {
            return;
        }

        foreach ([$viaje->conductor, $viaje->vehiculo] as $recurso) {
            if ($recurso) {
                $recurso->estado = 'en_ruta';
                $recurso->save();
            }
        }
    }

    /** Al terminar o cancelar un viaje en curso: vuelven a "disponible" (sin pisar mantenimiento o inactivo). */
    public function liberar(ProgramacionViaje $viaje): void
    {
        if (!self::activo()) {
            return;
        }

        foreach ([$viaje->conductor, $viaje->vehiculo] as $recurso) {
            if ($recurso && $recurso->estado === 'en_ruta') {
                $recurso->estado = 'disponible';
                $recurso->save();
            }
        }
    }
}
