<?php

namespace App\Controllers\Api;

use App\Models\DevolucionModel;
use App\Models\DetallePrestamoModel;
use App\Models\PrestamoModel;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/**
 * DevolucionController - Módulo 6: Gestión de devoluciones (RF-17, RF-18; RN-08, RN-09, RN-10, RN-13, RN-15)
 */
class DevolucionController extends BaseApiController
{
    /**
     * GET /api/devoluciones (RF-18)
     */
    public function index(): ResponseInterface
    {
        $filas = model(DevolucionModel::class)->listarHistorial([
            'q'            => $this->request->getGet('q') ?? $this->request->getGet('busqueda'),
            'id_usuario'   => $this->request->getGet('id_usuario'),
            'id_ejemplar'  => $this->request->getGet('id_ejemplar'),
            'fecha_inicio' => $this->request->getGet('fecha_inicio'),
            'fecha_fin'    => $this->request->getGet('fecha_fin'),
        ]);

        return $this->ok($filas, 'Devoluciones obtenidas');
    }

    /**
     * GET /api/devoluciones/pendientes/(:num) (apoyo a RF-17)
     */
    public function pendientesPorPrestamo($id = null): ResponseInterface
    {
        $modelo = model(PrestamoModel::class);
        $modelo->sincronizarVencidos();
        $prestamo = $modelo->find((int) $id);
        if (! is_array($prestamo)) {
            return $this->notFound('El préstamo no existe.');
        }

        $bases = $this->montosBase();
        $pendientes = [];
        foreach (model(DetallePrestamoModel::class)->obtenerEjemplaresConEstadoDevolucion((int) $id) as $ejemplar) {
            if ($ejemplar['devuelto']) {
                continue;
            }
            $dias = $this->diasRetraso((string) $prestamo['fecha_limite'], date('Y-m-d'));
            $pendientes[] = array_merge($ejemplar, $this->sugerencias($dias, $bases));
        }

        return $this->ok([
            'id_prestamo'    => (int) $prestamo['id'],
            'fecha_prestamo' => $prestamo['fecha_prestamo'],
            'fecha_limite'   => $prestamo['fecha_limite'],
            'id_estado'      => (int) $prestamo['id_estado'],
            'ejemplares'     => $pendientes,
        ], 'Ejemplares pendientes de devolución');
    }

