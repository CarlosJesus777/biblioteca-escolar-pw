<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= esc($titulo ?? 'Reporte de Biblioteca Escolar') ?></title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 20px; }
        header { border-bottom: 2px solid #0f3d6e; padding-bottom: 10px; margin-bottom: 16px; }
        header h1 { margin: 0; font-size: 16px; color: #0f3d6e; }
        header p { margin: 4px 0 0; font-size: 10px; color: #475569; }
        .meta { margin-bottom: 12px; font-size: 10px; color: #334155; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #0f3d6e; color: #ffffff; text-align: left; padding: 6px 8px; font-size: 10px; }
        td { border-bottom: 1px solid #cbd5e1; padding: 6px 8px; font-size: 10px; }
        tr:nth-child(even) td { background: #f8fafc; }
        .totales { margin-top: 14px; text-align: right; font-weight: bold; font-size: 11px; }
        footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <header>
        <h1>Sistema de Gestión de Biblioteca Escolar</h1>
        <p><?= esc($titulo ?? 'Reporte institucional') ?></p>
    </header>

    <div class="meta">
        <strong>Fecha de generación:</strong> <?= esc($fechaGeneracion ?? date('d/m/Y H:i')) ?>
        <?php if (! empty($subtitulo)) : ?>
            | <strong>Filtros:</strong> <?= esc($subtitulo) ?>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach (($columnas ?? []) as $col) : ?>
                    <th><?= esc($col) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($filas)) : ?>
                <tr>
                    <td colspan="<?= max(1, count($columnas ?? [])) ?>" style="text-align:center;">
                        Sin registros para los filtros seleccionados.
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($filas as $fila) : ?>
                    <tr>
                        <?php foreach ($fila as $valor) : ?>
                            <td><?= esc((string) $valor) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if (! empty($resumen)) : ?>
        <div class="totales"><?= esc($resumen) ?></div>
    <?php endif; ?>

    <footer>
        Biblioteca Escolar — Documento generado automáticamente desde CodeIgniter 4 (Dompdf)
    </footer>
</body>
</html>
