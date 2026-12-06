<?php

namespace App\Controllers\Api;

use App\Models\UsuarioModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * UsuarioController - Módulo 2: Gestión de lectores (RF-03, RF-04, RF-05; RN-03, RN-04, RN-05, RN-15)
 */
class UsuarioController extends BaseApiController
{
    /**
     * GET /api/usuarios (RF-04)
     */
    public function index(): ResponseInterface
    {
        $busqueda = $this->request->getGet('busqueda') ?? $this->request->getGet('q');
        $idTipo   = $this->request->getGet('id_tipo_usuario');
        $activo   = $this->request->getGet('activo');

        $usuarios = model(UsuarioModel::class)->listarConTipo(
            is_string($busqueda) ? $busqueda : null,
            ($idTipo === null || $idTipo === '') ? null : (int) $idTipo,
            ($activo === null || $activo === '') ? null : (int) $activo
        );

        return $this->ok($usuarios, 'Lectores obtenidos');
    }

    /**
     * GET /api/usuarios/(:num) (RF-04)
     */
    public function show($id = null): ResponseInterface
    {
        $usuario = $this->buscar((int) $id);
        if ($usuario === null) {
            return $this->notFound('El lector no existe.');
        }

        return $this->ok($usuario, 'Lector obtenido');
    }

    /**
     * GET /api/usuarios/(:num)/resumen-prestamos (apoyo a RF-14)
     */
    public function resumenPrestamos($id = null): ResponseInterface
    {
        $resumen = model(UsuarioModel::class)->obtenerResumenPrestamos((int) $id);
        if ($resumen === null) {
            return $this->notFound('El lector no existe.');
        }

        return $this->ok($resumen, 'Resumen de préstamos obtenido');
    }

    /**
     * POST /api/usuarios (RF-03)
     */
    public function create(): ResponseInterface
    {
        $datos = $this->preparar($this->getInput());
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        $datos['fecha_registro'] = date('Y-m-d');
        $datos['activo']         = 1;

        try {
            $id = model(UsuarioModel::class)->insert($datos, true);
        } catch (\Throwable) {
            return $this->validationError(['numero_control' => 'Ya existe un lector con ese número de control.']);
        }

        if ($id === false) {
            return $this->error('No se pudo registrar el lector.');
        }

        return $this->created($this->buscar((int) $id), 'Lector registrado correctamente');
    }

    /**
     * PUT /api/usuarios/(:num) (RF-05)
     */
    public function update($id = null): ResponseInterface
    {
        $usuarioId = (int) $id;
        $modelo    = model(UsuarioModel::class);
        $actual    = $modelo->find($usuarioId);
        if (! is_array($actual)) {
            return $this->notFound('El lector no existe.');
        }

        $datos = $this->preparar($this->getInput(), $usuarioId);
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        try {
            if ($modelo->update($usuarioId, $datos) === false) {
                return $this->error('No se pudo actualizar el lector.');
            }
        } catch (\Throwable) {
            return $this->validationError(['numero_control' => 'Ya existe un lector con ese número de control.']);
        }

        return $this->ok($this->buscar($usuarioId), 'Lector actualizado correctamente');
    }

