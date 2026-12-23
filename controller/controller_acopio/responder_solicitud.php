<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: text/plain; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}
$usuarioActual = obtenerUsuarioActual(null, false);
if ($usuarioActual === [] || !empty($usuarioActual['must_change_password'])) {
    http_response_code(403);
    exit('Inicia sesión con una cuenta habilitada para responder solicitudes.');
}
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga la página.');
}
$solicitudId = filter_var($_POST['solicitud_id'] ?? null, FILTER_VALIDATE_INT);
$decision = (string) ($_POST['decision'] ?? '');
if ($solicitudId === false || $solicitudId < 1 || !in_array($decision, ['aprobar', 'rechazar'], true)) {
    http_response_code(422);
    exit('La solicitud o la decisión no son válidas.');
}

$directorioDatos = __DIR__ . '/../../data/data_acopio/';
$rutas = [
    'usuarios' => $directorioDatos . 'usuarios.json',
    'insumos' => $directorioDatos . 'insumos.json',
    'inventario_detalle' => $directorioDatos . 'inventario_detalle.json',
    'movimientos' => $directorioDatos . 'movimientos.json',
    'solicitudes' => $directorioDatos . 'solicitudes.json',
];
$archivos = [];
$originales = [];
$datos = [];
$fallar = static function (int $codigo, string $mensaje) use (&$archivos): void {
    foreach ($archivos as $archivo) {
        flock($archivo, LOCK_UN);
        fclose($archivo);
    }
    http_response_code($codigo);
    exit($mensaje);
};
foreach ($rutas as $nombre => $ruta) {
    $archivo = fopen($ruta, 'c+');
    if ($archivo === false) {
        $fallar(500, 'No fue posible acceder a los archivos de inventario y solicitudes.');
    }
    if (!flock($archivo, LOCK_EX)) {
        fclose($archivo);
        $fallar(500, 'No fue posible bloquear los archivos de inventario y solicitudes.');
    }
    $archivos[$nombre] = $archivo;
    rewind($archivo);
    $contenido = stream_get_contents($archivo);
    $registros = $contenido !== false && trim($contenido) !== '' ? json_decode($contenido, true) : [];
    if (!is_array($registros) || json_last_error() !== JSON_ERROR_NONE) {
        $fallar(500, 'Uno de los archivos de inventario o solicitudes contiene JSON inválido.');
    }
    $originales[$nombre] = $contenido;
    $datos[$nombre] = $registros;
}

$indiceSolicitud = null;
foreach ($datos['solicitudes'] as $indice => $solicitud) {
    if (is_array($solicitud) && (int) ($solicitud['id'] ?? 0) === $solicitudId) {
        $indiceSolicitud = $indice;
        break;
    }
}
if ($indiceSolicitud === null) {
    $fallar(404, 'No se encontró la solicitud.');
}
$solicitud = $datos['solicitudes'][$indiceSolicitud];
if (($solicitud['estado'] ?? '') !== 'pendiente') {
    $fallar(409, 'Esta solicitud ya fue respondida.');
}
$sedeUsuarioId = isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null;
$esAdministrador = esAdministradorAcopio($usuarioActual);
$sedeOrigenId = (int) ($solicitud['origen_sede_id'] ?? 0);
$sedeDestinoId = (int) ($solicitud['destino_sede_id'] ?? 0);
if ($sedeOrigenId < 1 || $sedeDestinoId < 1 || $sedeOrigenId === $sedeDestinoId) {
    $fallar(409, 'La solicitud no tiene sedes de origen y destino válidas.');
}
if (!$esAdministrador && $sedeUsuarioId !== $sedeDestinoId) {
    $fallar(403, 'Solo la sede proveedora puede responder esta solicitud.');
}

