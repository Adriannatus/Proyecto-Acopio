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
    exit('No tienes permisos para realizar esta acción.');
}
if (!empty($usuarioActual['must_change_password'])) {
    http_response_code(403);
    exit('Cambia la contraseña temporal desde tu perfil antes de usar la administración.');
}
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga la página e inténtalo de nuevo.');
}
$accion = isset($_POST['nuevo_insumo_sede_id'])
    ? 'agregar_insumo'
    : (isset($_POST['insumo_eliminar_id']) ? 'eliminar_insumo' : 'guardar');
if (!in_array($accion, ['guardar', 'agregar_insumo', 'eliminar_insumo'], true)) {
    http_response_code(422);
    exit('La acción de administración no es válida.');
}
if ($accion === 'guardar'
    && (!is_array($_POST['sedes'] ?? null) || !is_array($_POST['insumos'] ?? null))) {
    http_response_code(422);
    exit('Los datos enviados para sedes e inventario no son válidos.');
}

$rutas = [
    'sedes' => __DIR__ . '/../../data/data_acopio/sedes.json',
    'insumos' => __DIR__ . '/../../data/data_acopio/insumos.json',
    'inventario_detalle' => __DIR__ . '/../../data/data_acopio/inventario_detalle.json',
];
if ($accion === 'agregar_insumo') {
    $rutas['movimientos'] = __DIR__ . '/../../data/data_acopio/movimientos.json';
    $rutas['solicitudes'] = __DIR__ . '/../../data/data_acopio/solicitudes.json';
} elseif ($accion === 'eliminar_insumo') {
    $rutas['solicitudes'] = __DIR__ . '/../../data/data_acopio/solicitudes.json';
}
$archivos = [];
$fallar = static function (int $codigo, string $mensaje) use (&$archivos): void {
    foreach ($archivos as $archivo) {
        flock($archivo, LOCK_UN);
        fclose($archivo);
    }
    http_response_code($codigo);
    exit($mensaje);
};
$datos = [];
$originales = [];
foreach ($rutas as $nombre => $ruta) {
    $archivo = fopen($ruta, 'c+');
    if ($archivo === false) {
        $fallar(500, 'No fue posible acceder a los archivos de sedes e inventario.');
    }
    if (!flock($archivo, LOCK_EX)) {
        fclose($archivo);
        $fallar(500, 'No fue posible bloquear los archivos de sedes e inventario.');
    }
    $archivos[$nombre] = $archivo;
    rewind($archivo);
    $contenido = stream_get_contents($archivo);
    $registros = $contenido !== false ? json_decode($contenido, true) : null;
    if (!is_array($registros) || json_last_error() !== JSON_ERROR_NONE) {
        $fallar(500, 'Uno de los archivos de sedes o inventario contiene JSON inválido.');
    }
    $originales[$nombre] = $contenido;
    $datos[$nombre] = $registros;
}

$guardarDatos = static function (string $mensaje) use (&$datos, &$archivos, &$originales, $fallar): void {
    $jsonActualizados = [];
    foreach ($datos as $nombre => $registros) {
        $json = json_encode($registros, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $fallar(500, 'No fue posible preparar los cambios para guardar.');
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
            ? 'No fue posible guardar los cambios. Se restauraron los datos anteriores.'
            : 'No fue posible guardar ni restaurar todos los datos. Verifica los archivos JSON.');
    }

    foreach ($archivos as $archivo) {
        flock($archivo, LOCK_UN);
        fclose($archivo);
    }
    $_SESSION['admin_success'] = $mensaje;
    header('Location: ../../views/acopio/administracion.php');
    exit();
};

$sedesPorId = [];
foreach ($datos['sedes'] as $indice => $sede) {
    if (!is_array($sede) || !isset($sede['id'])) {
        $fallar(500, 'El archivo de sedes tiene un registro inválido.');
    }
    $sedeId = (int) $sede['id'];
    if ($sedeId < 1 || isset($sedesPorId[$sedeId])) {
        $fallar(500, 'Los identificadores de las sedes no son válidos.');
    }
    $sedesPorId[$sedeId] = $indice;
}
if ($accion === 'guardar') {
    $sedesRecibidas = [];
    foreach ($_POST['sedes'] as $edicion) {
        if (!is_array($edicion)) {
            $fallar(422, 'Los datos de una sede no son válidos.');
        }
        $sedeId = filter_var($edicion['id'] ?? null, FILTER_VALIDATE_INT);
        $nombre = trim((string) ($edicion['nombre'] ?? ''));
        $ubicacion = trim((string) ($edicion['ubicacion'] ?? ''));
        if ($sedeId === false || !isset($sedesPorId[$sedeId]) || isset($sedesRecibidas[$sedeId])
            || $nombre === '' || mb_strlen($nombre) > 100
            || $ubicacion === '' || mb_strlen($ubicacion) > 160) {
            $fallar(422, 'Revisa los nombres y ubicaciones de las sedes.');
        }
        $sedesRecibidas[$sedeId] = true;
        $indice = $sedesPorId[$sedeId];
        $datos['sedes'][$indice]['nombre'] = $nombre;
        $datos['sedes'][$indice]['ubicacion'] = $ubicacion;
    }
    if (count($sedesRecibidas) !== count($sedesPorId)) {
        $fallar(422, 'El formulario debe incluir todas las sedes registradas.');
    }
}

