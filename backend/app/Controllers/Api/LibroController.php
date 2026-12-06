<?php

namespace App\Controllers\Api;

use App\Models\AutorModel;
use App\Models\CategoriaModel;
use App\Models\EditorialModel;
use App\Models\LibroModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * LibroController - Módulo 3: Catálogo bibliográfico (RF-06, RF-07, RF-08; RN-06, RN-15)
 */
class LibroController extends BaseApiController
{
    /**
     * GET /api/libros (RF-07)
     */
    public function index(): ResponseInterface
    {
        $filtros = [
            'q'              => $this->request->getGet('q'),
            'titulo'         => $this->request->getGet('titulo'),
            'autor'          => $this->request->getGet('autor'),
            'isbn'           => $this->request->getGet('isbn'),
            'editorial'      => $this->request->getGet('editorial'),
            'categoria'      => $this->request->getGet('categoria'),
            'id_editorial'   => $this->request->getGet('id_editorial'),
            'id_categoria'   => $this->request->getGet('id_categoria'),
            'disponibilidad' => $this->request->getGet('disponibilidad'),
        ];

        $libros = model(LibroModel::class)->buscarCatalogoConDisponibilidad($filtros);

        return $this->ok($libros, 'Catálogo bibliográfico obtenido');
    }

    /**
     * GET /api/libros/(:num) (RF-07)
     */
    public function show($id = null): ResponseInterface
    {
        $libro = $this->buscar((int) $id);
        if ($libro === null) {
            return $this->notFound('El libro no existe.');
        }

        return $this->ok($libro, 'Ficha bibliográfica obtenida');
    }

    /**
     * POST /api/libros (RF-06)
     */
    public function create(): ResponseInterface
    {
        $preparado = $this->preparar($this->getInput());
        if ($preparado instanceof ResponseInterface) {
            return $preparado;
        }

        try {
            $id = model(LibroModel::class)->guardarConAutores($preparado['datos'], $preparado['autores']);
        } catch (\Throwable) {
            return $this->error('No se pudo registrar el libro. Verifica que el ISBN no esté repetido.');
        }

        return $this->created($this->buscar($id), 'Libro registrado correctamente');
    }

    /**
     * POST|PUT /api/libros/(:num) (RF-08)
     */
    public function update($id = null): ResponseInterface
    {
        $libroId = (int) $id;
        if (model(LibroModel::class)->find($libroId) === null) {
            return $this->notFound('El libro no existe.');
        }

        $preparado = $this->preparar($this->getInput(), $libroId);
        if ($preparado instanceof ResponseInterface) {
            return $preparado;
        }

        try {
            model(LibroModel::class)->guardarConAutores($preparado['datos'], $preparado['autores'], $libroId);
        } catch (\Throwable) {
            return $this->error('No se pudo actualizar el libro. Verifica que el ISBN no esté repetido.');
        }

        return $this->ok($this->buscar($libroId), 'Libro actualizado correctamente');
    }

    /**
     * DELETE /api/libros/(:num) (RF-08, RN-15)
     */
    public function delete($id = null): ResponseInterface
    {
        $libroId = (int) $id;
        $modelo  = model(LibroModel::class);
        if ($modelo->find($libroId) === null) {
            return $this->notFound('El libro no existe.');
        }

        if ($modelo->tieneDependencias($libroId)) {
            return $this->conflict(
                'No se puede eliminar el libro porque tiene ejemplares o reservaciones asociadas. El historial debe conservarse.'
            );
        }

        try {
            $modelo->eliminarConAutores($libroId);
        } catch (\Throwable) {
            return $this->error('No se pudo eliminar el libro.');
        }

        return $this->ok(null, 'Libro eliminado correctamente');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buscar(int $id): ?array
    {
        $filas = model(LibroModel::class)->buscarCatalogoConDisponibilidad(['id' => $id]);

        return $filas[0] ?? null;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array{datos: array<string, mixed>, autores: list<int>}|ResponseInterface
     */
    private function preparar(array $input, ?int $exceptoId = null): array|ResponseInterface
    {
        $errores = [];
        $titulo  = trim((string) ($input['titulo'] ?? ''));
        if ($titulo === '') {
            $errores['titulo'] = 'El título es obligatorio.';
        } elseif (mb_strlen($titulo) > 180) {
            $errores['titulo'] = 'El título no puede superar 180 caracteres.';
        }

        $isbn = trim((string) ($input['isbn'] ?? ''));
        if ($isbn === '') {
            $isbn = null;
        } elseif (mb_strlen($isbn) > 30) {
            $errores['isbn'] = 'El ISBN no puede superar 30 caracteres.';
        } elseif (! $this->esIsbnValido($isbn)) {
            $errores['isbn'] = 'Ingresa un ISBN válido de 10 o 13 dígitos (solo números, guiones o X final).';
        } else {
            $duplicado = model(LibroModel::class)->where('isbn', $isbn);
            if ($exceptoId !== null) {
                $duplicado->where('id !=', $exceptoId);
            }
            if ($duplicado->countAllResults() > 0) {
                $errores['isbn'] = 'Ya existe un libro con ese ISBN.';
            }
        }

        $anio = $input['anio_publicacion'] ?? null;
        if ($anio === '' || $anio === null) {
            $anio = null;
        } elseif (! ctype_digit((string) $anio) || (int) $anio < 1000 || (int) $anio > 2100) {
            $errores['anio_publicacion'] = 'El año de publicación debe ser un número entre 1000 y 2100.';
            $anio = null;
        } else {
            $anio = (int) $anio;
        }

        $edicion = trim((string) ($input['edicion'] ?? ''));
        if ($edicion === '') {
            $edicion = null;
        } elseif (mb_strlen($edicion) > 30) {
            $errores['edicion'] = 'La edición no puede superar 30 caracteres.';
        }

        $idEditorial = (int) ($input['id_editorial'] ?? 0);
        if ($idEditorial <= 0 || model(EditorialModel::class)->find($idEditorial) === null) {
            $errores['id_editorial'] = 'Selecciona una editorial válida.';
        }

        $idCategoria = (int) ($input['id_categoria'] ?? 0);
        if ($idCategoria <= 0 || model(CategoriaModel::class)->find($idCategoria) === null) {
            $errores['id_categoria'] = 'Selecciona una categoría válida.';
        }

        $autores = $this->idsAutores($input['autores_ids'] ?? $input['autores'] ?? null);
        if ($autores === []) {
            $errores['autores_ids'] = 'Selecciona al menos un autor.';
        } else {
            $encontrados = model(AutorModel::class)->whereIn('id', $autores)->countAllResults();
            if ($encontrados !== count($autores)) {
                $errores['autores_ids'] = 'Uno o más autores seleccionados no existen.';
            }
        }

        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa los datos de la ficha bibliográfica.');
        }

        return [
            'datos' => [
                'titulo'            => $titulo,
                'isbn'              => $isbn,
                'anio_publicacion'  => $anio,
                'edicion'           => $edicion,
                'id_editorial'      => $idEditorial,
                'id_categoria'      => $idCategoria,
            ],
            'autores' => $autores,
        ];
    }

    /**
     * @return list<int>
     */
    private function idsAutores(mixed $valor): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $ids = [];
        foreach ($valor as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    private function esIsbnValido(string $isbn): bool
    {
        if (preg_match('/^[\d\s-]*[\dXx]$/', $isbn) !== 1) {
            return false;
        }

        $limpio = preg_replace('/[\s-]+/', '', $isbn) ?? '';

        return preg_match('/^(?:\d{9}[\dXx]|\d{13})$/', $limpio) === 1;
    }
}
