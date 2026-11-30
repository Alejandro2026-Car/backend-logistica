<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODELO  tabla seguimientos_viajes (db_viajes)
 * Cada fila es un evento del historial de un viaje: un estado y, opcionalmente, una novedad.
 */
class Seguimiento extends Model
{
    protected $table = 'seguimientos_viajes';

    /** Tipos de novedad. La tabla solo tiene un campo de texto, así que el tipo se guarda como prefijo: "[Retraso] ...". */
    public const TIPOS = [
        'retraso'          => 'Retraso',
        'incidente'        => 'Incidente',
        'observacion'      => 'Observación',
        'cambio_operativo' => 'Cambio operativo',
    ];

    protected $fillable = ['programacion_viaje_id', 'fecha', 'hora', 'estado', 'novedad'];

    /** @return array{0:?string,1:?string,2:?string} [código del tipo, nombre del tipo, descripción] */
    public function desglosarNovedad(): array
    {
        $texto = (string) $this->novedad;

        if (preg_match('/^\[(.+?)\]\s*(.*)$/su', $texto, $m)) {
            $codigo = array_search($m[1], self::TIPOS, true);

            if ($codigo !== false) {
                return [$codigo, $m[1], $m[2]];
            }
        }

        return [null, null, $this->novedad];
    }

    /** Valida una novedad (tipo + descripción). */
    public static function validarNovedad(array $datos): array
    {
        $errores = [];
        $tipo = isset($datos['tipo']) && is_scalar($datos['tipo']) ? trim((string) $datos['tipo']) : '';
        $descripcion = isset($datos['descripcion']) && is_scalar($datos['descripcion']) ? trim((string) $datos['descripcion']) : '';

        if ($tipo === '') {
            $errores['tipo'] = 'Seleccione el tipo de novedad';
        } elseif (!array_key_exists($tipo, self::TIPOS)) {
            $errores['tipo'] = 'Tipo no válido. Use: ' . implode(', ', array_keys(self::TIPOS));
        }

        if ($descripcion === '') {
            $errores['descripcion'] = 'Describa la novedad';
        } elseif (mb_strlen($descripcion) > 500) {
            $errores['descripcion'] = 'Máximo 500 caracteres';
        }

        return $errores;
    }

    /** El motivo es obligatorio al marcar un viaje como retrasado o cancelado. */
    public static function validarMotivo(string $estado, ?string $texto): array
    {
        $texto = trim((string) $texto);

        if (in_array($estado, ['retrasado', 'cancelado'], true) && $texto === '') {
            return ['novedad' => 'Indique el motivo'];
        }
        if (mb_strlen($texto) > 500) {
            return ['novedad' => 'Máximo 500 caracteres'];
        }

        return [];
    }
}
