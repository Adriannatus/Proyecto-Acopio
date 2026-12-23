<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
$usuarioActual = obtenerUsuarioActual(null, true);
$esAdministrador = esAdministradorAcopio($usuarioActual);
$sedeAsignada = isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null;
if (!$esAdministrador && ($sedeAsignada === null || $sedeAsignada < 1)) {
    http_response_code(403);
    exit('Tu cuenta no tiene una sede asignada.');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$mensajeMovimiento = (string) ($_SESSION['movimiento_success'] ?? '');
unset($_SESSION['movimiento_success']);

$rutaSedes = __DIR__ . '/../../data/data_acopio/sedes.json';
$rutaInsumos = __DIR__ . '/../../data/data_acopio/insumos.json';
$contenidoSedes = is_readable($rutaSedes) ? file_get_contents($rutaSedes) : false;
$contenidoInsumos = is_readable($rutaInsumos) ? file_get_contents($rutaInsumos) : false;
$sedes = $contenidoSedes !== false ? json_decode($contenidoSedes, true) : null;
$insumos = $contenidoInsumos !== false ? json_decode($contenidoInsumos, true) : null;
if (!is_array($sedes) || !is_array($insumos)
    || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible cargar sedes e insumos.');
}
// Mantener todas las sedes disponibles como destino antes de filtrar las sedes de origen.
$sedesDestino = $sedes;
if (!$esAdministrador) {
    // Los usuarios operan desde su sede, pero pueden trasladar insumos a cualquier otra.
    $sedes = array_values(array_filter(
        $sedes,
        static fn (array $sede): bool => (int) ($sede['id'] ?? 0) === $sedeAsignada
    ));
    $insumos = array_values(array_filter(
        $insumos,
        static fn (array $insumo): bool => (int) ($insumo['id_sede'] ?? 0) === $sedeAsignada
    ));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actualizar inventario | Acopio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body id="bodyacopio" class="acopio-management-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <header class="page-header"><div class="container"><p class="acopio-dashboard-eyebrow">Control de existencias</p><h1>Actualizar inventario</h1><p class="subtitle">Entradas, salidas y traslados entre sedes</p></div></header>
    <main class="container py-4">
        <?php if ($mensajeMovimiento !== ''): ?>
            <p class="alert alert-success" role="status"><?= htmlspecialchars($mensajeMovimiento, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <div class="row justify-content-center"><div class="col-lg-8">
            <section class="card"><div class="card-header">Movimiento de inventario</div><div class="card-body">
                <form action="../../controller/controller_acopio/actualizar_inventario.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <label class="form-label" for="tipo">Tipo de movimiento</label>
                    <select class="form-select mb-3" id="tipo" name="tipo" required><option value="" selected disabled>Selecciona un tipo</option><option value="entrada">Entrada</option><option value="salida">Salida</option><option value="traslado">Traslado a otra sede</option></select>
                    <label class="form-label" for="sede_id">Sede</label>
                    <select class="form-select mb-3" id="sede_id" name="sede_id" required><option value="" selected disabled>Selecciona una sede</option>
                        <?php foreach ($sedes as $sede): ?>
                            <?php if (is_array($sede) && isset($sede['id'], $sede['nombre'])): ?>
                                <option value="<?= (int) $sede['id'] ?>"><?= htmlspecialchars((string) $sede['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <div class="mb-3 d-none" id="sede-destino-container">
                        <label class="form-label" for="sede_destino_id">Sede destino</label>
                        <select class="form-select" id="sede_destino_id" name="sede_destino_id">
                            <option value="">Selecciona la sede receptora</option>
                            <?php foreach ($sedesDestino as $sedeDestino): ?>
                                <?php if (is_array($sedeDestino) && isset($sedeDestino['id'], $sedeDestino['nombre'])): ?>
                                    <option value="<?= (int) $sedeDestino['id'] ?>"><?= htmlspecialchars((string) $sedeDestino['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label class="form-label" for="insumo_id">Insumo</label>
                    <select class="form-select mb-3" id="insumo_id" name="insumo_id" required><option value="" selected disabled>Selecciona un insumo</option>
                        <?php foreach ($insumos as $insumo): ?>
                            <?php if (is_array($insumo) && isset($insumo['id'], $insumo['id_sede'], $insumo['nombre'])): ?>
                                <option value="<?= (int) $insumo['id'] ?>" data-sede="<?= (int) $insumo['id_sede'] ?>"><?= htmlspecialchars((string) $insumo['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label" for="cantidad">Cantidad</label><input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="1" id="cantidad" name="cantidad" required></div>
                        <div class="col-md-6 mb-3" id="stock-minimo-container"><label class="form-label" for="stockm">Stock mínimo (opcional)</label><input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" id="stockm" name="stockm"></div>
                    </div>
                    <label class="form-label" for="fecha">Fecha</label><input class="form-control mb-4" type="date" id="fecha" name="fecha" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
                    <div class="d-flex gap-2"><button type="submit" class="btn acopio-primary-button">Actualizar inventario</button><a href="index.php" class="btn btn-outline-secondary">Volver</a></div>
                </form>
            </div></section>
        </div></div>
    </main>
    <script>
        const sedeSelect = document.getElementById('sede_id');
        const insumoSelect = document.getElementById('insumo_id');
        const tipoSelect = document.getElementById('tipo');
        const sedeDestinoContainer = document.getElementById('sede-destino-container');
        const sedeDestinoSelect = document.getElementById('sede_destino_id');
        const stockMinimoContainer = document.getElementById('stock-minimo-container');
        const stockMinimoInput = document.getElementById('stockm');
        const actualizarOpcionesDestino = () => {
            // Evita elegir la sede de origen como destino; el servidor también valida esto.
            Array.from(sedeDestinoSelect.options).forEach((option) => {
                option.hidden = option.value !== '' && option.value === sedeSelect.value;
            });
            if (sedeDestinoSelect.selectedOptions[0]?.hidden) sedeDestinoSelect.value = '';
        };
        const actualizarTipoMovimiento = () => {
            const esTraslado = tipoSelect.value === 'traslado';
            sedeDestinoContainer.classList.toggle('d-none', !esTraslado);
            sedeDestinoSelect.required = esTraslado;
            stockMinimoContainer.classList.toggle('d-none', esTraslado);
            stockMinimoInput.disabled = esTraslado;
            if (!esTraslado) sedeDestinoSelect.value = '';
            actualizarOpcionesDestino();
        };
        sedeSelect.addEventListener('change', () => {
            Array.from(insumoSelect.options).forEach((option) => {
                option.hidden = option.value !== '' && option.dataset.sede !== sedeSelect.value;
            });
            if (insumoSelect.selectedOptions[0]?.hidden) insumoSelect.value = '';
            actualizarOpcionesDestino();
        });
        tipoSelect.addEventListener('change', actualizarTipoMovimiento);
        actualizarTipoMovimiento();
    </script>
    <script src="js/numeric-only.js?v=<?= filemtime(__DIR__ . '/js/numeric-only.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

        <?php include '../componentes_grupales/asistente_flotante.php'; ?>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>

</body>
</html>
