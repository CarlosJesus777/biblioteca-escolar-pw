<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * RoleFilter - Regla de negocio RN-02 (Permisos por rol)
 * Uso en Routes.php: ['filter' => ['auth', 'role:Administrador,Bibliotecario']]
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session    = session();
        $rolActual  = $session->get('empleado_rol');
        $permitidos = is_array($arguments) ? $arguments : [];

        if ($rolActual === null || ($permitidos !== [] && ! in_array($rolActual, $permitidos, true))) {
            return Services::response()
                ->setStatusCode(403)
                ->setJSON([
                    'exito'   => false,
                    'mensaje' => 'No cuentas con permisos suficientes para realizar esta operación.',
                    'datos'   => null,
                    'errores' => null,
                ]);
        }

        // TODO (Cursor): Verificar coherencia con roles permitidos (Administrador, Bibliotecario, Auxiliar).
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Sin acciones posteriores requeridas.
    }
}
