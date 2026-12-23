<?php
//ruta absoluta al archivo JSON de usuarios
require_once __DIR__ . '/auth.php';

//vaciar la sesión actual
$_SESSION = [];

// Eliminar la cookie de sesión si se está utilizando cookies
if (ini_get('session.use_cookies')) {
    $parametrosCookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $parametrosCookie['path'],
        'domain' => $parametrosCookie['domain'],
        'secure' => $parametrosCookie['secure'],
        'httponly' => $parametrosCookie['httponly'],
        'samesite' => $parametrosCookie['samesite'] ?? 'Lax',
    ]);
}

// Destruir la sesión
session_destroy();
// Redirigir al usuario a la página de view/login.php
header('Location: ../../views/acopio/login.php');
exit();
