<?php
require_once dirname(__DIR__, 2) . '/website/global/global.php';

$badges = [];
$homeSpanish = static function (string $text): string {
    return strtr($text, [
        'Aucune relation' => 'Sin relación',
        'Aucune donnée de jeu disponible.' => 'Sin datos de juego disponibles.',
        'Aucune donnée' => 'Sin datos',
        'Adhérer au Vip Club' => 'Unirse al Club VIP',
        'Il te reste ' => 'Te quedan ',
        ' jours de CityClub' => ' días de VIP',
        ' jours et ' => ' días y ',
        ' jour et ' => ' día y ',
        ' heures et ' => ' horas y ',
        ' heure et ' => ' hora y ',
        ' jours' => ' días',
        ' jour' => ' día',
        ' heures' => ' horas',
        ' heure' => ' hora',
        ' minutes' => ' minutos',
        ' minute' => ' minuto',
        'No relationship' => 'Sin relación',
    ]);
};
?>
<?php if ($userManager->checkSessionPlayerId()) : ?>
    <div class="floater settingsFloater">
        <div class="left">
            <div class="profilContainer">
                <div class="profilInfos">
                    <div class="profilAvatar">
                        <?= $userManager->getHWUserColumn($userSID, 'avatar_url') ? '<img class="AvatarImage" src="' . SITE_URL . '/uploads/avatars/' . $userManager->getHWUserColumn($userSID, 'avatar_url') . '">' : '<img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=' . $userManager->getUserColumn($userSID, 'look') . '&direction=2&head_direction=2" class="AvatarFigureCustom">'; ?>
                    </div>
                    <div class="profilCoverBox">
                        <div class="profilCover">
                            <div class="profilCoverContainer">
                                <?= $userManager->getHWUserColumn($userSID, 'banner_url') ? '<img class="BannerImage" src="' . SITE_URL . '/uploads/banners/' . $userManager->getHWUserColumn($userSID, 'banner_url') . '">' : '<img src="' . SITE_URL . '/assets/img/empty.png">'; ?>
                            </div>
                        </div>
                    </div>
                    <div class="profilUserBox">
                        <div class="profilUserBoxUsername"><?= $userManager->getUserColumn($userSID, 'username'); ?></div>
                        <a class="profilUserButton" href="/profil/<?= $userManager->getUserColumn($userSID, 'username'); ?>">
                            Ver perfil
                        </a>
                    </div>
                </div>

                <div class="profilInfo">
                    <div class="profilInfoBox">
                        <div class="profilInfoBoxLeft">
                            <div class="profilInfoBubble">
                                <div class="profilInfoIconRespect"></div>
                                <div class="profilInfoBubbleText"><?= $userManager->getUserSettingColumn($userSID, 'respects_received'); ?> Respeto(s)
                                </div>
                            </div>
                            <div class="profilInfoBubble" style="height: auto; min-height: 30px; align-items: center; margin-top: 2px;">
                                <div class="profilInfoIconTime" style="flex-shrink: 0;"></div>
                                <div class="profilInfoBubbleText" style="display: flex; flex-direction: column; line-height: 1.2;">
                                    <span>Miembro desde</span>
                                    <span><?= date('d-m-Y', $userManager->getUserColumn($userSID, 'account_created')); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="profilInfoBoxCenter">
                        </div>
                        <div class="profilInfoBoxRight">
                            <div class="profilInfoBubble">
                                <div class="profilInfoIconHeart"></div>
                                <div class="profilInfoBubbleText"><?= $homeSpanish($userManager->getUserFriendsFormatted($userSID, '1')); ?></div>
                            </div>
                            <div class="profilInfoBubble">
                                <div class="profilInfoIconSmile"></div>
                                <div class="profilInfoBubbleText"><?= $homeSpanish($userManager->getUserFriendsFormatted($userSID, '2')); ?></div>
                            </div>
                            <div class="profilInfoBubble">
                                <div class="profilInfoIconBobba"></div>
                                <div class="profilInfoBubbleText"><?= $homeSpanish($userManager->getUserFriendsFormatted($userSID, '3')); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="profilData">
                    <div class="profilDataBox">
                        <div class="profilDataBoxBubble" style="flex: 1; width: 50%;">
                            <div class="profilDataIconDiamond"></div>
                            <div class="profilDataBoxBubbleText profilDataBoxBubbleDiamond"><?= $userManager->getUserCurrency($userSID, '5'); ?></div>
                        </div>
                        <div class="profilDataBoxBubble" style="flex: 1; width: 50%;">
                            <div class="profilDataIconGaming"></div>
                            <div class="profilDataBoxBubbleText"><?= $userManager->getUserCurrency($userSID, '101'); ?></div>
                        </div>
                    </div>
                </div>

                <div class="profilMenu">
                    <div class="profilMenuBox">
                        <a href="/pics" class="profilMenuButton">
                            <div class="profilMenuIconPhoto"></div>
                            <div class="profilMenuIconText">Mis fotos</div>
                        </a>
                        <a href="/forum/my" class="profilMenuButton">
                            <div class="profilMenuIconPost"></div>
                            <div class="profilMenuIconText">Mis temas</div>
                        </a>
                    </div>
                </div>

                <div class="profilSecurityBox" style="display: flex; flex-direction: column; gap: 10px; margin-top: 5px;">
                    <div style="font-size: 16px; font-weight: bold; text-align: center; color: var(--city-black);">Seguridad y Cuenta</div>
                    <div style="display: flex; gap: 10px; justify-content: space-between;">
                        <div class="settingsAdvanceBubble" data-type="password" data-title="Cambiar contraseña" style="flex: 1; min-width: 0; height: 84px; border-radius: 18px; cursor: pointer; display: flex; flex-direction: column; align-items: center; justify-content: center; background: var(--city-grey); border: 1px #d2d2d2 solid;">
                            <div class="settingsAdvanceBubbleHeigh" style="height: 52px; display: flex; align-items: center; justify-content: center; width: 100%;">
                                <div class="settingsIconPassword"></div>
                            </div>
                            <div class="settingsAdvanceBubbleDown" style="height: 28px; display: flex; align-items: flex-start; justify-content: center; width: 100%; text-align: center;">
                                <span class="settingsAdvanceBubbleText" style="font-size: 14px; font-weight: 500; color: var(--city-black); text-align: center;">Contraseña</span>
                            </div>
                        </div>
                        <div class="settingsAdvanceBubble" data-type="email" data-title="Correo electrónico" style="flex: 1; min-width: 0; height: 84px; border-radius: 18px; cursor: pointer; display: flex; flex-direction: column; align-items: center; justify-content: center; background: var(--city-grey); border: 1px #d2d2d2 solid;">
                            <div class="settingsAdvanceBubbleHeigh" style="height: 52px; display: flex; align-items: center; justify-content: center; width: 100%;">
                                <div class="settingsIconEmail"></div>
                            </div>
                            <div class="settingsAdvanceBubbleDown" style="height: 28px; display: flex; align-items: flex-start; justify-content: center; width: 100%; text-align: center;">
                                <span class="settingsAdvanceBubbleText" style="font-size: 14px; font-weight: 500; color: var(--city-black); text-align: center;">Correo</span>
                            </div>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: center;">
                        <a class="settingsAdvanceBubbleSimple" href="/auth/manage" style="width: calc(50% - 5px); height: 84px; border-radius: 18px; cursor: pointer; display: flex; flex-direction: column; align-items: center; justify-content: center; background: var(--city-grey); border: 1px #d2d2d2 solid; text-decoration: none;">
                            <div class="settingsAdvanceBubbleHeigh" style="height: 52px; display: flex; align-items: center; justify-content: center; width: 100%;">
                                <div class="settingsIconPin"></div>
                            </div>
                            <div class="settingsAdvanceBubbleDown" style="height: 28px; display: flex; align-items: flex-start; justify-content: center; width: 100%; text-align: center;">
                                <span class="settingsAdvanceBubbleText" style="font-size: 14px; font-weight: 500; color: var(--city-black); text-align: center;">2FA</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
    </div>
<?php else : ?>
    <div class="floater">
        <div class="left prestigeLeft">
            <div style="height: 400px;" class="Empty">
                <div class="FrankIcon"></div>
                <div class="EmptyText">Aún no estás conectado. Únete a nosotros y comienza a jugar con otros Habbos.</div>
                <div class="EmptyButton EmptyButtonLogin">Comenzar a jugar</div>
            </div>
        </div>
    </div>
<?php endif; ?>
