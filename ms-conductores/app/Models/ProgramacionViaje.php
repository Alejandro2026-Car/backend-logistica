<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODELO de SOLO LECTURA sobre la tabla programaciones_viajes (de ms-rutas).
 * Se usa únicamente para saber si este registro tiene viajes asociados antes de eliminarlo.
 */
class ProgramacionViaje extends Model
{
    protected $table = 'programaciones_viajes';

    public function save(array $options = []): bool
    {
        throw new \LogicException('ms-conductores solo puede leer programaciones.');
    }
}
