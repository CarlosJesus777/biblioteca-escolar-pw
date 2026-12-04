<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `autores` (RF-09).
 */
class AutorModel extends Model
{
    protected $table            = 'autores';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
        'apellido',
        'nacionalidad',
    ];

    /**
     * RN-15: un autor ligado a libros_autores no se puede eliminar.
     */
    public function tieneLibrosAsociados(int $id): bool
    {
        return $this->db->table('libros_autores')
            ->where('id_autor', $id)
            ->countAllResults() > 0;
    }
}
