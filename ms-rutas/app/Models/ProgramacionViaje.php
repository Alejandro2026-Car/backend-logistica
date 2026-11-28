<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODELO  tabla programaciones_viajes (db_rutas)
 * Por ahora lo usa Ruta para saber si puede eliminarse; el CRUD de programaciones viene después.
 */
class ProgramacionViaje extends Model
{
    protected $table = 'programaciones_viajes';

    public const ESTADOS = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];

    protected $fillable = [
        'conductor_id', 'vehiculo_id', 'ruta_id', 'fecha_salida', 'hora_salida',
        'fecha_estimada_llegada', 'observaciones', 'estado',
    ];
}
