<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `estados_ejemplar`.
 * Valores fijos: 1=Disponible, 2=Prestado, 3=Dañado, 4=Perdido, 5=Mantenimiento.
 */
class EstadoEjemplarModel extends Model
{
    protected $table            = 'estados_ejemplar';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
        'descripcion',
    ];
}
