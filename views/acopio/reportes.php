<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
$usuarioActual = obtenerUsuarioActual();
if (!esAdministradorAcopio($usuarioActual)) {
    http_response_code(403);
    exit('Solo el administrador puede consultar reportes de todas las sedes.');
}
if (!empty($usuarioActual['must_change_password'])) {
    header('Location: perfil.php');
    exit();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$mensajeMovimientos = (string) ($_SESSION['movimientos_success'] ?? '');
unset($_SESSION['movimientos_success']);

$directorioDatos = __DIR__ . '/../../data/data_acopio/';
$datos = [];
foreach (['sedes', 'insumos', 'inventario_detalle', 'solicitudes', 'movimientos'] as $archivo) {
    $ruta = $directorioDatos . $archivo . '.json';
    $contenido = is_readable($ruta) ? file_get_contents($ruta) : false;
    $registros = $contenido !== false ? json_decode($contenido, true) : null;
    if (!is_array($registros) || json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(500);
        exit('No fue posible cargar ' . htmlspecialchars($archivo, ENT_QUOTES, 'UTF-8') . '.');
    }
    $datos[$archivo] = array_values(array_filter($registros, 'is_array'));
}
try {
    $usuarios = leerUsuariosAcopio();
} catch (RuntimeException $error) {
    http_response_code(500);
    exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}

$escape = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
$normalizar = static fn (string $valor): string => function_exists('mb_strtolower')
    ? mb_strtolower(trim($valor), 'UTF-8')
    : strtolower(trim($valor));
$categorias = [0 => 'Higiene', 1 => 'Medicina', 2 => 'Alimento', 3 => 'Otro'];
$reportes = [
    'inventario_sede' => 'Inventario por sede',
    'inventario_estado' => 'Inventario por localización',
    'consolidado' => 'Inventario consolidado',
    'usuarios' => 'Usuarios registrados por sede',
    'stock_bajo' => 'Insumos en o por debajo del stock mínimo',
    'solicitudes_totales' => 'Solicitudes totales entre sedes',
    'movimientos' => 'Movimientos de bienes por usuario',
];
$tipoReporte = (string) ($_GET['reporte'] ?? 'inventario_sede');
if (!isset($reportes[$tipoReporte])) {
    $tipoReporte = 'inventario_sede';
}

$sedes = $datos['sedes'];
usort($sedes, static function (array $a, array $b): int {
    $estadoOrden = strnatcasecmp((string) ($a['estado'] ?? ''), (string) ($b['estado'] ?? ''));
    return $estadoOrden !== 0
        ? $estadoOrden
        : strnatcasecmp((string) ($a['nombre'] ?? ''), (string) ($b['nombre'] ?? ''));
});
$sedesPorId = [];
foreach ($sedes as $sede) {
    $sedesPorId[(int) ($sede['id'] ?? 0)] = $sede;
}
$stockPorInsumo = [];
foreach ($datos['inventario_detalle'] as $registro) {
    if (isset($registro['sedeid'], $registro['insumoid'])) {
        $stockPorInsumo[(int) $registro['sedeid'] . ':' . (int) $registro['insumoid']] = $registro;
    }
}
$insumosPorSede = [];
$insumosPorId = [];
$inventarioConsolidado = [];
$insumosStockBajo = [];
foreach ($datos['insumos'] as $insumo) {
    $sedeId = (int) ($insumo['id_sede'] ?? 0);
    $insumoId = (int) ($insumo['id'] ?? 0);
    $stock = $stockPorInsumo[$sedeId . ':' . $insumoId] ?? [];
    $insumo['stock_actual'] = max(0, (int) ($stock['stocka'] ?? 0));
    $insumo['stock_minimo'] = max(0, (int) ($stock['stockm'] ?? 0));
    $insumosPorSede[$sedeId][] = $insumo;
    $insumosPorId[$insumoId] = $insumo;

    $claveConsolidado = json_encode([
        $normalizar((string) ($insumo['nombre'] ?? 'Insumo')),
        (int) ($insumo['categoriaid'] ?? -1),
        $normalizar((string) ($insumo['unidad_medida'] ?? '')),
    ]);
    if (!isset($inventarioConsolidado[$claveConsolidado])) {
        $inventarioConsolidado[$claveConsolidado] = [
            'nombre' => (string) ($insumo['nombre'] ?? 'Insumo'),
            'categoria' => $categorias[(int) ($insumo['categoriaid'] ?? -1)] ?? 'Sin categoría',
            'unidad' => (string) ($insumo['unidad_medida'] ?? ''),
            'stock_actual' => 0,
            'stock_minimo' => 0,
            'sedes' => [],
        ];
    }
    $inventarioConsolidado[$claveConsolidado]['stock_actual'] += $insumo['stock_actual'];
    $inventarioConsolidado[$claveConsolidado]['stock_minimo'] += $insumo['stock_minimo'];
    if (isset($sedesPorId[$sedeId])) {
        $inventarioConsolidado[$claveConsolidado]['sedes'][$sedeId] = (string) ($sedesPorId[$sedeId]['nombre'] ?? 'Sede');
    }
    if ($insumo['stock_actual'] <= $insumo['stock_minimo']) {
        $insumosStockBajo[] = $insumo + ['sede_nombre' => (string) ($sedesPorId[$sedeId]['nombre'] ?? 'Sede sin identificar')];
    }
}
foreach ($inventarioConsolidado as &$filaConsolidada) {
    $filaConsolidada['sedes'] = array_values($filaConsolidada['sedes']);
}
unset($filaConsolidada);
usort($insumosStockBajo, static fn (array $a, array $b): int =>
    strnatcasecmp((string) ($a['sede_nombre'] ?? ''), (string) ($b['sede_nombre'] ?? ''))
);

$usuariosPorSede = [];
$usuariosSinSede = [];
$usuariosPorId = [];
foreach ($usuarios as $usuario) {
    if (isset($usuario['id'])) {
        $usuariosPorId[(string) $usuario['id']] = $usuario;
    }
    if (!isset($usuario['sede_id']) || !isset($sedesPorId[(int) $usuario['sede_id']])) {
        $usuariosSinSede[] = $usuario;
        continue;
    }
    $usuariosPorSede[(int) $usuario['sede_id']][] = $usuario;
}

$movimientosReporte = [];
foreach ($datos['movimientos'] as $movimiento) {
    $tipoMovimiento = strtolower(trim((string) ($movimiento['tipo'] ?? '')));
    $solicitudId = isset($movimiento['solicitud_id']) && (int) $movimiento['solicitud_id'] > 0
        ? (int) $movimiento['solicitud_id']
        : null;
    $trasladoId = isset($movimiento['traslado_id']) && (int) $movimiento['traslado_id'] > 0
        ? (int) $movimiento['traslado_id']
        : null;
    $esTraslado = $solicitudId !== null || $trasladoId !== null;
    if ($tipoMovimiento === 'entrada') {
        $etiquetaMovimiento = $esTraslado ? 'Traslado · Entrada' : 'Incremento · Entrada';
    } elseif ($tipoMovimiento === 'salida') {
        $etiquetaMovimiento = $esTraslado ? 'Traslado · Salida' : 'Decremento · Salida';
    } else {
        $etiquetaMovimiento = 'Movimiento';
    }
    $insumoId = (int) ($movimiento['insumoid'] ?? 0);
    $insumo = $insumosPorId[$insumoId] ?? [];
    $usuarioId = (string) ($movimiento['user_id'] ?? '');
    $origenId = (int) ($movimiento['origen'] ?? 0);
    $destinoId = (int) ($movimiento['destino_sede'] ?? 0);
    $movimientosReporte[] = [
        'id' => (int) ($movimiento['id'] ?? 0),
        'fecha' => (string) ($movimiento['fecha'] ?? ''),
        'usuario' => (string) ($usuariosPorId[$usuarioId]['name'] ?? 'Usuario no identificado'),
        'tipo' => $etiquetaMovimiento,
        'insumo' => (string) ($insumo['nombre'] ?? ('Insumo #' . $insumoId)),
        'unidad' => (string) ($insumo['unidad_medida'] ?? ''),
        'cantidad' => max(0, (int) ($movimiento['cantidad'] ?? 0)),
        'origen' => $origenId > 0 ? (string) ($sedesPorId[$origenId]['nombre'] ?? 'Sede no identificada') : 'Inventario general',
        'destino' => $destinoId > 0 ? (string) ($sedesPorId[$destinoId]['nombre'] ?? 'Sede no identificada') : 'Inventario general',
        'referencia' => $solicitudId !== null
            ? 'Solicitud #' . $solicitudId
            : ($trasladoId !== null ? 'Traslado #' . $trasladoId : '—'),
    ];
}
usort($movimientosReporte, static function (array $a, array $b): int {
    $fechaOrden = strnatcasecmp($b['fecha'], $a['fecha']);
    return $fechaOrden !== 0 ? $fechaOrden : $b['id'] <=> $a['id'];
});

$estadoSeleccionado = trim((string) ($_GET['estado'] ?? ''));
$estados = [];
foreach ($sedes as $sede) {
    $estado = trim((string) ($sede['estado'] ?? '')) ?: 'Estado no especificado';
    $estados[$estado] = $estado;
}
uksort($estados, 'strnatcasecmp');
if ($estadoSeleccionado !== '' && !isset($estados[$estadoSeleccionado])) {
    http_response_code(400);
    exit('La localización seleccionada no es válida.');
}
$sedesPorEstado = [];
foreach ($sedes as $sede) {
    $estado = trim((string) ($sede['estado'] ?? '')) ?: 'Estado no especificado';
    if ($estadoSeleccionado !== '' && $estado !== $estadoSeleccionado) {
        continue;
    }
    $sedesPorEstado[$estado][] = $sede;
}
$cantidadInsumosFiltrados = 0;
foreach ($sedesPorEstado as $sedesEstado) {
    foreach ($sedesEstado as $sede) {
        $cantidadInsumosFiltrados += count($insumosPorSede[(int) ($sede['id'] ?? 0)] ?? []);
    }
}

$cantidadInsumos = count($datos['insumos']);
$cantidadStockBajo = count($insumosStockBajo);
$fechaReporte = date('d/m/Y H:i');
$tituloReporte = $reportes[$tipoReporte];

$solicitudesPendientes = array_values(array_filter(
    $datos['solicitudes'],
    static fn (array $solicitud): bool => strtolower(trim((string) ($solicitud['estado'] ?? 'pendiente'))) === 'pendiente'
));
usort($solicitudesPendientes, static fn (array $a, array $b): int =>
    strnatcasecmp((string) ($b['fecha'] ?? ''), (string) ($a['fecha'] ?? ''))
);
$solicitudesPorEstado = ['pendiente' => 0, 'aprobada' => 0, 'rechazada' => 0];
foreach ($datos['solicitudes'] as $solicitud) {
    $estadoSolicitud = strtolower(trim((string) ($solicitud['estado'] ?? 'pendiente')));
    $solicitudesPorEstado[$estadoSolicitud] = ($solicitudesPorEstado[$estadoSolicitud] ?? 0) + 1;
}
$solicitudesReporte = $datos['solicitudes'];
usort($solicitudesReporte, static function (array $a, array $b): int {
    $fechaOrden = strnatcasecmp((string) ($b['fecha'] ?? ''), (string) ($a['fecha'] ?? ''));
    return $fechaOrden !== 0
        ? $fechaOrden
        : (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0);
});

$totalesPorSede = [];
$totalesPorEstado = [];
$inventarioPorEstadoEInsumo = [];
foreach ($sedes as $sede) {
    $sedeId = (int) ($sede['id'] ?? 0);
    $estado = trim((string) ($sede['estado'] ?? '')) ?: 'Estado no especificado';
    $totalesPorSede[$sedeId] = [
        'label' => (string) ($sede['nombre'] ?? 'Sede sin nombre'),
        'stock' => 0,
    ];
    $totalesPorEstado[$estado] ??= 0;
}
foreach ($datos['insumos'] as $insumo) {
    $sedeId = (int) ($insumo['id_sede'] ?? 0);
    $sede = $sedesPorId[$sedeId] ?? [];
    $estado = trim((string) ($sede['estado'] ?? '')) ?: 'Estado no especificado';
    $insumoId = (int) ($insumo['id'] ?? 0);
    $stockActual = (int) ($stockPorInsumo[$sedeId . ':' . $insumoId]['stocka'] ?? 0);
    $nombreInsumo = (string) ($insumo['nombre'] ?? 'Insumo sin nombre');
    $unidad = trim((string) ($insumo['unidad_medida'] ?? ''));
    $etiquetaInsumo = $nombreInsumo . ($unidad !== '' ? ' (' . $unidad . ')' : '');
    if (isset($totalesPorSede[$sedeId])) {
        $totalesPorSede[$sedeId]['stock'] += $stockActual;
    }
    $totalesPorEstado[$estado] = ($totalesPorEstado[$estado] ?? 0) + $stockActual;
    $claveEstadoInsumo = $estado . '|' . $etiquetaInsumo;
    $inventarioPorEstadoEInsumo[$claveEstadoInsumo] ??= ['label' => $estado . ' · ' . $etiquetaInsumo, 'stock' => 0];
    $inventarioPorEstadoEInsumo[$claveEstadoInsumo]['stock'] += $stockActual;
}

$chartPie = ['labels' => [], 'values' => []];
$chartColors = ['#75845f', '#c17b62', '#668c8a', '#d1a85b', '#8e789d', '#6680a0', '#b87583', '#789b79', '#ba8b52', '#7b8b94', '#9b9b67', '#a16f55'];
$colorPorSede = [];
$colorPorEstado = [];
foreach (array_values($estados) as $indice => $estado) {
    $colorPorEstado[$estado] = $chartColors[$indice % count($chartColors)];
}
foreach ($sedes as $indice => $sede) {
    $colorPorSede[(int) ($sede['id'] ?? 0)] = $chartColors[$indice % count($chartColors)];
}
$chartPieColors = [];
$chartBars = ['labels' => [], 'values' => []];
$chartBarMinimums = [];
$chartScope = '';
$chartPieTitle = 'Distribución de existencias';
$chartBarTitle = 'Existencias por insumo';
if ($tipoReporte === 'inventario_sede') {
    $chartScope = 'Existencias totales por sede y por insumo';
    $chartPieTitle = 'Existencias por sede';
    foreach ($totalesPorSede as $sedeId => $totalSede) {
        $chartPie['labels'][] = $totalSede['label'];
        $chartPie['values'][] = $totalSede['stock'];
        $chartPieColors[] = $colorPorSede[$sedeId] ?? $chartColors[count($chartPieColors) % count($chartColors)];
    }
    foreach ($datos['insumos'] as $insumo) {
        $sedeId = (int) ($insumo['id_sede'] ?? 0);
        $sede = $sedesPorId[$sedeId] ?? [];
        $unidad = trim((string) ($insumo['unidad_medida'] ?? ''));
        $etiqueta = (string) ($insumo['nombre'] ?? 'Insumo sin nombre');
        if ($unidad !== '') {
            $etiqueta .= ' (' . $unidad . ')';
        }
        $chartBars['labels'][] = (string) ($sede['nombre'] ?? 'Sede sin identificar') . ' · ' . $etiqueta;
        $chartBars['values'][] = (int) ($stockPorInsumo[$sedeId . ':' . (int) ($insumo['id'] ?? 0)]['stocka'] ?? 0);
    }
} elseif ($tipoReporte === 'inventario_estado') {
    $chartScope = $estadoSeleccionado !== ''
        ? 'Existencias por sede e insumo en ' . $estadoSeleccionado
        : 'Existencias totales por estado e insumo';
    if ($estadoSeleccionado !== '') {
        $chartPieTitle = 'Existencias por sede';
        foreach ($sedesPorEstado[$estadoSeleccionado] ?? [] as $sede) {
            $sedeId = (int) ($sede['id'] ?? 0);
            $chartPie['labels'][] = (string) ($sede['nombre'] ?? 'Sede sin nombre');
            $chartPie['values'][] = $totalesPorSede[$sedeId]['stock'] ?? 0;
            $chartPieColors[] = $colorPorSede[$sedeId] ?? $chartColors[count($chartPieColors) % count($chartColors)];
            foreach ($insumosPorSede[$sedeId] ?? [] as $insumo) {
                $unidad = trim((string) ($insumo['unidad_medida'] ?? ''));
                $etiqueta = (string) ($insumo['nombre'] ?? 'Insumo sin nombre');
                if ($unidad !== '') {
                    $etiqueta .= ' (' . $unidad . ')';
                }
                $chartBars['labels'][] = (string) ($sede['nombre'] ?? 'Sede sin nombre') . ' · ' . $etiqueta;
                $chartBars['values'][] = (int) ($insumo['stock_actual'] ?? 0);
            }
        }
    } else {
        $chartPieTitle = 'Existencias por estado';
        foreach ($totalesPorEstado as $estado => $total) {
            $chartPie['labels'][] = $estado;
            $chartPie['values'][] = $total;
            $chartPieColors[] = $colorPorEstado[$estado] ?? $chartColors[count($chartPieColors) % count($chartColors)];
        }
        foreach ($inventarioPorEstadoEInsumo as $fila) {
            $chartBars['labels'][] = $fila['label'];
            $chartBars['values'][] = $fila['stock'];
        }
    }
} elseif ($tipoReporte === 'consolidado') {
    $chartScope = 'Inventario total por categoría y por insumo';
    $chartPieTitle = 'Existencias por categoría';
    $totalesPorCategoria = [];
    foreach ($inventarioConsolidado as $fila) {
        $categoria = (string) $fila['categoria'];
        $totalesPorCategoria[$categoria] = ($totalesPorCategoria[$categoria] ?? 0) + (int) $fila['stock_actual'];
        $chartBars['labels'][] = $fila['nombre'] . (trim((string) $fila['unidad']) !== '' ? ' (' . $fila['unidad'] . ')' : '');
        $chartBars['values'][] = (int) $fila['stock_actual'];
    }
    foreach ($totalesPorCategoria as $categoria => $total) {
        $chartPie['labels'][] = $categoria;
        $chartPie['values'][] = $total;
    }
} elseif ($tipoReporte === 'stock_bajo') {
    $chartScope = 'Existencias y mínimos de los insumos en o por debajo del umbral';
    $chartPieTitle = 'Déficit acumulado por sede';
    $chartBarTitle = 'Existencias frente al mínimo';
    $deficitPorSede = [];
    foreach ($insumosStockBajo as $insumo) {
        $sedeId = (int) ($insumo['id_sede'] ?? 0);
        $sede = $sedesPorId[$sedeId] ?? [];
        $nombreSede = (string) ($sede['nombre'] ?? 'Sede sin identificar');
        $deficitPorSede[$sedeId] = ($deficitPorSede[$sedeId] ?? 0)
            + (int) $insumo['stock_minimo'] - (int) $insumo['stock_actual'];
        $unidad = trim((string) ($insumo['unidad_medida'] ?? ''));
        $etiqueta = (string) ($insumo['nombre'] ?? 'Insumo sin nombre');
        if ($unidad !== '') {
            $etiqueta .= ' (' . $unidad . ')';
        }
        $chartBars['labels'][] = $nombreSede . ' · ' . $etiqueta;
        $chartBars['values'][] = (int) $insumo['stock_actual'];
        $chartBarMinimums[] = (int) $insumo['stock_minimo'];
    }
    foreach ($deficitPorSede as $sedeId => $deficit) {
        $chartPie['labels'][] = (string) ($sedesPorId[$sedeId]['nombre'] ?? 'Sede sin identificar');
        $chartPie['values'][] = $deficit;
        $chartPieColors[] = $colorPorSede[$sedeId] ?? $chartColors[count($chartPieColors) % count($chartColors)];
    }
}
$chartCount = count($chartBars['labels']);
$chartBarHeight = min(1200, max(320, $chartCount * 40));
$chartJsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Consulta e imprime reportes de inventario, solicitudes, sedes y usuarios de la red de acopio.">
    <title><?= $escape($tituloReporte) ?> | Reportes de Acopio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body id="bodyacopio" class="acopio-management-page acopio-reports-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <header class="page-header">
        <div class="container">
            <p class="acopio-dashboard-eyebrow">Centro de control</p>
            <h1>Reportes de acopio</h1>
            <p class="subtitle">Consulta la capacidad de respuesta de la red y prepara informes listos para imprimir.</p>
        </div>
    </header>
    <main class="container py-4">
        <section class="acopio-report-controls" aria-labelledby="report-controls-title">
            <div>
                <p class="acopio-dashboard-eyebrow mb-1">INFORMES DE LA RED</p>
                <h2 id="report-controls-title">Elige un reporte</h2>
                <p class="mb-0">La vista previa se genera con los datos registrados actualmente.</p>
            </div>
            <form method="get" class="acopio-report-filter-form">
                <label for="reporte" class="form-label">Tipo de reporte</label>
                <select class="form-select" name="reporte" id="reporte">
                    <?php foreach ($reportes as $clave => $nombre): ?>
                        <option value="<?= $escape($clave) ?>" <?= $tipoReporte === $clave ? 'selected' : '' ?>><?= $escape($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($tipoReporte === 'inventario_estado'): ?>
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" name="estado" id="estado">
                        <option value="">Todos los estados</option>
                        <?php foreach ($estados as $estado): ?>
                            <option value="<?= $escape($estado) ?>" <?= $estadoSeleccionado === $estado ? 'selected' : '' ?>><?= $escape($estado) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <div class="acopio-report-actions">
                    <button class="btn acopio-primary-button" type="submit">Ver reporte</button>
                    <button class="btn acopio-report-print-button" type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
                </div>
            </form>
        </section>

        <article class="acopio-report-sheet" aria-labelledby="report-title">
            <?php if ($mensajeMovimientos !== ''): ?>
                <p class="alert alert-success" role="status"><?= $escape($mensajeMovimientos) ?></p>
            <?php endif; ?>
            <header class="acopio-report-heading">
                <div>
                    <p class="acopio-report-kicker">GRUPO IEH · RED DE CENTROS DE ACOPIO</p>
                    <h2 id="report-title"><?= $escape($tituloReporte) ?></h2>
                    <p>Generado el <?= $escape($fechaReporte) ?></p>
                </div>
                <img class="acopio-report-brand" src="../../public/Imagenes_grupales/remii-logo.png" alt="Logo de Remy, Grupo IEH">
            </header>

            <?php if ($chartScope !== ''): ?>
                <section class="acopio-report-charts" aria-labelledby="report-charts-title">
                    <div class="acopio-report-section-heading">
                        <div>
                            <h3 id="report-charts-title">Resumen visual del inventario</h3>
                            <p><?= $escape($chartScope) ?></p>
                        </div>
                    </div>
                    <?php if ($chartCount === 0): ?>
                        <p class="acopio-report-empty">No hay insumos para graficar en este reporte.</p>
                    <?php else: ?>
                        <div class="acopio-report-chart-grid">
                            <section class="acopio-report-chart-card" aria-labelledby="report-pie-title">
                                <h4 id="report-pie-title"><?= $escape($chartPieTitle) ?></h4>
                                <div class="acopio-report-doughnut-wrap">
                                    <canvas id="inventoryPieChart" role="img" aria-label="Gráfica circular de inventario: <?= $escape($chartScope) ?>"></canvas>
                                </div>
                                <ul class="acopio-chart-data-list">
                                    <?php foreach ($chartPie['labels'] as $indice => $etiqueta): ?>
                                        <li><span><?= $escape($etiqueta) ?></span><strong><?= number_format((int) $chartPie['values'][$indice], 0, ',', '.') ?></strong></li>
                                    <?php endforeach; ?>
                                </ul>
                            </section>
                            <section class="acopio-report-chart-card" aria-labelledby="report-bars-title">
                                <h4 id="report-bars-title"><?= $escape($chartBarTitle) ?></h4>
                                <div class="acopio-report-bars-wrap" style="height: <?= $chartBarHeight ?>px">
                                    <canvas id="inventoryBarChart" role="img" aria-label="Gráfica de barras con existencias por insumo: <?= $escape($chartScope) ?>"></canvas>
                                </div>
                                <ul class="acopio-chart-data-list">
                                    <?php foreach ($chartBars['labels'] as $indice => $etiqueta): ?>
                                        <li>
                                            <span><?= $escape($etiqueta) ?></span>
                                            <strong>
                                                <?= number_format((int) $chartBars['values'][$indice], 0, ',', '.') ?>
                                                <?php if (isset($chartBarMinimums[$indice])): ?> · mín. <?= number_format($chartBarMinimums[$indice], 0, ',', '.') ?><?php endif; ?>
                                            </strong>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </section>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="acopio-pending-requests" aria-labelledby="pending-requests-title">
                <div class="acopio-pending-heading">
                    <div>
                        <p class="acopio-pending-kicker">ATENCIÓN REQUERIDA</p>
                        <h3 id="pending-requests-title">Solicitudes pendientes</h3>
                    </div>
                    <span><?= count($solicitudesPendientes) ?> <?= count($solicitudesPendientes) === 1 ? 'pendiente' : 'pendientes' ?></span>
                </div>
                <?php if ($solicitudesPendientes === []): ?>
                    <p class="acopio-pending-empty">No hay solicitudes pendientes en este momento.</p>
                <?php else: ?>
                    <div class="acopio-pending-list">
                        <?php foreach ($solicitudesPendientes as $solicitud): ?>
                            <?php
                            $origenId = (int) ($solicitud['origen_sede_id'] ?? 0);
                            $destinoId = (int) ($solicitud['destino_sede_id'] ?? 0);
                            ?>
                            <article class="acopio-pending-item">
                                <span class="acopio-pending-indicator" aria-hidden="true"></span>
                                <div class="acopio-pending-content">
                                    <div class="acopio-pending-title-row">
                                        <h4><?= $escape((string) ($solicitud['nombre_insumo'] ?? 'Insumo sin nombre')) ?> <span>× <?= number_format(max(0, (int) ($solicitud['cantidad'] ?? 0)), 0, ',', '.') ?></span></h4>
                                        <time><?= $escape((string) ($solicitud['fecha'] ?? 'Fecha no disponible')) ?></time>
                                    </div>
                                    <p><?= $escape((string) ($sedesPorId[$origenId]['nombre'] ?? 'Sede sin identificar')) ?> solicita a <?= $escape((string) ($sedesPorId[$destinoId]['nombre'] ?? 'Sede sin identificar')) ?></p>
                                    <?php if (!empty($solicitud['descripcion'])): ?><small><?= $escape((string) $solicitud['descripcion']) ?></small><?php endif; ?>
                                    <small>Solicitante: <?= $escape((string) ($solicitud['solicitante_nombre'] ?? 'No especificado')) ?></small>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($tipoReporte === 'solicitudes_totales'): ?>
                <p class="acopio-report-summary">
                    <?= count($solicitudesReporte) ?> solicitudes registradas ·
                    <?= $solicitudesPorEstado['pendiente'] ?? 0 ?> pendientes ·
                    <?= $solicitudesPorEstado['aprobada'] ?? 0 ?> aprobadas ·
                    <?= $solicitudesPorEstado['rechazada'] ?? 0 ?> rechazadas
                </p>
                <div class="table-responsive">
                    <table class="table table-sm acopio-report-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Solicitante</th>
                                <th>Sede solicitante</th>
                                <th>Sede proveedora</th>
                                <th>Insumo</th>
                                <th>Cantidad</th>
                                <th>Estado</th>
                                <th>Respondida el</th>
                                <th>Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($solicitudesReporte as $solicitud): ?>
                                <?php
                                $origenId = (int) ($solicitud['origen_sede_id'] ?? 0);
                                $destinoId = (int) ($solicitud['destino_sede_id'] ?? 0);
                                $estadoSolicitud = strtolower(trim((string) ($solicitud['estado'] ?? 'pendiente')));
                                ?>
                                <tr>
                                    <td><?= $escape((string) ($solicitud['fecha'] ?? 'Sin fecha')) ?></td>
                                    <td><?= $escape((string) ($solicitud['solicitante_nombre'] ?? 'No especificado')) ?></td>
                                    <td><?= $escape((string) ($sedesPorId[$origenId]['nombre'] ?? 'Sede no identificada')) ?></td>
                                    <td><?= $escape((string) ($sedesPorId[$destinoId]['nombre'] ?? 'Sede no identificada')) ?></td>
                                    <th><?= $escape((string) ($solicitud['nombre_insumo'] ?? 'Insumo sin nombre')) ?></th>
                                    <td><?= number_format(max(0, (int) ($solicitud['cantidad'] ?? 0)), 0, ',', '.') ?></td>
                                    <td><?= $escape(ucfirst($estadoSolicitud)) ?></td>
                                    <td><?= $escape((string) ($solicitud['respondida_en'] ?? '—')) ?></td>
                                    <td><?= $escape((string) ($solicitud['descripcion'] ?? '—')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($solicitudesReporte === []): ?>
                                <tr><td colspan="9">No hay solicitudes registradas.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($tipoReporte === 'inventario_sede'): ?>
                <p class="acopio-report-summary"><?= count($sedes) ?> sedes · <?= $cantidadInsumos ?> registros de insumos</p>
                <?php if ($sedes === []): ?>
                    <p class="acopio-report-empty">No hay sedes registradas.</p>
                <?php endif; ?>
                <?php foreach ($sedes as $sede): ?>
                    <?php $sedeId = (int) ($sede['id'] ?? 0); $listaInsumos = $insumosPorSede[$sedeId] ?? []; ?>
                    <section class="acopio-report-section">
                        <div class="acopio-report-section-heading acopio-report-site-color" style="--acopio-site-chart-color: <?= $escape($colorPorSede[$sedeId] ?? $chartColors[0]) ?>">
                            <div>
                                <h3><?= $escape((string) ($sede['nombre'] ?? 'Sede sin nombre')) ?></h3>
                                <p><?= $escape(trim((string) ($sede['ubicacion'] ?? 'Ubicación no especificada') . ' · ' . (string) ($sede['estado'] ?? 'Estado no especificado'))) ?></p>
                            </div>
                            <span><?= count($listaInsumos) ?> insumos</span>
                        </div>
                        <?php if ($listaInsumos === []): ?>
                            <p class="acopio-report-empty">Esta sede no tiene insumos registrados.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm acopio-report-table">
                                    <thead><tr><th>Insumo</th><th>Categoría</th><th>Unidad</th><th>Stock actual</th><th>Stock mínimo</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($listaInsumos as $insumo): ?>
                                            <tr>
                                                <th><?= $escape((string) ($insumo['nombre'] ?? 'Insumo')) ?></th>
                                                <td><?= $escape($categorias[(int) ($insumo['categoriaid'] ?? -1)] ?? 'Sin categoría') ?></td>
                                                <td><?= $escape((string) ($insumo['unidad_medida'] ?? '')) ?></td>
                                                <td class="<?= $insumo['stock_actual'] <= $insumo['stock_minimo'] ? 'acopio-stock-alert' : '' ?>" <?= $insumo['stock_actual'] <= $insumo['stock_minimo'] ? 'title="En o por debajo del stock mínimo"' : '' ?>><?= number_format($insumo['stock_actual'], 0, ',', '.') ?></td>
                                                <td><?= number_format($insumo['stock_minimo'], 0, ',', '.') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            <?php elseif ($tipoReporte === 'inventario_estado'): ?>
                <p class="acopio-report-summary"><?= $estadoSeleccionado !== '' ? 'Localización: ' . $escape($estadoSeleccionado) : count($estados) . ' estados' ?> · <?= $cantidadInsumosFiltrados ?> registros de insumos</p>
                <?php if ($sedesPorEstado === []): ?>
                    <p class="acopio-report-empty">No hay sedes para la localización seleccionada.</p>
                <?php endif; ?>
                <?php foreach ($sedesPorEstado as $estado => $sedesEstado): ?>
                    <section class="acopio-report-section">
                        <?php $colorEstado = $colorPorEstado[$estado] ?? $chartColors[0]; ?>
                        <div class="acopio-report-section-heading acopio-report-site-color" style="--acopio-site-chart-color: <?= $escape($colorEstado) ?>"><h3><?= $escape($estado) ?></h3><span><?= count($sedesEstado) ?> sedes</span></div>
                        <?php foreach ($sedesEstado as $sede): ?>
                            <?php $sedeId = (int) ($sede['id'] ?? 0); $listaInsumos = $insumosPorSede[$sedeId] ?? []; ?>
                            <?php $colorSedeReporte = $estadoSeleccionado === '' ? $colorEstado : ($colorPorSede[$sedeId] ?? $chartColors[0]); ?>
                            <h4 class="acopio-report-site-name acopio-report-site-color" style="--acopio-site-chart-color: <?= $escape($colorSedeReporte) ?>"><?= $escape((string) ($sede['nombre'] ?? 'Sede sin nombre')) ?> <span>· <?= $escape((string) ($sede['ubicacion'] ?? 'Ubicación no especificada')) ?></span></h4>
                            <?php if ($listaInsumos === []): ?>
                                <p class="acopio-report-empty">Sin insumos registrados.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm acopio-report-table">
                                        <thead><tr><th>Insumo</th><th>Categoría</th><th>Unidad</th><th>Stock actual</th><th>Stock mínimo</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($listaInsumos as $insumo): ?>
                                                <tr>
                                                    <th><?= $escape((string) ($insumo['nombre'] ?? 'Insumo')) ?></th>
                                                    <td><?= $escape($categorias[(int) ($insumo['categoriaid'] ?? -1)] ?? 'Sin categoría') ?></td>
                                                    <td><?= $escape((string) ($insumo['unidad_medida'] ?? '')) ?></td>
                                                    <td class="<?= $insumo['stock_actual'] <= $insumo['stock_minimo'] ? 'acopio-stock-alert' : '' ?>" <?= $insumo['stock_actual'] <= $insumo['stock_minimo'] ? 'title="En o por debajo del stock mínimo"' : '' ?>><?= number_format($insumo['stock_actual'], 0, ',', '.') ?></td>
                                                    <td><?= number_format($insumo['stock_minimo'], 0, ',', '.') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            <?php elseif ($tipoReporte === 'consolidado'): ?>
                <p class="acopio-report-summary"><?= count($inventarioConsolidado) ?> tipos de insumo en <?= count($sedes) ?> sedes. Se agrupan los registros con el mismo nombre, categoría y unidad.</p>
                <div class="table-responsive">
                    <table class="table table-sm acopio-report-table">
                        <thead><tr><th>Insumo</th><th>Categoría</th><th>Unidad</th><th>Disponible</th><th>Stock mínimo acumulado</th><th>Sedes con registro</th></tr></thead>
                        <tbody>
                            <?php foreach ($inventarioConsolidado as $fila): ?>
                                <tr>
                                    <th><?= $escape($fila['nombre']) ?></th>
                                    <td><?= $escape($fila['categoria']) ?></td>
                                    <td><?= $escape($fila['unidad']) ?></td>
                                    <td class="<?= $fila['stock_actual'] <= $fila['stock_minimo'] ? 'acopio-stock-alert' : '' ?>" <?= $fila['stock_actual'] <= $fila['stock_minimo'] ? 'title="En o por debajo del stock mínimo"' : '' ?>><?= number_format($fila['stock_actual'], 0, ',', '.') ?></td>
                                    <td><?= number_format($fila['stock_minimo'], 0, ',', '.') ?></td>
                                    <td><?= $escape(implode(', ', $fila['sedes']) ?: 'Sin sede') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($inventarioConsolidado === []): ?><tr><td colspan="6">No hay insumos registrados.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($tipoReporte === 'usuarios'): ?>
                <p class="acopio-report-summary"><?= count($usuarios) ?> usuarios registrados · <?= count($sedes) ?> sedes</p>
                <?php foreach ($sedes as $sede): ?>
                    <?php $sedeId = (int) ($sede['id'] ?? 0); $listaUsuarios = $usuariosPorSede[$sedeId] ?? []; ?>
                    <section class="acopio-report-section">
                        <div class="acopio-report-section-heading acopio-report-site-color" style="--acopio-site-chart-color: <?= $escape($colorPorSede[$sedeId] ?? $chartColors[0]) ?>">
                            <div>
                                <h3><?= $escape((string) ($sede['nombre'] ?? 'Sede sin nombre')) ?></h3>
                                <p><?= $escape(trim((string) ($sede['ubicacion'] ?? 'Ubicación no especificada') . ' · ' . (string) ($sede['estado'] ?? 'Estado no especificado'))) ?></p>
                            </div>
                            <span><?= count($listaUsuarios) ?> personas</span>
                        </div>
                        <?php if ($listaUsuarios === []): ?>
                            <p class="acopio-report-empty">No hay usuarios asignados a esta sede.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm acopio-report-table">
                                    <thead><tr><th>Nombre</th><th>Rol</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($listaUsuarios as $usuario): ?>
                                            <tr><th><?= $escape((string) ($usuario['name'] ?? 'Usuario sin nombre')) ?></th><td><?= $escape((string) ($usuario['role'] ?? 'Usuario')) ?></td></tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
                <?php if ($usuariosSinSede !== []): ?>
                    <section class="acopio-report-section">
                        <div class="acopio-report-section-heading"><h3>Sin sede asignada</h3><span><?= count($usuariosSinSede) ?> personas</span></div>
                        <div class="table-responsive">
                            <table class="table table-sm acopio-report-table">
                                <thead><tr><th>Nombre</th><th>Rol</th></tr></thead>
                                <tbody>
                                    <?php foreach ($usuariosSinSede as $usuario): ?>
                                        <tr><th><?= $escape((string) ($usuario['name'] ?? 'Usuario sin nombre')) ?></th><td><?= $escape((string) ($usuario['role'] ?? 'Usuario')) ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>
            <?php elseif ($tipoReporte === 'stock_bajo'): ?>
                <p class="acopio-report-summary"><?= $cantidadStockBajo ?> insumos requieren revisión por estar en o por debajo del mínimo.</p>
                <div class="table-responsive">
                    <table class="table table-sm acopio-report-table">
                        <thead><tr><th>Sede</th><th>Localización</th><th>Insumo</th><th>Unidad</th><th>Disponible</th><th>Mínimo</th><th>Déficit</th></tr></thead>
                        <tbody>
                            <?php foreach ($insumosStockBajo as $insumo): ?>
                                <?php $sede = $sedesPorId[(int) ($insumo['id_sede'] ?? 0)] ?? []; ?>
                                <tr>
                                    <th class="acopio-report-site-label acopio-report-site-color" style="--acopio-site-chart-color: <?= $escape($colorPorSede[(int) ($insumo['id_sede'] ?? 0)] ?? $chartColors[0]) ?>"><?= $escape((string) ($insumo['sede_nombre'] ?? 'Sede')) ?></th>
                                    <td><?= $escape(trim((string) ($sede['ubicacion'] ?? '') . ', ' . (string) ($sede['estado'] ?? ''))) ?></td>
                                    <td><?= $escape((string) ($insumo['nombre'] ?? 'Insumo')) ?></td>
                                    <td><?= $escape((string) ($insumo['unidad_medida'] ?? '')) ?></td>
                                    <td class="acopio-stock-alert" title="En o por debajo del stock mínimo"><?= number_format($insumo['stock_actual'], 0, ',', '.') ?></td>
                                    <td><?= number_format($insumo['stock_minimo'], 0, ',', '.') ?></td>
                                    <td><?= number_format($insumo['stock_minimo'] - $insumo['stock_actual'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($insumosStockBajo === []): ?><tr><td colspan="7">No hay insumos en o por debajo del stock mínimo.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="acopio-report-summary"><?= count($movimientosReporte) ?> movimientos registrados en el historial.</p>
                <div class="table-responsive">
                    <table class="table table-sm acopio-report-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Usuario</th>
                                <th>Movimiento</th>
                                <th>Bien</th>
                                <th>Unidad</th>
                                <th>Cantidad</th>
                                <th>Origen</th>
                                <th>Destino</th>
                                <th>Referencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movimientosReporte as $movimiento): ?>
                                <tr>
                                    <td><?= $escape($movimiento['fecha'] !== '' ? $movimiento['fecha'] : 'Sin fecha') ?></td>
                                    <td><?= $escape($movimiento['usuario']) ?></td>
                                    <td><?= $escape($movimiento['tipo']) ?></td>
                                    <th><?= $escape($movimiento['insumo']) ?></th>
                                    <td><?= $escape($movimiento['unidad']) ?></td>
                                    <td><?= number_format($movimiento['cantidad'], 0, ',', '.') ?></td>
                                    <td><?= $escape($movimiento['origen']) ?></td>
                                    <td><?= $escape($movimiento['destino']) ?></td>
                                    <td><?= $escape($movimiento['referencia']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($movimientosReporte === []): ?>
                                <tr><td colspan="9">No hay movimientos registrados.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <form action="../../controller/controller_acopio/limpiar_movimientos.php" method="post" class="acopio-report-clear-form" onsubmit="return confirm('¿Eliminar permanentemente todo el historial de movimientos? Esta acción no se puede deshacer.');">
                    <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="confirmar_limpieza" value="1">
                    <button class="btn acopio-report-clear-button" type="submit" <?= $movimientosReporte === [] ? 'disabled' : '' ?>>Limpiar lista de movimientos</button>
                </form>
            <?php endif; ?>
            <footer class="acopio-report-footer">Grupo IEH · Reporte administrativo de centros de acopio</footer>
        </article>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <?php if ($chartScope !== '' && $chartCount > 0): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
        <script>
            function wrapChartLabel(label, maxCharacters = 24) {
                const words = String(label).split(/\s+/);
                const lines = [];
                let line = '';

                words.forEach((word) => {
                    while (word.length > maxCharacters) {
                        if (line) {
                            lines.push(line);
                            line = '';
                        }
                        lines.push(word.slice(0, maxCharacters));
                        word = word.slice(maxCharacters);
                    }

                    const candidate = line ? `${line} ${word}` : word;
                    if (candidate.length > maxCharacters) {
                        lines.push(line);
                        line = word;
                    } else {
                        line = candidate;
                    }
                });

                if (line) lines.push(line);
                return lines;
            }

            const inventoryCharts = <?= json_encode([
                'pie' => $chartPie,
                'pieColors' => $chartPieColors,
                'bars' => $chartBars,
                'barMinimums' => $chartBarMinimums,
            ], $chartJsonFlags) ?>;
            const chartColors = <?= json_encode($chartColors, $chartJsonFlags) ?>;
            const barsWrap = document.querySelector('.acopio-report-bars-wrap');
            const maxLabelLines = inventoryCharts.bars.labels.reduce(
                (maxLines, label) => Math.max(maxLines, wrapChartLabel(label).length),
                1
            );
            const chartRowHeight = Math.max(40, maxLabelLines * 13 + 14);
            barsWrap.style.height = `${Math.max(320, inventoryCharts.bars.labels.length * chartRowHeight)}px`;

            new Chart(document.getElementById('inventoryPieChart'), {
                type: 'doughnut',
                data: {
                    labels: inventoryCharts.pie.labels,
                    datasets: [{
                        data: inventoryCharts.pie.values,
                        backgroundColor: inventoryCharts.pieColors.length > 0
                            ? inventoryCharts.pieColors
                            : inventoryCharts.pie.labels.map((_, index) => chartColors[index % chartColors.length]),
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: '#343a35', padding: 14, usePointStyle: true } },
                        tooltip: { callbacks: { label: (context) => `${context.label}: ${new Intl.NumberFormat('es').format(context.raw)}` } }
                    }
                }
            });

            new Chart(document.getElementById('inventoryBarChart'), {
                type: 'bar',
                data: {
                    labels: inventoryCharts.bars.labels,
                    datasets: inventoryCharts.barMinimums.length > 0
                        ? [
                            {
                                label: 'Existencias actuales',
                                data: inventoryCharts.bars.values,
                                backgroundColor: inventoryCharts.bars.values.map((_, index) => chartColors[index % chartColors.length]),
                                borderColor: inventoryCharts.bars.values.map((_, index) => chartColors[index % chartColors.length]),
                                borderWidth: 1,
                                borderRadius: 5
                            },
                            {
                                label: 'Stock mínimo',
                                data: inventoryCharts.barMinimums,
                                backgroundColor: '#d8cbb5',
                                borderColor: '#a99a82',
                                borderWidth: 1,
                                borderRadius: 5
                            }
                        ]
                        : [{
                            label: 'Existencias',
                            data: inventoryCharts.bars.values,
                            backgroundColor: inventoryCharts.bars.values.map((_, index) => chartColors[index % chartColors.length]),
                            borderColor: inventoryCharts.bars.values.map((_, index) => chartColors[index % chartColors.length]),
                            borderWidth: 1,
                            borderRadius: 5
                        }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: inventoryCharts.barMinimums.length > 0, labels: { color: '#343a35' } },
                        tooltip: { callbacks: { label: (context) => `Existencias: ${new Intl.NumberFormat('es').format(context.raw)}` } }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0, color: '#69716b' }, grid: { color: '#e5e5dc' } },
                        y: {
                            ticks: {
                                color: '#343a35',
                                autoSkip: false,
                                padding: 6,
                                font: { size: 10 },
                                callback(value) {
                                    return wrapChartLabel(this.getLabelForValue(value));
                                }
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        </script>
    <?php endif; ?>
        <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
    </body>
</html>
