<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** MODELO sobre db_conductores. ms-viajes solo cambia su estado (ver Services/SincronizadorRecursos). */
class Conductor extends Model
{
    protected $connection = 'conductores';

    protected $table = 'conductores';
}
