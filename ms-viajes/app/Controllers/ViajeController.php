<?php

namespace App\Controllers;

use App\Models\ProgramacionViaje;
use App\Models\Seguimiento;
use App\Services\ViajeService;
use App\Views\JsonView;
use App\Views\SeguimientoView;
use App\Views\ViajeView;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * CONTROLADOR  Gestión y seguimiento de viajes.
 *   1. comprobar que la programación existe  2. validar con el MODELO
 *   3. aplicar el cambio (ViajeService)       4. responder con la VISTA
 */
class ViajeController
{
    private const RELACIONES = ['conductor', 'vehiculo', 'ruta'];
    private const NO_EXISTE = 'La programación del viaje no existe';

    private ViajeService $servicio;

    public function __construct()
    {
        $this->servicio = new ViajeService();
    }

    private function buscar(array $args): ?ProgramacionViaje
    {
        return ProgramacionViaje::with(self::RELACIONES)->find($args['id']);
    }

    private function cuerpo(Request $request): array
    {
        $datos = $request->getParsedBody();

        return is_array($datos) ? $datos : [];
    }

    /** Lee un campo de texto del cuerpo (devuelve null si no viene o no es texto). */
    private function texto(array $datos, string $campo): ?string
    {
        return isset($datos[$campo]) && is_scalar($datos[$campo]) ? (string) $datos[$campo] : null;
    }

    /** GET /api/viajes?estado=&fecha=&conductor_id=&vehiculo_id= */
    public function index(Request $request, Response $response): Response
    {
        $viajes = ProgramacionViaje::with(self::RELACIONES)
            ->filtrar($request->getQueryParams())
            ->orderBy('fecha_salida', 'desc')
            ->orderBy('hora_salida', 'desc')
            ->get();

        return JsonView::exito($response, 'Listado de viajes', ViajeView::coleccion($viajes));
    }

    /** GET /api/viajes/{id} */
    public function show(Request $request, Response $response, array $args): Response
    {
        $viaje = $this->buscar($args);

        if (!$viaje) {
            return JsonView::error($response, self::NO_EXISTE, 404);
        }

        return JsonView::exito($response, 'Viaje encontrado', ViajeView::item($viaje));
    }

    /** GET /api/viajes/{id}/seguimiento   historial: estados y novedades */
    public function seguimiento(Request $request, Response $response, array $args): Response
    {
        $viaje = $this->buscar($args);

        if (!$viaje) {
            return JsonView::error($response, self::NO_EXISTE, 404);
        }

        $historial = Seguimiento::where('programacion_viaje_id', $viaje->id)
            ->orderBy('fecha')->orderBy('hora')->orderBy('id')
            ->get();

        return JsonView::exito($response, 'Seguimiento del viaje', [
            'viaje'     => ViajeView::item($viaje),
            'historial' => SeguimientoView::coleccion($historial),
        ]);
    }

    /** POST /api/viajes/{id}/iniciar   { "novedad": "opcional" } */
    public function iniciar(Request $request, Response $response, array $args): Response
    {
        $viaje = $this->buscar($args);

        if (!$viaje) {
            return JsonView::error($response, self::NO_EXISTE, 404);
        }

        if ($error = $viaje->errorAlIniciar()) {
            return JsonView::error($response, $error, 409);
        }

        $this->servicio->cambiarEstado($viaje, 'en_transito', $this->texto($this->cuerpo($request), 'novedad'));

        return JsonView::exito($response, 'Viaje iniciado correctamente', ViajeView::item($viaje->load(self::RELACIONES)));
    }

    /** POST /api/viajes/{id}/finalizar   { "novedad": "opcional" } */
    public function finalizar(Request $request, Response $response, array $args): Response
    {
        $viaje = $this->buscar($args);

        if (!$viaje) {
            return JsonView::error($response, self::NO_EXISTE, 404);
        }

        if ($error = $viaje->errorDeTransicion('finalizado')) {
            return JsonView::error($response, $error, 409);
        }

        $novedad = $this->texto($this->cuerpo($request), 'novedad');
        $errores = Seguimiento::validarMotivo('finalizado', $novedad);

        if ($errores) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $this->servicio->cambiarEstado($viaje, 'finalizado', $novedad);

        return JsonView::exito($response, 'Viaje finalizado correctamente', ViajeView::item($viaje->load(self::RELACIONES)));
    }

    /** PATCH /api/viajes/{id}/estado   { "estado": "retrasado|en_transito|finalizado|cancelado", "novedad": "..." } */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $viaje = $this->buscar($args);

        if (!$viaje) {
            return JsonView::error($response, self::NO_EXISTE, 404);
        }

        $datos = $this->cuerpo($request);
        $estado = trim((string) $this->texto($datos, 'estado'));
        $novedad = $this->texto($datos, 'novedad');

        if (!in_array($estado, ProgramacionViaje::ESTADOS, true)) {
            return JsonView::error($response, 'Estado no válido', 422, [
                'estado' => 'Use: ' . implode(', ', ProgramacionViaje::ESTADOS),
            ]);
        }

        $error = $viaje->errorDeTransicion($estado);

        // Pasar de programado a en tránsito ES iniciar el viaje: mismas comprobaciones
        if (!$error && $estado === 'en_transito' && $viaje->estado === 'programado') {
            $error = $viaje->errorAlIniciar();
        }

        if ($error) {
            return JsonView::error($response, $error, 409);
        }

        if ($errores = Seguimiento::validarMotivo($estado, $novedad)) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $this->servicio->cambiarEstado($viaje, $estado, $novedad);

        return JsonView::exito($response, 'Estado actualizado correctamente', ViajeView::item($viaje->load(self::RELACIONES)));
    }

    /** POST /api/viajes/{id}/novedades   { "tipo": "retraso|incidente|observacion|cambio_operativo", "descripcion": "..." } */
    public function registrarNovedad(Request $request, Response $response, array $args): Response
    {
        $viaje = $this->buscar($args);

        if (!$viaje) {
            return JsonView::error($response, self::NO_EXISTE, 404);
        }

        if (in_array($viaje->estado, ['finalizado', 'cancelado'], true)) {
            return JsonView::error($response, 'No se pueden registrar novedades en un viaje ' . $viaje->estado, 409);
        }

        $datos = $this->cuerpo($request);

        if ($errores = Seguimiento::validarNovedad($datos)) {
            return JsonView::error($response, 'Datos no válidos', 422, $errores);
        }

        $seguimiento = $this->servicio->registrarNovedad(
            $viaje,
            trim((string) $this->texto($datos, 'tipo')),
            (string) $this->texto($datos, 'descripcion')
        );

        return JsonView::exito($response, 'Novedad registrada correctamente', [
            'seguimiento' => SeguimientoView::item($seguimiento),
            'viaje'       => ViajeView::item($viaje->load(self::RELACIONES)),
        ], 201);
    }
}
