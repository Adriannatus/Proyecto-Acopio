<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
$usuarioActual = obtenerUsuarioActual();
if (!empty($usuarioActual['must_change_password'])) {
    header('Location: perfil.php');
    exit();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$directorioDatos = __DIR__ . '/../../data/data_acopio/';
$datos = [];
foreach (['sedes', 'insumos', 'inventario_detalle', 'solicitudes'] as $archivo) {
    $ruta = $directorioDatos . $archivo . '.json';
    $contenido = is_readable($ruta) ? file_get_contents($ruta) : false;
    $registros = $contenido !== false ? json_decode($contenido, true) : null;
    if (!is_array($registros) || json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(500);
        exit('No fue posible cargar ' . htmlspecialchars($archivo, ENT_QUOTES, 'UTF-8') . '.');
    }
    $datos[$archivo] = array_values(array_filter($registros, 'is_array'));
}
$escape = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
$esAdministrador = esAdministradorAcopio($usuarioActual);
$sedeUsuarioId = isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null;
$sedesPorId = [];
foreach ($datos['sedes'] as $sede) {
    $sedesPorId[(int) ($sede['id'] ?? 0)] = $sede;
}
$insumosPorId = [];
foreach ($datos['insumos'] as $insumo) {
    $insumosPorId[(int) ($insumo['id'] ?? 0)] = $insumo;
}
$stockPorInsumo = [];
foreach ($datos['inventario_detalle'] as $registro) {
    if (isset($registro['sedeid'], $registro['insumoid'])) {
        $stockPorInsumo[(int) $registro['sedeid'] . ':' . (int) $registro['insumoid']] = (int) ($registro['stocka'] ?? 0);
    }
}
$solicitudes = $datos['solicitudes'];
usort($solicitudes, static fn (array $a, array $b): int =>
    ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0))
);
$puedeSolicitar = $esAdministrador
    ? count($datos['sedes']) > 1
    : $sedeUsuarioId !== null && isset($sedesPorId[$sedeUsuarioId]);
