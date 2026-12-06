<?php

namespace App\Controllers\Api;

use App\Models\AutorModel;
use App\Models\CategoriaModel;
use App\Models\EditorialModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Model;

/**
 * CatalogoController - Módulo 3: Autores, Editoriales, Categorías y catálogos fijos (RF-09, RF-10; RN-15)
 */
class CatalogoController extends BaseApiController
{
    /**
     * GET /api/catalogos/fijos
     */
    public function catalogosFijos(): ResponseInterface
    {
        $db = db_connect();

        return $this->ok([
            'roles'             => $this->filas($db->table('roles')->orderBy('id', 'ASC')->get()->getResultArray()),
            'tipos_usuario'     => $this->filas($db->table('tipos_usuario')->orderBy('id', 'ASC')->get()->getResultArray(), ['dias_prestamo', 'limite_ejemplares']),
            'estados_ejemplar'  => $this->filas($db->table('estados_ejemplar')->orderBy('id', 'ASC')->get()->getResultArray()),
            'estados_prestamo'  => $this->filas($db->table('estados_prestamo')->orderBy('id', 'ASC')->get()->getResultArray()),
            'tipos_multa'       => array_map(static function (array $fila): array {
                $fila['id']         = (int) $fila['id'];
                $fila['monto_base'] = (float) $fila['monto_base'];

                return $fila;
            }, $db->table('tipos_multa')->orderBy('id', 'ASC')->get()->getResultArray()),
        ], 'Catálogos fijos obtenidos');
    }

    public function autoresIndex(): ResponseInterface
    {
        return $this->ok($this->listar(model(AutorModel::class), ['nombre', 'apellido', 'nacionalidad'], 'apellido'), 'Autores obtenidos');
    }

    public function autoresCreate(): ResponseInterface
    {
        $datos = $this->datosAutor($this->getInput());
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        $id = model(AutorModel::class)->insert($datos, true);
        if ($id === false) {
            return $this->error('No se pudo registrar el autor.');
        }

        $autor = model(AutorModel::class)->find((int) $id);

        return $this->created($this->fila($autor), 'Autor registrado correctamente');
    }

    public function autoresUpdate($id = null): ResponseInterface
    {
        $autorId = (int) $id;
        $modelo  = model(AutorModel::class);
        if ($modelo->find($autorId) === null) {
            return $this->notFound('El autor no existe.');
        }

        $datos = $this->datosAutor($this->getInput());
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        if ($modelo->update($autorId, $datos) === false) {
            return $this->error('No se pudo actualizar el autor.');
        }

        return $this->ok($this->fila($modelo->find($autorId)), 'Autor actualizado correctamente');
    }

    public function autoresDelete($id = null): ResponseInterface
    {
        $autorId = (int) $id;
        $modelo  = model(AutorModel::class);
        if ($modelo->find($autorId) === null) {
            return $this->notFound('El autor no existe.');
        }

        if ($modelo->tieneLibrosAsociados($autorId)) {
            return $this->conflict('No se puede eliminar el autor porque está asociado a uno o más libros.');
        }

        $modelo->delete($autorId);

        return $this->ok(null, 'Autor eliminado correctamente');
    }

    public function editorialesIndex(): ResponseInterface
    {
        return $this->ok($this->listar(model(EditorialModel::class), ['nombre', 'pais']), 'Editoriales obtenidas');
    }

    public function editorialesCreate(): ResponseInterface
    {
        $datos = $this->datosEditorial($this->getInput());
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        if ($this->nombreOcupado(model(EditorialModel::class), $datos['nombre'])) {
            return $this->validationError(['nombre' => 'Ya existe una editorial con ese nombre.']);
        }

        $id = model(EditorialModel::class)->insert($datos, true);
        if ($id === false) {
            return $this->error('No se pudo registrar la editorial.');
        }

        return $this->created($this->fila(model(EditorialModel::class)->find((int) $id)), 'Editorial registrada correctamente');
    }

    public function editorialesUpdate($id = null): ResponseInterface
    {
        $editorialId = (int) $id;
        $modelo      = model(EditorialModel::class);
        if ($modelo->find($editorialId) === null) {
            return $this->notFound('La editorial no existe.');
        }

        $datos = $this->datosEditorial($this->getInput());
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        if ($this->nombreOcupado($modelo, $datos['nombre'], $editorialId)) {
            return $this->validationError(['nombre' => 'Ya existe una editorial con ese nombre.']);
        }

        if ($modelo->update($editorialId, $datos) === false) {
            return $this->error('No se pudo actualizar la editorial.');
        }

        return $this->ok($this->fila($modelo->find($editorialId)), 'Editorial actualizada correctamente');
    }

