<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** MODELO de SOLO LECTURA sobre la tabla rutas (de ms-rutas). */
class Ruta extends Model
{
    protected $table = 'rutas';

    public function save(array $options = []): bool
    {
        throw new \LogicException('ms-viajes solo puede leer rutas.');
    }
}
