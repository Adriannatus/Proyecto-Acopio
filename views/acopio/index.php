<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
$usuarioActual = obtenerUsuarioActual(null, true);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$rutaSedes = __DIR__ . '/../../data/data_acopio/sedes.json';
$contenidoSedes = is_readable($rutaSedes) ? file_get_contents($rutaSedes) : false;
$sedes = $contenidoSedes !== false ? json_decode($contenidoSedes, true) : null;
if (!is_array($sedes) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible cargar las sedes.');
}
$sedes = array_values(array_filter($sedes, 'is_array'));
try {
    $usuariosPorSede = contarUsuariosPorSedeAcopio();
} catch (RuntimeException $error) {
    http_response_code(500);
    exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}

$rutaInsumos = __DIR__ . '/../../data/data_acopio/insumos.json';
$contenidoInsumos = is_readable($rutaInsumos) ? file_get_contents($rutaInsumos) : false;
$insumos = $contenidoInsumos !== false ? json_decode($contenidoInsumos, true) : null;
if (!is_array($insumos) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible cargar los insumos.');
}
$insumos = array_values(array_filter($insumos, 'is_array'));

$rutaInventario = __DIR__ . '/../../data/data_acopio/inventario_detalle.json';
$contenidoInventario = is_readable($rutaInventario) ? file_get_contents($rutaInventario) : false;
$inventario = $contenidoInventario !== false ? json_decode($contenidoInventario, true) : null;
if (!is_array($inventario) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible cargar el inventario.');
}
$stockPorInsumo = [];
foreach ($inventario as $registro) {
    if (is_array($registro) && isset($registro['sedeid'], $registro['insumoid'])) {
        $stockPorInsumo[(int) $registro['sedeid'] . ':' . (int) $registro['insumoid']] = $registro;
    }
}

$rutaSolicitudes = __DIR__ . '/../../data/data_acopio/solicitudes.json';
$contenidoSolicitudes = is_readable($rutaSolicitudes) ? file_get_contents($rutaSolicitudes) : false;
$solicitudes = $contenidoSolicitudes !== false ? json_decode($contenidoSolicitudes, true) : null;
if (!is_array($solicitudes) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible cargar las solicitudes entre sedes.');
}
$solicitudes = array_values(array_filter($solicitudes, 'is_array'));
$esAdministradorAcopio = esAdministradorAcopio($usuarioActual);
$sedeUsuarioAcopio = (int) ($usuarioActual['sede_id'] ?? 0);
$sedesParaRegistro = $esAdministradorAcopio
    ? $sedes
    : array_values(array_filter(
        $sedes,
        static fn (array $sede): bool => (int) ($sede['id'] ?? 0) === $sedeUsuarioAcopio
    ));
$solicitudes = array_values(array_filter(
    $solicitudes,
    static fn (array $solicitud): bool => $esAdministradorAcopio
        || (int) ($solicitud['origen_sede_id'] ?? 0) === $sedeUsuarioAcopio
        || (int) ($solicitud['destino_sede_id'] ?? 0) === $sedeUsuarioAcopio
));
try {
    $ciclosPorUsuario = ciclosInicioSesionPorUsuarioAcopio();
} catch (RuntimeException $error) {
    http_response_code(500);
    exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}
