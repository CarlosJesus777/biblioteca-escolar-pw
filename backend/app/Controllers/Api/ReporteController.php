<?php

namespace App\Controllers\Api;

use App\Models\PrestamoModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;

/**
 * ReporteController - Módulo 9: Consultas y reportes exportables (RF-24; PDF con Dompdf y Excel con SimpleXLSXGen)
 */
class ReporteController extends BaseApiController
{
    private const TIPOS = ['prestamos', 'vencidos', 'multas', 'inventario', 'top_lectores'];

    /**
     * GET /api/reportes/generar (RF-24)
     */
    public function generar(): ResponseInterface
    {
        try {
            $reporte = $this->construirReporte();
        } catch (InvalidArgumentException $e) {
            return $this->validationError(['reporte' => $e->getMessage()], $e->getMessage());
        }

        return $this->ok($reporte, 'Reporte generado');
    }

    /**
     * GET /api/reportes/exportar/pdf (U4 - Dompdf)
     */
    public function exportarPdf(): ResponseInterface
    {
        try {
            $reporte = $this->construirReporte();
        } catch (InvalidArgumentException $e) {
            return $this->validationError(['reporte' => $e->getMessage()], $e->getMessage());
        }

        $filas = [];
        foreach ($reporte['filas'] as $fila) {
            $visible = [];
            foreach ($reporte['columnas'] as $columna) {
                $visible[] = $this->formatear($columna['tipo'], $fila[$columna['key']] ?? null);
            }
            $filas[] = $visible;
        }

        $html = view('reportes/plantilla_base', [
            'titulo'          => $reporte['titulo'],
            'subtitulo'       => $reporte['subtitulo'],
            'fechaGeneracion' => date('d/m/Y H:i'),
            'columnas'        => array_column($reporte['columnas'], 'titulo'),
            'filas'           => $filas,
            'resumen'         => $reporte['totales']['texto'] ?? '',
        ]);

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream('reporte_biblioteca.pdf', ['Attachment' => true]);
        exit;
    }

    /**
     * GET /api/reportes/exportar/excel (U4 - SimpleXLSXGen)
     */
    public function exportarExcel(): ResponseInterface
    {
        try {
            $reporte = $this->construirReporte();
        } catch (InvalidArgumentException $e) {
            return $this->validationError(['reporte' => $e->getMessage()], $e->getMessage());
        }

        $filas = [array_column($reporte['columnas'], 'titulo')];
        foreach ($reporte['filas'] as $fila) {
            $visible = [];
            foreach ($reporte['columnas'] as $columna) {
                $valor = $fila[$columna['key']] ?? '';
                if ($columna['tipo'] === 'monto') {
                    $visible[] = round((float) $valor, 2);
                } elseif ($columna['tipo'] === 'fecha') {
                    $visible[] = $this->formatear('fecha', $valor);
                } elseif ($columna['tipo'] === 'numero') {
                    $visible[] = (int) $valor;
                } else {
                    $visible[] = (string) $valor;
                }
            }
            $filas[] = $visible;
        }

        $libro = \Shuchkin\SimpleXLSXGen::fromArray($filas, 'Reporte');
        $libro->downloadAs('reporte_biblioteca.xlsx');
        exit;
    }

    /**
     * @return array<string, mixed>
     */
    private function construirReporte(): array
    {
        $tipo = trim((string) $this->request->getGet('tipo'));
        if (! in_array($tipo, self::TIPOS, true)) {
            throw new InvalidArgumentException('El tipo de reporte debe ser préstamos, vencidos, multas, inventario o top de lectores.');
        }

        $rango = $this->rangoFechas();
        model(PrestamoModel::class)->sincronizarVencidos();
        $db = db_connect();

        $reporte = match ($tipo) {
            'prestamos'    => $this->reportePrestamos($db, $rango, false),
            'vencidos'     => $this->reportePrestamos($db, $rango, true),
            'multas'       => $this->reporteMultas($db, $rango),
            'inventario'   => $this->reporteInventario($db, $rango),
            'top_lectores' => $this->reporteTopLectores($db, $rango),
        };
        $reporte['tipo'] = $tipo;
        $reporte['subtitulo'] = $this->subtitulo($rango);

        return $reporte;
    }

