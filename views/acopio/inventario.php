<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
$usuarioActual = obtenerUsuarioActual(null, true);
$esAdministrador = esAdministradorAcopio($usuarioActual);
$sedeAsignada = isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null;
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$datosJson = [];
foreach (['sedes', 'insumos', 'inventario_detalle'] as $nombreArchivo) {
    $ruta = __DIR__ . '/../../data/data_acopio/' . $nombreArchivo . '.json';
    $contenido = is_readable($ruta) ? file_get_contents($ruta) : false;
    $datos = $contenido !== false ? json_decode($contenido, true) : null;
    if (!is_array($datos) || json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(500);
        exit('No fue posible cargar ' . $nombreArchivo . '.');
    }
    $datosJson[$nombreArchivo] = array_values(array_filter($datos, 'is_array'));
}
$sedes = $datosJson['sedes'];
$insumos = $datosJson['insumos'];
$inventario = $datosJson['inventario_detalle'];
if (!$esAdministrador) {
    if ($sedeAsignada === null || $sedeAsignada < 1) {
        http_response_code(403);
        exit('Tu cuenta no tiene una sede asignada.');
    }
    $sedes = array_values(array_filter(
        $sedes,
        static fn (array $sede): bool => (int) ($sede['id'] ?? 0) === $sedeAsignada
    ));
}
$stockPorInsumo = [];
foreach ($inventario as $registro) {
    if (isset($registro['sedeid'], $registro['insumoid'])) {
        $stockPorInsumo[(int) $registro['sedeid'] . ':' . (int) $registro['insumoid']] = $registro;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventario por sede | Acopio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body id="bodyacopio" class="acopio-management-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <header class="page-header">
        <div class="container">
            <p class="acopio-dashboard-eyebrow">Control de existencias</p>
            <h1>Inventario por sede</h1>
            <p class="subtitle">Consulta y edita las cantidades actuales y los stocks mínimos.</p>
        </div>
    </header>
    <main class="container py-4 acopio-inventory-management">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-4">
            <p class="mb-0">Los productos sin movimientos aparecen con stock actual 0. <?= $esAdministrador ? 'Vista de todas las sedes.' : 'Solo puedes editar los datos de tu sede.' ?></p>
            <a class="btn btn-outline-secondary" href="index.php">Volver al inicio</a>
        </div>
        <?php if ($sedes === []): ?>
            <section class="card"><div class="card-body">No hay sedes registradas.</div></section>
        <?php else: ?>
            <form action="../../controller/controller_acopio/editar_inventario.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="acopio-inventory-site-list">
                <?php $indiceEdicion = 0; ?>
                <?php foreach ($sedes as $sede): ?>
                    <?php
                    $insumosSede = array_values(array_filter(
                        $insumos,
                        static fn (array $insumo): bool => (int) ($insumo['id_sede'] ?? 0) === (int) ($sede['id'] ?? 0)
                    ));
                    ?>
                    <section class="card acopio-inventory-management-site">
                        <div class="card-header">
                            <h2><?= htmlspecialchars((string) ($sede['nombre'] ?? 'Sede sin nombre'), ENT_QUOTES, 'UTF-8') ?></h2>
                            <span><?= htmlspecialchars(trim((string) ($sede['ubicacion'] ?? '') . (!empty($sede['estado']) ? ', ' . (string) $sede['estado'] : '')), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="card-body">
                            <?php if ($insumosSede === []): ?>
                                <p class="mb-0">Esta sede aún no tiene insumos.</p>
                            <?php else: ?>
                                <div class="acopio-inventory-edit-list">
                                    <?php foreach ($insumosSede as $insumo): ?>
                                        <?php $stock = $stockPorInsumo[(int) ($sede['id'] ?? 0) . ':' . (int) ($insumo['id'] ?? 0)] ?? []; ?>
                                        <article class="acopio-inventory-edit-card">
                                            <div class="acopio-inventory-edit-form">
                                                <input type="hidden" name="insumos[<?= $indiceEdicion ?>][sede_id]" value="<?= (int) ($sede['id'] ?? 0) ?>">
                                                <input type="hidden" name="insumos[<?= $indiceEdicion ?>][insumo_id]" value="<?= (int) ($insumo['id'] ?? 0) ?>">
                                                <label class="acopio-inventory-edit-name">
                                                    <span>Nombre del insumo</span>
                                                    <input class="form-control" type="text" name="insumos[<?= $indiceEdicion ?>][nombre]" maxlength="100" value="<?= htmlspecialchars((string) ($insumo['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                                                </label>
                                                <label class="acopio-inventory-edit-description-field">
                                                    <span>Descripción</span>
                                                    <textarea class="form-control" name="insumos[<?= $indiceEdicion ?>][descripcion]" rows="2" maxlength="500" required><?= htmlspecialchars((string) ($insumo['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                                </label>
                                                <label>
                                                    <span>Stock actual</span>
                                                    <input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" name="insumos[<?= $indiceEdicion ?>][cantidad]" value="<?= (int) ($stock['stocka'] ?? 0) ?>" required>
                                                </label>
                                                <label>
                                                    <span>Stock mínimo</span>
                                                    <input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" name="insumos[<?= $indiceEdicion ?>][stock_minimo]" value="<?= (int) ($stock['stockm'] ?? 0) ?>" required>
                                                </label>
                                            </div>
                                        </article>
                                        <?php $indiceEdicion++; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
                <?php if ($indiceEdicion > 0): ?>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn acopio-primary-button">Guardar todos los cambios</button>
                    </div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </main>
    <script src="js/numeric-only.js?v=<?= filemtime(__DIR__ . '/js/numeric-only.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

    <?php include '../componentes_grupales/asistente_flotante.php'; ?>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
</body>
</html>
