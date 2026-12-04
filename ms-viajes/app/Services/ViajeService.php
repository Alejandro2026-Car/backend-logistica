<?php

namespace App\Services;

use App\Models\ProgramacionViaje;
use App\Models\Seguimiento;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Lógica de negocio que toca tablas de varios servicios a la vez.
 * Las VALIDACIONES ya se hicieron antes (en el modelo); aquí solo se aplican los cambios:
 *   1. estado de la programación   2. fila de historial   3. conductor y vehículo
 */
class ViajeService
{
    private SincronizadorRecursos $recursos;

    public function __construct()
    {
        $this->recursos = new SincronizadorRecursos();
    }

    /**
     * Aplica un cambio de estado. Todo ocurre en UNA transacción: si algo falla, no queda nada a medias.
     */
    public function cambiarEstado(ProgramacionViaje $viaje, string $nuevo, ?string $novedad = null): Seguimiento
    {
        return Capsule::connection()->transaction(function () use ($viaje, $nuevo, $novedad) {
            $anterior = $viaje->estado;

            $viaje->estado = $nuevo;
            $viaje->save();

            $seguimiento = $this->registrar($viaje, $nuevo, trim((string) $novedad) ?: $this->textoPorDefecto($anterior, $nuevo));

            $viaje->loadMissing(['conductor', 'vehiculo']);

            if ($nuevo === 'en_transito' && $anterior === 'programado') {
                $this->recursos->marcarEnRuta($viaje);
            } elseif (in_array($nuevo, ['finalizado', 'cancelado'], true) && in_array($anterior, ['en_transito', 'retrasado'], true)) {
                $this->recursos->liberar($viaje);
            }

            return $seguimiento;
        });
    }

    /** Registra una novedad. Un "retraso" en un viaje en tránsito lo pasa a "retrasado". */
    public function registrarNovedad(ProgramacionViaje $viaje, string $tipo, string $descripcion): Seguimiento
    {
        $texto = '[' . Seguimiento::TIPOS[$tipo] . '] ' . trim($descripcion);

        if ($tipo === 'retraso' && $viaje->estado === 'en_transito') {
            return $this->cambiarEstado($viaje, 'retrasado', $texto);
        }

        return $this->registrar($viaje, $viaje->estado, $texto);
    }

    private function registrar(ProgramacionViaje $viaje, string $estado, ?string $novedad): Seguimiento
    {
        return Seguimiento::create([
            'programacion_viaje_id' => $viaje->id,
            'fecha'                 => date('Y-m-d'),
            'hora'                  => date('H:i:s'),
            'estado'                => $estado,
            'novedad'               => $novedad,
        ]);
    }

    private function textoPorDefecto(string $anterior, string $nuevo): string
    {
        return match ($nuevo) {
            'en_transito' => $anterior === 'programado' ? 'Viaje iniciado' : 'Viaje reanudado',
            'retrasado'   => 'Viaje retrasado',
            'finalizado'  => 'Viaje finalizado',
            'cancelado'   => 'Viaje cancelado',
            default       => '',
        };
    }
}
