<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `usuarios` (lectores: estudiantes, docentes, administrativos, externos - RF-03..05).
 */
class UsuarioModel extends Model
{
    protected $table            = 'usuarios';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'numero_control',
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'correo',
        'telefono',
        'fecha_registro',
        'activo',
        'id_tipo_usuario',
    ];

    /**
     * Lista lectores con su tipo. No elimina ni altera el historial.
     *
     * @return list<array<string, mixed>>
     */
    public function listarConTipo(?string $busqueda = null, ?int $idTipo = null, ?int $activo = null): array
    {
        $builder = $this->db->table('usuarios')
            ->select(
                'usuarios.id, usuarios.numero_control, usuarios.nombre, usuarios.apellido_paterno, '
                . 'usuarios.apellido_materno, usuarios.correo, usuarios.telefono, usuarios.fecha_registro, '
                . 'usuarios.activo, usuarios.id_tipo_usuario, tipos_usuario.nombre AS tipo_usuario, '
                . 'tipos_usuario.dias_prestamo, tipos_usuario.limite_ejemplares'
            )
            ->join('tipos_usuario', 'tipos_usuario.id = usuarios.id_tipo_usuario', 'inner')
            ->orderBy('usuarios.apellido_paterno', 'ASC')
            ->orderBy('usuarios.nombre', 'ASC');

        $termino = $busqueda !== null ? trim($busqueda) : '';
        if ($termino !== '') {
            $builder->groupStart()
                ->like('usuarios.nombre', $termino)
                ->orLike('usuarios.apellido_paterno', $termino)
                ->orLike('usuarios.apellido_materno', $termino)
                ->orLike('usuarios.numero_control', $termino)
                ->orLike('usuarios.correo', $termino)
                ->groupEnd();
        }

        if ($idTipo !== null && $idTipo > 0) {
            $builder->where('usuarios.id_tipo_usuario', $idTipo);
        }

        if ($activo !== null) {
            $builder->where('usuarios.activo', $activo === 1 ? 1 : 0);
        }

        return array_map(fn (array $fila): array => $this->normalizar($fila), $builder->get()->getResultArray());
    }

    /**
     * Límite y días del tipo, ejemplares aún no devueltos, préstamos vencidos y multas pendientes.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerResumenPrestamos(int $idUsuario): ?array
    {
        model(PrestamoModel::class)->sincronizarVencidos();

        $usuario = $this->db->table('usuarios')
            ->select(
                'usuarios.id, usuarios.activo, usuarios.id_tipo_usuario, tipos_usuario.nombre AS tipo_usuario, '
                . 'tipos_usuario.dias_prestamo, tipos_usuario.limite_ejemplares'
            )
            ->join('tipos_usuario', 'tipos_usuario.id = usuarios.id_tipo_usuario', 'inner')
            ->where('usuarios.id', $idUsuario)
            ->get()
            ->getRowArray();

        if (! is_array($usuario)) {
            return null;
        }

        $pendientes = $this->db->table('detalle_prestamo')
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

        $vencidos = $this->db->table('prestamos')
            ->where('id_usuario', $idUsuario)
            ->where('id_estado', 3)
            ->countAllResults();

        $multas = $this->db->table('multas')
            ->select('COUNT(*) AS cantidad, COALESCE(SUM(monto), 0) AS monto', false)
            ->where('id_usuario', $idUsuario)
            ->where('estado', 'Pendiente')
            ->get()
            ->getRowArray();

        return [
            'id_usuario'               => (int) $usuario['id'],
            'activo'                   => (int) $usuario['activo'],
            'id_tipo_usuario'          => (int) $usuario['id_tipo_usuario'],
            'tipo_usuario'             => (string) $usuario['tipo_usuario'],
            'dias_prestamo'            => (int) $usuario['dias_prestamo'],
            'limite_ejemplares'        => (int) $usuario['limite_ejemplares'],
            'ejemplares_pendientes'    => $pendientes,
            'prestamos_vencidos'       => $vencidos,
            'multas_pendientes'        => (int) ($multas['cantidad'] ?? 0),
            'monto_multas_pendientes'  => round((float) ($multas['monto'] ?? 0), 2),
        ];
    }

    /**
     * @param array<string, mixed> $fila
     *
     * @return array<string, mixed>
     */
    private function normalizar(array $fila): array
    {
        $fila['id']                 = (int) $fila['id'];
        $fila['activo']             = (int) $fila['activo'];
        $fila['id_tipo_usuario']    = (int) $fila['id_tipo_usuario'];
        $fila['dias_prestamo']      = (int) $fila['dias_prestamo'];
        $fila['limite_ejemplares']  = (int) $fila['limite_ejemplares'];

        return $fila;
    }
}