$insumosPorId = [];
foreach ($datos['insumos'] as $indice => $insumo) {
    if (!is_array($insumo) || !isset($insumo['id'], $insumo['id_sede'])) {
        $fallar(500, 'El archivo de insumos tiene un registro inválido.');
    }
    $insumoId = (int) $insumo['id'];
    if ($insumoId < 1 || isset($insumosPorId[$insumoId])) {
        $fallar(500, 'Los identificadores de los insumos no son válidos.');
    }
    $insumosPorId[$insumoId] = [
        'indice' => $indice,
        'sede_id' => (int) $insumo['id_sede'],
    ];
}
$inventarioPorInsumo = [];
$idsInventario = [];
foreach ($datos['inventario_detalle'] as $indice => $registro) {
    if (!is_array($registro)) {
        $fallar(500, 'El archivo de inventario tiene un registro inválido.');
    }
    if (isset($registro['id'])) {
        $idsInventario[] = (int) $registro['id'];
    }
    if (isset($registro['sedeid'], $registro['insumoid'])) {
        $clave = (int) $registro['sedeid'] . ':' . (int) $registro['insumoid'];
        if (isset($inventarioPorInsumo[$clave])) {
            $fallar(500, 'Hay registros de stock duplicados para un insumo.');
        }
        $inventarioPorInsumo[$clave] = $indice;
    }
}

if ($accion === 'agregar_insumo') {
    $sedeId = filter_var($_POST['nuevo_insumo_sede_id'] ?? null, FILTER_VALIDATE_INT);
    $insumosNuevosPorSede = $_POST['nuevo_insumo'] ?? null;
    $nuevo = is_array($insumosNuevosPorSede) && $sedeId !== false
        ? ($insumosNuevosPorSede[$sedeId] ?? null)
        : null;
    if (!is_array($nuevo) || $sedeId === false || $sedeId < 1 || !isset($sedesPorId[$sedeId])) {
        $fallar(422, 'Selecciona una sede válida para agregar el insumo.');
    }
    $nombre = trim((string) ($nuevo['nombre'] ?? ''));
    $descripcion = trim((string) ($nuevo['descripcion'] ?? ''));
    $categoria = filter_var($nuevo['categoriaid'] ?? null, FILTER_VALIDATE_INT);
    $unidad = trim((string) ($nuevo['unidad_medida'] ?? ''));
    $stockActual = filter_var($nuevo['stocka'] ?? null, FILTER_VALIDATE_INT);
    $stockMinimo = filter_var($nuevo['stockm'] ?? null, FILTER_VALIDATE_INT);
    if ($nombre === '' || mb_strlen($nombre) > 100
        || mb_strlen($descripcion) > 500
        || !in_array($categoria, [0, 1, 2, 3], true)
        || $unidad === '' || mb_strlen($unidad) > 40
        || $stockActual === false || $stockActual < 0
        || $stockMinimo === false || $stockMinimo < 0) {
        $fallar(422, 'Completa correctamente el nombre, categoría, unidad y existencias del nuevo insumo.');
    }

    $idsInsumos = array_map(static fn (array $insumo): int => (int) ($insumo['id'] ?? 0), array_filter($datos['insumos'], 'is_array'));
    foreach ($datos['inventario_detalle'] as $registro) {
        if (isset($registro['insumoid'])) {
            $idsInsumos[] = (int) $registro['insumoid'];
        }
    }
    foreach ($datos['movimientos'] as $movimiento) {
        if (isset($movimiento['insumoid'])) {
            $idsInsumos[] = (int) $movimiento['insumoid'];
        }
    }
    foreach ($datos['solicitudes'] as $solicitud) {
        foreach (['insumo_origen_id', 'insumo_recibido_id'] as $campoId) {
            if (isset($solicitud[$campoId])) {
                $idsInsumos[] = (int) $solicitud[$campoId];
            }
        }
    }
    $insumoId = $idsInsumos === [] ? 1 : max($idsInsumos) + 1;
    $datos['insumos'][] = [
        'id' => $insumoId,
        'id_sede' => $sedeId,
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'categoriaid' => $categoria,
        'unidad_medida' => $unidad,
    ];

    $idsInventario = array_map(static fn (array $registro): int => (int) ($registro['id'] ?? 0), array_filter($datos['inventario_detalle'], 'is_array'));
    $datos['inventario_detalle'][] = [
        'id' => $idsInventario === [] ? 1 : max($idsInventario) + 1,
        'sedeid' => $sedeId,
        'insumoid' => $insumoId,
        'stocka' => $stockActual,
        'stockm' => $stockMinimo,
    ];

    $guardarDatos('El insumo se agregó correctamente a la sede.');
}

