<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: text/plain; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}
$usuarioActual = obtenerUsuarioActual(null, false);
$esAdministrador = $usuarioActual !== [] && esAdministradorAcopio($usuarioActual);
if ($usuarioActual === []) {
    http_response_code(403);
    exit('Inicia sesión para solicitar insumos.');
}
$origenSedeRecibida = filter_var($_POST['sede_solicitante_id'] ?? null, FILTER_VALIDATE_INT);
if ($origenSedeRecibida === false || $origenSedeRecibida < 1) {
    http_response_code(422);
    exit('Selecciona una sede solicitante válida.');
}
$origenSedeId = $esAdministrador
    ? $origenSedeRecibida
    : (isset($usuarioActual['sede_id']) ? (int) $usuarioActual['sede_id'] : null);
if ($origenSedeId === null || $origenSedeId < 1) {
    http_response_code(403);
    exit('Tu cuenta no tiene una sede asignada para solicitar insumos.');
}
if (!$esAdministrador && $origenSedeRecibida !== $origenSedeId) {
    http_response_code(403);
    exit('Solo puedes crear solicitudes para tu sede asignada.');
}
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga el formulario.');
}
$insumoOrigenId = filter_var($_POST['insumo_origen_id'] ?? null, FILTER_VALIDATE_INT);
$cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT);
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
if ($insumoOrigenId === false || $insumoOrigenId < 1 || $cantidad === false || $cantidad < 1
    || $descripcion !== '' && mb_strlen($descripcion) > 500) {
    http_response_code(422);
    exit('Selecciona un insumo y una cantidad válida.');
}

$directorioDatos = __DIR__ . '/../../data/data_acopio/';
$sedes = json_decode((string) file_get_contents($directorioDatos . 'sedes.json'), true);
$insumos = json_decode((string) file_get_contents($directorioDatos . 'insumos.json'), true);
$inventario = json_decode((string) file_get_contents($directorioDatos . 'inventario_detalle.json'), true);
if (!is_array($sedes) || !is_array($insumos) || !is_array($inventario)
    || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    exit('No fue posible leer las sedes y el inventario.');
}
$sedeDestinoId = null;
foreach ($insumos as $insumo) {
    if (is_array($insumo) && (int) ($insumo['id'] ?? 0) === $insumoOrigenId) {
        $sedeDestinoId = (int) ($insumo['id_sede'] ?? 0);
        break;
    }
}
$sedeOrigenExiste = false;
$sedeDestinoExiste = false;
foreach ($sedes as $sede) {
    if (!is_array($sede)) continue;
    if ((int) ($sede['id'] ?? 0) === $origenSedeId) $sedeOrigenExiste = true;
    if ($sedeDestinoId !== null && (int) ($sede['id'] ?? 0) === $sedeDestinoId) $sedeDestinoExiste = true;
}
if ($sedeDestinoId === null || !$sedeDestinoExiste || !$sedeOrigenExiste || $sedeDestinoId === $origenSedeId) {
    http_response_code(422);
    exit('El insumo debe pertenecer a otra sede registrada.');
}
$stockDisponible = 0;
foreach ($inventario as $registro) {
    if (is_array($registro) && (int) ($registro['sedeid'] ?? 0) === $sedeDestinoId
        && (int) ($registro['insumoid'] ?? 0) === $insumoOrigenId) {
        $stockDisponible = (int) ($registro['stocka'] ?? 0);
        break;
    }
}
if ($stockDisponible < $cantidad) {
    http_response_code(422);
    exit('La cantidad solicitada supera las existencias actuales de la sede proveedora.');
}

$rutaSolicitudes = $directorioDatos . 'solicitudes.json';
$archivo = fopen($rutaSolicitudes, 'c+');
if ($archivo === false || !flock($archivo, LOCK_EX)) {
    if (is_resource($archivo)) fclose($archivo);
    http_response_code(500);
    exit('No fue posible acceder a las solicitudes.');
}
rewind($archivo);
$contenido = stream_get_contents($archivo);
$solicitudes = $contenido !== false && trim($contenido) !== '' ? json_decode($contenido, true) : [];
if (!is_array($solicitudes) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivo, LOCK_UN);
    fclose($archivo);
    http_response_code(500);
    exit('El archivo de solicitudes contiene JSON inválido.');
}
$insumoSolicitado = null;
foreach ($insumos as $insumo) {
    if (is_array($insumo) && (int) ($insumo['id'] ?? 0) === $insumoOrigenId) {
        $insumoSolicitado = $insumo;
        break;
    }
}
$ids = array_map(static fn (array $solicitud): int => (int) ($solicitud['id'] ?? 0), array_filter($solicitudes, 'is_array'));
$solicitudes[] = [
    'id' => $ids === [] ? 1 : max($ids) + 1,
    'origen_sede_id' => $origenSedeId,
    'destino_sede_id' => $sedeDestinoId,
    'insumo_origen_id' => $insumoOrigenId,
    'nombre_insumo' => (string) ($insumoSolicitado['nombre'] ?? 'Insumo'),
    'cantidad' => $cantidad,
    'descripcion' => $descripcion,
    'solicitante_id' => (string) ($usuarioActual['id'] ?? ''),
    'solicitante_nombre' => (string) ($usuarioActual['name'] ?? ''),
    'estado' => 'pendiente',
    'fecha' => date('Y-m-d H:i:s'),
];
$json = json_encode($solicitudes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false || !ftruncate($archivo, 0) || !rewind($archivo)
    || fwrite($archivo, $json) !== strlen($json) || !fflush($archivo)) {
    flock($archivo, LOCK_UN);
    fclose($archivo);
    http_response_code(500);
    exit('No fue posible guardar la solicitud.');
}
flock($archivo, LOCK_UN);
fclose($archivo);
header('Location: ../../views/acopio/solicitudes.php');
exit();
