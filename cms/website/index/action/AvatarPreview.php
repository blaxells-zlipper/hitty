<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$username = trim((string)($_GET['username'] ?? ''));
if (!preg_match('/^[a-zA-Z0-9_\-.]{3,15}$/D', $username)) {
    echo json_encode(['found' => false]);
    exit;
}

$query = $pdo->prepare('SELECT look FROM users WHERE username = :username LIMIT 1');
$query->execute(['username' => $username]);
$look = $query->fetchColumn();
if (!is_string($look) || $look === '') {
    echo json_encode(['found' => false]);
    exit;
}

// Reuse a local rendered head when available without depending on an external proxy.
$cacheName = hash('sha256', $look) . '.head-v2.png';
$cachePath = dirname(__DIR__, 3) . '/assets/mobile/avatar-cache/' . $cacheName;
$image = is_file($cachePath)
    ? '/assets/mobile/avatar-cache/' . $cacheName . '?v=' . filemtime($cachePath)
    : 'https://www.habbo.com/habbo-imaging/avatarimage?figure=' . rawurlencode($look) . '&direction=2&head_direction=2&headonly=1';

echo json_encode([
    'found' => true,
    'image' => $image,
], JSON_UNESCAPED_SLASHES);
