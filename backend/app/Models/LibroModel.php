<?php

namespace App\Models;

use CodeIgniter\Database\RawSql;
use CodeIgniter\Model;
use RuntimeException;

/**
 * Modelo para la tabla `libros` (títulos bibliográficos - RF-06..08).
 */
class LibroModel extends Model
{
    protected $table            = 'libros';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'titulo',
        'isbn',
        'anio_publicacion',
        'edicion',
        'id_editorial',
        'id_categoria',
    ];

    /**
     * Busca el catálogo con editorial, categoría, autores y conteo real de ejemplares.
     * `disponibles` cuenta solo ejemplares con id_estado = 1.
     *
     * @param array<string, mixed> $filtros
     *
     * @return list<array<string, mixed>>
     */
    public function buscarCatalogoConDisponibilidad(array $filtros = []): array
    {
        $disponiblesSql = 'COUNT(DISTINCT CASE WHEN ejemplares.id_estado = 1 THEN ejemplares.id END)';
        $autoresSql     = "GROUP_CONCAT(DISTINCT CONCAT(autores.nombre, IF(autores.apellido IS NULL OR autores.apellido = '', '', CONCAT(' ', autores.apellido))) ORDER BY autores.apellido, autores.nombre SEPARATOR ', ')";

        $builder = $this->db->table('libros')
            ->select(
                'libros.id, libros.titulo, libros.isbn, libros.anio_publicacion, libros.edicion, '
                . 'libros.id_editorial, libros.id_categoria, editoriales.nombre AS editorial, '
                . 'categorias.nombre AS categoria, '
                . $autoresSql . ' AS autores, '
                . 'GROUP_CONCAT(DISTINCT autores.id ORDER BY autores.id) AS autores_ids, '
                . 'COUNT(DISTINCT ejemplares.id) AS total_ejemplares, '
                . $disponiblesSql . ' AS disponibles',
                false
            )
            ->join('editoriales', 'editoriales.id = libros.id_editorial', 'inner')
            ->join('categorias', 'categorias.id = libros.id_categoria', 'inner')
            ->join('libros_autores', 'libros_autores.id_libro = libros.id', 'left')
            ->join('autores', 'autores.id = libros_autores.id_autor', 'left')
            ->join('ejemplares', 'ejemplares.id_libro = libros.id', 'left')
            ->groupBy(
                'libros.id, libros.titulo, libros.isbn, libros.anio_publicacion, libros.edicion, '
                . 'libros.id_editorial, libros.id_categoria, editoriales.nombre, categorias.nombre'
            )
            ->orderBy('libros.titulo', 'ASC');

        $id = (int) ($filtros['id'] ?? 0);
        if ($id > 0) {
            $builder->where('libros.id', $id);
        }

        $idEditorial = (int) ($filtros['id_editorial'] ?? 0);
        if ($idEditorial > 0) {
            $builder->where('libros.id_editorial', $idEditorial);
        }

        $idCategoria = (int) ($filtros['id_categoria'] ?? 0);
        if ($idCategoria > 0) {
            $builder->where('libros.id_categoria', $idCategoria);
        }

        $titulo = trim((string) ($filtros['titulo'] ?? ''));
        if ($titulo !== '') {
            $builder->like('libros.titulo', $titulo);
        }

        $isbn = trim((string) ($filtros['isbn'] ?? ''));
        if ($isbn !== '') {
            $builder->like('libros.isbn', $isbn);
        }

        $editorial = trim((string) ($filtros['editorial'] ?? ''));
        if ($editorial !== '') {
            $builder->like('editoriales.nombre', $editorial);
        }

        $categoria = trim((string) ($filtros['categoria'] ?? ''));
        if ($categoria !== '') {
            $builder->like('categorias.nombre', $categoria);
        }

        $autor = trim((string) ($filtros['autor'] ?? ''));
        if ($autor !== '') {
            $builder->where(new RawSql($this->sqlExisteAutor($autor)));
        }

        $q = trim((string) ($filtros['q'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('libros.titulo', $q)
                ->orLike('libros.isbn', $q)
                ->orLike('editoriales.nombre', $q)
                ->orLike('categorias.nombre', $q)
                ->orWhere(new RawSql($this->sqlExisteAutor($q)))
                ->groupEnd();
        }

        $disponibilidad = (string) ($filtros['disponibilidad'] ?? '');
        if ($disponibilidad === 'disponible') {
            $builder->having(new RawSql($disponiblesSql . ' > 0'));
        } elseif ($disponibilidad === 'agotado') {
            $builder->having(new RawSql($disponiblesSql . ' = 0'));
        }

        $filas = $builder->get()->getResultArray();

        return array_map(static function (array $fila): array {
            $ids = [];
            if (! empty($fila['autores_ids'])) {
                $ids = array_map('intval', explode(',', (string) $fila['autores_ids']));
            }

            $fila['id']                = (int) $fila['id'];
            $fila['anio_publicacion']  = $fila['anio_publicacion'] !== null ? (int) $fila['anio_publicacion'] : null;
            $fila['id_editorial']      = (int) $fila['id_editorial'];
            $fila['id_categoria']      = (int) $fila['id_categoria'];
            $fila['autores']           = $fila['autores'] !== null && $fila['autores'] !== '' ? (string) $fila['autores'] : '';
            $fila['autores_ids']       = $ids;
            $fila['total_ejemplares']  = (int) $fila['total_ejemplares'];
            $fila['disponibles']       = (int) $fila['disponibles'];

            return $fila;
        }, $filas);
    }

    /**
     * Inserta o actualiza la ficha y sincroniza libros_autores en una transacción.
     * No crea ejemplares.
     *
     * @param array<string, mixed> $datos
     * @param list<int>            $autorIds
     */
    public function guardarConAutores(array $datos, array $autorIds, ?int $id = null): int
    {
        $db = $this->db;
        $db->transBegin();

        try {
            if ($id === null) {
                $nuevoId = $this->insert($datos, true);
                if ($nuevoId === false) {
                    throw new RuntimeException('No se pudo registrar el libro.');
                }
                $id = (int) $nuevoId;
            } elseif ($this->update($id, $datos) === false) {
                throw new RuntimeException('No se pudo actualizar el libro.');
            }

            $db->table('libros_autores')->where('id_libro', $id)->delete();

            $unicos = [];
            foreach ($autorIds as $idAutor) {
                $idAutor = (int) $idAutor;
                if ($idAutor > 0) {
                    $unicos[$idAutor] = $idAutor;
                }
            }

            if ($unicos !== []) {
                $filas = [];
                foreach ($unicos as $idAutor) {
                    $filas[] = [
                        'id_libro' => $id,
                        'id_autor' => $idAutor,
                    ];
                }
                $db->table('libros_autores')->insertBatch($filas);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new RuntimeException('No se pudo guardar el libro y sus autores.');
            }

            $db->transCommit();

            return $id;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * RN-15: hay ejemplares físicos o reservaciones de este título.
     */
    public function tieneDependencias(int $id): bool
    {
        $ejemplares = $this->db->table('ejemplares')->where('id_libro', $id)->countAllResults();
        if ($ejemplares > 0) {
            return true;
        }

        return $this->db->table('reservaciones')->where('id_libro', $id)->countAllResults() > 0;
    }

    /**
     * Elimina la relación N:M y la ficha dentro de una transacción.
     */
    public function eliminarConAutores(int $id): void
    {
        $db = $this->db;
        $db->transBegin();

        try {
            $db->table('libros_autores')->where('id_libro', $id)->delete();
            $this->delete($id);

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new RuntimeException('No se pudo eliminar el libro.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    private function sqlExisteAutor(string $termino): string
    {
        $like = $this->db->escapeLikeString($termino);

        return 'EXISTS (SELECT 1 FROM libros_autores la2 '
            . 'INNER JOIN autores a2 ON a2.id = la2.id_autor '
            . 'WHERE la2.id_libro = libros.id AND ('
            . "a2.nombre LIKE '%{$like}%' ESCAPE '!' "
            . "OR IFNULL(a2.apellido, '') LIKE '%{$like}%' ESCAPE '!'))";
    }
}
