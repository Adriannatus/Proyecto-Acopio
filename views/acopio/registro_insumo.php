<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
// Verificar que el usuario tenga una sesión válida para registrar insumos
$usuarioActual = obtenerUsuarioActual(null, true);
if (!empty($usuarioActual['must_change_password'])) {
    header('Location: perfil.php');
    exit();
}
$esAdministrador = esAdministradorAcopio($usuarioActual);
$sedeAsignada = isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null;
if (!$esAdministrador && ($sedeAsignada === null || $sedeAsignada < 1)) {
    http_response_code(403);
    exit('Tu cuenta no tiene una sede asignada. No puedes registrar insumos.');
}
// Generar el token CSRF de la sesión si aún no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Leer las sedes para ofrecerlas como opciones en el formulario
$rutaSedes = __DIR__ . '/../../data/data_acopio/sedes.json';
$contenidoSedes = is_readable($rutaSedes) ? file_get_contents($rutaSedes) : false;
$sedes = $contenidoSedes !== false ? json_decode($contenidoSedes, true) : null;
// Detener la página si el archivo de sedes no se puede leer o contiene datos inválidos
if (!is_array($sedes) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible cargar las sedes.');
}
if (!$esAdministrador) {
    $sedes = array_values(array_filter(
        $sedes,
        static fn (array $sede): bool => (int) ($sede['id'] ?? 0) === $sedeAsignada
    ));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrar insumo | Acopio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body id="bodyacopio" class="acopio-management-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <header class="page-header"><div class="container"><p class="acopio-dashboard-eyebrow">Administración</p><h1>Registrar insumo</h1><p class="subtitle">Completa los datos del nuevo insumo</p></div></header>
    <main class="container py-4">
        <div class="row justify-content-center"><div class="col-lg-8">
            <section class="card"><div class="card-header">Datos del insumo</div><div class="card-body">
                <!-- Enviar los datos del nuevo insumo al controlador mediante POST -->
                <form action="../../controller/controller_acopio/registro_insumo.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <label class="form-label" for="nombre">Nombre del insumo</label><input class="form-control mb-3" id="nombre" name="nombre" maxlength="100" required>
                    <label class="form-label" for="descripcion">Descripción</label><textarea class="form-control mb-3" id="descripcion" name="descripcion" rows="3" maxlength="500" required></textarea>
                    <label class="form-label" for="categoriaid">Categoría</label>
                    <select class="form-select mb-3" id="categoriaid" name="categoriaid" required>
                        <option value="" selected disabled>Selecciona una categoría</option>
                        <option value="0">Higiene</option><option value="1">Medicina</option><option value="2">Alimento</option><option value="3">Otro</option>
                    </select>
                    <label class="form-label" for="unidad_medida">Unidad de medida</label><input class="form-control mb-3" id="unidad_medida" name="unidad_medida" maxlength="40" placeholder="Ej.: unidad, kg, litro" required>
                    <label class="form-label" for="cantidad">Cantidad inicial</label><input class="form-control mb-3" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" id="cantidad" name="cantidad" value="0" required>
                    <?php if ($esAdministrador): ?>
                        <label class="form-label" for="id_sede">Sede</label>
                        <select class="form-select mb-4" id="id_sede" name="id_sede" required>
                            <option value="" selected disabled>Selecciona una sede</option>
                            <?php foreach ($sedes as $sede): ?>
                                <?php if (is_array($sede) && isset($sede['id'], $sede['nombre'])): ?>
                                    <option value="<?= (int) $sede['id'] ?>"><?= htmlspecialchars((string) $sede['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <p class="form-text mb-4">Este insumo se registrará en tu sede asignada.</p>
                    <?php endif; ?>
                    <div class="d-flex gap-2"><button type="submit" class="btn acopio-primary-button">Registrar insumo</button><a href="index.php" class="btn btn-outline-secondary">Volver</a></div>
                </form>
            </div></section>
        </div></div>
    </main>
    <script src="js/numeric-only.js?v=<?= filemtime(__DIR__ . '/js/numeric-only.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

    <?php include '../componentes_grupales/asistente_flotante.php'; ?>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
</body>
</html>
