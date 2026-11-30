<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * MODELO  Un "viaje" es una programación (db_rutas.programaciones_viajes) vista desde el seguimiento.
 * Aquí viven las reglas de los estados del viaje.
 */
class ProgramacionViaje extends Model
{
    protected $connection = 'rutas';

    protected $table = 'programaciones_viajes';

    public const ESTADOS = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];

    /** Cambios de estado permitidos. Finalizado y cancelado son definitivos. */
    public const TRANSICIONES = [
        'programado'  => ['en_transito', 'cancelado'],
        'en_transito' => ['retrasado', 'finalizado', 'cancelado'],
        'retrasado'   => ['en_transito', 'finalizado', 'cancelado'],
    ];

    private const NOMBRES = [
        'programado'  => 'programado',
        'en_transito' => 'en tránsito',
        'retrasado'   => 'retrasado',
        'finalizado'  => 'finalizado',
        'cancelado'   => 'cancelado',
    ];

    // ---------- Relaciones ----------
    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Conductor::class, 'conductor_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    /** El historial vive en la base propia de ms-viajes (db_viajes). */
    public function seguimientos(): HasMany
    {
        return $this->hasMany(Seguimiento::class, 'programacion_viaje_id');
    }

    // ---------- Búsqueda ----------
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }
        if (!empty($filtros['fecha'])) {
            $query->where('fecha_salida', $filtros['fecha']);
        }
        if (!empty($filtros['conductor_id'])) {
            $query->where('conductor_id', (int) $filtros['conductor_id']);
        }
        if (!empty($filtros['vehiculo_id'])) {
            $query->where('vehiculo_id', (int) $filtros['vehiculo_id']);
        }

        return $query;
    }

    // ---------- Reglas de estado ----------

    /** @return string|null mensaje si el cambio de estado NO está permitido */
    public function errorDeTransicion(string $nuevo): ?string
    {
        $actual = $this->estado;

        if ($nuevo === 'programado') {
            return 'Un viaje no puede volver a programado; use la reprogramación';
        }

        if (in_array($actual, ['finalizado', 'cancelado'], true)) {
            if ($actual === 'cancelado' && $nuevo === 'en_transito') {
                return 'No se puede iniciar un viaje cancelado';
            }

            return 'El viaje está ' . self::NOMBRES[$actual] . ' y no admite más cambios';
        }

        if ($nuevo === $actual) {
            return 'El viaje ya está ' . self::NOMBRES[$actual];
        }

        if ($nuevo === 'finalizado' && $actual === 'programado') {
            return 'No se puede finalizar un viaje que no ha sido iniciado';
        }

        if (!in_array($nuevo, self::TRANSICIONES[$actual] ?? [], true)) {
            return 'No se permite pasar de ' . self::NOMBRES[$actual] . ' a ' . self::NOMBRES[$nuevo];
        }

        return null;
    }

    /** @return string|null mensaje si el viaje NO puede iniciarse ahora */
    public function errorAlIniciar(): ?string
    {
        if ($this->estado === 'cancelado') {
            return 'No se puede iniciar un viaje cancelado';
        }
        if ($this->estado !== 'programado') {
            return 'Solo se puede iniciar un viaje programado (estado actual: ' . self::NOMBRES[$this->estado] . ')';
        }

        $conductor = $this->conductor;
        $vehiculo = $this->vehiculo;

        if (!$conductor) {
            return 'El conductor de este viaje ya no existe';
        }
        if ($conductor->estado === 'inactivo') {
            return 'El conductor está inactivo';
        }
        if ($conductor->estado === 'en_ruta') {
            return 'El conductor ya está en ruta con otro viaje';
        }

        if (!$vehiculo) {
            return 'El vehículo de este viaje ya no existe';
        }
        if (in_array($vehiculo->estado, ['mantenimiento', 'inactivo'], true)) {
            return 'El vehículo está en ' . $vehiculo->estado;
        }
        if ($vehiculo->estado === 'en_ruta') {
            return 'El vehículo ya está en ruta con otro viaje';
        }

        return null;
    }
}
