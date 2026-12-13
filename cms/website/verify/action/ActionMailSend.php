<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
require_once dirname(__DIR__, 3) . '/PHPMailer/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

$response = [];

if (!empty($_POST['email'])) {
    $email = trim($_POST['email']);

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            // Rechercher un utilisateur existant par e-mail
            $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(TRIM(mail)) = LOWER(TRIM(:mail)) OR mail IS NULL LIMIT 1");
            $stmt->execute(['mail' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && isset($user['id'])) {
                $userId = $user['id'];
                $code = $contextManager->generateRandomCode();

                // Insérer dans la table habboworld_code
                $stmtInsert = $pdo->prepare("INSERT INTO habboworld_code (user_id, user_mail, type, code, created_at, expire_at) VALUES (:user_id, :user_mail, :type, :code, :created_at, :expire_at)");
                $stmtInsert->execute([
                    'user_id'    => $userId,
                    'user_mail'  => $securityManager->sanitize($email),
                    'type'       => "mail_verified",
                    'code'       => $code,
                    'created_at' => time(),
                    'expire_at'  => strtotime('+24 hours')
                ]);

            // Préparation du message HTML
			$subject = SITE_NAME . ' - Verificación de tu correo electrónico';
            $message = '
			<!DOCTYPE html>
			<html lang="fr">
			<head>
				<meta charset="UTF-8">
				<title>Verificación de tu correo electrónico</title>
			</head>
			<body>
                <div style="max-width:600px;margin:20px auto;background:#fff;border:1px solid #ddd;border-radius:8px;text-align:center;">
                    <div style="background:#007bff;color:#fff;padding:20px;">
                        <h1 style="margin:0;font-size:22px;">Verifica tu correo electrónico</h1>
                    </div>
                    <div style="padding:20px;">
                        <p>Bonjour de la part du support Habboworld</p>
                        <p>Voici ton code de vérification :</p>
                        <div style="font-size:24px;font-weight:bold;color:#007bff;">' . $code . '</div>
                        <p>Ce code est valide pendant 24 heures.</p>
                        <p>Cordialement,<br>L’équipe ' . SITE_NAME . '</p>
                    </div>
                    <div style="font-size:12px;color:#777;text-align:center;padding:10px;background:#f1f1f1;">
                        © ' . date('Y') . ' ' . SITE_NAME . '. Tous droits réservés.
                    </div>
                </div>
			</body>
            ';

                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USERNAME;
                $mail->Password   = SMTP_PASSWORD;
                $mail->SMTPSecure = SMTP_ENCRYPTION;
                $mail->Port       = SMTP_PORT;
                $mail->CharSet    = 'UTF-8';

                $mail->setFrom(MAIL_FROM, 'Équipe ' . SITE_NAME);
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body    = $message;
                $mail->AltBody = strip_tags($message);

                $mail->send();

                $response = ['success' => true, 'response' => "Se ha enviado un código de verificación a tu correo electrónico."];
            } else {
                $response = ['success' => false, 'response' => "No hay ninguna cuenta asociada a este correo electrónico."];
            }
        } catch (Exception $e) {
            $response = ['success' => false, 'response' => "Erreur d'envoi du mail : " . $mail->ErrorInfo];
        } catch (Throwable $e) {
            $response = ['success' => false, 'response' => "Erreur serveur : " . $e->getMessage()];
        }
    } else {
        $response = ['success' => false, 'response' => "Dirección de correo electrónico no válida."];
    }
} else {
    $response = ['success' => false, 'response' => "Por favor ingresa tu correo electrónico."];
}

echo json_encode($response);
exit;