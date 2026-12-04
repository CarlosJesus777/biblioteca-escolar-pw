<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador base para la API JSON del sistema.
 * Garantiza el contrato uniforme: {"exito": bool, "mensaje": string, "datos": mixed, "errores": mixed}
 */
abstract class BaseApiController extends BaseController
{
    protected function ok(mixed $datos = null, string $mensaje = 'Operación exitosa', int $code = 200): ResponseInterface
    {
        return $this->response->setStatusCode($code)->setJSON([
            'exito'   => true,
            'mensaje' => $mensaje,
            'datos'   => $datos,
            'errores' => null,
        ]);
    }

    protected function created(mixed $datos = null, string $mensaje = 'Registro creado correctamente'): ResponseInterface
    {
        return $this->ok($datos, $mensaje, 201);
    }

    protected function error(string $mensaje, int $code = 400, mixed $errores = null): ResponseInterface
    {
        return $this->response->setStatusCode($code)->setJSON([
            'exito'   => false,
            'mensaje' => $mensaje,
            'datos'   => null,
            'errores' => $errores,
        ]);
    }

    protected function validationError(array $errores, string $mensaje = 'Datos de entrada inválidos'): ResponseInterface
    {
        return $this->error($mensaje, 422, $errores);
    }

    protected function notFound(string $mensaje = 'Registro no encontrado'): ResponseInterface
    {
        return $this->error($mensaje, 404);
    }

    protected function conflict(string $mensaje = 'No se puede completar la operación por conflicto de estado o historial'): ResponseInterface
    {
        return $this->error($mensaje, 409);
    }

    protected function notImplemented(string $rf): ResponseInterface
    {
        return $this->error("Endpoint en esqueleto. Pendiente de implementación por Cursor ($rf).", 501);
    }

    /**
     * Lee el cuerpo JSON enviado por Fetch API o hace fallback a POST / raw input.
     *
     * @return array<string, mixed>
     */
    protected function getInput(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        if (is_array($post) && $post !== []) {
            return $post;
        }

        $raw = $this->request->getRawInput();
        return is_array($raw) ? $raw : [];
    }

    protected function currentEmpleadoId(): ?int
    {
        $id = session()->get('empleado_id');
        return $id !== null ? (int) $id : null;
    }

    protected function currentEmpleadoRol(): ?string
    {
        $rol = session()->get('empleado_rol');
        return is_string($rol) ? $rol : null;
    }
}
