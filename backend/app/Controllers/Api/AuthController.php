<?php

namespace App\Controllers\Api;

use App\Models\EmpleadoModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * AuthController - Módulo 1: Acceso y seguridad (RF-01, RF-02; RN-01, RN-02)
 */
class AuthController extends BaseApiController
{
    /**
     * POST /api/auth/login (RF-01)
     * Acepta usuario o correo, verifica bcrypt y exige activo = 1.
     */
    public function login(): ResponseInterface
    {
        $input         = $this->getInput();
        $identificador = trim((string) ($input['usuario'] ?? $input['correo'] ?? ''));
        $contrasena    = (string) ($input['contrasena'] ?? '');

        $errores = [];
        if ($identificador === '') {
            $errores['usuario'] = 'Ingresa tu usuario o correo electrónico.';
        }
        if (trim($contrasena) === '') {
            $errores['contrasena'] = 'Ingresa tu contraseña.';
        }
        if ($errores !== []) {
            return $this->validationError($errores, 'Completa usuario y contraseña para iniciar sesión.');
        }

        $empleado = model(EmpleadoModel::class)->buscarPorUsuarioOCorreo($identificador);
        $hash     = is_array($empleado) ? (string) ($empleado['contrasena'] ?? '') : '';

        if ($empleado === null || $hash === '' || ! password_verify($contrasena, $hash)) {
            return $this->error('Usuario, correo o contraseña incorrectos.', 401);
        }

        if ((int) ($empleado['activo'] ?? 0) !== 1) {
            return $this->error(
                'Tu cuenta está inactiva. Solicita al administrador que la reactive para poder ingresar.',
                401
            );
        }

        $session = session();
        $session->regenerate(true);
        $session->set([
            'empleado_id'       => (int) $empleado['id'],
            'empleado_nombre'   => trim($empleado['nombre'] . ' ' . $empleado['apellido_paterno']),
            'empleado_usuario'  => (string) $empleado['usuario'],
            'empleado_rol'      => (string) ($empleado['rol'] ?? ''),
            'empleado_id_rol'   => (int) $empleado['id_rol'],
        ]);

        return $this->ok(
            $this->datosPublicos($empleado),
            'Inicio de sesión exitoso'
        );
    }

    /**
     * POST /api/auth/logout (RF-02)
     */
    public function logout(): ResponseInterface
    {
        session()->destroy();

        return $this->ok(null, 'Sesión cerrada correctamente');
    }

    /**
     * GET /api/auth/me (RF-01, RF-02)
     * Restaura el empleado autenticado desde la base de datos, sin contraseña.
     */
    public function me(): ResponseInterface
    {
        $id = $this->currentEmpleadoId();
        if ($id === null) {
            return $this->error('Sesión no iniciada o expirada. Inicia sesión para continuar.', 401);
        }

        $empleado = model(EmpleadoModel::class)
            ->select(
                'empleados.id, empleados.nombre, empleados.apellido_paterno, empleados.apellido_materno, '
                . 'empleados.correo, empleados.usuario, empleados.activo, empleados.id_rol, roles.nombre AS rol'
            )
            ->join('roles', 'roles.id = empleados.id_rol', 'inner')
            ->where('empleados.id', $id)
            ->first();

        if (! is_array($empleado) || (int) ($empleado['activo'] ?? 0) !== 1) {
            session()->destroy();

            return $this->error(
                'Tu cuenta está inactiva o ya no existe. Inicia sesión nuevamente.',
                401
            );
        }

        return $this->ok($this->datosPublicos($empleado), 'Sesión activa');
    }

    /**
     * @param array<string, mixed> $empleado
     *
     * @return array<string, mixed>
     */
    private function datosPublicos(array $empleado): array
    {
        unset($empleado['contrasena']);

        return [
            'id'                => (int) $empleado['id'],
            'nombre'            => (string) $empleado['nombre'],
            'apellido_paterno'  => (string) $empleado['apellido_paterno'],
            'apellido_materno'  => $empleado['apellido_materno'] !== null ? (string) $empleado['apellido_materno'] : null,
            'correo'            => (string) $empleado['correo'],
            'usuario'           => (string) $empleado['usuario'],
            'activo'            => (int) $empleado['activo'],
            'id_rol'            => (int) $empleado['id_rol'],
            'rol'               => (string) ($empleado['rol'] ?? ''),
        ];
    }
}
