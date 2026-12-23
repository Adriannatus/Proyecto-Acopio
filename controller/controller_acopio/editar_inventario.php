<?php
// Cargar las funciones de autenticación y la sesión de Acopio
require_once __DIR__ . '/auth.php';

// Las respuestas del controlador se envían como texto plano
header('Content-Type: text/plain; charset=utf-8');
// Aceptar únicamente solicitudes POST para modificar el inventario
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}
// Exigir una cuenta autenticada antes de permitir cambios
$usuarioActual = obtenerUsuarioActual(null, false);
if ($usuarioActual === []) {
    http_response_code(403);
    exit('Inicia sesión para editar el inventario.');
}
$esAdministrador = esAdministradorAcopio($usuarioActual);
$sedeAsignada = isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null;
if (!$esAdministrador && ($sedeAsignada === null || $sedeAsignada < 1)) {
    http_response_code(403);
    exit('Tu cuenta no tiene una sede asignada.');
}
// Comprobar que el formulario pertenece a la sesión actual
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga la página.');
}

// Comprobar que se hayan recibido ediciones y que tengan una estructura válida
$edicionesRecibidas = $_POST['insumos'] ?? null;
if (!is_array($edicionesRecibidas) || $edicionesRecibidas === []) {
    http_response_code(422);
    exit('No se recibieron insumos para guardar.');
}

// Validar cada edición y preparar una lista normalizada para su procesamiento
$ediciones = [];
$paresEditados = [];
foreach ($edicionesRecibidas as $edicion) {
    if (!is_array($edicion)) {
        http_response_code(422);
        exit('Los datos de un insumo no son válidos.');
    }
    // Convertir identificadores y cantidades, y normalizar el texto ingresado
    $sedeId = filter_var($edicion['sede_id'] ?? null, FILTER_VALIDATE_INT);
    $insumoId = filter_var($edicion['insumo_id'] ?? null, FILTER_VALIDATE_INT);
    $nombre = trim((string) ($edicion['nombre'] ?? ''));
    $descripcion = trim((string) ($edicion['descripcion'] ?? ''));
    $cantidad = filter_var($edicion['cantidad'] ?? null, FILTER_VALIDATE_INT);
    $stockMinimo = filter_var($edicion['stock_minimo'] ?? null, FILTER_VALIDATE_INT);
    if ($sedeId === false || $sedeId < 1 || $insumoId === false || $insumoId < 1
        || $nombre === '' || mb_strlen($nombre) > 100
        || $descripcion === '' || mb_strlen($descripcion) > 500
        || $cantidad === false || $cantidad < 0
        || $stockMinimo === false || $stockMinimo < 0) {
        http_response_code(422);
        exit('Revisa el nombre, la descripción y las cantidades de todos los insumos.');
    }
    if (!$esAdministrador && $sedeId !== $sedeAsignada) {
        http_response_code(403);
        exit('Solo puedes editar inventario de tu sede asignada.');
    }
    // Evitar recibir dos cambios para el mismo insumo en la misma sede
    $clave = $sedeId . ':' . $insumoId;
    if (isset($paresEditados[$clave])) {
        http_response_code(422);
        exit('Se recibió más de una edición para el mismo insumo.');
    }
    $paresEditados[$clave] = true;
    $ediciones[] = [
        'sede_id' => $sedeId,
        'insumo_id' => $insumoId,
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'cantidad' => $cantidad,
        'stock_minimo' => $stockMinimo,
    ];
}

// Abrir los archivos que contienen los datos de insumos y existencias
$rutaInsumos = __DIR__ . '/../../data/data_acopio/insumos.json';
$rutaInventario = __DIR__ . '/../../data/data_acopio/inventario_detalle.json';
$archivoInsumos = fopen($rutaInsumos, 'c+');
$archivoInventario = fopen($rutaInventario, 'c+');
if ($archivoInsumos === false || $archivoInventario === false) {
    if (is_resource($archivoInventario)) {
        fclose($archivoInventario);
    }
    if (is_resource($archivoInsumos)) {
        fclose($archivoInsumos);
    }
    http_response_code(500);
    exit('No fue posible acceder a los archivos del inventario.');
}
// Bloquear ambos archivos para evitar escrituras simultáneas
$bloqueoInsumos = flock($archivoInsumos, LOCK_EX);
$bloqueoInventario = $bloqueoInsumos && flock($archivoInventario, LOCK_EX);
if (!$bloqueoInventario) {
    if ($bloqueoInsumos) {
        flock($archivoInsumos, LOCK_UN);
    }
    fclose($archivoInventario);
    fclose($archivoInsumos);
    http_response_code(500);
    exit('No fue posible bloquear los archivos del inventario.');
}

// Conservar los contenidos originales para poder restaurarlos si falla el guardado
rewind($archivoInsumos);
$contenidoInsumosAnterior = stream_get_contents($archivoInsumos);
rewind($archivoInventario);
$contenidoInventarioAnterior = stream_get_contents($archivoInventario);
if ($contenidoInsumosAnterior === false || $contenidoInventarioAnterior === false) {
    flock($archivoInventario, LOCK_UN);
    flock($archivoInsumos, LOCK_UN);
    fclose($archivoInventario);
    fclose($archivoInsumos);
    http_response_code(500);
    exit('No fue posible leer los archivos del inventario.');
}

