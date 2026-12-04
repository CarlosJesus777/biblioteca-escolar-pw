<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

/**
 * Modelo para la tabla `devoluciones` (devolución individual por ejemplar - RF-17..18, RN-08..10).
 */
class DevolucionModel extends Model
{
    protected $table            = 'devoluciones';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_prestamo',
        'id_ejemplar',
        'fecha_devolucion',
        'id_empleado',
        'condicion_entrega',
        'observaciones',
    ];

    /**
     * Historial de devoluciones con lector, ejemplar y empleado que recibió.
     *
     * @param array<string, mixed> $filtros
     *
     * @return list<array<string, mixed>>
     */
    public function listarHistorial(array $filtros = []): array
    {
        $builder = $this->db->table('devoluciones')
            ->select(
                'devoluciones.id, devoluciones.id_prestamo, devoluciones.id_ejemplar, devoluciones.fecha_devolucion, '
                . 'devoluciones.id_empleado, devoluciones.condicion_entrega, devoluciones.observaciones, '
                . 'ejemplares.codigo_inventario, libros.titulo, prestamos.id_usuario, prestamos.fecha_limite, '
                . 'usuarios.nombre AS lector_nombre, usuarios.apellido_paterno AS lector_apellido, usuarios.numero_control, '
                . 'empleados.nombre AS empleado_nombre, empleados.apellido_paterno AS empleado_apellido'
            )
            ->join('prestamos', 'prestamos.id = devoluciones.id_prestamo', 'inner')
            ->join('usuarios', 'usuarios.id = prestamos.id_usuario', 'inner')
            ->join('empleados', 'empleados.id = devoluciones.id_empleado', 'inner')
            ->join('ejemplares', 'ejemplares.id = devoluciones.id_ejemplar', 'inner')
            ->join('libros', 'libros.id = ejemplares.id_libro', 'inner')
            ->orderBy('devoluciones.fecha_devolucion', 'DESC')
            ->orderBy('devoluciones.id', 'DESC');

        $idUsuario = (int) ($filtros['id_usuario'] ?? 0);
        if ($idUsuario > 0) {
            $builder->where('prestamos.id_usuario', $idUsuario);
        }

        $idEjemplar = (int) ($filtros['id_ejemplar'] ?? 0);
        if ($idEjemplar > 0) {
            $builder->where('devoluciones.id_ejemplar', $idEjemplar);
        }

        $inicio = trim((string) ($filtros['fecha_inicio'] ?? ''));
        if ($inicio !== '') {
            $builder->where('devoluciones.fecha_devolucion >=', $inicio);
        }

        $fin = trim((string) ($filtros['fecha_fin'] ?? ''));
        if ($fin !== '') {
            $builder->where('devoluciones.fecha_devolucion <=', $fin);
        }

        $q = trim((string) ($filtros['q'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('usuarios.nombre', $q)
                ->orLike('usuarios.apellido_paterno', $q)
                ->orLike('usuarios.numero_control', $q)
                ->orLike('ejemplares.codigo_inventario', $q)
                ->orLike('libros.titulo', $q)
                ->groupEnd();
        }

        return array_map(static function (array $fila): array {
            $fila['id']          = (int) $fila['id'];
            $fila['id_prestamo'] = (int) $fila['id_prestamo'];
            $fila['id_ejemplar'] = (int) $fila['id_ejemplar'];
            $fila['id_empleado'] = (int) $fila['id_empleado'];
            $fila['id_usuario']  = (int) $fila['id_usuario'];
            $fila['lector']      = trim(($fila['lector_nombre'] ?? '') . ' ' . ($fila['lector_apellido'] ?? ''));
            $fila['empleado']    = trim(($fila['empleado_nombre'] ?? '') . ' ' . ($fila['empleado_apellido'] ?? ''));

            return $fila;
        }, $builder->get()->getResultArray());
    }

    /**
     * Registra la devolución de un ejemplar y sus efectos en la misma transacción.
     *
     * @param array<string, mixed>      $datos
     * @param array<string, mixed>|null $multaData
     *
     * @return array<string, mixed>
     */
    public function registrarDevolucionConTransaccion(array $datos, ?array $multaData = null): array
    {
        model(PrestamoModel::class)->sincronizarVencidos();

        $db = $this->db;
        $db->transBegin();

        try {
            $idPrestamo = (int) $datos['id_prestamo'];
            $idEjemplar = (int) $datos['id_ejemplar'];
            $prestamo   = $db->query(
                'SELECT id, id_usuario, id_estado, fecha_prestamo, fecha_limite FROM prestamos WHERE id = ? FOR UPDATE',
                [$idPrestamo]
            )->getRowArray();

            if (! is_array($prestamo)) {
                throw new RuntimeException('El préstamo no existe.', 404);
            }
            if (in_array((int) $prestamo['id_estado'], [2, 4], true)) {
                throw new RuntimeException('Este préstamo ya está cerrado y no admite devoluciones.', 409);
            }
            if ((string) $datos['fecha_devolucion'] < (string) $prestamo['fecha_prestamo']) {
                throw new RuntimeException('La fecha de devolución no puede ser anterior a la fecha del préstamo.', 422);
            }

            $detalle = $db->query(
                'SELECT id FROM detalle_prestamo WHERE id_prestamo = ? AND id_ejemplar = ? FOR UPDATE',
                [$idPrestamo, $idEjemplar]
            )->getRowArray();
            if (! is_array($detalle)) {
                throw new RuntimeException('El ejemplar no pertenece a este préstamo.', 409);
            }

            $duplicada = (int) $db->table('devoluciones')
                ->where('id_prestamo', $idPrestamo)
                ->where('id_ejemplar', $idEjemplar)
                ->countAllResults();
            if ($duplicada > 0) {
                throw new RuntimeException('Ese ejemplar ya fue devuelto en este préstamo.', 409);
            }

            $condicion = (string) $datos['condicion_entrega'];
            $estadoEjemplar = match ($condicion) {
                'Bueno'   => 1,
                'Dañado'  => 3,
                'Perdido' => 4,
                default   => throw new RuntimeException('La condición de entrega debe ser Bueno, Dañado o Perdido.', 422),
            };

            $devolucionId = $this->insert([
                'id_prestamo'       => $idPrestamo,
                'id_ejemplar'       => $idEjemplar,
                'fecha_devolucion'  => $datos['fecha_devolucion'],
                'id_empleado'       => (int) $datos['id_empleado'],
                'condicion_entrega' => $condicion,
                'observaciones'     => $datos['observaciones'] ?? null,
            ], true);

            if ($devolucionId === false) {
                throw new RuntimeException('No se pudo registrar la devolución.', 409);
            }

            $ejemplar = $db->query(
                'SELECT id, id_libro FROM ejemplares WHERE id = ? FOR UPDATE',
                [$idEjemplar]
            )->getRowArray();
            $db->table('ejemplares')->where('id', $idEjemplar)->update(['id_estado' => $estadoEjemplar]);

            $pendientes = (int) $db->table('detalle_prestamo')
                ->join(
                    'devoluciones',
                    'devoluciones.id_prestamo = detalle_prestamo.id_prestamo AND devoluciones.id_ejemplar = detalle_prestamo.id_ejemplar',
                    'left',
                    false
                )
                ->where('detalle_prestamo.id_prestamo', $idPrestamo)
                ->where('devoluciones.id', null)
                ->countAllResults();

            $prestamoCerrado = false;
            if ($pendientes === 0) {
                $db->table('prestamos')->where('id', $idPrestamo)->update(['id_estado' => 2]);
                $prestamoCerrado = true;
            }

            $multaId = null;
            if (is_array($multaData) && (float) ($multaData['monto'] ?? 0) > 0) {
                $db->table('multas')->insert([
                    'id_usuario'     => (int) $prestamo['id_usuario'],
                    'id_prestamo'    => $idPrestamo,
                    'id_tipo_multa'  => (int) $multaData['id_tipo_multa'],
                    'fecha'          => $datos['fecha_devolucion'],
                    'monto'          => round((float) $multaData['monto'], 2),
                    'estado'         => 'Pendiente',
                    'observaciones'  => $multaData['observaciones'] ?? null,
                ]);
                $multaId = (int) $db->insertID();
            }

            $reservacionId = null;
            if ($estadoEjemplar === 1 && is_array($ejemplar)) {
                $reserva = $db->query(
                    "SELECT id FROM reservaciones
                     WHERE id_libro = ? AND estado = 'Pendiente'
                     ORDER BY fecha_reservacion ASC, id ASC LIMIT 1 FOR UPDATE",
                    [(int) $ejemplar['id_libro']]
                )->getRowArray();
                if (is_array($reserva)) {
                    $db->table('reservaciones')->where('id', (int) $reserva['id'])->update(['estado' => 'Disponible']);
                    $reservacionId = (int) $reserva['id'];
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new RuntimeException('No se pudo completar la devolución.', 409);
            }

            $db->transCommit();

            return [
                'id'                    => (int) $devolucionId,
                'id_prestamo'           => $idPrestamo,
                'id_ejemplar'           => $idEjemplar,
                'fecha_devolucion'      => $datos['fecha_devolucion'],
                'condicion_entrega'     => $condicion,
                'id_estado_ejemplar'    => $estadoEjemplar,
                'prestamo_cerrado'      => $prestamoCerrado,
                'pendientes'            => $pendientes,
                'multa_id'              => $multaId,
                'reservacion_id'        => $reservacionId,
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
