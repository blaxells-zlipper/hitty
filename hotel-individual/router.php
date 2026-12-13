<?php
// Standalone game. No MMO bootstrap, session, inventory or database connection.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($path === '/hotel' || $path === '/hotel/') $path = '/index.html';
elseif (str_starts_with($path, '/hotel/')) $path = substr($path, 6);
$root = realpath(__DIR__);
$file = realpath($root . $path);
$isResource = false;
if (preg_match('~^/resources/(furniture|icons)/([a-zA-Z0-9_@%+*,.\-]+)\.(nitro|png)$~', $path, $match) && !str_contains($match[2], '..')) {
    $assetRoot = dirname(__DIR__) . '/Pack Habboworld/cdm.habboworld.be';
    if ($match[1] === 'furniture' && $match[3] === 'nitro') $file = realpath($assetRoot . '/assets/furniture/' . $match[2] . '.nitro');
    elseif ($match[1] === 'icons' && $match[3] === 'png') $file = realpath($assetRoot . '/dcr/hof_furni/icon/' . $match[2] . '.png');
    else $file = false;
    $isResource = $file && str_starts_with($file, realpath($assetRoot) . DIRECTORY_SEPARATOR);
}
$mime = ['html'=>'text/html; charset=utf-8','css'=>'text/css; charset=utf-8','js'=>'text/javascript; charset=utf-8','json'=>'application/json; charset=utf-8','png'=>'image/png','svg'=>'image/svg+xml','nitro'=>'application/octet-stream'];
$ext = $file ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : '';
if (!$file || (!$isResource && !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) || !is_file($file) || !isset($mime[$ext]) || str_contains($path, '/tests/')) {
    http_response_code(404); exit('Not found');
}
header('Content-Type: ' . $mime[$ext]);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');
if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') readfile($file);