$solicitudesVisibles = array_values(array_filter(
    $solicitudes,
    static fn (array $solicitud): bool => $esAdministrador
        || (int) ($solicitud['origen_sede_id'] ?? 0) === $sedeUsuarioId
        || (int) ($solicitud['destino_sede_id'] ?? 0) === $sedeUsuarioId
));
try {
    $ciclosPorUsuario = ciclosInicioSesionPorUsuarioAcopio();
} catch (RuntimeException $error) {
    http_response_code(500);
    exit($escape($error->getMessage()));
}
$solicitudesVisibles = array_values(array_filter(
    $solicitudesVisibles,
    static fn (array $solicitud): bool => solicitudAprobadaVisibleAcopio($solicitud, $ciclosPorUsuario)
));
$mensaje = (string) ($_SESSION['solicitud_success'] ?? '');
unset($_SESSION['solicitud_success']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Solicitudes entre sedes | Acopio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body id="bodyacopio" class="acopio-management-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <header class="page-header">
        <div class="container">
            <p class="acopio-dashboard-eyebrow">Apoyo entre sedes</p>
            <h1>Solicitudes de insumos</h1>
            <p class="subtitle">Solicita existencias a otra sede. Las solicitudes aprobadas aparecen tachadas y se ocultan después de tres inicios de sesión de quien las solicitó.</p>
        </div>
    </header>
    <main class="container py-4 acopio-requests-page">
        <?php if ($mensaje !== ''): ?><p class="alert alert-success" role="status"><?= $escape($mensaje) ?></p><?php endif; ?>
        <?php if ($puedeSolicitar): ?>
            <?php
            $opcionesDisponibles = [];
            foreach ($datos['insumos'] as $insumo) {
                $sedeDestinoId = (int) ($insumo['id_sede'] ?? 0);
                $cantidadDisponible = $stockPorInsumo[$sedeDestinoId . ':' . (int) ($insumo['id'] ?? 0)] ?? 0;
                if (($esAdministrador || $sedeDestinoId !== $sedeUsuarioId)
                    && $cantidadDisponible > 0 && isset($sedesPorId[$sedeDestinoId])) {
                    $opcionesDisponibles[] = [$insumo, $sedesPorId[$sedeDestinoId], $cantidadDisponible];
                }
            }
            usort($opcionesDisponibles, static fn (array $a, array $b): int =>
                strnatcasecmp((string) ($a[1]['nombre'] ?? ''), (string) ($b[1]['nombre'] ?? ''))
            );
            $sedesSolicitantesDisponibles = [];
            if ($esAdministrador && $opcionesDisponibles !== []) {
                $sedesProveedorDisponibles = array_unique(array_map(
                    static fn (array $opcion): int => (int) $opcion[1]['id'],
                    $opcionesDisponibles
                ));
                $sedesSolicitantesDisponibles = array_values(array_filter(
                    $datos['sedes'],
                    static function (array $sede) use ($sedesProveedorDisponibles): bool {
                        $sedeId = (int) ($sede['id'] ?? 0);
                        foreach ($sedesProveedorDisponibles as $sedeProveedorId) {
                            if ($sedeProveedorId !== $sedeId) return true;
                        }
                        return false;
                    }
                ));
                $idsSolicitantesDisponibles = array_map(
                    static fn (array $sede): int => (int) ($sede['id'] ?? 0),
                    $sedesSolicitantesDisponibles
                );
                $opcionesDisponibles = array_values(array_filter(
                    $opcionesDisponibles,
                    static function (array $opcion) use ($idsSolicitantesDisponibles): bool {
                        foreach ($idsSolicitantesDisponibles as $sedeSolicitanteId) {
                            if ($sedeSolicitanteId !== (int) $opcion[1]['id']) return true;
                        }
                        return false;
                    }
                ));
            }
            ?>
            <section class="card acopio-request-create">
                <div class="card-header"><?= $esAdministrador ? 'Nueva solicitud entre sedes' : 'Nueva solicitud desde ' . $escape((string) $sedesPorId[$sedeUsuarioId]['nombre']) ?></div>
                <div class="card-body">
                    <?php if ($opcionesDisponibles === []): ?>
                        <p class="mb-0">No hay insumos disponibles en otras sedes para solicitar.</p>
                    <?php else: ?>
                        <form action="../../controller/controller_acopio/crear_solicitud.php" method="post" class="acopio-request-form">
                            <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
                            <?php if ($esAdministrador): ?>
                                <label>
                                    Sede solicitante
                                    <select class="form-select" id="sede-solicitante" name="sede_solicitante_id" required>
                                        <option value="" selected disabled>Selecciona la sede que necesita el insumo</option>
                                        <?php foreach ($sedesSolicitantesDisponibles as $sede): ?>
                                            <option value="<?= (int) $sede['id'] ?>"><?= $escape((string) $sede['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                            <?php else: ?>
                                <input type="hidden" name="sede_solicitante_id" value="<?= $sedeUsuarioId ?>">
                            <?php endif; ?>
                            <label>
                                Insumo y sede proveedora
                                <select class="form-select" id="insumo-solicitado" name="insumo_origen_id" required>
                                    <option value="" selected disabled>Selecciona insumo y sede</option>
                                    <?php foreach ($opcionesDisponibles as [$insumo, $sedeDestino, $cantidadDisponible]): ?>
                                        <option value="<?= (int) $insumo['id'] ?>" data-sede="<?= (int) $sedeDestino['id'] ?>" data-stock="<?= $cantidadDisponible ?>">
                                            <?= $escape((string) $insumo['nombre']) ?> · <?= $escape((string) $sedeDestino['nombre']) ?> (<?= $cantidadDisponible ?> disponibles)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                Cantidad solicitada
                                <input class="form-control" id="solicitud-cantidad" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="1" name="cantidad" required>
                            </label>
                            <label class="acopio-request-message">
                                Motivo o detalle
                                <textarea class="form-control" name="descripcion" rows="3" maxlength="500" placeholder="Indica para qué se necesitan los insumos (opcional)"></textarea>
                            </label>
                            <button class="btn acopio-primary-button" type="submit">Enviar solicitud</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        <?php elseif ($esAdministrador): ?>
            <p class="alert alert-warning">Se requieren al menos dos sedes registradas para crear solicitudes entre ellas.</p>
        <?php else: ?>
            <p class="alert alert-warning">Tu cuenta no tiene una sede asignada y no puede crear solicitudes.</p>
        <?php endif; ?>

        <section class="acopio-requests-list" aria-labelledby="solicitudes-title">
            <div class="acopio-requests-heading">
                <div>
                    <p class="acopio-dashboard-eyebrow">Seguimiento</p>
                    <h2 id="solicitudes-title"><?= $esAdministrador ? 'Todas las solicitudes' : 'Solicitudes de tu sede' ?></h2>
                </div>
                <span><?= count($solicitudesVisibles) ?> total</span>
            </div>
            <?php if ($solicitudesVisibles === []): ?>
                <section class="card"><div class="card-body">Todavía no hay solicitudes entre sedes.</div></section>
            <?php else: ?>
                <div class="acopio-request-cards">
                    <?php foreach ($solicitudesVisibles as $solicitud): ?>
                        <?php
                        $origenId = (int) ($solicitud['origen_sede_id'] ?? 0);
                        $destinoId = (int) ($solicitud['destino_sede_id'] ?? 0);
                        $estado = (string) ($solicitud['estado'] ?? 'pendiente');
                        $solicitudAprobada = strtolower($estado) === 'aprobada';
                        $esReceptor = $sedeUsuarioId !== null && $sedeUsuarioId === $destinoId;
                        $puedeResponder = $estado === 'pendiente' && ($esAdministrador || $esReceptor);
                        ?>
                        <article class="card acopio-request-card<?= $solicitudAprobada ? ' acopio-request-card--approved' : '' ?>">
                            <div class="card-body">
                                <div class="acopio-request-card-heading">
                                    <h3><?= $escape((string) ($solicitud['nombre_insumo'] ?? 'Insumo')) ?> <span>× <?= (int) ($solicitud['cantidad'] ?? 0) ?></span></h3>
                                    <span class="acopio-request-status acopio-request-status-<?= $escape($estado) ?>"><?= $escape(ucfirst($estado)) ?></span>
                                </div>
                                <p class="acopio-request-route">
                                    <?= $escape((string) ($sedesPorId[$origenId]['nombre'] ?? 'Sede eliminada')) ?>
                                    solicita a <?= $escape((string) ($sedesPorId[$destinoId]['nombre'] ?? 'Sede eliminada')) ?>
                                </p>
                                <?php if (!empty($solicitud['descripcion'])): ?><p><?= $escape((string) $solicitud['descripcion']) ?></p><?php endif; ?>
                                <small>Solicitó <?= $escape((string) ($solicitud['solicitante_nombre'] ?? 'Usuario')) ?> · <?= $escape((string) ($solicitud['fecha'] ?? '')) ?></small>
                                <?php if ($puedeResponder): ?>
                                    <form action="../../controller/controller_acopio/responder_solicitud.php" method="post" class="acopio-request-actions">
                                        <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="solicitud_id" value="<?= (int) ($solicitud['id'] ?? 0) ?>">
                                        <button class="btn acopio-primary-button" type="submit" name="decision" value="aprobar">Aprobar y transferir</button>
                                        <button class="btn btn-outline-secondary" type="submit" name="decision" value="rechazar">Rechazar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <script src="../../controller/controller_acopio/solicitudes.js?v=<?= filemtime(__DIR__ . '/../../controller/controller_acopio/solicitudes.js') ?>"></script>
    <?php if ($esAdministrador && $puedeSolicitar && $opcionesDisponibles !== []): ?>
        <script>
            const sedeSolicitanteSelect = document.getElementById('sede-solicitante');
            const insumoSolicitadoSelect = document.getElementById('insumo-solicitado');
            sedeSolicitanteSelect.addEventListener('change', () => {
                Array.from(insumoSolicitadoSelect.options).forEach((option) => {
                    option.hidden = option.value !== '' && option.dataset.sede === sedeSolicitanteSelect.value;
                });
                if (insumoSolicitadoSelect.selectedOptions[0]?.hidden) insumoSolicitadoSelect.value = '';
            });
        </script>
    <?php endif; ?>
    <script src="js/numeric-only.js?v=<?= filemtime(__DIR__ . '/js/numeric-only.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <?php include '../componentes_grupales/asistente_flotante.php'; ?>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
</body>
</html>
