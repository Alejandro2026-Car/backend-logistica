<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODELO de SOLO LECTURA sobre la tabla usuarios de db_auth.
 * Se usa únicamente para validar el token (ver AuthMiddleware).
 * Lee por la conexión "auth" definida en App\Config\Database.
 */
class Usuario extends Model
{
    protected $connection = 'auth';

    protected $table = 'usuarios';

    protected $hidden = ['contrasena', 'token'];

    protected $casts = [
        'sesion_activa' => 'boolean',
    ];

    public function save(array $options = []): bool
    {
        throw new \LogicException('Este microservicio solo puede leer usuarios.');
    }
}
