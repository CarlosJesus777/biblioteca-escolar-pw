<?php

namespace App\Controllers\Api;

use App\Models\PrestamoModel;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * PrestamoController - Módulo 5: Gestión de préstamos (RF-14, RF-15, RF-16; RN-03..RN-07, RN-15)
 */
class PrestamoController extends BaseApiController
{
    /**
     * GET /api/prestamos (RF-15)
     */
    public function index(): ResponseInterface
    {
        $modelo = model(PrestamoModel::class);
        $modelo->sincronizarVencidos();

        $prestamos = $modelo->listarConDetalle([
            'q'            => $this->request->getGet('q') ?? $this->request->getGet('busqueda'),
            'id_usuario'   => $this->request->getGet('id_usuario'),
            'id_estado'    => $this->request->getGet('id_estado'),
            'fecha_inicio' => $this->request->getGet('fecha_inicio'),
            'fecha_fin'    => $this->request->getGet('fecha_fin'),
        ]);

        return $this->ok($prestamos, 'Préstamos obtenidos');
    }

    /**
     * GET /api/prestamos/(:num) (RF-15)
     */
    public function show($id = null): ResponseInterface
    {
        $modelo = model(PrestamoModel::class);
        $modelo->sincronizarVencidos();
        $filas = $modelo->listarConDetalle(['id' => (int) $id, 'con_ejemplares' => true]);
        if ($filas === []) {
            return $this->notFound('El préstamo no existe.');
        }

        return $this->ok($filas[0], 'Préstamo obtenido');
    }

    /**
     * POST /api/prestamos (RF-14)
     */
    public function create(): ResponseInterface
    {
        $empleadoId = $this->currentEmpleadoId();
        if ($empleadoId === null) {
            return $this->error('Sesión no iniciada o expirada. Inicia sesión para continuar.', 401);
        }

        $input = $this->getInput();
        $errores = [];
        $idUsuario = (int) ($input['id_usuario'] ?? 0);
        if ($idUsuario <= 0) {
            $errores['id_usuario'] = 'Selecciona un lector.';
        }

        $fecha = trim((string) ($input['fecha_prestamo'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d');
        }
        $fechaValida = \DateTime::createFromFormat('Y-m-d', $fecha);
        if ($fechaValida === false || $fechaValida->format('Y-m-d') !== $fecha) {
            $errores['fecha_prestamo'] = 'La fecha de préstamo debe tener el formato aaaa-mm-dd.';
        }

        $ejemplares = $input['ejemplares'] ?? $input['ejemplar_ids'] ?? $input['id_ejemplares'] ?? [];
        if (! is_array($ejemplares) || $ejemplares === []) {
            $errores['ejemplares'] = 'Agrega al menos un ejemplar al préstamo.';
        }

        $observaciones = trim((string) ($input['observaciones'] ?? ''));
        if (mb_strlen($observaciones) > 200) {
            $errores['observaciones'] = 'Las observaciones no pueden superar 200 caracteres.';
        }

        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa los datos del préstamo.');
        }

        $usuario = db_connect()->table('usuarios')
            ->select('tipos_usuario.dias_prestamo')
            ->join('tipos_usuario', 'tipos_usuario.id = usuarios.id_tipo_usuario', 'inner')
            ->where('usuarios.id', $idUsuario)
            ->get()
            ->getRowArray();
        if (! is_array($usuario)) {
            return $this->notFound('El lector no existe.');
        }

        $modelo = model(PrestamoModel::class);
        $limite = $modelo->sumarDias($fecha, (int) $usuario['dias_prestamo']);
        $enviada = trim((string) ($input['fecha_limite'] ?? ''));
        if ($enviada !== '' && $enviada !== $limite) {
            return $this->validationError(
                ['fecha_limite' => "La fecha límite debe ser {$limite}, de acuerdo con los días de préstamo del lector."],
                'La fecha límite no coincide con la política del lector.'
            );
        }

        try {
            $id = $modelo->registrarConTransaccion([
                'fecha_prestamo' => $fecha,
                'fecha_limite'   => $limite,
                'id_usuario'     => $idUsuario,
                'id_empleado'    => $empleadoId,
                'observaciones'  => $observaciones === '' ? null : $observaciones,
            ], $ejemplares);
        } catch (RuntimeException $e) {
            return $this->traducir($e);
        }

        $creado = $modelo->listarConDetalle(['id' => $id, 'con_ejemplares' => true]);

        return $this->created($creado[0] ?? ['id' => $id], 'Préstamo registrado correctamente');
    }

    /**
     * PUT /api/prestamos/(:num) (RF-16)
     */
    public function update($id = null): ResponseInterface
    {
        $prestamoId = (int) $id;
        $modelo     = model(PrestamoModel::class);
        $modelo->sincronizarVencidos();
        $actual = $modelo->find($prestamoId);
        if (! is_array($actual)) {
            return $this->notFound('El préstamo no existe.');
        }

        $input = $this->getInput();
        $datos = [];
        if (array_key_exists('observaciones', $input)) {
            $observaciones = trim((string) $input['observaciones']);
            if (mb_strlen($observaciones) > 200) {
                return $this->validationError(['observaciones' => 'Las observaciones no pueden superar 200 caracteres.']);
            }
            $datos['observaciones'] = $observaciones === '' ? null : $observaciones;
        }

        if (array_key_exists('fecha_limite', $input) && trim((string) $input['fecha_limite']) !== '') {
            if (! in_array((int) $actual['id_estado'], [1, 3], true)) {
                return $this->conflict('Solo se puede ajustar la fecha límite de un préstamo activo o vencido.');
            }
            $limite = trim((string) $input['fecha_limite']);
            $valida = \DateTime::createFromFormat('Y-m-d', $limite);
            if ($valida === false || $valida->format('Y-m-d') !== $limite || $limite < (string) $actual['fecha_prestamo']) {
                return $this->validationError([
                    'fecha_limite' => 'La fecha límite debe ser válida y no anterior a la fecha del préstamo.',
                ]);
            }
            $datos['fecha_limite'] = $limite;
        }

        if ($datos === []) {
            return $this->validationError(['observaciones' => 'No hay cambios para guardar.']);
        }

        if ($modelo->update($prestamoId, $datos) === false) {
            return $this->error('No se pudo actualizar el préstamo.');
        }

        $filas = $modelo->listarConDetalle(['id' => $prestamoId, 'con_ejemplares' => true]);

        return $this->ok($filas[0] ?? null, 'Préstamo actualizado correctamente');
    }

    /**
     * POST /api/prestamos/(:num)/cancelar (RF-16, RN-15)
     */
    public function cancelar($id = null): ResponseInterface
    {
        try {
            model(PrestamoModel::class)->cancelarConTransaccion((int) $id);
        } catch (RuntimeException $e) {
            return $this->traducir($e);
        }

        $filas = model(PrestamoModel::class)->listarConDetalle(['id' => (int) $id, 'con_ejemplares' => true]);

        return $this->ok($filas[0] ?? null, 'Préstamo cancelado y ejemplares liberados.');
    }

    private function traducir(RuntimeException $e): ResponseInterface
    {
        return match ($e->getCode()) {
            404     => $this->notFound($e->getMessage()),
            422     => $this->validationError(['prestamo' => $e->getMessage()], $e->getMessage()),
            default => $this->conflict($e->getMessage()),
        };
    }
}
