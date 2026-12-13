<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
$figure = $securityManager->sanitize($_GET['figure']);
$direction = $securityManager->sanitize($_GET['direction']);
$gesture = "std";
if(!empty($_GET['gesture'])) {
    $gesture = $securityManager->sanitize($_GET['gesture']);
}
$fondType = 'image';
if ($_GET['fond'] === "999") {
    $fondType = 'transparent';
}
$fondImagePath = realpath(__DIR__ . '/../../../assets/img/badge-perso/' . $securityManager->sanitize($_GET['fond']) . '.png');

$avatarUrl = "https://www.habbo.com/habbo-imaging/avatarimage?figure={$figure}&direction={$direction}&head_direction={$direction}&action=std&gesture={$gesture}&size=l";
$ch = curl_init($avatarUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
$avatarData = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($avatarData === false || $httpCode !== 200) {
    die("Impossible de récupérer l'avatar. Erreur HTTP: $httpCode");
}

$avatar = imagecreatefromstring($avatarData);
if (!$avatar) {
    die("Erreur lors du chargement de l'image.");
}

$avatar = imagescale($avatar, 64);

$avatarWidth = imagesx($avatar);
$avatarHeight = imagesy($avatar);

$cropX = ($avatarWidth - 38) / 2;
$cropY = ($avatarHeight - 61) / 2;

$croppedAvatar = imagecrop($avatar, ['x' => $cropX, 'y' => $cropY, 'width' => 40, 'height' => 40]);
if ($croppedAvatar === false) {
    die("Erreur lors du recadrage de l'image.");
}

if ($fondType === 'transparent') {
    $output = imagecreatetruecolor(40, 40);
    imagesavealpha($output, true);
    $transparent = imagecolorallocatealpha($output, 0, 0, 0, 127);
    imagefill($output, 0, 0, $transparent);
} elseif ($fondType === 'image' && file_exists($fondImagePath)) {
    $output = imagecreatefrompng($fondImagePath);
    $output = imagescale($output, 40, 40);
} else {
    die("Type de fond invalide.");
}

imagecopy($output, $croppedAvatar, 0, 0, 0, 0, 40, 40);

header('Content-Type: image/png');
imagepng($output);

imagedestroy($avatar);
imagedestroy($croppedAvatar);
imagedestroy($output);
