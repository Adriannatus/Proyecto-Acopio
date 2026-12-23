<?php
//ruta absoluta al archivo JSON de usuarios
require_once __DIR__ . '/../../controller/controller_acopio/auth.php';

//optener el usuario actual de la sesión
$usuarioSesion = obtenerUsuarioActual(null, false);
//comprobar si el usuario ya ha iniciado sesión, si es así redirigir a index.php
if ($usuarioSesion !== []) {
    header('Location: index.php');
    exit();
}
//variables de sesion son eliminadas para evitar que se mantengan datos de sesiones anteriores
unset($_SESSION['user'], $_SESSION['email'], $_SESSION['username'], $_SESSION['name'], $_SESSION['usuario']);
// Determinar si se debe mostrar el formulario de registro o el de inicio de sesión
$modoRegistro = ($_GET['modo'] ?? '') === 'registro';
$sedesDisponibles = [];
if ($modoRegistro) {
    try {
        $sedesDisponibles = leerSedesAcopio();
    } catch (RuntimeException $error) {
        http_response_code(500);
        exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
}
//comprobar si el token CSRF ya existe en la sesión, si no, generar uno nuevo 

// Es para evitar ataques de falsificación de solicitudes entre sitios (CSRF) en los formularios de inicio de sesión y registro
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Recuperar el mensaje de error de autenticación guardado en la sesión
$mensajeError = $_SESSION['auth_error'] ?? '';
// Eliminar el mensaje para que solo se muestre una vez
unset($_SESSION['auth_error']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#939c81">
    <title><?= $modoRegistro ? 'Crear cuenta' : 'Iniciar sesión' ?> | Acopio</title>
    <link rel="stylesheet" href="../../public/Style_acopio/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_acopio/style.css') ?>">
</head>
<body class="acopio-auth-page">
    <main class="acopio-auth-layout">
        <section class="acopio-auth-aside" aria-label="Acopio">
            <a class="acopio-auth-brand" href="login.php" aria-label="Acopio, inicio">
                <span>ACOPIO<span>.</span></span>
            </a>
            <div class="acopio-auth-aside-copy">
                <p class="acopio-auth-eyebrow">Gestión de suministros</p>
                <h1>Organizamos recursos.<br><span>Conectamos comunidades.</span></h1>
                <p>Nos aseguramos de que cada persona obtenga lo que necesita.</p>
            </div>
            <div class="acopio-auth-decoration" aria-hidden="true">
                <span></span><span></span><span></span>
            </div>
            <p class="acopio-auth-aside-foot">Una gestión más cercana, transparente y colaborativa.</p>
        </section>

        <section class="acopio-auth-panel">
            <div class="acopio-auth-card">
                <div class="acopio-auth-card-logo">
                    <img src="../../public/Imagenes_grupales/remii-logo.png" alt="Remii, mascota de Grupo IEH">
                </div>
                <div class="acopio-auth-mobile-brand">
                    <a class="acopio-auth-brand" href="login.php" aria-label="Acopio, inicio">
                        <span>ACOPIO<span>.</span></span>
                    </a>
                </div>
                <p class="acopio-auth-eyebrow"><?= $modoRegistro ? 'Únete a Acopio' : 'Tu espacio de trabajo' ?></p>
                <h2><?= $modoRegistro ? 'Crea tu cuenta' : 'Qué bueno verte' ?></h2>
                <p class="acopio-auth-intro">
                    <?= $modoRegistro ? 'Completa tus datos para comenzar.' : 'Inicia sesión para continuar.' ?>
                </p>

                <?php if ($mensajeError !== ''): ?>
                    <p class="acopio-auth-error" role="alert"><?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <?php if ($modoRegistro): ?>
                    <form action="../../controller/controller_acopio/crear_usuario.php" method="post" class="acopio-auth-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <label for="name">Nombre completo</label>
                        <input id="name" name="name" type="text" autocomplete="name" required maxlength="100" pattern="[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*" title="Usa solo letras y espacios." placeholder="Tu nombre">
                        <script>
                            document.getElementById('name').addEventListener('input', function () {
                                this.value = this.value.replace(/[^\p{L}\p{M} ]/gu, '');
                            });
                        </script>

                        <label for="email">Correo electrónico</label>
                        <input id="email" name="email" type="email" autocomplete="email" required maxlength="254" placeholder="nombre@correo.com">

                        <label for="password">Contraseña</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="12" placeholder="Entre 8 y 12 caracteres">

                        <label for="password_confirm">Confirma tu contraseña</label>
                        <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required minlength="8" maxlength="12" placeholder="Repite tu contraseña">

                        <?php if ($sedesDisponibles !== []): ?>
                            <label for="registro-sede">Sede a la que perteneces</label>
                            <select id="registro-sede" name="sede_id" required>
                                <option value="" selected disabled>Selecciona una sede</option>
                                <?php foreach ($sedesDisponibles as $sede): ?>
                                    <option value="<?= htmlspecialchars((string) $sede['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $sede['nombre'], ENT_QUOTES, 'UTF-8') ?><?= !empty($sede['estado']) ? ' · ' . htmlspecialchars((string) $sede['estado'], ENT_QUOTES, 'UTF-8') : '' ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <p class="acopio-auth-intro">Aún no hay sedes registradas. Podrás asociar una sede después.</p>
                        <?php endif; ?>

                        <button type="submit">Crear cuenta</button>
                    </form>
                    <p class="acopio-auth-switch">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
                <?php else: ?>
                    <form action="../../controller/controller_acopio/login.php" method="post" class="acopio-auth-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <label for="email">Correo electrónico</label>
                        <input id="email" name="email" type="email" autocomplete="username" required maxlength="254" placeholder="nombre@correo.com">

                        <label for="password">Contraseña</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Tu contraseña">

                        <button type="submit">Iniciar sesión <span aria-hidden="true">→</span></button>
                    </form>
                    <p class="acopio-auth-switch">¿Primera vez por aquí? <a href="login.php?modo=registro">Crea una cuenta</a></p>
                <?php endif; ?>
                <p class="acopio-auth-footnote">Al continuar, tus datos se guardan de forma segura en Acopio.</p>
            </div>
        </section>
    </main>

    <?php include '../componentes_grupales/asistente_flotante.php'; ?>
</body>
</html>
