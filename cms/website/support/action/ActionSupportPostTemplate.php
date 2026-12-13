<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = ['template' => []];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['postId'])) {
        $postId = $_POST['postId'];
        $sql = "SELECT c.*, 
                    (SELECT COUNT(*) FROM habboworld_support_comments WHERE user_id = c.user_id) AS total_comments,
                    (SELECT MIN(id) FROM habboworld_support_comments WHERE support_id = c.support_id) AS first_comment_id
                    FROM habboworld_support_comments c
                    WHERE c.id = :id AND c.user_id = :user_id
                    ORDER BY c.created_at";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $postId,
            'user_id' => $userSID
        ]);

        $comment = $stmt->fetch();
        if ($comment) {
            $sql = "SELECT * FROM habboworld_supports WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $comment['support_id']]);
            $topic = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($topic) {
                $id = $comment['id'];
                $look = $userManager->getUserColumn($comment['user_id'], 'look');
                $username = $userManager->getUserColumn($comment['user_id'], 'username');
                $status = ($userManager->getUserColumn($comment['user_id'], 'online') > 0) ? 'On' : 'Off';
                $body = htmlspecialchars_decode($comment['body']);
                $created_at = $contextManager->time_ago($comment['created_at'], true);
                $total_comments = $comment['total_comments'];
                $accountCreated = date('d-m-Y', $userManager->getUserColumn($comment['user_id'], 'account_created'));
                $sentDate = date('d-m-Y H:i', is_numeric($comment['created_at']) ? (int)$comment['created_at'] : strtotime($comment['created_at']));
                $mobileAvatar = '<img class="mobileTicketAvatar" alt="Avatar" src="/mobile/avatar-image?head=2&amp;look=' . rawurlencode($look) . '">';
                $accountLastLogged = strtolower($contextManager->time_ago($userManager->getUserColumn($userSID, 'last_online'), true));

                $banner = '<img class="BannerImage" src="' . SITE_URL . '/uploads/banners/' . $userManager->getHWUserColumn($comment['user_id'], 'banner_url') . '">' ?: '<img src="' . SITE_URL . '/assets/img/empty.png">';
                $avatar = '<img class="AvatarImage" src="' . SITE_URL . '/uploads/avatars/' . $userManager->getHWUserColumn($comment['user_id'], 'avatar_url') . '">' ?: '<img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $userManager->getUserColumn($comment['user_id'], 'look') . '&amp;direction=2&amp;head_direction=2" class="AvatarFigureCustom">';

                $template = '
            <div data-id="' . $id . '" data-thread="' . $topic['id'] . '"
                                class="forumPostWriteBox forumPostWriteBoxPost forumPostWriteBoxFirst ">

                                <div class="forumPostPlayerBox">

                                    <a href="/profil/' . $username . '" class="forumPostPlayerRounder">
                                        ' . $mobileAvatar . '


                                        <div class="forumPostPlayerRounderCadre">
                                            <div class="profilInfos">
                                                <div style="height: 46px;width: 46px;" class="forumPostprofilAvatar">
                                                    ' . $avatar . '
                                                </div>
                                                <div class="forumPlayer' . $status . 'lineOnPost"></div>
                                                <div class="profilCoverBox forumPostPlayerProfil">
                                                    <div class="profilCover">
                                                        <div class="profilCoverContainer">
                                                            ' . $banner . '
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="profilUserBox">
                                                    <div class="profilUserBoxUsername">' . $username . '</div>
                                                </div>
                                            </div>
                                        </div>
                                    </a>

                                    <div class="forumPostMessageBox">
                                        Registrado el ' . $accountCreated . '
                                    </div>
                                    <div class="mobileTicketSentDate">Enviado el ' . $sentDate . '</div>

                                    <div class="forumPostMessageBox">
                                        Última conexión ' . $accountLastLogged . '
                                    </div>
                                </div>

                                <div class="forumPostContainer"
                                    style=" width: 100% ">

                                    <div class="forumPostTimeBox">
                                        <div class="forumPostTimeIcon"></div>
                                        ' . $created_at . '
                                    </div>

                                    <div class="forumPostWriteBubble webHtmlThread">
                                        <div class="forumPostWriteBubbleText">
                                            ' . $body . '
                                            ' . ($userSID == $comment['user_id'] ? '
                                            <div class="forumPostWriteBubbleButtons">
                                            ' . (($userSID == $comment['user_id'] && $comment['id'] == $comment['first_comment_id']) ? '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonClose">Cerrar ticket</div><a href="/support/new/' . $topic['id'] . '">
                                                    <div class="forumPostWriteBubbleButton">Editar</div>
                                                </a>' : '') . '
                                                ' . (($userSID == $comment['user_id'] && $comment['id'] != $comment['first_comment_id']) ? '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonEdit">Editar</div>' : '') . '
                                                <div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonDelete">Eliminar</div>
                                            </div>' : '') . '
                                        </div>
                                    </div>

                                     <div class="forumPostReaction">
                                        <div style="margin-left: auto; padding: 20px;"></div>
                                        ' . (($comment['edit_at'] != "") ? '
                                        <div class="forumPostEditBubble">Editado por ' . $userManager->getUserColumn($comment['user_id_edit'], 'username') . ' ' . strtolower($contextManager->time_ago($comment['edit_at'], true)) . '</div>
                                        ' : '') . '
                                </div>
                            </div>
                            </div>';
                $response = [
                    'template' => $template,
                ];
            } else {
                $response = ['template' => []];
            }
        } else {
            $response = ['template' => []];
        }
    } else {
        $response = ['template' => []];
    }
} else {
    $response = ['template' => []];
}

echo json_encode($response);
exit;
