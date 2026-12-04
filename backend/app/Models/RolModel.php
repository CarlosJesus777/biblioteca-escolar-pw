<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `roles`.
 * Valores fijos: 1=Administrador, 2=Bibliotecario, 3=Auxiliar.
 */
class RolModel extends Model
{
    protected $table            = 'roles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
        'descripcion',
    ];
}
