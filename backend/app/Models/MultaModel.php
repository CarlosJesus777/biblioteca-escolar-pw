<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

/**
 * Modelo para la tabla `multas` (RF-21..22, RN-13..15).
 */
class MultaModel extends Model
{
    protected $table            = 'multas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_usuario',
        'id_prestamo',
        'id_tipo_multa',
        'fecha',
        'monto',
        'estado',
        'observaciones',
    ];

    /**
     * @param array<string, mixed> $filtros
     *
     * @return list<array<string, mixed>>
     */
    public function listarConDetalles(array $filtros = []): array
    {
        $builder = $this->db->table('multas')
            ->select(
                'multas.id, multas.id_usuario, multas.id_prestamo, multas.id_tipo_multa, multas.fecha, '
                . 'multas.monto, multas.estado, multas.observaciones, '
                . 'tipos_multa.nombre AS tipo_multa, tipos_multa.monto_base, '
                . 'usuarios.numero_control, usuarios.nombre AS lector_nombre, usuarios.apellido_paterno, '
                . 'usuarios.apellido_materno'
            )
            ->join('usuarios', 'usuarios.id = multas.id_usuario', 'inner')
            ->join('tipos_multa', 'tipos_multa.id = multas.id_tipo_multa', 'inner')
            ->orderBy('multas.fecha', 'DESC')
            ->orderBy('multas.id', 'DESC');

        $id = (int) ($filtros['id'] ?? 0);
        if ($id > 0) {
            $builder->where('multas.id', $id);
        }

        $idUsuario = (int) ($filtros['id_usuario'] ?? 0);
        if ($idUsuario > 0) {
            $builder->where('multas.id_usuario', $idUsuario);
        }

        $idPrestamo = (int) ($filtros['id_prestamo'] ?? 0);
        if ($idPrestamo > 0) {
            $builder->where('multas.id_prestamo', $idPrestamo);
        }

        $estado = trim((string) ($filtros['estado'] ?? ''));
        if ($estado !== '') {
            $builder->where('multas.estado', $estado);
        }

        $inicio = trim((string) ($filtros['fecha_inicio'] ?? ''));
        if ($inicio !== '') {
            $builder->where('multas.fecha >=', $inicio);
        }

        $fin = trim((string) ($filtros['fecha_fin'] ?? ''));
        if ($fin !== '') {
            $builder->where('multas.fecha <=', $fin);
        }

        $q = trim((string) ($filtros['q'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('usuarios.nombre', $q)
                ->orLike('usuarios.apellido_paterno', $q)
                ->orLike('usuarios.apellido_materno', $q)
                ->orLike('usuarios.numero_control', $q)
                ->orLike('tipos_multa.nombre', $q)
                ->orLike('multas.id_prestamo', $q)
                ->groupEnd();
        }

        return array_map(fn (array $fila): array => $this->normalizar($fila), $builder->get()->getResultArray());
    }

    /**
     * Registra una multa ligada al préstamo del mismo lector (RF-21).
     * Si no se envía monto, usa el monto_base del tipo.
     *
     * @param array<string, mixed> $datos
     */
    public function registrarConTransaccion(array $datos): int
    {
        $db = $this->db;
        $db->transBegin();

        try {
            $prestamo = $db->query(
                'SELECT id, id_usuario FROM prestamos WHERE id = ? FOR UPDATE',
                [(int) $datos['id_prestamo']]
            )->getRowArray();
            if (! $prestamo) {
                throw new RuntimeException('El préstamo no existe.', 404);
            }
            if ((int) $prestamo['id_usuario'] !== (int) $datos['id_usuario']) {
                throw new RuntimeException('El préstamo no pertenece al lector indicado.', 409);
            }

            $usuario = $db->table('usuarios')->where('id', (int) $datos['id_usuario'])->get()->getRowArray();
            if (! $usuario) {
                throw new RuntimeException('El lector no existe.', 404);
            }

            $tipo = $db->table('tipos_multa')->where('id', (int) $datos['id_tipo_multa'])->get()->getRowArray();
            if (! $tipo) {
                throw new RuntimeException('El tipo de multa no existe.', 422);
            }

            $monto = array_key_exists('monto', $datos) && $datos['monto'] !== null
                ? round((float) $datos['monto'], 2)
                : round((float) $tipo['monto_base'], 2);
            if ($monto < 0) {
                throw new RuntimeException('El monto no puede ser negativo.', 422);
            }

            $id = $this->insert([
                'id_usuario'     => (int) $datos['id_usuario'],
                'id_prestamo'    => (int) $datos['id_prestamo'],
                'id_tipo_multa'  => (int) $datos['id_tipo_multa'],
                'fecha'          => $datos['fecha'],
                'monto'          => $monto,
                'estado'         => 'Pendiente',
                'observaciones'  => $datos['observaciones'] ?? null,
            ], true);

            if ($db->transStatus() === false || ! $id) {
                throw new RuntimeException('No se pudo registrar la multa.', 409);
            }

            $db->transCommit();

            return (int) $id;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Cambia solo el estado (y observaciones si se envían). El monto histórico no se escribe (RF-22).
     */
    public function cambiarEstadoSinAlterarMonto(int $id, string $nuevoEstado, ?string $observaciones, bool $actualizarObservaciones): ?array
    {
        if (! in_array($nuevoEstado, ['Pendiente', 'Pagada', 'Cancelada'], true)) {
            throw new RuntimeException('El estado debe ser Pendiente, Pagada o Cancelada.', 422);
        }

        $db = $this->db;
        $db->transBegin();

        try {
            $fila = $db->query('SELECT * FROM multas WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $fila) {
                $db->transRollback();

                return null;
            }

            $montoAntes = (string) $fila['monto'];
            $cambios = ['estado' => $nuevoEstado];
            if ($actualizarObservaciones) {
                $cambios['observaciones'] = $observaciones;
            }
            $db->table('multas')->where('id', $id)->update($cambios);

            $actual = $db->query('SELECT monto FROM multas WHERE id = ?', [$id])->getRowArray();
            if (! $actual || (string) $actual['monto'] !== $montoAntes) {
                throw new RuntimeException('No se puede modificar el monto histórico de la multa.', 409);
            }

            if ($db->transStatus() === false) {
                throw new RuntimeException('No se pudo actualizar el estado de la multa.', 409);
            }

            $db->transCommit();
            $lista = $this->listarConDetalles(['id' => $id]);

            return $lista[0] ?? null;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $fila
     *
     * @return array<string, mixed>
     */
    private function normalizar(array $fila): array
    {
        $fila['id']            = (int) $fila['id'];
        $fila['id_usuario']    = (int) $fila['id_usuario'];
        $fila['id_prestamo']   = (int) $fila['id_prestamo'];
        $fila['id_tipo_multa'] = (int) $fila['id_tipo_multa'];
        $fila['monto']         = round((float) $fila['monto'], 2);
        $fila['monto_base']    = round((float) ($fila['monto_base'] ?? 0), 2);
        $partes = array_filter([
            $fila['lector_nombre'] ?? '',
            $fila['apellido_paterno'] ?? '',
            $fila['apellido_materno'] ?? '',
        ], static fn ($parte): bool => trim((string) $parte) !== '');
        $fila['lector'] = trim(implode(' ', $partes));

        return $fila;
    }
}
