<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

$sourceUrl = 'https://sismosve.rafnixg.dev/api/sismos';
$cachePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'alerta-tierra-sismosve-cache.json';
$cacheMaxAge = 55;

if (is_file($cachePath) && (time() - (int) filemtime($cachePath)) < $cacheMaxAge) {
    readfile($cachePath);
    exit;
}

if (!function_exists('curl_init')) {
    http_response_code(502);
    echo json_encode(['error' => 'La extensión cURL de PHP no está habilitada.']);
    exit;
}

$curl = curl_init($sourceUrl);
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
    CURLOPT_USERAGENT => 'AlertaTierra/1.0 (consulta educativa de sismicidad)',
]);
$body = curl_exec($curl);
$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$curlError = curl_error($curl);
curl_close($curl);

$decoded = is_string($body) ? json_decode($body, true) : null;
if ($status < 200 || $status >= 300 || !is_array($decoded) || !isset($decoded['features']) || !is_array($decoded['features'])) {
    http_response_code(502);
    echo json_encode([
        'error' => 'No se pudieron obtener los sismos recientes.',
        'detail' => $curlError !== '' ? $curlError : 'La fuente externa no devolvió un catálogo válido.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false) {
    http_response_code(502);
    echo json_encode(['error' => 'No se pudo preparar la respuesta sísmica.']);
    exit;
}

@file_put_contents($cachePath, $json, LOCK_EX);
echo $json;
