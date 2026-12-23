<?php
// Cargar las funciones de autenticación y la sesión de Acopio
require_once __DIR__ . '/auth.php';

// Permitir el registro únicamente mediante solicitudes POST
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

// Validar que el formulario provenga de la sesión actual
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
$tokenRecibido = (string) ($_POST['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
    // Guardar el error para mostrarlo en el formulario de registro
    $_SESSION['auth_error'] = 'La sesión expiró. Inténtalo de nuevo.';
    header('Location: ../../views/acopio/login.php?modo=registro');
    exit();
}

// Leer y normalizar los datos recibidos del formulario
$nombre = trim((string) ($_POST['name'] ?? ''));
$correo = strtolower(trim((string) ($_POST['email'] ?? '')));
$contrasena = (string) ($_POST['password'] ?? '');
$confirmacion = (string) ($_POST['password_confirm'] ?? '');

// Validar que el nombre solo contenga letras y espacios, y que el correo sea válido
if (preg_match('/\A(?=.{1,100}\z)[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*\z/u', $nombre) !== 1
    || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['auth_error'] = 'Ingresa un nombre y un correo electrónico válidos.';
    header('Location: ../../views/acopio/login.php?modo=registro');
    exit();
}

$caracteresContrasena = preg_match_all('/./us', $contrasena);
// Comprobar que la contraseña tenga entre 8 y 12 caracteres
if ($caracteresContrasena === false || $caracteresContrasena < 8 || $caracteresContrasena > 12) {
    $_SESSION['auth_error'] = 'La contraseña debe tener entre 8 y 12 caracteres.';
    header('Location: ../../views/acopio/login.php?modo=registro');
    exit();
}

// Asegurarse de que ambas contraseñas coincidan
if (!hash_equals($contrasena, $confirmacion)) {
    $_SESSION['auth_error'] = 'La confirmación de contraseña no coincide.';
    header('Location: ../../views/acopio/login.php?modo=registro');
    exit();
}

try {
    $sedesDisponibles = leerSedesAcopio();
} catch (RuntimeException $error) {
    http_response_code(500);
    exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}
$sedeSeleccionada = null;
if ($sedesDisponibles !== []) {
    $sedeIdRecibida = filter_var($_POST['sede_id'] ?? null, FILTER_VALIDATE_INT);
    foreach ($sedesDisponibles as $sedeDisponible) {
        if ($sedeIdRecibida !== false && (int) $sedeDisponible['id'] === $sedeIdRecibida) {
            $sedeSeleccionada = $sedeDisponible;
            break;
        }
    }
    if ($sedeSeleccionada === null) {
        $_SESSION['auth_error'] = 'Selecciona una sede válida para crear tu cuenta.';
        header('Location: ../../views/acopio/login.php?modo=registro');
        exit();
    }
}

// Abrir y bloquear el archivo de usuarios para evitar escrituras simultáneas
$archivoUsuarios = fopen(rutaUsuariosAcopio(), 'c+');
if ($archivoUsuarios === false || !flock($archivoUsuarios, LOCK_EX)) {
    if (is_resource($archivoUsuarios)) {
        fclose($archivoUsuarios);
    }
    http_response_code(500);
    exit('No fue posible acceder a las cuentas de usuario.');
}

// Leer las cuentas existentes y decodificar su contenido JSON
rewind($archivoUsuarios);
$contenido = stream_get_contents($archivoUsuarios);
$usuarios = $contenido !== false ? json_decode($contenido, true) : null;
// Cerrar el archivo y responder con error si los datos no forman una lista válida
if (!is_array($usuarios) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code(500);
    exit('El archivo de usuarios no contiene JSON válido.');
}

// Evitar crear otra cuenta con una dirección de correo ya registrada
foreach ($usuarios as $usuarioExistente) {
    if (is_array($usuarioExistente)
        && strtolower(trim((string) ($usuarioExistente['email'] ?? ''))) === $correo) {
        flock($archivoUsuarios, LOCK_UN);
        fclose($archivoUsuarios);
        $_SESSION['auth_error'] = 'Ya existe una cuenta con ese correo electrónico.';
        header('Location: ../../views/acopio/login.php?modo=registro');
        exit();
    }
}

// Guardar la contraseña como hash en lugar de almacenar el texto original
$hash = password_hash($contrasena, PASSWORD_DEFAULT);
if ($hash === false) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code(500);
    exit('No fue posible proteger la contraseña de la cuenta.');
}

// Preparar el registro del nuevo usuario con sus datos iniciales y rol predeterminado
$nuevoUsuario = [
    'id' => bin2hex(random_bytes(8)),
    'name' => $nombre,
    'password' => $hash,
    'email' => $correo,
    'tipo' => '1',
    'role' => 'Usuario',
    'bio' => '',
    'sede_id' => $sedeSeleccionada !== null ? (int) $sedeSeleccionada['id'] : null,
];
$usuarios[] = $nuevoUsuario;
// Convertir la lista actualizada de usuarios a JSON legible
$jsonUsuarios = json_encode(
    $usuarios,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

// Reemplazar el contenido del archivo y comprobar que todos los datos se escriban
if ($jsonUsuarios === false
    || !ftruncate($archivoUsuarios, 0)
    || !rewind($archivoUsuarios)
    || fwrite($archivoUsuarios, $jsonUsuarios) !== strlen($jsonUsuarios)
    || !fflush($archivoUsuarios)) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code(500);
    exit('No fue posible guardar la nueva cuenta.');
}

// Liberar el bloqueo y cerrar el archivo después de guardar la cuenta
flock($archivoUsuarios, LOCK_UN);
fclose($archivoUsuarios);

// Iniciar sesión con la nueva cuenta y renovar el identificador de sesión
session_regenerate_id(true);
$_SESSION['user'] = [
    'id' => $nuevoUsuario['id'],
    'name' => $nuevoUsuario['name'],
    'email' => $nuevoUsuario['email'],
    'role' => $nuevoUsuario['role'],
    'sede_id' => $nuevoUsuario['sede_id'],
    'sede_name' => (string) ($sedeSeleccionada['nombre'] ?? ''),
    'sede_estado' => (string) ($sedeSeleccionada['estado'] ?? ''),
];
// Mantener los datos de sesión usados por la autenticación y generar otro token CSRF
$_SESSION['email'] = $nuevoUsuario['email'];
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
// Eliminar cualquier error de autenticación previo antes de continuar
unset($_SESSION['auth_error']);

// Dirigir al usuario recién registrado al panel de Acopio
header('Location: ../../views/acopio/index.php');
exit();
