<?php
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';

// Obtener los datos del usuario autenticado y exigir acceso a la página
$usuarioActual = obtenerUsuarioActual(null, true);
$requiereCambioContrasena = !empty($usuarioActual['must_change_password']);
try {
    $sedesDisponibles = leerSedesAcopio();
} catch (RuntimeException $error) {
    http_response_code(500);
    exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}
$sedeUsuario = null;
foreach ($sedesDisponibles as $sede) {
    if (isset($usuarioActual['sede_id']) && (int) $sede['id'] === (int) $usuarioActual['sede_id']) {
        $sedeUsuario = $sede;
        break;
    }
}
// Crear el token CSRF que se enviará junto con los cambios del perfil
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Escapar los datos del perfil antes de mostrarlos en el HTML
$nombreVal = htmlspecialchars((string) ($usuarioActual['name'] ?? ''), ENT_QUOTES, 'UTF-8');
$emailVal = htmlspecialchars((string) ($usuarioActual['email'] ?? ''), ENT_QUOTES, 'UTF-8');
$bioVal = htmlspecialchars((string) ($usuarioActual['bio'] ?? ''), ENT_QUOTES, 'UTF-8');
$avatarRuta = (string) ($usuarioActual['avatar'] ?? '');
// Preparar la ruta pública del avatar solo cuando el usuario tiene uno guardado
$avatarVal = $avatarRuta !== ''
    ? '../../' . htmlspecialchars(ltrim($avatarRuta, '/'), ENT_QUOTES, 'UTF-8')
    : '';
$rolVal = htmlspecialchars(
    (string) ($usuarioActual['role'] ?? $usuarioActual['tipo'] ?? 'Usuario'),
    ENT_QUOTES,
    'UTF-8'
);
$sedeNombreVal = $sedeUsuario !== null
    ? htmlspecialchars((string) $sedeUsuario['nombre'], ENT_QUOTES, 'UTF-8')
    : 'Sin sede asignada';