if ($accion === 'eliminar_insumo') {
    $insumoId = filter_var($_POST['insumo_eliminar_id'] ?? null, FILTER_VALIDATE_INT);
    if ($insumoId === false || $insumoId < 1 || !isset($insumosPorId[$insumoId])) {
        $fallar(422, 'El insumo seleccionado no existe.');
    }
    foreach ($datos['solicitudes'] as $solicitud) {
        if (is_array($solicitud)
            && (int) ($solicitud['insumo_origen_id'] ?? 0) === $insumoId
            && strtolower(trim((string) ($solicitud['estado'] ?? 'pendiente'))) === 'pendiente') {
            $fallar(409, 'No se puede eliminar este insumo porque tiene una solicitud pendiente.');
        }
    }

    $datos['insumos'] = array_values(array_filter(
        $datos['insumos'],
        static fn (array $insumo): bool => (int) ($insumo['id'] ?? 0) !== $insumoId
    ));
    $datos['inventario_detalle'] = array_values(array_filter(
        $datos['inventario_detalle'],
        static fn (array $registro): bool => (int) ($registro['insumoid'] ?? 0) !== $insumoId
    ));

    $guardarDatos('El insumo se eliminó de la sede. El historial de movimientos se conservó.');
}

$insumosRecibidos = [];
foreach ($_POST['insumos'] as $edicion) {
    if (!is_array($edicion)) {
        $fallar(422, 'Los datos de un insumo no son válidos.');
    }
    $insumoId = filter_var($edicion['id'] ?? null, FILTER_VALIDATE_INT);
    $nombre = trim((string) ($edicion['nombre'] ?? ''));
    $stockActual = filter_var($edicion['stocka'] ?? null, FILTER_VALIDATE_INT);
    $stockMinimo = filter_var($edicion['stockm'] ?? null, FILTER_VALIDATE_INT);
    if ($insumoId === false || !isset($insumosPorId[$insumoId]) || isset($insumosRecibidos[$insumoId])
        || $nombre === '' || mb_strlen($nombre) > 100
        || $stockActual === false || $stockActual < 0
        || $stockMinimo === false || $stockMinimo < 0) {
        $fallar(422, 'Revisa los nombres de los insumos y sus stocks.');
    }
    $insumosRecibidos[$insumoId] = true;
    $infoInsumo = $insumosPorId[$insumoId];
    $datos['insumos'][$infoInsumo['indice']]['nombre'] = $nombre;
    $clave = $infoInsumo['sede_id'] . ':' . $insumoId;
    if (isset($inventarioPorInsumo[$clave])) {
        $indice = $inventarioPorInsumo[$clave];
        $datos['inventario_detalle'][$indice]['stocka'] = $stockActual;
        $datos['inventario_detalle'][$indice]['stockm'] = $stockMinimo;
    } else {
        $nuevoIdInventario = $idsInventario === [] ? 1 : max($idsInventario) + 1;
        $datos['inventario_detalle'][] = [
            'id' => $nuevoIdInventario,
            'sedeid' => $infoInsumo['sede_id'],
            'insumoid' => $insumoId,
            'stocka' => $stockActual,
            'stockm' => $stockMinimo,
        ];
        $idsInventario[] = $nuevoIdInventario;
        $inventarioPorInsumo[$clave] = count($datos['inventario_detalle']) - 1;
    }
}
if (count($insumosRecibidos) !== count($insumosPorId)) {
    $fallar(422, 'El formulario debe incluir todos los insumos registrados.');
}

$guardarDatos('Sedes e inventario actualizados correctamente.');
