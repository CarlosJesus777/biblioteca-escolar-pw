<?php

namespace App\Controllers\Api;

use App\Models\EjemplarModel;
use App\Models\LibroModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * EjemplarController - Módulo 4: Gestión de ejemplares físicos (RF-11, RF-12, RF-13; RN-06, RN-09, RN-10, RN-15)
 */
class EjemplarController extends BaseApiController
{
    /**
     * GET /api/ejemplares (RF-12)
     */
    public function index(): ResponseInterface
    {
        $ejemplares = model(EjemplarModel::class)->listarConLibroYEstado([
            'busqueda'  => $this->request->getGet('busqueda') ?? $this->request->getGet('q'),
            'id_libro'  => $this->request->getGet('id_libro'),
            'id_estado' => $this->request->getGet('id_estado'),
            'ubicacion' => $this->request->getGet('ubicacion'),
        ]);

        return $this->ok($ejemplares, 'Ejemplares obtenidos');
    }

    /**
     * GET /api/ejemplares/disponibles (apoyo a RF-14)
     */
    public function disponibles(): ResponseInterface
    {
        $ejemplares = model(EjemplarModel::class)->listarConLibroYEstado([
            'busqueda'         => $this->request->getGet('busqueda') ?? $this->request->getGet('q'),
            'id_libro'         => $this->request->getGet('id_libro'),
            'ubicacion'        => $this->request->getGet('ubicacion'),
            'solo_disponibles' => true,
        ]);

        return $this->ok($ejemplares, 'Ejemplares disponibles obtenidos');
    }

    /**
     * GET /api/ejemplares/(:num) (RF-12)
     */
    public function show($id = null): ResponseInterface
    {
        $ejemplar = $this->buscar((int) $id);
        if ($ejemplar === null) {
            return $this->notFound('El ejemplar no existe.');
        }

        return $this->ok($ejemplar, 'Ejemplar obtenido');
    }

    /**
     * POST /api/ejemplares (RF-11)
     */
    public function create(): ResponseInterface
    {
        $datos = $this->preparar($this->getInput());
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        try {
            $id = model(EjemplarModel::class)->insert($datos, true);
        } catch (\Throwable) {
            return $this->validationError(['codigo_inventario' => 'Ya existe un ejemplar con ese código de inventario.']);
        }

        if ($id === false) {
            return $this->error('No se pudo registrar el ejemplar.');
        }

        return $this->created($this->buscar((int) $id), 'Ejemplar registrado correctamente');
    }

    /**
     * PUT /api/ejemplares/(:num) (RF-13)
     */
    public function update($id = null): ResponseInterface
    {
        $ejemplarId = (int) $id;
        $modelo     = model(EjemplarModel::class);
        $actual     = $modelo->find($ejemplarId);
        if (! is_array($actual)) {
            return $this->notFound('El ejemplar no existe.');
        }

        $datos = $this->preparar($this->getInput(), $ejemplarId);
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        $pasaADisponible = (int) $datos['id_estado'] === 1 && (int) $actual['id_estado'] !== 1;
        if ($pasaADisponible && $modelo->tienePrestamoSinDevolucion($ejemplarId)) {
            return $this->conflict(
                'No se puede marcar como Disponible un ejemplar con un préstamo abierto sin devolución. Registra la devolución primero.'
            );
        }

        try {
            if ($modelo->update($ejemplarId, $datos) === false) {
                return $this->error('No se pudo actualizar el ejemplar.');
            }
        } catch (\Throwable) {
            return $this->validationError(['codigo_inventario' => 'Ya existe un ejemplar con ese código de inventario.']);
        }

        return $this->ok($this->buscar($ejemplarId), 'Ejemplar actualizado correctamente');
    }

    /**
     * DELETE /api/ejemplares/(:num) (RN-15)
     */
    public function delete($id = null): ResponseInterface
    {
        $ejemplarId = (int) $id;
        $modelo     = model(EjemplarModel::class);
        if ($modelo->find($ejemplarId) === null) {
            return $this->notFound('El ejemplar no existe.');
        }

        if ($modelo->tieneHistorial($ejemplarId)) {
            return $this->conflict(
                'No se puede eliminar el ejemplar porque forma parte del historial de préstamos o devoluciones.'
            );
        }

        $modelo->delete($ejemplarId);

        return $this->ok(null, 'Ejemplar eliminado correctamente');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buscar(int $id): ?array
    {
        $filas = model(EjemplarModel::class)->listarConLibroYEstado(['id' => $id]);

        return $filas[0] ?? null;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|ResponseInterface
     */
    private function preparar(array $input, ?int $exceptoId = null): array|ResponseInterface
    {
        $errores = [];
        $codigo  = trim((string) ($input['codigo_inventario'] ?? ''));
        if ($codigo === '') {
            $errores['codigo_inventario'] = 'El código de inventario es obligatorio.';
        } elseif (mb_strlen($codigo) > 40) {
            $errores['codigo_inventario'] = 'El código de inventario no puede superar 40 caracteres.';
        } elseif (preg_match('/^[A-Za-z0-9-]+$/', $codigo) !== 1) {
            $errores['codigo_inventario'] = 'El código de inventario solo puede contener letras, números y guiones (sin espacios).';
        } else {
            $duplicado = model(EjemplarModel::class)->where('codigo_inventario', $codigo);
            if ($exceptoId !== null) {
                $duplicado->where('id !=', $exceptoId);
            }
            if ($duplicado->countAllResults() > 0) {
                $errores['codigo_inventario'] = 'Ya existe un ejemplar con ese código de inventario.';
            }
        }

        $idLibro = (int) ($input['id_libro'] ?? 0);
        if ($idLibro <= 0 || model(LibroModel::class)->find($idLibro) === null) {
            $errores['id_libro'] = 'Selecciona un libro válido.';
        }

        $idEstado = (int) ($input['id_estado'] ?? 1);
        $estado   = db_connect()->table('estados_ejemplar')->where('id', $idEstado)->countAllResults();
        if ($idEstado <= 0 || $estado === 0) {
            $errores['id_estado'] = 'Selecciona un estado válido.';
        }

        $ubicacion = trim((string) ($input['ubicacion'] ?? ''));
        if ($ubicacion === '') {
            $ubicacion = null;
        } elseif (mb_strlen($ubicacion) > 100) {
            $errores['ubicacion'] = 'La ubicación no puede superar 100 caracteres.';
        }

        $observaciones = trim((string) ($input['observaciones'] ?? ''));
        if ($observaciones === '') {
            $observaciones = null;
        } elseif (mb_strlen($observaciones) > 200) {
            $errores['observaciones'] = 'Las observaciones no pueden superar 200 caracteres.';
        }

        $fecha = trim((string) ($input['fecha_adquisicion'] ?? ''));
        if ($fecha === '') {
            $fecha = null;
        } else {
            $valida = \DateTime::createFromFormat('Y-m-d', $fecha);
            if ($valida === false || $valida->format('Y-m-d') !== $fecha) {
                $errores['fecha_adquisicion'] = 'La fecha de adquisición debe tener el formato aaaa-mm-dd.';
                $fecha = null;
            }
        }

        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa los datos del ejemplar.');
        }

        return [
            'codigo_inventario' => $codigo,
            'id_libro'          => $idLibro,
            'id_estado'         => $idEstado,
            'ubicacion'         => $ubicacion,
            'fecha_adquisicion' => $fecha,
            'observaciones'     => $observaciones,
        ];
    }
}
