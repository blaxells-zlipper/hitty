<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';

if (!empty($_GET['playerId'])) {
    $playerId = $_GET['playerId'];
    if (filter_var($playerId, FILTER_VALIDATE_INT) !== false) {
        $sql = "SELECT * FROM users WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $playerId]);
    } else {
        $sql = "SELECT * FROM users WHERE username = :username";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['username' => $playerId]);
    }
} elseif (!empty($_GET['username'])) {
    $username = $_GET['username'];
    $sql = "SELECT * FROM users WHERE username = :username";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['username' => $username]);
} else {
    exit;
}

$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    exit;
}

?>
<div class="moduleProfile">
    <div class="JavaScriptData ModuleProfilePlayerId"><?= $user['id']; ?></div>
    <div class="JavaScriptData ModuleProfilePlayerUsername"><?= $user['username']; ?></div>
    <div class="JavaScriptData ModuleProfileFigureUrl">https://www.habbo.com/habbo-imaging/avatarimage?figure=<?= $user['look']; ?>&direction=2&head_direction=3&size=m</div>
    <div class="JavaScriptData ModuleProfileBannerUrl"><?= SITE_URL ?>/assets/img/empty.png</div>
    <div class="moduleProfileLeft">
        <div class="moduleProfileLeftBannerBox">
            <div class="moduleProfileLeftBanner">
                <div class="moduleProfileLeftBannerAvatar">
                    <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=<?= $user['look']; ?>&direction=3&head_direction=2&action=wlk,wav">
                </div>
                <img src="<?= SITE_URL ?>/assets/img/empty.png">
            </div>
        </div>
        <div class="moduleProfileLeftBadgesBox">
            <div class="moduleProfileLeftBadgesBanner">
			<?php
			$sql = "SELECT badge_code FROM users_badges WHERE user_id = :user_id LIMIT 7";
			$stmt = $pdo->prepare($sql);
			$stmt->execute(['user_id' => $user['id']]);

			$badges = $stmt->fetchAll(PDO::FETCH_ASSOC);
			$totalBadges = count($badges);

			// Charger les noms et descriptions depuis le JSON externe
			$jsonContent = @file_get_contents(CDM_URL . '/assets/gamedata/ExternalTexts.json');
			$badgeTexts = $jsonContent ? json_decode($jsonContent, true) : [];

			if ($totalBadges > 0) {
				foreach ($badges as $badge) {
					$badgeCode = $badge['badge_code'];

					// Vérifier si le nom et la description du badge existent dans le fichier JSON
					$badgeTitle = isset($badgeTexts['badge_name_' . $badgeCode]) ? $badgeTexts['badge_name_' . $badgeCode] : 'Placa';
					$badgeDesc  = isset($badgeTexts['badge_desc_' . $badgeCode]) ? $badgeTexts['badge_desc_' . $badgeCode] : 'Descripción de la placa';

					$imgSrc = CDM_URL . '/c_images/album1584/' . $badgeCode . '.gif';
					$imgFallback = 'https://images.habbo.com/c_images/album1584/' . $badgeCode . '.gif';
					echo '
						<div class="moduleProfileLeftBadgesRounder">
						<img src="' . $imgSrc . '" onerror="this.onerror=null;this.src=\'' . $imgFallback . '\';">
						<div class="moduleProfileLeftBadgesRounderInfo">
						<div class="moduleProfileLeftBadgesRounderInfoTitle">
							' . htmlspecialchars($badgeTitle) . '</div>
						<div class="moduleProfileLeftBadgesRounderInfoDesc">
							' . htmlspecialchars($badgeDesc) . '</div>
						</div>
					</div>';
				}
			}

			// Remplir les emplacements restants jusqu’à 7 badges
			$remainingBadges = 7 - $totalBadges;
			for ($i = 0; $i < $remainingBadges; $i++) {
				echo '<div class="moduleProfileLeftBadgesRounder"></div>';
			}
			?>
            </div>
        </div>
    </div>
    <div class="moduleProfileRight">
        <div class="moduleProfileRightCoverBox">
            <div class="moduleProfileCover">
                <div class="moduleProfileCoverBannerContainer">
                    <?= $userManager->getHWUserColumn($user['id'], 'banner_url') ? '<img class="BannerImage" src="' . SITE_URL . '/uploads/banners/' . $userManager->getHWUserColumn($user['id'], 'banner_url') . '">' : '<img src="' . SITE_URL . '/assets/img/empty.png">'; ?>
                </div>
                <?php if ($userSID && $userSID == $user['id']) : ?>
                    <div class="moduleProfileCoverBannerEdit">
                        <div class="moduleProfileCoverBannerEditButton ModuleProfileCoverBannerEdition">
                            <div class="moduleProfileCoverBannerEditIcon"></div>
                        </div>
                        <div class="moduleProfileCoverBannerEditButton ModuleProfileCoverBannerDelete">
                            <div class="moduleProfileCoverBannerEditDeleteIcon"></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="moduleProfileAvatar">
                <?= $userManager->getHWUserColumn($user['id'], 'avatar_url') ? '<img class="AvatarImage" src="' . SITE_URL . '/uploads/avatars/' . $userManager->getHWUserColumn($user['id'], 'avatar_url') . '">' : '<img class="AvatarFigure" src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $user['look'] . '&direction=2&head_direction=3&size=m">'; ?>
            </div>
            <?php if ($userSID && $userSID == $user['id']) : ?>
                <div class="moduleProfileAvatarEdit">
                    <div class="moduleProfileAvatarEditButton ModuleProfileAvatarEdition">
                        <div class="moduleProfileAvatarEditIcon"></div>
                    </div>
                    <div class="moduleProfileAvatarEditButton ModuleProfileAvatarDelete">
                        <div class="moduleProfileAvatarDeleteIcon"></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="moduleProfileUserBox">
            <div class="moduleProfileUsername"><?= $user['username']; ?></div>
            <?php if ($user['online'] == 0) : ?>
                <div class="moduleProfileUserOffline"></div>
                <span class="moduleProfileUserText">Desconectado</span>
            <?php else : ?>
                <div class="moduleProfileUserOnline"></div>
                <span class="moduleProfileUserText">En línea</span>
            <?php endif; ?>
            <div class="moduleProfileUserText">|</div>
            <div class="moduleProfileUserText"><?= $securityManager->sanitize($user['motto']); ?></div>
        </div>
        <div class="moduleProfileRightInfoBox">
            <div class="moduleProfileRightInfoBorder">
                <div class="moduleProfileRightInfoLeft">
                    <div class="moduleProfileInfoTextBox">
                        <div class="moduleProfileIconLike"></div>
                        <span class="moduleProfileRightInfoText"><?= $userManager->getUserSettingColumn($user['id'], 'respects_received'); ?> Respeto(s)</span>
                    </div>
                    <div class="moduleProfileInfoTextBox">
                        <div class="moduleProfileIconTime"></div>
                        <span class="moduleProfileRightInfoText">Miembro desde <?= date('d-m-Y', $user['account_created']); ?></span>
                    </div>
                </div>
                <div class="moduleProfileRightInfoCenter"></div>
                <div class="moduleProfileRightInfoRight">
                    <div class="moduleProfileInfoTextBox">
                        <div class="moduleProfileIconHeart"></div>
                        <span class="moduleProfileRightInfoText"><?= $userManager->getUserFriendsFormatted($user['id'], '1'); ?></span>
                    </div>
                    <div class="moduleProfileInfoTextBox">
                        <div class="moduleProfileIconSmile"></div>
                        <span class="moduleProfileRightInfoText"><?= $userManager->getUserFriendsFormatted($user['id'], '2'); ?></span>
                    </div>
                    <div class="moduleProfileInfoTextBox">
                        <div class="moduleProfileIconBobba"></div>
                        <span class="moduleProfileRightInfoText"><?= $userManager->getUserFriendsFormatted($user['id'], '3'); ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="moduleProfileMenu">
            <div class="moduleProfileTabs TabGroups">Grupos</div>
            <div class="moduleProfileTabs TabFriends">Amigos</div>
            <div class="moduleProfileTabs TabPhotos">Fotos</div>
            <div class="moduleProfileTabs TabRooms">Salas</div>
            <div class="moduleProfileTabs TabRichess">Riqueza</div>
            <div class="moduleProfileTabs TabTopics">Temas</div>
        </div>
        <div class="moduleProfileRightContainerBox">
            <div class="moduleProfileRightContainerBorder">
                <div class="moduleProfileTabsContainer"></div>
            </div>
        </div>
    </div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/profile/module-profile.js'); ?>').then((obj) => new obj.ModuleProfile());
</script>
