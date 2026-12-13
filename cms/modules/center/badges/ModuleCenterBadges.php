<?php
require_once dirname(__DIR__, 3) . '/website/global/global.php';
$stmtBadges = [];
?>
<div class="moduleCenterBadge ScrollBox">
    <div class="moduleCenterBadgeContainer">

        <div class="moduleCenterBadgeContainerCreate">
            <div class="moduleCenterBadgeContainerCreateBox">
                <div class="moduleCenterBadgeContainerCreateBoxH"></div>
                <div class="moduleCenterBadgeContainerCreateBoxBackground" id="b179x">
                    <div class="moduleCenterBadgeContainerCreateBoxBackgroundChoice">

                        <div onclick="CloseMyBadgeBackground()"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage">
                            <img src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/close.png" />
                        </div>
                        <div onclick="MyBadgeBackground('0')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/x.png" />
                        </div>
                        <div onclick="MyBadgeBackground('1')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/1.png" />
                        </div>
                        <div onclick="MyBadgeBackground('2')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/2.png" />
                        </div>
                        <div onclick="MyBadgeBackground('3')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/3.png" />
                        </div>
                        <div onclick="MyBadgeBackground('4')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/4.png" />
                        </div>
                        <div onclick="MyBadgeBackground('5')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/5.png" />
                        </div>
                        <div onclick="MyBadgeBackground('6')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/6.png" />
                        </div>
                        <div onclick="MyBadgeBackground('7')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/7.png" />
                        </div>
                        <div onclick="MyBadgeBackground('8')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/8.png" />
                        </div>
                        <div onclick="MyBadgeBackground('9')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/9.png" />
                        </div>
                        <div onclick="MyBadgeBackground('10')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/10.png" />
                        </div>
                        <div onclick="MyBadgeBackground('11')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/11.png" />
                        </div>
                        <div onclick="MyBadgeBackground('12')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/12.png" />
                        </div>
                        <div onclick="MyBadgeBackground('13')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/13.png" />
                        </div>
                        <div onclick="MyBadgeBackground('14')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/14.png" />
                        </div>
                        <div onclick="MyBadgeBackground('15')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/15.png" />
                        </div>
                        <div onclick="MyBadgeBackground('16')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/16.png" />
                        </div>
                        <div onclick="MyBadgeBackground('17')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/17.png" />
                        </div>
                        <div onclick="MyBadgeBackground('18')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/18.png" />
                        </div>
                        <div onclick="MyBadgeBackground('19')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/19.png" />
                        </div>
                        <div onclick="MyBadgeBackground('20')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/20.png" />
                        </div>
                        <div onclick="MyBadgeBackground('21')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/21.png" />
                        </div>
                        <div onclick="MyBadgeBackground('22')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/22.png" />
                        </div>
                        <div onclick="MyBadgeBackground('23')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/23.png" />
                        </div>
                        <div onclick="MyBadgeBackground('24')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/24.png" />
                        </div>
                        <div onclick="MyBadgeBackground('25')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/25.png" />
                        </div>
                        <div onclick="MyBadgeBackground('26')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/26.png" />
                        </div>
                        <div onclick="MyBadgeBackground('27')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/27.png" />
                        </div>
                        <div onclick="MyBadgeBackground('28')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/28.png" />
                        </div>
                        <div onclick="MyBadgeBackground('29')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/29.png" />
                        </div>
                        <div onclick="MyBadgeBackground('30')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/30.png" />
                        </div>
                        <div onclick="MyBadgeBackground('31')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/31.png" />
                        </div>
                        <div onclick="MyBadgeBackground('32')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/32.png" />
                        </div>
                        <div onclick="MyBadgeBackground('33')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/33.png" />
                        </div>
                        <div onclick="MyBadgeBackground('34')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/34.png" />
                        </div>
                        <div onclick="MyBadgeBackground('35')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/35.png" />
                        </div>
                        <div onclick="MyBadgeBackground('36')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/36.png" />
                        </div>
                        <div onclick="MyBadgeBackground('37')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/37.png" />
                        </div>
                        <div onclick="MyBadgeBackground('38')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/38.png" />
                        </div>
                        <div onclick="MyBadgeBackground('39')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/39.png" />
                        </div>
                        <div onclick="MyBadgeBackground('40')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/40.png" />
                        </div>
                        <div onclick="MyBadgeBackground('41')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/41.png" />
                        </div>
                        <div onclick="MyBadgeBackground('42')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/42.png" />
                        </div>
                        <div onclick="MyBadgeBackground('43')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/43.png" />
                        </div>
                        <div onclick="MyBadgeBackground('44')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/44.png" />
                        </div>
                        <div onclick="MyBadgeBackground('45')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/45.png" />
                        </div>
                        <div onclick="MyBadgeBackground('46')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/46.png" />
                        </div>
                        <div onclick="MyBadgeBackground('47')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/47.png" />
                        </div>
                        <div onclick="MyBadgeBackground('48')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/48.png" />
                        </div>
                        <div onclick="MyBadgeBackground('49')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/49.png" />
                        </div>
                        <div onclick="MyBadgeBackground('50')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/50.png" />
                        </div>
                        <div onclick="MyBadgeBackground('51')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/51.png" />
                        </div>
                        <div onclick="MyBadgeBackground('52')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/52.png" />
                        </div>
                        <div onclick="MyBadgeBackground('53')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/53.png" />
                        </div>
                        <div onclick="MyBadgeBackground('54')"
                            class="moduleCenterBadgeContainerCreateBoxBackgroundChoiceImage"><img
                                src="<?= SITE_URL; ?>/assets/img/badge-perso/lazy.png"
                                data-src="<?= SITE_URL; ?>/assets/img/badge-perso/54.png" />
                        </div>
                    </div>
                </div>

                <div class="moduleCenterBadgeContainerCreateBoxDirection" id="b179u">
                    <div onclick="CloseMyBadgeDirection()" style="top:3px;"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/assets/img/badge-perso/close.png" />
                    </div>

                    <div onclick="MyBadgeDirection('4','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=5')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=5" />
                    </div>

                    <div onclick="MyBadgeDirection('2','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=4')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=4" />
                    </div>

                    <div onclick="MyBadgeDirection('1','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3&gesture=sad')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3&gesture=sad" />
                    </div>

                    <div onclick="MyBadgeDirection('3','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=2')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=2" />
                    </div>

                    <div onclick="MyBadgeDirection('5','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=1')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=1" />
                    </div>

                    <div onclick="MyBadgeDirection('9','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=5&gesture=sad')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=5&gesture=sad" />
                    </div>

                    <div onclick="MyBadgeDirection('7','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=4&gesture=sad')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=4&gesture=sad" />
                    </div>

                    <div onclick="MyBadgeDirection('6','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3&gesture=sad')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3&gesture=sad" />
                    </div>

                    <div onclick="MyBadgeDirection('8','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=2&gesture=sad')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=2&gesture=sad" />
                    </div>

                    <div onclick="MyBadgeDirection('10','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=1&gesture=sad')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=1&gesture=sad" />
                    </div>

                    <div onclick="MyBadgeDirection('14','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=5&gesture=srp')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=5&gesture=srp" />
                    </div>

                    <div onclick="MyBadgeDirection('12','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=4&gesture=srp')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=4&gesture=srp" />
                    </div>

                    <div onclick="MyBadgeDirection('11','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3&gesture=srp')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3&gesture=srp" />
                    </div>

                    <div onclick="MyBadgeDirection('13','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=2&gesture=srp')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=2&gesture=srp" />
                    </div>

                    <div onclick="MyBadgeDirection('15','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=1&gesture=srp')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=1&gesture=srp" />
                    </div>

                    <div onclick="MyBadgeDirection('19','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=5&gesture=agr')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=5&gesture=agr" />
                    </div>

                    <div onclick="MyBadgeDirection('17','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=4&gesture=agr')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=4&gesture=agr" />
                    </div>

                    <div onclick="MyBadgeDirection('16','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3&gesture=agr')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3&gesture=agr" />
                    </div>

                    <div onclick="MyBadgeDirection('18','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=2&gesture=agr')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=2&gesture=agr" />
                    </div>

                    <div onclick="MyBadgeDirection('20','<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=1&gesture=agr')"
                        class="moduleCenterBadgeContainerCreateBoxDirectionImage">
                        <img src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=1&gesture=agr" />
                    </div>

                </div>


                <div class="moduleCenterBadgeContainerCreateBoxTitle">Créé le badge de ta propre tête</div>
                <div class="moduleCenterBadgeContainerCreateBoxDescription">Ton badge doit respecter les CGU, dans le
                    cas contraire, il sera supprimé et aucun remboursement sera effectué.
                </div>
                <div class="moduleCenterBadgeContainerCreateBoxPerso">
                    <div onclick="OpenMyBadgeBackground()" id="mybfond"
                        style="width:calc(100% - 36px);cursor:pointer;" value="999"
                        class="moduleCenterBadgeContainerCreateBoxPersoTitle">
                        Choisir un fond
                        <div class="moduleCenterBadgeContainerCreateBoxPersoTitleN"></div>
                    </div>
                    <div onclick="OpenMyBadgeDirection()" id="mybdirection" value="1"
                        style="width:calc(40% - 36px);"
                        class="moduleCenterBadgeContainerCreateBoxPersoTitle">Direction
                        <div class="moduleCenterBadgeContainerCreateBoxPersoTitleN"></div>
                    </div>
                    <input style="margin-left:5px;" class="moduleCenterBadgeContainerCreateBoxPersoTitle" type="text"
                        id="mybtitre"
                        placeholder="Titre du badge" maxlength="25" />
                    <input style="width:calc(100% - 36px);" class="moduleCenterBadgeContainerCreateBoxPersoTitle"
                        type="text" id="mybdescription"
                        placeholder="Description du badge" maxlength="45" />


                    <div class="moduleCenterBadgeContainerCreateBoxPersoBuy" onclick="BuyMyBadge()">
                        <div class="moduleCenterBadgeContainerCreateBoxPersoBuyText">Avoir mon badge
                            <div class="moduleCenterBadgePriceBoxCityCashIcon"
                                style="margin-left: 10px; margin-right: 5px;"></div>
                            100
                        </div>
                    </div>
                    <div class="moduleCenterBadgeContainerCreateBoxPersoLook" id="b187">
                        <img id="b187img"
                            src="<?= SITE_URL; ?>/app/utils/head/HeadManager.php?figure=<?= ($userManager->checkUserAccess() && $userSID !== null) ? $userManager->getUserColumn($userSID, 'look') : 'fa-1208-1427.hr-3260-1405.lg-285-1413.hd-180-1.sh-3016-1413.ha-3129-1413.ch-215-62.cc-3039-1413' ?>&fond=999&direction=3" />
                    </div>
                </div>
            </div>
        </div>

        <?php
        $badgesFound = false;
        $sql = "SELECT * FROM habboworld_badges ORDER BY diamonds DESC LIMIT 30";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $stmtDiamonds = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($stmtDiamonds as $badge) {
            $badgesFound = true;
            $badges = json_decode($badge['badges'], true);
            $badgeId = $securityManager->sanitize($badge['id']);
            $badgeQuantity = (int) $badge['quantity'];
            $badgeDiamonds = (int) $badge['diamonds'];

            if (isset($badges[0]['badges'])) {
                echo '<div class="moduleCenterBadgeBubblesLittle" id="badgeoffer-' . $badgeId . '">';
                echo '<div class="moduleCenterBadgeAmount">' . $badgeQuantity . '</div>';
                echo '<div class="moduleCenterBadgePictureBox">';

                foreach ($badges[0]['badges'] as $badgeItem) {
                    if ($badgeItem['badge_code'] !== null) {
                        echo '
                <div class="moduleCenterBadgePicture">
                    <img alt="' . $securityManager->sanitize($badgeItem['badge_code']) . '" src="https://cdm.habboworld.be/c_images/album1584/' . $securityManager->sanitize($badgeItem['badge_code']) . '.gif">
                </div>';
                    }
                }

                echo '</div>';
                echo '<div class="moduleCenterBadgePrice">
                <div class="moduleCenterBadgePriceBox">
                    <div class="moduleCenterBadgePriceBoxDiamondsIcon"></div>
                    <div class="moduleCenterBadgePriceBoxText">' . $badgeDiamonds . '</div>
                </div>
              </div>';
                echo '</div>';
            }
        }
        ?>
    </div>
</div>
<script>
    import('<?= ContextManager::fileTime('/modules/center/badges/module-center-badges.js'); ?>').then((obj) => new obj.ModuleCenterBadges());
</script>