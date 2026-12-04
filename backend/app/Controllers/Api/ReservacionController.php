<?php

namespace App\Controllers\Api;

use App\Models\PrestamoModel;
use App\Models\ReservacionModel;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * ReservacionController - Módulo 7: Gestión de reservaciones (RF-19, RF-20; RN-03, RN-11, RN-12, RN-15)
 */
class ReservacionController extends BaseApiController
{
    private const DIAS_VIGENCIA = 7;

    /**
     * GET /api/reservaciones (RF-20)
     */
    public function index(): ResponseInterface
    {
        $modelo = model(ReservacionModel::class);
        $modelo->sincronizarVencidas();

        $datos = $modelo->listarConDetalles([
            'id_usuario'   => $this->request->getGet('id_usuario'),
            'id_libro'     => $this->request->getGet('id_libro'),
            'estado'       => $this->request->getGet('estado'),
            'fecha_inicio' => $this->request->getGet('fecha_inicio'),
            'fecha_fin'    => $this->request->getGet('fecha_fin'),
            'q'            => $this->request->getGet('q'),
        ]);

        return $this->ok($datos, 'Reservaciones obtenidas');
    }

    /**
     * POST /api/reservaciones (RF-19, RN-11)
     */
    public function create(): ResponseInterface
    {
        $input = $this->getInput();
        $errores = [];

        $idUsuario = (int) ($input['id_usuario'] ?? 0);
        $idLibro = (int) ($input['id_libro'] ?? 0);
        if ($idUsuario <= 0) {
            $errores['id_usuario'] = 'Selecciona un lector.';
        }
        if ($idLibro <= 0) {
            $errores['id_libro'] = 'Selecciona un título.';
        }

        $fecha = trim((string) ($input['fecha_reservacion'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d');
        } elseif (! $this->esFecha($fecha)) {
            $errores['fecha_reservacion'] = 'La fecha de reservación debe tener el formato aaaa-mm-dd.';
        }

        $vencimiento = trim((string) ($input['fecha_vencimiento'] ?? ''));
        if ($vencimiento === '' && $this->esFecha($fecha)) {
            $vencimiento = model(PrestamoModel::class)->sumarDias($fecha, self::DIAS_VIGENCIA);
        } elseif ($vencimiento !== '' && ! $this->esFecha($vencimiento)) {
            $errores['fecha_vencimiento'] = 'La fecha de vencimiento debe tener el formato aaaa-mm-dd.';
        } elseif ($this->esFecha($fecha) && $this->esFecha($vencimiento) && $vencimiento < $fecha) {
            $errores['fecha_vencimiento'] = 'La fecha de vencimiento no puede ser anterior a la reservación.';
        }

        $observaciones = trim((string) ($input['observaciones'] ?? ''));
        if (mb_strlen($observaciones) > 200) {
            $errores['observaciones'] = 'Las observaciones no pueden superar 200 caracteres.';
        }

        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa los datos de la reservación.');
        }

        try {
            $id = model(ReservacionModel::class)->crearConTransaccion([
                'id_usuario'        => $idUsuario,
                'id_libro'          => $idLibro,
                'fecha_reservacion' => $fecha,
                'fecha_vencimiento' => $vencimiento,
                'observaciones'     => $observaciones !== '' ? $observaciones : null,
            ]);
        } catch (RuntimeException $e) {
            return $this->traducir($e);
        }

        $creada = model(ReservacionModel::class)->listarConDetalles(['id' => $id]);

        return $this->created($creada[0] ?? ['id' => $id], 'Reservación registrada correctamente');
    }

    /**
     * POST /api/reservaciones/(:num)/estado (RF-20, RN-12)
     */
    public function updateEstado($id = null): ResponseInterface
    {
        $input = $this->getInput();
        $estado = trim((string) ($input['estado'] ?? ''));
        $validos = ['Pendiente', 'Disponible', 'Atendida', 'Cancelada', 'Vencida'];
        if (! in_array($estado, $validos, true)) {
            return $this->validationError(
                ['estado' => 'El estado debe ser Pendiente, Disponible, Atendida, Cancelada o Vencida.'],
                'Revisa el estado de la reservación.'
            );
        }

        $observaciones = null;
        $actualizar = array_key_exists('observaciones', $input);
        if ($actualizar) {
            $observaciones = trim((string) $input['observaciones']);
            if (mb_strlen($observaciones) > 200) {
                return $this->validationError(
                    ['observaciones' => 'Las observaciones no pueden superar 200 caracteres.'],
                    'Revisa el estado de la reservación.'
                );
            }
            $observaciones = $observaciones !== '' ? $observaciones : null;
        }

        try {
            $fila = model(ReservacionModel::class)->cambiarEstadoConTransaccion(
                (int) $id,
                $estado,
                $observaciones,
                $actualizar
            );
        } catch (RuntimeException $e) {
            return $this->traducir($e);
        }

        return $this->ok($fila, 'Estado de la reservación actualizado');
    }

    private function esFecha(string $fecha): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $fecha);

        return $dt !== false && $dt->format('Y-m-d') === $fecha;
    }

    private function traducir(RuntimeException $e): ResponseInterface
    {
        $codigo = $e->getCode();
        if ($codigo === 404) {
            return $this->notFound($e->getMessage());
        }
        if ($codigo === 422) {
            return $this->validationError(['reservacion' => $e->getMessage()], $e->getMessage());
        }

        return $this->conflict($e->getMessage());
    }
}
