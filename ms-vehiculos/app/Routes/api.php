<?php

use App\Controllers\SaludController;
use Slim\App;

return function (App $app) {
    $app->get('/api/vehiculos/salud', SaludController::class);

    // TODO (siguientes días): rutas protegidas con AuthMiddleware
};
