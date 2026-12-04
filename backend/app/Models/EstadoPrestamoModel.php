<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `estados_prestamo`.
 * Valores fijos: 1=Activo, 2=Devuelto, 3=Vencido, 4=Cancelado.
 */
class EstadoPrestamoModel extends Model
{
    protected $table            = 'estados_prestamo';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
    ];
}
