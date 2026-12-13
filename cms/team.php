<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();
$teams = [];
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="robots" content="index,follow,all" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="turbolinks-cache-control" content="no-cache">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="apple-mobile-web-app-title" content="<?= SITE_NAME; ?>">
    <meta name="application-name" content="<?= SITE_NAME; ?>">
    <link rel="canonical" href="<?= SITE_URL; ?>/" hreflang="fr-FR" />
    <meta name="Geography" content="France" />
    <meta name="country" content="France" />
    <meta hreflang="FR" name="Language" content="French" />
    <link rel="dns-prefetch" href="<?= SITE_URL; ?>/" />
    <meta name="Habbo" content="Habbo" />
    <meta name="<?= SITE_NAME; ?>" content="<?= SITE_NAME; ?>" />
    <meta name="identifier-url" content="<?= SITE_URL; ?>/" />
    <meta name="category" content="Habbo">
    <meta name="Author" content="Mirlyn" />
    <meta name="Copyright" content="<?= SITE_NAME; ?>" />
    <meta name="google-site-verification" content="<?= GOOGLE_VERIFICATION; ?>" />
    <title><?= SITE_NAME; ?> - Équipe</title>
    <meta name="description" content="<?= SITE_NAME; ?> est un jeu en ligne Habbo totalement gratuit où tu pourras rencontrer de nouvelles personnes et te faire de nouveaux amis comme sur Habbo.">
    <meta name="keywords" content="<?= SITE_NAME; ?>, Habbo, Habbocity, Habboz, Habbix, Wibbo, rétro habbo, habbo rétro, jeu comme habbo">
    <meta property="og:title" content="<?= SITE_NAME; ?> - Nouveau monde Habbo | Le sublime jeu Habbo">
    <meta property="og:description" content="<?= SITE_NAME; ?> est un jeu en ligne Habbo totalement gratuit où tu pourras rencontrer de nouvelles personnes et te faire de nouveaux amis comme sur Habbo.">
    <meta property="og:site_name" content="<?= SITE_NAME; ?>">
    <meta property="og:image" content="<?= ASSETS_PATH; ?>/img/logohwmetakey.png">
    <meta name="twitter:card" content="<?= SITE_NAME; ?>">
    <meta name="twitter:site" content="@<?= TWITTER; ?>">
    <script type="application/ld+json">
        {
            "@context": "http://schema.org",
            "@type": "Organization",
            "name": "<?= SITE_NAME; ?>",
            "url": "<?= SITE_URL; ?>",
            "logo": "<?= ASSETS_PATH; ?>/img/logohwmetakey.png",
            "sameAs": [
                "https://www.facebook.com/<?= FACEBOOK; ?>/",
                "https://x.com/<?= TWITTER; ?>"
            ],
            "aggregateRating": {
                "@type": "AggregateRating",
                "ratingValue": "4.8",
                "reviewCount": "720"
            },
            "review": {
                "@type": "Review",
                "reviewRating": {
                    "@type": "Rating",
                    "ratingValue": "4.8"
                },
                "author": {
                    "@type": "Person",
                    "name": "Manon"
                },
                "datePublished": "2024-11-08",
                "reviewBody": "J'adore <?= SITE_NAME; ?> ! La communauté de ce jeu Habbo est superbe et le site est remarquable. Inscris-toi dès maintenant sur <?= SITE_URL; ?>/register"
            }
        }
    </script>

    <link rel="icon" type="image/x-icon" href="https://www.habboworld.be/favicon.ico">

    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/style/style.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/style/theme.css'); ?>">

    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/website.css'); ?>">


    <link rel="stylesheet" href="<?= ContextManager::fileTime('/website/global/header/header.css'); ?>">


    <!-- Load modules -->
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/modules/modules.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/modules/center/modules-center.css'); ?>">

    <!-- Load assets -->
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/tabs/comp-tabs.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/loader/comp-loader.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/popup/comp-popup.css'); ?>">
    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/notification/comp-notification.css'); ?>">


    <link rel="stylesheet" href="<?= ContextManager::fileTime('/assets/comp/editor/hitty-editor.css'); ?>">
    <script src="<?= ContextManager::fileTime('/assets/comp/editor/hitty-editor.js'); ?>" type="text/javascript"></script>
    <script src="<?= ContextManager::fileTime('/assets/js/jquery.js'); ?>" type="text/javascript"></script>
    <script type="module" src="<?= ContextManager::fileTime('/website/website.js'); ?>" crossorigin="anonymous"></script>
</head>

