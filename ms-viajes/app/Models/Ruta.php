<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** MODELO de SOLO LECTURA sobre db_rutas.rutas. */
class Ruta extends Model
{
    protected $connection = 'rutas';

    protected $table = 'rutas';

    public function save(array $options = []): bool
    {
        throw new \LogicException('ms-viajes solo puede leer rutas.');
    }
}
