<?php
// Cargar las funciones de autenticación y la sesión de Acopio
require_once __DIR__ . '/auth.php';

// Aceptar únicamente solicitudes POST del formulario de inicio de sesión
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

// Comparar el token enviado con el token almacenado en la sesión
$tokenRecibido = (string) ($_POST['csrf_token'] ?? '');
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
    $_SESSION['auth_error'] = 'La sesión expiró. Inténtalo de nuevo.';
    header('Location: ../../views/acopio/login.php');
    exit();
}

// Normalizar el correo y obtener la contraseña recibida
$correo = strtolower(trim((string) ($_POST['email'] ?? '')));
$contrasena = (string) ($_POST['password'] ?? '');
// Comprobar que se haya enviado un correo válido y una contraseña
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $contrasena === '') {
    $_SESSION['auth_error'] = 'Ingresa un correo y una contraseña válidos.';
    header('Location: ../../views/acopio/login.php');
    exit();
}

// Abrir y bloquear el archivo de cuentas para leerlo de forma segura
$rutaUsuarios = rutaUsuariosAcopio();
$archivoUsuarios = fopen($rutaUsuarios, 'c+');
if ($archivoUsuarios === false || !flock($archivoUsuarios, LOCK_EX)) {
    if (is_resource($archivoUsuarios)) {
        fclose($archivoUsuarios);
    }
    http_response_code(500);
    exit('No fue posible acceder a las cuentas de usuario.');
}

// Leer y decodificar el contenido JSON con las cuentas registradas
rewind($archivoUsuarios);
$contenido = stream_get_contents($archivoUsuarios);
$usuarios = $contenido !== false ? json_decode($contenido, true) : null;
if (!is_array($usuarios) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code(500);
    exit('El archivo de usuarios no contiene JSON válido.');
}

// Buscar la cuenta que corresponde al correo enviado
$indiceUsuario = null;
foreach ($usuarios as $indice => $usuario) {
    if (is_array($usuario)
        && strtolower(trim((string) ($usuario['email'] ?? ''))) === $correo) {
        $indiceUsuario = $indice;
        break;
    }
}

// Obtener la contraseña almacenada y determinar si ya está protegida con hash
$usuario = $indiceUsuario !== null ? $usuarios[$indiceUsuario] : null;
$claveGuardada = is_array($usuario) ? (string) ($usuario['password'] ?? '') : '';
$informacionClave = $claveGuardada !== '' ? password_get_info($claveGuardada) : ['algo' => 0];
$esClaveHasheada = !empty($informacionClave['algo']);
$claveValida = $claveGuardada !== ''
    && ($esClaveHasheada
        ? password_verify($contrasena, $claveGuardada)
        : hash_equals($claveGuardada, $contrasena));

// Rechazar el acceso si no existe la cuenta o la contraseña no coincide
if (!$claveValida || !is_array($usuario)) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    $_SESSION['auth_error'] = 'El correo o la contraseña no son correctos.';
    header('Location: ../../views/acopio/login.php');
    exit();
}
if (!empty($usuario['blocked'])) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    $_SESSION['auth_error'] = 'Esta cuenta está bloqueada. Contacta al administrador.';
    header('Location: ../../views/acopio/login.php');
    exit();
}

// Actualizar a hash las contraseñas antiguas que aún estuvieran en texto plano
if (!$esClaveHasheada) {
    $hash = password_hash($contrasena, PASSWORD_DEFAULT);
    if ($hash === false) {
        flock($archivoUsuarios, LOCK_UN);
        fclose($archivoUsuarios);
        http_response_code(500);
        exit('No fue posible proteger la contraseña de la cuenta.');
    }
    $usuarios[$indiceUsuario]['password'] = $hash;
}

// Incrementar el ciclo de inicio de sesión y migrar las aprobaciones antiguas
$cicloAnterior = max(0, (int) ($usuarios[$indiceUsuario]['login_cycles'] ?? 0));
if ($cicloAnterior >= PHP_INT_MAX) {
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code(500);
    exit('No fue posible incrementar el contador de inicios de sesión.');
}
$cicloActual = $cicloAnterior + 1;
$usuarios[$indiceUsuario]['login_cycles'] = $cicloActual;

