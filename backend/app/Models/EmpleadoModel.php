<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo para la tabla `empleados` (personal que opera el sistema - RN-01, RN-02).
 */
class EmpleadoModel extends Model
{
    protected $table            = 'empleados';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'correo',
        'usuario',
        'contrasena',
        'activo',
        'id_rol',
    ];

    /**
     * Busca un empleado por usuario o correo e incluye el nombre del rol.
     * Conserva `contrasena` para que el login pueda usar password_verify().
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorUsuarioOCorreo(string $identificador): ?array
    {
        $identificador = trim($identificador);
        if ($identificador === '') {
            return null;
        }

        $empleado = $this->select('empleados.*, roles.nombre AS rol')
            ->join('roles', 'roles.id = empleados.id_rol', 'inner')
            ->groupStart()
                ->where('empleados.usuario', $identificador)
                ->orWhere('empleados.correo', $identificador)
            ->groupEnd()
            ->first();

        return is_array($empleado) ? $empleado : null;
    }

    /**
     * Lista empleados con el nombre de su rol, sin el hash de contraseña.
     *
     * @return list<array<string, mixed>>
     */
    public function listarConRol(?string $busqueda = null): array
    {
        $builder = $this->db->table('empleados')
            ->select(
                'empleados.id, empleados.nombre, empleados.apellido_paterno, empleados.apellido_materno, '
                . 'empleados.correo, empleados.usuario, empleados.activo, empleados.id_rol, roles.nombre AS rol'
            )
            ->join('roles', 'roles.id = empleados.id_rol', 'inner')
            ->orderBy('empleados.apellido_paterno', 'ASC')
            ->orderBy('empleados.nombre', 'ASC');

        $termino = $busqueda !== null ? trim($busqueda) : '';
        if ($termino !== '') {
            $builder->groupStart()
                ->like('empleados.nombre', $termino)
                ->orLike('empleados.apellido_paterno', $termino)
                ->orLike('empleados.apellido_materno', $termino)
                ->orLike('empleados.correo', $termino)
                ->orLike('empleados.usuario', $termino)
                ->orLike('roles.nombre', $termino)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }
}
