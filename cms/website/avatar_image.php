<?php
require_once dirname(__DIR__, 1) . '/website/global/global.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Content-Type: image/png");

function fetchImageWithCurl($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    $data = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($httpCode === 200 && $data !== false && strlen($data) > 100) ? $data : false;
}

// 1x1 transparent PNG fallback if all else fails
$transparentPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

if (!empty($_GET['user'])) {
    $user = trim($_GET['user']);
    $direction = (int)($_GET['direction'] ?? 2);
    if ($direction < 0 || $direction > 7) {
        $direction = 2;
    }
    $headOnly = !isset($_GET['headonly']) || $_GET['headonly'] !== '0';

    $sql = "SELECT look FROM users WHERE username = :username LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['username' => $user]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $look = ($row && !empty($row['look'])) ? $row['look'] : 'hr-115-42.hd-195-19.ch-3030-82.lg-275-1408';
    $imageUrl = "https://www.habbo.com/habbo-imaging/avatarimage?figure=" . urlencode($look)
        . "&direction=" . $direction
        . "&head_direction=" . $direction
        . ($headOnly ? "&headonly=1" : "");

    $imageData = fetchImageWithCurl($imageUrl);
    if ($imageData !== false) {
        header("Content-Length: " . strlen($imageData));
        echo $imageData;
        exit;
    }
}

header("Content-Length: " . strlen($transparentPng));
echo $transparentPng;
exit;