    public function editorialesDelete($id = null): ResponseInterface
    {
        $editorialId = (int) $id;
        $modelo      = model(EditorialModel::class);
        if ($modelo->find($editorialId) === null) {
            return $this->notFound('La editorial no existe.');
        }

        if ($modelo->tieneLibrosAsociados($editorialId)) {
            return $this->conflict('No se puede eliminar la editorial porque tiene libros registrados.');
        }

        $modelo->delete($editorialId);

        return $this->ok(null, 'Editorial eliminada correctamente');
    }

    public function categoriasIndex(): ResponseInterface
    {
        return $this->ok($this->listar(model(CategoriaModel::class), ['nombre', 'descripcion']), 'Categorías obtenidas');
    }

    public function categoriasCreate(): ResponseInterface
    {
        $datos = $this->datosCategoria($this->getInput());
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        if ($this->nombreOcupado(model(CategoriaModel::class), $datos['nombre'])) {
            return $this->validationError(['nombre' => 'Ya existe una categoría con ese nombre.']);
        }

        $id = model(CategoriaModel::class)->insert($datos, true);
        if ($id === false) {
            return $this->error('No se pudo registrar la categoría.');
        }

        return $this->created($this->fila(model(CategoriaModel::class)->find((int) $id)), 'Categoría registrada correctamente');
    }

    public function categoriasUpdate($id = null): ResponseInterface
    {
        $categoriaId = (int) $id;
        $modelo      = model(CategoriaModel::class);
        if ($modelo->find($categoriaId) === null) {
            return $this->notFound('La categoría no existe.');
        }

        $datos = $this->datosCategoria($this->getInput());
        if ($datos instanceof ResponseInterface) {
            return $datos;
        }

        if ($this->nombreOcupado($modelo, $datos['nombre'], $categoriaId)) {
            return $this->validationError(['nombre' => 'Ya existe una categoría con ese nombre.']);
        }

        if ($modelo->update($categoriaId, $datos) === false) {
            return $this->error('No se pudo actualizar la categoría.');
        }

        return $this->ok($this->fila($modelo->find($categoriaId)), 'Categoría actualizada correctamente');
    }

    public function categoriasDelete($id = null): ResponseInterface
    {
        $categoriaId = (int) $id;
        $modelo      = model(CategoriaModel::class);
        if ($modelo->find($categoriaId) === null) {
            return $this->notFound('La categoría no existe.');
        }

        if ($modelo->tieneLibrosAsociados($categoriaId)) {
            return $this->conflict('No se puede eliminar la categoría porque tiene libros registrados.');
        }

        $modelo->delete($categoriaId);

        return $this->ok(null, 'Categoría eliminada correctamente');
    }

