<?php
require_once __DIR__ . '/website/global/global.php';
require_once __DIR__ . '/website/global/voice-notes.php';

$path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/mobile/session', PHP_URL_PATH), '/');
$operation = explode('/', $path)[1] ?? 'session';
$avatarOrigins = [rtrim(SITE_URL, '/'), rtrim(NITRO_URL, '/')];

$avatarCacheDirectory = __DIR__ . '/assets/mobile/avatar-cache';
$avatarCachePath = static fn (string $look): string => $avatarCacheDirectory . '/' . hash('sha256', $look) . '.head-v2.png';
$cropAvatarPng = static function (string $binary): string {
    $image = @imagecreatefromstring($binary);
    if (!$image) return $binary;

    $width = imagesx($image);
    $height = imagesy($image);
    $left = $width;
    $top = $height;
    $right = -1;
    $bottom = -1;

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7f;
            if ($alpha >= 120) continue;
            $left = min($left, $x);
            $top = min($top, $y);
            $right = max($right, $x);
            $bottom = max($bottom, $y);
        }
    }

    if ($right < $left || $bottom < $top) {
        imagedestroy($image);
        return $binary;
    }

    $padding = 4;
    $contentWidth = $right - $left + 1;
    $contentHeight = $bottom - $top + 1;
    $side = max($contentWidth, $contentHeight) + ($padding * 2);
    $cropped = imagecreatetruecolor($side, $side);
    imagealphablending($cropped, false);
    imagesavealpha($cropped, true);
    $transparent = imagecolorallocatealpha($cropped, 0, 0, 0, 127);
    imagefill($cropped, 0, 0, $transparent);
    imagecopy(
        $cropped,
        $image,
        intdiv($side - $contentWidth, 2),
        intdiv($side - $contentHeight, 2),
        $left,
        $top,
        $contentWidth,
        $contentHeight
    );

    ob_start();
    imagepng($cropped);
    $result = (string)ob_get_clean();
    imagedestroy($cropped);
    imagedestroy($image);
    return $result !== '' ? $result : $binary;
};
$avatarImageUrl = static function (string $look) use ($avatarCachePath): string {
    $cachePath = $avatarCachePath($look);
    $version = is_file($cachePath) ? (string)filemtime($cachePath) : '0';
    return SITE_URL . '/mobile/avatar-image?look=' . rawurlencode($look) . '&head=2&v=' . $version;
};

