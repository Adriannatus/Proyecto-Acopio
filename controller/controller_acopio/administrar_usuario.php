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
    exit('No tienes permisos para administrar usuarios.');
}
if (!empty($usuarioActual['must_change_password'])) {
    http_response_code(403);
    exit('Cambia la contraseña temporal antes de administrar usuarios.');
}

$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga la página e inténtalo de nuevo.');
}

$accion = (string) ($_POST['accion_usuario'] ?? '');
$accionesPermitidas = ['designar_admin', 'retirar_admin', 'bloquear', 'desbloquear', 'eliminar'];
$identificador = trim((string) ($_POST['usuario_id'] ?? ''));
if (!in_array($accion, $accionesPermitidas, true) || $identificador === '' || strlen($identificador) > 254) {
    http_response_code(422);
    exit('La acción o la cuenta seleccionada no son válidas.');
}

$rutaUsuarios = rutaUsuariosAcopio();
$archivoUsuarios = fopen($rutaUsuarios, 'c+');
if ($archivoUsuarios === false) {
    http_response_code(500);
    exit('No fue posible acceder a las cuentas de usuario.');
}
if (!flock($archivoUsuarios, LOCK_EX)) {
    fclose($archivoUsuarios);
    http_response_code(500);
    exit('No fue posible bloquear las cuentas de usuario.');
}

rewind($archivoUsuarios);
$contenidoOriginal = stream_get_contents($archivoUsuarios);
$usuarios = $contenidoOriginal !== false ? json_decode($contenidoOriginal, true) : null;
$fallar = static function (int $codigo, string $mensaje) use ($archivoUsuarios): void {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code($codigo);
    exit($mensaje);
};
if (!is_array($usuarios) || json_last_error() !== JSON_ERROR_NONE) {
    $fallar(500, 'El archivo de usuarios no contiene JSON válido.');
}

$identificadorDeUsuario = static function (array $usuario): string {
    $id = trim((string) ($usuario['id'] ?? ''));
    return $id !== '' ? $id : 'email:' . strtolower(trim((string) ($usuario['email'] ?? '')));
};
$indiceObjetivo = null;
$identificadoresVistos = [];
foreach ($usuarios as $indice => $usuario) {
    if (!is_array($usuario)) {
        $fallar(500, 'El archivo de usuarios tiene un registro inválido.');
    }
    $identificadorUsuario = $identificadorDeUsuario($usuario);
    if ($identificadorUsuario === 'email:') {
        $fallar(500, 'Una cuenta no tiene un identificador válido.');
    }
    if (isset($identificadoresVistos[$identificadorUsuario])) {
        $fallar(500, 'El archivo de usuarios contiene identificadores duplicados.');
    }
    $identificadoresVistos[$identificadorUsuario] = true;
    if ($identificadorUsuario === $identificador && $indiceObjetivo === null) {
        $indiceObjetivo = $indice;
    }
}
if ($indiceObjetivo === null) {
    $fallar(404, 'La cuenta seleccionada ya no existe.');
}

$usuarioObjetivo = $usuarios[$indiceObjetivo];
$esUsuarioActual = (isset($usuarioActual['id']) && (string) $usuarioActual['id'] !== '')
    ? (string) $usuarioActual['id'] === (string) ($usuarioObjetivo['id'] ?? '')
    : strcasecmp(
        (string) ($usuarioActual['email'] ?? ''),
        (string) ($usuarioObjetivo['email'] ?? '')
    ) === 0;
if ($esUsuarioActual && in_array($accion, ['retirar_admin', 'bloquear', 'eliminar'], true)) {
    $fallar(409, 'No puedes retirar tus permisos, bloquear ni eliminar tu propia cuenta.');
}

$esAdminObjetivo = esAdministradorAcopio($usuarioObjetivo);
$estaBloqueado = !empty($usuarioObjetivo['blocked']);
$administradoresActivos = 0;
foreach ($usuarios as $usuario) {
    if (esAdministradorAcopio($usuario) && empty($usuario['blocked'])) {
        $administradoresActivos++;
    }
}
if ($esAdminObjetivo && !$estaBloqueado && $administradoresActivos <= 1
    && in_array($accion, ['retirar_admin', 'bloquear', 'eliminar'], true)) {
    $fallar(409, 'La acción dejaría el sistema sin un administrador activo.');
}

$mensaje = '';
switch ($accion) {
    case 'designar_admin':
        $usuarios[$indiceObjetivo]['role'] = 'Administrador';
        $usuarios[$indiceObjetivo]['tipo'] = '2';
        $mensaje = 'El usuario ahora tiene permisos de administrador.';
        break;
    case 'retirar_admin':
        if (!$esAdminObjetivo) {
            $fallar(409, 'La cuenta seleccionada no tiene permisos de administrador.');
        }
        $usuarios[$indiceObjetivo]['role'] = 'Usuario';
        $usuarios[$indiceObjetivo]['tipo'] = '1';
        $mensaje = 'Se retiraron los permisos de administrador.';
        break;
    case 'bloquear':
        if ($estaBloqueado) {
            $fallar(409, 'La cuenta seleccionada ya está bloqueada.');
        }
        $usuarios[$indiceObjetivo]['blocked'] = true;
        $mensaje = 'La cuenta se bloqueó y ya no puede iniciar sesión.';
        break;
    case 'desbloquear':
        if (!$estaBloqueado) {
            $fallar(409, 'La cuenta seleccionada ya está activa.');
        }
        $usuarios[$indiceObjetivo]['blocked'] = false;
        $mensaje = 'La cuenta se desbloqueó correctamente.';
        break;
    case 'eliminar':
        array_splice($usuarios, $indiceObjetivo, 1);
        $mensaje = 'La cuenta se eliminó. El historial de movimientos y solicitudes se conservó.';
        break;
}

$jsonUsuarios = json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($jsonUsuarios === false
    || !ftruncate($archivoUsuarios, 0)
    || !rewind($archivoUsuarios)
    || fwrite($archivoUsuarios, $jsonUsuarios) !== strlen($jsonUsuarios)
    || !fflush($archivoUsuarios)) {
    $restaurado = ftruncate($archivoUsuarios, 0)
        && rewind($archivoUsuarios)
        && fwrite($archivoUsuarios, (string) $contenidoOriginal) === strlen((string) $contenidoOriginal)
        && fflush($archivoUsuarios);
    $fallar(500, $restaurado
        ? 'No fue posible guardar los cambios de usuario. Se restauraron los datos anteriores.'
        : 'No fue posible guardar ni restaurar las cuentas. Verifica el archivo de usuarios.');
}

flock($archivoUsuarios, LOCK_UN);
fclose($archivoUsuarios);
$_SESSION['admin_success'] = $mensaje;
header('Location: ../../views/acopio/administracion.php');
exit();
