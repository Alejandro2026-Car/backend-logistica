<?php

namespace App\Controllers;

use App\Models\Vehiculo;
use App\Views\JsonView;
use App\Views\VehiculoView;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * CONTROLADOR  Flujo de cada método:
 *   1. leer la petición  2. pedirle al MODELO (validar / guardar / buscar)
 *   3. responder con la VISTA
 */
class VehiculoController
{
    /** GET /api/vehiculos?placa=&tipo=&estado= */
    public function index(Request $request, Response $response): Response
    {
        $vehiculos = Vehiculo::filtrar($request->getQueryParams())
            ->orderBy('placa')
            ->get();

        return JsonView::exito($response, 'Listado de vehículos', VehiculoView::coleccion($vehiculos));
    }

    /** GET /api/vehiculos/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find($args['id']);

        if (!$vehiculo) {
            return JsonView::error($response, 'Vehículo no encontrado', 404);
        }

        return JsonView::exito($response, 'Vehículo encontrado', VehiculoView::item($vehiculo));
    }

    /** POST /api/vehiculos */
    public function store(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];
        $errores = Vehiculo::validar($datos);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $vehiculo = Vehiculo::create(Vehiculo::limpiar($datos) + ['estado' => 'disponible']);

        return JsonView::exito($response, 'Vehículo creado correctamente', VehiculoView::item($vehiculo), 201);
    }

    /** PUT /api/vehiculos/{id} */
    public function update(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find($args['id']);

        if (!$vehiculo) {
            return JsonView::error($response, 'Vehículo no encontrado', 404);
        }

        $datos = $request->getParsedBody() ?? [];
        $errores = Vehiculo::validar($datos, (int) $vehiculo->id);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $vehiculo->update(Vehiculo::limpiar($datos));

        return JsonView::exito($response, 'Vehículo actualizado correctamente', VehiculoView::item($vehiculo));
    }

    /** PATCH /api/vehiculos/{id}/estado   { "estado": "disponible|en_ruta|mantenimiento|inactivo" } */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find($args['id']);

        if (!$vehiculo) {
            return JsonView::error($response, 'Vehículo no encontrado', 404);
        }

        $estado = (string) (($request->getParsedBody() ?? [])['estado'] ?? '');

        if (!in_array($estado, Vehiculo::ESTADOS, true)) {
            return JsonView::error($response, 'Estado no válido', 422, [
                'estado' => 'Use: ' . implode(', ', Vehiculo::ESTADOS),
            ]);
        }

        $vehiculo->estado = $estado;
        $vehiculo->save();

        return JsonView::exito($response, 'Estado actualizado correctamente', VehiculoView::item($vehiculo));
    }

    /** DELETE /api/vehiculos/{id} */
    public function destroy(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find($args['id']);

        if (!$vehiculo) {
            return JsonView::error($response, 'Vehículo no encontrado', 404);
        }

        if ($vehiculo->estado === 'en_ruta') {
            return JsonView::error($response, 'No se puede eliminar un vehículo que está en ruta', 409);
        }

        // Los viajes están en la tabla programaciones_viajes: si el vehículo aparece en alguno, se conserva (cámbielo a inactivo)
        if ($vehiculo->programaciones()->exists()) {
            return JsonView::error($response, 'No se puede eliminar: el vehículo tiene viajes asociados. Cambie su estado a inactivo', 409);
        }

        $vehiculo->delete();

        return JsonView::exito($response, 'Vehículo eliminado correctamente');
    }
}