<body class="webBody">
    <?php require_once __DIR__ . '/website/global/header/header.php'; ?>
    <div class="webContainer">
        <div class="floater">
            <div class="left leftNoBorder">
                <div data-id="1" data-color="#FF5942" class="teamLeftStaffBox teamLeftStaffBoxRed">
                    <div class="teamLeftStaffBoxLeft">
                        <div class="teamLeftStaffBoxIcon teamLeftStaffBoxManageIcon"></div>
                    </div>
                    <div class="teamLeftStaffBoxRight">
                        <span class="teamLeftStaffBoxText">Gestion et Communication</span>
                    </div>
                </div>
                <div data-id="2" data-color="#00D264" class="teamLeftStaffBox teamLeftStaffBoxGreen">
                    <div class="teamLeftStaffBoxLeft">
                        <div class="teamLeftStaffBoxIcon teamLeftStaffBoxSecurityIcon"></div>
                    </div>
                    <div class="teamLeftStaffBoxRight">
                        <span class="teamLeftStaffBoxText">Sécurité et Assistance</span>
                    </div>
                </div>
                <div data-id="3" data-color="#FFA334" class="teamLeftStaffBox teamLeftStaffBoxOrange">
                    <div class="teamLeftStaffBoxLeft">
                        <div class="teamLeftStaffBoxIcon teamLeftStaffBoxEventIcon"></div>
                    </div>
                    <div class="teamLeftStaffBoxRight">
                        <span class="teamLeftStaffBoxText">Animation et Événementiel</span>
                    </div>
                </div>
                <div data-id="4" data-color="#6D95F3" class="teamLeftStaffBox teamLeftStaffBoxBlue">
                    <div class="teamLeftStaffBoxLeft">
                        <div class="teamLeftStaffBoxIcon teamLeftStaffBoxDevIcon"></div>
                    </div>
                    <div class="teamLeftStaffBoxRight">
                        <span class="teamLeftStaffBoxText">Création et Développement</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="center centerLarge">
            <div id="category-1" class="teamRightCategory">
                <?php
                $sql = "SELECT * FROM habboworld_teams WHERE id >= :id AND id <= :id2 ORDER BY id DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['id' => 7, 'id2' => 8]);

                $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($teams as $team) {
                    $color = $team['background_color'];
                    $title = $team['title'];

                    echo '
                    <div class="teamRightTitleBox">
                        <span class="teamRightTitle" style="color: ' . $color . '">' . $title . '</span>
                    </div>';

                    $team_id = $team['id'];
                    $sql_members = "SELECT u.id, u.rank, tu.user_badge_code, tu.user_leader
                        FROM habboworld_team_users tu 
                        JOIN users u ON tu.user_id = u.id 
                        WHERE tu.team_id = :team_id";
                    $stmt_members = $pdo->prepare($sql_members);
                    $stmt_members->execute(['team_id' => $team_id]);

                    echo '<div class="teamRightMembersContainer">';
                    while ($member = $stmt_members->fetch(PDO::FETCH_ASSOC)) {
                        $username = $userManager->getUserColumn($member['id'], 'username');
                        $rank = $member['rank'];
                        $avatar_url = "https://www.habbo.com/habbo-imaging/avatarimage?figure=" . $userManager->getUserColumn($member['id'], 'look') . "&amp;head_direction=3";
                        $function_title = $userManager->getHWUserColumn($member['id'], 'fonction_title');
                        $function_body = $userManager->getHWUserColumn($member['id'], 'fonction_body');
                        $background_color = ($member['user_leader'] == 1) ? 'style="background: ' . $color . ';"' : '';
                        $text_color = ($member['user_leader'] == 1) ? 'style="color: #fff"' : 'style="color: ' . $color . ';"';
                        $status = ($userManager->getUserColumn($member['id'], 'online') > 0) ? 'On' : 'Off';

                        echo '
                        <div class="teamRightMembersBox">
                            <div class="teamRightMembersBoxFonction">
                                ' . $function_body . '
                            </div>
                            <a class="teamRightMembersBubble" href="/profil/' . $username . '">
                                <div class="teamRightMembersBubbleHeight">
                                    <div class="teamRightBubble' . $status . 'line"></div>
                                    <div class="teamRightRank" style="background-color: ' . $color . '">' . $function_title . '</div>
                                </div>
                                <div class="teamRightMembersBubbleDown">
                                    <div class="teamRightMembersRounder" ' . $background_color . '>
                                        <span class="teamRightMembersPseudo" ' . $text_color . '>' . $username . '</span>
                                        <div class="teamRightMembersBadge">
                                            <img src="https://cdm.habboworld.be/c_images/album1584/' . $member['user_badge_code'] . '.gif">
                                        </div>
                                    </div>
                                </div>
                                <div class="teamRightAvatarImage">
                                    <img alt="' . $username . '" src="' . $avatar_url . '">
                                </div>
                            </a>
                        </div>';
                    }
                    echo '</div>';
                }
                ?>
            </div>


            <div id="category-2"
                class="teamRightCategory">

                <?php
                $sql = "SELECT * FROM habboworld_teams WHERE id >= :id AND id <= :id2 ORDER BY id DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['id' => 3, 'id2' => 4]);

                $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($teams as $team) {
                    $color = $team['background_color'];
                    $title = $team['title'];

                    echo '
                    <div class="teamRightTitleBox">
                        <span class="teamRightTitle" style="color: ' . $color . '">' . $title . '</span>
                    </div>';

                    $team_id = $team['id'];
                    $sql_members = "SELECT u.id, u.rank, tu.user_badge_code, tu.user_leader
                        FROM habboworld_team_users tu 
                        JOIN users u ON tu.user_id = u.id 
                        WHERE tu.team_id = :team_id";
                    $stmt_members = $pdo->prepare($sql_members);
                    $stmt_members->execute(['team_id' => $team_id]);

                    echo '<div class="teamRightMembersContainer">';
                    while ($member = $stmt_members->fetch(PDO::FETCH_ASSOC)) {
                        $username = $userManager->getUserColumn($member['id'], 'username');
                        $rank = $member['rank'];
                        $avatar_url = "https://www.habbo.com/habbo-imaging/avatarimage?figure=" . $userManager->getUserColumn($member['id'], 'look') . "&amp;head_direction=3";
                        $function_title = $userManager->getHWUserColumn($member['id'], 'fonction_title');
                        $function_body = $userManager->getHWUserColumn($member['id'], 'fonction_body');
                        $background_color = ($member['user_leader'] == 1) ? 'style="background: ' . $color . ';"' : '';
                        $text_color = ($member['user_leader'] == 1) ? 'style="color: #fff"' : 'style="color: ' . $color . ';"';
                        $status = ($userManager->getUserColumn($member['id'], 'online') > 0) ? 'On' : 'Off';

                        echo '
                        <div class="teamRightMembersBox">
                            <div class="teamRightMembersBoxFonction">
                                ' . $function_body . '
                            </div>
                            <a class="teamRightMembersBubble" href="/profil/' . $username . '">
                                <div class="teamRightMembersBubbleHeight">
                                    <div class="teamRightBubble' . $status . 'line"></div>
                                    <div class="teamRightRank" style="background-color: ' . $color . '">' . $function_title . '</div>
                                </div>
                                <div class="teamRightMembersBubbleDown">
                                    <div class="teamRightMembersRounder" ' . $background_color . '>
                                        <span class="teamRightMembersPseudo" ' . $text_color . '>' . $username . '</span>
                                        <div class="teamRightMembersBadge">
                                            <img src="https://cdm.habboworld.be/c_images/album1584/' . $member['user_badge_code'] . '.gif">
                                        </div>
                                    </div>
                                </div>
                                <div class="teamRightAvatarImage">
                                    <img alt="' . $username . '" src="' . $avatar_url . '">
                                </div>
                            </a>
                        </div>';
                    }
                    echo '</div>';
                }
                ?>
            </div>
            <div id="category-3"
                class="teamRightCategory">
                <?php
                $sql = "SELECT * FROM habboworld_teams WHERE id >= :id AND id <= :id2 ORDER BY id DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['id' => 5, 'id2' => 6]);

                $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($teams as $team) {
                    $color = $team['background_color'];
                    $title = $team['title'];

                    echo '
                    <div class="teamRightTitleBox">
                        <span class="teamRightTitle" style="color: ' . $color . '">' . $title . '</span>
                    </div>';

                    $team_id = $team['id'];
                    $sql_members = "SELECT u.id, u.rank, tu.user_badge_code, tu.user_leader
                        FROM habboworld_team_users tu 
                        JOIN users u ON tu.user_id = u.id 
                        WHERE tu.team_id = :team_id";
                    $stmt_members = $pdo->prepare($sql_members);
                    $stmt_members->execute(['team_id' => $team_id]);

                    echo '<div class="teamRightMembersContainer">';
                    while ($member = $stmt_members->fetch(PDO::FETCH_ASSOC)) {
                        $username = $userManager->getUserColumn($member['id'], 'username');
                        $rank = $member['rank'];
                        $avatar_url = "https://www.habbo.com/habbo-imaging/avatarimage?figure=" . $userManager->getUserColumn($member['id'], 'look') . "&amp;head_direction=3";
                        $function_title = $userManager->getHWUserColumn($member['id'], 'fonction_title');
                        $function_body = $userManager->getHWUserColumn($member['id'], 'fonction_body');
                        $background_color = ($member['user_leader'] == 1) ? 'style="background: ' . $color . ';"' : '';
                        $text_color = ($member['user_leader'] == 1) ? 'style="color: #fff"' : 'style="color: ' . $color . ';"';
                        $status = ($userManager->getUserColumn($member['id'], 'online') > 0) ? 'On' : 'Off';

                        echo '
                        <div class="teamRightMembersBox">
                            <div class="teamRightMembersBoxFonction">
                                ' . $function_body . '
                            </div>
                            <a class="teamRightMembersBubble" href="/profil/' . $username . '">
                                <div class="teamRightMembersBubbleHeight">
                                    <div class="teamRightBubble' . $status . 'line"></div>
                                    <div class="teamRightRank" style="background-color: ' . $color . '">' . $function_title . '</div>
                                </div>
                                <div class="teamRightMembersBubbleDown">
                                    <div class="teamRightMembersRounder" ' . $background_color . '>
                                        <span class="teamRightMembersPseudo" ' . $text_color . '>' . $username . '</span>
                                        <div class="teamRightMembersBadge">
                                            <img src="https://cdm.habboworld.be/c_images/album1584/' . $member['user_badge_code'] . '.gif">
                                        </div>
                                    </div>
                                </div>
                                <div class="teamRightAvatarImage">
                                    <img alt="' . $username . '" src="' . $avatar_url . '">
                                </div>
                            </a>
                        </div>';
                    }
                    echo '</div>';
                }
                ?>
            </div>
            <div id="category-4"
                class="teamRightCategory" style="margin-bottom:50px;">
                <?php
                $sql = "SELECT * FROM habboworld_teams WHERE id >= :id AND id <= :id2 ORDER BY id DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['id' => 1, 'id2' => 4]);

                $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($teams as $team) {
                    $color = $team['background_color'];
                    $title = $team['title'];

                    echo '
                    <div class="teamRightTitleBox">
                        <span class="teamRightTitle" style="color: ' . $color . '">' . $title . '</span>
                    </div>';

                    $team_id = $team['id'];
                    $sql_members = "SELECT u.id, u.rank, tu.user_badge_code, tu.user_leader
                        FROM habboworld_team_users tu 
                        JOIN users u ON tu.user_id = u.id 
                        WHERE tu.team_id = :team_id";
                    $stmt_members = $pdo->prepare($sql_members);
                    $stmt_members->execute(['team_id' => $team_id]);

                    echo '<div class="teamRightMembersContainer">';
                    while ($member = $stmt_members->fetch(PDO::FETCH_ASSOC)) {
                        $username = $userManager->getUserColumn($member['id'], 'username');
                        $rank = $member['rank'];
                        $avatar_url = "https://www.habbo.com/habbo-imaging/avatarimage?figure=" . $userManager->getUserColumn($member['id'], 'look') . "&amp;head_direction=3";
                        $function_title = $userManager->getHWUserColumn($member['id'], 'fonction_title');
                        $function_body = $userManager->getHWUserColumn($member['id'], 'fonction_body');
                        $background_color = ($member['user_leader'] == 1) ? 'style="background: ' . $color . ';"' : '';
                        $text_color = ($member['user_leader'] == 1) ? 'style="color: #fff"' : 'style="color: ' . $color . ';"';
                        $status = ($userManager->getUserColumn($member['id'], 'online') > 0) ? 'On' : 'Off';

                        echo '
                        <div class="teamRightMembersBox">
                            <div class="teamRightMembersBoxFonction">
                                ' . $function_body . '
                            </div>
                            <a class="teamRightMembersBubble" href="/profil/' . $username . '">
                                <div class="teamRightMembersBubbleHeight">
                                    <div class="teamRightBubble' . $status . 'line"></div>
                                    <div class="teamRightRank" style="background-color: ' . $color . '">' . $function_title . '</div>
                                </div>
                                <div class="teamRightMembersBubbleDown">
                                    <div class="teamRightMembersRounder" ' . $background_color . '>
                                        <span class="teamRightMembersPseudo" ' . $text_color . '>' . $username . '</span>
                                        <div class="teamRightMembersBadge">
                                            <img src="https://cdm.habboworld.be/c_images/album1584/' . $member['user_badge_code'] . '.gif">
                                        </div>
                                    </div>
                                </div>
                                <div class="teamRightAvatarImage">
                                    <img alt="' . $username . '" src="' . $avatar_url . '">
                                </div>
                            </a>
                        </div>';
                    }
                    echo '</div>';
                }
                ?>
            </div>
        </div>
        <script type="text/javascript">
            import('<?= ContextManager::fileTime('/website/team/team.js'); ?>').then((obj) => new obj.Team());
        </script>
    </div>
</body>

</html>