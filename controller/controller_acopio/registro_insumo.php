<?php
// Cargar las funciones de autenticación y la sesión de Acopio
require_once __DIR__ . '/auth.php';

// Las respuestas de error se devuelven como texto plano
header('Content-Type: text/plain; charset=utf-8');
// Aceptar únicamente solicitudes POST
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}
// Requerir una cuenta autenticada y asociarla con una sede antes de registrar insumos
$usuarioActual = obtenerUsuarioActual(null, false);
if ($usuarioActual === []) {
    http_response_code(403);
    exit('Inicia sesión para registrar un insumo.');
}
if (!empty($usuarioActual['must_change_password'])) {
    http_response_code(403);
    exit('Cambia la contraseña temporal antes de registrar insumos.');
}
$esAdministrador = esAdministradorAcopio($usuarioActual);
$sedeAsignada = isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null;
if (!$esAdministrador && ($sedeAsignada === null || $sedeAsignada < 1)) {
    http_response_code(403);
    exit('Tu cuenta no tiene una sede asignada. No puedes registrar insumos.');
}
// Validar el token CSRF del formulario
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga el formulario.');
}

// Obtener y validar los campos del insumo enviados por el formulario
$nombre = trim((string) ($_POST['nombre'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
$categoria = filter_var($_POST['categoriaid'] ?? null, FILTER_VALIDATE_INT);
$unidad = trim((string) ($_POST['unidad_medida'] ?? ''));
$sedeId = filter_var($_POST['id_sede'] ?? null, FILTER_VALIDATE_INT);
$sedeId = $esAdministrador ? $sedeId : $sedeAsignada;
$cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT);
if ($nombre === '' || mb_strlen($nombre) > 100 || $descripcion === '' || mb_strlen($descripcion) > 500
    || !in_array($categoria, [0, 1, 2, 3], true) || $unidad === '' || mb_strlen($unidad) > 40
    || $sedeId === false || $sedeId < 1 || $cantidad === false || $cantidad < 0) {
    http_response_code(422);
    exit('Revisa los campos del insumo.');
}

// Leer las sedes y comprobar que el archivo contenga JSON válido
$rutaSedes = __DIR__ . '/../../data/data_acopio/sedes.json';
$contenidoSedes = is_readable($rutaSedes) ? file_get_contents($rutaSedes) : false;
$sedes = $contenidoSedes !== false ? json_decode($contenidoSedes, true) : null;
if (!is_array($sedes) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible leer las sedes.');
}
// Confirmar que la sede seleccionada esté registrada
$sedeExiste = false;
foreach ($sedes as $sede) {
    if (is_array($sede) && (int) ($sede['id'] ?? 0) === $sedeId) $sedeExiste = true;
}
if (!$sedeExiste) {
    http_response_code(422);
    exit('La sede seleccionada no existe.');
}

// Abrir los archivos de insumos y existencias para registrar el nuevo elemento
$rutaInsumos = __DIR__ . '/../../data/data_acopio/insumos.json';
$rutaInventario = __DIR__ . '/../../data/data_acopio/inventario_detalle.json';
$archivoInsumos = fopen($rutaInsumos, 'c+');
$archivoInventario = fopen($rutaInventario, 'c+');
if ($archivoInsumos === false || $archivoInventario === false
    || !flock($archivoInsumos, LOCK_EX) || !flock($archivoInventario, LOCK_EX)) {
    if (is_resource($archivoInventario)) fclose($archivoInventario);
    if (is_resource($archivoInsumos)) {
        if (flock($archivoInsumos, LOCK_UN)) {
            fclose($archivoInsumos);
        } else {
            fclose($archivoInsumos);
        }
    }
    http_response_code(500);
    exit('No fue posible acceder a los archivos del inventario.');
}

// Leer ambas listas, tratando archivos vacíos como listas sin registros
rewind($archivoInsumos);
$contenidoInsumos = stream_get_contents($archivoInsumos);
$insumos = $contenidoInsumos !== false && trim($contenidoInsumos) !== ''
    ? json_decode($contenidoInsumos, true)
    : [];
$errorInsumos = json_last_error();
rewind($archivoInventario);
$contenidoInventario = stream_get_contents($archivoInventario);
$inventario = $contenidoInventario !== false && trim($contenidoInventario) !== ''
    ? json_decode($contenidoInventario, true)
    : [];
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

// Asignar un identificador y agregar los datos descriptivos del nuevo insumo
$idsInsumos = array_map(static fn (array $insumo): int => (int) ($insumo['id'] ?? 0), array_filter($insumos, 'is_array'));
$insumoId = $idsInsumos === [] ? 1 : max($idsInsumos) + 1;
$insumos[] = [
    'id' => $insumoId,
    'id_sede' => $sedeId,
    'nombre' => $nombre,
    'descripcion' => $descripcion,
    'categoriaid' => $categoria,
    'unidad_medida' => $unidad,
];
// Crear también el registro inicial de existencias asociado al insumo y a la sede
$idsInventario = array_map(
    static fn (array $registro): int => (int) ($registro['id'] ?? 0),
    array_filter($inventario, 'is_array')
);
$inventario[] = [
    'id' => $idsInventario === [] ? 1 : max($idsInventario) + 1,
    'sedeid' => $sedeId,
    'insumoid' => $insumoId,
    'stocka' => $cantidad,
    'stockm' => 0,
];
// Preparar las dos listas actualizadas en formato JSON
$jsonInsumos = json_encode($insumos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$jsonInventario = json_encode($inventario, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
// Crear funciones auxiliares locales para escribir y restaurar los archivos
$escribirJson = static function ($archivo, string $json): bool {
    return ftruncate($archivo, 0) && rewind($archivo)
        && fwrite($archivo, $json) === strlen($json) && fflush($archivo);
};
$restaurarInsumos = static function () use ($archivoInsumos, $contenidoInsumos): bool {
    return ftruncate($archivoInsumos, 0) && rewind($archivoInsumos)
        && fwrite($archivoInsumos, (string) $contenidoInsumos) === strlen((string) $contenidoInsumos)
        && fflush($archivoInsumos);
};
$restaurarInventario = static function () use ($archivoInventario, $contenidoInventario): bool {
    return ftruncate($archivoInventario, 0) && rewind($archivoInventario)
        && fwrite($archivoInventario, (string) $contenidoInventario) === strlen((string) $contenidoInventario)
        && fflush($archivoInventario);
};

// Guardar primero los datos del insumo y después el stock inicial
$guardado = $jsonInsumos !== false && $jsonInventario !== false
    && $escribirJson($archivoInsumos, $jsonInsumos);
if ($guardado && !$escribirJson($archivoInventario, $jsonInventario)) {
    $restaurado = $restaurarInsumos() && $restaurarInventario();
    flock($archivoInventario, LOCK_UN);
    flock($archivoInsumos, LOCK_UN);
    fclose($archivoInventario);
    fclose($archivoInsumos);
    http_response_code(500);
    exit($restaurado
        ? 'No fue posible guardar el stock inicial. Se restauraron los archivos JSON anteriores.'
        : 'No fue posible guardar el stock inicial ni restaurar los archivos anteriores; verifica los archivos JSON.');
}
// Si no se pudo guardar el insumo, intentar restaurar el archivo correspondiente
if (!$guardado) {
    $restaurado = $restaurarInsumos();
    flock($archivoInventario, LOCK_UN);
    flock($archivoInsumos, LOCK_UN);
    fclose($archivoInventario);
    fclose($archivoInsumos);
    http_response_code(500);
    exit($restaurado
        ? 'No fue posible guardar el nuevo insumo.'
        : 'No fue posible guardar ni restaurar el archivo de insumos; verifica el archivo JSON.');
}
// Liberar los bloqueos y cerrar ambos archivos tras guardar correctamente
flock($archivoInventario, LOCK_UN);
flock($archivoInsumos, LOCK_UN);
fclose($archivoInventario);
fclose($archivoInsumos);
// Volver al panel de inventario de Acopio
header('Location: ../../views/acopio/index.php');
exit();