    /**
     * POST /api/devoluciones (RF-17)
     */
    public function create(): ResponseInterface
    {
        $empleadoId = $this->currentEmpleadoId();
        if ($empleadoId === null) {
            return $this->error('Sesión no iniciada o expirada. Inicia sesión para continuar.', 401);
        }

        $input = $this->getInput();
        $errores = [];
        $idPrestamo = (int) ($input['id_prestamo'] ?? 0);
        $idEjemplar = (int) ($input['id_ejemplar'] ?? 0);
        if ($idPrestamo <= 0) {
            $errores['id_prestamo'] = 'Selecciona el préstamo.';
        }
        if ($idEjemplar <= 0) {
            $errores['id_ejemplar'] = 'Selecciona el ejemplar que se devuelve.';
        }

        $condicion = trim((string) ($input['condicion_entrega'] ?? ''));
        if (! in_array($condicion, ['Bueno', 'Dañado', 'Perdido'], true)) {
            $errores['condicion_entrega'] = 'La condición debe ser Bueno, Dañado o Perdido.';
        }

        $fecha = trim((string) ($input['fecha_devolucion'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d');
        }
        $fechaValida = \DateTime::createFromFormat('Y-m-d', $fecha);
        if ($fechaValida === false || $fechaValida->format('Y-m-d') !== $fecha) {
            $errores['fecha_devolucion'] = 'La fecha de devolución debe tener el formato aaaa-mm-dd.';
        }

        $observaciones = trim((string) ($input['observaciones'] ?? ''));
        if (mb_strlen($observaciones) > 200) {
            $errores['observaciones'] = 'Las observaciones no pueden superar 200 caracteres.';
        }

        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa los datos de la devolución.');
        }

        model(PrestamoModel::class)->sincronizarVencidos();
        $prestamo = model(PrestamoModel::class)->find($idPrestamo);
        if (! is_array($prestamo)) {
            return $this->notFound('El préstamo no existe.');
        }

        $dias = $this->diasRetraso((string) $prestamo['fecha_limite'], $fecha);
        $sugerida = $this->montoSugerido($condicion, $dias, $this->montosBase());
        $monto = array_key_exists('monto_multa', $input) ? $input['monto_multa'] : $sugerida['monto'];
        if (! is_numeric($monto) || (float) $monto < 0) {
            return $this->validationError(['monto_multa' => 'El monto de la multa debe ser un número igual o mayor que cero.']);
        }

        $multa = null;
        if ((float) $monto > 0) {
            $nota = trim((string) ($input['observaciones_multa'] ?? ''));
            if ($nota === '') {
                $nota = $sugerida['observaciones'];
            }
            $multa = [
                'id_tipo_multa' => $sugerida['id_tipo_multa'],
                'monto'         => round((float) $monto, 2),
                'observaciones' => mb_substr($nota, 0, 200),
            ];
        }

        try {
            $resultado = model(DevolucionModel::class)->registrarDevolucionConTransaccion([
                'id_prestamo'       => $idPrestamo,
                'id_ejemplar'       => $idEjemplar,
                'fecha_devolucion'  => $fecha,
                'id_empleado'       => $empleadoId,
                'condicion_entrega' => $condicion,
                'observaciones'     => $observaciones === '' ? null : $observaciones,
            ], $multa);
        } catch (RuntimeException $e) {
            return match ($e->getCode()) {
                404     => $this->notFound($e->getMessage()),
                422     => $this->validationError(['devolucion' => $e->getMessage()], $e->getMessage()),
                default => $this->conflict($e->getMessage()),
            };
        }

        $resultado['monto_sugerido'] = $sugerida['monto'];
        $resultado['dias_retraso']   = $dias;

        return $this->created($resultado, 'Devolución registrada correctamente');
    }

    /**
     * @return array{retraso: float, dano: float, perdida: float}
     */
    private function montosBase(): array
    {
        $filas = db_connect()->table('tipos_multa')->get()->getResultArray();
        $bases = [1 => 15.0, 2 => 100.0, 3 => 500.0];
        foreach ($filas as $fila) {
            $bases[(int) $fila['id']] = (float) $fila['monto_base'];
        }

        return [
            'retraso' => $bases[1],
            'dano'    => $bases[2],
            'perdida' => $bases[3],
        ];
    }

    private function diasRetraso(string $fechaLimite, string $fechaDevolucion): int
    {
        $limite = \DateTime::createFromFormat('Y-m-d', $fechaLimite);
        $devolucion = \DateTime::createFromFormat('Y-m-d', $fechaDevolucion);
        if ($limite === false || $devolucion === false) {
            return 0;
        }
        $limite->setTime(0, 0);
        $devolucion->setTime(0, 0);
        if ($devolucion <= $limite) {
            return 0;
        }

        return (int) $limite->diff($devolucion)->days;
    }

    /**
     * @param array{retraso: float, dano: float, perdida: float} $bases
     *
     * @return array<string, mixed>
     */
    private function sugerencias(int $dias, array $bases): array
    {
        return [
            'dias_retraso'    => $dias,
            'tarifa_retraso'  => round($bases['retraso'], 2),
            'multa_retraso'   => round($dias * $bases['retraso'], 2),
            'multa_dano'      => round($bases['dano'], 2),
            'multa_perdida'   => round($bases['perdida'], 2),
        ];
    }

    /**
     * @param array{retraso: float, dano: float, perdida: float} $bases
     *
     * @return array{monto: float, id_tipo_multa: int, observaciones: string}
     */
    private function montoSugerido(string $condicion, int $dias, array $bases): array
    {
        $retraso = round($dias * $bases['retraso'], 2);
        if ($condicion === 'Perdido') {
            return [
                'monto'          => round($bases['perdida'] + $retraso, 2),
                'id_tipo_multa'  => 3,
                'observaciones'  => $dias > 0
                    ? "Pérdida del ejemplar y {$dias} día(s) de retraso."
                    : 'Pérdida del ejemplar.',
            ];
        }
        if ($condicion === 'Dañado') {
            return [
                'monto'          => round($bases['dano'] + $retraso, 2),
                'id_tipo_multa'  => 2,
                'observaciones'  => $dias > 0
                    ? "Daño del ejemplar y {$dias} día(s) de retraso."
                    : 'Daño del ejemplar.',
            ];
        }

        return [
            'monto'          => $retraso,
            'id_tipo_multa'  => 1,
            'observaciones'  => $dias > 0 ? "Retraso de {$dias} día(s)." : '',
        ];
    }
}
