<?php

namespace App\Controllers\Api;

use App\Models\PrestamoModel;
use App\Models\ReservacionModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * DashboardController - Módulo 9: Panel principal (RF-23; RN-06, RN-15)
 */
class DashboardController extends BaseApiController
{
    /**
     * GET /api/dashboard/resumen (RF-23)
     */
    public function resumen(): ResponseInterface
    {
        model(PrestamoModel::class)->sincronizarVencidos();
        model(ReservacionModel::class)->sincronizarVencidas();

        $db = db_connect();
        $hoy = date('Y-m-d');
        $limitePronto = (new \DateTime($hoy))->modify('+2 days')->format('Y-m-d');

        $totalTitulos = (int) $db->table('libros')->countAllResults();
        $totalEjemplares = (int) $db->table('ejemplares')->countAllResults();
        $disponibles = (int) $db->table('ejemplares')->where('id_estado', 1)->countAllResults();
        $danados = (int) $db->table('ejemplares')->where('id_estado', 3)->countAllResults();
        $prestamosActivos = (int) $db->table('prestamos')->where('id_estado', 1)->countAllResults();
        $prestamosVencidos = (int) $db->table('prestamos')->where('id_estado', 3)->countAllResults();
        $porVencer = (int) $db->table('prestamos')
            ->where('id_estado', 1)
            ->where('fecha_limite >=', $hoy)
            ->where('fecha_limite <=', $limitePronto)
            ->countAllResults();
        $reservasPendientes = (int) $db->table('reservaciones')->where('estado', 'Pendiente')->countAllResults();
        $reservasDisponibles = (int) $db->table('reservaciones')->where('estado', 'Disponible')->countAllResults();

        $multasPendientes = $db->table('multas')
            ->select('COUNT(*) AS cantidad, COALESCE(SUM(monto), 0) AS monto', false)
            ->where('estado', 'Pendiente')
            ->get()
            ->getRowArray();
        $cantidadMultas = (int) ($multasPendientes['cantidad'] ?? 0);
        $montoMultas = round((float) ($multasPendientes['monto'] ?? 0), 2);

        $kpis = [
            'total_titulos'                => $totalTitulos,
            'total_ejemplares'             => $totalEjemplares,
            'ejemplares_disponibles'       => $disponibles,
            'prestamos_activos'            => $prestamosActivos,
            'prestamos_vencidos'           => $prestamosVencidos,
            'prestamos_por_vencer'         => $porVencer,
            'multas_pendientes_cantidad'   => $cantidadMultas,
            'multas_pendientes_monto'      => $montoMultas,
            'reservaciones_pendientes'     => $reservasPendientes,
            'reservaciones_disponibles'    => $reservasDisponibles,
            'ejemplares_danados'           => $danados,
        ];

        return $this->ok([
            'kpis'       => $kpis,
            'graficas'   => [
                'prestamos_por_mes'    => $this->prestamosPorMes($db),
                'ejemplares_por_estado'=> $this->ejemplaresPorEstado($db),
                'top_libros_prestados' => $this->topLibros($db),
                'multas_por_estado'    => $this->multasPorEstado($db),
            ],
            'alertas'    => $this->alertas($kpis),
            'contadores' => [
                'prestamos_vencidos'        => $prestamosVencidos,
                'reservaciones_disponibles' => $reservasDisponibles,
                'multas_pendientes'         => $cantidadMultas,
            ],
        ], 'Resumen del panel obtenido');
    }

    /**
     * @param array<string, int|float> $kpis
     *
     * @return list<array<string, mixed>>
     */
    private function alertas(array $kpis): array
    {
        $alertas = [];
        if ($kpis['prestamos_vencidos'] > 0) {
            $alertas[] = $this->aviso(
                'danger',
                'Hay ' . $kpis['prestamos_vencidos'] . ' préstamo(s) vencido(s).',
                '/prestamos',
                (int) $kpis['prestamos_vencidos']
            );
        }
        if ($kpis['prestamos_por_vencer'] > 0) {
            $alertas[] = $this->aviso(
                'warning',
                'Hay ' . $kpis['prestamos_por_vencer'] . ' préstamo(s) que vencen en los próximos 2 días.',
                '/prestamos',
                (int) $kpis['prestamos_por_vencer']
            );
        }
        if ($kpis['reservaciones_disponibles'] > 0) {
            $alertas[] = $this->aviso(
                'info',
                'Hay ' . $kpis['reservaciones_disponibles'] . ' reservación(es) lista(s) para entregar.',
                '/reservaciones',
                (int) $kpis['reservaciones_disponibles']
            );
        }
        if ($kpis['multas_pendientes_cantidad'] > 0) {
            $alertas[] = $this->aviso(
                'warning',
                'Hay ' . $kpis['multas_pendientes_cantidad'] . ' multa(s) pendiente(s) por $'
                    . number_format((float) $kpis['multas_pendientes_monto'], 2, '.', ',') . '.',
                '/multas',
                (int) $kpis['multas_pendientes_cantidad']
            );
        }
        if ($kpis['ejemplares_danados'] > 0) {
            $alertas[] = $this->aviso(
                'danger',
                'Hay ' . $kpis['ejemplares_danados'] . ' ejemplar(es) dañado(s).',
                '/ejemplares',
                (int) $kpis['ejemplares_danados']
            );
        }

        return $alertas;
    }