    /**
     * PATCH /api/usuarios/(:num)/estado (RF-05, RN-03, RN-15)
     * Solo cambia el flag activo. El historial de préstamos, multas y reservaciones se conserva.
     */
    public function toggleEstado($id = null): ResponseInterface
    {
        $usuarioId = (int) $id;
        $modelo    = model(UsuarioModel::class);
        $actual    = $modelo->find($usuarioId);
        if (! is_array($actual)) {
            return $this->notFound('El lector no existe.');
        }

        $input  = $this->getInput();
        $activo = array_key_exists('activo', $input)
            ? ((int) $input['activo'] === 1 ? 1 : 0)
            : ((int) $actual['activo'] === 1 ? 0 : 1);

        if ($modelo->update($usuarioId, ['activo' => $activo]) === false) {
            return $this->error('No se pudo cambiar el estado del lector.');
        }

        $mensaje = $activo === 1
            ? 'Lector activado correctamente. Su historial se conservó.'
            : 'Lector inactivado correctamente. Su historial se conservó.';

        return $this->ok($this->buscar($usuarioId), $mensaje);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buscar(int $id): ?array
    {
        foreach (model(UsuarioModel::class)->listarConTipo() as $usuario) {
            if ((int) $usuario['id'] === $id) {
                return $usuario;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|ResponseInterface
     */
    private function preparar(array $input, ?int $exceptoId = null): array|ResponseInterface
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

        $apellidoMaterno = $this->opcional($input['apellido_materno'] ?? null, 60, 'apellido_materno', 'El apellido materno no puede superar 60 caracteres.', $errores);
        if ($apellidoMaterno !== null && ! isset($errores['apellido_materno']) && ! $this->esNombrePersona($apellidoMaterno)) {
            $errores['apellido_materno'] = 'El apellido materno solo puede contener letras y espacios (sin números).';
        }

        $telefono = $this->opcional($input['telefono'] ?? null, 20, 'telefono', 'El teléfono no puede superar 20 caracteres.', $errores);
        if ($telefono !== null && ! isset($errores['telefono']) && preg_match('/^\d{10}$/', $telefono) !== 1) {
            $errores['telefono'] = 'El teléfono debe tener exactamente 10 dígitos numéricos.';
        }

        $correo = trim((string) ($input['correo'] ?? ''));
        if ($correo === '') {
            $errores['correo'] = 'El correo electrónico es obligatorio.';
        } elseif (! filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 100) {
            $errores['correo'] = 'Ingresa un correo electrónico válido.';
        }

        $numero = trim((string) ($input['numero_control'] ?? ''));
        if ($numero === '') {
            $numero = null;
        } elseif (mb_strlen($numero) > 30) {
            $errores['numero_control'] = 'El número de control no puede superar 30 caracteres.';
        } elseif (preg_match('/^[A-Za-z0-9-]+$/', $numero) !== 1) {
            $errores['numero_control'] = 'El número de control solo puede contener letras, números y guiones (sin espacios).';
        } else {
            $duplicado = model(UsuarioModel::class)->where('numero_control', $numero);
            if ($exceptoId !== null) {
                $duplicado->where('id !=', $exceptoId);
            }
            if ($duplicado->countAllResults() > 0) {
                $errores['numero_control'] = 'Ya existe un lector con ese número de control.';
            }
        }

        $idTipo = (int) ($input['id_tipo_usuario'] ?? 0);
        $tipo   = db_connect()->table('tipos_usuario')->where('id', $idTipo)->countAllResults();
        if ($idTipo <= 0 || $tipo === 0) {
            $errores['id_tipo_usuario'] = 'Selecciona un tipo de usuario válido.';
        }

        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa los datos del lector.');
        }

        return [
            'numero_control'    => $numero,
            'nombre'            => $nombre,
            'apellido_paterno'  => $apellidoPaterno,
            'apellido_materno'  => $apellidoMaterno,
            'correo'            => $correo,
            'telefono'          => $telefono,
            'id_tipo_usuario'   => $idTipo,
        ];
    }

    /**
     * @param array<string, string> $errores
     */
    private function opcional(mixed $valor, int $max, string $campo, string $mensaje, array &$errores): ?string
    {
        $texto = trim((string) ($valor ?? ''));
        if ($texto === '') {
            return null;
        }
        if (mb_strlen($texto) > $max) {
            $errores[$campo] = $mensaje;
        }

        return $texto;
    }

    private function esNombrePersona(string $valor): bool
    {
        return preg_match("/^[\p{L}\s'-]+$/u", $valor) === 1 && preg_match('/\p{L}/u', $valor) === 1;
    }
}
