<?php

use App\Controllers\SaludController;
use Slim\App;

return function (App $app) {
    $app->get('/api/conductores/salud', SaludController::class);

    // TODO (siguientes días): rutas protegidas con AuthMiddleware
};
