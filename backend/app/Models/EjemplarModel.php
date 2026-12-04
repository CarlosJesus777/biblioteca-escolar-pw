<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `ejemplares` (copias físicas con código de inventario - RF-11..13).
 */
class EjemplarModel extends Model
{
    protected $table            = 'ejemplares';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'codigo_inventario',
        'id_libro',
        'id_estado',
        'ubicacion',
        'fecha_adquisicion',
        'observaciones',
    ];

    /**
     * Lista ejemplares con el título, el ISBN y el nombre del estado.
     *
     * @param array<string, mixed> $filtros
     *
     * @return list<array<string, mixed>>
     */
    public function listarConLibroYEstado(array $filtros = []): array
    {
        $builder = $this->db->table('ejemplares')
            ->select(
                'ejemplares.id, ejemplares.codigo_inventario, ejemplares.id_libro, ejemplares.id_estado, '
                . 'ejemplares.ubicacion, ejemplares.fecha_adquisicion, ejemplares.observaciones, '
                . 'libros.titulo, libros.isbn, estados_ejemplar.nombre AS estado'
            )
            ->join('libros', 'libros.id = ejemplares.id_libro', 'inner')
            ->join('estados_ejemplar', 'estados_ejemplar.id = ejemplares.id_estado', 'inner')
            ->orderBy('ejemplares.codigo_inventario', 'ASC');

        $id = (int) ($filtros['id'] ?? 0);
        if ($id > 0) {
            $builder->where('ejemplares.id', $id);
        }

        $idLibro = (int) ($filtros['id_libro'] ?? 0);
        if ($idLibro > 0) {
            $builder->where('ejemplares.id_libro', $idLibro);
        }

        $idEstado = (int) ($filtros['id_estado'] ?? 0);
        if ($idEstado > 0) {
            $builder->where('ejemplares.id_estado', $idEstado);
        }

        if (! empty($filtros['solo_disponibles'])) {
            $builder->where('ejemplares.id_estado', 1);
        }

        $ubicacion = trim((string) ($filtros['ubicacion'] ?? ''));
        if ($ubicacion !== '') {
            $builder->like('ejemplares.ubicacion', $ubicacion);
        }

        $busqueda = trim((string) ($filtros['busqueda'] ?? ''));
        if ($busqueda !== '') {
            $builder->groupStart()
                ->like('ejemplares.codigo_inventario', $busqueda)
                ->orLike('libros.titulo', $busqueda)
                ->orLike('libros.isbn', $busqueda)
                ->groupEnd();
        }

        $filas = $builder->get()->getResultArray();

        return array_map(static function (array $fila): array {
            $fila['id']         = (int) $fila['id'];
            $fila['id_libro']   = (int) $fila['id_libro'];
            $fila['id_estado']  = (int) $fila['id_estado'];

            return $fila;
        }, $filas);
    }

    /**
     * RF-13 / RN-09: el ejemplar sigue en un préstamo activo o vencido sin devolución.
     */
    public function tienePrestamoSinDevolucion(int $idEjemplar): bool
    {
        return $this->db->table('detalle_prestamo')
            ->join('prestamos', 'prestamos.id = detalle_prestamo.id_prestamo', 'inner')
            ->join(
                'devoluciones',
                'devoluciones.id_prestamo = detalle_prestamo.id_prestamo AND devoluciones.id_ejemplar = detalle_prestamo.id_ejemplar',
                'left',
                false
            )
            ->where('detalle_prestamo.id_ejemplar', $idEjemplar)
            ->where('devoluciones.id', null)
            ->whereIn('prestamos.id_estado', [1, 3])
            ->countAllResults() > 0;
    }

    /**
     * RN-15: el ejemplar ya aparece en préstamos o devoluciones.
     */
    public function tieneHistorial(int $idEjemplar): bool
    {
        $prestamos = $this->db->table('detalle_prestamo')
            ->where('id_ejemplar', $idEjemplar)
            ->countAllResults();
        if ($prestamos > 0) {
            return true;
        }

        return $this->db->table('devoluciones')->where('id_ejemplar', $idEjemplar)->countAllResults() > 0;
    }
}
