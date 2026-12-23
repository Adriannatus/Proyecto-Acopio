<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';
$usuarioNav = obtenerUsuarioActual(null, false);
$paginaAcopio = basename($_SERVER['PHP_SELF'] ?? '');
$paginasGestionInsumos = ['inventario.php', 'actualizar_inventario.php', 'solicitudes.php'];
$paginasAdministracion = ['administracion.php', 'registro_sede.php', 'reportes.php'];
?>
<nav class="navbar navbar-expand-xl acopio-navbar" aria-label="Navegación principal">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php" aria-label="Grupo IEH, módulo de Acopio">
            <img class="navbar-brand-icon" src="../../public/Imagenes_grupales/remii-logo.png" alt="">
            <span class="navbar-brand-name">Grupo IEH</span>
            <span class="navbar-brand-section">Acopio</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAcopio" aria-controls="navbarAcopio" aria-expanded="false" aria-label="Abrir navegación">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarAcopio">
            <ul class="navbar-nav me-auto mb-2 mb-xl-0">
                <!--<li class="nav-item"><a class="nav-link" href="registro_insumo.php" <?= $paginaAcopio === 'registro_insumo.php' ? 'aria-current="page"' : '' ?>>Registrar insumo</a></li>-->
                <li class="nav-item dropdown">
                    <button class="nav-link dropdown-toggle <?= in_array($paginaAcopio, $paginasGestionInsumos, true) ? 'is-current' : '' ?>" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Gestión
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="inventario.php" <?= $paginaAcopio === 'inventario.php' ? 'aria-current="page"' : '' ?>>Inventario</a></li>
                        <li><a class="dropdown-item" href="actualizar_inventario.php" <?= $paginaAcopio === 'actualizar_inventario.php' ? 'aria-current="page"' : '' ?>>Movimientos</a></li>
                        <li><a class="dropdown-item" href="solicitudes.php" <?= $paginaAcopio === 'solicitudes.php' ? 'aria-current="page"' : '' ?>>Solicitudes</a></li>
                    </ul>
                </li>
                <?php if (esAdministradorAcopio($usuarioNav) && empty($usuarioNav['must_change_password'])): ?>
                    <li class="nav-item dropdown">
                        <button class="nav-link dropdown-toggle <?= in_array($paginaAcopio, $paginasAdministracion, true) ? 'is-current' : '' ?>" type="button" data-bs-toggle="dropdown" aria-expanded="false">Administración</button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="administracion.php" <?= $paginaAcopio === 'administracion.php' ? 'aria-current="page"' : '' ?>>Gestionar sedes</a></li>
                            <li><a class="dropdown-item" href="administracion.php#usuarios">Administrar usuarios</a></li>
                            <li><a class="dropdown-item" href="registro_sede.php" <?= $paginaAcopio === 'registro_sede.php' ? 'aria-current="page"' : '' ?>>Registrar sede</a></li>
                            <li><a class="dropdown-item" href="reportes.php" <?= $paginaAcopio === 'reportes.php' ? 'aria-current="page"' : '' ?>>Reportes</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="sedes_por_estado.php" <?= $paginaAcopio === 'sedes_por_estado.php' ? 'aria-current="page"' : '' ?>>Sedes</a></li>
            </ul>
            <ul class="navbar-nav ms-auto mb-2 mb-xl-0">
                <li class="nav-item"><a class="nav-link" href="../mapa/index.php">Mapa sísmico</a></li>
                <li class="nav-item"><a class="nav-link" href="../ludo/index.php">Aprende y practica</a></li>
            </ul>
            <div class="acopio-navbar-account">
                <?php if (!empty($usuarioNav['name'])): ?>
                    <span class="acopio-navbar-user"><?= htmlspecialchars((string) $usuarioNav['name'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <a href="perfil.php" class="nav-link acopio-profile-link" <?= $paginaAcopio === 'perfil.php' ? 'aria-current="page"' : '' ?>>Perfil</a>
                <a href="../../controller/controller_acopio/cerrar-sesion.php" class="btn acopio-logout">Cerrar sesión</a>
            </div>
        </div>
    </div>
</nav>
<script>
    (() => {
        const scrollKey = 'grupoIehAcopioScroll';
        const savedPosition = sessionStorage.getItem(scrollKey);
        if (savedPosition !== null) {
            sessionStorage.removeItem(scrollKey);
            try {
                const position = JSON.parse(savedPosition);
                if (Number.isFinite(position.x) && Number.isFinite(position.y)) {
                    requestAnimationFrame(() => requestAnimationFrame(() => window.scrollTo(position.x, position.y)));
                }
            } catch (error) {
                console.error('No fue posible restaurar la posición de la página.', error);
            }
        }

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') {
                return;
            }
            sessionStorage.setItem(scrollKey, JSON.stringify({ x: window.scrollX, y: window.scrollY }));
        });
    })();
</script>
