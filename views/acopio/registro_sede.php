<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
$usuarioActual = obtenerUsuarioActual();
if (!esAdministradorAcopio($usuarioActual) || !empty($usuarioActual['must_change_password'])) {
    http_response_code(403);
    exit('Solo el administrador puede registrar sedes.');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrar sede | Acopio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body id="bodyacopio" class="acopio-management-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <header class="page-header"><div class="container"><p class="acopio-dashboard-eyebrow">Administración</p><h1>Registrar sede</h1><p class="subtitle">Completa los datos de la nueva sede</p></div></header>
    <main class="container py-4">
        <div class="row justify-content-center"><div class="col-lg-8">
            <section class="card"><div class="card-header">Datos de la sede</div><div class="card-body">
                <form action="../../controller/controller_acopio/registro_sede.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <label class="form-label" for="nombre">Nombre de la sede</label><input class="form-control mb-3" id="nombre" name="nombre" maxlength="100" required>
                    <label class="form-label" for="estado">Estado</label>
                    <select class="form-select mb-3" id="estado" name="estado" required>
                        <option value="" selected disabled>Selecciona un estado</option>
                        <?php foreach (['Amazonas','Anzoátegui','Apure','Aragua','Barinas','Bolívar','Carabobo','Cojedes','Delta Amacuro','Falcón','Guárico','La Guaira','Lara','Mérida','Miranda','Monagas','Nueva Esparta','Portuguesa','Sucre','Táchira','Trujillo','Yaracuy','Zulia','Distrito Capital'] as $estado): ?>
                            <option value="<?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label" for="ubicacion">Ubicación</label><input class="form-control mb-3" id="ubicacion" name="ubicacion" maxlength="160" required>
                    <div class="mb-3">
                        <label class="form-label" for="stockt">Stock total</label><input class="form-control" type="text" inputmode="numeric" pattern="[0-9]*" data-numeric-only data-min="0" id="stockt" name="stockt" value="0" required>
                    </div>
                    <label class="form-label" for="contacto">Contacto</label><input class="form-control mb-4" id="contacto" name="contacto" maxlength="160" placeholder="Correo o teléfono" required>
                    <div class="d-flex gap-2"><button class="btn acopio-primary-button" type="submit">Registrar sede</button><a href="index.php" class="btn btn-outline-secondary">Volver</a></div>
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
