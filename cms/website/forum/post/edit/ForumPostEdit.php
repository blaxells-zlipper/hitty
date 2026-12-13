<?php
require_once dirname(__DIR__, 4) . '/website/global/global.php';

$comments = false;

if ($userManager->checkUserAccess()) {
    if (!empty($_GET['id'])) {
        $id = $_GET['id'];
        $sql = "SELECT * FROM habboworld_forum_comments WHERE id = :id AND user_id = :user_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'user_id' => $userSID
        ]);
        $comments = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($comments) {
            $escapedContent = $comments['body'];
            $escapedContent = json_encode($escapedContent);
        }
    }
}
?>
<?php if ($comments) : ?>
    <div class="forumPostEdit">
        <div class="forumPostEditTextArea">
            <link rel="stylesheet" type="text/css" href="<?= ContextManager::fileTime('/modules/editor/module-editor.css'); ?>">
            <div class="mytextarea">
                <div id="editorEdit"></div>
                <input type="file" id="file-uploadeditorEdit" style="display:none;"
                    accept="video/mp4, image/jpeg, image/gif, image/png">
            </div>
            <script>
        (function() {
            if (window.HittyEditor) {
                let content = <?= $escapedContent; ?>;
                new HittyEditor("#editorEdit", { initialContent: content });
            }
        })();
    </script>

        </div>
        <div style="display: flex;">
            <div class="forumPostEditValidBtn">
                Guardar cambios
            </div>
        </div>
    </div>
    <script>
        (function() {
            if (window.HittyEditor) {
                let content = <?= $escapedContent; ?>;
                new HittyEditor("#editorEdit", { initialContent: content });
            }
        })();
    </script>
<?php endif; ?>