    /**
     * @param list<string> $campos
     *
     * @return list<array<string, mixed>>
     */
    private function listar(Model $modelo, array $campos, string $orden = 'nombre'): array
    {
        $q = trim((string) $this->request->getGet('q'));
        if ($q !== '') {
            $modelo->groupStart();
            foreach ($campos as $indice => $campo) {
                if ($indice === 0) {
                    $modelo->like($campo, $q);
                } else {
                    $modelo->orLike($campo, $q);
                }
            }
            $modelo->groupEnd();
        }

        $filas = $modelo->orderBy($orden, 'ASC')->findAll();

        return array_map(fn (array $fila): array => $this->fila($fila), $filas);
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|ResponseInterface
     */
    private function datosAutor(array $input): array|ResponseInterface
    {
        $nombre = trim((string) ($input['nombre'] ?? ''));
        $errores = [];
        if ($nombre === '') {
            $errores['nombre'] = 'El nombre del autor es obligatorio.';
        } elseif (mb_strlen($nombre) > 80) {
            $errores['nombre'] = 'El nombre no puede superar 80 caracteres.';
        } elseif (! $this->esTextoValido($nombre, "/^[\p{L}\s.'-]+$/u")) {
            $errores['nombre'] = 'El nombre del autor solo puede contener letras, espacios y punto para iniciales.';
        }

        $apellido = $this->opcional($input['apellido'] ?? null, 100, 'apellido', 'El apellido no puede superar 100 caracteres.', $errores);
        if ($apellido !== null && ! isset($errores['apellido']) && ! $this->esTextoValido($apellido, "/^[\p{L}\s.'-]+$/u")) {
            $errores['apellido'] = 'El apellido del autor solo puede contener letras y espacios (sin números).';
        }

        $nacionalidad = $this->opcional($input['nacionalidad'] ?? null, 60, 'nacionalidad', 'La nacionalidad no puede superar 60 caracteres.', $errores);
        if ($nacionalidad !== null && ! isset($errores['nacionalidad']) && ! $this->esTextoValido($nacionalidad, "/^[\p{L}\s-]+$/u")) {
            $errores['nacionalidad'] = 'La nacionalidad solo puede contener letras y espacios (sin números).';
        }

        if ($errores !== []) {
            return $this->validationError($errores);
        }

        return [
            'nombre'       => $nombre,
            'apellido'     => $apellido,
            'nacionalidad' => $nacionalidad,
        ];
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|ResponseInterface
     */
    private function datosEditorial(array $input): array|ResponseInterface
    {
        $nombre = trim((string) ($input['nombre'] ?? ''));
        $errores = [];
        if ($nombre === '') {
            $errores['nombre'] = 'El nombre de la editorial es obligatorio.';
        } elseif (mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'El nombre no puede superar 100 caracteres.';
        } elseif (! $this->esTextoValido($nombre, "/^[\p{L}\p{N}\s.'&-]+$/u")) {
            $errores['nombre'] = 'El nombre de la editorial debe incluir letras y no puede ser solo números.';
        }

        $pais = $this->opcional($input['pais'] ?? null, 60, 'pais', 'El país no puede superar 60 caracteres.', $errores);
        if ($pais !== null && ! isset($errores['pais']) && ! $this->esTextoValido($pais, "/^[\p{L}\s-]+$/u")) {
            $errores['pais'] = 'El país solo puede contener letras y espacios (sin números).';
        }

        if ($errores !== []) {
            return $this->validationError($errores);
        }

        return ['nombre' => $nombre, 'pais' => $pais];
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|ResponseInterface
     */
    private function datosCategoria(array $input): array|ResponseInterface
    {
        $nombre = trim((string) ($input['nombre'] ?? ''));
        $errores = [];
        if ($nombre === '') {
            $errores['nombre'] = 'El nombre de la categoría es obligatorio.';
        } elseif (mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'El nombre no puede superar 100 caracteres.';
        } elseif (! $this->esTextoValido($nombre, "/^[\p{L}\p{N}\s.'&-]+$/u")) {
            $errores['nombre'] = 'El nombre de la categoría debe incluir letras y no puede ser solo números.';
        }

        $descripcion = $this->opcional($input['descripcion'] ?? null, 200, 'descripcion', 'La descripción no puede superar 200 caracteres.', $errores);
        if ($errores !== []) {
            return $this->validationError($errores);
        }

        return ['nombre' => $nombre, 'descripcion' => $descripcion];
    }

    private function esTextoValido(string $valor, string $patron): bool
    {
        return preg_match($patron, $valor) === 1 && preg_match('/\p{L}/u', $valor) === 1;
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

    private function nombreOcupado(Model $modelo, string $nombre, ?int $exceptoId = null): bool
    {
        $modelo->where('nombre', $nombre);
        if ($exceptoId !== null) {
            $modelo->where('id !=', $exceptoId);
        }

        return $modelo->countAllResults() > 0;
    }

    /**
     * @param list<array<string, mixed>> $filas
     * @param list<string>               $enteros
     *
     * @return list<array<string, mixed>>
     */
    private function filas(array $filas, array $enteros = []): array
    {
        return array_map(function (array $fila) use ($enteros): array {
            return $this->fila($fila, $enteros);
        }, $filas);
    }

    /**
     * @param array<string, mixed>|null $fila
     * @param list<string>              $enteros
     *
     * @return array<string, mixed>|null
     */
    private function fila(?array $fila, array $enteros = []): ?array
    {
        if ($fila === null) {
            return null;
        }

        $fila['id'] = (int) $fila['id'];
        foreach ($enteros as $campo) {
            if (array_key_exists($campo, $fila) && $fila[$campo] !== null) {
                $fila[$campo] = (int) $fila[$campo];
            }
        }

        return $fila;
    }
}