$sedeEstadoVal = $sedeUsuario !== null && !empty($sedeUsuario['estado'])
    ? htmlspecialchars((string) $sedeUsuario['estado'], ENT_QUOTES, 'UTF-8')
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <title>Mi perfil | Acopio</title>
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body class="acopio-auth-page">
    <?php include __DIR__ . '/../componentes_grupales/navbaracopio.php'; ?>
    <main class="acopio-profile-card">
        <p class="acopio-auth-eyebrow">Cuenta de Acopio</p>
        <h1>Mi perfil</h1>
        <p class="acopio-profile-role">Rol: <?= $rolVal ?></p>
        <?php if ($requiereCambioContrasena): ?>
            <p class="alert alert-warning" role="alert">Antes de usar la administración, cambia la contraseña temporal por una exclusiva de al menos 12 caracteres.</p>
        <?php endif; ?>
        <section class="acopio-profile-site" aria-label="Sede asignada">
            <div>
                <span class="acopio-profile-site-label">Sede asignada</span>
                <strong><?= $sedeNombreVal ?></strong>
                <?php if ($sedeEstadoVal !== ''): ?><span><?= $sedeEstadoVal ?></span><?php endif; ?>
            </div>
            <a href="sedes_por_estado.php">Ver sedes e inventario</a>
        </section>

        <form id="perfil-form" class="acopio-auth-form" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="acopio-avatar-field">
                <?php if ($avatarVal !== ''): ?>
                    <img id="avatar-preview" class="acopio-avatar-preview" src="<?= $avatarVal ?>" alt="Foto de perfil actual">
                <?php else: ?>
                    <div id="avatar-preview" class="acopio-avatar-placeholder" aria-label="Sin foto de perfil">
                        <?= htmlspecialchars(mb_strtoupper(mb_substr((string) ($usuarioActual['name'] ?? 'U'), 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <div class="acopio-avatar-input">
                    <label for="avatar">Foto de perfil</label>
                    <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp">
                    <small>JPG, PNG o WEBP. Máximo 2 MB.</small>
                </div>
            </div>

            <label for="name">Nombre</label>
            <input id="name" name="name" value="<?= $nombreVal ?>" required maxlength="100">

            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" value="<?= $emailVal ?>" required maxlength="254">

            <label for="bio">Acerca de mí</label>
            <textarea id="bio" name="bio" rows="4" maxlength="500"><?= $bioVal ?></textarea>

            <div class="acopio-password-section">
                <h2>Cambiar contraseña</h2>
                <p><?= $requiereCambioContrasena ? 'Elige una contraseña exclusiva de al menos 12 caracteres.' : 'Déjalo en blanco si no deseas cambiarla.' ?></p>
                <label for="current_password">Contraseña actual</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" <?= $requiereCambioContrasena ? 'required' : '' ?>>

                <label for="new_password">Nueva contraseña</label>
                <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="<?= $requiereCambioContrasena ? '12' : '8' ?>" maxlength="72" <?= $requiereCambioContrasena ? 'required' : '' ?>>

                <label for="password_confirm">Confirma la nueva contraseña</label>
                <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="<?= $requiereCambioContrasena ? '12' : '8' ?>" maxlength="72" <?= $requiereCambioContrasena ? 'required' : '' ?>>
            </div>

            <button type="submit">Guardar cambios</button>
        </form>
        <p id="perfil-mensaje" class="acopio-profile-message" role="status" aria-live="polite"></p>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script>
        const perfilForm = document.getElementById('perfil-form');
        const perfilMensaje = document.getElementById('perfil-mensaje');
        const avatarInput = document.getElementById('avatar');
        const avatarPreview = document.getElementById('avatar-preview');

        // Mostrar una vista previa local cuando se selecciona un nuevo avatar
        avatarInput.addEventListener('change', () => {
            const archivo = avatarInput.files[0];
            if (!archivo) return;
            if (avatarPreview.tagName === 'IMG') {
                URL.revokeObjectURL(avatarPreview.src);
            } else {
                const imagen = document.createElement('img');
                imagen.id = 'avatar-preview';
                imagen.className = 'acopio-avatar-preview';
                imagen.alt = 'Vista previa de la foto de perfil';
                avatarPreview.replaceWith(imagen);
            }
            document.getElementById('avatar-preview').src = URL.createObjectURL(archivo);
        });

        // Enviar los datos del perfil sin recargar la página
        perfilForm.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            perfilMensaje.textContent = '';

            try {
                const respuesta = await fetch('../../controller/controller_acopio/updateprofile.php', {
                    method: 'POST',
                    body: new FormData(perfilForm)
                });
                const resultado = await respuesta.json();
                perfilMensaje.textContent = resultado.mensaje || 'No fue posible actualizar el perfil.';
                perfilMensaje.classList.toggle('is-error', !respuesta.ok || resultado.status !== 'ok');

                // Actualizar los campos y limpiar las contraseñas si el servidor confirma el cambio
                if (respuesta.ok && resultado.status === 'ok') {
                    if (<?= $requiereCambioContrasena ? 'true' : 'false' ?>) {
                        window.location.reload();
                        return;
                    }
                    document.getElementById('name').value = resultado.usuario.name;
                    document.getElementById('email').value = resultado.usuario.email;
                    document.getElementById('current_password').value = '';
                    document.getElementById('new_password').value = '';
                    document.getElementById('password_confirm').value = '';
                    if (resultado.usuario.avatar) {
                        const imagen = document.createElement('img');
                        imagen.id = 'avatar-preview';
                        imagen.className = 'acopio-avatar-preview';
                        imagen.alt = 'Foto de perfil actual';
                        imagen.src = `../../${resultado.usuario.avatar}`;
                        document.getElementById('avatar-preview').replaceWith(imagen);
                    }
                }
            } catch (error) {
                perfilMensaje.textContent = 'No fue posible conectar con el servidor.';
                perfilMensaje.classList.add('is-error');
            }
        });
    </script>

    <?php include '../componentes_grupales/asistente_flotante.php'; ?>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
</body>
</html>
