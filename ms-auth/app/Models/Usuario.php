<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** MODELO  tabla usuarios (db_auth) */
class Usuario extends Model
{
    protected $table = 'usuarios';

    protected $fillable = [
        'nombre', 'correo', 'usuario', 'contrasena',
        'rol', 'token', 'sesion_activa', 'estado',
    ];

    protected $hidden = ['contrasena', 'token'];

    protected $casts = [
        'sesion_activa' => 'boolean',
    ];
}
