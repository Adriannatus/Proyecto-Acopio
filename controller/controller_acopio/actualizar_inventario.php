<?php
// Cargar las funciones de autenticación y la sesión del usuario
require_once __DIR__ . '/auth.php';

// Indicar que las respuestas de error se enviarán como texto plano
header('Content-Type: text/plain; charset=utf-8');
// Aceptar únicamente solicitudes POST para modificar el inventario
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}
// Rechazar la operación si no hay una cuenta autenticada
$usuarioActual = obtenerUsuarioActual(null, false);
if ($usuarioActual === []) {
    http_response_code(403);
    exit('Inicia sesión para actualizar el inventario.');
}
$esAdministrador = esAdministradorAcopio($usuarioActual);
$sedeAsignada = isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null;
if (!$esAdministrador && ($sedeAsignada === null || $sedeAsignada < 1)) {
    http_response_code(403);
    exit('Tu cuenta no tiene una sede asignada.');
}
// Comparar el token enviado con el de la sesión para validar la solicitud CSRF
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga el formulario.');
}

// Leer y convertir los valores recibidos desde el formulario
$tipo = trim((string) ($_POST['tipo'] ?? ''));
$sedeId = filter_var($_POST['sede_id'] ?? null, FILTER_VALIDATE_INT);
$insumoId = filter_var($_POST['insumo_id'] ?? null, FILTER_VALIDATE_INT);
$sedeDestinoId = filter_var($_POST['sede_destino_id'] ?? null, FILTER_VALIDATE_INT);
$cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT);
$stockMinimo = ($_POST['stockm'] ?? '') === '' ? null : filter_var($_POST['stockm'], FILTER_VALIDATE_INT);
$fecha = trim((string) ($_POST['fecha'] ?? ''));
// Interpretar la fecha con el formato esperado y comprobar que no se normalizó
$fechaValidada = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
// Comprobar tipo, identificadores, cantidades, stock mínimo y formato de fecha
if (!in_array($tipo, ['entrada', 'salida', 'traslado'], true) || $sedeId === false || $sedeId < 1
    || $insumoId === false || $insumoId < 1 || $cantidad === false || $cantidad < 1
    || ($stockMinimo !== null && ($stockMinimo === false || $stockMinimo < 0))
    || $fechaValidada === false || $fechaValidada->format('Y-m-d') !== $fecha) {
    http_response_code(422);
    exit('Revisa el tipo de movimiento, la sede, el insumo, la cantidad y la fecha.');
}
if (!$esAdministrador && $sedeId !== $sedeAsignada) {
    http_response_code(403);
    exit('Solo puedes registrar movimientos en tu sede asignada.');
}

// Definir las rutas y leer los archivos que contienen sedes e insumos
$rutaSedes = __DIR__ . '/../../data/data_acopio/sedes.json';
$rutaInsumos = __DIR__ . '/../../data/data_acopio/insumos.json';
$contenidoSedes = is_readable($rutaSedes) ? file_get_contents($rutaSedes) : false;
$contenidoInsumos = is_readable($rutaInsumos) ? file_get_contents($rutaInsumos) : false;
$sedes = $contenidoSedes !== false ? json_decode($contenidoSedes, true) : null;
$insumos = $contenidoInsumos !== false ? json_decode($contenidoInsumos, true) : null;
// Detener la operación si no se pudieron leer los archivos o su contenido no es válido
if (!is_array($sedes) || !is_array($insumos)
    || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible leer las sedes y los insumos.');
}
// Comprobar que la sede indicada esté registrada
$sedeExiste = false;
foreach ($sedes as $sede) {
    if (is_array($sede) && (int) ($sede['id'] ?? 0) === $sedeId) $sedeExiste = true;
}
// Comprobar que el insumo exista y pertenezca a la sede seleccionada
$insumoValido = false;
foreach ($insumos as $insumo) {
    if (is_array($insumo) && (int) ($insumo['id'] ?? 0) === $insumoId
        && (int) ($insumo['id_sede'] ?? 0) === $sedeId) $insumoValido = true;
}
// Rechazar referencias a una sede o un insumo inexistente o no relacionado
if (!$sedeExiste || !$insumoValido) {
    http_response_code(422);
    exit('La sede o el insumo no existe, o el insumo no pertenece a esa sede.');
}

