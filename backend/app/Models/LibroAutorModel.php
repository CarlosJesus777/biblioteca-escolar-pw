<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla intermedia `libros_autores` (relación N:M entre libros y autores).
 */
class LibroAutorModel extends Model
{
    protected $table            = 'libros_autores';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_libro',
        'id_autor',
    ];
}
