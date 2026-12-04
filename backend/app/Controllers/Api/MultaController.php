<?php

namespace App\Controllers\Api;

use App\Models\MultaModel;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * MultaController - Módulo 8: Gestión de multas (RF-21, RF-22; RN-13, RN-14, RN-15)
 */
class MultaController extends BaseApiController
{
    /**
     * GET /api/multas (RF-22)
     */
    public function index(): ResponseInterface
    {
        $datos = model(MultaModel::class)->listarConDetalles([
            'id_usuario'   => $this->request->getGet('id_usuario'),
            'id_prestamo'  => $this->request->getGet('id_prestamo'),
            'estado'       => $this->request->getGet('estado'),
            'fecha_inicio' => $this->request->getGet('fecha_inicio'),
            'fecha_fin'    => $this->request->getGet('fecha_fin'),
            'q'            => $this->request->getGet('q'),
        ]);

        return $this->ok($datos, 'Multas obtenidas');
    }

    /**
     * POST /api/multas (RF-21)
     */
    public function create(): ResponseInterface
    {
        $input = $this->getInput();
        $errores = [];

        $idUsuario = (int) ($input['id_usuario'] ?? 0);
        $idPrestamo = (int) ($input['id_prestamo'] ?? 0);
        $idTipo = (int) ($input['id_tipo_multa'] ?? 0);
        if ($idUsuario <= 0) {
            $errores['id_usuario'] = 'Selecciona un lector.';
        }
        if ($idPrestamo <= 0) {
            $errores['id_prestamo'] = 'Selecciona el préstamo del lector.';
        }
        if ($idTipo <= 0) {
            $errores['id_tipo_multa'] = 'Selecciona el tipo de multa.';
        }

        $fecha = trim((string) ($input['fecha'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d');
        } elseif (! $this->esFecha($fecha)) {
            $errores['fecha'] = 'La fecha debe tener el formato aaaa-mm-dd.';
        }

        $monto = null;
        if (array_key_exists('monto', $input) && $input['monto'] !== '' && $input['monto'] !== null) {
            if (! is_numeric($input['monto']) || (float) $input['monto'] < 0) {
                $errores['monto'] = 'El monto debe ser un número igual o mayor que cero.';
            } else {
                $monto = round((float) $input['monto'], 2);
            }
        }

        $observaciones = trim((string) ($input['observaciones'] ?? ''));
        if (mb_strlen($observaciones) > 200) {
            $errores['observaciones'] = 'Las observaciones no pueden superar 200 caracteres.';
        }

        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa los datos de la multa.');
        }

        try {
            $id = model(MultaModel::class)->registrarConTransaccion([
                'id_usuario'     => $idUsuario,
                'id_prestamo'    => $idPrestamo,
                'id_tipo_multa'  => $idTipo,
                'fecha'          => $fecha,
                'monto'          => $monto,
                'observaciones'  => $observaciones !== '' ? $observaciones : null,
            ]);
        } catch (RuntimeException $e) {
            return $this->traducir($e);
        }

        $creada = model(MultaModel::class)->listarConDetalles(['id' => $id]);

        return $this->created($creada[0] ?? ['id' => $id], 'Multa registrada correctamente');
    }

    /**
     * PATCH /api/multas/(:num)/estado (RF-22, RN-15)
     */
    public function updateEstado($id = null): ResponseInterface
    {
        $input = $this->getInput();
        $estado = trim((string) ($input['estado'] ?? ''));
        if (! in_array($estado, ['Pendiente', 'Pagada', 'Cancelada'], true)) {
            return $this->validationError(
                ['estado' => 'El estado debe ser Pendiente, Pagada o Cancelada.'],
                'Revisa el estado de la multa.'
            );
        }

        $observaciones = null;
        $actualizar = array_key_exists('observaciones', $input);
        if ($actualizar) {
            $observaciones = trim((string) $input['observaciones']);
            if (mb_strlen($observaciones) > 200) {
                return $this->validationError(
                    ['observaciones' => 'Las observaciones no pueden superar 200 caracteres.'],
                    'Revisa el estado de la multa.'
                );
            }
            $observaciones = $observaciones !== '' ? $observaciones : null;
        }

        try {
            $fila = model(MultaModel::class)->cambiarEstadoSinAlterarMonto(
                (int) $id,
                $estado,
                $observaciones,
                $actualizar
            );
        } catch (RuntimeException $e) {
            return $this->traducir($e);
        }

        if ($fila === null) {
            return $this->notFound('La multa no existe.');
        }

        return $this->ok($fila, 'Estado de la multa actualizado. El monto no se modificó.');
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
            return $this->validationError(['multa' => $e->getMessage()], $e->getMessage());
        }

        return $this->conflict($e->getMessage());
    }
}
