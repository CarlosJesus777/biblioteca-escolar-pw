<?php

namespace App\Controllers\Api;

use App\Models\PrestamoModel;
use App\Models\ReservacionModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * HistorialController - Módulo 9: Historial unificado de movimientos (RF-25; RN-07, RN-08, RN-13, RN-15)
 */
class HistorialController extends BaseApiController
{
    /**
     * GET /api/historial (RF-25)
     */
    public function index(): ResponseInterface
    {
        model(PrestamoModel::class)->sincronizarVencidos();
        model(ReservacionModel::class)->sincronizarVencidas();

        $tipoPedido = trim((string) ($this->request->getGet('tipo_evento') ?? ''));
        $tipo = $this->normalizarTipo($tipoPedido);
        if ($tipoPedido !== '' && $tipo === null) {
            return $this->validationError(
                ['tipo_evento' => 'El tipo debe ser préstamo, devolución o multa.'],
                'Revisa los filtros del historial.'
            );
        }

        $inicio = trim((string) ($this->request->getGet('fecha_inicio') ?? ''));
        $fin = trim((string) ($this->request->getGet('fecha_fin') ?? ''));
        if (($inicio !== '' && ! $this->esFecha($inicio)) || ($fin !== '' && ! $this->esFecha($fin))) {
            return $this->validationError(
                ['fecha' => 'Las fechas deben tener el formato aaaa-mm-dd.'],
                'Revisa los filtros del historial.'
            );
        }
        if ($inicio !== '' && $fin !== '' && $inicio > $fin) {
            return $this->validationError(
                ['fecha_inicio' => 'La fecha de inicio no puede ser posterior a la fecha final.'],
                'Revisa los filtros del historial.'
            );
        }

        $sql = "SELECT fecha, tipo_evento, id_usuario, lector, numero_control, detalle, referencia, monto, estado
                FROM (
                    SELECT p.fecha_prestamo AS fecha, 'Préstamo' AS tipo_evento, p.id_usuario AS id_usuario,
                        TRIM(CONCAT(u.nombre, ' ', u.apellido_paterno, ' ', IFNULL(u.apellido_materno, ''))) AS lector,
                        u.numero_control AS numero_control,
                        CONCAT('Préstamo #', p.id) AS detalle,
                        p.id AS referencia,
                        NULL AS monto,
                        ep.nombre AS estado
                    FROM prestamos p
                    INNER JOIN usuarios u ON u.id = p.id_usuario
                    INNER JOIN estados_prestamo ep ON ep.id = p.id_estado
                    UNION ALL
                    SELECT d.fecha_devolucion, 'Devolución', p.id_usuario,
                        TRIM(CONCAT(u.nombre, ' ', u.apellido_paterno, ' ', IFNULL(u.apellido_materno, ''))),
                        u.numero_control,
                        CONCAT(e.codigo_inventario, ' · ', IFNULL(l.titulo, ''), ' · ', d.condicion_entrega),
                        d.id,
                        NULL,
                        d.condicion_entrega
                    FROM devoluciones d
                    INNER JOIN prestamos p ON p.id = d.id_prestamo
                    INNER JOIN usuarios u ON u.id = p.id_usuario
                    INNER JOIN ejemplares e ON e.id = d.id_ejemplar
                    INNER JOIN libros l ON l.id = e.id_libro
                    UNION ALL
                    SELECT m.fecha, 'Multa', m.id_usuario,
                        TRIM(CONCAT(u.nombre, ' ', u.apellido_paterno, ' ', IFNULL(u.apellido_materno, ''))),
                        u.numero_control,
                        CONCAT(tm.nombre, ' · préstamo #', m.id_prestamo),
                        m.id,
                        m.monto,
                        m.estado
                    FROM multas m
                    INNER JOIN usuarios u ON u.id = m.id_usuario
                    INNER JOIN tipos_multa tm ON tm.id = m.id_tipo_multa
                ) movimientos
                WHERE 1 = 1";
        $binds = [];

        $idUsuario = (int) ($this->request->getGet('id_usuario') ?? 0);
        if ($idUsuario > 0) {
            $sql .= ' AND id_usuario = ?';
            $binds[] = $idUsuario;
        }
        if ($tipo) {
            $sql .= ' AND tipo_evento = ?';
            $binds[] = $tipo;
        }
        if ($inicio !== '') {
            $sql .= ' AND fecha >= ?';
            $binds[] = $inicio;
        }
        if ($fin !== '') {
            $sql .= ' AND fecha <= ?';
            $binds[] = $fin;
        }

        $q = trim((string) ($this->request->getGet('q') ?? ''));
        if ($q !== '') {
            $sql .= ' AND (lector LIKE ? OR numero_control LIKE ? OR detalle LIKE ?)';
            $like = '%' . $q . '%';
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }

        $sql .= ' ORDER BY fecha DESC, referencia DESC';
        $filas = db_connect()->query($sql, $binds)->getResultArray();
        $datos = array_map(static function (array $fila): array {
            return [
                'fecha'          => $fila['fecha'],
                'tipo_evento'    => $fila['tipo_evento'],
                'id_usuario'     => (int) $fila['id_usuario'],
                'lector'         => trim((string) $fila['lector']),
                'numero_control' => (string) ($fila['numero_control'] ?? ''),
                'detalle'        => (string) $fila['detalle'],
                'referencia'     => (int) $fila['referencia'],
                'monto'          => $fila['monto'] === null ? null : round((float) $fila['monto'], 2),
                'estado'         => (string) ($fila['estado'] ?? ''),
            ];
        }, $filas);

        return $this->ok($datos, 'Historial obtenido');
    }

    private function normalizarTipo(string $valor): ?string
    {
        $valor = mb_strtolower(trim($valor));
        if ($valor === '') {
            return '';
        }

        return match ($valor) {
            'prestamo', 'préstamo'     => 'Préstamo',
            'devolucion', 'devolución' => 'Devolución',
            'multa'                    => 'Multa',
            default                    => null,
        };
    }

    private function esFecha(string $fecha): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $fecha);

        return $dt !== false && $dt->format('Y-m-d') === $fecha;
    }
}
