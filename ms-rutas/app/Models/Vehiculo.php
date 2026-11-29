<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODELO de SOLO LECTURA sobre la tabla vehiculos de db_vehiculos.
 * Permite validar el vehículo al programar un viaje sin llamar a ms-vehiculos.
 */
class Vehiculo extends Model
{
    protected $connection = 'vehiculos';

    protected $table = 'vehiculos';

    public function save(array $options = []): bool
    {
        throw new \LogicException('ms-rutas solo puede leer vehículos.');
    }
}
