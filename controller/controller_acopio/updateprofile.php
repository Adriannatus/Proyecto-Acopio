<?php
// Cargar las funciones de autenticación y la sesión de Acopio
require_once __DIR__ . '/auth.php';

// Devolver las respuestas del controlador en formato JSON
header('Content-Type: application/json; charset=utf-8');

// Centralizar el envío de respuestas JSON con su código HTTP
$responder = static function (int $codigo, array $respuesta): void {
    http_response_code($codigo);
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit();
};

// Aceptar únicamente solicitudes POST para actualizar el perfil
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    $responder(405, ['status' => 'error', 'mensaje' => 'Método no permitido.']);
}
// Validar el token CSRF incluido en el formulario
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
$tokenRecibido = (string) ($_POST['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
    $responder(403, ['status' => 'error', 'mensaje' => 'La sesión expiró. Recarga la página e inténtalo de nuevo.']);
}

// Obtener el correo de la sesión y comprobar que el usuario inició sesión
$correoActual = strtolower(trim((string) ($_SESSION['user']['email'] ?? $_SESSION['email'] ?? '')));
if ($correoActual === '') {
    $responder(403, ['status' => 'error', 'mensaje' => 'Inicia sesión para actualizar tu perfil.']);
}

// Leer y normalizar los datos del perfil enviados por el formulario
$nombre = trim((string) ($_POST['name'] ?? ''));
$correoNuevo = strtolower(trim((string) ($_POST['email'] ?? '')));
$bio = trim((string) ($_POST['bio'] ?? ''));
$contrasenaActual = (string) ($_POST['current_password'] ?? '');
$contrasenaNueva = (string) ($_POST['new_password'] ?? '');
$confirmacionContrasena = (string) ($_POST['password_confirm'] ?? '');
// Determinar si el formulario solicita también cambiar la contraseña
$cambiarContrasena = $contrasenaNueva !== '' || $confirmacionContrasena !== '';

// Validar los campos básicos del perfil
if ($nombre === '' || mb_strlen($nombre) > 100 || !filter_var($correoNuevo, FILTER_VALIDATE_EMAIL)) {
    $responder(422, ['status' => 'error', 'mensaje' => 'Ingresa un nombre y un correo electrónico válidos.']);
}
if (mb_strlen($bio) > 500) {
    $responder(422, ['status' => 'error', 'mensaje' => 'La descripción no puede superar los 500 caracteres.']);
}
// Si se solicitó cambiar la contraseña, comprobar los campos y la confirmación
if ($cambiarContrasena) {
    if ($contrasenaActual === '' || $contrasenaNueva === '') {
        $responder(422, ['status' => 'error', 'mensaje' => 'Ingresa tu contraseña actual y una nueva contraseña completa.']);
    }
    if (strlen($contrasenaNueva) < 8 || strlen($contrasenaNueva) > 72) {
        $responder(422, ['status' => 'error', 'mensaje' => 'La nueva contraseña debe tener entre 8 y 72 caracteres.']);
    }
    if (!hash_equals($contrasenaNueva, $confirmacionContrasena)) {
        $responder(422, ['status' => 'error', 'mensaje' => 'La confirmación de contraseña no coincide.']);
    }
}

// Definir los tipos de imagen aceptados y procesar la foto si se envió una
$archivoFoto = $_FILES['avatar'] ?? null;
$extensionesImagen = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];
$extensionFoto = null;
if (is_array($archivoFoto) && ($archivoFoto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if (($archivoFoto['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $responder(422, ['status' => 'error', 'mensaje' => 'No fue posible recibir la foto. Intenta subirla nuevamente.']);
    }
    if (($archivoFoto['size'] ?? 0) > 2 * 1024 * 1024 || !is_uploaded_file($archivoFoto['tmp_name'] ?? '')) {
        $responder(422, ['status' => 'error', 'mensaje' => 'La foto debe pesar como máximo 2 MB.']);
    }

    // Comprobar el tipo MIME real y que el archivo sea una imagen válida
    $informacionImagen = @getimagesize($archivoFoto['tmp_name']);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $tipoImagen = $finfo->file($archivoFoto['tmp_name']);
    if ($informacionImagen === false
        || !isset($extensionesImagen[$tipoImagen])
        || ($informacionImagen['mime'] ?? '') !== $tipoImagen) {
        $responder(422, ['status' => 'error', 'mensaje' => 'La foto debe ser una imagen JPG, PNG o WEBP válida.']);
    }
    $extensionFoto = $extensionesImagen[$tipoImagen];
}

// Abrir y bloquear el archivo de cuentas para actualizar los datos del usuario
$rutaUsuarios = rutaUsuariosAcopio();
$archivoUsuarios = fopen($rutaUsuarios, 'c+');
if ($archivoUsuarios === false || !flock($archivoUsuarios, LOCK_EX)) {
    if (is_resource($archivoUsuarios)) {
        fclose($archivoUsuarios);
    }
    $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible acceder a las cuentas de usuario.']);
}

// Leer y decodificar las cuentas almacenadas
rewind($archivoUsuarios);
$contenido = stream_get_contents($archivoUsuarios);
$usuarios = $contenido !== false ? json_decode($contenido, true) : null;
if (!is_array($usuarios) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    $responder(500, ['status' => 'error', 'mensaje' => 'El archivo de usuarios no contiene JSON válido.']);
}

// Localizar la cuenta actual y comprobar que el nuevo correo no pertenezca a otra cuenta
$indiceUsuario = null;
foreach ($usuarios as $indice => $usuario) {
    if (!is_array($usuario)) {
        continue;
    }
    $correoUsuario = strtolower(trim((string) ($usuario['email'] ?? '')));
    if ($correoUsuario === $correoNuevo && $correoUsuario !== $correoActual) {
        flock($archivoUsuarios, LOCK_UN);
        fclose($archivoUsuarios);
        $responder(409, ['status' => 'error', 'mensaje' => 'Ese correo ya está asociado a otra cuenta.']);
    }
    if ($correoUsuario === $correoActual) {
        $indiceUsuario = $indice;
    }
}

if ($indiceUsuario === null) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    $responder(404, ['status' => 'error', 'mensaje' => 'No se encontró la cuenta de la sesión actual.']);
}
$requiereCambioContrasena = !empty($usuarios[$indiceUsuario]['must_change_password']);
if ($requiereCambioContrasena && strlen($contrasenaNueva) < 12) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    $responder(422, ['status' => 'error', 'mensaje' => 'La nueva contraseña debe tener al menos 12 caracteres.']);
}
if ($requiereCambioContrasena && !$cambiarContrasena) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    $responder(422, ['status' => 'error', 'mensaje' => 'Debes cambiar la contraseña temporal antes de guardar el perfil.']);
}

