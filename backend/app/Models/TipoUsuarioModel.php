<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `tipos_usuario` (plazo y límite por categoría de lector - RN-04, RN-05).
 */
class TipoUsuarioModel extends Model
{
    protected $table            = 'tipos_usuario';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
        'dias_prestamo',
        'limite_ejemplares',
    ];
}
