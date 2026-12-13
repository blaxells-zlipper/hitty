<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

function createThumbnail($srcPath, $destPath, $width = 150, $height = 150) {
    if (!file_exists($srcPath)) return false;

    $imageInfo = getimagesize($srcPath);
    $mime = $imageInfo['mime'];

    switch ($mime) {
        case 'image/jpeg':
            $srcImg = imagecreatefromjpeg($srcPath);
            break;
        case 'image/png':
            $srcImg = imagecreatefrompng($srcPath);
            break;
        case 'image/webp':
            $srcImg = imagecreatefromwebp($srcPath);
            break;
        default:
            return false;
    }

    $thumb = imagecreatetruecolor($width, $height);
    imagecopyresampled(
        $thumb,
        $srcImg,
        0, 0, 0, 0,
        $width, $height,
        imagesx($srcImg),
        imagesy($srcImg)
    );

    if (!is_dir(dirname($destPath))) {
        mkdir(dirname($destPath), 0755, true);
    }

    imagejpeg($thumb, $destPath, 85);

    imagedestroy($thumb);
    imagedestroy($srcImg);

    return true;
}

if (!empty($_GET['playerId'])) {
    $playerId = $_GET['playerId'];
    $sql = "SELECT * FROM users WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $playerId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        exit;
    }
} else {
    exit;
}
?>
<div class="moduleProfilePhotosScroll ScrollBox">
    <?php
    $sqlPhotos = "SELECT * FROM camera_web WHERE user_id = :user_id";
    $stmtPhotos = $pdo->prepare($sqlPhotos);
    $stmtPhotos->execute(['user_id' => $user['id']]);
    $photos = $stmtPhotos->fetchAll(PDO::FETCH_ASSOC);

    if (!$photos) {
        echo '
        <div class="Empty">
            <div class="FrankIcon"></div>
            <div class="EmptyText">Este usuario no tiene fotos.</div>
        </div>';
    }

    $baseDir = realpath(__DIR__ . '/../../../public');

    foreach ($photos as $photo) {
        $photoUrl = $photo['url'];
        $thumbUrl = str_replace('/assets/camera/', '/assets/camera/', $photoUrl);

        $originalPath = $baseDir . $photoUrl;
        $thumbPath = $baseDir . $thumbUrl;

        if (!file_exists($thumbPath)) {
            createThumbnail($originalPath, $thumbPath);
        }

        echo '
        <div class="moduleProfilePhotosContainer">
            <img src="' . htmlspecialchars($thumbUrl) . '" alt="Photo joueur" loading="lazy" />
        </div>';
    }
    ?>
</div>