// Verificar la contraseña actual y generar un hash nuevo si se solicitó cambiarla
if ($cambiarContrasena) {
    $hashActual = (string) ($usuarios[$indiceUsuario]['password'] ?? '');
    $informacionClave = $hashActual !== '' ? password_get_info($hashActual) : ['algo' => 0];
    $esClaveHasheada = !empty($informacionClave['algo']);
    $contrasenaActualValida = $esClaveHasheada
        ? password_verify($contrasenaActual, $hashActual)
        : ($hashActual !== '' && hash_equals($hashActual, $contrasenaActual));
    if (!$contrasenaActualValida) {
        flock($archivoUsuarios, LOCK_UN);
        fclose($archivoUsuarios);
        $responder(403, ['status' => 'error', 'mensaje' => 'La contraseña actual no es correcta.']);
    }

    $hashNuevo = password_hash($contrasenaNueva, PASSWORD_DEFAULT);
    if ($hashNuevo === false) {
        flock($archivoUsuarios, LOCK_UN);
        fclose($archivoUsuarios);
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible proteger la nueva contraseña.']);
    }
    $usuarios[$indiceUsuario]['password'] = $hashNuevo;
    unset($usuarios[$indiceUsuario]['must_change_password']);
}

// Guardar la foto validada con un nombre generado y actualizar la ruta del perfil
$rutaFotoNueva = null;
$archivoFotoNuevo = null;
if ($extensionFoto !== null && is_array($archivoFoto)) {
    $directorioFotos = __DIR__ . '/../../public/uploads/acopio/avatars';
    if (!is_dir($directorioFotos) && !mkdir($directorioFotos, 0755, true) && !is_dir($directorioFotos)) {
        flock($archivoUsuarios, LOCK_UN);
        fclose($archivoUsuarios);
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible preparar el almacenamiento de fotos.']);
    }

    $nombreFoto = bin2hex(random_bytes(16)) . '.' . $extensionFoto;
    $archivoFotoNuevo = $directorioFotos . DIRECTORY_SEPARATOR . $nombreFoto;
    if (!move_uploaded_file($archivoFoto['tmp_name'], $archivoFotoNuevo)) {
        flock($archivoUsuarios, LOCK_UN);
        fclose($archivoUsuarios);
        $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible guardar la foto de perfil.']);
    }
    $rutaFotoNueva = 'public/uploads/acopio/avatars/' . $nombreFoto;
    $usuarios[$indiceUsuario]['avatar'] = $rutaFotoNueva;
}

// Actualizar los campos del perfil y serializar la lista de usuarios
$usuarios[$indiceUsuario]['name'] = $nombre;
$usuarios[$indiceUsuario]['email'] = $correoNuevo;
$usuarios[$indiceUsuario]['bio'] = $bio;
$jsonUsuarios = json_encode(
    $usuarios,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

// Escribir los cambios; si falla, eliminar la foto que se acaba de subir
if ($jsonUsuarios === false
    || !ftruncate($archivoUsuarios, 0)
    || !rewind($archivoUsuarios)
    || fwrite($archivoUsuarios, $jsonUsuarios) !== strlen($jsonUsuarios)
    || !fflush($archivoUsuarios)) {
    if ($archivoFotoNuevo !== null && is_file($archivoFotoNuevo)) {
        unlink($archivoFotoNuevo);
    }
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    $responder(500, ['status' => 'error', 'mensaje' => 'No fue posible guardar los cambios del perfil.']);
}

// Liberar el bloqueo y cerrar el archivo después de guardar el perfil
flock($archivoUsuarios, LOCK_UN);
fclose($archivoUsuarios);

// Sincronizar los datos actualizados con la sesión activa
$_SESSION['user']['name'] = $nombre;
$_SESSION['user']['email'] = $correoNuevo;
$_SESSION['user']['must_change_password'] = false;
$_SESSION['email'] = $correoNuevo;
// Devolver el resultado y los datos necesarios para actualizar la interfaz
$responder(200, [
    'status' => 'ok',
    'mensaje' => 'Perfil actualizado correctamente.',
    'usuario' => [
        'name' => $nombre,
        'email' => $correoNuevo,
        'avatar' => $rutaFotoNueva ?? ($usuarios[$indiceUsuario]['avatar'] ?? ''),
        'must_change_password' => false,
    ],
]);