// Decodificar los archivos JSON y permitir que los archivos vacíos representen listas vacías
$insumos = trim($contenidoInsumosAnterior) === '' ? [] : json_decode($contenidoInsumosAnterior, true);
$errorInsumos = json_last_error();
$inventario = trim($contenidoInventarioAnterior) === '' ? [] : json_decode($contenidoInventarioAnterior, true);
$errorInventario = json_last_error();
if (!is_array($insumos) || $errorInsumos !== JSON_ERROR_NONE
    || !is_array($inventario) || $errorInventario !== JSON_ERROR_NONE) {
    flock($archivoInventario, LOCK_UN);
    flock($archivoInsumos, LOCK_UN);
    fclose($archivoInventario);
    fclose($archivoInsumos);
    http_response_code(500);
    exit('Los archivos de insumos o inventario contienen JSON inválido.');
}

// Aplicar cada edición al insumo correspondiente y a su registro de existencias
foreach ($ediciones as $edicion) {
    // Localizar el insumo por sus identificadores de sede e insumo
    $indiceInsumo = null;
    foreach ($insumos as $posicion => $registro) {
        if (is_array($registro) && (int) ($registro['id'] ?? 0) === $edicion['insumo_id']
            && (int) ($registro['id_sede'] ?? 0) === $edicion['sede_id']) {
            $indiceInsumo = $posicion;
            break;
        }
    }
    if ($indiceInsumo === null) {
        flock($archivoInventario, LOCK_UN);
        flock($archivoInsumos, LOCK_UN);
        fclose($archivoInventario);
        fclose($archivoInsumos);
        http_response_code(422);
        exit('La sede o el insumo no existe, o el insumo no pertenece a esa sede.');
    }
    // Actualizar la información descriptiva del insumo
    $insumos[$indiceInsumo]['nombre'] = $edicion['nombre'];
    $insumos[$indiceInsumo]['descripcion'] = $edicion['descripcion'];

    // Actualizar el stock existente; si aún no hay registro, se creará uno
    $registrosEncontrados = 0;
    foreach ($inventario as &$registro) {
        if (is_array($registro) && (int) ($registro['sedeid'] ?? 0) === $edicion['sede_id']
            && (int) ($registro['insumoid'] ?? 0) === $edicion['insumo_id']) {
            $registro['stocka'] = $edicion['cantidad'];
            $registro['stockm'] = $edicion['stock_minimo'];
            $registrosEncontrados++;
        }
    }
    unset($registro);
    if ($registrosEncontrados === 0) {
        // Asignar un identificador nuevo al registro de inventario que se va a crear
        $ids = array_map(
            static fn (array $registro): int => (int) ($registro['id'] ?? 0),
            array_filter($inventario, 'is_array')
        );
        $inventario[] = [
            'id' => $ids === [] ? 1 : max($ids) + 1,
            'sedeid' => $edicion['sede_id'],
            'insumoid' => $edicion['insumo_id'],
            'stocka' => $edicion['cantidad'],
            'stockm' => $edicion['stock_minimo'],
        ];
    }
}

// Serializar las dos listas actualizadas para guardarlas como JSON
$jsonInsumos = json_encode($insumos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$jsonInventario = json_encode($inventario, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
// Reemplazar el contenido de un archivo y comprobar que la escritura se complete
$escribirJson = static function ($archivo, string $json): bool {
    return ftruncate($archivo, 0) && rewind($archivo)
        && fwrite($archivo, $json) === strlen($json) && fflush($archivo);
};
$restaurarJson = static function ($archivo, string $contenido): bool {
    return ftruncate($archivo, 0) && rewind($archivo)
        && fwrite($archivo, $contenido) === strlen($contenido) && fflush($archivo);
};
// Guardar primero los insumos y luego el inventario
$guardado = $jsonInsumos !== false && $jsonInventario !== false
    && $escribirJson($archivoInsumos, $jsonInsumos);
if ($guardado && !$escribirJson($archivoInventario, $jsonInventario)) {
    $restaurado = $restaurarJson($archivoInsumos, $contenidoInsumosAnterior)
        && $restaurarJson($archivoInventario, $contenidoInventarioAnterior);
    flock($archivoInventario, LOCK_UN);
    flock($archivoInsumos, LOCK_UN);
    fclose($archivoInventario);
    fclose($archivoInsumos);
    http_response_code(500);
    exit($restaurado
        ? 'No fue posible guardar los cambios. Se restauraron los archivos anteriores.'
        : 'No fue posible guardar ni restaurar todos los cambios; verifica los archivos JSON.');
}
// Si falla la primera escritura, restaurar el archivo de insumos y liberar los bloqueos
if (!$guardado) {
    $restaurado = $restaurarJson($archivoInsumos, $contenidoInsumosAnterior);
    flock($archivoInventario, LOCK_UN);
    flock($archivoInsumos, LOCK_UN);
    fclose($archivoInventario);
    fclose($archivoInsumos);
    http_response_code(500);
    exit($restaurado
        ? 'No fue posible guardar los cambios de los insumos.'
        : 'No fue posible guardar ni restaurar los insumos; verifica el archivo JSON.');
}

// Liberar los bloqueos y cerrar los archivos tras guardar correctamente
flock($archivoInventario, LOCK_UN);
flock($archivoInsumos, LOCK_UN);
fclose($archivoInventario);
fclose($archivoInsumos);
// Volver a la página de edición del inventario
header('Location: ../../views/acopio/inventario.php');
exit();
