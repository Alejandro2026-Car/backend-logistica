<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * MODELO  tabla programaciones_viajes (db_rutas)
 * Contiene las reglas de negocio de la programación de viajes.
 */
class ProgramacionViaje extends Model
{
    protected $table = 'programaciones_viajes';

    public const ESTADOS = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];

    /** Estados en los que el viaje todavía ocupa al conductor y al vehículo. */
    public const ESTADOS_ACTIVOS = ['programado', 'en_transito', 'retrasado'];

    public const CAMPOS = [
        'conductor_id', 'vehiculo_id', 'ruta_id', 'fecha_salida',
        'hora_salida', 'fecha_estimada_llegada', 'observaciones',
    ];

    protected $fillable = [
        'conductor_id', 'vehiculo_id', 'ruta_id', 'fecha_salida',
        'hora_salida', 'fecha_estimada_llegada', 'observaciones', 'estado',
    ];

    // ---------- Relaciones (conductor y vehículo viven en otras bases, de solo lectura) ----------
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

    // ---------- Búsqueda: conductor, vehículo, estado y fecha de salida ----------
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        if (!empty($filtros['conductor_id'])) {
            $query->where('conductor_id', (int) $filtros['conductor_id']);
        }
        if (!empty($filtros['vehiculo_id'])) {
            $query->where('vehiculo_id', (int) $filtros['vehiculo_id']);
        }
        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }
        if (!empty($filtros['fecha'])) {
            $query->where('fecha_salida', $filtros['fecha']);
        }

        return $query;
    }

    /** Deja solo los campos permitidos. El estado nunca lo envía el usuario. */
    public static function limpiar(array $datos): array
    {
        $limpio = [];

        foreach (self::CAMPOS as $campo) {
            if (isset($datos[$campo]) && is_scalar($datos[$campo])) {
                $limpio[$campo] = trim((string) $datos[$campo]);
            }
        }

        // "06:00" -> "06:00:00"
        if (isset($limpio['hora_salida']) && preg_match('/^\d{2}:\d{2}$/', $limpio['hora_salida'])) {
            $limpio['hora_salida'] .= ':00';
        }

        if (array_key_exists('observaciones', $limpio) && $limpio['observaciones'] === '') {
            $limpio['observaciones'] = null;
        }

        return $limpio;
    }

    /**
     * Valida una programación (nueva o reprogramada).
     * @param int|null $ignorarId  id de la programación que se reprograma (para no cruzarse consigo misma)
     * @return array<string,string> errores por campo (vacío = todo bien)
     */
    public static function validar(array $datos, ?int $ignorarId = null): array
    {
        $d = self::limpiar($datos);
        $errores = [];

        // ---- Obligatorios ----
        $obligatorios = [
            'conductor_id'           => 'Seleccione un conductor',
            'vehiculo_id'            => 'Seleccione un vehículo',
            'ruta_id'                => 'Seleccione una ruta',
            'fecha_salida'           => 'La fecha de salida es obligatoria',
            'hora_salida'            => 'La hora de salida es obligatoria',
            'fecha_estimada_llegada' => 'La fecha estimada de llegada es obligatoria',
        ];

        foreach ($obligatorios as $campo => $mensaje) {
            if (($d[$campo] ?? '') === '') {
                $errores[$campo] = $mensaje;
            }
        }

        foreach (['conductor_id', 'vehiculo_id', 'ruta_id'] as $campo) {
            if (!isset($errores[$campo]) && !ctype_digit($d[$campo])) {
                $errores[$campo] = 'Valor no válido';
            }
        }

        // ---- Fechas y hora ----
        foreach (['fecha_salida', 'fecha_estimada_llegada'] as $campo) {
            if (!isset($errores[$campo]) && !self::fechaValida($d[$campo])) {
                $errores[$campo] = 'La fecha debe tener el formato AAAA-MM-DD';
            }
        }

        if (!isset($errores['hora_salida']) && !preg_match('/^([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $d['hora_salida'])) {
            $errores['hora_salida'] = 'La hora debe tener el formato HH:MM';
        }

        if (!isset($errores['fecha_salida']) && $d['fecha_salida'] < date('Y-m-d')) {
            $errores['fecha_salida'] = 'La fecha de salida no puede ser anterior a hoy';
        }

        if (!isset($errores['fecha_salida']) && !isset($errores['fecha_estimada_llegada'])
            && $d['fecha_estimada_llegada'] < $d['fecha_salida']) {
            $errores['fecha_estimada_llegada'] = 'La llegada no puede ser anterior a la salida';
        }

        if (mb_strlen((string) ($d['observaciones'] ?? '')) > 500) {
            $errores['observaciones'] = 'Máximo 500 caracteres';
        }

        // ---- Conductor, vehículo y ruta: existencia y estado ----
        $conductor = null;
        if (!isset($errores['conductor_id'])) {
            $conductor = Conductor::find($d['conductor_id']);

            if (!$conductor) {
                $errores['conductor_id'] = 'El conductor no existe';
            } elseif ($conductor->estado === 'inactivo') {
                $errores['conductor_id'] = 'El conductor está inactivo';
            }
        }

        if (!isset($errores['vehiculo_id'])) {
            $vehiculo = Vehiculo::find($d['vehiculo_id']);

            if (!$vehiculo) {
                $errores['vehiculo_id'] = 'El vehículo no existe';
            } elseif ($vehiculo->estado === 'mantenimiento') {
                $errores['vehiculo_id'] = 'El vehículo está en mantenimiento';
            } elseif ($vehiculo->estado === 'inactivo') {
                $errores['vehiculo_id'] = 'El vehículo está inactivo';
            }
        }

        if (!isset($errores['ruta_id']) && !Ruta::find($d['ruta_id'])) {
            $errores['ruta_id'] = 'La ruta no existe';
        }

        // ---- La licencia debe seguir vigente hasta la llegada ----
        if ($conductor && !isset($errores['conductor_id']) && !isset($errores['fecha_estimada_llegada'])) {
            $vence = (string) $conductor->fecha_vencimiento_licencia;

            if ($vence < $d['fecha_estimada_llegada']) {
                $errores['conductor_id'] = "La licencia del conductor vence el $vence, antes de terminar el viaje";
            }
        }

        // ---- Disponibilidad: sin cruce de fechas con otros viajes activos ----
        $fechasOk = !isset($errores['fecha_salida']) && !isset($errores['fecha_estimada_llegada']);

        if ($fechasOk && !isset($errores['conductor_id'])
            && self::hayCruce('conductor_id', (int) $d['conductor_id'], $d['fecha_salida'], $d['fecha_estimada_llegada'], $ignorarId)) {
            $errores['conductor_id'] = 'El conductor ya tiene un viaje programado en esas fechas';
        }

        if ($fechasOk && !isset($errores['vehiculo_id'])
            && self::hayCruce('vehiculo_id', (int) $d['vehiculo_id'], $d['fecha_salida'], $d['fecha_estimada_llegada'], $ignorarId)) {
            $errores['vehiculo_id'] = 'El vehículo ya tiene un viaje programado en esas fechas';
        }

        return $errores;
    }

    /**
     * ¿Hay otro viaje activo del mismo conductor/vehículo cuyas fechas se solapan?
     * Se compara por días completos (la tabla solo guarda la hora de salida).
     */
    private static function hayCruce(string $columna, int $valor, string $salida, string $llegada, ?int $ignorarId): bool
    {
        return self::where($columna, $valor)
            ->whereIn('estado', self::ESTADOS_ACTIVOS)
            ->where('fecha_salida', '<=', $llegada)
            ->where('fecha_estimada_llegada', '>=', $salida)
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->exists();
    }

    private static function fechaValida(string $fecha): bool
    {
        $f = \DateTime::createFromFormat('Y-m-d', $fecha);

        return $f && $f->format('Y-m-d') === $fecha;
    }
}
