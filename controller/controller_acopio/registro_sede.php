<?php
// Cargar las funciones de autenticación y la sesión de Acopio
require_once __DIR__ . '/auth.php';

// Devolver los errores del controlador como texto plano
header('Content-Type: text/plain; charset=utf-8');
// Aceptar únicamente solicitudes POST para registrar sedes
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}
// Exigir una sesión de administrador para registrar una sede
$usuarioActual = obtenerUsuarioActual(null, false);
if ($usuarioActual === [] || !esAdministradorAcopio($usuarioActual)
    || !empty($usuarioActual['must_change_password'])) {
    http_response_code(403);
    exit('Solo el administrador puede registrar sedes.');
}
// Validar que el token CSRF enviado corresponda a la sesión actual
$tokenSesion = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(403);
    exit('La sesión expiró. Recarga el formulario.');
}

// Obtener y normalizar los datos de la sede enviados por el formulario
$nombre = trim((string) ($_POST['nombre'] ?? ''));
$estado = trim((string) ($_POST['estado'] ?? ''));
$ubicacion = trim((string) ($_POST['ubicacion'] ?? ''));
$stockTotal = filter_var($_POST['stockt'] ?? null, FILTER_VALIDATE_INT);
$contacto = trim((string) ($_POST['contacto'] ?? ''));
// Comprobar que los campos tengan contenido y el stock sea un entero no negativo
if ($nombre === '' || mb_strlen($nombre) > 100 || $estado === '' || mb_strlen($estado) > 80
    || $ubicacion === '' || mb_strlen($ubicacion) > 160 || $contacto === '' || mb_strlen($contacto) > 160
    || $stockTotal === false || $stockTotal < 0) {
    http_response_code(422);
    exit('Revisa los campos e ingresa cantidades válidas.');
}

// Abrir y bloquear el archivo de sedes para evitar escrituras simultáneas
$ruta = __DIR__ . '/../../data/data_acopio/sedes.json';
$archivo = fopen($ruta, 'c+');
if ($archivo === false || !flock($archivo, LOCK_EX)) {
    if (is_resource($archivo)) fclose($archivo);
    http_response_code(500);
    exit('No fue posible acceder a las sedes.');
}
// Leer y decodificar las sedes registradas
rewind($archivo);
$contenido = stream_get_contents($archivo);
$sedes = $contenido !== false ? json_decode($contenido, true) : null;
// Liberar el archivo y responder con error si el JSON no es válido
if (!is_array($sedes) || json_last_error() !== JSON_ERROR_NONE) {
    flock($archivo, LOCK_UN);
    fclose($archivo);
    http_response_code(500);
    exit('El archivo de sedes contiene JSON inválido.');
}
// Obtener los identificadores existentes y agregar la nueva sede con el siguiente ID
$ids = array_map(static fn (array $sede): int => (int) ($sede['id'] ?? 0), array_filter($sedes, 'is_array'));
$sedes[] = [
    'id' => $ids === [] ? 1 : max($ids) + 1,
    'nombre' => $nombre,
    'estado' => $estado,
    'ubicacion' => $ubicacion,
    'cantidadp' => 0,
    'stockt' => $stockTotal,
    'contacto' => $contacto,
];
// Convertir la lista actualizada de sedes a JSON legible
$json = json_encode($sedes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
// Reemplazar el contenido del archivo y comprobar que la escritura se complete
if ($json === false || !ftruncate($archivo, 0) || !rewind($archivo)
    || fwrite($archivo, $json) !== strlen($json) || !fflush($archivo)) {
    flock($archivo, LOCK_UN);
    fclose($archivo);
    http_response_code(500);
    exit('No fue posible guardar la nueva sede.');
}
// Liberar el bloqueo y cerrar el archivo después de guardar la sede
flock($archivo, LOCK_UN);
fclose($archivo);
// Volver al panel principal de Acopio tras completar el registro
header('Location: ../../views/acopio/index.php');
exit();
