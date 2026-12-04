<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

/**
 * Modelo para la tabla `reservaciones` (RF-19..20, RN-11..12).
 * Estados ENUM: Pendiente, Disponible, Atendida, Cancelada, Vencida.
 */
class ReservacionModel extends Model
{
    protected $table            = 'reservaciones';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_usuario',
        'id_libro',
        'fecha_reservacion',
        'fecha_vencimiento',
        'estado',
        'observaciones',
    ];

    /** @var array<string, list<string>> */
    private const TRANSICIONES = [
        'Pendiente'  => ['Disponible', 'Cancelada', 'Vencida'],
        'Disponible' => ['Atendida', 'Cancelada', 'Vencida'],
    ];

    /**
     * Marca como Vencida las reservaciones abiertas cuya fecha ya pasó.
     */
    public function sincronizarVencidas(): int
    {
        $this->db->table('reservaciones')
            ->whereIn('estado', ['Pendiente', 'Disponible'])
            ->where('fecha_vencimiento <', date('Y-m-d'))
            ->update(['estado' => 'Vencida']);

        return $this->db->affectedRows();
    }

    /**
     * @param array<string, mixed> $filtros
     *
     * @return list<array<string, mixed>>
     */
    public function listarConDetalles(array $filtros = []): array
    {
        $builder = $this->db->table('reservaciones')
            ->select(
                'reservaciones.id, reservaciones.id_usuario, reservaciones.id_libro, reservaciones.fecha_reservacion, '
                . 'reservaciones.fecha_vencimiento, reservaciones.estado, reservaciones.observaciones, '
                . 'usuarios.numero_control, usuarios.nombre AS lector_nombre, usuarios.apellido_paterno, '
                . 'usuarios.apellido_materno, libros.titulo, libros.isbn, '
                . '(SELECT COUNT(*) FROM ejemplares e WHERE e.id_libro = reservaciones.id_libro AND e.id_estado = 1) AS ejemplares_disponibles',
                false
            )
            ->join('usuarios', 'usuarios.id = reservaciones.id_usuario', 'inner')
            ->join('libros', 'libros.id = reservaciones.id_libro', 'inner')
            ->orderBy('reservaciones.fecha_reservacion', 'DESC')
            ->orderBy('reservaciones.id', 'DESC');

        $id = (int) ($filtros['id'] ?? 0);
        if ($id > 0) {
            $builder->where('reservaciones.id', $id);
        }

        $idUsuario = (int) ($filtros['id_usuario'] ?? 0);
        if ($idUsuario > 0) {
            $builder->where('reservaciones.id_usuario', $idUsuario);
        }

        $idLibro = (int) ($filtros['id_libro'] ?? 0);
        if ($idLibro > 0) {
            $builder->where('reservaciones.id_libro', $idLibro);
        }

        $estado = trim((string) ($filtros['estado'] ?? ''));
        if ($estado !== '') {
            $builder->where('reservaciones.estado', $estado);
        }

        $inicio = trim((string) ($filtros['fecha_inicio'] ?? ''));
        if ($inicio !== '') {
            $builder->where('reservaciones.fecha_reservacion >=', $inicio);
        }

        $fin = trim((string) ($filtros['fecha_fin'] ?? ''));
        if ($fin !== '') {
            $builder->where('reservaciones.fecha_reservacion <=', $fin);
        }

        $q = trim((string) ($filtros['q'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('usuarios.nombre', $q)
                ->orLike('usuarios.apellido_paterno', $q)
                ->orLike('usuarios.apellido_materno', $q)
                ->orLike('usuarios.numero_control', $q)
                ->orLike('libros.titulo', $q)
                ->orLike('libros.isbn', $q)
                ->groupEnd();
        }

        $filas = $builder->get()->getResultArray();

        return array_map(fn (array $fila): array => $this->normalizar($fila), $filas);
    }

    /**
     * Crea una reservación Pendiente solo si el título no tiene ejemplares disponibles (RN-11).
     *
     * @param array<string, mixed> $datos
     */
    public function crearConTransaccion(array $datos): int
    {
        $this->sincronizarVencidas();

        $db = $this->db;
        $db->transBegin();

        try {
            $usuario = $db->query(
                'SELECT id, activo FROM usuarios WHERE id = ? FOR UPDATE',
                [(int) $datos['id_usuario']]
            )->getRowArray();
            if (! $usuario) {
                throw new RuntimeException('El lector no existe.', 404);
            }
            if ((int) $usuario['activo'] !== 1) {
                throw new RuntimeException('Solo los lectores activos pueden reservar.', 409);
            }

            $libro = $db->query(
                'SELECT id FROM libros WHERE id = ? FOR UPDATE',
                [(int) $datos['id_libro']]
            )->getRowArray();
            if (! $libro) {
                throw new RuntimeException('El libro no existe.', 404);
            }

            $disponibles = $db->query(
                'SELECT id FROM ejemplares WHERE id_libro = ? AND id_estado = 1 FOR UPDATE',
                [(int) $datos['id_libro']]
            )->getResultArray();
            if ($disponibles !== []) {
                throw new RuntimeException('No se puede reservar un título que todavía tiene ejemplares disponibles.', 409);
            }

            $activa = $db->query(
                "SELECT id FROM reservaciones
                 WHERE id_usuario = ? AND id_libro = ? AND estado IN ('Pendiente', 'Disponible')
                 FOR UPDATE",
                [(int) $datos['id_usuario'], (int) $datos['id_libro']]
            )->getRowArray();
            if ($activa) {
                throw new RuntimeException('Este lector ya tiene una reservación pendiente o disponible para ese título.', 409);
            }

            $id = $this->insert([
                'id_usuario'         => (int) $datos['id_usuario'],
                'id_libro'           => (int) $datos['id_libro'],
                'fecha_reservacion'  => $datos['fecha_reservacion'],
                'fecha_vencimiento'  => $datos['fecha_vencimiento'],
                'estado'             => 'Pendiente',
                'observaciones'      => $datos['observaciones'] ?? null,
            ], true);

            if ($db->transStatus() === false || ! $id) {
                throw new RuntimeException('No se pudo registrar la reservación.', 409);
            }

            $db->transCommit();

            return (int) $id;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Aplica una transición válida (RN-12) sin borrar el historial.
     */
    public function cambiarEstadoConTransaccion(int $id, string $nuevoEstado, ?string $observaciones, bool $actualizarObservaciones): array
    {
        $this->sincronizarVencidas();

        $db = $this->db;
        $db->transBegin();

        try {
            $fila = $db->query('SELECT * FROM reservaciones WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $fila) {
                throw new RuntimeException('La reservación no existe.', 404);
            }

            $actual = (string) $fila['estado'];
            if ($actual !== $nuevoEstado) {
                $permitidas = self::TRANSICIONES[$actual] ?? [];
                if ($permitidas === []) {
                    throw new RuntimeException('La reservación ya está en un estado final y no puede cambiar.', 409);
                }
                if (! in_array($nuevoEstado, $permitidas, true)) {
                    throw new RuntimeException(
                        'Desde ' . $actual . ' solo se puede pasar a: ' . implode(', ', $permitidas) . '.',
                        409
                    );
                }
            }

            $cambios = ['estado' => $nuevoEstado];
            if ($actualizarObservaciones) {
                $cambios['observaciones'] = $observaciones;
            }
            $db->table('reservaciones')->where('id', $id)->update($cambios);

            if ($db->transStatus() === false) {
                throw new RuntimeException('No se pudo actualizar la reservación.', 409);
            }

            $db->transCommit();

            $lista = $this->listarConDetalles(['id' => $id]);

            return $lista[0] ?? [];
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
        $fila['id']                     = (int) $fila['id'];
        $fila['id_usuario']             = (int) $fila['id_usuario'];
        $fila['id_libro']               = (int) $fila['id_libro'];
        $fila['ejemplares_disponibles'] = (int) ($fila['ejemplares_disponibles'] ?? 0);
        $partes = array_filter([
            $fila['lector_nombre'] ?? '',
            $fila['apellido_paterno'] ?? '',
            $fila['apellido_materno'] ?? '',
        ], static fn ($parte): bool => trim((string) $parte) !== '');
        $fila['lector'] = trim(implode(' ', $partes));

        return $fila;
    }
}
