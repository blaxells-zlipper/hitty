<?php
require_once dirname(__DIR__, 2) . '/global/global.php';

// Autoload Composer
require_once dirname(__DIR__, 3) . '/PHPMailer/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

$response = [];

if (!$userManager->checkSessionPlayerId()) {
    if (!empty($_POST['step']) && !empty($_POST['email'])) {
        $step = $_POST['step'];
        $email = $_POST['email'];
        if ($step == 1) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $sql = "SELECT * FROM users WHERE mail = :mail AND mail_verified = :mail_verified";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['mail' => $email, 'mail_verified' => "1"]);
                $mailData = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($mailData) {
                    $code = $contextManager->generateRandomCode();
                    $stmt2 = $pdo->prepare("INSERT INTO habboworld_code (user_id, user_mail, type, code, created_at, expire_at) VALUES (:user_id, :user_mail, :type, :code, :created_at, :expire_at)");
                    $stmt2->execute([
                        'user_id'    => $mailData['id'],
                        'user_mail'  => $securityManager->sanitize($email),
                        'type'       => "forgot_password",
                        'code'       => $code,
                        'created_at' => time(),
                        'expire_at'  => strtotime('+12 hours')
                    ]);

                    // Email HTML content
                    $message = '
					<!DOCTYPE html>
					<html lang="fr">
					<head>
						<meta charset="UTF-8">
						<title>Cambiar mi contraseña</title>
					</head>
					<body>
                        <div style="max-width:600px;margin:20px auto;background:#fff;border:1px solid #ddd;border-radius:8px;text-align:center;">
                            <div style="background:#007bff;color:#fff;padding:20px;">
                                <h1 style="margin:0;font-size:22px;">Cambiar mi contraseña</h1>
                            </div>
                            <div style="padding:20px;">
                                <p>Bonjour de la part du support Habboworld</p>
                                <p>Voici ton code de validation :</p>
                                <div style="font-size:24px;font-weight:bold;color:#007bff;">' . $code . '</div>
                                <p>Ce code est valable 12h. Si tu n\'as pas demandé cela, ignore ce mail.</p>
                                <p>Cordialement,<br>L’équipe ' . SITE_NAME . '</p>
                            </div>
                            <div style="font-size:12px;color:#777;text-align:center;padding:10px;background:#f1f1f1;">
                                © ' . date('Y') . ' ' . SITE_NAME . '. Tous droits réservés.
                            </div>
                        </div>
					</body>
                    ';

                    $subject = SITE_NAME . ' - Cambiar mi contraseña';

                    // PHPMailer send
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host       = SMTP_HOST;
                        $mail->SMTPAuth   = true;
                        $mail->Username   = SMTP_USERNAME;
                        $mail->Password   = SMTP_PASSWORD;
                        $mail->SMTPSecure = SMTP_ENCRYPTION;
                        $mail->Port       = SMTP_PORT;
						
						// Encodage UTF-8 pour les accents
						$mail->CharSet = 'UTF-8';

                        $mail->setFrom(MAIL_FROM, 'Support ' . SITE_NAME);
                        $mail->addAddress($email);
                        $mail->isHTML(true);
                        $mail->Subject = $subject;
                        $mail->Body    = $message;
                        $mail->AltBody = strip_tags($message);

                        $mail->send();
                        $response = ['success' => true, 'message' => "Se ha enviado un código a tu correo electrónico."];
                    } catch (Exception $e) {
                        $response = ['success' => false, 'message' => "Error al enviar el correo electrónico: " . $mail->ErrorInfo];
                    }

                } else {
                    $response = ['success' => false, 'message' => "Esta cuenta no existe o no fue encontrada."];
                }
            } else {
                $response = ['success' => false, 'message' => "Esta dirección de correo electrónico no es válida."];
            }
        }
    } else {
        $response = ['success' => false, 'message' => "Por favor completa todos los campos requeridos."];
    }
} else {
    $response = ['success' => false, 'message' => "Ya has iniciado sesión."];
}

echo json_encode($response);
exit;
