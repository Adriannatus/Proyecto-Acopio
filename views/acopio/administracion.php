<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
$usuarioActual = obtenerUsuarioActual();
if (!esAdministradorAcopio($usuarioActual)) {
    http_response_code(403);
    exit('No tienes permisos para acceder a esta página.');
}
if (!empty($usuarioActual['must_change_password'])) {
    header('Location: perfil.php');
    exit();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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

$stockPorInsumo = [];
foreach ($datos['inventario_detalle'] as $registro) {
    if (isset($registro['sedeid'], $registro['insumoid'])) {
        $stockPorInsumo[(int) $registro['sedeid'] . ':' . (int) $registro['insumoid']] = $registro;
    }
}
$escape = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
try {
    $usuariosAdministrables = leerUsuariosAcopio();
} catch (RuntimeException $error) {
    http_response_code(500);
    exit($escape($error->getMessage()));
}
$sedesPorId = [];
foreach ($datos['sedes'] as $sede) {
    $sedesPorId[(int) ($sede['id'] ?? 0)] = (string) ($sede['nombre'] ?? 'Sede sin nombre');
}
$mensajeGuardado = (string) ($_SESSION['admin_success'] ?? '');
unset($_SESSION['admin_success']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración de sedes e inventario | Acopio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body id="bodyacopio" class="acopio-management-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <header class="page-header">
        <div class="container">
            <p class="acopio-dashboard-eyebrow">Acceso de administrador</p>
            <h1>Administración de sedes e inventario</h1>
            <p class="subtitle">Gestiona las sedes y administra sus insumos, existencias y niveles mínimos.</p>
        </div>
    </header>
    <main class="container py-4 acopio-admin-page">
        <?php if ($mensajeGuardado !== ''): ?>
            <p class="alert alert-success" role="status"><?= $escape($mensajeGuardado) ?></p>
        <?php endif; ?>
        <form action="../../controller/controller_acopio/administracion.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
            <?php if ($datos['sedes'] === []): ?>
                <section class="card"><div class="card-body">Todavía no hay sedes registradas.</div></section>
            <?php endif; ?>
            <?php foreach ($datos['sedes'] as $indiceSede => $sede): ?>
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
                <section class="card acopio-admin-site my-3">
                    <div class="card-header">
                        <h2><?= $escape((string) ($sede['nombre'] ?? 'Sede sin nombre')) ?></h2>
                        <span><?= $escape((string) ($sede['estado'] ?? 'Estado no especificado')) ?></span>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="sedes[<?= $indiceSede ?>][id]" value="<?= $sedeId ?>">
                        <div class="acopio-admin-site-fields">
                            <label>
                                Nombre de la sede
                                <input class="form-control" type="text" name="sedes[<?= $indiceSede ?>][nombre]" value="<?= $escape((string) ($sede['nombre'] ?? '')) ?>" maxlength="100" required>
                            </label>
                            <label>
                                Ubicación
                                <input class="form-control" type="text" name="sedes[<?= $indiceSede ?>][ubicacion]" value="<?= $escape((string) ($sede['ubicacion'] ?? '')) ?>" maxlength="160" required>
                            </label>
                        </div>
                        <h3>Insumos e inventario</h3>
                        <?php if ($insumosSede === []): ?>
                            <p class="acopio-dashboard-empty mb-0">Esta sede aún no tiene insumos.</p>
                        <?php else: ?>
                            <div class="acopio-admin-items">
                                <?php foreach ($insumosSede as $insumo): ?>
                                    <?php
                                    $insumoId = (int) ($insumo['id'] ?? 0);
                                    $stock = $stockPorInsumo[$sedeId . ':' . $insumoId] ?? [];
                                    ?>
                                    <article class="acopio-admin-item">
                                        <input type="hidden" name="insumos[<?= $insumoId ?>][id]" value="<?= $insumoId ?>">
                                        <label class="acopio-admin-item-name">
                                            Nombre del insumo
                                            <input class="form-control" type="text" name="insumos[<?= $insumoId ?>][nombre]" value="<?= $escape((string) ($insumo['nombre'] ?? '')) ?>" maxlength="100" required>
                                        </label>
                                        <label>
                                            Stock actual
                                            <input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" name="insumos[<?= $insumoId ?>][stocka]" value="<?= (int) ($stock['stocka'] ?? 0) ?>" required>
                                        </label>
                                        <label>
                                            Stock mínimo
                                            <input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" name="insumos[<?= $insumoId ?>][stockm]" value="<?= (int) ($stock['stockm'] ?? 0) ?>" required>
                                        </label>
                                        <button class="btn acopio-admin-delete-item" type="submit" formnovalidate name="insumo_eliminar_id" value="<?= $insumoId ?>" onclick="return confirm('¿Eliminar este insumo de la sede? Se conservará el historial de movimientos y no se podrá eliminar si tiene solicitudes pendientes.');">Eliminar</button>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="acopio-admin-add-item">
                            <h4>Agregar insumo a esta sede</h4>
                            <div class="acopio-admin-add-item-fields">
                                <label>
                                    Nombre
                                    <input class="form-control" type="text" name="nuevo_insumo[<?= $sedeId ?>][nombre]" maxlength="100">
                                </label>
                                <label>
                                    Categoría
                                    <select class="form-select" name="nuevo_insumo[<?= $sedeId ?>][categoriaid]">
                                        <option value="">Selecciona</option>
                                        <option value="0">Higiene</option>
                                        <option value="1">Medicina</option>
                                        <option value="2">Alimento</option>
                                        <option value="3">Otro</option>
                                    </select>
                                </label>
                                <label>
                                    Unidad de medida
                                    <input class="form-control" type="text" name="nuevo_insumo[<?= $sedeId ?>][unidad_medida]" maxlength="40" placeholder="Ej.: unidad, caja, kg">
                                </label>
                                <label>
                                    Stock inicial
                                    <input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" name="nuevo_insumo[<?= $sedeId ?>][stocka]" value="0">
                                </label>
                                <label>
                                    Stock mínimo
                                    <input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" name="nuevo_insumo[<?= $sedeId ?>][stockm]" value="0">
                                </label>
                            </div>
                            <label class="acopio-admin-add-item-description">
                                Descripción
                                <textarea class="form-control" name="nuevo_insumo[<?= $sedeId ?>][descripcion]" rows="2" maxlength="500" placeholder="Describe brevemente el insumo"></textarea>
                            </label>
                            <button class="btn acopio-admin-add-item-button" type="submit" formnovalidate name="nuevo_insumo_sede_id" value="<?= $sedeId ?>">Agregar insumo</button>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
            <?php if ($datos['sedes'] !== []): ?>
                <div class="d-flex justify-content-end mt-4">
                    <button class="btn acopio-primary-button" type="submit" name="guardar_cambios" value="1">Guardar todos los cambios</button>
                </div>
            <?php endif; ?>
        </form>

        <section class="card acopio-admin-users" id="usuarios">
            <div class="card-header">
                <div>
                    <p class="acopio-dashboard-eyebrow mb-1">CUENTAS Y PERMISOS</p>
                    <h2>Administrar usuarios</h2>
                </div>
                <span><?= count($usuariosAdministrables) ?> cuentas</span>
            </div>
            <div class="card-body">
                <p class="acopio-admin-users-note">Los usuarios bloqueados no pueden iniciar sesión ni continuar con sesiones existentes. Los cambios de rol se aplican inmediatamente.</p>
                <?php if ($usuariosAdministrables === []): ?>
                    <p class="acopio-report-empty">No hay usuarios registrados.</p>
                <?php else: ?>
                    <div class="acopio-admin-users-list">
                        <?php foreach ($usuariosAdministrables as $usuarioGestionado): ?>
                            <?php
                            $correoGestionado = strtolower(trim((string) ($usuarioGestionado['email'] ?? '')));
                            $idGestionado = (string) ($usuarioGestionado['id'] ?? '');
                            $identificadorGestionado = $idGestionado !== '' ? $idGestionado : 'email:' . $correoGestionado;
                            $esUsuarioActual = $idGestionado !== ''
                                ? $idGestionado === (string) ($usuarioActual['id'] ?? '')
                                : $correoGestionado !== '' && $correoGestionado === strtolower((string) ($usuarioActual['email'] ?? ''));
                            $esAdministradorGestionado = esAdministradorAcopio($usuarioGestionado);
                            $estaBloqueado = !empty($usuarioGestionado['blocked']);
                            ?>
                            <article class="acopio-admin-user">
                                <div class="acopio-admin-user-info">
                                    <h3><?= $escape((string) ($usuarioGestionado['name'] ?? 'Usuario sin nombre')) ?><?= $esUsuarioActual ? ' (tú)' : '' ?></h3>
                                    <p><?= $escape((string) ($usuarioGestionado['email'] ?? 'Sin correo')) ?></p>
                                    <span><?= $escape($esAdministradorGestionado ? 'Administrador' : 'Usuario') ?> · <?= $escape($sedesPorId[(int) ($usuarioGestionado['sede_id'] ?? 0)] ?? 'Sin sede asignada') ?></span>
                                </div>
                                <div class="acopio-admin-user-status <?= $estaBloqueado ? 'is-blocked' : 'is-active' ?>">
                                    <?= $estaBloqueado ? 'Bloqueado' : 'Activo' ?>
                                </div>
                                <div class="acopio-admin-user-actions">
                                    <form action="../../controller/controller_acopio/administrar_usuario.php" method="post">
                                        <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="usuario_id" value="<?= $escape($identificadorGestionado) ?>">
                                        <button class="btn acopio-admin-user-role" type="submit" name="accion_usuario" value="<?= $esAdministradorGestionado ? 'retirar_admin' : 'designar_admin' ?>" <?= $esUsuarioActual ? 'disabled title="No puedes cambiar tu propio rol."' : '' ?>>
                                            <?= $esAdministradorGestionado ? 'Retirar admin' : 'Designar admin' ?>
                                        </button>
                                    </form>
                                    <form action="../../controller/controller_acopio/administrar_usuario.php" method="post">
                                        <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="usuario_id" value="<?= $escape($identificadorGestionado) ?>">
                                        <button class="btn acopio-admin-user-block" type="submit" name="accion_usuario" value="<?= $estaBloqueado ? 'desbloquear' : 'bloquear' ?>" <?= $esUsuarioActual ? 'disabled title="No puedes bloquear tu propia cuenta."' : '' ?>>
                                            <?= $estaBloqueado ? 'Desbloquear' : 'Bloquear' ?>
                                        </button>
                                    </form>
                                    <form action="../../controller/controller_acopio/administrar_usuario.php" method="post" onsubmit="return confirm('¿Eliminar permanentemente esta cuenta? Su historial de movimientos se conservará.');">
                                        <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="usuario_id" value="<?= $escape($identificadorGestionado) ?>">
                                        <button class="btn acopio-admin-user-delete" type="submit" name="accion_usuario" value="eliminar" <?= $esUsuarioActual ? 'disabled title="No puedes eliminar tu propia cuenta."' : '' ?>>Eliminar</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <script src="js/numeric-only.js?v=<?= filemtime(__DIR__ . '/js/numeric-only.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <?php include '../componentes_grupales/asistente_flotante.php'; ?>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
</body>
</html>