$rutaSolicitudes = dirname($rutaUsuarios) . '/solicitudes.json';
$archivoSolicitudes = fopen($rutaSolicitudes, 'c+');
if ($archivoSolicitudes === false || !flock($archivoSolicitudes, LOCK_EX)) {
    if (is_resource($archivoSolicitudes)) fclose($archivoSolicitudes);
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code(500);
    exit('No fue posible actualizar los ciclos de las solicitudes aprobadas.');
}
rewind($archivoSolicitudes);
$contenidoSolicitudes = stream_get_contents($archivoSolicitudes);
$solicitudes = $contenidoSolicitudes !== false && trim($contenidoSolicitudes) !== ''
    ? json_decode($contenidoSolicitudes, true)
    : [];
if (!is_array($solicitudes) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivoSolicitudes, LOCK_UN);
    fclose($archivoSolicitudes);
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code(500);
    exit('El archivo de solicitudes no contiene JSON válido.');
}
$solicitanteId = (string) ($usuario['id'] ?? '');
foreach ($solicitudes as &$solicitud) {
    if (is_array($solicitud)
        && strtolower(trim((string) ($solicitud['estado'] ?? ''))) === 'aprobada'
        && (string) ($solicitud['solicitante_id'] ?? '') === $solicitanteId
        && !isset($solicitud['ciclo_inicio_solicitante'])) {
        // Contar este inicio como el primero de los tres ciclos para datos antiguos.
        $solicitud['ciclo_inicio_solicitante'] = max(0, $cicloActual - 1);
    }
}
unset($solicitud);

$jsonUsuarios = json_encode(
    $usuarios,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
$jsonSolicitudes = json_encode(
    $solicitudes,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
$guardarArchivo = static function ($archivo, string $contenido): bool {
    return ftruncate($archivo, 0) && rewind($archivo)
        && fwrite($archivo, $contenido) === strlen($contenido)
        && fflush($archivo);
};
if ($jsonUsuarios === false || $jsonSolicitudes === false
    || !$guardarArchivo($archivoUsuarios, $jsonUsuarios)
    || !$guardarArchivo($archivoSolicitudes, $jsonSolicitudes)) {
    $usuariosRestaurados = $guardarArchivo($archivoUsuarios, (string) $contenido);
    $solicitudesRestauradas = $guardarArchivo($archivoSolicitudes, (string) $contenidoSolicitudes);
    if (!$usuariosRestaurados || !$solicitudesRestauradas) {
        error_log('No se pudieron restaurar los archivos de usuarios y solicitudes tras fallar el inicio de sesión.');
    }
    flock($archivoSolicitudes, LOCK_UN);
    fclose($archivoSolicitudes);
    flock($archivoUsuarios, LOCK_UN);
    fclose($archivoUsuarios);
    http_response_code(500);
    exit($usuariosRestaurados && $solicitudesRestauradas
        ? 'No fue posible guardar los ciclos de inicio de sesión.'
        : 'No fue posible guardar ni restaurar los ciclos de inicio de sesión.');
}

flock($archivoSolicitudes, LOCK_UN);
fclose($archivoSolicitudes);
flock($archivoUsuarios, LOCK_UN);
fclose($archivoUsuarios);

// Renovar el identificador de sesión y guardar los datos de la cuenta autenticada
session_regenerate_id(true);
$_SESSION['user'] = [
    'id' => $usuario['id'] ?? null,
    'name' => (string) ($usuario['name'] ?? ''),
    'email' => (string) ($usuario['email'] ?? $correo),
    'role' => (string) ($usuario['role'] ?? $usuario['tipo'] ?? 'Usuario'),
    'sede_id' => $usuario['sede_id'] ?? null,
    'must_change_password' => !empty($usuario['must_change_password']),
    'login_cycles' => $cicloActual,
];
// Mantener el correo en la sesión, renovar el token CSRF y limpiar errores previos
$_SESSION['email'] = $_SESSION['user']['email'];
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
unset($_SESSION['auth_error']);

// Exigir el cambio de la contraseña inicial antes de acceder al panel.
header('Location: ' . (!empty($usuario['must_change_password'])
    ? '../../views/acopio/perfil.php'
    : '../../views/acopio/index.php'));
exit();
