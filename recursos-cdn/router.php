<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = realpath(__DIR__);
$file = realpath($root . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR));

if ($file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !is_file($file)) {
    http_response_code(404);
    exit('Not found');
}

$mime = mime_content_type($file) ?: 'application/octet-stream';
$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$overrides = [
    'json' => 'application/json; charset=utf-8',
    'xml' => 'application/xml; charset=utf-8',
    'nitro' => 'application/octet-stream',
    'swf' => 'application/x-shockwave-flash',
    'map' => 'application/json',
];
header('Content-Type: ' . ($overrides[$extension] ?? $mime));
header('Content-Length: ' . filesize($file));
header('Cache-Control: public, max-age=3600');

if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    readfile($file);
}
exit;
