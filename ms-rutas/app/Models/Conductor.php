<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODELO de SOLO LECTURA sobre la tabla conductores de db_conductores.
 * Permite validar al conductor al programar un viaje sin llamar a ms-conductores.
 */
class Conductor extends Model
{
    protected $connection = 'conductores';

    protected $table = 'conductores';

    public function save(array $options = []): bool
    {
        throw new \LogicException('ms-rutas solo puede leer conductores.');
    }
}