    /**
     * @return array<string, mixed>
     */
    private function aviso(string $tipo, string $mensaje, string $ruta, int $cantidad): array
    {
        return [
            'tipo'     => $tipo,
            'mensaje'  => $mensaje,
            'ruta'     => $ruta,
            'cantidad' => $cantidad,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function prestamosPorMes(\CodeIgniter\Database\BaseConnection $db): array
    {
        $inicio = new \DateTime('first day of this month');
        $inicio->modify('-5 months');
        $desde = $inicio->format('Y-m-d');

        $filas = $db->query(
            'SELECT DATE_FORMAT(fecha_prestamo, "%Y-%m") AS mes, COUNT(*) AS total
             FROM prestamos
             WHERE fecha_prestamo >= ?
             GROUP BY mes',
            [$desde]
        )->getResultArray();
        $mapa = [];
        foreach ($filas as $fila) {
            $mapa[(string) $fila['mes']] = (int) $fila['total'];
        }

        $nombres = [1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'ago', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic'];
        $labels = [];
        $data = [];
        $cursor = clone $inicio;
        for ($i = 0; $i < 6; $i++) {
            $clave = $cursor->format('Y-m');
            $labels[] = ($nombres[(int) $cursor->format('n')] ?? $clave) . ' ' . $cursor->format('Y');
            $data[] = $mapa[$clave] ?? 0;
            $cursor->modify('+1 month');
        }

        return [
            'labels'   => $labels,
            'datasets' => [[
                'label'           => 'Préstamos',
                'data'            => $data,
                'backgroundColor' => '#0f3d6e',
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ejemplaresPorEstado(\CodeIgniter\Database\BaseConnection $db): array
    {
        $filas = $db->query(
            'SELECT ee.nombre, COUNT(e.id) AS total
             FROM estados_ejemplar ee
             LEFT JOIN ejemplares e ON e.id_estado = ee.id
             GROUP BY ee.id, ee.nombre
             ORDER BY ee.id'
        )->getResultArray();

        $colores = [
            'Disponible'    => '#16a34a',
            'Prestado'      => '#d97706',
            'Dañado'        => '#dc2626',
            'Perdido'       => '#1e293b',
            'Mantenimiento' => '#64748b',
        ];
        $labels = [];
        $data = [];
        $background = [];
        foreach ($filas as $fila) {
            $labels[] = (string) $fila['nombre'];
            $data[] = (int) $fila['total'];
            $background[] = $colores[$fila['nombre']] ?? '#94a3b8';
        }

        return [
            'labels'   => $labels,
            'datasets' => [[
                'data'            => $data,
                'backgroundColor' => $background,
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function topLibros(\CodeIgniter\Database\BaseConnection $db): array
    {
        $filas = $db->query(
            'SELECT l.titulo, COUNT(dp.id) AS total
             FROM detalle_prestamo dp
             INNER JOIN ejemplares e ON e.id = dp.id_ejemplar
             INNER JOIN libros l ON l.id = e.id_libro
             GROUP BY l.id, l.titulo
             ORDER BY total DESC, l.titulo ASC
             LIMIT 5'
        )->getResultArray();

        $labels = [];
        $data = [];
        foreach ($filas as $fila) {
            $labels[] = (string) $fila['titulo'];
            $data[] = (int) $fila['total'];
        }

        return [
            'labels'   => $labels,
            'datasets' => [[
                'label'           => 'Veces prestado',
                'data'            => $data,
                'backgroundColor' => '#0e7490',
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function multasPorEstado(\CodeIgniter\Database\BaseConnection $db): array
    {
        $filas = $db->query(
            "SELECT estado, COALESCE(SUM(monto), 0) AS monto
             FROM multas
             WHERE estado IN ('Pagada', 'Pendiente')
             GROUP BY estado"
        )->getResultArray();
        $montos = ['Pagada' => 0.0, 'Pendiente' => 0.0];
        foreach ($filas as $fila) {
            $montos[(string) $fila['estado']] = round((float) $fila['monto'], 2);
        }

        return [
            'labels'   => ['Pagadas', 'Pendientes'],
            'datasets' => [[
                'label'           => 'Monto (MXN)',
                'data'            => [$montos['Pagada'], $montos['Pendiente']],
                'backgroundColor' => ['#16a34a', '#dc2626'],
            ]],
        ];
    }
}
