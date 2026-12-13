<?php
require_once __DIR__ . '/website/global/global.php';
$userManager->checkUserAccess();

if ($userManager->checkSessionPlayerId()) {
    header('Location: /world');
    exit;
}

$articles = [];
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="es">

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
    <link rel="canonical" href="<?= SITE_URL; ?>/" hreflang="es" />
    <meta name="Language" content="Spanish" />
    <link rel="dns-prefetch" href="<?= SITE_URL; ?>/" />
    <meta name="Habbo" content="Habbo" />
    <meta name="<?= SITE_NAME; ?>" content="<?= SITE_NAME; ?>" />
    <title><?= SITE_NAME; ?> MMORPG - Inicio | El Continente Retro</title>
    <meta name="description" content="<?= SITE_NAME; ?> es un MMORPG retro inspirado en Habbo y World of Warcraft. Explora 7 biomas, crea tu héroe, haz amigos y forja tu destino.">
    <meta name="theme-color" content="#c59d51">

    <script>
        try {
            const saved = localStorage.getItem('hity-auth-theme');
            const dark = saved ? saved === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.remove('white', 'black');
            document.documentElement.classList.add(dark ? 'black' : 'white');
        } catch (_) {}
    </script>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">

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

    <!-- Nuevo diseño WoW + Habbo Auth -->
    <link rel="stylesheet" href="/website/index/hity-auth-realm.css?v=<?= filemtime(__DIR__ . '/website/index/hity-auth-realm.css'); ?>">
</head>

