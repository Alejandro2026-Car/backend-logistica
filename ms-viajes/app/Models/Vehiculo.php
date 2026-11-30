<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** MODELO sobre db_vehiculos. ms-viajes solo cambia su estado (ver Services/SincronizadorRecursos). */
class Vehiculo extends Model
{
    protected $connection = 'vehiculos';

    protected $table = 'vehiculos';
}
