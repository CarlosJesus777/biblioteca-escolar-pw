<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `editoriales` (RF-09).
 */
class EditorialModel extends Model
{
    protected $table            = 'editoriales';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
        'pais',
    ];

    /**
     * RN-15: una editorial con libros no se puede eliminar.
     */
    public function tieneLibrosAsociados(int $id): bool
    {
        return $this->db->table('libros')
            ->where('id_editorial', $id)
            ->countAllResults() > 0;
    }
}
