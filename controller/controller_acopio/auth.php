<?php

//verificar si la sesión ya ha sido iniciada, si no, iniciar la sesión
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
    //ruta absoluta al archivo JSON de usuarios
    return __DIR__ . '/../../data/data_acopio/usuarios.json';
}

function rutaSedesAcopio(): string
{
    return __DIR__ . '/../../data/data_acopio/sedes.json';
}

function leerSedesAcopio(?string $rutaJson = null): array
{
    $ruta = $rutaJson ?? rutaSedesAcopio();
    if (!is_readable($ruta)) {
        throw new RuntimeException('No fue posible leer el archivo de sedes.');
    }

    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        throw new RuntimeException('No fue posible leer el archivo de sedes.');
    }

    $sedes = json_decode($contenido, true);
    if (!is_array($sedes) || json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('El archivo de sedes no contiene JSON válido.');
    }

    foreach ($sedes as $sede) {
        if (!is_array($sede) || !isset($sede['id'], $sede['nombre'])) {
            throw new RuntimeException('El archivo de sedes tiene un formato inválido.');
        }
    }

    return $sedes;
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

function contarUsuariosPorSedeAcopio(?string $rutaJson = null): array
{
    $conteos = [];
    foreach (leerUsuariosAcopio($rutaJson) as $usuario) {
        if (isset($usuario['sede_id']) && filter_var($usuario['sede_id'], FILTER_VALIDATE_INT) !== false) {
            $sedeId = (int) $usuario['sede_id'];
            $conteos[$sedeId] = ($conteos[$sedeId] ?? 0) + 1;
        }
    }

    return $conteos;
}

function ciclosInicioSesionPorUsuarioAcopio(?string $rutaJson = null): array
{
    $ciclos = [];
    foreach (leerUsuariosAcopio($rutaJson) as $usuario) {
        if (isset($usuario['id'])) {
            $ciclos[(string) $usuario['id']] = max(0, (int) ($usuario['login_cycles'] ?? 0));
        }
    }

    return $ciclos;
}

function solicitudAprobadaVisibleAcopio(array $solicitud, array $ciclosPorUsuario): bool
{
    if (strtolower(trim((string) ($solicitud['estado'] ?? ''))) !== 'aprobada') {
        return true;
    }
    if (!isset($solicitud['ciclo_inicio_solicitante'])) {
        return false;
    }

    $solicitanteId = (string) ($solicitud['solicitante_id'] ?? '');
    if ($solicitanteId === '' || !isset($ciclosPorUsuario[$solicitanteId])) {
        return false;
    }

    $cicloInicio = max(0, (int) $solicitud['ciclo_inicio_solicitante']);
    $cicloActual = $ciclosPorUsuario[$solicitanteId];
    return $cicloActual >= $cicloInicio && $cicloActual - $cicloInicio <= 3;
}

function esAdministradorAcopio(array $usuario): bool
{
    return strcasecmp(trim((string) ($usuario['role'] ?? '')), 'Administrador') === 0;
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
                if (!empty($usuario['blocked'])) {
                    break;
                }
                $usuarioActual = $usuario;
                break;
            }
        }
    }

    if ($usuarioActual === null && $redirigirSiFalla) {
        header('Location: ../../views/acopio/login.php');
        exit();
    }

    return $usuarioActual ?? [];
}
