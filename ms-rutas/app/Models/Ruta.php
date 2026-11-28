<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * MODELO  tabla rutas (db_rutas)
 * Aquí viven los datos, las búsquedas y las reglas de negocio (validaciones).
 */
class Ruta extends Model
{
    protected $table = 'rutas';

    public const CAMPOS = [
        'ciudad_origen', 'ciudad_destino', 'distancia', 'tiempo_estimado', 'observaciones',
    ];

    protected $fillable = self::CAMPOS;

    /** Una ruta puede tener muchas programaciones de viaje. */
    public function programaciones()
    {
        return $this->hasMany(ProgramacionViaje::class, 'ruta_id');
    }

    /**
     * Búsqueda por ciudad (parámetros de la URL):
     *   ?ciudad=  coincide con origen O destino
     *   ?origen=  solo origen      ?destino=  solo destino
     */
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        if (!empty($filtros['ciudad'])) {
            $texto = '%' . trim($filtros['ciudad']) . '%';
            $query->where(function ($q) use ($texto) {
                $q->where('ciudad_origen', 'like', $texto)
                  ->orWhere('ciudad_destino', 'like', $texto);
            });
        }
        if (!empty($filtros['origen'])) {
            $query->where('ciudad_origen', 'like', '%' . trim($filtros['origen']) . '%');
        }
        if (!empty($filtros['destino'])) {
            $query->where('ciudad_destino', 'like', '%' . trim($filtros['destino']) . '%');
        }

        return $query;
    }

    /** Deja solo los campos permitidos, sin espacios sobrantes (ni dobles dentro del texto). */
    public static function limpiar(array $datos): array
    {
        $limpio = [];

        foreach (self::CAMPOS as $campo) {
            if (isset($datos[$campo]) && is_scalar($datos[$campo])) {
                $limpio[$campo] = trim(preg_replace('/\s+/u', ' ', (string) $datos[$campo]));
            }
        }

        // La observación es opcional: vacía se guarda como NULL
        if (array_key_exists('observaciones', $limpio) && $limpio['observaciones'] === '') {
            $limpio['observaciones'] = null;
        }

        return $limpio;
    }

    /**
     * Valida los datos de una ruta.
     * @param int|null $ignorarId  id de la ruta que se edita (para no chocar consigo misma)
     * @return array<string,string> errores por campo (vacío = todo bien)
     */
    public static function validar(array $datos, ?int $ignorarId = null): array
    {
        $d = self::limpiar($datos);
        $errores = [];

        $obligatorios = [
            'ciudad_origen'   => 'La ciudad de origen es obligatoria',
            'ciudad_destino'  => 'La ciudad de destino es obligatoria',
            'distancia'       => 'La distancia es obligatoria',
            'tiempo_estimado' => 'El tiempo estimado es obligatorio',
        ];

        foreach ($obligatorios as $campo => $mensaje) {
            if (($d[$campo] ?? '') === '') {
                $errores[$campo] = $mensaje;
            }
        }

        // Longitudes
        $maximos = ['ciudad_origen' => 100, 'ciudad_destino' => 100, 'tiempo_estimado' => 50, 'observaciones' => 500];
        foreach ($maximos as $campo => $max) {
            if (!isset($errores[$campo]) && mb_strlen((string) ($d[$campo] ?? '')) > $max) {
                $errores[$campo] = "Máximo $max caracteres";
            }
        }

        // Distancia: número mayor que 0
        if (!isset($errores['distancia'])) {
            if (!is_numeric($d['distancia']) || (float) $d['distancia'] <= 0) {
                $errores['distancia'] = 'La distancia debe ser un número mayor que 0';
            } elseif ((float) $d['distancia'] > 99999999.99) {
                $errores['distancia'] = 'La distancia es demasiado grande';
            }
        }

        // Origen y destino no pueden ser la misma ciudad
        if (!isset($errores['ciudad_origen']) && !isset($errores['ciudad_destino'])
            && mb_strtolower($d['ciudad_origen']) === mb_strtolower($d['ciudad_destino'])) {
            $errores['ciudad_destino'] = 'El destino debe ser distinto del origen';
        }

        // Ruta duplicada: mismo origen y destino (MySQL compara sin distinguir mayúsculas ni tildes)
        if (!isset($errores['ciudad_origen']) && !isset($errores['ciudad_destino'])) {
            $existe = self::where('ciudad_origen', $d['ciudad_origen'])
                ->where('ciudad_destino', $d['ciudad_destino'])
                ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
                ->exists();

            if ($existe) {
                $errores['ciudad_destino'] = 'Ya existe una ruta con ese origen y destino';
            }
        }

        return $errores;
    }
}
