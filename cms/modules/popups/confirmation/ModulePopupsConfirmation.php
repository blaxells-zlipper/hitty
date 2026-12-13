<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';

if (isset($_GET['text']) && !empty($_GET['text'])) {
    $text = $_GET['text'];
    echo '<link rel="stylesheet" type="text/css"
      href="' . SITE_URL . '/modules/popups/confirmation/module-popups-confirmation.css">

        <div class="moduleCenterPopUp">
            <div class="moduleCenterPopUpText">' . $securityManager->sanitize($text) . '</div>
            <div class="moduleCenterPopUpButtons">
                <div class="moduleCenterPopUpButton moduleCenterPopUpButtonsApprove">Confirmer</div>
                <div class="moduleCenterPopUpButton moduleCenterPopUpButtonsDeny">Cancelar</div>
            </div>
        </div>';
    exit;
}
