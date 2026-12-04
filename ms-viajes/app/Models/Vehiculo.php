<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** MODELO sobre la tabla vehiculos (de ms-vehiculos). ms-viajes solo cambia su estado (ver Services/SincronizadorRecursos). */
class Vehiculo extends Model
{
    protected $table = 'vehiculos';
}
