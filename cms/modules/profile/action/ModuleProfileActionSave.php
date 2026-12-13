<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
header('Content-Type: application/json');

$response = [
    'error' => false,
    'response' => 'Los cambios se han guardado con éxito.'
];

if ($userManager->checkSessionPlayerId()) {
    $targetPlayerId = !empty($_POST['playerId']) ? (int)$_POST['playerId'] : (int)$userSID;
    if ($targetPlayerId !== (int)$userSID && $userManager->getUserColumn($userSID, 'rank') < 7) {
        echo json_encode(['error' => true, 'response' => 'No tienes permiso para modificar este perfil.']);
        exit;
    }

    $uploadDirBanners = dirname(__DIR__, 3) . '/uploads/banners/';
    $uploadDirAvatars = dirname(__DIR__, 3) . '/uploads/avatars/';
    if (!is_dir($uploadDirBanners)) {
        mkdir($uploadDirBanners, 0777, true);
    }
    if (!is_dir($uploadDirAvatars)) {
        mkdir($uploadDirAvatars, 0777, true);
    }

    $messages = [];

    // Delete Banner
    if (!empty($_POST['deletedBanner']) && ($_POST['deletedBanner'] === 'true' || $_POST['deletedBanner'] === '1' || $_POST['deletedBanner'] === true)) {
        $oldBanner = $userManager->getHWUserColumn($targetPlayerId, 'banner_url');
        if (!empty($oldBanner) && is_file($uploadDirBanners . $oldBanner)) {
            @unlink($uploadDirBanners . $oldBanner);
        }
        $stmt = $pdo->prepare("UPDATE habboworld_users SET banner_url = '' WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $targetPlayerId]);
        $messages[] = "La portada ha sido eliminada.";
    }

    // Delete Avatar
    if (!empty($_POST['deletedAvatar']) && ($_POST['deletedAvatar'] === 'true' || $_POST['deletedAvatar'] === '1' || $_POST['deletedAvatar'] === true)) {
        $oldAvatar = $userManager->getHWUserColumn($targetPlayerId, 'avatar_url');
        if (!empty($oldAvatar) && is_file($uploadDirAvatars . $oldAvatar)) {
            @unlink($uploadDirAvatars . $oldAvatar);
        }
        $stmt = $pdo->prepare("UPDATE habboworld_users SET avatar_url = '' WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $targetPlayerId]);
        $messages[] = "El avatar ha sido eliminado.";
    }

    // Upload New Banner
    if (isset($_FILES['banner']) && is_array($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK && $_FILES['banner']['size'] > 0) {
        if ($_FILES['banner']['size'] > 2097152) {
            $response['error'] = true;
            $response['response'] = "La portada supera el tamaño máximo permitido de 2 MB.";
            echo json_encode($response);
            exit;
        }

        $fileName = basename($_FILES['banner']['name']);
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $validExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($fileExtension, $validExtensions)) {
            $response['error'] = true;
            $response['response'] = "Formato de portada no válido. Usa JPG, PNG, GIF o WEBP.";
            echo json_encode($response);
            exit;
        }

        $newFileName = uniqid('banner_', true) . '.' . $fileExtension;
        $filePath = $uploadDirBanners . $newFileName;
        if (move_uploaded_file($_FILES['banner']['tmp_name'], $filePath)) {
            $oldBanner = $userManager->getHWUserColumn($targetPlayerId, 'banner_url');
            if (!empty($oldBanner) && is_file($uploadDirBanners . $oldBanner)) {
                @unlink($uploadDirBanners . $oldBanner);
            }

            $sql = "UPDATE habboworld_users SET banner_url = :banner_url WHERE user_id = :user_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['banner_url' => $newFileName, 'user_id' => $targetPlayerId]);
            $messages[] = "La portada se ha actualizado correctamente.";
        } else {
            $response['error'] = true;
            $response['response'] = "Ocurrió un error al subir la portada.";
            echo json_encode($response);
            exit;
        }
    }

    // Upload New Avatar
    if (isset($_FILES['avatar']) && is_array($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK && $_FILES['avatar']['size'] > 0) {
        if ($_FILES['avatar']['size'] > 2097152) {
            $response['error'] = true;
            $response['response'] = "El avatar supera el tamaño máximo permitido de 2 MB.";
            echo json_encode($response);
            exit;
        }

        $fileName = basename($_FILES['avatar']['name']);
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $validExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($fileExtension, $validExtensions)) {
            $response['error'] = true;
            $response['response'] = "Formato de avatar no válido. Usa JPG, PNG, GIF o WEBP.";
            echo json_encode($response);
            exit;
        }

        $newFileName = uniqid('avatar_', true) . '.' . $fileExtension;
        $filePath = $uploadDirAvatars . $newFileName;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $filePath)) {
            $oldAvatar = $userManager->getHWUserColumn($targetPlayerId, 'avatar_url');
            if (!empty($oldAvatar) && is_file($uploadDirAvatars . $oldAvatar)) {
                @unlink($uploadDirAvatars . $oldAvatar);
            }

            $sql = "UPDATE habboworld_users SET avatar_url = :avatar_url WHERE user_id = :user_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['avatar_url' => $newFileName, 'user_id' => $targetPlayerId]);
            $messages[] = "El avatar se ha actualizado correctamente.";
        } else {
            $response['error'] = true;
            $response['response'] = "Ocurrió un error al subir el avatar.";
            echo json_encode($response);
            exit;
        }
    }

    if (!empty($messages)) {
        $response['response'] = implode(' ', $messages);
    }
} else {
    $response['error'] = true;
    $response['response'] = "Debes iniciar sesión para realizar esta acción.";
}

echo json_encode($response);
exit;