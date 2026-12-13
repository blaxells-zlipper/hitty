<?php
require_once dirname(__DIR__, 2) . '/global/global.php';
header('Content-Type: application/json');

$response = ['template' => []];

if ($userManager->checkSessionPlayerId()) {
    if (!empty($_POST['postId'])) {
        $postId = $_POST['postId'];
        $sql = "SELECT c.*, 
                    (SELECT COUNT(*) FROM habboworld_forum_comments WHERE user_id = c.user_id) AS total_comments,
                    (SELECT COUNT(*) FROM habboworld_forum_views WHERE forum_id = c.forum_id) AS total_views,
                    (SELECT MIN(id) FROM habboworld_forum_comments WHERE forum_id = c.forum_id) AS first_comment_id
                    FROM habboworld_forum_comments c
                    WHERE c.id = :id AND c.user_id = :user_id
                    ORDER BY c.created_at";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $postId,
            'user_id' => $userSID
        ]);

        $comment = $stmt->fetch();
        if ($comment) {
            $sql = "SELECT * FROM habboworld_forums WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id' => $comment['forum_id']]);
            $topic = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($topic) {
                $id = $comment['id'];
                $look = $userManager->getUserColumn($comment['user_id'], 'look');
                $username = $userManager->getUserColumn($comment['user_id'], 'username');
                $status = ($userManager->getUserColumn($comment['user_id'], 'online') > 0) ? 'On' : 'Off';
                $body = htmlspecialchars_decode($comment['body']);
                $created_at = $contextManager->time_ago($comment['created_at'], true);
                $total_comments = $comment['total_comments'];
                $total_views = $comment['total_views'];
                $views_on = ($comment['id'] == $comment['first_comment_id']) ? "<div class='forumPostViewBubble'>$total_views visitas</div>" : "";

                if ($userManager->getHWUserColumn($comment['user_id'], 'avatar_url') != "") {
                    $avatar = '<img class="AvatarImage" src="' . SITE_URL . '/uploads/avatars/' . $userManager->getHWUserColumn($comment['user_id'], 'avatar_url') . '">';
                } else {
                    $avatar = '<img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $userManager->getUserColumn($comment['user_id'], 'look') . '&amp;direction=2&amp;head_direction=2" class="AvatarFigureCustom">';
                }

                if ($userManager->getHWUserColumn($comment['user_id'], 'banner_url') != "") {
                    $banner = '<img class="BannerImage" src="' . SITE_URL . '/uploads/banners/' . $userManager->getHWUserColumn($comment['user_id'], 'banner_url') . '">';
                } else {
                    $banner = '<img src="' . SITE_URL . '/assets/img/empty.png">';
                }

                $template = '
            <div data-id="' . $id . '" data-thread="' . $topic['id'] . '"
                                class="forumPostWriteBox forumPostWriteBoxPost forumPostWriteBoxFirst ">

                                <div class="forumPostPlayerBox">

                                    <a href="/profil/' . $username . '" class="forumPostPlayerRounder">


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
                                        ' . $total_comments . ' mensajes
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
                                            ' . (($userSID == $comment['user_id'] && $comment['id'] == $comment['first_comment_id']) ? '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonClose">Cerrar tema</div><a href="/forum/new/' . $topic['id'] . '">
                                                    <div class="forumPostWriteBubbleButton">Editar</div>
                                                </a>' : '') . '
                                                ' . (($userSID == $comment['user_id'] && $comment['id'] != $comment['first_comment_id']) ? '<div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonEdit">Editar</div>' : '') . '
                                                <div class="forumPostWriteBubbleButton forumPostWriteBubbleButtonDelete">Eliminar</div>
                                            </div>' : '') . '
                                        </div>
                                    </div>

                                    <div class="forumPostReaction">
                                        <div style="margin-left: auto;"></div>
                                        ' . (($comment['edit_at'] != "" && $comment['id'] == $comment['first_comment_id']) ? '
                                        <div class="forumPostEditBubble">Editado por ' . $userManager->getUserColumn($comment['user_id_edit'], 'username') . ' ' . strtolower($contextManager->time_ago($topic['edit_at'], true)) . '</div>
                                        ' : '') . '
                                        <div class="forumPostReactionBubble">
                                            <div class="forumPostReactionIcon forumPostReactionIcon1"
                                                style=""
                                                data-type-reaction="1"
                                                data-post-id="' . $id . '">
                                            </div>
                                            <button class="reactionCount type1Count">
                                                ' . $userManager->getUserReact($id, '1', 'forum') . ' </button>
                                            <div class="forumPostReactionIcon forumPostReactionIcon2"
                                                style=""
                                                data-type-reaction="2"
                                                data-post-id="' . $id . '">
                                            </div>
                                            <button class="reactionCount type2Count">
                                                ' . $userManager->getUserReact($id, '2', 'forum') . ' </button>
                                            <div class="forumPostReactionIcon forumPostReactionIcon3"
                                                style=""
                                                data-type-reaction="3"
                                                data-post-id="' . $id . '">
                                            </div>
                                            <button class="reactionCount type3Count">
                                                ' . $userManager->getUserReact($id, '3', 'forum') . ' </button>
                                            <div class="forumPostReactionIcon forumPostReactionIcon4"
                                                style=""
                                                data-type-reaction="4"
                                                data-post-id="' . $id . '">
                                            </div>
                                            <button class="reactionCount type4Count">
                                                ' . $userManager->getUserReact($id, '4', 'forum') . ' </button>
                                        </div>

                                        ' . $views_on . '
                                    </div>
                                </div>
                            </div>
        ';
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