<body class="webBody hityGuestPortal">
    <!-- Guest portal: CMS hooks without the authenticated navigation. -->
    <div class="headerLogged JavaScriptData" hidden></div>
    <div class="headerLoader" hidden></div>
    <div class="headerClient"></div>
    <div class="headerScreen"><div class="headerHelp"></div></div>

    <div class="webContainer" style="left: 0; width: 100%; max-width: 100%; padding: 0;">
        <div class="hityMmoPage">
            <div class="hityPortalTools"><a class="hityBrand" href="/" aria-label="Hitty, inicio"><img class="hittyBrandLogo" src="/assets/img/auth/hitty-logo.png" alt="Hitty" width="200" height="56"></a><button type="button" id="authThemeToggle" aria-label="Cambiar modo de color"><img id="authThemeIcon" src="/assets/img/auth/moon.svg" alt=""><span id="authThemeLabel">Modo oscuro</span></button></div>

            <!-- Grid Principal Split: Información Izquierda / Auth Derecha -->
            <div class="hityMainGrid">
                
                <!-- LADO IZQUIERDO: INFORMACIÓN, LORE & SHOWCASE HABBO -->
                <div class="hityShowcaseSide">
                    <div class="hityWoWFrame">
                        <div class="hityShowcaseHeader">
                            <div class="hityShowcaseTitleBox">
                                <h1>Bienvenido a Hitty</h1>
                                <p>Noticias, historias y aventuras del continente.</p>
                            </div>
                            <img src="/assets/img/auth/news.svg" class="hityMmoEmblem" alt="El tablón de Hitty">
                        </div>

                        <div class="hityShowcaseBody">
                            <!-- Visualizador de Escena Activa -->
                            <div class="hitySceneDisplay">
                                <img id="sceneImage" class="hitySceneImage" src="/assets/img/showcase/showcase-biomes.png" alt="Showcase Continente">
                                <div class="hitySceneOverlay">
                                    <span id="sceneTag" class="hitySceneTag">Biomas & Exploración</span>
                                    <h3 id="sceneTitle" class="hitySceneHeading">Explora 15 Biomas Continentales</h3>
                                    <p id="sceneDesc" class="hitySceneDesc">Descubre castillos, granjas, cementerios y aldeas entre bosques, montañas y marismas. Un continente vivo de 3200×1600 casillas.</p>
                                </div>
                            </div>

                            <!-- Botones de Escenas (Las 5 referencias gráficas) -->
                            <div class="hitySceneThumbRow">
                                <button type="button" class="hitySceneThumbBtn active" data-scene-index="0" title="Biomas">
                                    <img src="/assets/img/auth/map.svg" class="hitySceneThumbIcon" alt="">
                                    <span>Biomas</span>
                                </button>
                                <button type="button" class="hitySceneThumbBtn" data-scene-index="1" title="Enemigos">
                                    <img src="/assets/img/showcase/showcase-enemies.png" class="hitySceneThumbIcon" alt="">
                                    <span>Enemigos</span>
                                </button>
                                <button type="button" class="hitySceneThumbBtn" data-scene-index="2" title="Poderes">
                                    <img src="/assets/img/showcase/showcase-powers.png" class="hitySceneThumbIcon" alt="">
                                    <span>Poderes</span>
                                </button>
                                <button type="button" class="hitySceneThumbBtn" data-scene-index="3" title="Jefes">
                                    <img src="/assets/img/showcase/showcase-bosses.png" class="hitySceneThumbIcon" alt="">
                                    <span>Jefes</span>
                                </button>
                                <button type="button" class="hitySceneThumbBtn" data-scene-index="4" title="Ropa">
                                    <img src="/assets/img/showcase/showcase-avatars-duck.png" class="hitySceneThumbIcon" alt="">
                                    <span>Ropa</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- LADO DERECHO: TARJETA DE AUTENTICACIÓN (LOGIN & REGISTRO SWITCHABLE) -->
                <div class="hityAuthSide">
                    <div class="hityWoWFrame hityAuthCard">
                        <!-- Switch Toggle sin recargas -->
                        <div class="hityAuthTabs" role="tablist" aria-label="Acceso a Hitty">
                            <button type="button" id="tabLoginBtn" class="hityTabBtn active" role="tab" aria-selected="true" aria-controls="loginPanel">
                                <img src="/assets/img/auth/login.svg" alt=""> Iniciar sesión
                            </button>
                            <button type="button" id="tabRegisterBtn" class="hityTabBtn" role="tab" aria-selected="false" aria-controls="registerPanel">
                                <img src="/assets/img/auth/create.svg" alt=""> Crear personaje
                            </button>
                        </div>

                        <div class="hityAuthBody">
                            <div class="hityWelcomeSlideshow"><span class="hityAuthEyebrow">TU AVENTURA EN HITTY</span><h2 id="authPanelTitle">Tu aventura continúa</h2><p id="authWelcomeText">Tu próxima aventura empieza aquí.</p></div>


                            <!-- Alerta de Error / Éxito integrada en la tarjeta -->
                            <div id="authAlertBox" class="hityAuthAlert" role="alert" aria-live="polite"></div>

                            <!-- FORMULARIO 1: INICIAR SESIÓN -->
                            <div id="loginPanel" class="hityFormPanel active" role="tabpanel" aria-labelledby="tabLoginBtn">
                                <div class="hityFormGroup">
                                    <label for="loginUsername" class="hityFieldLabel">Usuario o Correo</label>
                                    <div class="hityInputWrap">
                                        <div id="loginAvatar" class="hityInputAvatar" role="img" aria-label="Avatar predeterminado" style="background-image:url(/assets/mobile/avatar-cache/2a3ef9ec93f8f4e50c24f8e0f3a92b9d7808fc2f0aa698e8de3c2b91bcf2034e.head-v2.png);"></div>
                                        <input type="text" id="loginUsername" class="hityInput" placeholder="Nombre de usuario o email" autocomplete="username">
                                    </div>
                                </div>

                                <div class="hityFormGroup">
                                    <label for="loginPassword" class="hityFieldLabel">Contraseña</label>
                                    <div class="hityInputWrap">
                                        <img src="/assets/img/auth/password.svg" class="hityInputIcon" alt="Contraseña">
                                        <input type="password" id="loginPassword" class="hityInput" placeholder="Tu contraseña secreta" autocomplete="current-password">
                                    </div>
                                </div>

                                <div class="hityExtraRow">
                                    <button type="button" id="forgotPasswordLink" class="hityForgotLink">¿Olvidaste tu contraseña?</button>
                                </div>

                                <button type="button" id="btnLoginAction" class="hityMmoBtn hityBtnLogin">
                                    <img src="/assets/img/auth/login.svg" alt=""> Entrar al mundo
                                </button>

                                <div class="hitySwitchFooter">
                                    ¿Nuevo en el continente de Hitty?
                                    <button type="button" class="switchRegisterLink">Crear personaje gratis</button>
                                </div>
                            </div>

                            <!-- FORMULARIO 2: CREAR PERSONAJE (REGISTRO) -->
                            <div id="registerPanel" class="hityFormPanel" role="tabpanel" aria-labelledby="tabRegisterBtn">
                                <p class="hityRegisterIntro">
                                    Elige tu nombre y comienza tu aventura.
                                </p>

                                <div class="hityFormGroup">
                                    <label for="registerUsername" class="hityFieldLabel">Nombre de Personaje</label>
                                    <div class="hityInputWrap">
                                        <img src="/assets/img/auth/user.svg" class="hityInputIcon" alt="Personaje">
                                        <input type="text" id="registerUsername" class="hityInput" placeholder="Ej: Arthas, PixelHero..." maxlength="15" autocomplete="off">
                                    </div>
                                </div>

                                <div class="hityFormGroup">
                                    <label for="registerPassword" class="hityFieldLabel">Contraseña (incluye al menos 5 minúsculas)</label>
                                    <div class="hityInputWrap">
                                        <img src="/assets/img/auth/password.svg" class="hityInputIcon" alt="Clave">
                                        <input type="password" id="registerPassword" class="hityInput" placeholder="Escribe tu contraseña" autocomplete="new-password" minlength="5" maxlength="72">
                                    </div>
                                </div>

                                <div class="hityFormGroup">
                                    <label for="registerRepassword" class="hityFieldLabel">Confirmar Contraseña</label>
                                    <div class="hityInputWrap">
                                        <img src="/assets/img/auth/confirm.svg" class="hityInputIcon" alt="Confirmar">
                                        <input type="password" id="registerRepassword" class="hityInput" placeholder="Repite la contraseña" autocomplete="new-password" minlength="5" maxlength="72">
                                    </div>
                                </div>

                                <div class="hityCheckboxRow">
                                    <input type="checkbox" id="registerCgu" checked>
                                    <label for="registerCgu">Acepto los <a href="/cgu" target="_blank">términos y condiciones</a> de Hitty.</label>
                                </div>

                                <button type="button" id="btnRegisterAction" class="hityMmoBtn hityBtnRegister">
                                    <img src="/assets/img/auth/create.svg" alt=""> Comenzar aventura
                                </button>

                                <div class="hitySwitchFooter">
                                    ¿Ya tienes un personaje creado?
                                    <button type="button" class="switchLoginLink">Iniciar sesión</button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Inicialización del módulo JavaScript -->
    <script type="module">
        import { HityAuth } from '/website/index/hity-auth.js?v=<?= time(); ?>';
        new HityAuth();
    </script>
</body>

</html>
