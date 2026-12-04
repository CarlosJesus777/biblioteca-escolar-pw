<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `categorias` (RF-10).
 */
class CategoriaModel extends Model
{
    protected $table            = 'categorias';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
        'descripcion',
    ];

    /**
     * RN-15: una categoría con libros no se puede eliminar.
     */
    public function tieneLibrosAsociados(int $id): bool
    {
        return $this->db->table('libros')
            ->where('id_categoria', $id)
            ->countAllResults() > 0;
    }
}
