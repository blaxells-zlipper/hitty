<?php
// Retire the old CMS pages even when a saved link opens the PHP file directly.
// Match the entry script, so account/security APIs in subdirectories keep working.
$hittyEntryFile = realpath(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['file'] ?? '') ?: '';
$hittyRetiredPages = ['home.php', 'hotel.php', 'news.php', 'forum.php', 'profil.php',
    'prestige.php', 'team.php', 'organisations.php', 'pics.php', 'center.php', 'settings.php'];
if (dirname($hittyEntryFile) === dirname(__DIR__, 2)
    && in_array(strtolower(basename($hittyEntryFile)), $hittyRetiredPages, true)) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Location: /world', true, 302);
    exit;
}
unset($hittyEntryFile, $hittyRetiredPages);

function hittyRequestScheme(): string
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return 'https';
    }

    if (getenv('HITTY_TRUST_PROXY') === '1') {
        $forwardedProto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
        if (in_array($forwardedProto, ['http', 'https'], true)) {
            return $forwardedProto;
        }
    }

    return 'http';
}

function hittyRequestHostHeader(): string
{
    $host = trim($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080');
    $validHost = '/^(?:\[[0-9a-fA-F:.]+\]|[a-zA-Z0-9.-]+)(?::\d{1,5})?$/D';

    return preg_match($validHost, $host) === 1 ? $host : '127.0.0.1:8080';
}

function hittyRequestHostname(): string
{
    $host = hittyRequestHostHeader();
    if (str_starts_with($host, '[')) {
        return substr($host, 0, strpos($host, ']') + 1);
    }

    return preg_replace('/:\d+$/', '', $host) ?: '127.0.0.1';
}

function hittyEnvironmentUrl(string $environmentName, string $fallback): string
{
    $configured = trim((string)getenv($environmentName));
    if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL)) {
        return rtrim($configured, '/');
    }

    return rtrim($fallback, '/');
}

$hittyScheme = hittyRequestScheme();
$hittyHostname = hittyRequestHostname();
$hittyRequestOrigin = $hittyScheme . '://' . hittyRequestHostHeader();

// Informations sur le site
define('SITE_NAME', 'Hitty');
define('SITE_URL', hittyEnvironmentUrl('HITTY_SITE_URL', $hittyRequestOrigin));

// Répertoires et services. En local se derivan del host de la petición para
// que Android, iOS y otros equipos de la LAN no reciban URLs 127.0.0.1.
define('PATH', realpath(dirname(__FILE__, 3)));
define('APP_PATH', SITE_URL . '/app');
define('ASSETS_PATH', SITE_URL . '/assets');
define('MODULES_PATH', SITE_URL . '/modules');
define('WEBSITE_PATH', SITE_URL . '/website');
define('NITRO_URL', hittyEnvironmentUrl('HITTY_NITRO_URL', $hittyScheme . '://' . $hittyHostname . ':8081'));
define('CDM_URL', hittyEnvironmentUrl('HITTY_CDM_URL', $hittyScheme . '://' . $hittyHostname . ':8082'));

// Configuration des mails
define('SMTP_HOST', 'HÔTE MAIL');
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', 'tls');
define('SMTP_USERNAME', 'contact.support@hitty.ovh');
define('SMTP_PASSWORD', 'MOT DE PASSE MAIL');
define('MAIL_FROM', 'contact.support@hitty.ovh');

// Autres configurations spécifiques
define('GOOGLE_VERIFICATION', 'CLE GOOGLE');
define('CLOUDFLARE_CAPTCHA_PUBLIC', 'CLE PUBLIQUE CLOUDFLARE');
define('CLOUDFLARE_CAPTCHA_SECRET', 'CLE SECRETE CLOUDFLARE');

// Réseaux sociaux
define('TWITTER', 'hitty');
define('FACEBOOK', 'hitty');

// Monnaies par défaut
define('CURRENCY_DIAMONDS', '0');
define('CURRENCY_DUCKETS', '1500');
define('CURRENCY_CITYCASHS', '0');
define('CURRENCY_GAMEPOINTS', '0');
define('CURRENCY_NFTPOINTS', '0');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Europe/Paris');

// Récupération des srces importantes
require_once PATH . '/app/src/Database.php';
require_once PATH . '/app/src/SecurityManager.php';
require_once PATH . '/app/src/UserManager.php';
require_once PATH . '/app/src/ContextManager.php';
require_once PATH . '/app/src/CenterManager.php';

$database = new Database();
$pdo = $database->getConnection();

$securityManager = new SecurityManager($pdo);
$userManager = new UserManager($pdo, $securityManager);
$contextManager = new ContextManager();
$centerManager = new CenterManager($pdo, $securityManager);

// Récupération de la session du joueur connecté
$hittyRequestPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$isLightweightMobileRequest = str_starts_with($hittyRequestPath, '/mobile/')
    || str_starts_with($hittyRequestPath, '/world/')
    || $hittyRequestPath === '/snowstorm-api.php';

if (
    isset($_COOKIE['session_player_id'])
    && is_numeric($_COOKIE['session_player_id'])
    && $userManager->checkSessionPlayerId()
) {
    $userSID = (int)$_COOKIE['session_player_id'];

    // Los puentes móviles solo necesitan validar la sesión y leer datos. Evitamos
    // recalcular el patrimonio completo en cada apertura de la app.
    if (!$isLightweightMobileRequest) {
    $typeHeritage = 720;
    $checkStmt = $pdo->prepare("
        SELECT 1 FROM users_currency 
        WHERE user_id = :user_id AND type = :type 
        LIMIT 1
    ");
    $checkStmt->execute([
        ':user_id' => $userSID,
        ':type' => $typeHeritage
    ]);

    if ($checkStmt->fetchColumn() === false) {
        $insertStmt = $pdo->prepare("
            INSERT INTO users_currency (user_id, type, amount) 
            VALUES (:user_id, :type, 0)
        ");
        $insertStmt->execute([
            ':user_id' => $userSID,
            ':type' => $typeHeritage
        ]);
    }

    $diamonds  = (int)($userManager->getUserCurrency($userSID, 5) ?? 0);
    $heritage  = (int)($centerManager->calculateTotalWealth($userSID) ?? 0);
    $rares     = (int)($centerManager->getUserRareClassicWealth($userSID) ?? 0);
    $badges    = (int)($centerManager->getUserBadgeWealth($userSID) ?? 0);

    $centerManager->addUserWealthIfNotExists(
        $userSID,
        $diamonds,
        $heritage,
        $rares,
        $badges
    );
    }
} else {
    $userSID = null;
}
