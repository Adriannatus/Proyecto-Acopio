<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
obtenerUsuarioActual(null, true);

$directorioDatos = __DIR__ . '/../../data/data_acopio/';
$datos = [];
foreach (['sedes', 'insumos', 'inventario_detalle'] as $archivo) {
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
    $usuariosPorSede = contarUsuariosPorSedeAcopio();
} catch (RuntimeException $error) {
    http_response_code(500);
    exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}

$sedesPorEstado = [];
foreach ($datos['sedes'] as $sede) {
    $estado = trim((string) ($sede['estado'] ?? '')) ?: 'Estado no especificado';
    $sedesPorEstado[$estado][] = $sede;
}
uksort($sedesPorEstado, 'strnatcasecmp');
foreach ($sedesPorEstado as &$sedesEstado) {
    usort($sedesEstado, static fn (array $a, array $b): int =>
        strnatcasecmp((string) ($a['nombre'] ?? ''), (string) ($b['nombre'] ?? ''))
    );
}
unset($sedesEstado);

$stockPorInsumo = [];
foreach ($datos['inventario_detalle'] as $registro) {
    if (isset($registro['sedeid'], $registro['insumoid'])) {
        $stockPorInsumo[(int) $registro['sedeid'] . ':' . (int) $registro['insumoid']] = $registro;
    }
}
$escape = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
$categorias = [0 => 'Higiene', 1 => 'Medicina', 2 => 'Alimento', 3 => 'Otro'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sedes por estado e inventario | Acopio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body id="bodyacopio" class="acopio-management-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <header class="page-header">
        <div class="container">
            <p class="acopio-dashboard-eyebrow">Red de atención</p>
            <h1>Sedes por estado</h1>
            <p class="subtitle">Consulta la ubicación de cada sede y las existencias registradas en su inventario.</p>
        </div>
    </header>
    <main class="container py-4 acopio-sites-inventory">
        <?php if ($sedesPorEstado === []): ?>
            <section class="card"><div class="card-body">Todavía no hay sedes registradas.</div></section>
        <?php else: ?>
            <?php $indiceEstado = 0; ?>
            <?php foreach ($sedesPorEstado as $estado => $sedesEstado): ?>
                <section class="acopio-state-group" aria-labelledby="acopio-estado-<?= $indiceEstado ?>">
                    <div class="acopio-state-heading">
                        <h2 id="acopio-estado-<?= $indiceEstado ?>"><?= $escape((string) $estado) ?></h2>
                        <span><?= count($sedesEstado) ?> <?= count($sedesEstado) === 1 ? 'sede' : 'sedes' ?></span>
                    </div>
                    <div class="acopio-state-sites">
                        <?php foreach ($sedesEstado as $sede): ?>
                            <?php
                            $sedeId = (int) ($sede['id'] ?? 0);
                            $insumosSede = array_values(array_filter(
                                $datos['insumos'],
                                static fn (array $insumo): bool => (int) ($insumo['id_sede'] ?? 0) === $sedeId
                            ));
                            usort($insumosSede, static fn (array $a, array $b): int =>
                                strnatcasecmp((string) ($a['nombre'] ?? ''), (string) ($b['nombre'] ?? ''))
                            );
                            ?>
                            <article class="card acopio-state-site">
                                <header class="acopio-state-site-heading">
                                    <div>
                                        <h3><?= $escape((string) ($sede['nombre'] ?? 'Sede sin nombre')) ?></h3>
                                        <p><?= $escape((string) ($sede['ubicacion'] ?? 'Ubicación no especificada')) ?></p>
                                    </div>
                                    <span><?= (int) ($usuariosPorSede[$sedeId] ?? 0) ?> personas registradas</span>
                                </header>
                                <div class="card-body">
                                    <h4>Inventario</h4>
                                    <?php if ($insumosSede === []): ?>
                                        <p class="acopio-dashboard-empty mb-0">Esta sede aún no tiene insumos registrados.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table align-middle acopio-state-inventory-table">
                                                <thead>
                                                    <tr>
                                                        <th scope="col">Insumo</th>
                                                        <th scope="col">Categoría</th>
                                                        <th scope="col">Stock actual</th>
                                                        <th scope="col">Stock mínimo</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($insumosSede as $insumo): ?>
                                                        <?php $stock = $stockPorInsumo[$sedeId . ':' . (int) ($insumo['id'] ?? 0)] ?? []; ?>
                                                        <tr>
                                                            <th scope="row">
                                                                <?= $escape((string) ($insumo['nombre'] ?? 'Insumo')) ?>
                                                                <?php if (!empty($insumo['unidad_medida'])): ?>
                                                                    <small><?= $escape((string) $insumo['unidad_medida']) ?></small>
                                                                <?php endif; ?>
                                                            </th>
                                                            <td><?= $escape($categorias[(int) ($insumo['categoriaid'] ?? -1)] ?? 'Sin categoría') ?></td>
                                                            <td><?= number_format((int) ($stock['stocka'] ?? 0), 0, ',', '.') ?></td>
                                                            <td><?= number_format((int) ($stock['stockm'] ?? 0), 0, ',', '.') ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php $indiceEstado++; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <?php include '../componentes_grupales/asistente_flotante.php'; ?>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
</body>
</html>
