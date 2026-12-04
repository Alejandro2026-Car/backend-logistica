<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** MODELO sobre la tabla conductores (de ms-conductores). ms-viajes solo cambia su estado (ver Services/SincronizadorRecursos). */
class Conductor extends Model
{
    protected $table = 'conductores';
}
