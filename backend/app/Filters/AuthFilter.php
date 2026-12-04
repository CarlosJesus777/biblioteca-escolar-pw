<?php

namespace App\Filters;

use App\Models\EmpleadoModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * AuthFilter - Regla de negocio RN-01 (Acceso autorizado)
 * Verifica que exista una sesión válida de empleado activo antes de acceder a rutas protegidas.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->has('empleado_id')) {
            return $this->respuestaNoAutorizado(
                'Sesión no iniciada o expirada. Inicia sesión para continuar.'
            );
        }

        $empleado = model(EmpleadoModel::class)
            ->select('id, activo')
            ->find((int) $session->get('empleado_id'));

        if (! is_array($empleado) || (int) ($empleado['activo'] ?? 0) !== 1) {
            $session->destroy();

            return $this->respuestaNoAutorizado(
                'Tu cuenta está inactiva o ya no existe. La sesión se cerró. Inicia sesión con una cuenta activa.'
            );
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Sin acciones posteriores requeridas.
    }

    private function respuestaNoAutorizado(string $mensaje)
    {
        return Services::response()
            ->setStatusCode(401)
            ->setJSON([
                'exito'   => false,
                'mensaje' => $mensaje,
                'datos'   => null,
                'errores' => null,
            ]);
    }
}