$solicitudes = array_values(array_filter(
    $solicitudes,
    static fn (array $solicitud): bool => solicitudAprobadaVisibleAcopio($solicitud, $ciclosPorUsuario)
));
$sedesPorIdAcopio = [];
foreach ($sedes as $sede) {
    $sedesPorIdAcopio[(int) ($sede['id'] ?? 0)] = $sede;
}
usort($solicitudes, static fn (array $a, array $b): int => (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
    <title>Gestión de inventario | Acopio</title>
</head>
<body id="bodyacopio">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <div class="row mt-4 acopio-inventory-heading">
        <div class="col p-2 me-5">
            <h1 class="text-end">Gestión de inventario</h1>
        </div>
    </div>
    <div id="containerpadre">
        <div class="bg-danger p-3" id="formulario">
            <section class="bg-success p-3 acopio-dashboard-panel" aria-labelledby="acopio-sites-title">
                <div class="acopio-dashboard-panel-heading">
                    <h2 id="acopio-sites-title">Sedes registradas</h2>
                    <span><?= count($sedes) ?></span>
                </div>
                <div class="acopio-sites-list">
                    <?php if ($sedes === []): ?>
                        <p class="acopio-dashboard-empty">Todavía no hay sedes registradas.</p>
                    <?php else: ?>
                        <?php foreach ($sedes as $sede): ?>
                            <article class="acopio-site-row">
                                <div>
                                    <h3><?= htmlspecialchars((string) ($sede['nombre'] ?? 'Sede sin nombre'), ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p><?= htmlspecialchars((string) ($sede['ubicacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?><?= !empty($sede['estado']) ? ', ' . htmlspecialchars((string) $sede['estado'], ENT_QUOTES, 'UTF-8') : '' ?></p>
                                </div>
                                <span><?= (int) ($usuariosPorSede[(int) ($sede['id'] ?? 0)] ?? 0) ?> personas registradas</span>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php if ($esAdministradorAcopio): ?><a class="acopio-panel-link" href="registro_sede.php">Registrar sede</a><?php endif; ?>
            </section>
            <section class="bg-warning p-3 acopio-dashboard-panel acopio-supply-form-panel" aria-labelledby="acopio-supply-title">
                <div class="acopio-dashboard-panel-heading">
                    <h2 id="acopio-supply-title">Registrar insumo</h2>
                </div>
                <?php if ($sedesParaRegistro === []): ?>
                    <p class="acopio-dashboard-empty"><?= $esAdministradorAcopio ? 'Registra una sede antes de agregar insumos.' : 'Tu cuenta necesita una sede asignada para registrar insumos.' ?></p>
                    <?php if ($esAdministradorAcopio): ?><a class="acopio-panel-link" href="registro_sede.php">Crear primera sede</a><?php endif; ?>
                <?php else: ?>
                    <form class="acopio-supply-form" action="../../controller/controller_acopio/registro_insumo.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <div>
                            <label for="insumo-nombre">Nombre del insumo</label>
                            <input class="form-control" id="insumo-nombre" name="nombre" maxlength="100" required>
                        </div>
                        <div>
                            <label for="insumo-descripcion">Descripción</label>
                            <textarea class="form-control" id="insumo-descripcion" name="descripcion" rows="2" maxlength="500" required></textarea>
                        </div>
                        <div class="acopio-supply-form-row">
                            <div>
                                <label for="insumo-categoria">Categoría</label>
                                <select class="form-select" id="insumo-categoria" name="categoriaid" required>
                                    <option value="" selected disabled>Selecciona</option>
                                    <option value="0">Higiene</option>
                                    <option value="1">Medicina</option>
                                    <option value="2">Alimento</option>
                                    <option value="3">Otro</option>
                                </select>
                            </div>
                            <div>
                                <label for="insumo-unidad">Unidad</label>
                                <input class="form-control" id="insumo-unidad" name="unidad_medida" maxlength="40" placeholder="Ej.: unidad, kg" required>
                            </div>
                        </div>
                        <div>
                            <label for="insumo-sede">Sede</label>
                            <select class="form-select" id="insumo-sede" name="id_sede" required>
                                <option value="" selected disabled>Selecciona una sede</option>
                                <?php foreach ($sedesParaRegistro as $sede): ?>
                                    <?php if (isset($sede['id'], $sede['nombre'])): ?>
                                        <option value="<?= (int) $sede['id'] ?>"><?= htmlspecialchars((string) $sede['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="insumo-cantidad">Cantidad inicial</label>
                            <input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" id="insumo-cantidad" name="cantidad" value="0" required>
                        </div>
                        <button type="submit" class="btn acopio-primary-button">Registrar insumo</button>
                    </form>
                <?php endif; ?>
            </section>
        </div>
        <div class="bg-danger p-3" id="requerimientos">
                <div class="acopio-notifications-heading">
                    <h2>Solicitudes entre sedes</h2>
                    <a href="solicitudes.php">Ver y gestionar</a>
                </div>
            <div class="acopio-notifications">
                <?php if ($solicitudes === []): ?>
                    <p class="acopio-notifications-empty">No hay solicitudes entre sedes.</p>
                <?php else: ?>
                    <?php foreach (array_slice($solicitudes, 0, 5) as $solicitud): ?>
                        <?php $solicitudAprobada = strtolower((string) ($solicitud['estado'] ?? '')) === 'aprobada'; ?>
                        <article class="acopio-notification-item<?= $solicitudAprobada ? ' acopio-request-card--approved' : '' ?>">
                            <div>
                                <h3><?= htmlspecialchars((string) ($solicitud['nombre_insumo'] ?? 'Insumo'), ENT_QUOTES, 'UTF-8') ?> · <?= (int) ($solicitud['cantidad'] ?? 0) ?></h3>
                                <p><?= htmlspecialchars((string) ($sedesPorIdAcopio[(int) ($solicitud['origen_sede_id'] ?? 0)]['nombre'] ?? 'Sede'), ENT_QUOTES, 'UTF-8') ?> solicita a <?= htmlspecialchars((string) ($sedesPorIdAcopio[(int) ($solicitud['destino_sede_id'] ?? 0)]['nombre'] ?? 'Sede'), ENT_QUOTES, 'UTF-8') ?></p>
                                <small>Solicitó <?= htmlspecialchars((string) ($solicitud['solicitante_nombre'] ?? 'Usuario'), ENT_QUOTES, 'UTF-8') ?></small>
                            </div>
                            <span class="acopio-priority">
                                <?= htmlspecialchars(ucfirst((string) ($solicitud['estado'] ?? 'pendiente')), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="bg-danger p-3" id="resumen">
            <div class="acopio-inventory-summary-heading">
                <div>
                    <p class="acopio-dashboard-eyebrow">Existencias</p>
                    <h2>Inventario por sede</h2>
                </div>
                <a class="btn acopio-summary-link" href="inventario.php">Ver y editar inventario</a>
            </div>
            <?php if ($sedes === []): ?>
                <p class="acopio-dashboard-empty">No hay sedes registradas para mostrar inventario.</p>
            <?php else: ?>
                <div class="acopio-inventory-summary-grid">
                    <?php foreach ($sedes as $sede): ?>
                        <section class="acopio-inventory-site" aria-label="Inventario de <?= htmlspecialchars((string) ($sede['nombre'] ?? 'sede'), ENT_QUOTES, 'UTF-8') ?>">
                            <h3><?= htmlspecialchars((string) ($sede['nombre'] ?? 'Sede sin nombre'), ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="acopio-inventory-site-location"><?= htmlspecialchars((string) ($sede['ubicacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?><?= !empty($sede['estado']) ? ', ' . htmlspecialchars((string) $sede['estado'], ENT_QUOTES, 'UTF-8') : '' ?></p>
                            <div class="acopio-inventory-cards">
                                <?php
                                $insumosSede = array_values(array_filter(
                                    $insumos,
                                    static fn (array $insumo): bool => (int) ($insumo['id_sede'] ?? 0) === (int) ($sede['id'] ?? 0)
                                ));
                                ?>
                                <?php if ($insumosSede === []): ?>
                                    <p class="acopio-dashboard-empty">No hay insumos registrados en esta sede.</p>
                                <?php else: ?>
                                    <?php foreach ($insumosSede as $insumo): ?>
                                        <?php $stock = $stockPorInsumo[(int) ($sede['id'] ?? 0) . ':' . (int) ($insumo['id'] ?? 0)] ?? []; ?>
                                        <?php
                                        $stockActual = (int) ($stock['stocka'] ?? 0);
                                        $stockMinimo = (int) ($stock['stockm'] ?? 0);
                                        ?>
                                        <article class="acopio-inventory-summary-card">
                                            <div class="acopio-inventory-summary-title">
                                                <h4><?= htmlspecialchars((string) ($insumo['nombre'] ?? 'Insumo'), ENT_QUOTES, 'UTF-8') ?></h4>
                                                <span><?= htmlspecialchars((string) ($insumo['unidad_medida'] ?? 'unidades'), ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <p><?= htmlspecialchars((string) ($insumo['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                            <div class="acopio-inventory-summary-stocks">
                                                <div>
                                                    <small>Stock actual</small>
                                                    <strong class="<?= $stockActual < $stockMinimo ? 'is-low-stock' : '' ?>"><?= $stockActual ?></strong>
                                                </div>
                                                <div>
                                                    <small>Stock mínimo</small>
                                                    <strong><?= $stockMinimo ?></strong>
                                                </div>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<script src="js/numeric-only.js?v=<?= filemtime(__DIR__ . '/js/numeric-only.js') ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

<?php include '../componentes_grupales/asistente_flotante.php'; ?>
<?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
</body>
</html>