    /**
     * @param array{inicio: ?string, fin: ?string} $rango
     *
     * @return array<string, mixed>
     */
    private function reportePrestamos(BaseConnection $db, array $rango, bool $soloVencidos): array
    {
        $builder = $db->table('prestamos')
            ->select(
                'prestamos.id, prestamos.fecha_prestamo, prestamos.fecha_limite, estados_prestamo.nombre AS estado, '
                . 'usuarios.numero_control, usuarios.nombre, usuarios.apellido_paterno, usuarios.apellido_materno, '
                . '(SELECT COUNT(*) FROM detalle_prestamo dp WHERE dp.id_prestamo = prestamos.id) AS ejemplares',
                false
            )
            ->join('usuarios', 'usuarios.id = prestamos.id_usuario', 'inner')
            ->join('estados_prestamo', 'estados_prestamo.id = prestamos.id_estado', 'inner')
            ->orderBy('prestamos.fecha_prestamo', 'DESC')
            ->orderBy('prestamos.id', 'DESC');

        if ($soloVencidos) {
            $builder->where('prestamos.id_estado', 3);
            $this->aplicarRango($builder, 'prestamos.fecha_limite', $rango);
        } else {
            $this->aplicarRango($builder, 'prestamos.fecha_prestamo', $rango);
        }

        $filas = [];
        foreach ($builder->get()->getResultArray() as $fila) {
            $filas[] = [
                'folio'           => (int) $fila['id'],
                'fecha_prestamo'  => $fila['fecha_prestamo'],
                'fecha_limite'    => $fila['fecha_limite'],
                'lector'          => $this->nombre($fila),
                'numero_control'  => (string) ($fila['numero_control'] ?? ''),
                'ejemplares'      => (int) $fila['ejemplares'],
                'estado'          => (string) $fila['estado'],
            ];
        }

        return [
            'titulo'    => $soloVencidos ? 'Préstamos vencidos' : 'Préstamos',
            'columnas'  => [
                ['key' => 'folio', 'titulo' => 'Folio', 'tipo' => 'numero'],
                ['key' => 'fecha_prestamo', 'titulo' => 'Fecha de préstamo', 'tipo' => 'fecha'],
                ['key' => 'fecha_limite', 'titulo' => 'Fecha límite', 'tipo' => 'fecha'],
                ['key' => 'lector', 'titulo' => 'Lector', 'tipo' => 'texto'],
                ['key' => 'numero_control', 'titulo' => 'No. control', 'tipo' => 'texto'],
                ['key' => 'ejemplares', 'titulo' => 'Ejemplares', 'tipo' => 'numero'],
                ['key' => 'estado', 'titulo' => 'Estado', 'tipo' => 'texto'],
            ],
            'filas'     => $filas,
            'totales'   => [
                'registros' => count($filas),
                'texto'     => count($filas) . ' préstamo(s).',
            ],
        ];
    }

    /**
     * @param array{inicio: ?string, fin: ?string} $rango
     *
     * @return array<string, mixed>
     */
    private function reporteMultas(BaseConnection $db, array $rango): array
    {
        $builder = $db->table('multas')
            ->select(
                'multas.id, multas.fecha, multas.id_prestamo, multas.monto, multas.estado, tipos_multa.nombre AS tipo, '
                . 'usuarios.numero_control, usuarios.nombre, usuarios.apellido_paterno, usuarios.apellido_materno'
            )
            ->join('usuarios', 'usuarios.id = multas.id_usuario', 'inner')
            ->join('tipos_multa', 'tipos_multa.id = multas.id_tipo_multa', 'inner')
            ->orderBy('multas.fecha', 'DESC')
            ->orderBy('multas.id', 'DESC');
        $this->aplicarRango($builder, 'multas.fecha', $rango);

        $filas = [];
        $pendiente = 0.0;
        $pagada = 0.0;
        foreach ($builder->get()->getResultArray() as $fila) {
            $monto = round((float) $fila['monto'], 2);
            if ($fila['estado'] === 'Pendiente') {
                $pendiente += $monto;
            } elseif ($fila['estado'] === 'Pagada') {
                $pagada += $monto;
            }
            $filas[] = [
                'folio'          => (int) $fila['id'],
                'fecha'          => $fila['fecha'],
                'lector'         => $this->nombre($fila),
                'tipo'           => (string) $fila['tipo'],
                'id_prestamo'    => (int) $fila['id_prestamo'],
                'monto'          => $monto,
                'estado'         => (string) $fila['estado'],
            ];
        }

        return [
            'titulo'   => 'Multas',
            'columnas' => [
                ['key' => 'folio', 'titulo' => 'Folio', 'tipo' => 'numero'],
                ['key' => 'fecha', 'titulo' => 'Fecha', 'tipo' => 'fecha'],
                ['key' => 'lector', 'titulo' => 'Lector', 'tipo' => 'texto'],
                ['key' => 'tipo', 'titulo' => 'Tipo', 'tipo' => 'texto'],
                ['key' => 'id_prestamo', 'titulo' => 'Préstamo', 'tipo' => 'numero'],
                ['key' => 'monto', 'titulo' => 'Monto', 'tipo' => 'monto'],
                ['key' => 'estado', 'titulo' => 'Estado', 'tipo' => 'texto'],
            ],
            'filas'    => $filas,
            'totales'  => [
                'registros' => count($filas),
                'pendiente' => round($pendiente, 2),
                'pagada'    => round($pagada, 2),
                'texto'     => count($filas) . ' multa(s). Pendiente $' . number_format($pendiente, 2, '.', ',')
                    . '. Pagada $' . number_format($pagada, 2, '.', ',') . '.',
            ],
        ];
    }

