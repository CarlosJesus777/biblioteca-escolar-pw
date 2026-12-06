<?php

namespace App\Controllers\Api;

use App\Models\EmpleadoModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * EmpleadoController - Módulo 10: Gestión de personal (Solo Administrador - RN-01, RN-02)
 */
class EmpleadoController extends BaseApiController
{
    /**
     * GET /api/empleados
     */
    public function index(): ResponseInterface
    {
        $busqueda  = $this->request->getGet('busqueda') ?? $this->request->getGet('q');
        $empleados = model(EmpleadoModel::class)->listarConRol(is_string($busqueda) ? $busqueda : null);

        return $this->ok($this->publicos($empleados), 'Personal obtenido');
    }

    /**
     * POST /api/empleados
     */
    public function create(): ResponseInterface
    {
        $datos = $this->preparar($this->getInput(), true);
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        $datos['contrasena'] = password_hash((string) $datos['contrasena'], PASSWORD_BCRYPT);
        $datos['activo']     = (int) ($datos['activo'] ?? 1) === 1 ? 1 : 0;

        try {
            $id = model(EmpleadoModel::class)->insert($datos, true);
        } catch (\Throwable) {
            return $this->validationError([
                'usuario' => 'El usuario o el correo ya están registrados.',
                'correo'  => 'El usuario o el correo ya están registrados.',
            ]);
        }

        if ($id === false) {
            return $this->error('No se pudo registrar el empleado.');
        }

        return $this->created($this->buscar((int) $id), 'Empleado registrado correctamente');
    }

    /**
     * PUT /api/empleados/(:num)
     */
    public function update($id = null): ResponseInterface
    {
        $empleadoId = (int) $id;
        $modelo     = model(EmpleadoModel::class);
        if ($modelo->find($empleadoId) === null) {
            return $this->notFound('El empleado no existe.');
        }

        $datos = $this->preparar($this->getInput(), false, $empleadoId);
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        $activo = (int) ($datos['activo'] ?? 1) === 1 ? 1 : 0;
        if ($activo === 0 && $empleadoId === $this->currentEmpleadoId()) {
            return $this->conflict('No puedes desactivar tu propia cuenta mientras tienes la sesión iniciada.');
        }
        $datos['activo'] = $activo;

        if (isset($datos['contrasena']) && $datos['contrasena'] !== '') {
            $datos['contrasena'] = password_hash((string) $datos['contrasena'], PASSWORD_BCRYPT);
        } else {
            unset($datos['contrasena']);
        }

        try {
            if ($modelo->update($empleadoId, $datos) === false) {
                return $this->error('No se pudo actualizar el empleado.');
            }
        } catch (\Throwable) {
            return $this->validationError([
                'usuario' => 'El usuario o el correo ya están registrados.',
                'correo'  => 'El usuario o el correo ya están registrados.',
            ]);
        }

        return $this->ok($this->buscar($empleadoId), 'Empleado actualizado correctamente');
    }