if ($tipo === 'traslado') {
    if ($sedeDestinoId === false || $sedeDestinoId < 1 || $sedeDestinoId === $sedeId) {
        http_response_code(422);
        exit('Selecciona una sede destino distinta de la sede de origen.');
    }
    $sedeDestinoExiste = false;
    foreach ($sedes as $sede) {
        if (is_array($sede) && (int) ($sede['id'] ?? 0) === $sedeDestinoId) {
            $sedeDestinoExiste = true;
            break;
        }
    }
    if (!$sedeDestinoExiste) {
        http_response_code(422);
        exit('La sede destino no está registrada.');
    }

    $rutasDatos = [
        'insumos' => __DIR__ . '/../../data/data_acopio/insumos.json',
        'inventario' => __DIR__ . '/../../data/data_acopio/inventario_detalle.json',
        'movimientos' => __DIR__ . '/../../data/data_acopio/movimientos.json',
        'solicitudes' => __DIR__ . '/../../data/data_acopio/solicitudes.json',
    ];
    $archivos = [];
    $contenidosOriginales = [];
    foreach ($rutasDatos as $nombre => $ruta) {
        $archivo = fopen($ruta, 'c+');
        if ($archivo === false || !flock($archivo, LOCK_EX)) {
            if (is_resource($archivo)) fclose($archivo);
            foreach ($archivos as $abierto) {
                flock($abierto, LOCK_UN);
                fclose($abierto);
            }
            http_response_code(500);
            exit('No fue posible bloquear los archivos para realizar el traslado.');
        }
        $archivos[$nombre] = $archivo;
        rewind($archivo);
        $contenido = stream_get_contents($archivo);
        if ($contenido === false) {
            foreach ($archivos as $abierto) {
                flock($abierto, LOCK_UN);
                fclose($abierto);
            }
            http_response_code(500);
            exit('No fue posible leer los archivos para realizar el traslado.');
        }
        $contenidosOriginales[$nombre] = $contenido;
    }

    $datos = [];
    foreach ($contenidosOriginales as $nombre => $contenido) {
        $datos[$nombre] = trim($contenido) === '' ? [] : json_decode($contenido, true);
        if (!is_array($datos[$nombre]) || json_last_error() !== JSON_ERROR_NONE) {
            foreach ($archivos as $abierto) {
                flock($abierto, LOCK_UN);
                fclose($abierto);
            }
            http_response_code(500);
            exit('Uno de los archivos de acopio contiene JSON inválido.');
        }
    }
    $fallarTraslado = static function (int $codigo, string $mensaje) use (&$archivos): void {
        foreach ($archivos as $abierto) {
            flock($abierto, LOCK_UN);
            fclose($abierto);
        }
        http_response_code($codigo);
        exit($mensaje);
    };

    $indiceInsumoOrigen = null;
    foreach ($datos['insumos'] as $indice => $insumo) {
        if (is_array($insumo) && (int) ($insumo['id'] ?? 0) === $insumoId
            && (int) ($insumo['id_sede'] ?? 0) === $sedeId) {
            $indiceInsumoOrigen = $indice;
            break;
        }
    }
    $indiceStockOrigen = null;
    foreach ($datos['inventario'] as $indice => $registro) {
        if (is_array($registro) && (int) ($registro['sedeid'] ?? 0) === $sedeId
            && (int) ($registro['insumoid'] ?? 0) === $insumoId) {
            $indiceStockOrigen = $indice;
            break;
        }
    }
    if ($indiceInsumoOrigen === null || $indiceStockOrigen === null) {
        $fallarTraslado(422, 'El insumo ya no está disponible en la sede de origen.');
    }
    $stockOrigen = (int) ($datos['inventario'][$indiceStockOrigen]['stocka'] ?? 0);
    if ($stockOrigen < $cantidad) {
        $fallarTraslado(422, 'No hay existencias suficientes. Stock actual: ' . $stockOrigen);
    }

    $insumoOrigen = $datos['insumos'][$indiceInsumoOrigen];
    $normalizarTexto = static fn (string $valor): string => function_exists('mb_strtolower')
        ? mb_strtolower(trim($valor), 'UTF-8')
        : strtolower(trim($valor));
    $nombreOrigen = $normalizarTexto((string) ($insumoOrigen['nombre'] ?? ''));
    $categoriaOrigen = (int) ($insumoOrigen['categoriaid'] ?? 3);
    $unidadOrigen = $normalizarTexto((string) ($insumoOrigen['unidad_medida'] ?? ''));
    $indiceInsumoDestino = null;
    foreach ($datos['insumos'] as $indice => $insumo) {
        if (is_array($insumo) && (int) ($insumo['id_sede'] ?? 0) === $sedeDestinoId
            && $normalizarTexto((string) ($insumo['nombre'] ?? '')) === $nombreOrigen
            && (int) ($insumo['categoriaid'] ?? 3) === $categoriaOrigen
            && $normalizarTexto((string) ($insumo['unidad_medida'] ?? '')) === $unidadOrigen) {
            $indiceInsumoDestino = $indice;
            break;
        }
    }
    if ($indiceInsumoDestino === null) {
        $idsInsumos = array_map(
            static fn (array $insumo): int => (int) ($insumo['id'] ?? 0),
            array_filter($datos['insumos'], 'is_array')
        );
        foreach ($datos['inventario'] as $registro) {
            if (is_array($registro)) $idsInsumos[] = (int) ($registro['insumoid'] ?? 0);
        }
        foreach ($datos['movimientos'] as $movimiento) {
            if (is_array($movimiento)) $idsInsumos[] = (int) ($movimiento['insumoid'] ?? 0);
        }
        foreach ($datos['solicitudes'] as $solicitud) {
            if (is_array($solicitud)) {
                $idsInsumos[] = (int) ($solicitud['insumo_origen_id'] ?? 0);
                $idsInsumos[] = (int) ($solicitud['insumo_recibido_id'] ?? 0);
            }
        }
        $idsInsumos = array_filter($idsInsumos, static fn (int $id): bool => $id > 0);
        $maxIdInsumo = $idsInsumos === [] ? 0 : max($idsInsumos);
        if ($maxIdInsumo >= PHP_INT_MAX) {
            $fallarTraslado(500, 'No se pudo asignar un identificador al insumo de destino.');
        }
        $insumoDestino = $insumoOrigen;
        $insumoDestino['id'] = $maxIdInsumo + 1;
        $insumoDestino['id_sede'] = $sedeDestinoId;
        $datos['insumos'][] = $insumoDestino;
        $indiceInsumoDestino = array_key_last($datos['insumos']);
    }
    $insumoDestinoId = (int) ($datos['insumos'][$indiceInsumoDestino]['id'] ?? 0);
    $indiceStockDestino = null;
    foreach ($datos['inventario'] as $indice => $registro) {
        if (is_array($registro) && (int) ($registro['sedeid'] ?? 0) === $sedeDestinoId
            && (int) ($registro['insumoid'] ?? 0) === $insumoDestinoId) {
            $indiceStockDestino = $indice;
            break;
        }
    }
    if ($indiceStockDestino !== null) {
        $stockDestino = (int) ($datos['inventario'][$indiceStockDestino]['stocka'] ?? 0);
        if ($stockDestino > PHP_INT_MAX - $cantidad) {
            $fallarTraslado(422, 'El total transferido excede la capacidad de inventario.');
        }
        $datos['inventario'][$indiceStockDestino]['stocka'] = $stockDestino + $cantidad;
    } else {
        $idsStocks = array_map(
            static fn (array $registro): int => (int) ($registro['id'] ?? 0),
            array_filter($datos['inventario'], 'is_array')
        );
        $maxIdStock = $idsStocks === [] ? 0 : max($idsStocks);
        if ($maxIdStock >= PHP_INT_MAX) {
            $fallarTraslado(500, 'No se pudo crear el registro de stock en la sede destino.');
        }
        $datos['inventario'][] = [
            'id' => $maxIdStock + 1,
            'sedeid' => $sedeDestinoId,
            'insumoid' => $insumoDestinoId,
            'stocka' => $cantidad,
            'stockm' => 0,
        ];
    }
    $datos['inventario'][$indiceStockOrigen]['stocka'] = $stockOrigen - $cantidad;

    $idsMovimientos = array_map(
        static fn (array $movimiento): int => (int) ($movimiento['id'] ?? 0),
        array_filter($datos['movimientos'], 'is_array')
    );
    $maxIdMovimiento = $idsMovimientos === [] ? 0 : max($idsMovimientos);
    if ($maxIdMovimiento > PHP_INT_MAX - 2) {
        $fallarTraslado(500, 'No se pudo asignar una referencia al traslado.');
    }
    $trasladoId = $maxIdMovimiento + 1;
    $userId = $usuarioActual['id'] ?? 0;
    $datos['movimientos'][] = [
        'id' => $trasladoId,
        'tipo' => 'salida',
        'origen' => $sedeId,
        'destino_sede' => $sedeDestinoId,
        'insumoid' => $insumoId,
        'cantidad' => $cantidad,
        'fecha' => $fecha,
        'user_id' => $userId,
        'traslado_id' => $trasladoId,
    ];
    $datos['movimientos'][] = [
        'id' => $trasladoId + 1,
        'tipo' => 'entrada',
        'origen' => $sedeId,
        'destino_sede' => $sedeDestinoId,
        'insumoid' => $insumoDestinoId,
        'cantidad' => $cantidad,
        'fecha' => $fecha,
        'user_id' => $userId,
        'traslado_id' => $trasladoId,
    ];

    $jsonActualizados = [];
    foreach (['insumos', 'inventario', 'movimientos'] as $nombre) {
        $json = json_encode($datos[$nombre], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $fallarTraslado(500, 'No fue posible preparar los datos del traslado.');
        }
        $jsonActualizados[$nombre] = $json;
    }
    $escrituraCorrecta = true;
    foreach ($jsonActualizados as $nombre => $json) {
        $archivo = $archivos[$nombre];
        if (!ftruncate($archivo, 0) || !rewind($archivo)
            || fwrite($archivo, $json) !== strlen($json) || !fflush($archivo)) {
            $escrituraCorrecta = false;
            break;
        }
    }
    if (!$escrituraCorrecta) {
        $restauracionCorrecta = true;
        foreach ($archivos as $nombre => $archivo) {
            if ($nombre === 'solicitudes') continue;
            $original = $contenidosOriginales[$nombre];
            if (!ftruncate($archivo, 0) || !rewind($archivo)
                || fwrite($archivo, $original) !== strlen($original) || !fflush($archivo)) {
                $restauracionCorrecta = false;
            }
        }
        if (!$restauracionCorrecta) error_log('No se pudo revertir completamente un traslado de inventario.');
        foreach ($archivos as $abierto) {
            flock($abierto, LOCK_UN);
            fclose($abierto);
        }
        http_response_code(500);
        exit($restauracionCorrecta
            ? 'No se pudo guardar el traslado; se restauraron los datos anteriores.'
            : 'No se pudo guardar ni restaurar completamente el traslado. Revisa los archivos de inventario.');
    }
    foreach ($archivos as $abierto) {
        flock($abierto, LOCK_UN);
        fclose($abierto);
    }
    $_SESSION['movimiento_success'] = 'Traslado registrado correctamente entre las sedes seleccionadas.';
    header('Location: ../../views/acopio/actualizar_inventario.php');
    exit();
}