    /**
     * @param array{inicio: ?string, fin: ?string} $rango
     *
     * @return array<string, mixed>
     */
    private function reporteInventario(BaseConnection $db, array $rango): array
    {
        $builder = $db->table('ejemplares')
            ->select(
                'ejemplares.codigo_inventario, ejemplares.ubicacion, ejemplares.fecha_adquisicion, '
                . 'libros.titulo, libros.isbn, estados_ejemplar.nombre AS estado'
            )
            ->join('libros', 'libros.id = ejemplares.id_libro', 'inner')
            ->join('estados_ejemplar', 'estados_ejemplar.id = ejemplares.id_estado', 'inner')
            ->orderBy('ejemplares.codigo_inventario', 'ASC');
        $this->aplicarRango($builder, 'ejemplares.fecha_adquisicion', $rango);

        $filas = [];
        foreach ($builder->get()->getResultArray() as $fila) {
            $filas[] = [
                'codigo'            => (string) $fila['codigo_inventario'],
                'titulo'            => (string) $fila['titulo'],
                'isbn'              => (string) ($fila['isbn'] ?? ''),
                'estado'            => (string) $fila['estado'],
                'ubicacion'         => (string) ($fila['ubicacion'] ?? ''),
                'fecha_adquisicion' => $fila['fecha_adquisicion'],
            ];
        }

        return [
            'titulo'   => 'Inventario de ejemplares',
            'columnas' => [
                ['key' => 'codigo', 'titulo' => 'Código', 'tipo' => 'texto'],
                ['key' => 'titulo', 'titulo' => 'Título', 'tipo' => 'texto'],
                ['key' => 'isbn', 'titulo' => 'ISBN', 'tipo' => 'texto'],
                ['key' => 'estado', 'titulo' => 'Estado', 'tipo' => 'texto'],
                ['key' => 'ubicacion', 'titulo' => 'Ubicación', 'tipo' => 'texto'],
                ['key' => 'fecha_adquisicion', 'titulo' => 'Adquisición', 'tipo' => 'fecha'],
            ],
            'filas'    => $filas,
            'totales'  => [
                'registros' => count($filas),
                'texto'     => count($filas) . ' ejemplar(es).',
            ],
        ];
    }

