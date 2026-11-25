<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    /** Datos que se pueden enviar al frontend. */
    public function datosPublicos(): array
    {
        return [
            'id'      => $this->id,
            'nombre'  => $this->nombre,
            'correo'  => $this->correo,
            'usuario' => $this->usuario,
            'rol'     => $this->rol,
        ];
    }
}