// Abrir el archivo de inventario para leerlo y actualizarlo de forma exclusiva
$rutaInventario = __DIR__ . '/../../data/data_acopio/inventario_detalle.json';
$archivoInventario = fopen($rutaInventario, 'c+');
// Bloquear el archivo para evitar que dos solicitudes modifiquen el inventario a la vez
if ($archivoInventario === false || !flock($archivoInventario, LOCK_EX)) {
    if (is_resource($archivoInventario)) fclose($archivoInventario);
    http_response_code(500);
    exit('No fue posible acceder al inventario detallado.');
}
// Leer el contenido completo del inventario desde el inicio del archivo
rewind($archivoInventario);
$contenidoInventario = stream_get_contents($archivoInventario);
// Tratar un archivo vacío como una lista nueva; si contiene datos, decodificarlos
$inventario = $contenidoInventario !== false && trim($contenidoInventario) !== ''
    ? json_decode($contenidoInventario, true)
    : [];
// Liberar el bloqueo y finalizar si el archivo no contiene una lista JSON válida
if (!is_array($inventario) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivoInventario, LOCK_UN);
    fclose($archivoInventario);
    http_response_code(500);
    exit('El archivo de inventario contiene JSON inválido.');
}

// Buscar el registro de stock correspondiente a la combinación de sede e insumo
$indiceRegistro = null;
foreach ($inventario as $indice => $registro) {
    if (is_array($registro) && (int) ($registro['sedeid'] ?? 0) === $sedeId
        && (int) ($registro['insumoid'] ?? 0) === $insumoId) {
        $indiceRegistro = $indice;
        break;
    }
}
// Impedir salidas que excedan el stock disponible y liberar el archivo antes de responder
if ($tipo === 'salida' && ($indiceRegistro === null
    || (int) ($inventario[$indiceRegistro]['stocka'] ?? 0) < $cantidad)) {
    $stockActual = $indiceRegistro === null ? 0 : (int) ($inventario[$indiceRegistro]['stocka'] ?? 0);
    flock($archivoInventario, LOCK_UN);
    fclose($archivoInventario);
    http_response_code(422);
    exit('No hay existencias suficientes. Stock actual: ' . $stockActual);
}