$solicitud['estado'] = $decision === 'aprobar' ? 'aprobada' : 'rechazada';
$solicitud['respondida_por'] = (string) ($usuarioActual['id'] ?? '');
$solicitud['respondida_en'] = date('Y-m-d H:i:s');
if ($decision === 'aprobar') {
    $solicitanteId = (string) ($solicitud['solicitante_id'] ?? '');
    $solicitud['ciclo_inicio_solicitante'] = 0;
    foreach ($datos['usuarios'] as $usuario) {
        if (is_array($usuario) && (string) ($usuario['id'] ?? '') === $solicitanteId) {
            $solicitud['ciclo_inicio_solicitante'] = max(0, (int) ($usuario['login_cycles'] ?? 0));
            break;
        }
    }
}
$usuarioId = $usuarioActual['id'] ?? 0;
if ($decision === 'aprobar') {
    $cantidad = (int) ($solicitud['cantidad'] ?? 0);
    $insumoOrigenId = (int) ($solicitud['insumo_origen_id'] ?? 0);
    if ($cantidad < 1 || $insumoOrigenId < 1 || $cantidad > PHP_INT_MAX) {
        $fallar(422, 'La solicitud contiene una cantidad o un insumo inválido.');
    }
    $indiceInsumoOrigen = null;
    foreach ($datos['insumos'] as $indice => $insumo) {
        if (is_array($insumo) && (int) ($insumo['id'] ?? 0) === $insumoOrigenId
            && (int) ($insumo['id_sede'] ?? 0) === $sedeDestinoId) {
            $indiceInsumoOrigen = $indice;
            break;
        }
    }
    $indiceStockOrigen = null;
    foreach ($datos['inventario_detalle'] as $indice => $registro) {
        if (is_array($registro) && (int) ($registro['sedeid'] ?? 0) === $sedeDestinoId
            && (int) ($registro['insumoid'] ?? 0) === $insumoOrigenId) {
            $indiceStockOrigen = $indice;
            break;
        }
    }
    if ($indiceInsumoOrigen === null || $indiceStockOrigen === null) {
        $fallar(409, 'El insumo solicitado ya no está disponible en esa sede.');
    }
    $stockOrigen = (int) ($datos['inventario_detalle'][$indiceStockOrigen]['stocka'] ?? 0);
    if ($stockOrigen < $cantidad) {
        $fallar(409, 'La sede no tiene existencias suficientes para aprobar esta solicitud.');
    }

    $insumoOrigen = $datos['insumos'][$indiceInsumoOrigen];
    $nombreNormalizado = mb_strtolower(trim((string) ($insumoOrigen['nombre'] ?? '')));
    $categoria = (int) ($insumoOrigen['categoriaid'] ?? 3);
    $unidad = (string) ($insumoOrigen['unidad_medida'] ?? '');
    $indiceInsumoDestino = null;
    foreach ($datos['insumos'] as $indice => $insumo) {
        if (is_array($insumo) && (int) ($insumo['id_sede'] ?? 0) === $sedeOrigenId
            && mb_strtolower(trim((string) ($insumo['nombre'] ?? ''))) === $nombreNormalizado
            && (int) ($insumo['categoriaid'] ?? 3) === $categoria
            && (string) ($insumo['unidad_medida'] ?? '') === $unidad) {
            $indiceInsumoDestino = $indice;
            break;
        }
    }
    if ($indiceInsumoDestino === null) {
        $idsInsumos = array_map(static fn (array $insumo): int => (int) ($insumo['id'] ?? 0), array_filter($datos['insumos'], 'is_array'));
        $insumoDestinoId = $idsInsumos === [] ? 1 : max($idsInsumos) + 1;
        $insumoDestino = $insumoOrigen;
        $insumoDestino['id'] = $insumoDestinoId;
        $insumoDestino['id_sede'] = $sedeOrigenId;
        $datos['insumos'][] = $insumoDestino;
        $indiceInsumoDestino = count($datos['insumos']) - 1;
    } else {
        $insumoDestinoId = (int) ($datos['insumos'][$indiceInsumoDestino]['id'] ?? 0);
    }

    $indiceStockDestino = null;
    foreach ($datos['inventario_detalle'] as $indice => $registro) {
        if (is_array($registro) && (int) ($registro['sedeid'] ?? 0) === $sedeOrigenId
            && (int) ($registro['insumoid'] ?? 0) === $insumoDestinoId) {
            $indiceStockDestino = $indice;
            break;
        }
    }
    if ($indiceStockDestino === null) {
        $idsStocks = array_map(static fn (array $registro): int => (int) ($registro['id'] ?? 0), array_filter($datos['inventario_detalle'], 'is_array'));
        $datos['inventario_detalle'][] = [
            'id' => $idsStocks === [] ? 1 : max($idsStocks) + 1,
            'sedeid' => $sedeOrigenId,
            'insumoid' => $insumoDestinoId,
            'stocka' => $cantidad,
            'stockm' => 0,
        ];
    } else {
        $stockDestino = (int) ($datos['inventario_detalle'][$indiceStockDestino]['stocka'] ?? 0);
        if ($stockDestino > PHP_INT_MAX - $cantidad) {
            $fallar(422, 'El total transferido excede la capacidad de inventario.');
        }
        $datos['inventario_detalle'][$indiceStockDestino]['stocka'] = $stockDestino + $cantidad;
    }
    $datos['inventario_detalle'][$indiceStockOrigen]['stocka'] = $stockOrigen - $cantidad;

    $idsMovimientos = array_map(static fn (array $movimiento): int => (int) ($movimiento['id'] ?? 0), array_filter($datos['movimientos'], 'is_array'));
    $siguienteMovimientoId = $idsMovimientos === [] ? 1 : max($idsMovimientos) + 1;
    $fecha = date('Y-m-d');
    $datos['movimientos'][] = [
        'id' => $siguienteMovimientoId,
        'tipo' => 'salida',
        'origen' => $sedeDestinoId,
        'destino_sede' => $sedeOrigenId,
        'insumoid' => $insumoOrigenId,
        'cantidad' => $cantidad,
        'fecha' => $fecha,
        'user_id' => $usuarioId,
        'solicitud_id' => $solicitudId,
    ];
    $datos['movimientos'][] = [
        'id' => $siguienteMovimientoId + 1,
        'tipo' => 'entrada',
        'origen' => $sedeDestinoId,
        'destino_sede' => $sedeOrigenId,
        'insumoid' => $insumoDestinoId,
        'cantidad' => $cantidad,
        'fecha' => $fecha,
        'user_id' => $usuarioId,
        'solicitud_id' => $solicitudId,
    ];
    $solicitud['insumo_recibido_id'] = $insumoDestinoId;
}
$datos['solicitudes'][$indiceSolicitud] = $solicitud;

