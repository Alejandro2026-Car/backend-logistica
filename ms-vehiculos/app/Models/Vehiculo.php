<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * MODELO  tabla vehiculos (db_vehiculos)
 * Aquí viven los datos, las búsquedas y las reglas de negocio (validaciones).
 */
class Vehiculo extends Model
{
    protected $table = 'vehiculos';

    public const ESTADOS = ['disponible', 'en_ruta', 'mantenimiento', 'inactivo'];

    public const CAMPOS = [
        'placa', 'tipo_vehiculo', 'capacidad_carga', 'modelo', 'marca', 'estado',
    ];

    protected $fillable = self::CAMPOS;

    /** Viajes programados de este vehículo (viven en db_rutas, solo lectura). */
    public function programaciones()
    {
        return $this->hasMany(ProgramacionViaje::class, 'vehiculo_id');
    }

    /** Búsqueda por placa, estado y tipo (parámetros de la URL). */
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        if (!empty($filtros['placa'])) {
            $query->where('placa', 'like', '%' . strtoupper(trim($filtros['placa'])) . '%');
        }
        if (!empty($filtros['tipo'])) {
            $query->where('tipo_vehiculo', 'like', '%' . trim($filtros['tipo']) . '%');
        }
        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        return $query;
    }

    /** Deja solo los campos permitidos, sin espacios sobrantes y con la placa en mayúsculas. */
    public static function limpiar(array $datos): array
    {
        $limpio = [];

        foreach (self::CAMPOS as $campo) {
            if (isset($datos[$campo]) && is_scalar($datos[$campo])) {
                $limpio[$campo] = trim((string) $datos[$campo]);
            }
        }

        if (isset($limpio['placa'])) {
            $limpio['placa'] = strtoupper($limpio['placa']);
        }

        return $limpio;
    }

    /**
     * Valida los datos de un vehículo.
     * @param int|null $ignorarId  id del vehículo que se edita (para no chocar consigo mismo)
     * @return array<string,string> errores por campo (vacío = todo bien)
     */
    public static function validar(array $datos, ?int $ignorarId = null): array
    {
        $d = self::limpiar($datos);
        $errores = [];

        $obligatorios = [
            'placa'           => 'La placa es obligatoria',
            'tipo_vehiculo'   => 'El tipo de vehículo es obligatorio',
            'capacidad_carga' => 'La capacidad de carga es obligatoria',
            'modelo'          => 'El modelo es obligatorio',
            'marca'           => 'La marca es obligatoria',
        ];

        foreach ($obligatorios as $campo => $mensaje) {
            if (($d[$campo] ?? '') === '') {
                $errores[$campo] = $mensaje;
            }
        }

        // Formato (solo si el campo vino con algo)
        $formatos = [
            'placa'         => [!preg_match('/^[A-Z0-9-]{5,10}$/', $d['placa'] ?? ''), 'La placa debe tener de 5 a 10 caracteres (letras, números o guion)'],
            'tipo_vehiculo' => [mb_strlen($d['tipo_vehiculo'] ?? '') > 100, 'Máximo 100 caracteres'],
            'modelo'        => [mb_strlen($d['modelo'] ?? '') > 100, 'Máximo 100 caracteres'],
            'marca'         => [mb_strlen($d['marca'] ?? '') > 100, 'Máximo 100 caracteres'],
        ];

        foreach ($formatos as $campo => [$falla, $mensaje]) {
            if (!isset($errores[$campo]) && $falla) {
                $errores[$campo] = $mensaje;
            }
        }

        // Capacidad de carga: número mayor que 0
        if (!isset($errores['capacidad_carga'])) {
            if (!is_numeric($d['capacidad_carga']) || (float) $d['capacidad_carga'] <= 0) {
                $errores['capacidad_carga'] = 'La capacidad de carga debe ser un número mayor que 0';
            } elseif ((float) $d['capacidad_carga'] > 99999999.99) {
                $errores['capacidad_carga'] = 'La capacidad de carga es demasiado grande';
            }
        }

        if (isset($d['estado']) && !in_array($d['estado'], self::ESTADOS, true)) {
            $errores['estado'] = 'Estado no válido. Use: ' . implode(', ', self::ESTADOS);
        }

        // Placa duplicada
        if (!isset($errores['placa']) && ($d['placa'] ?? '') !== '') {
            $existe = self::where('placa', $d['placa'])
                ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
                ->exists();

            if ($existe) {
                $errores['placa'] = 'Ya existe un vehículo con esa placa';
            }
        }

        return $errores;
    }
}
