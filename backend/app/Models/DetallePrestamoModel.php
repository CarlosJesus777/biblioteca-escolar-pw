<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `detalle_prestamo` (ejemplares incluidos en cada préstamo).
 */
class DetallePrestamoModel extends Model
{
    protected $table            = 'detalle_prestamo';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_prestamo',
        'id_ejemplar',
    ];

    /**
     * Ejemplares del préstamo e indica si cada uno ya tiene devolución.
     *
     * @return list<array<string, mixed>>
     */
    public function obtenerEjemplaresConEstadoDevolucion(int $idPrestamo): array
    {
        $filas = $this->db->table('detalle_prestamo')
            ->select(
                'detalle_prestamo.id, detalle_prestamo.id_prestamo, detalle_prestamo.id_ejemplar, '
                . 'ejemplares.codigo_inventario, ejemplares.id_libro, ejemplares.id_estado, '
                . 'libros.titulo, estados_ejemplar.nombre AS estado_ejemplar, '
                . 'devoluciones.id AS id_devolucion, devoluciones.fecha_devolucion, devoluciones.condicion_entrega'
            )
            ->join('ejemplares', 'ejemplares.id = detalle_prestamo.id_ejemplar', 'inner')
            ->join('libros', 'libros.id = ejemplares.id_libro', 'inner')
            ->join('estados_ejemplar', 'estados_ejemplar.id = ejemplares.id_estado', 'inner')
            ->join(
                'devoluciones',
                'devoluciones.id_prestamo = detalle_prestamo.id_prestamo AND devoluciones.id_ejemplar = detalle_prestamo.id_ejemplar',
                'left',
                false
            )
            ->where('detalle_prestamo.id_prestamo', $idPrestamo)
            ->orderBy('ejemplares.codigo_inventario', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static function (array $fila): array {
            $fila['id']           = (int) $fila['id'];
            $fila['id_prestamo']  = (int) $fila['id_prestamo'];
            $fila['id_ejemplar']  = (int) $fila['id_ejemplar'];
            $fila['id_libro']     = (int) $fila['id_libro'];
            $fila['id_estado']    = (int) $fila['id_estado'];
            $fila['devuelto']     = $fila['id_devolucion'] !== null;
            $fila['id_devolucion'] = $fila['id_devolucion'] !== null ? (int) $fila['id_devolucion'] : null;

            return $fila;
        }, $filas);
    }
}
