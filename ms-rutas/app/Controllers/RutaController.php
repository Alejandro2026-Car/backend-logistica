<?php

namespace App\Controllers;

use App\Models\Ruta;
use App\Views\JsonView;
use App\Views\RutaView;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * CONTROLADOR  Flujo de cada método:
 *   1. leer la petición  2. pedirle al MODELO (validar / guardar / buscar)
 *   3. responder con la VISTA
 */
class RutaController
{
    /** GET /api/rutas?ciudad=&origen=&destino= */
    public function index(Request $request, Response $response): Response
    {
        $rutas = Ruta::filtrar($request->getQueryParams())
            ->orderBy('ciudad_origen')
            ->orderBy('ciudad_destino')
            ->get();

        return JsonView::exito($response, 'Listado de rutas', RutaView::coleccion($rutas));
    }

    /** GET /api/rutas/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find($args['id']);

        if (!$ruta) {
            return JsonView::error($response, 'Ruta no encontrada', 404);
        }

        return JsonView::exito($response, 'Ruta encontrada', RutaView::item($ruta));
    }

    /** POST /api/rutas */
    public function store(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];
        $errores = Ruta::validar($datos);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $ruta = Ruta::create(Ruta::limpiar($datos));

        return JsonView::exito($response, 'Ruta creada correctamente', RutaView::item($ruta), 201);
    }

    /** PUT /api/rutas/{id} */
    public function update(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find($args['id']);

        if (!$ruta) {
            return JsonView::error($response, 'Ruta no encontrada', 404);
        }

        $datos = $request->getParsedBody() ?? [];
        $errores = Ruta::validar($datos, (int) $ruta->id);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $ruta->update(Ruta::limpiar($datos));

        return JsonView::exito($response, 'Ruta actualizada correctamente', RutaView::item($ruta));
    }

    /** DELETE /api/rutas/{id} */
    public function destroy(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find($args['id']);

        if (!$ruta) {
            return JsonView::error($response, 'Ruta no encontrada', 404);
        }

        // Las programaciones viven en esta misma BD (db_rutas), así que se puede comprobar aquí
        if ($ruta->programaciones()->exists()) {
            return JsonView::error($response, 'No se puede eliminar: la ruta tiene viajes programados o en historial', 409);
        }

        $ruta->delete();

        return JsonView::exito($response, 'Ruta eliminada correctamente');
    }
}