    /**
     * @param array{inicio: ?string, fin: ?string} $rango
     *
     * @return array<string, mixed>
     */
    private function reporteTopLectores(BaseConnection $db, array $rango): array
    {
        $builder = $db->table('prestamos')
            ->select(
                'usuarios.id, usuarios.numero_control, usuarios.nombre, usuarios.apellido_paterno, usuarios.apellido_materno, '
                .                 'COUNT(prestamos.id) AS total_prestamos, '
                . '(SELECT COUNT(*) FROM detalle_prestamo dp INNER JOIN prestamos p2 ON p2.id = dp.id_prestamo WHERE p2.id_usuario = usuarios.id'
                . ($rango['inicio'] ? ' AND p2.fecha_prestamo >= ' . $db->escape($rango['inicio']) : '')
                . ($rango['fin'] ? ' AND p2.fecha_prestamo <= ' . $db->escape($rango['fin']) : '')
                . ') AS total_ejemplares',
                false
            )
            ->join('usuarios', 'usuarios.id = prestamos.id_usuario', 'inner')
            ->groupBy('usuarios.id, usuarios.numero_control, usuarios.nombre, usuarios.apellido_paterno, usuarios.apellido_materno')
            ->orderBy('total_prestamos', 'DESC')
            ->orderBy('total_ejemplares', 'DESC')
            ->limit(10);
        $this->aplicarRango($builder, 'prestamos.fecha_prestamo', $rango);

        $filas = [];
        foreach ($builder->get()->getResultArray() as $fila) {
            $filas[] = [
                'lector'         => $this->nombre($fila),
                'numero_control' => (string) ($fila['numero_control'] ?? ''),
                'prestamos'      => (int) $fila['total_prestamos'],
                'ejemplares'     => (int) $fila['total_ejemplares'],
            ];
        }

        return [
            'titulo'   => 'Lectores con más préstamos',
            'columnas' => [
                ['key' => 'lector', 'titulo' => 'Lector', 'tipo' => 'texto'],
                ['key' => 'numero_control', 'titulo' => 'No. control', 'tipo' => 'texto'],
                ['key' => 'prestamos', 'titulo' => 'Préstamos', 'tipo' => 'numero'],
                ['key' => 'ejemplares', 'titulo' => 'Ejemplares', 'tipo' => 'numero'],
            ],
            'filas'    => $filas,
            'totales'  => [
                'registros' => count($filas),
                'texto'     => 'Top ' . count($filas) . ' lector(es).',
            ],
        ];
    }

    /**
     * @return array{inicio: ?string, fin: ?string}
     */
    private function rangoFechas(): array
    {
        $inicio = trim((string) ($this->request->getGet('fecha_inicio') ?? ''));
        $fin = trim((string) ($this->request->getGet('fecha_fin') ?? ''));
        if ($inicio === '' && $fin === '') {
            return ['inicio' => null, 'fin' => null];
        }
        if ($inicio === '' || $fin === '') {
            throw new InvalidArgumentException('Indica la fecha de inicio y la fecha final.');
        }
        if (! $this->esFecha($inicio) || ! $this->esFecha($fin)) {
            throw new InvalidArgumentException('Las fechas deben tener el formato aaaa-mm-dd.');
        }
        if ($inicio > $fin) {
            throw new InvalidArgumentException('La fecha de inicio no puede ser posterior a la fecha final.');
        }

        return ['inicio' => $inicio, 'fin' => $fin];
    }

    /**
     * @param array{inicio: ?string, fin: ?string} $rango
     */
    private function aplicarRango(object $builder, string $campo, array $rango): void
    {
        if ($rango['inicio']) {
            $builder->where($campo . ' >=', $rango['inicio']);
        }
        if ($rango['fin']) {
            $builder->where($campo . ' <=', $rango['fin']);
        }
    }

    /**
     * @param array{inicio: ?string, fin: ?string} $rango
     */
    private function subtitulo(array $rango): string
    {
        if (! $rango['inicio'] || ! $rango['fin']) {
            return 'Sin filtro de fechas';
        }

        return 'Del ' . $this->formatear('fecha', $rango['inicio']) . ' al ' . $this->formatear('fecha', $rango['fin']);
    }

    /**
     * @param array<string, mixed> $fila
     */
    private function nombre(array $fila): string
    {
        $partes = array_filter([
            $fila['nombre'] ?? '',
            $fila['apellido_paterno'] ?? '',
            $fila['apellido_materno'] ?? '',
        ], static fn ($parte): bool => trim((string) $parte) !== '');

        return trim(implode(' ', $partes));
    }

    private function formatear(string $tipo, mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }
        if ($tipo === 'fecha') {
            $fecha = \DateTime::createFromFormat('Y-m-d', substr((string) $valor, 0, 10));

            return $fecha ? $fecha->format('d/m/Y') : (string) $valor;
        }
        if ($tipo === 'monto') {
            return '$' . number_format((float) $valor, 2, '.', ',');
        }

        return (string) $valor;
    }

    private function esFecha(string $fecha): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $fecha);

        return $dt !== false && $dt->format('Y-m-d') === $fecha;
    }
}
