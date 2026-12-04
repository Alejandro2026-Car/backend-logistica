<?php

namespace App\Controllers;

use App\Models\Conductor;
use App\Views\ConductorView;
use App\Views\JsonView;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * CONTROLADOR  Flujo de cada método:
 *   1. leer la petición  2. pedirle al MODELO (validar / guardar / buscar)
 *   3. responder con la VISTA
 */
class ConductorController
{
    /** GET /api/conductores?documento=&licencia=&estado= */
    public function index(Request $request, Response $response): Response
    {
        $conductores = Conductor::filtrar($request->getQueryParams())
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get();

        return JsonView::exito($response, 'Listado de conductores', ConductorView::coleccion($conductores));
    }

    /** GET /api/conductores/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find($args['id']);

        if (!$conductor) {
            return JsonView::error($response, 'Conductor no encontrado', 404);
        }

        return JsonView::exito($response, 'Conductor encontrado', ConductorView::item($conductor));
    }

    /** POST /api/conductores */
    public function store(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];
        $errores = Conductor::validar($datos);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $conductor = Conductor::create(Conductor::limpiar($datos) + ['estado' => 'disponible']);

        return JsonView::exito($response, 'Conductor creado correctamente', ConductorView::item($conductor), 201);
    }

    /** PUT /api/conductores/{id} */
    public function update(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find($args['id']);

        if (!$conductor) {
            return JsonView::error($response, 'Conductor no encontrado', 404);
        }

        $datos = $request->getParsedBody() ?? [];
        $errores = Conductor::validar($datos, (int) $conductor->id);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $conductor->update(Conductor::limpiar($datos));

        return JsonView::exito($response, 'Conductor actualizado correctamente', ConductorView::item($conductor));
    }

    /** PATCH /api/conductores/{id}/estado   { "estado": "disponible|en_ruta|inactivo" } */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find($args['id']);

        if (!$conductor) {
            return JsonView::error($response, 'Conductor no encontrado', 404);
        }

        $estado = (string) (($request->getParsedBody() ?? [])['estado'] ?? '');

        if (!in_array($estado, Conductor::ESTADOS, true)) {
            return JsonView::error($response, 'Estado no válido', 422, [
                'estado' => 'Use: ' . implode(', ', Conductor::ESTADOS),
            ]);
        }

        $conductor->estado = $estado;
        $conductor->save();

        return JsonView::exito($response, 'Estado actualizado correctamente', ConductorView::item($conductor));
    }

    /** DELETE /api/conductores/{id} */
    public function destroy(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find($args['id']);

        if (!$conductor) {
            return JsonView::error($response, 'Conductor no encontrado', 404);
        }

        if ($conductor->estado === 'en_ruta') {
            return JsonView::error($response, 'No se puede eliminar un conductor que está en ruta', 409);
        }

        // Los viajes están en la tabla programaciones_viajes: si el conductor aparece en alguno, se conserva (cámbielo a inactivo)
        if ($conductor->programaciones()->exists()) {
            return JsonView::error($response, 'No se puede eliminar: el conductor tiene viajes asociados. Cambie su estado a inactivo', 409);
        }

        $conductor->delete();

        return JsonView::exito($response, 'Conductor eliminado correctamente');
    }
}