$sendRcon = static function (string $command, array $data): bool {
    if (!function_exists('socket_create')) return false;

    $socket = @socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
    if (!$socket) return false;

    @socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, ['sec' => 1, 'usec' => 0]);
    @socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 1, 'usec' => 0]);
    if (!@socket_connect($socket, '127.0.0.1', 3001)) {
        @socket_close($socket);
        return false;
    }

    $payload = json_encode(['key' => $command, 'data' => $data]);
    $written = is_string($payload) ? @socket_write($socket, $payload, strlen($payload)) : false;
    @socket_close($socket);
    return $written !== false;
};

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($operation === 'news') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'response' => 'Método no permitido.']);
        exit;
    }
    $statement = $pdo->query('SELECT n.id, n.title, n.image_url, n.body, n.created_at, COALESCE(u.username, \'Equipo Hitty\') AS author FROM habboworld_news n LEFT JOIN users u ON u.id = n.user_id ORDER BY n.created_at DESC, n.id DESC LIMIT 5');
    $articles = array_map(static function (array $article): array {
        $image = trim((string)$article['image_url']);
        if ($image !== '' && !preg_match('#^https?://#i', $image)) $image = rtrim(SITE_URL, '/') . '/' . ltrim($image, '/');
        $plainBody = html_entity_decode(strip_tags((string)$article['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plainBody = preg_replace('/\s+/u', ' ', trim($plainBody));
        return [
            'author' => (string)$article['author'],
            'body' => $plainBody,
            'createdAt' => (string)$article['created_at'],
            'id' => (int)$article['id'],
            'imageUrl' => $image,
            'title' => (string)$article['title'],
        ];
    }, $statement->fetchAll(PDO::FETCH_ASSOC));
    echo json_encode(['success' => true, 'data' => ['articles' => $articles]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($operation === 'achievement-image') {
    $name = preg_replace('/[^A-Za-z0-9_]/', '', (string)($_GET['name'] ?? ''));
    $level = max(1, min(100, (int)($_GET['level'] ?? 1)));
    $path = dirname(__DIR__) . '/cdm.habboworld.be/c_images/album1584/ACH_' . $name . $level . '.gif';
    if (!is_file($path)) $path = dirname(__DIR__) . '/cdm.habboworld.be/c_images/Quests/ach_receive_star.png';
    header('Content-Type: ' . (str_ends_with($path, '.gif') ? 'image/gif' : 'image/png'));
    header('Cache-Control: public, max-age=86400');
    readfile($path);
    exit;
}

if ($operation === 'achievement-category-image') {
    $category = preg_replace('/[^a-z_]/', '', strtolower((string)($_GET['category'] ?? 'identity')));
    $path = dirname(__DIR__) . '/cdm.habboworld.be/c_images/Quests/achcategory_' . $category . '_active.png';
    if (!is_file($path)) $path = dirname(__DIR__) . '/cdm.habboworld.be/c_images/Quests/ach_receive_star.png';
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=86400');
    readfile($path);
    exit;
}

if ($operation === 'avatar-cache') {
    $requestOrigin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($requestOrigin !== '') {
        $originHost = parse_url($requestOrigin, PHP_URL_HOST);
        if (in_array(rtrim($requestOrigin, '/'), $avatarOrigins, true)) {
            header('Access-Control-Allow-Origin: ' . $requestOrigin);
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Headers: Content-Type');
            header('Vary: Origin');
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false]);
        exit;
    }

    $payload = json_decode((string)file_get_contents('php://input'), true);
    $look = trim((string)($payload['look'] ?? ''));
    $image = (string)($payload['image'] ?? '');
    if (($payload['headOnly'] ?? false) !== true || $look === '' || strlen($look) > 500 || !preg_match('/^[a-z0-9._-]+(?:\.[a-z0-9._-]+)*$/i', $look)
        || !preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $image, $match)) {
        http_response_code(422);
        echo json_encode(['success' => false]);
        exit;
    }
    $binary = base64_decode($match[1], true);
    $size = is_string($binary) ? @getimagesizefromstring($binary) : false;
    if (!is_string($binary) || strlen($binary) > 300000 || !$size || $size[0] > 200 || $size[1] > 250) {
        http_response_code(422);
        echo json_encode(['success' => false]);
        exit;
    }
    if (!is_dir($avatarCacheDirectory)) @mkdir($avatarCacheDirectory, 0775, true);
    $saved = @file_put_contents($avatarCachePath($look), $cropAvatarPng($binary), LOCK_EX) !== false;
    if ($saved) @unlink($avatarCacheDirectory . '/' . hash('sha256', $look) . '.look');
    echo json_encode(['success' => $saved]);
    exit;
}

if ($operation === 'avatar-pending') {
    $requestOrigin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($requestOrigin !== '') {
        $originHost = parse_url($requestOrigin, PHP_URL_HOST);
        if (in_array(rtrim($requestOrigin, '/'), $avatarOrigins, true)) {
            header('Access-Control-Allow-Origin: ' . $requestOrigin);
            header('Access-Control-Allow-Credentials: true');
            header('Vary: Origin');
        }
    }
    header('Content-Type: application/json; charset=utf-8');
    $figures = [];
    foreach (array_slice(glob($avatarCacheDirectory . '/*.look') ?: [], 0, 50) as $pendingPath) {
        $figure = trim((string)@file_get_contents($pendingPath));
        if ($figure !== '' && strlen($figure) <= 500 && preg_match('/^[a-z0-9._-]+(?:\.[a-z0-9._-]+)*$/i', $figure)) {
            $figures[] = $figure;
        }
    }
    echo json_encode(['figures' => array_values(array_unique($figures))]);
    exit;
}

if ($operation === 'avatar-image') {
    $look = trim((string)($_GET['look'] ?? ''));
    $headOnly = (string)($_GET['head'] ?? '1') !== '0';
    $cachePath = $look !== '' ? $avatarCachePath($look) : '';
    if ($headOnly && $cachePath !== '' && is_file($cachePath)) {
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=60');
        readfile($cachePath);
        exit;
    }
    if ($look !== '' && strlen($look) <= 500 && preg_match('/^[a-z0-9._-]+(?:\.[a-z0-9._-]+)*$/i', $look)) {
        if (!is_dir($avatarCacheDirectory)) @mkdir($avatarCacheDirectory, 0775, true);
        @file_put_contents($avatarCacheDirectory . '/' . hash('sha256', $look) . '.look', $look, LOCK_EX);
    }
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Location: https://www.habbo.com/habbo-imaging/avatarimage?figure=' . rawurlencode($look)
        . '&direction=3&head_direction=3&headonly=' . ($headOnly ? '1' : '0') . '&size=l');
    exit;
}

$ensureMobileTables = static function (PDO $pdo): void {
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_presence (
            user_id INT NOT NULL,
            heartbeat_at INT NOT NULL,
            PRIMARY KEY (user_id),
            KEY heartbeat (heartbeat_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_chat_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            sender_id INT NOT NULL,
            receiver_id INT NOT NULL,
            message VARCHAR(500) NOT NULL,
            sent_at INT NOT NULL,
            read_at INT NULL DEFAULT NULL,
            source_offline_id INT NULL DEFAULT NULL,
            origin VARCHAR(12) NOT NULL DEFAULT \'game\',
            game_delivered_at INT NULL DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY source_offline (source_offline_id),
            KEY receiver_unread (receiver_id, read_at, sent_at),
            KEY conversation (sender_id, receiver_id, sent_at),
            KEY game_delivery (origin, game_delivered_at, sent_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_chat_privacy (
            user_id INT NOT NULL,
            accept_message_requests TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_launcher_settings (
            user_id INT NOT NULL,
            avatar_effect INT NOT NULL DEFAULT 0,
            PRIMARY KEY (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_chat_contacts (
            user_id INT NOT NULL,
            contact_id INT NOT NULL,
            status ENUM(\'pending\', \'accepted\') NOT NULL DEFAULT \'pending\',
            updated_at INT NOT NULL,
            PRIMARY KEY (user_id, contact_id),
            KEY contact_status (contact_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');

    $columns = $pdo->query("SHOW COLUMNS FROM mobile_chat_messages")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('origin', $columns, true)) {
        $pdo->exec("ALTER TABLE mobile_chat_messages ADD origin VARCHAR(12) NOT NULL DEFAULT 'game' AFTER source_offline_id");
    }
    if (!in_array('game_delivered_at', $columns, true)) {
        $pdo->exec('ALTER TABLE mobile_chat_messages ADD game_delivered_at INT NULL DEFAULT NULL AFTER origin');
        $pdo->exec('CREATE INDEX game_delivery ON mobile_chat_messages (origin, game_delivered_at, sent_at)');
    }

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_friend_groups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            owner_id INT NOT NULL,
            name VARCHAR(25) NOT NULL,
            badge_code VARCHAR(30) NOT NULL DEFAULT \'b01014\',
            status TINYINT NOT NULL DEFAULT 0,
            chat_enabled TINYINT(1) NOT NULL DEFAULT 1,
            created_at INT NOT NULL,
            PRIMARY KEY (id),
            KEY owner (owner_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $groupColumns = $pdo->query("SHOW COLUMNS FROM mobile_friend_groups")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('badge_code', $groupColumns, true)) {
        $pdo->exec("ALTER TABLE mobile_friend_groups ADD badge_code VARCHAR(30) NOT NULL DEFAULT 'b01014' AFTER name");
    }
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_friend_group_members (
            group_id INT UNSIGNED NOT NULL,
            user_id INT NOT NULL,
            can_chat TINYINT(1) NOT NULL DEFAULT 1,
            joined_at INT NOT NULL,
            PRIMARY KEY (group_id, user_id),
            KEY member (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_group_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            group_id INT UNSIGNED NOT NULL,
            sender_id INT NOT NULL,
            message VARCHAR(500) NOT NULL,
            sent_at INT NOT NULL,
            PRIMARY KEY (id),
            KEY group_recent (group_id, sent_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_group_reads (
            group_id INT UNSIGNED NOT NULL,
            user_id INT NOT NULL,
            last_read_at INT NOT NULL DEFAULT 0,
            PRIMARY KEY (group_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_stories (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            photo_id INT NULL DEFAULT NULL,
            story_text VARCHAR(45) NOT NULL DEFAULT \'\',
            created_at INT NOT NULL,
            expires_at INT NOT NULL,
            deleted_at INT NULL DEFAULT NULL,
            PRIMARY KEY (id),
            KEY active_feed (user_id, expires_at, deleted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_story_views (
            story_id BIGINT UNSIGNED NOT NULL,
            user_id INT NOT NULL,
            viewed_at INT NOT NULL,
            PRIMARY KEY (story_id, user_id),
            KEY viewer (user_id, viewed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_story_likes (
            story_id BIGINT UNSIGNED NOT NULL,
            user_id INT NOT NULL,
            liked_at INT NOT NULL,
            PRIMARY KEY (story_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS mobile_story_highlights (
            user_id INT NOT NULL,
            story_id BIGINT UNSIGNED NOT NULL,
            position TINYINT UNSIGNED NOT NULL,
            highlighted_at INT NOT NULL,
            PRIMARY KEY (user_id, story_id),
            UNIQUE KEY highlight_position (user_id, position)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ');
};

$parseGroupBadge = static function (PDO $pdo, string $badgeCode, bool $requireBase = true): ?array {
    $badgeCode = strtolower(trim($badgeCode));
    if (!preg_match('/^(?:[bst][0-9]{5}){1,5}$/', $badgeCode)) return null;

    $parts = [];
    foreach (str_split($badgeCode, 6) as $index => $segment) {
        $typeCode = $segment[0];
        $partType = $typeCode === 'b' ? 'base' : 'symbol';
        $partId = (int)substr($segment, 1, 2) + ($typeCode === 't' ? 100 : 0);
        $colorId = (int)substr($segment, 3, 2);
        $position = (int)$segment[5];
        if (($requireBase && (($index === 0) !== ($partType === 'base'))) || $partId <= 0 || $colorId <= 0 || $position > 8) {
            return null;
        }
        $parts[] = [
            'colorId' => $colorId,
            'id' => $partId,
            'position' => $position,
            'type' => $partType,
        ];
    }

    $partCheck = $pdo->prepare("SELECT firstvalue, secondvalue FROM guilds_elements WHERE type = :type AND id = :id AND enabled = '1' LIMIT 1");
    $colorCheck = $pdo->prepare("SELECT firstvalue FROM guilds_elements WHERE type = 'base_color' AND id = :id AND enabled = '1' LIMIT 1");
    foreach ($parts as &$part) {
        $partCheck->execute(['type' => $part['type'], 'id' => $part['id']]);
        $partData = $partCheck->fetch(PDO::FETCH_ASSOC);
        $colorCheck->execute(['id' => $part['colorId']]);
        $color = $colorCheck->fetchColumn();
        if (!$partData || $color === false) return null;
        $part['color'] = (string)$color;
        $part['images'] = [(string)$partData['firstvalue'], (string)$partData['secondvalue']];
    }
    unset($part);
    return $parts;
};

if ($operation === 'group-badge') {
    $code = strtolower(trim((string)($_GET['code'] ?? '')));
    $parts = $parseGroupBadge($pdo, $code, false);
    if (!$parts || !function_exists('imagecreatefrompng')) {
        http_response_code(404);
        exit;
    }

    $badge = imagecreatetruecolor(39, 39);
    imagealphablending($badge, false);
    imagesavealpha($badge, true);
    imagefill($badge, 0, 0, imagecolorallocatealpha($badge, 0, 0, 0, 127));
    imagealphablending($badge, true);
    $assetDirectory = __DIR__ . '/assets/mobile/group-badge';

    foreach ($parts as $part) {
        foreach ($part['images'] as $imageIndex => $imageName) {
            if ($imageName === '') continue;
            $filename = 'badgepart_' . str_replace('.gif', '.png', basename($imageName));
            $path = $assetDirectory . '/' . $filename;
            if (!is_file($path)) continue;
            $layer = @imagecreatefrompng($path);
            if (!$layer) continue;
            imagealphablending($layer, false);
            imagesavealpha($layer, true);

            if ($imageIndex === 0) {
                $mask = sscanf($part['color'], '%02x%02x%02x');
                if (is_array($mask) && count($mask) === 3) {
                    for ($x = 0; $x < imagesx($layer); $x++) {
                        for ($y = 0; $y < imagesy($layer); $y++) {
                            $rgba = imagecolorat($layer, $x, $y);
                            $alpha = ($rgba >> 24) & 0x7F;
                            if ($alpha === 127) continue;
                            $red = (int)round((($rgba >> 16) & 0xFF) * $mask[0] / 255);
                            $green = (int)round((($rgba >> 8) & 0xFF) * $mask[1] / 255);
                            $blue = (int)round(($rgba & 0xFF) * $mask[2] / 255);
                            imagesetpixel($layer, $x, $y, imagecolorallocatealpha($layer, $red, $green, $blue, $alpha));
                        }
                    }
                }
            }

            $gridX = $part['position'] % 3;
            $gridY = intdiv($part['position'], 3);
            $x = (int)floor((13 * $gridX + 6.5) - imagesx($layer) / 2);
            $y = (int)floor((13 * $gridY + 6.5) - imagesy($layer) / 2);
            $x = max(0, min(39 - imagesx($layer), $x));
            $y = max(0, min(39 - imagesy($layer), $y));
            imagecopy($badge, $layer, $x, $y, 0, 0, imagesx($layer), imagesy($layer));
            imagedestroy($layer);
        }
    }

    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Pragma: public');
    imagepng($badge);
    imagedestroy($badge);
    exit;
}

if ($operation === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }
    if ($userManager->checkSessionPlayerId() && $userSID !== null) {
        $ensureMobileTables($pdo);
        $statement = $pdo->prepare('DELETE FROM mobile_presence WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userSID]);
    }
    require __DIR__ . '/website/index/action/ActionLogout.php';
    exit;
}

if ($operation === 'presence') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'response' => 'Método no permitido.']);
        exit;
    }
    if (!$userManager->checkSessionPlayerId() || $userSID === null) {
        http_response_code(401);
        echo json_encode(['success' => false, 'response' => 'Tu sesión ya no es válida.']);
        exit;
    }
    $ensureMobileTables($pdo);
    if ((string)($_POST['state'] ?? 'active') === 'offline') {
        $statement = $pdo->prepare('DELETE FROM mobile_presence WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userSID]);
    } else {
        $statement = $pdo->prepare('
            INSERT INTO mobile_presence (user_id, heartbeat_at)
            VALUES (:user_id, :heartbeat_at)
            ON DUPLICATE KEY UPDATE heartbeat_at = VALUES(heartbeat_at)
        ');
        $statement->execute(['user_id' => $userSID, 'heartbeat_at' => time()]);
    }
    echo json_encode(['success' => true, 'response' => '']);
    exit;
}

if ($operation === 'avatar-head') {
    if (!$userManager->checkSessionPlayerId() || $userSID === null) {
        http_response_code(401);
        exit;
    }

    $direction = (int)($_GET['direction'] ?? 4);
    if (!in_array($direction, [2, 3, 4], true)) {
        $direction = 4;
    }

    $look = (string)$userManager->getUserColumn($userSID, 'look');
    $imageUrl = $avatarImageUrl($look);
    header('Location: ' . $imageUrl);
    exit;
}

if ($operation === 'camera-mode') {
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido.']);
        exit;
    }

    if (!$userManager->checkSessionPlayerId() || $userSID === null) {
        http_response_code(401);
        echo json_encode(['error' => 'Sesión no válida.']);
        exit;
    }

    $mode = (string)($_POST['mode'] ?? '');
    if (!in_array($mode, ['follow', 'free'], true)) {
        http_response_code(422);
        echo json_encode(['error' => 'Modo de cámara no válido.']);
        exit;
    }

    $userManager->updateSettings($userSID, 'block_camera_follow', $mode === 'free' ? '1' : '0');
    $userManager->updateSettings($userSID, 'nux', '1');

    echo json_encode(['ok' => true, 'mode' => $mode]);
    exit;
}

if ($operation === 'stories') {
    header('Content-Type: application/json; charset=utf-8');
    $respond = static function (bool $success, string $response, array $data = [], int $status = 200): void {
        http_response_code($status);
        echo json_encode(['success' => $success, 'response' => $response, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    };
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') $respond(false, 'Método no permitido.', [], 405);
    if (!$userManager->checkSessionPlayerId() || $userSID === null) $respond(false, 'Tu sesión ya no es válida.', [], 401);

    try {
        $ensureMobileTables($pdo);
        $me = (int)$userSID;
        $now = time();
        $action = trim((string)($_POST['action'] ?? 'feed'));
        $isFriend = static function (int $ownerId) use ($pdo, $me): bool {
            if ($ownerId === $me) return true;
            $stmt = $pdo->prepare('SELECT 1 FROM messenger_friendships WHERE user_one_id = ? AND user_two_id = ? LIMIT 1');
            $stmt->execute([$me, $ownerId]);
            return (bool)$stmt->fetchColumn();
        };
        $readStory = static function (int $id) use ($pdo, $me, $now, $isFriend): ?array {
            $stmt = $pdo->prepare('SELECT s.*, EXISTS(SELECT 1 FROM mobile_story_highlights h WHERE h.user_id=s.user_id AND h.story_id=s.id) AS highlighted FROM mobile_stories s WHERE s.id=? AND s.deleted_at IS NULL');
            $stmt->execute([$id]);
            $story = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$story) return null;
            if ((int)$story['user_id'] === $me || (bool)$story['highlighted']) return $story;
            return (int)$story['expires_at'] > $now && $isFriend((int)$story['user_id']) ? $story : null;
        };
        $photoUrl = static function (string $raw): string {
            return preg_match('#^https?://#i', $raw) ? $raw : SITE_URL . '/' . ltrim($raw, '/');
        };
        $storyRows = static function (PDO $pdo, array $userIds, int $viewerId, bool $activeOnly = true) use ($photoUrl, $now): array {
            $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn ($id) => $id > 0)));
            if (!$userIds) return [];
            $marks = implode(',', array_fill(0, count($userIds), '?'));
            $active = $activeOnly ? ' AND s.expires_at > ?' : '';
            $sql = "SELECT s.id, s.user_id, s.story_text, s.created_at, s.expires_at, c.url AS photo_url,
                    u.username, u.look, COALESCE(hu.avatar_url, '') AS custom_avatar,
                    CASE WHEN sv.user_id IS NULL THEN 0 ELSE 1 END AS viewed,
                    CASE WHEN sl.user_id IS NULL THEN 0 ELSE 1 END AS liked,
                    CASE WHEN sh.story_id IS NULL THEN 0 ELSE 1 END AS highlighted,
                    (SELECT COUNT(*) FROM mobile_story_likes x WHERE x.story_id = s.id) AS like_count,
                    (SELECT COUNT(*) FROM mobile_story_views x WHERE x.story_id = s.id AND x.user_id <> s.user_id) AS view_count
                FROM mobile_stories s
                INNER JOIN users u ON u.id = s.user_id
                LEFT JOIN habboworld_users hu ON hu.user_id = u.id
                LEFT JOIN camera_web c ON c.id = s.photo_id
                LEFT JOIN mobile_story_views sv ON sv.story_id = s.id AND sv.user_id = ?
                LEFT JOIN mobile_story_likes sl ON sl.story_id = s.id AND sl.user_id = ?
                LEFT JOIN mobile_story_highlights sh ON sh.user_id = s.user_id AND sh.story_id = s.id
                WHERE s.user_id IN ($marks) AND s.deleted_at IS NULL$active
                ORDER BY s.user_id, s.created_at ASC, s.id ASC";
            $params = [$viewerId, $viewerId, ...$userIds];
            if ($activeOnly) $params[] = $now;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return array_map(static function (array $row) use ($photoUrl, $viewerId): array {
                $custom = trim((string)$row['custom_avatar']);
                return [
                    'avatarUrl' => $custom !== '' ? SITE_URL . '/uploads/avatars/' . rawurlencode($custom) : SITE_URL . '/mobile/avatar-image?look=' . rawurlencode((string)$row['look']) . '&head=2',
                    'createdAt' => (int)$row['created_at'],
                    'expiresAt' => (int)$row['expires_at'],
                    'highlighted' => (int)$row['highlighted'] === 1,
                    'id' => (int)$row['id'],
                    'isOwn' => (int)$row['user_id'] === $viewerId,
                    'likeCount' => (int)$row['like_count'],
                    'liked' => (int)$row['liked'] === 1,
                    'photoUrl' => !empty($row['photo_url']) ? $photoUrl((string)$row['photo_url']) : '',
                    'text' => (string)$row['story_text'],
                    'userId' => (int)$row['user_id'],
                    'username' => (string)$row['username'],
                    'viewCount' => (int)$row['view_count'],
                    'viewed' => (int)$row['viewed'] === 1,
                ];
            }, $stmt->fetchAll(PDO::FETCH_ASSOC));
        };

        if ($action === 'create') {
            $text = trim((string)($_POST['text'] ?? ''));
            $photoId = (int)($_POST['photoId'] ?? 0);
            if (mb_strlen($text, 'UTF-8') > 45) $respond(false, 'El texto puede tener como máximo 45 caracteres.', [], 422);
            if ($text === '' && $photoId <= 0) $respond(false, 'Escribe un texto o elige una foto.', [], 422);
            if ($photoId > 0) {
                $verify = $pdo->prepare('SELECT 1 FROM camera_web WHERE id = ? AND user_id = ? LIMIT 1');
                $verify->execute([$photoId, $me]);
                if (!$verify->fetchColumn()) $respond(false, 'Esa foto no te pertenece.', [], 403);
            }
            $stmt = $pdo->prepare('INSERT INTO mobile_stories (user_id, photo_id, story_text, created_at, expires_at) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$me, $photoId > 0 ? $photoId : null, $text, $now, $now + 86400]);
            $respond(true, 'Historia publicada.', ['storyId' => (int)$pdo->lastInsertId()]);
        }

        if ($action === 'photos') {
            $stmt = $pdo->prepare('SELECT id, url, timestamp FROM camera_web WHERE user_id = ? ORDER BY id DESC LIMIT 60');
            $stmt->execute([$me]);
            $photos = array_map(static fn (array $row): array => ['id' => (int)$row['id'], 'timestamp' => (int)$row['timestamp'], 'url' => $photoUrl((string)$row['url'])], $stmt->fetchAll(PDO::FETCH_ASSOC));
            $respond(true, '', ['photos' => $photos]);
        }

        if ($action === 'feed') {
            $friendStmt = $pdo->prepare('SELECT user_two_id FROM messenger_friendships WHERE user_one_id = ?');
            $friendStmt->execute([$me]);
            $ids = [$me, ...array_map('intval', $friendStmt->fetchAll(PDO::FETCH_COLUMN))];
            $rows = $storyRows($pdo, $ids, $me, true);
            $groups = [];
            foreach ($rows as $story) {
                $key = (string)$story['userId'];
                if (!isset($groups[$key])) $groups[$key] = ['avatarUrl' => $story['avatarUrl'], 'isOwn' => $story['isOwn'], 'stories' => [], 'unseen' => false, 'userId' => $story['userId'], 'username' => $story['username']];
                $groups[$key]['stories'][] = $story;
                if (!$story['viewed']) $groups[$key]['unseen'] = true;
            }
            $groups = array_values($groups);
            usort($groups, static fn (array $a, array $b): int => ((int)$b['unseen'] <=> (int)$a['unseen']) ?: ((int)$b['isOwn'] <=> (int)$a['isOwn']));
            $respond(true, '', ['groups' => $groups]);
        }

        if ($action === 'view') {
            $storyId = (int)($_POST['storyId'] ?? 0);
            $story = $readStory($storyId);
            if (!$story) $respond(false, 'La historia ya no está disponible.', [], 404);
            $pdo->prepare('INSERT IGNORE INTO mobile_story_views (story_id, user_id, viewed_at) VALUES (?, ?, ?)')->execute([$storyId, $me, $now]);
            $respond(true, '', []);
        }

        if ($action === 'like') {
            $storyId = (int)($_POST['storyId'] ?? 0);
            $story = $readStory($storyId);
            if (!$story || !$isFriend((int)$story['user_id'])) $respond(false, 'La historia no está disponible.', [], 404);
            if ((int)$story['user_id'] === $me) $respond(false, 'No puedes indicar que te gusta tu propia historia.', [], 422);
            $check = $pdo->prepare('SELECT 1 FROM mobile_story_likes WHERE story_id = ? AND user_id = ?');
            $check->execute([$storyId, $me]);
            $liked = (bool)$check->fetchColumn();
            if ($liked) $pdo->prepare('DELETE FROM mobile_story_likes WHERE story_id = ? AND user_id = ?')->execute([$storyId, $me]);
            else $pdo->prepare('INSERT INTO mobile_story_likes (story_id, user_id, liked_at) VALUES (?, ?, ?)')->execute([$storyId, $me, $now]);
            $respond(true, '', ['liked' => !$liked]);
        }

        if ($action === 'delete') {
            $storyId = (int)($_POST['storyId'] ?? 0);
            $stmt = $pdo->prepare('UPDATE mobile_stories SET deleted_at = ? WHERE id = ? AND user_id = ? AND deleted_at IS NULL');
            $stmt->execute([$now, $storyId, $me]);
            if (!$stmt->rowCount()) $respond(false, 'Historia no válida.', [], 404);
            $pdo->prepare('DELETE FROM mobile_story_highlights WHERE user_id=? AND story_id=?')->execute([$me, $storyId]);
            $respond(true, 'Historia eliminada.');
        }

        if ($action === 'highlight') {
            $storyId = (int)($_POST['storyId'] ?? 0);
            $owner = $pdo->prepare('SELECT 1 FROM mobile_stories WHERE id = ? AND user_id = ? AND deleted_at IS NULL');
            $owner->execute([$storyId, $me]);
            if (!$owner->fetchColumn()) $respond(false, 'Historia no válida.', [], 404);
            // Serializa los ocho slots incluso si se usan dos dispositivos a la vez.
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$me]);
            $existing = $pdo->prepare('SELECT 1 FROM mobile_story_highlights WHERE user_id = ? AND story_id = ?');
            $existing->execute([$me, $storyId]);
            if ($existing->fetchColumn()) {
                $pdo->prepare('DELETE FROM mobile_story_highlights WHERE user_id = ? AND story_id = ?')->execute([$me, $storyId]);
                $pdo->commit();
                $respond(true, '', ['highlighted' => false]);
            }
            $used = $pdo->prepare('SELECT position FROM mobile_story_highlights WHERE user_id = ? ORDER BY position');
            $used->execute([$me]);
            $positions = array_map('intval', $used->fetchAll(PDO::FETCH_COLUMN));
            $position = null;
            for ($i = 0; $i < 8; $i++) if (!in_array($i, $positions, true)) { $position = $i; break; }
            if (isset($_POST['position'])) {
                $requestedPosition = filter_var($_POST['position'], FILTER_VALIDATE_INT);
                if ($requestedPosition === false || $requestedPosition < 0 || $requestedPosition > 7 || in_array($requestedPosition, $positions, true)) {
                    $pdo->rollBack(); $respond(false, 'Ese espacio ya no está disponible.', [], 409);
                }
                $position = $requestedPosition;
            }
            if ($position === null) { $pdo->rollBack(); $respond(false, 'No hay espacios disponibles para destacar.', [], 409); }
            $pdo->prepare('INSERT INTO mobile_story_highlights (user_id, story_id, position, highlighted_at) VALUES (?, ?, ?, ?)')->execute([$me, $storyId, $position, $now]);
            $pdo->commit();
            $respond(true, '', ['highlighted' => true]);
        }

        if ($action === 'profile') {
            $profileId = (int)($_POST['userId'] ?? $me);
            if ($profileId <= 0) $respond(false, 'Usuario no válido.', [], 422);
            $active = $isFriend($profileId) ? $storyRows($pdo, [$profileId], $me, true) : [];
            $stmt = $pdo->prepare('SELECT story_id, position FROM mobile_story_highlights WHERE user_id = ? ORDER BY position');
            $stmt->execute([$profileId]);
            $highlightMeta = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $highlightRows = $storyRows($pdo, array_fill(0, count($highlightMeta), $profileId), $me, false);
            $byId = [];
            foreach ($highlightRows as $row) $byId[$row['id']] = $row;
            $highlights = [];
            foreach ($highlightMeta as $meta) if (isset($byId[(int)$meta['story_id']])) $highlights[] = ['position' => (int)$meta['position'], 'story' => $byId[(int)$meta['story_id']]];
            $archive = $profileId === $me ? $storyRows($pdo, [$me], $me, false) : [];
            $respond(true, '', ['active' => $active, 'archive' => $archive, 'canEdit' => $profileId === $me, 'highlights' => $highlights]);
        }

        if ($action === 'reorder') {
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_POST['storyIds'] ?? ''))))));
            if (count($ids) > 8) $respond(false, 'Orden no válido.', [], 422);
            $positions = isset($_POST['positions']) ? array_map('intval', explode(',', (string)$_POST['positions'])) : array_keys($ids);
            if (count($positions) !== count($ids) || count(array_unique($positions)) !== count($positions) || array_filter($positions, static fn ($position) => $position < 0 || $position > 7)) $respond(false, 'Posiciones no válidas.', [], 422);
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$me]);
            $existing = $pdo->prepare('SELECT story_id FROM mobile_story_highlights WHERE user_id=?');
            $existing->execute([$me]);
            $existingIds = array_map('intval', $existing->fetchAll(PDO::FETCH_COLUMN));
            if (count($ids) !== count($existingIds) || array_diff($ids, $existingIds)) {
                $pdo->rollBack();
                $respond(false, 'Las destacadas cambiaron. Vuelve a cargar el perfil.', [], 409);
            }
            $pdo->prepare('UPDATE mobile_story_highlights SET position = position + 20 WHERE user_id = ?')->execute([$me]);
            $update = $pdo->prepare('UPDATE mobile_story_highlights SET position = ? WHERE user_id = ? AND story_id = ?');
            foreach ($ids as $index => $id) $update->execute([$positions[$index], $me, $id]);
            $pdo->commit();
            $respond(true, 'Destacadas ordenadas.');
        }

        if ($action === 'viewers') {
            $storyId = (int)($_POST['storyId'] ?? 0);
            $stmt = $pdo->prepare('SELECT 1 FROM mobile_stories WHERE id = ? AND user_id = ?');
            $stmt->execute([$storyId, $me]);
            if (!$stmt->fetchColumn()) $respond(false, 'No puedes ver esa lista.', [], 403);
            $viewers = $pdo->prepare("SELECT u.id, u.username, u.look, COALESCE(hu.avatar_url, '') custom_avatar, v.viewed_at FROM mobile_story_views v INNER JOIN users u ON u.id=v.user_id LEFT JOIN habboworld_users hu ON hu.user_id=u.id WHERE v.story_id=? AND v.user_id<>? ORDER BY v.viewed_at DESC");
            $viewers->execute([$storyId, $me]);
            $data = array_map(static function (array $row): array { $custom = trim((string)$row['custom_avatar']); return ['avatarUrl' => $custom !== '' ? SITE_URL . '/uploads/avatars/' . rawurlencode($custom) : SITE_URL . '/mobile/avatar-image?look=' . rawurlencode((string)$row['look']) . '&head=2', 'id' => (int)$row['id'], 'username' => (string)$row['username'], 'viewedAt' => (int)$row['viewed_at']]; }, $viewers->fetchAll(PDO::FETCH_ASSOC));
            $respond(true, '', ['viewers' => $data]);
        }

        $respond(false, 'Acción no válida.', [], 422);
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('mobile stories: ' . $error->getMessage());
        $respond(false, 'No se pudo procesar la historia.', [], 500);
    }
}

if ($operation === 'friends-action') {
    header('Content-Type: application/json; charset=utf-8');

    $respond = static function (bool $success, string $response, array $data = [], int $status = 200): void {
        http_response_code($status);
        echo json_encode(
            ['success' => $success, 'response' => $response, 'data' => $data],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    };

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $respond(false, 'Método no permitido.', [], 405);
    }
    if (!$userManager->checkSessionPlayerId() || $userSID === null) {
        $respond(false, 'Tu sesión ya no es válida.', [], 401);
    }

    $action = (string)($_POST['action'] ?? '');
    try {
        $ensureMobileTables($pdo);
        if ($action === 'profile') {
            $profileUserId = (int)($_POST['userId'] ?? 0);
            if ($profileUserId <= 0 && !empty($_POST['username'])) {
                $lookup = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
                $lookup->execute([':username' => (string)$_POST['username']]);
                $profileUserId = (int)$lookup->fetchColumn();
            }
            if ($profileUserId <= 0) $respond(false, 'Usuario no válido.', [], 422);

            $profileStatement = $pdo->prepare('
                SELECT u.id, u.username, u.look, u.motto, u.account_created, u.online,
                    COALESCE(us.respects_received, 0) AS respects,
                    COALESCE(hu.avatar_url, \'\') AS custom_avatar,
                    COALESCE(hu.banner_url, \'\') AS banner,
                    (SELECT COUNT(*) FROM messenger_friendships mf WHERE mf.user_one_id = u.id) AS friend_count,
                    (SELECT COUNT(*) FROM rooms r WHERE r.owner_id = u.id) AS room_count,
                    (SELECT COUNT(*) FROM guilds_members gm WHERE gm.user_id = u.id) AS group_count,
                    (SELECT COUNT(*) FROM messenger_friendships mf WHERE mf.user_one_id = u.id AND mf.relation = 1) AS hearts,
                    (SELECT COUNT(*) FROM messenger_friendships mf WHERE mf.user_one_id = u.id AND mf.relation = 2) AS smiles,
                    (SELECT COUNT(*) FROM messenger_friendships mf WHERE mf.user_one_id = u.id AND mf.relation = 3) AS skulls,
                    u.credits,
                    u.pixels,
                    u.points,
                    u.rank
                FROM users u
                LEFT JOIN users_settings us ON us.user_id = u.id
                LEFT JOIN habboworld_users hu ON hu.user_id = u.id
                WHERE u.id = :user_id
                LIMIT 1
            ');
            $profileStatement->execute(['user_id' => $profileUserId]);
            $profileUser = $profileStatement->fetch(PDO::FETCH_ASSOC);
            if (!$profileUser) $respond(false, 'No se encontró el usuario.', [], 404);

            $look = (string)$profileUser['look'];
            $customAvatar = trim((string)$profileUser['custom_avatar']);
            $banner = trim((string)$profileUser['banner']);

            // 1. Grupos del usuario
            $groupsStmt = $pdo->prepare('
                SELECT g.id, g.name, g.badge,
                    (SELECT COUNT(*) FROM guilds_members gm2 WHERE gm2.guild_id = g.id) AS member_count
                FROM guilds g
                INNER JOIN guilds_members gm ON gm.guild_id = g.id
                WHERE gm.user_id = :user_id
                LIMIT 50
            ');
            $groupsStmt->execute(['user_id' => $profileUserId]);
            $profileGroups = array_map(function($g) {
                return [
                    'badgeCode' => (string)$g['badge'],
                    'id' => (int)$g['id'],
                    'memberCount' => (int)$g['member_count'],
                    'name' => (string)$g['name'],
                ];
            }, $groupsStmt->fetchAll(PDO::FETCH_ASSOC));

            // 2. Amigos del usuario
            $friendsStmt = $pdo->prepare('
                SELECT u.id, u.username, u.look, u.motto, u.online,
                    COALESCE(hu.avatar_url, \'\') AS custom_avatar
                FROM messenger_friendships mf
                INNER JOIN users u ON u.id = mf.user_two_id
                LEFT JOIN habboworld_users hu ON hu.user_id = u.id
                WHERE mf.user_one_id = :user_id
                ORDER BY u.online DESC, u.username ASC
                LIMIT 50
            ');
            $friendsStmt->execute(['user_id' => $profileUserId]);
            $profileFriends = array_map(function($f) use ($avatarImageUrl) {
                $fCustom = trim((string)$f['custom_avatar']);
                return [
                    'avatarUrl' => $fCustom !== ''
                        ? SITE_URL . '/uploads/avatars/' . rawurlencode($fCustom)
                        : $avatarImageUrl((string)$f['look']),
                    'id' => (int)$f['id'],
                    'motto' => (string)$f['motto'],
                    'online' => (int)$f['online'] > 0,
                    'username' => (string)$f['username'],
                ];
            }, $friendsStmt->fetchAll(PDO::FETCH_ASSOC));

            // 3. Fotos del usuario (camera_web)
            $photosStmt = $pdo->prepare('
                SELECT id, url, timestamp
                FROM camera_web
                WHERE user_id = :user_id
                ORDER BY id DESC
                LIMIT 30
            ');
            $photosStmt->execute(['user_id' => $profileUserId]);
            $profilePhotos = array_map(function($p) {
                $rawUrl = (string)($p['url'] ?? '');
                $photoUrl = (strpos($rawUrl, 'http://') === 0 || strpos($rawUrl, 'https://') === 0)
                    ? $rawUrl
                    : SITE_URL . '/' . ltrim($rawUrl, '/');
                return [
                    'date' => (int)$p['timestamp'] > 0 ? date('d/m/Y', (int)$p['timestamp']) : '',
                    'id' => (int)$p['id'],
                    'url' => $photoUrl,
                ];
            }, $photosStmt->fetchAll(PDO::FETCH_ASSOC));

            // 4. Salas del usuario
            $roomsStmt = $pdo->prepare('
                SELECT id, name, description, users_max, score
                FROM rooms
                WHERE owner_id = :user_id
                ORDER BY score DESC, id DESC
                LIMIT 30
            ');
            $roomsStmt->execute(['user_id' => $profileUserId]);
            $profileRooms = array_map(function($r) {
                return [
                    'description' => (string)$r['description'],
                    'id' => (int)$r['id'],
                    'name' => (string)$r['name'],
                    'score' => (int)$r['score'],
                    'usersMax' => (int)$r['users_max'],
                ];
            }, $roomsStmt->fetchAll(PDO::FETCH_ASSOC));

            // 5. Riqueza del usuario
            $diamondStmt = $pdo->prepare('SELECT amount FROM users_currency WHERE user_id = :user_id AND type = 5 LIMIT 1');
            $diamondStmt->execute(['user_id' => $profileUserId]);
            $diamonds = (int)$diamondStmt->fetchColumn();

            $winwinStmt = $pdo->prepare('SELECT COALESCE(achievement_score, 0) FROM users_settings WHERE user_id = :user_id LIMIT 1');
            $winwinStmt->execute(['user_id' => $profileUserId]);
            $winwin = (int)$winwinStmt->fetchColumn();

            $wealth = [
                'credits' => (int)$profileUser['credits'],
                'diamonds' => $diamonds,
                'pixels' => (int)$profileUser['pixels'],
                'points' => (int)$profileUser['points'],
                'rank' => (int)$profileUser['rank'],
                'winwin' => $winwin,
            ];

            // 6. Temas / Foros del usuario
            $topicsStmt = $pdo->prepare('
                SELECT f.id, f.title, f.update_at AS created_at,
                    (SELECT COUNT(*) FROM habboworld_forum_comments fc WHERE fc.forum_id = f.id) AS reply_count
                FROM habboworld_forums f
                WHERE f.user_id = :user_id AND f.is_draft = 0
                ORDER BY f.id DESC
                LIMIT 30
            ');
            $topicsStmt->execute(['user_id' => $profileUserId]);
            $profileTopics = array_map(function($t) {
                return [
                    'date' => (int)$t['created_at'] > 0 ? date('d/m/Y', (int)$t['created_at']) : '',
                    'id' => (int)$t['id'],
                    'replyCount' => (int)$t['reply_count'],
                    'title' => (string)$t['title'],
                ];
            }, $topicsStmt->fetchAll(PDO::FETCH_ASSOC));

            $respond(true, '', [
                'profile' => [
                    'accountCreated' => (int)$profileUser['account_created'] > 0
                        ? date('d-m-Y', (int)$profileUser['account_created']) : '',
                    'avatarUrl' => $customAvatar !== ''
                        ? SITE_URL . '/uploads/avatars/' . rawurlencode($customAvatar)
                        : $avatarImageUrl($look),
                    'bannerUrl' => $banner !== ''
                        ? SITE_URL . '/uploads/banners/' . rawurlencode($banner) : null,
                    'friendCount' => (int)$profileUser['friend_count'],
                    'friends' => $profileFriends,
                    'groupCount' => count($profileGroups),
                    'groups' => $profileGroups,
                    'hearts' => (int)$profileUser['hearts'],
                    'id' => (int)$profileUser['id'],
                    'look' => $look,
                    'motto' => (string)$profileUser['motto'],
                    'online' => (int)$profileUser['online'] > 0,
                    'photoCount' => count($profilePhotos),
                    'photos' => $profilePhotos,
                    'respects' => (int)$profileUser['respects'],
                    'roomCount' => (int)$profileUser['room_count'],
                    'rooms' => $profileRooms,
                    'skulls' => (int)$profileUser['skulls'],
                    'smiles' => (int)$profileUser['smiles'],
                    'topicCount' => count($profileTopics),
                    'topics' => $profileTopics,
                    'username' => (string)$profileUser['username'],
                    'wealth' => $wealth,
                ],
            ]);
        }

        if ($action === 'rooms') {
            $scope = (string)($_POST['scope'] ?? 'all');
            $search = trim((string)($_POST['search'] ?? ''));
            $where = ["r.state <> 'invisible'"];
            $params = [];
            if ($scope === 'mine') {
                $where[] = 'r.owner_id = :owner_id';
                $params['owner_id'] = $userSID;
            }
            if ($search !== '') {
                $where[] = '(r.name LIKE :search OR r.description LIKE :search OR r.owner_name LIKE :search)';
                $params['search'] = '%' . $search . '%';
            }
            $roomsStmt = $pdo->prepare('
                SELECT r.id, r.name, r.description, r.owner_name, r.users, r.users_max, r.score, r.state
                FROM rooms r
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY r.users DESC, r.score DESC, r.id DESC
                LIMIT 100
            ');
            $roomsStmt->execute($params);
            $rooms = array_map(static function ($room) {
                return [
                    'description' => (string)$room['description'],
                    'id' => (int)$room['id'],
                    'maxUsers' => (int)$room['users_max'],
                    'name' => (string)$room['name'],
                    'owner' => (string)$room['owner_name'],
                    'score' => (int)$room['score'],
                    'state' => (string)$room['state'],
                    'users' => (int)$room['users'],
                ];
            }, $roomsStmt->fetchAll(PDO::FETCH_ASSOC));
            $respond(true, '', ['rooms' => $rooms]);
        }

        if ($action === 'profile-upload-avatar') {
            $targetPlayerId = (int)$userSID;
            $rawImage = (string)($_POST['image'] ?? '');
            if (empty($rawImage)) $respond(false, 'No se proporcionó imagen.', [], 422);

            $uploadDirAvatars = __DIR__ . '/uploads/avatars/';
            if (!is_dir($uploadDirAvatars)) {
                mkdir($uploadDirAvatars, 0777, true);
            }

            if (preg_match('/^data:image\/(\w+);base64,/', $rawImage, $typeMatch)) {
                $rawImage = substr($rawImage, strpos($rawImage, ',') + 1);
                $ext = strtolower($typeMatch[1]);
            } else {
                $ext = 'png';
            }
            if ($ext === 'jpeg') $ext = 'jpg';
            $validExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $validExtensions)) $ext = 'png';

            $data = base64_decode($rawImage);
            if ($data === false || strlen($data) === 0) {
                $respond(false, 'Imagen inválida.', [], 422);
            }
            if (strlen($data) > 5242880) {
                $respond(false, 'El avatar supera los 5 MB.', [], 422);
            }

            $newFileName = uniqid('avatar_', true) . '.' . $ext;
            $filePath = $uploadDirAvatars . $newFileName;
            if (file_put_contents($filePath, $data) !== false) {
                $oldAvatar = $userManager->getHWUserColumn($targetPlayerId, 'avatar_url');
                if (!empty($oldAvatar) && is_file($uploadDirAvatars . $oldAvatar)) {
                    @unlink($uploadDirAvatars . $oldAvatar);
                }
                $stmt = $pdo->prepare('UPDATE habboworld_users SET avatar_url = :avatar WHERE user_id = :user_id');
                $stmt->execute(['avatar' => $newFileName, 'user_id' => $targetPlayerId]);
                $avatarUrl = SITE_URL . '/uploads/avatars/' . rawurlencode($newFileName) . '?v=' . time();
                $respond(true, 'Avatar actualizado con éxito.', ['avatarUrl' => $avatarUrl]);
            } else {
                $respond(false, 'Error al guardar el avatar.', [], 500);
            }
        }

        if ($action === 'profile-upload-banner') {
            $targetPlayerId = (int)$userSID;
            $rawImage = (string)($_POST['image'] ?? '');
            if (empty($rawImage)) $respond(false, 'No se proporcionó imagen.', [], 422);

            $uploadDirBanners = __DIR__ . '/uploads/banners/';
            if (!is_dir($uploadDirBanners)) {
                mkdir($uploadDirBanners, 0777, true);
            }

            if (preg_match('/^data:image\/(\w+);base64,/', $rawImage, $typeMatch)) {
                $rawImage = substr($rawImage, strpos($rawImage, ',') + 1);
                $ext = strtolower($typeMatch[1]);
            } else {
                $ext = 'png';
            }
            if ($ext === 'jpeg') $ext = 'jpg';
            $validExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $validExtensions)) $ext = 'png';

            $data = base64_decode($rawImage);
            if ($data === false || strlen($data) === 0) {
                $respond(false, 'Imagen inválida.', [], 422);
            }
            if (strlen($data) > 5242880) {
                $respond(false, 'La portada supera los 5 MB.', [], 422);
            }

            $newFileName = uniqid('banner_', true) . '.' . $ext;
            $filePath = $uploadDirBanners . $newFileName;
            if (file_put_contents($filePath, $data) !== false) {
                $oldBanner = $userManager->getHWUserColumn($targetPlayerId, 'banner_url');
                if (!empty($oldBanner) && is_file($uploadDirBanners . $oldBanner)) {
                    @unlink($uploadDirBanners . $oldBanner);
                }
                $stmt = $pdo->prepare('UPDATE habboworld_users SET banner_url = :banner WHERE user_id = :user_id');
                $stmt->execute(['banner' => $newFileName, 'user_id' => $targetPlayerId]);
                $bannerUrl = SITE_URL . '/uploads/banners/' . rawurlencode($newFileName) . '?v=' . time();
                $respond(true, 'Portada actualizada con éxito.', ['bannerUrl' => $bannerUrl]);
            } else {
                $respond(false, 'Error al guardar la portada.', [], 500);
            }
        }
        if (in_array($action, ['chat-sync', 'chat-read', 'chat-send', 'message-request-accept', 'message-request-deny'], true)) {
            $import = $pdo->prepare('
                INSERT IGNORE INTO mobile_chat_messages
                    (sender_id, receiver_id, message, sent_at, source_offline_id, origin)
                SELECT user_from_id, user_id, message, sended_on, id, \'game\'
                FROM messenger_offline
                WHERE user_id = :user_id
            ');
            $import->execute(['user_id' => $userSID]);

            $createRequests = $pdo->prepare('
                INSERT INTO mobile_chat_contacts (user_id, contact_id, status, updated_at)
                SELECT DISTINCT m.receiver_id, m.sender_id, \'pending\', :updated_at
                FROM mobile_chat_messages m
                LEFT JOIN messenger_friendships mf
                    ON mf.user_one_id = m.receiver_id AND mf.user_two_id = m.sender_id
                LEFT JOIN mobile_chat_privacy cp ON cp.user_id = m.receiver_id
                LEFT JOIN mobile_chat_contacts existing
                    ON existing.user_id = m.receiver_id AND existing.contact_id = m.sender_id
                WHERE m.receiver_id = :user_id
                  AND mf.user_two_id IS NULL
                  AND COALESCE(cp.accept_message_requests, 1) = 1
                  AND existing.user_id IS NULL
            ');
            $createRequests->execute(['updated_at' => time(), 'user_id' => $userSID]);

            $buildChatPayload = static function (PDO $pdo, int $currentUserId, int $friendId = 0) use ($avatarImageUrl): array {
                $statement = $pdo->prepare('
                    SELECT m.id, m.sender_id, m.receiver_id, m.message, m.sent_at, m.read_at,
                        u.id AS friend_id, u.username, u.look, u.online AS in_hotel,
                        COALESCE(us.block_friendrequests, 0) AS block_friendrequests,
                        CASE WHEN mf.user_two_id IS NOT NULL THEN \'friend\'
                             ELSE COALESCE(mc.status, \'accepted\') END AS contact_status
                    FROM mobile_chat_messages m
                    INNER JOIN users u ON u.id = CASE
                        WHEN m.sender_id = :current_user_a THEN m.receiver_id
                        ELSE m.sender_id
                    END
                    LEFT JOIN messenger_friendships mf
                        ON mf.user_one_id = :current_user_friend AND mf.user_two_id = u.id
                    LEFT JOIN mobile_chat_contacts mc
                        ON mc.user_id = :current_user_contact AND mc.contact_id = u.id
                    LEFT JOIN users_settings us ON us.user_id = u.id
                    WHERE m.sender_id = :current_user_b OR m.receiver_id = :current_user_c
                    ORDER BY m.sent_at DESC, m.id DESC
                    LIMIT 500
                ');
                $statement->execute([
                    'current_user_a' => $currentUserId,
                    'current_user_b' => $currentUserId,
                    'current_user_c' => $currentUserId,
                    'current_user_friend' => $currentUserId,
                    'current_user_contact' => $currentUserId,
                ]);

                $conversations = [];
                $messages = [];
                foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $rowFriendId = (int)$row['friend_id'];
                    if (!isset($conversations[$rowFriendId])) {
                        $look = (string)$row['look'];
                        $conversations[$rowFriendId] = [
                            'acceptsFriendRequests' => (int)$row['block_friendrequests'] === 0,
                            'avatarUrl' => $avatarImageUrl($look),
                            'friendId' => $rowFriendId,
                            'inHotel' => (int)$row['in_hotel'] === 1,
                            'isFriend' => (string)$row['contact_status'] === 'friend',
                            'lastMessage' => (string)$row['message'],
                            'lastSentAt' => (int)$row['sent_at'],
                            'requestStatus' => (string)$row['contact_status'],
                            'unreadCount' => 0,
                            'username' => (string)$row['username'],
                        ];
                    }
                    if ((int)$row['receiver_id'] === $currentUserId && $row['read_at'] === null) {
                        $conversations[$rowFriendId]['unreadCount']++;
                    }
                    if ($friendId === $rowFriendId) {
                        $messages[] = [
                            'id' => (int)$row['id'],
                            'isMine' => (int)$row['sender_id'] === $currentUserId,
                            'message' => (string)$row['message'],
                            'sentAt' => (int)$row['sent_at'],
                        ];
                    }
                }

                $presenceStatement = $pdo->prepare('
                    SELECT u.id,
                        CASE WHEN u.online = \'1\' OR mp.heartbeat_at >= :active_since THEN 1 ELSE 0 END AS visible_online
                    FROM messenger_friendships mf
                    INNER JOIN users u ON u.id = mf.user_two_id
                    LEFT JOIN mobile_presence mp ON mp.user_id = u.id
                    WHERE mf.user_one_id = :current_user
                ');
                $presenceStatement->execute([
                    'active_since' => time() - 20,
                    'current_user' => $currentUserId,
                ]);
                $friendPresence = array_map(static fn (array $friend): array => [
                    'friendId' => (int)$friend['id'],
                    'online' => (int)$friend['visible_online'] === 1,
                ], $presenceStatement->fetchAll(PDO::FETCH_ASSOC));

                $friendRequestsStatement = $pdo->prepare("
                    SELECT r.id AS request_id, u.id, u.username, u.look, u.motto, u.online AS in_hotel,
                        CASE WHEN u.online = '1' OR mp.heartbeat_at >= :active_since THEN 1 ELSE 0 END AS visible_online
                    FROM messenger_friendrequests r
                    INNER JOIN users u ON u.id = r.user_from_id
                    LEFT JOIN mobile_presence mp ON mp.user_id = u.id
                    WHERE r.user_to_id = :current_user
                    ORDER BY r.id DESC
                ");
                $friendRequestsStatement->execute([
                    'active_since' => time() - 20,
                    'current_user' => $currentUserId,
                ]);
                $friendRequests = [];
                foreach ($friendRequestsStatement->fetchAll(PDO::FETCH_ASSOC) as $req) {
                    $look = (string)$req['look'];
                    $friendRequests[] = [
                        'avatarUrl' => $avatarImageUrl($look),
                        'id' => (int)$req['id'],
                        'inHotel' => (int)$req['in_hotel'] === 1,
                        'motto' => (string)$req['motto'],
                        'online' => (int)$req['visible_online'] > 0,
                        'requestId' => (int)$req['request_id'],
                        'username' => (string)$req['username'],
                    ];
                }

                return [
                    'conversations' => array_values($conversations),
                    'friendPresence' => $friendPresence,
                    'friendRequests' => $friendRequests,
                    'messages' => $messages,
                ];
            };

            $friendId = (int)($_POST['friendId'] ?? 0);
            if ($action !== 'chat-sync' && $friendId <= 0) {
                $respond(false, 'Amigo no válido.', [], 422);
            }

            if ($action === 'message-request-accept') {
                $accept = $pdo->prepare("UPDATE mobile_chat_contacts SET status = 'accepted', updated_at = :updated_at WHERE user_id = :user_id AND contact_id = :friend_id AND status = 'pending'");
                $accept->execute(['updated_at' => time(), 'user_id' => $userSID, 'friend_id' => $friendId]);
            }

            if ($action === 'message-request-deny') {
                $pdo->beginTransaction();
                $deleteMessages = $pdo->prepare('DELETE FROM mobile_chat_messages WHERE (sender_id = :me_a AND receiver_id = :friend_a) OR (sender_id = :friend_b AND receiver_id = :me_b)');
                $deleteMessages->execute(['me_a' => $userSID, 'friend_a' => $friendId, 'friend_b' => $friendId, 'me_b' => $userSID]);
                $deleteOffline = $pdo->prepare('DELETE FROM messenger_offline WHERE (user_id = :me AND user_from_id = :friend) OR (user_id = :friend2 AND user_from_id = :me2)');
                $deleteOffline->execute(['me' => $userSID, 'friend' => $friendId, 'friend2' => $friendId, 'me2' => $userSID]);
                $deleteContact = $pdo->prepare('DELETE FROM mobile_chat_contacts WHERE user_id = :user_id AND contact_id = :friend_id');
                $deleteContact->execute(['user_id' => $userSID, 'friend_id' => $friendId]);
                $pdo->commit();
                $respond(true, 'Solicitud de mensaje eliminada.', $buildChatPayload($pdo, (int)$userSID));
            }

            if ($action === 'chat-read') {
                $markRead = $pdo->prepare('
                    UPDATE mobile_chat_messages
                    SET read_at = :read_at
                    WHERE sender_id = :friend_id AND receiver_id = :user_id AND read_at IS NULL
                ');
                $markRead->execute(['read_at' => time(), 'friend_id' => $friendId, 'user_id' => $userSID]);
                $deleteDelivered = $pdo->prepare('
                    DELETE mo FROM messenger_offline mo
                    INNER JOIN mobile_chat_messages m ON m.source_offline_id = mo.id
                    WHERE mo.user_id = :user_id AND mo.user_from_id = :friend_id
                ');
                $deleteDelivered->execute(['user_id' => $userSID, 'friend_id' => $friendId]);
            }

            if ($action === 'chat-send') {
                $message = trim((string)($_POST['message'] ?? ''));
                if ($message === '' || (!str_starts_with($message, '[audio:upload:') && mb_strlen($message) > 500)) {
                    $respond(false, 'El mensaje debe tener entre 1 y 500 caracteres.', [], 422);
                }
                $friendship = $pdo->prepare('
                    SELECT 1 FROM messenger_friendships
                    WHERE user_one_id = :user_id AND user_two_id = :friend_id
                    LIMIT 1
                ');
                $friendship->execute(['user_id' => $userSID, 'friend_id' => $friendId]);
                $isFriend = (bool)$friendship->fetchColumn();
                if (!$isFriend) {
                    $privacy = $pdo->prepare('
                        SELECT COALESCE(p.accept_message_requests, 1)
                        FROM users u
                        LEFT JOIN mobile_chat_privacy p ON p.user_id = u.id
                        WHERE u.id = :friend_id LIMIT 1
                    ');
                    $privacy->execute(['friend_id' => $friendId]);
                    if ((int)$privacy->fetchColumn() !== 1) {
                        $respond(false, 'Este usuario solo acepta mensajes de sus amigos.', [], 403);
                    }
                }

                $saveSenderContact = $pdo->prepare("INSERT INTO mobile_chat_contacts (user_id, contact_id, status, updated_at) VALUES (:user_id, :friend_id, 'accepted', :updated_at) ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)");
                $saveSenderContact->execute(['user_id' => $userSID, 'friend_id' => $friendId, 'updated_at' => time()]);

                $message = mobileStoreVoiceNote($message, __DIR__ . '/uploads/voice-notes');
                $sentAt = time();
                $offlineMessage = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '?', $message) ?? $message;
                $pdo->beginTransaction();
                $queue = $pdo->prepare('
                    INSERT INTO messenger_offline (user_id, user_from_id, message, sended_on)
                    VALUES (:friend_id, :user_id, :message, :sent_at)
                ');
                $queue->execute([
                    'friend_id' => $friendId,
                    'user_id' => $userSID,
                    'message' => $offlineMessage,
                    'sent_at' => $sentAt,
                ]);
                $offlineId = (int)$pdo->lastInsertId();
                $save = $pdo->prepare('
                    INSERT INTO mobile_chat_messages
                        (sender_id, receiver_id, message, sent_at, source_offline_id, origin)
                    VALUES (:user_id, :friend_id, :message, :sent_at, :offline_id, \'mobile\')
                ');
                $save->execute([
                    'user_id' => $userSID,
                    'friend_id' => $friendId,
                    'message' => $message,
                    'sent_at' => $sentAt,
                    'offline_id' => $offlineId,
                ]);
                $pdo->commit();
            }

            $payload = $buildChatPayload($pdo, (int)$userSID, $friendId);
            $respond(true, '', $payload);
        }

        if ($action === 'settings') {
            $accepted = (string)($_POST['accepted'] ?? '') === '1';
            $userManager->updateSettings($userSID, 'block_friendrequests', $accepted ? '0' : '1');
            $respond(true, $accepted ? 'Ahora aceptas nuevas solicitudes.' : 'Las nuevas solicitudes están desactivadas.', [
                'acceptFriendRequests' => $accepted,
            ]);
        }

        if ($action === 'message-settings') {
            $accepted = (string)($_POST['accepted'] ?? '') === '1';
            $statement = $pdo->prepare('
                INSERT INTO mobile_chat_privacy (user_id, accept_message_requests)
                VALUES (:user_id, :accepted)
                ON DUPLICATE KEY UPDATE accept_message_requests = VALUES(accept_message_requests)
            ');
            $statement->execute(['user_id' => $userSID, 'accepted' => $accepted ? 1 : 0]);
            $respond(true, $accepted ? 'Ahora aceptas solicitudes de mensaje.' : 'Las solicitudes de mensaje están desactivadas.', [
                'acceptMessageRequests' => $accepted,
            ]);
        }

        if ($action === 'friend-request') {
            $friendId = (int)($_POST['friendId'] ?? 0);
            if ($friendId <= 0 || $friendId === (int)$userSID) $respond(false, 'Usuario no válido.', [], 422);
            $target = $pdo->prepare('
                SELECT COALESCE(us.block_friendrequests, 0)
                FROM users u LEFT JOIN users_settings us ON us.user_id = u.id
                WHERE u.id = :friend_id LIMIT 1
            ');
            $target->execute(['friend_id' => $friendId]);
            $blockedRequests = $target->fetchColumn();
            if ($blockedRequests === false) $respond(false, 'Ese usuario no existe.', [], 404);
            if ((int)$blockedRequests !== 0) $respond(false, 'Este usuario no acepta solicitudes de amistad.', [], 403);
            $already = $pdo->prepare('SELECT 1 FROM messenger_friendships WHERE user_one_id = :me AND user_two_id = :friend LIMIT 1');
            $already->execute(['me' => $userSID, 'friend' => $friendId]);
            if ($already->fetchColumn()) $respond(false, 'Este usuario ya está en tus amigos.', [], 409);
            // Reintentar no debe borrar una solicitud que ya está pendiente.
            $existingRequest = $pdo->prepare('SELECT 1 FROM messenger_friendrequests WHERE user_to_id = :friend AND user_from_id = :me LIMIT 1');
            $existingRequest->execute(['friend' => $friendId, 'me' => $userSID]);
            if ($existingRequest->fetchColumn()) {
                $respond(true, 'La solicitud ya está enviada. Falta que el usuario la acepte.', ['friendId' => $friendId, 'requestSent' => true]);
            }
            $notified = $sendRcon('friendrequest', [
                'user_id' => (int)$userSID,
                'target_id' => $friendId,
            ]);

            if (!$notified) {
                $insert = $pdo->prepare('INSERT INTO messenger_friendrequests (user_to_id, user_from_id) VALUES (:friend, :me)');
                $insert->execute(['friend' => $friendId, 'me' => $userSID]);
            }

            $verifyRequest = $pdo->prepare('SELECT 1 FROM messenger_friendrequests WHERE user_to_id = :friend AND user_from_id = :me LIMIT 1');
            $requestRegistered = false;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                if ($attempt > 0) usleep(40000);
                $verifyRequest->execute(['friend' => $friendId, 'me' => $userSID]);
                if ($verifyRequest->fetchColumn()) {
                    $requestRegistered = true;
                    break;
                }
            }
            // Un envío RCON correcto no garantiza que el destinatario tenga un
            // messenger activo. Conserva la solicitud también para usuarios offline.
            if (!$requestRegistered) {
                $insert = $pdo->prepare('INSERT INTO messenger_friendrequests (user_to_id, user_from_id) SELECT :friend, :me WHERE NOT EXISTS (SELECT 1 FROM messenger_friendrequests WHERE user_to_id = :target AND user_from_id = :sender)');
                $insert->execute(['friend' => $friendId, 'me' => $userSID, 'target' => $friendId, 'sender' => $userSID]);
                $verifyRequest->execute(['friend' => $friendId, 'me' => $userSID]);
                if (!$verifyRequest->fetchColumn()) $respond(false, 'No se pudo registrar la solicitud de amistad.', [], 503);
            }
            $respond(true, 'Solicitud enviada. Falta que el usuario la acepte.', ['friendId' => $friendId, 'requestSent' => true]);
        }

        if ($action === 'friend-request-accept') {
            $friendId = (int)($_POST['friendId'] ?? 0);
            if ($friendId <= 0 || $friendId === (int)$userSID) $respond(false, 'Usuario no válido.', [], 422);

            $verifyRequest = $pdo->prepare('SELECT 1 FROM messenger_friendrequests WHERE user_to_id = :me AND user_from_id = :friend LIMIT 1');
            $verifyRequest->execute(['me' => $userSID, 'friend' => $friendId]);
            if (!$verifyRequest->fetchColumn()) {
                $alreadyFriends = $pdo->prepare('SELECT 1 FROM messenger_friendships WHERE user_one_id = :me AND user_two_id = :friend LIMIT 1');
                $alreadyFriends->execute(['me' => $userSID, 'friend' => $friendId]);
                if ($alreadyFriends->fetchColumn()) {
                    $respond(true, 'Ya son amigos.', ['friendId' => $friendId]);
                }
                $respond(false, 'La solicitud de amistad ya no está disponible.', [], 404);
            }

            $pdo->beginTransaction();
            $insertFriendship = $pdo->prepare('
                INSERT IGNORE INTO messenger_friendships (user_one_id, user_two_id, relation, friends_since, category)
                VALUES (:me, :friend, 0, :since, 0),
                       (:friend_2, :me_2, 0, :since_2, 0)
            ');
            $now = time();
            $insertFriendship->execute([
                'me' => $userSID,
                'friend' => $friendId,
                'since' => $now,
                'friend_2' => $friendId,
                'me_2' => $userSID,
                'since_2' => $now,
            ]);

            $deleteRequest = $pdo->prepare('DELETE FROM messenger_friendrequests WHERE (user_to_id = :me AND user_from_id = :friend) OR (user_to_id = :friend_2 AND user_from_id = :me_2)');
            $deleteRequest->execute([
                'me' => $userSID,
                'friend' => $friendId,
                'friend_2' => $friendId,
                'me_2' => $userSID,
            ]);

            $updateContact = $pdo->prepare("UPDATE mobile_chat_contacts SET status = 'accepted', updated_at = :updated_at WHERE (user_id = :me AND contact_id = :friend) OR (user_id = :friend_2 AND contact_id = :me_2)");
            $updateContact->execute([
                'updated_at' => $now,
                'me' => $userSID,
                'friend' => $friendId,
                'friend_2' => $friendId,
                'me_2' => $userSID,
            ]);
            $pdo->commit();

            $respond(true, 'Solicitud de amistad aceptada.', ['friendId' => $friendId, 'accepted' => true]);
        }

        if ($action === 'friend-request-deny') {
            $friendId = (int)($_POST['friendId'] ?? 0);
            if ($friendId <= 0 || $friendId === (int)$userSID) $respond(false, 'Usuario no válido.', [], 422);

            $deleteRequest = $pdo->prepare('DELETE FROM messenger_friendrequests WHERE user_to_id = :me AND user_from_id = :friend');
            $deleteRequest->execute(['me' => $userSID, 'friend' => $friendId]);

            $respond(true, 'Solicitud de amistad rechazada.', ['friendId' => $friendId, 'denied' => true]);
        }

        if ($action === 'relationship') {
            $friendId = (int)($_POST['friendId'] ?? 0);
            $relationship = (int)($_POST['relationship'] ?? -1);
            if ($friendId <= 0 || !in_array($relationship, [0, 1, 2, 3], true)) {
                $respond(false, 'Relación no válida.', [], 422);
            }
            $statement = $pdo->prepare('
                UPDATE messenger_friendships
                SET relation = :relationship
                WHERE user_one_id = :user_id AND user_two_id = :friend_id
            ');
            $statement->execute([
                'relationship' => $relationship,
                'user_id' => $userSID,
                'friend_id' => $friendId,
            ]);
            if ($statement->rowCount() === 0) {
                $exists = $pdo->prepare('
                    SELECT 1 FROM messenger_friendships
                    WHERE user_one_id = :user_id AND user_two_id = :friend_id
                    LIMIT 1
                ');
                $exists->execute(['user_id' => $userSID, 'friend_id' => $friendId]);
                if (!$exists->fetchColumn()) $respond(false, 'Ese usuario ya no está en tus amigos.', [], 404);
            }
            $respond(true, 'Relación actualizada.', ['friendId' => $friendId, 'relationship' => $relationship]);
        }

        $buildGroupsPayload = static function (PDO $pdo, int $currentUserId, int $selectedGroupId = 0) use ($avatarImageUrl): array {
            $groupsStatement = $pdo->prepare('
                SELECT g.id, g.owner_id, g.name, g.badge_code, g.status, g.chat_enabled,
                    COUNT(DISTINCT gm_all.user_id) AS member_count,
                    COALESCE(gm_me.can_chat, 0) AS member_can_chat,
                    COALESCE(MAX(msg.sent_at), 0) AS last_sent_at,
                    SUBSTRING_INDEX(GROUP_CONCAT(msg.message ORDER BY msg.sent_at DESC, msg.id DESC SEPARATOR \'\\n\'), \'\\n\', 1) AS last_message,
                    COUNT(DISTINCT CASE WHEN msg.sender_id <> :me_unread AND msg.sent_at > COALESCE(gr.last_read_at, 0) THEN msg.id END) AS unread_count
                FROM mobile_friend_groups g
                INNER JOIN mobile_friend_group_members gm_me
                    ON gm_me.group_id = g.id AND gm_me.user_id = :me_member
                LEFT JOIN mobile_friend_group_members gm_all ON gm_all.group_id = g.id
                LEFT JOIN mobile_group_messages msg ON msg.group_id = g.id
                LEFT JOIN mobile_group_reads gr ON gr.group_id = g.id AND gr.user_id = :me_read
                GROUP BY g.id, g.owner_id, g.name, g.badge_code, g.status, g.chat_enabled, gm_me.can_chat, gr.last_read_at
                ORDER BY last_sent_at DESC, LOWER(g.name) ASC
            ');
            $groupsStatement->execute([
                'me_unread' => $currentUserId,
                'me_member' => $currentUserId,
                'me_read' => $currentUserId,
            ]);
            $groups = [];
            foreach ($groupsStatement->fetchAll(PDO::FETCH_ASSOC) as $group) {
                $groups[] = [
                    'canChat' => (int)$group['chat_enabled'] === 1 && (int)$group['member_can_chat'] === 1,
                    'canManage' => (int)$group['owner_id'] === $currentUserId,
                    'chatEnabled' => (int)$group['chat_enabled'] === 1,
                    'badgeCode' => (string)$group['badge_code'],
                    'id' => (int)$group['id'],
                    'lastMessage' => (string)($group['last_message'] ?? ''),
                    'lastSentAt' => (int)$group['last_sent_at'],
                    'memberCount' => (int)$group['member_count'],
                    'name' => (string)$group['name'],
                    'status' => (int)$group['status'],
                    'unreadCount' => (int)$group['unread_count'],
                ];
            }

            $members = [];
            $messages = [];
            if ($selectedGroupId > 0) {
                $memberStatement = $pdo->prepare('
                    SELECT u.id, u.username, u.look, u.motto, gm.can_chat,
                        CASE WHEN mf.user_two_id IS NULL THEN 0 ELSE 1 END AS is_friend,
                        CASE WHEN COALESCE(us.block_friendrequests, 0) = 0 THEN 1 ELSE 0 END AS accepts_friend_requests,
                        COALESCE(cp.accept_message_requests, 1) AS accepts_message_requests,
                        CASE WHEN u.online = \'1\' OR mp.heartbeat_at >= :active_since THEN 1 ELSE 0 END AS mobile_online
                    FROM mobile_friend_group_members gm
                    INNER JOIN users u ON u.id = gm.user_id
                    LEFT JOIN mobile_presence mp ON mp.user_id = u.id
                    LEFT JOIN messenger_friendships mf ON mf.user_one_id = :current_user AND mf.user_two_id = u.id
                    LEFT JOIN users_settings us ON us.user_id = u.id
                    LEFT JOIN mobile_chat_privacy cp ON cp.user_id = u.id
                    WHERE gm.group_id = :group_id
                    ORDER BY mobile_online DESC, LOWER(u.username) ASC
                ');
                $memberStatement->execute(['active_since' => time() - 20, 'current_user' => $currentUserId, 'group_id' => $selectedGroupId]);
                foreach ($memberStatement->fetchAll(PDO::FETCH_ASSOC) as $member) {
                    $look = (string)$member['look'];
                    $members[] = [
                        'avatarUrl' => $avatarImageUrl($look),
                        'canChat' => (int)$member['can_chat'] === 1,
                        'isFriend' => (int)$member['is_friend'] === 1,
                        'isSelf' => (int)$member['id'] === $currentUserId,
                        'acceptsFriendRequests' => (int)$member['accepts_friend_requests'] === 1,
                        'acceptsMessageRequests' => (int)$member['accepts_message_requests'] === 1,
                        'id' => (int)$member['id'],
                        'motto' => (string)$member['motto'],
                        'online' => (int)$member['mobile_online'] === 1,
                        'username' => (string)$member['username'],
                    ];
                }
                $messageStatement = $pdo->prepare('
                    SELECT gm.id, gm.sender_id, gm.message, gm.sent_at, u.username
                    FROM mobile_group_messages gm
                    INNER JOIN users u ON u.id = gm.sender_id
                    WHERE gm.group_id = :group_id
                    ORDER BY gm.sent_at DESC, gm.id DESC
                    LIMIT 300
                ');
                $messageStatement->execute(['group_id' => $selectedGroupId]);
                foreach ($messageStatement->fetchAll(PDO::FETCH_ASSOC) as $message) {
                    $messages[] = [
                        'id' => (int)$message['id'],
                        'isMine' => (int)$message['sender_id'] === $currentUserId,
                        'message' => (string)$message['message'],
                        'senderName' => (string)$message['username'],
                        'sentAt' => (int)$message['sent_at'],
                    ];
                }
            }
            return ['groups' => $groups, 'members' => $members, 'messages' => $messages];
        };

        if ($action === 'group-badge-parts') {
            $parts = static function (PDO $pdo, string $type): array {
                $statement = $pdo->prepare("SELECT id FROM guilds_elements WHERE type = :type AND enabled = '1' ORDER BY id");
                $statement->execute(['type' => $type]);
                return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
            };
            $colorsStatement = $pdo->query("SELECT id, firstvalue FROM guilds_elements WHERE type = 'base_color' AND enabled = '1' ORDER BY id");
            $colors = [];
            foreach ($colorsStatement->fetchAll(PDO::FETCH_ASSOC) as $color) {
                $colors[] = ['color' => '#' . (string)$color['firstvalue'], 'id' => (int)$color['id']];
            }
            $respond(true, '', [
                'bases' => $parts($pdo, 'base'),
                'colors' => $colors,
                'symbols' => $parts($pdo, 'symbol'),
            ]);
        }

        if (in_array($action, ['group-sync', 'group-read', 'group-send', 'group-status', 'group-members', 'group-member-chat', 'group-badge'], true)) {
            $groupId = (int)($_POST['groupId'] ?? 0);
            if ($groupId <= 0 && $action !== 'group-sync') {
                $respond(false, 'Grupo no válido.', [], 422);
            }
            if ($groupId > 0) {
                $membership = $pdo->prepare('
                    SELECT g.owner_id, g.chat_enabled, gm.can_chat
                    FROM mobile_friend_groups g
                    INNER JOIN mobile_friend_group_members gm ON gm.group_id = g.id AND gm.user_id = :user_id
                    WHERE g.id = :group_id LIMIT 1
                ');
                $membership->execute(['user_id' => $userSID, 'group_id' => $groupId]);
                $groupAccess = $membership->fetch(PDO::FETCH_ASSOC);
                if (!$groupAccess) $respond(false, 'Ya no perteneces a ese grupo.', [], 403);

                if ($action === 'group-read') {
                    $read = $pdo->prepare('
                        INSERT INTO mobile_group_reads (group_id, user_id, last_read_at)
                        VALUES (:group_id, :user_id, :read_at)
                        ON DUPLICATE KEY UPDATE last_read_at = VALUES(last_read_at)
                    ');
                    $read->execute(['group_id' => $groupId, 'user_id' => $userSID, 'read_at' => time()]);
                }
                if ($action === 'group-send') {
                    $message = trim((string)($_POST['message'] ?? ''));
                    if ((int)$groupAccess['chat_enabled'] !== 1 || (int)$groupAccess['can_chat'] !== 1) {
                        $respond(false, 'No tienes habilitado el chat en este grupo.', [], 403);
                    }
                    $message = mobileStoreVoiceNote($message, __DIR__ . '/uploads/voice-notes');
                    if ($message === '' || mb_strlen($message) > 500) {
                        $respond(false, 'El mensaje debe tener entre 1 y 500 caracteres.', [], 422);
                    }
                    $send = $pdo->prepare('
                        INSERT INTO mobile_group_messages (group_id, sender_id, message, sent_at)
                        VALUES (:group_id, :sender_id, :message, :sent_at)
                    ');
                    $send->execute(['group_id' => $groupId, 'sender_id' => $userSID, 'message' => $message, 'sent_at' => time()]);
                }
                if ($action === 'group-status') {
                    if ((int)$groupAccess['owner_id'] !== (int)$userSID) {
                        $respond(false, 'Solo quien creó el grupo puede cambiar su estado.', [], 403);
                    }
                    $status = (int)($_POST['status'] ?? -1);
                    if (!in_array($status, [0, 1, 2, 3], true)) $respond(false, 'Estado no válido.', [], 422);
                    $update = $pdo->prepare('UPDATE mobile_friend_groups SET status = :status WHERE id = :group_id');
                    $update->execute(['status' => $status, 'group_id' => $groupId]);
                }
                if ($action === 'group-badge') {
                    if ((int)$groupAccess['owner_id'] !== (int)$userSID) {
                        $respond(false, 'Solo quien creó el grupo puede cambiar la placa.', [], 403);
                    }
                    $badgeCode = strtolower(trim((string)($_POST['badgeCode'] ?? '')));
                    if (!$parseGroupBadge($pdo, $badgeCode)) {
                        $respond(false, 'La composición de la placa no es válida.', [], 422);
                    }
                    $update = $pdo->prepare('UPDATE mobile_friend_groups SET badge_code = :badge_code WHERE id = :group_id');
                    $update->execute(['badge_code' => $badgeCode, 'group_id' => $groupId]);
                }
                if ($action === 'group-members') {
                    if ((int)$groupAccess['owner_id'] !== (int)$userSID) {
                        $respond(false, 'Solo quien creó el grupo puede agregar usuarios.', [], 403);
                    }
                    $rawMemberIds = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_POST['friendIds'] ?? ''))))));
                    if (count($rawMemberIds) > 100) $respond(false, 'Seleccionaste demasiados amigos.', [], 422);
                    $validMemberIds = [(int)$userSID];
                    if ($rawMemberIds) {
                        $placeholders = implode(',', array_fill(0, count($rawMemberIds), '?'));
                        $verify = $pdo->prepare("SELECT user_two_id FROM messenger_friendships WHERE user_one_id = ? AND user_two_id IN ($placeholders)");
                        $verify->execute(array_merge([(int)$userSID], $rawMemberIds));
                        $validMemberIds = array_merge($validMemberIds, array_map('intval', $verify->fetchAll(PDO::FETCH_COLUMN)));
                    }
                    $pdo->beginTransaction();
                    $delete = $pdo->prepare('DELETE FROM mobile_friend_group_members WHERE group_id = :group_id AND user_id <> :owner_id');
                    $delete->execute(['group_id' => $groupId, 'owner_id' => $userSID]);
                    $insert = $pdo->prepare('
                        INSERT IGNORE INTO mobile_friend_group_members (group_id, user_id, can_chat, joined_at)
                        VALUES (:group_id, :user_id, 1, :joined_at)
                    ');
                    foreach ($validMemberIds as $memberId) {
                        $insert->execute(['group_id' => $groupId, 'user_id' => $memberId, 'joined_at' => time()]);
                    }
                    $pdo->commit();
                }
                if ($action === 'group-member-chat') {
                    if ((int)$groupAccess['owner_id'] !== (int)$userSID) {
                        $respond(false, 'Solo quien creó el grupo puede cambiar este permiso.', [], 403);
                    }
                    $memberId = (int)($_POST['memberId'] ?? 0);
                    $enabled = (string)($_POST['enabled'] ?? '') === '1' ? 1 : 0;
                    if ($memberId === (int)$userSID) $respond(false, 'No puedes deshabilitar al creador.', [], 422);
                    $update = $pdo->prepare('
                        UPDATE mobile_friend_group_members SET can_chat = :enabled
                        WHERE group_id = :group_id AND user_id = :member_id
                    ');
                    $update->execute(['enabled' => $enabled, 'group_id' => $groupId, 'member_id' => $memberId]);
                }
            }
            $respond(true, '', $buildGroupsPayload($pdo, (int)$userSID, $groupId));
        }

        $rawIds = array_filter(array_map('intval', explode(',', (string)($_POST['friendIds'] ?? ''))));
        $friendIds = array_values(array_unique(array_filter($rawIds, static fn (int $id): bool => $id > 0)));
        if (count($friendIds) > 100) $respond(false, 'Seleccionaste demasiados amigos.', [], 422);

        if ($action === 'remove') {
            if (!$friendIds) $respond(false, 'Selecciona al menos un amigo.', [], 422);
            $placeholders = implode(',', array_fill(0, count($friendIds), '?'));
            $params = array_merge([$userSID], $friendIds, [$userSID], $friendIds);
            $statement = $pdo->prepare("
                DELETE FROM messenger_friendships
                WHERE (user_one_id = ? AND user_two_id IN ($placeholders))
                   OR (user_two_id = ? AND user_one_id IN ($placeholders))
            ");
            $statement->execute($params);
            $respond(true, count($friendIds) === 1 ? 'Amigo eliminado.' : 'Amigos eliminados.');
        }

        if ($action === 'create-group') {
            $name = trim((string)($_POST['name'] ?? ''));
            $badgeCode = strtolower(trim((string)($_POST['badgeCode'] ?? 'b01014')));
            if ($name === '' || mb_strlen($name) > 25) {
                $respond(false, 'El nombre debe tener entre 1 y 25 caracteres.', [], 422);
            }
            if (!$friendIds) $respond(false, 'Selecciona al menos un amigo.', [], 422);
            if (!$parseGroupBadge($pdo, $badgeCode)) {
                $respond(false, 'Elige una composición válida para la placa.', [], 422);
            }

            $pdo->beginTransaction();
            $create = $pdo->prepare('
                INSERT INTO mobile_friend_groups (owner_id, name, badge_code, status, chat_enabled, created_at)
                VALUES (:owner_id, :name, :badge_code, 0, 1, :created_at)
            ');
            $create->execute(['owner_id' => $userSID, 'name' => $name, 'badge_code' => $badgeCode, 'created_at' => time()]);
            $groupId = (int)$pdo->lastInsertId();
            $assign = $pdo->prepare('
                INSERT INTO mobile_friend_group_members (group_id, user_id, can_chat, joined_at)
                VALUES (:group_id, :user_id, 1, :joined_at)
            ');
            foreach (array_merge([(int)$userSID], $friendIds) as $memberId) {
                $assign->execute(['group_id' => $groupId, 'user_id' => $memberId, 'joined_at' => time()]);
            }
            $pdo->commit();
            $respond(true, 'Grupo creado.', ['group' => ['id' => $groupId, 'name' => $name]]);
        }

        if ($action === 'search') {
            $query = trim((string)($_POST['query'] ?? ''));
            if (mb_strlen($query) < 2) $respond(false, 'Escribe al menos 2 caracteres.', [], 422);
            $statement = $pdo->prepare('
                SELECT u.id, u.username, u.look, u.motto, u.online,
                    CASE WHEN COALESCE(us.block_friendrequests, 0) = 0 THEN 1 ELSE 0 END AS accepts_friend_requests,
                    COALESCE(cp.accept_message_requests, 1) AS accepts_message_requests,
                    EXISTS(
                        SELECT 1 FROM messenger_friendships mf
                        WHERE mf.user_one_id = :current_user AND mf.user_two_id = u.id
                    ) AS is_friend,
                    EXISTS(
                        SELECT 1 FROM messenger_friendrequests mr
                        WHERE mr.user_from_id = :request_sender AND mr.user_to_id = u.id
                    ) AS request_sent
                FROM users u
                LEFT JOIN users_settings us ON us.user_id = u.id
                LEFT JOIN mobile_chat_privacy cp ON cp.user_id = u.id
                WHERE u.id <> :excluded_user
                  AND (u.username LIKE :username_query OR u.motto LIKE :motto_query)
                ORDER BY u.online DESC, LOWER(u.username) ASC
                LIMIT 30
            ');
            $needle = '%' . $query . '%';
            $statement->execute([
                'current_user' => $userSID,
                'request_sender' => $userSID,
                'excluded_user' => $userSID,
                'username_query' => $needle,
                'motto_query' => $needle,
            ]);
            $results = [];
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $user) {
                $look = (string)$user['look'];
                $results[] = [
                    'acceptsFriendRequests' => (int)$user['accepts_friend_requests'] === 1,
                    'acceptsMessageRequests' => (int)$user['accepts_message_requests'] === 1,
                    'avatarUrl' => $avatarImageUrl($look),
                    'id' => (int)$user['id'],
                    'inHotel' => (int)$user['online'] > 0,
                    'isFriend' => (int)$user['is_friend'] > 0,
                    'requestSent' => (int)$user['request_sent'] > 0,
                    'motto' => (string)$user['motto'],
                    'online' => (int)$user['online'] > 0,
                    'username' => (string)$user['username'],
                ];
            }
            $respond(true, count($results) ? 'Resultados encontrados.' : 'No se encontraron usuarios.', ['results' => $results]);
        }

        $respond(false, 'Acción no reconocida.', [], 404);
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Mobile friends action: ' . $error->getMessage());
        $respond(false, 'No se pudo completar la acción.', [], 500);
    }
}

if ($operation === 'profile-settings') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'response' => 'Método no permitido.']);
        exit;
    }
    if (!$userManager->checkSessionPlayerId() || $userSID === null) {
        http_response_code(401);
        echo json_encode(['success' => false, 'response' => 'Tu sesión ya no es válida.']);
        exit;
    }
    if (array_key_exists('effect', $_POST)) {
        $effect = max(0, min(200, (int)$_POST['effect']));
        $pdo->exec('CREATE TABLE IF NOT EXISTS mobile_launcher_settings (user_id INT NOT NULL, avatar_effect INT NOT NULL DEFAULT 0, PRIMARY KEY (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $statement = $pdo->prepare('INSERT INTO mobile_launcher_settings (user_id, avatar_effect) VALUES (:user_id, :effect) ON DUPLICATE KEY UPDATE avatar_effect = VALUES(avatar_effect)');
        $statement->execute(['effect' => $effect, 'user_id' => $userSID]);
        echo json_encode(['success' => true, 'response' => 'Efecto actualizado.', 'data' => ['effect' => $effect]]);
        exit;
    }
    $motto = trim((string)($_POST['motto'] ?? ''));
    if (mb_strlen($motto) > 35) {
        echo json_encode(['success' => false, 'response' => 'La descripción es demasiado larga.']);
        exit;
    }
    $statement = $pdo->prepare('UPDATE users SET motto = :motto WHERE id = :user_id');
    $statement->execute(['motto' => $motto, 'user_id' => $userSID]);
    echo json_encode(['success' => true, 'response' => 'Descripción actualizada.']);
    exit;
}

if ($operation === 'landing-room') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$userManager->checkSessionPlayerId() || $userSID === null) {
        http_response_code(401);
        echo json_encode(['success' => false, 'response' => 'Tu sesión ya no es válida.']);
        exit;
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS mobile_landing_rooms (user_id INT NOT NULL, room_id INT NOT NULL DEFAULT 0, PRIMARY KEY (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $roomsStatement = $pdo->prepare('SELECT id, name, model FROM rooms WHERE owner_id = :user_id ORDER BY id DESC');
    $roomsStatement->execute(['user_id' => $userSID]);
    $rooms = $roomsStatement->fetchAll(PDO::FETCH_ASSOC);
    if (!$rooms) {
        echo json_encode(['success' => true, 'data' => ['room' => null, 'rooms' => []]]);
        exit;
    }
    $roomIds = array_map(static fn ($room) => (int)$room['id'], $rooms);
    $selectedStatement = $pdo->prepare('SELECT room_id FROM mobile_landing_rooms WHERE user_id = :user_id');
    $selectedStatement->execute(['user_id' => $userSID]);
    $selectedId = (int)($selectedStatement->fetchColumn() ?: 0);
    if ((string)($_POST['action'] ?? 'load') === 'select') {
        $requestedId = (int)($_POST['roomId'] ?? 0);
        if (!in_array($requestedId, $roomIds, true)) {
            echo json_encode(['success' => false, 'response' => 'Solo puedes elegir una de tus salas.']);
            exit;
        }
        $selectedId = $requestedId;
        $save = $pdo->prepare('INSERT INTO mobile_landing_rooms (user_id, room_id) VALUES (:user_id, :room_id) ON DUPLICATE KEY UPDATE room_id = VALUES(room_id)');
        $save->execute(['user_id' => $userSID, 'room_id' => $selectedId]);
    }
    if (!in_array($selectedId, $roomIds, true)) {
        $homeRoom = (int)$userManager->getUserColumn($userSID, 'home_room');
        $selectedId = in_array($homeRoom, $roomIds, true) ? $homeRoom : $roomIds[0];
    }
    $selectedRoom = null;
    foreach ($rooms as $room) if ((int)$room['id'] === $selectedId) { $selectedRoom = $room; break; }
    $modelStatement = $pdo->prepare('SELECT heightmap FROM room_models WHERE name = :model LIMIT 1');
    $modelStatement->execute(['model' => (string)$selectedRoom['model']]);
    $heightmap = str_replace("\r", '', (string)($modelStatement->fetchColumn() ?: ''));
    $itemStatement = $pdo->prepare("SELECT i.id, i.x, i.y, i.z, i.rot, ib.item_name
        FROM items i INNER JOIN items_base ib ON ib.id = i.item_id
        WHERE i.room_id = :room_id AND ib.type = 's'
        ORDER BY i.z ASC, i.y ASC, i.x ASC LIMIT 180");
    $itemStatement->execute(['room_id' => $selectedId]);
    $items = [];
    foreach ($itemStatement->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $name = (string)$item['item_name'];
        $items[] = [
            'id' => (int)$item['id'], 'x' => (int)$item['x'], 'y' => (int)$item['y'],
            'z' => (float)$item['z'], 'rotation' => (int)$item['rot'],
            'iconUrl' => 'https://cdn.hitty.fun/dcr/hof_furni/icon/' . rawurlencode($name) . '_icon.png',
        ];
    }
    $thumbnailDirectory = dirname(__DIR__) . '/cdm.habboworld.be/assets/camera/thumbnail/';
    $transparentThumbnailPath = $thumbnailDirectory . $selectedId . '-transparent.png';
    $roomThumbnailPath = is_file($transparentThumbnailPath) ? $transparentThumbnailPath : $thumbnailDirectory . $selectedId . '.png';
    $thumbnailFilename = basename($roomThumbnailPath);
    $thumbnailSize = is_file($roomThumbnailPath) ? getimagesize($roomThumbnailPath) : false;
    $roomThumbnailUrl = is_file($roomThumbnailPath)
        ? 'https://cdn.hitty.fun/assets/camera/thumbnail/' . rawurlencode($thumbnailFilename) . '?v=' . filemtime($roomThumbnailPath)
        : null;
    $roomThumbnailAspect = is_array($thumbnailSize) && (int)$thumbnailSize[1] > 0
        ? (int)$thumbnailSize[0] / (int)$thumbnailSize[1]
        : null;
    echo json_encode(['success' => true, 'data' => [
        'room' => ['id' => $selectedId, 'name' => (string)$selectedRoom['name'], 'heightmap' => $heightmap, 'items' => $items, 'thumbnailUrl' => $roomThumbnailUrl, 'thumbnailAspect' => $roomThumbnailAspect],
        'rooms' => array_map(static fn ($room) => ['id' => (int)$room['id'], 'name' => (string)$room['name']], $rooms),
    ]]);
    exit;
}

if ($operation === 'appearance') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'response' => 'Método no permitido.']);
        exit;
    }
    if (!$userManager->checkSessionPlayerId() || $userSID === null) {
        http_response_code(401);
        echo json_encode(['success' => false, 'response' => 'Tu sesión ya no es válida.']);
        exit;
    }

    $figurePath = dirname(__DIR__) . '/cdm.habboworld.be/assets/gamedata/FigureData.json';
    $figureData = is_file($figurePath) ? json_decode((string)file_get_contents($figurePath), true) : null;
    if (!is_array($figureData)) {
        http_response_code(503);
        echo json_encode(['success' => false, 'response' => 'El catálogo de ropa no está disponible.']);
        exit;
    }

    $action = (string)($_POST['action'] ?? 'catalog');
    $currentLook = (string)$userManager->getUserColumn($userSID, 'look');
    $gender = strtoupper((string)$userManager->getUserColumn($userSID, 'gender')) === 'F' ? 'F' : 'M';
    $defaultLook = $gender === 'F'
        ? 'hr-893-45.hd-600-1.ch-665-64.lg-700-64.sh-725-64'
        : 'hr-115-42.hd-195-19.ch-3030-82.lg-275-1408.fa-1201.ca-1804-64';
    if ($action === 'save') {
        $equipmentLock=$pdo->prepare('SELECT 1 FROM world_equipment_state WHERE user_id=?');
        $equipmentLock->execute([(int)$userSID]);
        if($equipmentLock->fetchColumn()){
            http_response_code(403);
            echo json_encode(['success'=>false,'response'=>'Equipa tus prendas desde la mochila del mundo.']);
            exit;
        }
        $look = trim((string)($_POST['look'] ?? ''));
        if ($look === '' || strlen($look) > 500 || !preg_match('/^[a-z]{2}-\d+(?:-\d+)*(?:\.[a-z]{2}-\d+(?:-\d+)*)*$/i', $look)) {
            echo json_encode(['success' => false, 'response' => 'Ese look no es válido.']);
            exit;
        }
        // FigureData solo enumera las categorías seleccionables. Un look válido también
        // puede conservar partes auxiliares/legacy que Nitro compone correctamente.
        // La gramática estricta anterior evita inyección sin rechazar esas partes.
        $statement = $pdo->prepare('UPDATE users SET look = :look WHERE id = :user_id');
        $statement->execute(['look' => $look, 'user_id' => $userSID]);
        $sendRcon('updateuser', [
            'user_id' => (int)$userSID,
            'achievement_score' => 0,
            'block_following' => -1,
            'block_friendrequests' => -1,
            'block_roominvites' => -1,
            'old_chat' => -1,
            'block_camera_follow' => -1,
            'look' => $look,
            'strip_unredeemed_clothing' => false,
        ]);
        echo json_encode(['success' => true, 'response' => 'Look guardado.', 'data' => ['look' => $look]]);
        exit;
    }

    $category = preg_replace('/[^a-z]/', '', strtolower((string)($_POST['category'] ?? 'hr')));
    $offset = max(0, (int)($_POST['offset'] ?? 0));
    $limit = min(500, max(12, (int)($_POST['limit'] ?? 36)));
    $selectedType = null;
    foreach ((array)($figureData['setTypes'] ?? []) as $setType) {
        if (($setType['type'] ?? '') === $category) { $selectedType = $setType; break; }
    }
    if (!$selectedType) {
        echo json_encode(['success' => false, 'response' => 'Categoría no válida.']);
        exit;
    }
    $palette = [];
    foreach ((array)($figureData['palettes'] ?? []) as $candidate) {
        if ((int)($candidate['id'] ?? 0) === (int)($selectedType['paletteId'] ?? 0)) {
            foreach ((array)($candidate['colors'] ?? []) as $color) {
                if (($color['selectable'] ?? true) === false) continue;
                $palette[] = ['id' => (int)$color['id'], 'hex' => (string)$color['hexCode']];
            }
            break;
        }
    }
    $sets = array_values(array_filter((array)($selectedType['sets'] ?? []), static function ($set) use ($gender): bool {
        $setGender = strtoupper((string)($set['gender'] ?? 'U'));
        return ($set['selectable'] ?? true) !== false && ($setGender === 'U' || $setGender === $gender);
    }));
    $items = [];
    foreach (array_slice($sets, $offset, $limit) as $set) {
        $items[] = [
            'id' => (int)$set['id'],
            'club' => (int)($set['club'] ?? 0),
            'colorable' => ($set['colorable'] ?? true) !== false,
        ];
    }
    echo json_encode(['success' => true, 'data' => [
        'category' => $category,
        'categories' => array_values(array_map(static fn ($item) => (string)$item['type'], (array)$figureData['setTypes'])),
        'currentLook' => $currentLook,
        'defaultLook' => $defaultLook,
        'gender' => $gender,
        'items' => $items,
        'palette' => array_slice($palette, 0, 48),
        'offset' => $offset,
        'hasMore' => $offset + $limit < count($sets),
    ]]);
    exit;
}

if ($operation === 'achievements') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$userManager->checkSessionPlayerId() || $userSID === null) {
        http_response_code(401);
        echo json_encode(['success' => false, 'response' => 'Tu sesión ya no es válida.']);
        exit;
    }
    $statement = $pdo->prepare("SELECT a.name, a.category, a.level, a.points, a.progress_needed,
        COALESCE(ua.progress, 0) AS progress
        FROM achievements a
        LEFT JOIN users_achievements ua ON ua.user_id = :user_id AND ua.achievement_name = a.name
        ORDER BY FIELD(a.category, 'identity','explore','social','room_builder','games','music','pets','tools','events'), a.name, a.level");
    $statement->execute(['user_id' => $userSID]);
    $groups = [];
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $name = (string)$row['name'];
        $progress = (int)$row['progress'];
        $needed = (int)$row['progress_needed'];
        if (!isset($groups[$name])) $groups[$name] = ['name' => $name, 'category' => (string)$row['category'], 'level' => 0, 'nextLevel' => (int)$row['level'], 'points' => 0, 'progress' => $progress, 'needed' => $needed];
        if ($progress >= $needed) {
            $groups[$name]['level'] = max($groups[$name]['level'], (int)$row['level']);
            $groups[$name]['points'] += (int)$row['points'];
        } elseif ($groups[$name]['nextLevel'] <= $groups[$name]['level']) {
            $groups[$name]['nextLevel'] = (int)$row['level'];
            $groups[$name]['needed'] = $needed;
        }
    }
    $achievementTextsPath = dirname(__DIR__) . '/cdm.habboworld.be/assets/gamedata/ExternalTexts.json';
    $achievementTexts = is_file($achievementTextsPath) ? json_decode((string)file_get_contents($achievementTextsPath), true) : [];
    if (!is_array($achievementTexts)) $achievementTexts = [];
    foreach ($groups as &$achievement) {
        $translatedLevel = max(1, (int)($achievement['level'] ?: $achievement['nextLevel']));
        $translationKey = 'badge_name_ACH_' . $achievement['name'] . $translatedLevel;
        $fallbackKey = 'badge_name_ACH_' . $achievement['name'];
        $achievement['displayName'] = (string)($achievementTexts[$translationKey] ?? $achievementTexts[$fallbackKey] ?? $achievement['name']);
    }
    unset($achievement);
    echo json_encode(['success' => true, 'data' => ['items' => array_values($groups)]]);
    exit;
}

if ($operation !== 'session') {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Ruta móvil no encontrada.']);
    exit;
}

$authenticated = $userManager->checkSessionPlayerId();
$ready = false;
$username = null;
$profile = null;
$friends = [];
$friendGroups = [];
$friendRequests = [];
$acceptFriendRequests = true;
$acceptMessageRequests = true;

if ($authenticated && $userSID !== null) {
    $ensureMobileTables($pdo);
    $twoFactorEnabled = (int)$userManager->getHWUserColumn($userSID, '2fa_enabled') === 1;
    $twoFactorCompleted = (int)$userManager->getHWUserColumn($userSID, 'user_2fa') === 1;
    $ready = !$twoFactorEnabled || $twoFactorCompleted;
    $username = (string)$userManager->getUserColumn($userSID, 'username');
    $avatarUrl = $userManager->getHWUserColumn($userSID, 'avatar_url');
    $bannerUrl = $userManager->getHWUserColumn($userSID, 'banner_url');
    $effectStatement = $pdo->prepare('SELECT avatar_effect FROM mobile_launcher_settings WHERE user_id = :user_id');
    $effectStatement->execute(['user_id' => $userSID]);
    $avatarEffect = (int)($effectStatement->fetchColumn() ?: 0);
    $accountCreated = (int)$userManager->getUserColumn($userSID, 'account_created');
    $lastOnline = (int)$userManager->getUserColumn($userSID, 'last_online');
    $profile = [
        'accountCreated' => $accountCreated > 0 ? date('d/m/Y', $accountCreated) : '',
        'avatarUrl' => $avatarUrl ? SITE_URL . '/uploads/avatars/' . rawurlencode((string)$avatarUrl) : null,
        'bannerUrl' => $bannerUrl ? SITE_URL . '/uploads/banners/' . rawurlencode((string)$bannerUrl) : null,
        'credits' => (int)$userManager->getUserColumn($userSID, 'credits'),
        'effect' => $avatarEffect,
        'diamonds' => (int)($userManager->getUserCurrency($userSID, '5') ?? 0),
        'gamingPoints' => (int)($userManager->getUserCurrency($userSID, '101') ?? 0),
        'look' => (string)$userManager->getUserColumn($userSID, 'look'),
        'lastOnline' => $lastOnline > 0 ? date('d/m/Y H:i', $lastOnline) : 'Sin registro',
        'motto' => (string)$userManager->getUserColumn($userSID, 'motto'),
        'playTime' => $userManager->formatPlayTime($userSID),
        'respects' => (int)$userManager->getUserSettingColumn($userSID, 'respects_received'),
    ];

    $acceptFriendRequests = (int)$userManager->getUserSettingColumn($userSID, 'block_friendrequests') === 0;
    $messagePrivacy = $pdo->prepare('SELECT accept_message_requests FROM mobile_chat_privacy WHERE user_id = :user_id');
    $messagePrivacy->execute(['user_id' => $userSID]);
    $messagePrivacyValue = $messagePrivacy->fetchColumn();
    $acceptMessageRequests = $messagePrivacyValue === false || (int)$messagePrivacyValue === 1;

    $friendsStatement = $pdo->prepare("
        SELECT u.id, u.username, u.look, u.motto, u.online AS in_hotel, hw.banner_url,
            CASE WHEN u.online = '1' OR mp.heartbeat_at >= :active_since THEN 1 ELSE 0 END AS visible_online,
            COALESCE(us.block_friendrequests, 0) AS block_friendrequests,
            mf.category, mf.relation
        FROM messenger_friendships mf
        INNER JOIN users u ON u.id = mf.user_two_id
        LEFT JOIN mobile_presence mp ON mp.user_id = u.id
        LEFT JOIN users_settings us ON us.user_id = u.id
        LEFT JOIN habboworld_users hw ON hw.user_id = u.id
        WHERE mf.user_one_id = :current_user
        ORDER BY visible_online DESC, LOWER(u.username) ASC
    ");
    $friendsStatement->execute(['active_since' => time() - 20, 'current_user' => $userSID]);

    foreach ($friendsStatement->fetchAll(PDO::FETCH_ASSOC) as $friend) {
        $look = (string)$friend['look'];
        $friends[] = [
            'acceptsFriendRequests' => (int)$friend['block_friendrequests'] === 0,
            'avatarUrl' => $avatarImageUrl($look),
            'bannerUrl' => !empty($friend['banner_url']) ? SITE_URL . '/uploads/banners/' . rawurlencode((string)$friend['banner_url']) : null,
            'categoryId' => (int)$friend['category'],
            'id' => (int)$friend['id'],
            'inHotel' => (int)$friend['in_hotel'] === 1,
            'isFriend' => true,
            'motto' => (string)$friend['motto'],
            'online' => (int)$friend['visible_online'] > 0,
            'relationship' => (int)$friend['relation'],
            'username' => (string)$friend['username'],
        ];
    }

    $friendRequestsStatement = $pdo->prepare("
        SELECT r.id AS request_id, u.id, u.username, u.look, u.motto, u.online AS in_hotel,
            CASE WHEN u.online = '1' OR mp.heartbeat_at >= :active_since THEN 1 ELSE 0 END AS visible_online
        FROM messenger_friendrequests r
        INNER JOIN users u ON u.id = r.user_from_id
        LEFT JOIN mobile_presence mp ON mp.user_id = u.id
        WHERE r.user_to_id = :current_user
        ORDER BY r.id DESC
    ");
    $friendRequestsStatement->execute(['active_since' => time() - 20, 'current_user' => $userSID]);
    foreach ($friendRequestsStatement->fetchAll(PDO::FETCH_ASSOC) as $req) {
        $look = (string)$req['look'];
        $friendRequests[] = [
            'avatarUrl' => $avatarImageUrl($look),
            'id' => (int)$req['id'],
            'inHotel' => (int)$req['in_hotel'] === 1,
            'motto' => (string)$req['motto'],
            'online' => (int)$req['visible_online'] > 0,
            'requestId' => (int)$req['request_id'],
            'username' => (string)$req['username'],
        ];
    }

    $groupsStatement = $pdo->prepare('
        SELECT g.id, g.owner_id, g.name, g.badge_code, g.status, g.chat_enabled, gm_me.can_chat,
            COUNT(DISTINCT gm_all.user_id) AS member_count,
            COALESCE(MAX(msg.sent_at), 0) AS last_sent_at,
            SUBSTRING_INDEX(GROUP_CONCAT(msg.message ORDER BY msg.sent_at DESC, msg.id DESC SEPARATOR \'\\n\'), \'\\n\', 1) AS last_message,
            COUNT(DISTINCT CASE WHEN msg.sender_id <> :me_unread AND msg.sent_at > COALESCE(gr.last_read_at, 0) THEN msg.id END) AS unread_count
        FROM mobile_friend_groups g
        INNER JOIN mobile_friend_group_members gm_me ON gm_me.group_id = g.id AND gm_me.user_id = :me_member
        LEFT JOIN mobile_friend_group_members gm_all ON gm_all.group_id = g.id
        LEFT JOIN mobile_group_messages msg ON msg.group_id = g.id
        LEFT JOIN mobile_group_reads gr ON gr.group_id = g.id AND gr.user_id = :me_read
        GROUP BY g.id, g.owner_id, g.name, g.badge_code, g.status, g.chat_enabled, gm_me.can_chat, gr.last_read_at
        ORDER BY last_sent_at DESC, LOWER(g.name) ASC
    ');
    $groupsStatement->execute(['me_unread' => $userSID, 'me_member' => $userSID, 'me_read' => $userSID]);
    foreach ($groupsStatement->fetchAll(PDO::FETCH_ASSOC) as $group) {
        $friendGroups[] = [
            'canChat' => (int)$group['chat_enabled'] === 1 && (int)$group['can_chat'] === 1,
            'canManage' => (int)$group['owner_id'] === (int)$userSID,
            'chatEnabled' => (int)$group['chat_enabled'] === 1,
            'badgeCode' => (string)$group['badge_code'],
            'id' => (int)$group['id'],
            'lastMessage' => (string)($group['last_message'] ?? ''),
            'lastSentAt' => (int)$group['last_sent_at'],
            'memberCount' => (int)$group['member_count'],
            'name' => (string)$group['name'],
            'status' => (int)$group['status'],
            'unreadCount' => (int)$group['unread_count'],
        ];
    }
}

$payload = [
    'acceptFriendRequests' => $acceptFriendRequests,
    'acceptMessageRequests' => $acceptMessageRequests,
    'authenticated' => $authenticated,
    'friendGroups' => $friendGroups,
    'friendRequests' => $friendRequests,
    'friends' => $friends,
    'profile' => $profile,
    'ready' => $ready,
    'username' => $username,
];
$payloadJson = json_encode(
    $payload,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sesión móvil</title>
</head>
<body>
<script>
    (() => {
        const payload = <?= $payloadJson ?>;
        let attempts = 0;

        const send = () => {
            if (window.ReactNativeWebView?.postMessage) {
                window.ReactNativeWebView.postMessage(JSON.stringify(payload));
                return;
            }

            if (attempts++ < 20) window.setTimeout(send, 50);
        };

        send();
        window.addEventListener('pageshow', send);
    })();
</script>
<noscript><?= htmlspecialchars($payloadJson, ENT_QUOTES, 'UTF-8') ?></noscript>
</body>
</html>