$jsonActualizados = [];
foreach ($datos as $nombre => $registros) {
    $json = json_encode($registros, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        $fallar(500, 'No fue posible preparar los cambios de inventario.');
    }
    $jsonActualizados[$nombre] = $json;
}
$escribir = static function ($archivo, string $contenido): bool {
    return ftruncate($archivo, 0) && rewind($archivo)
        && fwrite($archivo, $contenido) === strlen($contenido)
        && fflush($archivo);
};
$guardado = true;
foreach ($archivos as $nombre => $archivo) {
    if (!$escribir($archivo, $jsonActualizados[$nombre])) {
        $guardado = false;
        break;
    }
}
if (!$guardado) {
    $restaurado = true;
    foreach ($archivos as $nombre => $archivo) {
        $restaurado = $escribir($archivo, (string) $originales[$nombre]) && $restaurado;
    }
    $fallar(500, $restaurado
        ? 'No fue posible guardar los cambios. Se restauró el inventario anterior.'
        : 'No fue posible guardar ni restaurar los archivos. Verifica los datos de inventario.');
}
foreach ($archivos as $archivo) {
    flock($archivo, LOCK_UN);
    fclose($archivo);
}
$_SESSION['solicitud_success'] = $decision === 'aprobar'
    ? 'Solicitud aprobada; el inventario y los movimientos se actualizaron.'
    : 'Solicitud rechazada.';
header('Location: ../../views/acopio/solicitudes.php');
exit();