    /**
     * PATCH /api/empleados/(:num)/estado
     */
    public function toggleEstado($id = null): ResponseInterface
    {
        $empleadoId = (int) $id;
        $modelo     = model(EmpleadoModel::class);
        $actual     = $modelo->find($empleadoId);
        if (! is_array($actual)) {
            return $this->notFound('El empleado no existe.');
        }

        $input  = $this->getInput();
        $activo = array_key_exists('activo', $input)
            ? ((int) $input['activo'] === 1 ? 1 : 0)
            : ((int) $actual['activo'] === 1 ? 0 : 1);

        if ($activo === 0 && $empleadoId === $this->currentEmpleadoId()) {
            return $this->conflict('No puedes desactivar tu propia cuenta mientras tienes la sesión iniciada.');
        }

        if ($modelo->update($empleadoId, ['activo' => $activo]) === false) {
            return $this->error('No se pudo cambiar el estado del empleado.');
        }

        $mensaje = $activo === 1 ? 'Empleado activado correctamente.' : 'Empleado inactivado correctamente.';

        return $this->ok($this->buscar($empleadoId), $mensaje);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buscar(int $id): ?array
    {
        foreach ($this->publicos(model(EmpleadoModel::class)->listarConRol()) as $empleado) {
            if ((int) $empleado['id'] === $id) {
                return $empleado;
            }
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $filas
     *
     * @return list<array<string, mixed>>
     */
    private function publicos(array $filas): array
    {
        return array_map(static function (array $fila): array {
            unset($fila['contrasena']);
            $fila['id']      = (int) $fila['id'];
            $fila['activo']  = (int) $fila['activo'];
            $fila['id_rol']  = (int) $fila['id_rol'];

            return $fila;
        }, $filas);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|ResponseInterface
     */
    private function preparar(array $input, bool $contrasenaObligatoria, ?int $exceptoId = null): array|ResponseInterface
    {
        $errores = [];

        $nombre = trim((string) ($input['nombre'] ?? ''));
        if ($nombre === '') {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (mb_strlen($nombre) > 80) {
            $errores['nombre'] = 'El nombre no puede superar 80 caracteres.';
        } elseif (! $this->esNombrePersona($nombre)) {
            $errores['nombre'] = 'El nombre solo puede contener letras y espacios (sin números ni símbolos).';
        }

        $apellidoPaterno = trim((string) ($input['apellido_paterno'] ?? ''));
        if ($apellidoPaterno === '') {
            $errores['apellido_paterno'] = 'El apellido paterno es obligatorio.';
        } elseif (mb_strlen($apellidoPaterno) > 60) {
            $errores['apellido_paterno'] = 'El apellido paterno no puede superar 60 caracteres.';
        } elseif (! $this->esNombrePersona($apellidoPaterno)) {
            $errores['apellido_paterno'] = 'El apellido paterno solo puede contener letras y espacios (sin números).';
        }

        $apellidoMaterno = trim((string) ($input['apellido_materno'] ?? ''));
        if ($apellidoMaterno === '') {
            $apellidoMaterno = null;
        } elseif (mb_strlen($apellidoMaterno) > 60) {
            $errores['apellido_materno'] = 'El apellido materno no puede superar 60 caracteres.';
        } elseif (! $this->esNombrePersona($apellidoMaterno)) {
            $errores['apellido_materno'] = 'El apellido materno solo puede contener letras y espacios (sin números).';
        }

        $correo = trim((string) ($input['correo'] ?? ''));
        if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 100) {
            $errores['correo'] = 'Ingresa un correo electrónico válido.';
        } elseif ($this->ocupado('correo', $correo, $exceptoId)) {
            $errores['correo'] = 'Ya existe un empleado con ese correo.';
        }

        $usuario = trim((string) ($input['usuario'] ?? ''));
        if ($usuario === '') {
            $errores['usuario'] = 'El usuario es obligatorio.';
        } elseif (mb_strlen($usuario) > 50) {
            $errores['usuario'] = 'El usuario no puede superar 50 caracteres.';
        } elseif (preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario) !== 1) {
            $errores['usuario'] = 'El usuario debe tener entre 3 y 50 caracteres (solo letras, números, punto, guion y guion bajo, sin espacios).';
        } elseif ($this->ocupado('usuario', $usuario, $exceptoId)) {
            $errores['usuario'] = 'Ya existe un empleado con ese usuario.';
        }

        $contrasena = (string) ($input['contrasena'] ?? '');
        if ($contrasenaObligatoria && trim($contrasena) === '') {
            $errores['contrasena'] = 'La contraseña es obligatoria.';
        } elseif (trim($contrasena) !== '' && mb_strlen(trim($contrasena)) < 6) {
            $errores['contrasena'] = 'La contraseña debe tener al menos 6 caracteres.';
        }

        $idRol = (int) ($input['id_rol'] ?? 0);
        $rol   = db_connect()->table('roles')->where('id', $idRol)->countAllResults();
        if ($idRol <= 0 || $rol === 0) {
            $errores['id_rol'] = 'Selecciona un rol válido.';
        }

        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa los datos del empleado.');
        }

        $datos = [
            'nombre'            => $nombre,
            'apellido_paterno'  => $apellidoPaterno,
            'apellido_materno'  => $apellidoMaterno,
            'correo'            => $correo,
            'usuario'           => $usuario,
            'id_rol'            => $idRol,
            'activo'            => (int) ($input['activo'] ?? 1) === 1 ? 1 : 0,
        ];

        if (trim($contrasena) !== '') {
            $datos['contrasena'] = trim($contrasena);
        }

        return $datos;
    }

    private function ocupado(string $campo, string $valor, ?int $exceptoId): bool
    {
        $consulta = model(EmpleadoModel::class)->where($campo, $valor);
        if ($exceptoId !== null) {
            $consulta->where('id !=', $exceptoId);
        }

        return $consulta->countAllResults() > 0;
    }

    private function esNombrePersona(string $valor): bool
    {
        return preg_match("/^[\p{L}\s'-]+$/u", $valor) === 1 && preg_match('/\p{L}/u', $valor) === 1;
    }
}
