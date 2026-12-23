<?php

if (session_status() === PHP_SESSION_NONE) {
    $conexionSegura = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $conexionSegura,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function rutaUsuariosAcopio(): string
{
    return __DIR__ . '/../../data/data_acopio/usuarios.json';
}

function leerUsuariosAcopio(?string $rutaJson = null): array
{
    $ruta = $rutaJson ?? rutaUsuariosAcopio();
    if (!is_readable($ruta)) {
        throw new RuntimeException('No fue posible leer el archivo de usuarios.');
    }

    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        throw new RuntimeException('No fue posible leer el archivo de usuarios.');
    }

    $usuarios = json_decode($contenido, true);
    if (!is_array($usuarios) || json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('El archivo de usuarios no contiene JSON válido.');
    }

    foreach ($usuarios as $usuario) {
        if (!is_array($usuario)) {
            throw new RuntimeException('El archivo de usuarios tiene un formato inválido.');
        }
    }

    return $usuarios;
}

function obtenerUsuarioActual(?string $rutaJson = null, bool $redirigirSiFalla = true): array
{
    $identidadSesion = $_SESSION['user']['email']
        ?? $_SESSION['email']
        ?? $_SESSION['user']['name']
        ?? $_SESSION['username']
        ?? $_SESSION['name']
        ?? $_SESSION['usuario']
        ?? null;

    $usuarioActual = null;
    if (is_string($identidadSesion) && trim($identidadSesion) !== '') {
        foreach (leerUsuariosAcopio($rutaJson) as $usuario) {
            $correoUsuario = trim((string) ($usuario['email'] ?? ''));
            $nombreUsuario = trim((string) ($usuario['name'] ?? ''));
            if (($correoUsuario !== '' && strcasecmp($correoUsuario, trim($identidadSesion)) === 0)
                || ($nombreUsuario !== '' && strcasecmp($nombreUsuario, trim($identidadSesion)) === 0)) {
                $usuarioActual = $usuario;
                break;
            }
        }
    }

    if ($usuarioActual === null && $redirigirSiFalla) {
        header('Location: login.php');
        exit();
    }

    return $usuarioActual ?? [];
}

