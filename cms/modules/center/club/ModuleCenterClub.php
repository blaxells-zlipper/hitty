<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
?>
<div class="moduleCenterClub ScrollBox">
    <?php if ($userManager->checkSessionPlayerId()) : ?>
        <div class="moduleCenterClubBoxBase">
            <div class="moduleCenterClubAvatarBox">
                <div class="moduleCenterClubAvatar">
                    <img src="https://www.habbo.com/habbo-imaging/avatarimage?figure=<?= $userManager->getUserColumn($userSID, 'look'); ?>&head_direction=3&size=l">
                </div>
                <div class="moduleCenterClubAvatarBoxLeft">
                    <span class="moduleCenterClubAvatarBoxLeftTitle">Temps restant:</span>
                    <span class="moduleCenterClubAvatarBoxLeftInfo"><u><?= $userManager->checkCityClubSubscription($userSID); ?></u></span>
                </div>
            </div>
            <div class="moduleCenterClubButton">
                <span class="moduleCenterClubButtonTextJoin">S'abonner un mois</span>
                <div class="moduleCenterClubButtonTextPrice">145
                    <div class="moduleCenterClubButtonTextPriceImage"></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="moduleCenterClubContainer">
        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Calendrier surprise !</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage1"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Chaque jour, récupère une nouvelle récompense surprise dans ce calendrier unique.
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Double lots !</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage2"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Lors des animations, jeux et événements, tes lots sont multipliés par deux.
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Bannière VIP !</div>

            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage3"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">Pour plus de visibilité, une nouvelle bannière
                exclusive pour mieux décorer ton profil.
            </div>
        </div>
        <!--
        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Diamant Booster +</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage4"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Dans l'appartement Diamants Booster, remporte 69 diamants au lieu de 49.
            </div>
        </div>
    -->
        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Vendeur pro</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage5"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Les limites de ventes, transferts d'apparts et des badges passent de 3 à 10 par jour.
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">CityCashs Bank</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage6"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Transfère tes CityCashs à tes amis et à tes autres comptes à l'infini et sans limite.
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Absence zéro !</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage7"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Tu ne seras plus exclu et tu ne dormiras plus lorsque tu seras absent dans un appart.
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Un max d'invitations !</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage8"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Lance une invitation à tes amis toutes les 15 secondes au lieu de 60.
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Un max d'apparts !</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage9"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                La possibilité de créer jusqu'à 250 apparts au lieu de 150 apparts maximum.
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Invité d'honneur !</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage10"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Tu peux entrer dans les apparts qui sont complets.
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Un max de mobiliers !</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage11"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Plus de 150 nouvelles catégories de mobiliers exclusifs aux membres !
            </div>
        </div>

        <div class="moduleCenterClubBubble">
            <div class="moduleCenterClubBubbleTitle">Des commandes fun !</div>
            <div class="moduleCenterClubBubbleImageContainer">
                <div class="moduleCenterClubBubbleImageBox">
                    <div class="moduleCenterClubBubbleImage moduleCenterClubBubbleImage12"></div>
                </div>
            </div>
            <div class="moduleCenterClubBubbleDescription">
                Les commandes :smack, :kill, :hit, :userinfo, :nomimic ainsi que :roomoption
            </div>
        </div>
    </div>
</div>

<script>
    import('<?= ContextManager::fileTime('/modules/center/club/module-center-club.js'); ?>').then((obj) => new obj.ModuleCenterClub());
</script>