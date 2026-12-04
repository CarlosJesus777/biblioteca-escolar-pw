<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `tipos_multa` (RN-14).
 * Valores base: 1=Retraso ($15.00/día), 2=Daño ($100.00), 3=Pérdida ($500.00).
 */
class TipoMultaModel extends Model
{
    protected $table            = 'tipos_multa';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
        'descripcion',
        'monto_base',
    ];
}
