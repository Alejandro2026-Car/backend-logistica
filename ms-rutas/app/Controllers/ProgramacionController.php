<?php

namespace App\Controllers;

use App\Models\ProgramacionViaje;
use App\Views\JsonView;
use App\Views\ProgramacionView;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * CONTROLADOR  Programación de viajes
 *   1. leer la petición  2. pedirle al MODELO (validar / guardar / buscar)
 *   3. responder con la VISTA
 */
class ProgramacionController
{
    private const RELACIONES = ['conductor', 'vehiculo', 'ruta'];

    /** GET /api/rutas/programaciones?conductor_id=&vehiculo_id=&estado=&fecha= */
    public function index(Request $request, Response $response): Response
    {
        $programaciones = ProgramacionViaje::with(self::RELACIONES)
            ->filtrar($request->getQueryParams())
            ->orderBy('fecha_salida', 'desc')
            ->orderBy('hora_salida', 'desc')
            ->get();

        return JsonView::exito($response, 'Listado de viajes programados', ProgramacionView::coleccion($programaciones));
    }

    /** GET /api/rutas/programaciones/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        $programacion = ProgramacionViaje::with(self::RELACIONES)->find($args['id']);

        if (!$programacion) {
            return JsonView::error($response, 'Programación no encontrada', 404);
        }

        return JsonView::exito($response, 'Programación encontrada', ProgramacionView::item($programacion));
    }

    /** POST /api/rutas/programaciones */
    public function store(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];
        $errores = ProgramacionViaje::validar($datos);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $programacion = ProgramacionViaje::create(ProgramacionViaje::limpiar($datos) + ['estado' => 'programado']);
        $programacion->load(self::RELACIONES);

        return JsonView::exito($response, 'Viaje programado correctamente', ProgramacionView::item($programacion), 201);
    }

    /** PUT /api/rutas/programaciones/{id}   (reprogramar; solo viajes en estado "programado") */
    public function update(Request $request, Response $response, array $args): Response
    {
        $programacion = ProgramacionViaje::find($args['id']);

        if (!$programacion) {
            return JsonView::error($response, 'Programación no encontrada', 404);
        }

        if ($programacion->estado !== 'programado') {
            return JsonView::error($response, 'Solo se pueden reprogramar viajes en estado programado', 409);
        }

        $datos = $request->getParsedBody() ?? [];
        $errores = ProgramacionViaje::validar($datos, (int) $programacion->id);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $programacion->update(ProgramacionViaje::limpiar($datos));
        $programacion->load(self::RELACIONES);

        return JsonView::exito($response, 'Viaje reprogramado correctamente', ProgramacionView::item($programacion));
    }
}
