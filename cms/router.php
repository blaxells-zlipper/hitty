<?php
$rawUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($rawUri, PHP_URL_PATH);
$queryString = parse_url($rawUri, PHP_URL_QUERY);

if (!empty($queryString)) {
    parse_str($queryString, $queryArray);
    $_GET = array_merge($_GET, $queryArray);
}

$file = __DIR__ . $path;

// Standalone hotel game for the local development listener as well.
if ($path === '/hotel' || str_starts_with($path, '/hotel/')) {
    require dirname(__DIR__, 2) . '/hotel-game/router.php';
    return true;
}

// Serve physical static files
if ($path !== '/' && is_file($file)) {
    return false;
}

if ($path === '/' || $path === '') {
    require __DIR__ . '/index.php';
    return true;
}

$trimmedPath = trim($path, '/');
$segments = explode('/', $trimmedPath);
$first = $segments[0] ?? '';

// Mobile app bridge
if ($first === 'mobile') {
    require __DIR__ . '/mobile.php';
    return true;
}

// Direct PHP file match
if (is_file(__DIR__ . '/' . $trimmedPath . '.php')) {
    require __DIR__ . '/' . $trimmedPath . '.php';
    return true;
}

// Forum routing
if ($first === 'forum') {
    $second = $segments[1] ?? null;
    $third = $segments[2] ?? null;
    $fourth = $segments[3] ?? null;

    if ($second === 'new') {
        $_GET['type'] = 'new';
        if ($third !== null && is_numeric($third)) {
            $_GET['editid'] = (int)$third;
        }
    } elseif ($second === 'drafts') {
        $_GET['type'] = 'drafts';
        if ($third !== null && is_numeric($third)) {
            $_GET['page'] = (int)$third;
        }
    } elseif ($second === 'my') {
        $_GET['type'] = 'my';
        if ($third !== null && is_numeric($third)) {
            $_GET['page'] = (int)$third;
        }
    } elseif ($second === 'settings') {
        $_GET['type'] = 'settings';
    } elseif ($second === 'categorie') {
        if ($third !== null && is_numeric($third)) {
            $_GET['categorie'] = (int)$third;
        }
        if ($fourth !== null && is_numeric($fourth)) {
            $_GET['page'] = (int)$fourth;
        }
    } elseif ($second !== null) {
        if (preg_match('/^(\d+)/', $second, $m)) {
            $_GET['forumid'] = (int)$m[1];
            if ($third !== null && is_numeric($third)) {
                $_GET['page'] = (int)$third;
            }
        }
    }

    require __DIR__ . '/forum.php';
    return true;
}

// Support routing
if ($first === 'support') {
    $second = $segments[1] ?? null;
    $third = $segments[2] ?? null;
    $fourth = $segments[3] ?? null;

    if ($second === 'new') {
        $_GET['type'] = 'new';
        if ($third !== null && is_numeric($third)) {
            $_GET['editid'] = (int)$third;
        }
    } elseif ($second === 'my') {
        $_GET['type'] = 'my';
        if ($third !== null && is_numeric($third)) {
            $_GET['page'] = (int)$third;
        }
    } elseif ($second === 'categorie') {
        if ($third !== null && is_numeric($third)) {
            $_GET['categorie'] = (int)$third;
        }
        if ($fourth !== null && is_numeric($fourth)) {
            $_GET['page'] = (int)$fourth;
        }
    } elseif ($second !== null) {
        if (preg_match('/^(\d+)/', $second, $m)) {
            $_GET['supportid'] = (int)$m[1];
            if ($third !== null && is_numeric($third)) {
                $_GET['page'] = (int)$third;
            }
        }
    }

    require __DIR__ . '/support.php';
    return true;
}

// News routing
if ($first === 'news') {
    $second = $segments[1] ?? null;
    if ($second !== null && preg_match('/^(\d+)/', $second, $m)) {
        $_GET['newsId'] = (int)$m[1];
    }
    require __DIR__ . '/news.php';
    return true;
}

// Profile routing
if ($first === 'profil') {
    $second = $segments[1] ?? null;
    if ($second !== null) {
        $_GET['username'] = urldecode($second);
    }
    require __DIR__ . '/profil.php';
    return true;
}

// Center routing
if ($first === 'center') {
    $second = $segments[1] ?? null;
    $third = $segments[2] ?? null;
    if ($second !== null) {
        $_GET['type'] = $second;
    }
    if ($third !== null) {
        $_GET['payment'] = $third;
    }
    require __DIR__ . '/center.php';
    return true;
}

// Ban routing
if ($first === 'ban') {
    $second = $segments[1] ?? null;
    if ($second !== null) {
        $_GET['banid'] = $second;
    }
    require __DIR__ . '/ban.php';
    return true;
}

// Fallback search
$tempSegments = $segments;
while ($tempSegments) {
    $candidate = __DIR__ . '/' . implode('/', $tempSegments) . '.php';
    if (is_file($candidate)) {
        require $candidate;
        return true;
    }
    array_pop($tempSegments);
}

http_response_code(404);
require __DIR__ . '/404.php';
return true;