// Crear el registro de stock cuando todavía no existe para ese insumo y esa sede
if ($indiceRegistro === null) {
    // Asignar un identificador consecutivo y guardar la cantidad inicial y el mínimo
    $idsInventario = array_map(
        static fn (array $registro): int => (int) ($registro['id'] ?? 0),
        array_filter($inventario, 'is_array')
    );
    $inventario[] = [
        'id' => $idsInventario === [] ? 1 : max($idsInventario) + 1,
        'sedeid' => $sedeId,
        'insumoid' => $insumoId,
        'stocka' => $cantidad,
        'stockm' => $stockMinimo ?? 0,
    ];
    $indiceRegistro = array_key_last($inventario);
} else {
    // Sumar entradas o restar salidas del stock actual
    $stockActual = (int) ($inventario[$indiceRegistro]['stocka'] ?? 0);
    $inventario[$indiceRegistro]['stocka'] = $tipo === 'entrada'
        ? $stockActual + $cantidad
        : $stockActual - $cantidad;
    // Cambiar el stock mínimo solo si el formulario envió un valor
    if ($stockMinimo !== null) $inventario[$indiceRegistro]['stockm'] = $stockMinimo;
}

// Serializar el inventario actualizado en formato JSON legible
$jsonInventario = json_encode($inventario, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
// Reemplazar el contenido del archivo y comprobar que la escritura se complete
if ($jsonInventario === false || !ftruncate($archivoInventario, 0) || !rewind($archivoInventario)
    || fwrite($archivoInventario, $jsonInventario) !== strlen($jsonInventario) || !fflush($archivoInventario)) {
    flock($archivoInventario, LOCK_UN);
    fclose($archivoInventario);
    http_response_code(500);
    exit('No fue posible guardar el inventario.');
}
// Guardar el stock resultante y liberar el archivo del inventario
$stockFinal = (int) $inventario[$indiceRegistro]['stocka'];
flock($archivoInventario, LOCK_UN);
fclose($archivoInventario);

// Abrir el archivo de movimientos para registrar el cambio realizado
$rutaMovimientos = __DIR__ . '/../../data/data_acopio/movimientos.json';
$archivoMovimientos = fopen($rutaMovimientos, 'c+');
// Si no se puede abrir o bloquear movimientos, restaurar el inventario anterior
if ($archivoMovimientos === false || !flock($archivoMovimientos, LOCK_EX)) {
    if (is_resource($archivoMovimientos)) fclose($archivoMovimientos);
    file_put_contents($rutaInventario, (string) $contenidoInventario, LOCK_EX);
    http_response_code(500);
    exit('No se pudo registrar el movimiento. Se restauró el inventario anterior.');
}
// Leer los movimientos guardados; considerar una lista vacía si el archivo no tiene contenido
rewind($archivoMovimientos);
$contenidoMovimientos = stream_get_contents($archivoMovimientos);
$movimientos = $contenidoMovimientos !== false && trim($contenidoMovimientos) !== ''
    ? json_decode($contenidoMovimientos, true)
    : [];
// Revertir el cambio del inventario si el archivo de movimientos contiene JSON inválido
if (!is_array($movimientos) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivoMovimientos, LOCK_UN);
    fclose($archivoMovimientos);
    file_put_contents($rutaInventario, (string) $contenidoInventario, LOCK_EX);
    http_response_code(500);
    exit('El archivo de movimientos contiene JSON inválido. Se restauró el inventario anterior.');
}
// Obtener los identificadores existentes para asignar uno nuevo al movimiento
$idsMovimientos = array_map(
    static fn (array $registro): int => (int) ($registro['id'] ?? 0),
    array_filter($movimientos, 'is_array')
);
// Agregar el movimiento con sus datos, el destino u origen y el usuario que lo registró
$movimientos[] = [
    'id' => $idsMovimientos === [] ? 1 : max($idsMovimientos) + 1,
    'tipo' => $tipo,
    'origen' => $tipo === 'salida' ? $sedeId : 0,
    'destino_sede' => $tipo === 'entrada' ? $sedeId : 0,
    'insumoid' => $insumoId,
    'cantidad' => $cantidad,
    'fecha' => $fecha,
    'user_id' => $_SESSION['user']['id'] ?? 0,
];
// Convertir la lista de movimientos a JSON antes de guardarla
$jsonMovimientos = json_encode($movimientos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
// Guardar los movimientos; ante un error, restaurar el inventario al estado anterior
if ($jsonMovimientos === false || !ftruncate($archivoMovimientos, 0) || !rewind($archivoMovimientos)
    || fwrite($archivoMovimientos, $jsonMovimientos) !== strlen($jsonMovimientos) || !fflush($archivoMovimientos)) {
    flock($archivoMovimientos, LOCK_UN);
    fclose($archivoMovimientos);
    file_put_contents($rutaInventario, (string) $contenidoInventario, LOCK_EX);
    http_response_code(500);
    exit('No se pudo registrar el movimiento. Se restauró el inventario anterior.');
}
// Liberar el bloqueo y cerrar el archivo de movimientos tras guardar correctamente
flock($archivoMovimientos, LOCK_UN);
fclose($archivoMovimientos);

$_SESSION['movimiento_success'] = 'Movimiento de inventario registrado correctamente.';
header('Location: ../../views/acopio/actualizar_inventario.php');
exit();
