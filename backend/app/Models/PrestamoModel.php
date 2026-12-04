<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

/**
 * Modelo para la tabla `prestamos` (encabezado de préstamo - RF-14..16, RN-04..07).
 */
class PrestamoModel extends Model
{
    protected $table            = 'prestamos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'fecha_prestamo',
        'fecha_limite',
        'id_usuario',
        'id_empleado',
        'id_estado',
        'observaciones',
    ];

    /**
     * Pasa a Vencido los préstamos activos cuya fecha límite ya pasó.
     */
    public function sincronizarVencidos(): int
    {
        $this->db->table('prestamos')
            ->where('id_estado', 1)
            ->where('fecha_limite <', date('Y-m-d'))
            ->update(['id_estado' => 3]);

        return $this->db->affectedRows();
    }

    /**
     * Lista préstamos con lector, empleado, estado y conteo de ejemplares.
     *
     * @param array<string, mixed> $filtros
     *
     * @return list<array<string, mixed>>
     */
    public function listarConDetalle(array $filtros = []): array
    {
        $builder = $this->db->table('prestamos')
            ->select(
                'prestamos.id, prestamos.fecha_prestamo, prestamos.fecha_limite, prestamos.id_usuario, '
                . 'prestamos.id_empleado, prestamos.id_estado, prestamos.observaciones, '
                . 'usuarios.numero_control, usuarios.nombre AS lector_nombre, usuarios.apellido_paterno AS lector_apellido_paterno, '
                . 'usuarios.apellido_materno AS lector_apellido_materno, '
                . 'empleados.nombre AS empleado_nombre, empleados.apellido_paterno AS empleado_apellido, '
                . 'estados_prestamo.nombre AS estado, '
                . '(SELECT COUNT(*) FROM detalle_prestamo dp WHERE dp.id_prestamo = prestamos.id) AS total_ejemplares, '
                . '(SELECT COUNT(*) FROM detalle_prestamo dp '
                . 'LEFT JOIN devoluciones d ON d.id_prestamo = dp.id_prestamo AND d.id_ejemplar = dp.id_ejemplar '
                . 'WHERE dp.id_prestamo = prestamos.id AND d.id IS NULL) AS pendientes',
                false
            )
            ->join('usuarios', 'usuarios.id = prestamos.id_usuario', 'inner')
            ->join('empleados', 'empleados.id = prestamos.id_empleado', 'inner')
            ->join('estados_prestamo', 'estados_prestamo.id = prestamos.id_estado', 'inner')
            ->orderBy('prestamos.fecha_prestamo', 'DESC')
            ->orderBy('prestamos.id', 'DESC');

        $id = (int) ($filtros['id'] ?? 0);
        if ($id > 0) {
            $builder->where('prestamos.id', $id);
        }

        $idUsuario = (int) ($filtros['id_usuario'] ?? 0);
        if ($idUsuario > 0) {
            $builder->where('prestamos.id_usuario', $idUsuario);
        }

        $idEstado = (int) ($filtros['id_estado'] ?? 0);
        if ($idEstado > 0) {
            $builder->where('prestamos.id_estado', $idEstado);
        }

        $inicio = trim((string) ($filtros['fecha_inicio'] ?? ''));
        if ($inicio !== '') {
            $builder->where('prestamos.fecha_prestamo >=', $inicio);
        }

        $fin = trim((string) ($filtros['fecha_fin'] ?? ''));
        if ($fin !== '') {
            $builder->where('prestamos.fecha_prestamo <=', $fin);
        }

        $q = trim((string) ($filtros['q'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('usuarios.nombre', $q)
                ->orLike('usuarios.apellido_paterno', $q)
                ->orLike('usuarios.numero_control', $q)
                ->orLike('prestamos.id', $q)
                ->groupEnd();
        }

        $filas = $builder->get()->getResultArray();
        $detalle = model(DetallePrestamoModel::class);

        return array_map(function (array $fila) use ($filtros, $detalle): array {
            $fila = $this->normalizar($fila);
            if (! empty($filtros['con_ejemplares'])) {
                $fila['ejemplares'] = $detalle->obtenerEjemplaresConEstadoDevolucion((int) $fila['id']);
            }

            return $fila;
        }, $filas);
    }

    /**
     * Registra encabezado, detalle y préstamo de ejemplares en una transacción (RN-03..RN-07).
     *
     * @param array<string, mixed> $datosPrestamo
     * @param list<int>            $ejemplarIds
     */
    public function registrarConTransaccion(array $datosPrestamo, array $ejemplarIds): int
    {
        $ids = [];
        foreach ($ejemplarIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        if ($ids === [] || count($ids) !== count($ejemplarIds)) {
            throw new RuntimeException('Selecciona ejemplares distintos y disponibles.', 422);
        }

        $this->sincronizarVencidos();

        $db = $this->db;
        $db->transBegin();

        try {
            $usuario = $db->query(
                'SELECT usuarios.id, usuarios.activo, tipos_usuario.dias_prestamo, tipos_usuario.limite_ejemplares
                 FROM usuarios INNER JOIN tipos_usuario ON tipos_usuario.id = usuarios.id_tipo_usuario
                 WHERE usuarios.id = ? FOR UPDATE',
                [(int) $datosPrestamo['id_usuario']]
            )->getRowArray();

            if (! is_array($usuario)) {
                throw new RuntimeException('El lector no existe.', 404);
            }
            if ((int) $usuario['activo'] !== 1) {
                throw new RuntimeException('El lector está inactivo y no puede recibir préstamos.', 409);
            }

            $vencidos = (int) $db->table('prestamos')
                ->where('id_usuario', (int) $usuario['id'])
                ->where('id_estado', 3)
                ->countAllResults();
            if ($vencidos > 0) {
                throw new RuntimeException(
                    'El lector tiene préstamos vencidos. No se pueden registrar nuevos préstamos hasta que los regularice.',
                    409
                );
            }

            $pendientes = $this->contarPendientes((int) $usuario['id']);
            $limite     = (int) $usuario['limite_ejemplares'];
            if ($pendientes + count($ids) > $limite) {
                throw new RuntimeException(
                    "El lector superaría su límite de {$limite} ejemplares. Tiene {$pendientes} pendiente(s) y solicita " . count($ids) . '.',
                    409
                );
            }

            $esperada = $this->sumarDias((string) $datosPrestamo['fecha_prestamo'], (int) $usuario['dias_prestamo']);
            if ((string) $datosPrestamo['fecha_limite'] !== $esperada) {
                throw new RuntimeException(
                    "La fecha límite debe ser {$esperada}, según los {$usuario['dias_prestamo']} días del tipo de lector.",
                    422
                );
            }

            $marcas = implode(',', array_fill(0, count($ids), '?'));
            $ejemplares = $db->query(
                "SELECT id, id_libro, id_estado, codigo_inventario FROM ejemplares WHERE id IN ({$marcas}) FOR UPDATE",
                $ids
            )->getResultArray();

            if (count($ejemplares) !== count($ids)) {
                throw new RuntimeException('Uno o más ejemplares no existen.', 409);
            }

            foreach ($ejemplares as $ejemplar) {
                if ((int) $ejemplar['id_estado'] !== 1) {
                    throw new RuntimeException(
                        'El ejemplar ' . $ejemplar['codigo_inventario'] . ' no está disponible para préstamo.',
                        409
                    );
                }
            }

            $prestamoId = $this->insert([
                'fecha_prestamo' => $datosPrestamo['fecha_prestamo'],
                'fecha_limite'   => $datosPrestamo['fecha_limite'],
                'id_usuario'     => (int) $datosPrestamo['id_usuario'],
                'id_empleado'    => (int) $datosPrestamo['id_empleado'],
                'id_estado'      => 1,
                'observaciones'  => $datosPrestamo['observaciones'] ?? null,
            ], true);

            if ($prestamoId === false) {
                throw new RuntimeException('No se pudo registrar el préstamo.', 409);
            }

            $detalles = [];
            foreach ($ids as $idEjemplar) {
                $detalles[] = [
                    'id_prestamo' => (int) $prestamoId,
                    'id_ejemplar' => $idEjemplar,
                ];
            }
            $db->table('detalle_prestamo')->insertBatch($detalles);
            $db->table('ejemplares')->whereIn('id', $ids)->update(['id_estado' => 2]);

            $libros = [];
            foreach ($ejemplares as $ejemplar) {
                $libros[(int) $ejemplar['id_libro']] = (int) $ejemplar['id_libro'];
            }
            foreach ($libros as $idLibro) {
                $reserva = $db->query(
                    "SELECT id FROM reservaciones
                     WHERE id_usuario = ? AND id_libro = ? AND estado = 'Disponible'
                     ORDER BY fecha_reservacion ASC, id ASC LIMIT 1 FOR UPDATE",
                    [(int) $usuario['id'], $idLibro]
                )->getRowArray();
                if (is_array($reserva)) {
                    $db->table('reservaciones')->where('id', (int) $reserva['id'])->update(['estado' => 'Atendida']);
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new RuntimeException('No se pudo completar el préstamo.', 409);
            }

            $db->transCommit();

            return (int) $prestamoId;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Cancela un préstamo activo sin devoluciones y libera sus ejemplares.
     */
    public function cancelarConTransaccion(int $idPrestamo): bool
    {
        $this->sincronizarVencidos();

        $db = $this->db;
        $db->transBegin();

        try {
            $prestamo = $db->query(
                'SELECT id, id_estado FROM prestamos WHERE id = ? FOR UPDATE',
                [$idPrestamo]
            )->getRowArray();

            if (! is_array($prestamo)) {
                throw new RuntimeException('El préstamo no existe.', 404);
            }
            if ((int) $prestamo['id_estado'] !== 1) {
                throw new RuntimeException('Solo se puede cancelar un préstamo activo y sin devoluciones.', 409);
            }

            $devoluciones = (int) $db->table('devoluciones')->where('id_prestamo', $idPrestamo)->countAllResults();
            if ($devoluciones > 0) {
                throw new RuntimeException('No se puede cancelar el préstamo porque ya tiene devoluciones registradas.', 409);
            }

            $ejemplares = $db->table('detalle_prestamo')
                ->select('id_ejemplar')
                ->where('id_prestamo', $idPrestamo)
                ->get()
                ->getResultArray();
            $ids = array_map(static fn (array $fila): int => (int) $fila['id_ejemplar'], $ejemplares);

            $this->update($idPrestamo, ['id_estado' => 4]);
            if ($ids !== []) {
                $db->table('ejemplares')->whereIn('id', $ids)->update(['id_estado' => 1]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new RuntimeException('No se pudo cancelar el préstamo.', 409);
            }

            $db->transCommit();

            return true;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    public function sumarDias(string $fecha, int $dias): string
    {
        $base = \DateTime::createFromFormat('Y-m-d', $fecha) ?: new \DateTime($fecha);
        $base->setTime(0, 0);
        $base->modify('+' . $dias . ' days');

        return $base->format('Y-m-d');
    }

    private function contarPendientes(int $idUsuario): int
    {
        return (int) $this->db->table('detalle_prestamo')
            ->join('prestamos', 'prestamos.id = detalle_prestamo.id_prestamo', 'inner')
            ->join(
                'devoluciones',
                'devoluciones.id_prestamo = detalle_prestamo.id_prestamo AND devoluciones.id_ejemplar = detalle_prestamo.id_ejemplar',
                'left',
                false
            )
            ->where('prestamos.id_usuario', $idUsuario)
            ->where('devoluciones.id', null)
            ->whereIn('prestamos.id_estado', [1, 3])
            ->countAllResults();
    }

    /**
     * @param array<string, mixed> $fila
     *
     * @return array<string, mixed>
     */
    private function normalizar(array $fila): array
    {
        $fila['id']               = (int) $fila['id'];
        $fila['id_usuario']       = (int) $fila['id_usuario'];
        $fila['id_empleado']      = (int) $fila['id_empleado'];
        $fila['id_estado']        = (int) $fila['id_estado'];
        $fila['total_ejemplares'] = (int) $fila['total_ejemplares'];
        $fila['pendientes']       = (int) $fila['pendientes'];
        $fila['lector']           = trim(
            ($fila['lector_nombre'] ?? '') . ' ' . ($fila['lector_apellido_paterno'] ?? '') . ' ' . ($fila['lector_apellido_materno'] ?? '')
        );
        $fila['empleado']         = trim(($fila['empleado_nombre'] ?? '') . ' ' . ($fila['empleado_apellido'] ?? ''));

        return $fila;
    }
}
