<?php
require_once __DIR__ . '/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

$usuarioActual = obtenerUsuarioActual(null, false);
if ($usuarioActual === [] || !esAdministradorAcopio($usuarioActual)) {
    http_response_code(403);
    exit('Solo el administrador puede limpiar el historial de movimientos.');
}
if (!empty($usuarioActual['must_change_password'])) {
    http_response_code(403);
    exit('Cambia la contraseña temporal antes de limpiar el historial.');
}

$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga la página e inténtalo de nuevo.');
}
if ((string) ($_POST['confirmar_limpieza'] ?? '') !== '1') {
    http_response_code(422);
    exit('Confirma la limpieza del historial de movimientos.');
}

$rutaMovimientos = __DIR__ . '/../../data/data_acopio/movimientos.json';
$archivoMovimientos = fopen($rutaMovimientos, 'c+');
if ($archivoMovimientos === false) {
    http_response_code(500);
    exit('No fue posible acceder al historial de movimientos.');
}
if (!flock($archivoMovimientos, LOCK_EX)) {
    fclose($archivoMovimientos);
    http_response_code(500);
    exit('No fue posible bloquear el historial de movimientos.');
}

rewind($archivoMovimientos);
$contenidoOriginal = stream_get_contents($archivoMovimientos);
$movimientos = $contenidoOriginal !== false ? json_decode($contenidoOriginal, true) : null;
if (!is_array($movimientos) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivoMovimientos, LOCK_UN);
    fclose($archivoMovimientos);
    http_response_code(500);
    exit('El historial de movimientos contiene JSON inválido; no se realizaron cambios.');
}

$guardado = ftruncate($archivoMovimientos, 0)
    && rewind($archivoMovimientos)
    && fwrite($archivoMovimientos, '[]') === 2
    && fflush($archivoMovimientos);
if (!$guardado) {
    $restaurado = ftruncate($archivoMovimientos, 0)
        && rewind($archivoMovimientos)
        && fwrite($archivoMovimientos, (string) $contenidoOriginal) === strlen((string) $contenidoOriginal)
        && fflush($archivoMovimientos);
    flock($archivoMovimientos, LOCK_UN);
    fclose($archivoMovimientos);
    http_response_code(500);
    exit($restaurado
        ? 'No fue posible limpiar el historial. Los datos anteriores fueron restaurados.'
        : 'No fue posible limpiar ni restaurar el historial. Verifica el archivo de movimientos.');
}

flock($archivoMovimientos, LOCK_UN);
fclose($archivoMovimientos);
$_SESSION['movimientos_success'] = 'El historial de movimientos se limpió correctamente.';
header('Location: ../../views/acopio/reportes.php?reporte=movimientos');
exit();
