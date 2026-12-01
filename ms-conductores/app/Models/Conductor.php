<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * MODELO  tabla conductores (db_conductores)
 * Aquí viven los datos, las búsquedas y las reglas de negocio (validaciones).
 */
class Conductor extends Model
{
    protected $table = 'conductores';

    public const ESTADOS = ['disponible', 'en_ruta', 'inactivo'];

    public const CAMPOS = [
        'nombres', 'apellidos', 'documento', 'telefono', 'correo',
        'numero_licencia', 'categoria_licencia', 'fecha_vencimiento_licencia', 'estado',
    ];

    protected $fillable = self::CAMPOS;

    /** Viajes programados de este conductor (viven en db_rutas, solo lectura). */
    public function programaciones()
    {
        return $this->hasMany(ProgramacionViaje::class, 'conductor_id');
    }

    /** Búsqueda por documento, licencia y estado (parámetros de la URL). */
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        if (!empty($filtros['documento'])) {
            $query->where('documento', 'like', '%' . trim($filtros['documento']) . '%');
        }
        if (!empty($filtros['licencia'])) {
            $query->where('numero_licencia', 'like', '%' . trim($filtros['licencia']) . '%');
        }
        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        return $query;
    }

    /** Deja solo los campos permitidos y sin espacios sobrantes. */
    public static function limpiar(array $datos): array
    {
        $limpio = [];

        foreach (self::CAMPOS as $campo) {
            if (isset($datos[$campo]) && is_scalar($datos[$campo])) {
                $limpio[$campo] = trim((string) $datos[$campo]);
            }
        }

        return $limpio;
    }

    /**
     * Valida los datos de un conductor.
     * @param int|null $ignorarId  id del conductor que se edita (para no chocar consigo mismo)
     * @return array<string,string> errores por campo (vacío = todo bien)
     */
    public static function validar(array $datos, ?int $ignorarId = null): array
    {
        $d = self::limpiar($datos);
        $errores = [];

        $obligatorios = [
            'nombres'                    => 'Los nombres son obligatorios',
            'apellidos'                  => 'Los apellidos son obligatorios',
            'documento'                  => 'El documento es obligatorio',
            'telefono'                   => 'El teléfono es obligatorio',
            'correo'                     => 'El correo es obligatorio',
            'numero_licencia'            => 'El número de licencia es obligatorio',
            'categoria_licencia'         => 'La categoría de la licencia es obligatoria',
            'fecha_vencimiento_licencia' => 'La fecha de vencimiento es obligatoria',
        ];

        foreach ($obligatorios as $campo => $mensaje) {
            if (($d[$campo] ?? '') === '') {
                $errores[$campo] = $mensaje;
            }
        }

        // Formato (solo si el campo vino con algo)
        $formatos = [
            'nombres'            => [mb_strlen($d['nombres'] ?? '') > 100, 'Máximo 100 caracteres'],
            'apellidos'          => [mb_strlen($d['apellidos'] ?? '') > 100, 'Máximo 100 caracteres'],
            'documento'          => [!preg_match('/^[0-9]{5,20}$/', $d['documento'] ?? ''), 'El documento debe tener solo números (5 a 20 dígitos)'],
            'telefono'           => [!preg_match('/^\+?[0-9]{7,15}$/', $d['telefono'] ?? ''), 'El teléfono debe tener entre 7 y 15 dígitos'],
            'correo'             => [!filter_var($d['correo'] ?? '', FILTER_VALIDATE_EMAIL) || mb_strlen($d['correo'] ?? '') > 150, 'El correo no es válido'],
            'numero_licencia'    => [mb_strlen($d['numero_licencia'] ?? '') > 50, 'Máximo 50 caracteres'],
            'categoria_licencia' => [mb_strlen($d['categoria_licencia'] ?? '') > 20, 'Máximo 20 caracteres'],
        ];

        foreach ($formatos as $campo => [$falla, $mensaje]) {
            if (!isset($errores[$campo]) && $falla) {
                $errores[$campo] = $mensaje;
            }
        }

        // Fecha de vencimiento: formato válido y licencia no vencida
        if (!isset($errores['fecha_vencimiento_licencia'])) {
            $fecha = \DateTime::createFromFormat('Y-m-d', $d['fecha_vencimiento_licencia']);

            if (!$fecha || $fecha->format('Y-m-d') !== $d['fecha_vencimiento_licencia']) {
                $errores['fecha_vencimiento_licencia'] = 'La fecha debe tener el formato AAAA-MM-DD';
            } elseif ($d['fecha_vencimiento_licencia'] < date('Y-m-d')) {
                $errores['fecha_vencimiento_licencia'] = 'La licencia está vencida';
            }
        }

        if (isset($d['estado']) && !in_array($d['estado'], self::ESTADOS, true)) {
            $errores['estado'] = 'Estado no válido. Use: ' . implode(', ', self::ESTADOS);
        }

        // Duplicados
        $unicos = [
            'documento'       => 'Ya existe un conductor con ese documento',
            'numero_licencia' => 'Ya existe un conductor con ese número de licencia',
            'correo'          => 'Ya existe un conductor con ese correo',
        ];

        foreach ($unicos as $campo => $mensaje) {
            if (isset($errores[$campo]) || ($d[$campo] ?? '') === '') {
                continue;
            }

            $existe = self::where($campo, $d[$campo])
                ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
                ->exists();

            if ($existe) {
                $errores[$campo] = $mensaje;
            }
        }

        return $errores;
    }
}
