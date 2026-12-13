<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();

if ($userManager->checkSessionPlayerId()) {
    header('Location: /world');
    exit;
}

// Redireccionar al nuevo portal unificado con la pestaña de registro activa sin recargas
header('Location: /?tab=register');
exit;
