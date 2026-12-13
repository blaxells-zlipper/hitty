<?php
require_once __DIR__ . '/website/global/global.php';
?>
<!DOCTYPE html>
<html class="webHtml <?= $userManager->userTheme(); ?>" lang="es">

<head>
    <title><?= SITE_NAME; ?> - Términos y condiciones de uso</title>
    <meta charset="utf-8">
    <meta name="robots" content="index,follow,all" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="turbolinks-cache-control" content="no-cache">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="apple-mobile-web-app-title" content="<?= SITE_NAME; ?>">
    <meta name="application-name" content="<?= SITE_NAME; ?>">
    <link rel="canonical" href="<?= SITE_URL; ?>/" hreflang="es-ES" />
    <meta name="Habbo" content="Habbo" />
    <meta name="<?= SITE_NAME; ?>" content="<?= SITE_NAME; ?>" />
    <meta name="identifier-url" content="<?= SITE_URL; ?>/" />
    <meta name="category" content="Habbo">
    <meta name="Author" content="Mirlyn" />
    <meta name="Copyright" content="<?= SITE_NAME; ?>" />
	<meta name="google-site-verification" content="<?= GOOGLE_VERIFICATION; ?>" />
    <meta name="theme-color" content="#ffb515">
	<meta name="description" content="<?= SITE_NAME; ?> es una comunidad virtual y juego en línea totalmente gratuito donde podrás conocer nuevas personas y hacer nuevos amigos.">
    <meta name="keywords" content="<?= SITE_NAME; ?>, Habbo, Habbocity, Habboz, Habbix, Wibbo, retro habbo, habbo retro, juego como habbo">
    <meta property="og:title" content="<?= SITE_NAME; ?> - Nuevo mundo Habbo">
    <meta property="og:description" content="<?= SITE_NAME; ?> es una comunidad virtual y juego en línea totalmente gratuito donde podrás conocer nuevas personas y hacer nuevos amigos.">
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
                "reviewBody": "¡Me encanta <?= SITE_NAME; ?>! La comunidad es increíble y la experiencia de juego es fantástica. ¡Regístrate ahora en <?= SITE_URL; ?>/register!"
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
    <div class="webContainer cguContainer">
        <div class="mobileSupportBackbar mobileSupportStaticBackbar">
            <a href="/support" class="mobileSupportBack" aria-label="Volver">‹</a>
            <span>Términos y condiciones</span>
        </div>

        <style>
            #con3 u {
                font-size: 120%;
            }
        </style>

        <div class="center centerLarge centerFull centerCenter">

            <div class="content" style="padding: 0 20px">
                <h1 id="con1">Términos y condiciones generales de uso en <strong><?= SITE_NAME; ?></strong></h1>
                <div id="con2">
                    <p class="cguIntro">
                        Por favor, lee atentamente las presentes disposiciones que rigen el uso del sitio web
                        (en adelante denominadas las "Condiciones de Uso").
                        El acceso al Sitio y a los servicios ofrecidos está reservado a personas mayores de 15 años.
                    </p>
                </div>
                <div id="con3">
                    <br>
                    <p>
                        <strong>
                            Si tienes menos de 18 años, solicita a tus padres o tutores legales que te expliquen
                            los términos o conceptos que no comprendas y que validen contigo la decisión
                            de aceptar en su totalidad estas Condiciones de Uso.
                        </strong>
                    </p>
                    <br>
                    <h2 class="cguSubtitle">1 - Responsabilidades y obligaciones</h2>

                    <p><u>Artículo 1.1:</u> <?= SITE_NAME; ?> utiliza recursos de diseño y temática inspirados en el universo virtual Habbo y ofrece a sus usuarios una alternativa comunitaria gratuita. La finalidad de esta plataforma es brindar una experiencia recreativa enriquecida mediante la gestión directa de su propia comunidad y una economía virtual accesible sin coste obligatorio. <?= SITE_NAME; ?> es un proyecto sin fines de lucro: los ingresos por donaciones o compras opcionales se reinvierten en el mantenimiento de servidores, estabilidad de red y creación de nuevos contenidos. El cliente de juego se basa en el emulador Arcturus y la interfaz Nitro V2 de código abierto.
                        <a target="_blank" style="color: #00b1ff" href="https://github.com/billsonnn/nitro-react">Consultar el código fuente de NITRO V2</a>
                    </p><br>

                    <p><u>Artículo 1.2:</u> Cualquier comunicación o requerimiento oficial dirigido a <?= SITE_NAME; ?> por parte de Sulake Corporation u organismos autorizados deberá ser remitido a través de canales directos y verificables con los administradores de <?= SITE_NAME; ?>. Nos reservamos el derecho de validar la autenticidad de los remitentes antes de gestionar cualquier solicitud para evitar intentos de suplantación.
                    </p><br>

                    <p><u>Artículo 1.3:</u> Con respecto a la protección de menores, <?= SITE_NAME; ?> cuenta con un equipo de moderación activo para salvaguardar la convivencia comunitaria. Dicha moderación aplica sanciones inmediatas ante cualquier conducta que contravenga nuestras normas. La seguridad de los usuarios es primordial y se combate activamente cualquier intento de acoso o conducta inapropiada mediante herramientas de supervisión dentro de los límites técnicos aplicables.</p><br>

                    <p><u>Artículo 1.4:</u> Cualquier persona o colaborador externo que preste apoyo técnico o creativo a <?= SITE_NAME; ?> lo hace de manera voluntaria y en el marco de sus habilidades técnicas generales sin relación societaria directa.</p><br>

                    <p><u>Artículo 1.5:</u> El proyecto <?= SITE_NAME; ?> opera como un espacio de entretenimiento comunitario para los aficionados a los mundos virtuales. Si en algún momento se presentara una notificación fehaciente y legítima de derechos de autor por parte de los titulares oficiales, nos comprometemos a tomar las medidas oportunas con la mayor diligencia.</p><br>

                    <p><u>Artículo 1.6:</u> Todos los concursos y eventos organizados en <?= SITE_NAME; ?> que involucren recompensas o premios especiales están sujetos a sus propias bases y directrices, las cuales se detallan en cada publicación correspondiente. Para verificar la legitimidad de las entregas, se podrá solicitar a los ganadores una confirmación gráfica con fines de difusión comunitaria.</p><br>

                    <p><u>Artículo 1.7:</u> Las canciones y temas musicales accesibles mediante la rocola o reproductores en el juego son emitidos con fines estrictamente ambientales y no constituyen venta de material sonoro. No se permite ni se facilita la descarga de archivos musicales protegidos.</p><br>

                    <p><u>Artículo 1.8:</u> Si un usuario olvida su contraseña para acceder a <?= SITE_NAME; ?>, deberá indicar su nombre de usuario y la dirección de correo electrónico vinculada a la cuenta. Se remitirá un código de verificación para restablecer la contraseña. Si el usuario no tiene acceso a su correo registrado o no lo recuerda, no será posible recuperar el acceso a dicha cuenta por motivos de seguridad.</p><br>

                    <p>
                        <u>Artículo 1.9:</u> El equipo de <?= SITE_NAME; ?> vela continuamente por la seguridad de la comunidad frente a intentos de fraude o estafa. El equipo de moderación podrá intervenir de oficio si detecta conductas irregulares y tomar las medidas necesarias para restablecer el orden comunitario.
                    </p><br>

                    <p>
                        <u>Artículo 1.10:</u> <?= SITE_NAME; ?> pone a disposición herramientas de seguridad adicionales, tales como el código PIN y la autenticación en dos pasos (2FA), para prevenir accesos no autorizados. En caso de pérdida de bienes por negligencia en el resguardo de credenciales, no se garantiza el reembolso de artículos virtuales.
                    </p><br>

                    <p>
                        <u>Artículo 1.11:</u> Los usuarios tienen derecho a consultar o solicitar la supresión de sus datos personales almacenados conforme a las normativas de protección de datos aplicables, contactando mediante el correo vinculado a la cuenta.
                    </p><br>

                    <p><u>Artículo 1.12:</u> Escala de sanciones aplicables a fraudes y estafas en el juego: Primera falta leve: suspensión temporal de 7 días y sanción económica en créditos del juego. Primera falta grave: suspensión de 14 a 30 días. Reincidencia: suspensión prolongada o permanente con retirada de objetos involucrados en la infracción. Tercera falta o falta extrema: expulsión definitiva y bloqueo de acceso.
                    </p><br>

                    <p>
                        <u>Artículo 1.13:</u> Queda terminantemente prohibida la compra, venta o intercambio de cuentas, créditos, furnis o cualquier elemento del juego a cambio de dinero real. Las cuentas involucradas serán suspendidas de manera permanente.
                    </p><br>

                    <p><u>Artículo 1.14:</u> La adquisición voluntaria de ventajas estéticas o rangos en <?= SITE_NAME; ?> no exime al usuario del cumplimiento estricto de las normas comunitarias ni le otorga privilegios de impunidad frente a sanciones.
                    </p><br>

                    <p><u>Artículo 1.15:</u> La administración se reserva el derecho de sancionar, retirar bienes ilícitos o suspender temporal o definitivamente cuentas principales y asociadas en caso de vulneración flagrante del reglamento.
                    </p>
                    <br>

                    <h2 class="cguSubtitle">2 – Condiciones de la tienda y aportaciones</h2>

                    <p><u>Artículo 2.1:</u> <?= SITE_NAME; ?> dispone de una tienda virtual donde los usuarios pueden obtener elementos opcionales y ventajas estéticas dentro del juego. La participación en la tienda es enteramente voluntaria y no es indispensable para disfrutar de la experiencia de juego completa. Las aportaciones recibidas se destinan al sostenimiento de la infraestructura, dominios y servidores. Los pagos son gestionados por pasarelas de pago externas e independientes. Los menores de 18 años deben contar con la expresa autorización de sus progenitores antes de realizar cualquier aportación.</p><br>

                    <p><u>Artículo 2.2:</u> En caso de incidencia técnica durante una recarga imputable a la plataforma, el usuario podrá comunicarse a través del soporte oficial en un plazo razonable con el comprobante de la transacción a <b>contact.support@hitty.ovh</b> para verificar y acreditar el beneficio correspondiente.</p><br>

                    <p><u>Artículo 2.3:</u> Al tratarse de contenidos y servicios digitales de suministro inmediato y ejecución instantánea en el juego, el usuario acepta de forma expresa la entrega inmediata del bien virtual adquirido.</p><br>

                    <p><u>Artículo 2.4:</u> Las compensaciones por incidencias técnicas comprobadas se gestionarán mediante acreditación del producto virtual o cupones internos. No habrá devoluciones monetarias en caso de interrupción del servicio ajena o cierre definitivo de la plataforma.</p><br>

                    <p><u>Artículo 2.5:</u> Todos los bienes obtenidos en <?= SITE_NAME; ?> son estrictamente virtuales y no tienen valor monetario en el mundo real. El usuario es responsable del uso que dé a su cuenta y a los objetos asignados a ella.</p><br>

                    <p><u>Artículo 2.6:</u> La administración se reserva el derecho de ajustar, catalogar o actualizar objetos, placas o contenidos dentro del juego para preservar el equilibrio de la economía virtual y el correcto funcionamiento técnico.</p><br>

                    <p><u>Artículo 2.7:</u> Las donaciones voluntarias y traspasos de objetos entre usuarios son responsabilidad exclusiva de las partes. En caso de reclamo fundado por error evidente o transferencia fraudulenta, el usuario podrá reportarlo al soporte en un plazo máximo de 3 días para su debida evaluación.</p><br>

                    <h2 class="cguSubtitle">3 - Normas de conducta y convivencia</h2>
                    <p><u>Artículo 3.1:</u> El acceso y uso de <?= SITE_NAME; ?> implica la aceptación plena de todas las normas descritas en este documento y aquellas directrices de convivencia básicas que rigen la vida en comunidad.</p><br>

                    <p><u>Artículo 3.2:</u> Están prohibidos los insultos reiterados, el acoso, las amenazas, el chantaje y la solicitud de contraseñas o datos privados de otros jugadores. Los infractores serán sancionados inmediatamente.</p><br>

                    <p><u>Artículo 3.3:</u> Se prohíbe terminantemente cualquier conducta, conversación o intercambio de material de contenido sexual o explícito. La protección de los usuarios, especialmente los menores de edad, es prioritaria y su transgresión conlleva baneo permanente inmediato.</p><br>

                    <p><u>Artículo 3.4:</u> Está prohibido el aprovechamiento malicioso de fallos (bugs), la explotación de vulnerabilidades o el empleo de programas y scripts de terceros diseñados para manipular paquetes de red o alterar el funcionamiento del juego.</p><br>

                    <p><u>Artículo 3.5:</u> Queda estrictamente prohibido realizar publicidad o difusión de otros servidores, sitios externos o juegos similares a <?= SITE_NAME; ?>, ya sea en chats públicos, mensajes privados, foros o perfiles. La infracción conllevará el bloqueo permanente de la cuenta y la IP.</p><br>

                    <p><u>Artículo 3.6:</u> El sistema de llamadas de ayuda y alertas a los moderadores debe emplearse con responsabilidad. El envío repetido de falsas alertas o reportes sin fundamento será sancionado con advertencias y bloqueos temporales.</p><br>

                    <p><u>Artículo 3.7:</u> Los nombres de usuario, salas o grupos no deben contener vocabulario obsceno, discriminatorio, racista ni expresiones que atenten contra la dignidad humana. La administración podrá modificar o eliminar aquellos nombres que incumplan esta pauta.</p><br>

                    <p><u>Artículo 3.8:</u> Se prohíbe incitar a los usuarios a registrarse o trasladarse a plataformas externas de juego mediante cualquier tipo de mensaje directo o encubierto.</p><br>

                    <p><u>Artículo 3.9:</u> Está prohibido el uso indebido de multicuentas creado para alterar estadísticas, saturar el rendimiento del servidor o realizar flood/spam masivo.</p><br>

                    <p><u>Artículo 3.10:</u> La comercialización o intento de transacción de furnis, monedas o cuentas a cambio de dinero real o bienes físicos está penada con expulsión permanente del juego.</p><br>

                    <p><u>Artículo 3.11:</u> No se tolerará ningún acto de hostigamiento, difamación, discriminación por motivos de origen, género, orientación sexual, religión u opinión.</p><br>

                    <p><u>Artículo 3.12:</u> Se prohíbe realizar acciones destinadas a impedir el acceso de otros jugadores al juego o saturar deliberadamente salas comunitarias.</p><br>

                    <p><u>Artículo 3.13:</u> Está prohibido hacerse pasar por otro usuario, miembro del equipo de moderación o administrador del hotel.</p><br>

                    <p><u>Artículo 3.14:</u> Los usuarios deben atender y respetar las indicaciones impartidas por los miembros del equipo de moderación y administración durante eventos y situaciones de resolución de conflictos.</p><br>

                    <p><u>Artículo 3.15:</u> Queda prohibida la difusión de datos personales, imágenes privadas o información identificable de terceros sin su consentimiento explícito (doxing).</p><br>

                    <p><u>Artículo 3.16:</u> El uso de redes VPN anónimas, proxies o herramientas para evadir sanciones previas podrá ser motivo de restricción automática del acceso.</p><br>

                    <p><u>Artículo 3.17:</u> Se prohíbe estrictamente la apología del terrorismo, crímenes de odio, genocidios históricos o discursos violentos en cualquier canal de comunicación del hotel.</p><br>

                    <p><u>Artículo 3.18:</u> Cualquier alteración fraudulenta para conseguir placas, premios o posiciones en rankings mediante trampas acarreará la anulación de recompensas y sanciones a los implicados.</p><br>

                    <p><u>Artículo 3.19:</u> Los intentos de robo de cuentas, phishing o modificación ilegítima de bases de datos serán perseguidos con bloqueo total de acceso.</p><br>

                    <p><u>Artículo 3.20:</u> El equipo de administración cuenta con facultades de supervisión en salas y foros públicos para garantizar el cumplimiento de las normas y la seguridad del entorno virtual.</p><br>

                    <p><u>Artículo 3.21:</u> Los moderadores autorizados podrán acudir a cualquier sala pública o privada donde se haya generado un reporte de infracción para evaluar y resolver la situación.</p><br>

                    <h2 class="cguSubtitle">4 – Juegos de azar y dinámicas de apuestas</h2>

                    <p><u>Artículo 4.1:</u> Algunas actividades organizadas por la comunidad pueden incluir dinámicas basadas en el azar donde se apuesten furnis o diamantes del juego.</p><br>

                    <p><u>Artículo 4.2:</u> La participación en dinámicas de apuestas dentro del juego está reservada a personas mayores de 18 años.</p><br>

                    <p><u>Artículo 4.3:</u> Los objetos apostados pueden perderse como resultado natural de la dinámica de juego. No habrá compensación ni devolución por parte del hotel ante derrotas en apuestas.</p><br>

                    <p><u>Artículo 4.4:</u> Los juegos de azar dentro de <?= SITE_NAME; ?> no otorgan premios en dinero real. Todos los bienes ganados o apostados son puramente ficticios y carecen de valor comercial fuera de la plataforma.</p><br>

                    <p><u>Artículo 4.5:</u> Queda prohibida la creación de casinos o salas de juego clandestinas que no respeten las pautas de transparencia de la comunidad. Aquellas que generen estafas reiteradas serán cerradas.</p><br>

                    <p><u>Artículo 4.6:</u> <?= SITE_NAME; ?> se reserva el derecho de clausurar salas de apuestas que infrinjan la convivencia o incurran en prácticas fraudulentas.</p><br>

                    <h1 class="cguTitle">Política de protección de datos personales</h1>

                    <p>Puedes desactivar tu cuenta en cualquier momento desde los ajustes de tu perfil. Al hacerlo, tu información dejará de ser pública para el resto de usuarios. Los datos personales son tratados con confidencialidad y conforme a las mejores prácticas de seguridad digital. Para reactivar una cuenta previamente desactivada, basta con iniciar sesión con las credenciales originales.</p>

                    <p>Nos comprometemos a proteger la privacidad de los datos de nuestros miembros. Esta Política de Protección de Datos tiene como finalidad informarte de tus derechos y la forma en que se gestionan los datos técnicos necesarios para el funcionamiento del juego. Te recomendamos revisar periódicamente este documento.</p>

                    <p><?= SITE_NAME; ?> almacena la información indispensable para el funcionamiento de los servicios en servidores seguros. Al registrarte y hacer clic en aceptar, confirmas tu conformidad con el tratamiento técnico de tus datos según lo aquí indicado.</p>

                    <p>Los menores de edad deben contar con la orientación de sus padres o tutores antes de registrarse en la plataforma y compartir cualquier tipo de información.</p>

                    <p>Si tienes consultas acerca del tratamiento de tu cuenta o deseas ejercer tus derechos de acceso, rectificación o cancelación, puedes escribirnos por correo electrónico.</p><br>

                    <h2 class="cguSubtitle">Tu consentimiento</h2>
                    <p>El uso del Sitio y la creación de una cuenta de usuario implican la aceptación de esta Política de Privacidad y de las Condiciones Generales de Uso.</p><br>

                    <h2 class="cguSubtitle">Uso de datos personales</h2>
                    <p>Se consideran datos necesarios para la gestión del servicio tu nombre de usuario elegido, correo electrónico de recuperación, dirección IP de conexión por motivos de seguridad y, en su caso, preferencias de personalización en la web.</p>

                    <p>Los formularios del sitio indican claramente los campos obligatorios para el registro y los opcionales. Por motivos de seguridad y moderación, los registros de chat en espacios públicos pueden conservarse durante un periodo determinado para atender reportes.</p>

                    <p>Utilizamos cookies técnicas destinadas a recordar tu sesión activa, preferencias de interfaz (modo oscuro o claro) y rendimiento del portal. Puedes configurar tu navegador para bloquear cookies, si bien ciertas funcionalidades del sitio podrían requerirlas para operar con normalidad.</p><br>

                    <h2 class="cguSubtitle">Finalidades del tratamiento de datos</h2>
                    <p>Los datos técnicos se emplean para:</p><br>

                    <p>1. Garantizar el correcto funcionamiento de tu cuenta y los servicios del juego.</p><br>

                    <p>2. Permitirte interactuar en salas y enviar mensajes a amigos dentro del juego de forma segura.</p><br>

                    <p>3. Gestionar la seguridad, verificación de acceso y recuperación de contraseñas olvidadas.</p><br>

                    <p>4. Proporcionarte acceso a los eventos, noticias, foros y herramientas comunitarias.</p><br>

                    <p>5. Notificarte actualizaciones importantes de la plataforma o novedades sobre eventos.</p><br>

                    <p>6. Informarte sobre cambios relevantes en los términos y condiciones o políticas del sitio.</p><br>

                    <p>7. Analizar estadísticas generales de rendimiento para optimizar la velocidad y estabilidad del servidor.</p><br>

                    <p>8. Prevenir accesos no autorizados, fraudes, trampas y garantizar la seguridad de la comunidad.</p><br>

                    <p>9. Dar cumplimiento a requerimientos de seguridad y normativas aplicables.</p><br>

                    <h2 class="cguSubtitle">Comunicación de datos a terceros</h2>
                    <p>
                        No vendemos ni comercializamos datos personales a terceros. La información técnica únicamente es procesada por las herramientas internas del servidor y, en el caso de pagos voluntarios, por las pasarelas bancarias correspondientes que procesan de forma cifrada las transacciones.
                    </p><br>

                    <h2 class="cguSubtitle">Foro de debate y mensajería comunitaria</h2>
                    <p>
                        Los foros y mensajes públicos son visibles para la comunidad. Recuerda no publicar jamás información sensible como números de teléfono, direcciones reales ni contraseñas.
                    </p><br>

                    <h2 class="cguSubtitle">Derechos de acceso, rectificación y supresión</h2>
                    <p>
                        Puedes solicitar la actualización o supresión de tus datos de usuario contactándonos a través del correo oficial de soporte con la cuenta de email registrada.
                    </p><br>

                    <h2 class="cguSubtitle">Seguridad de la información</h2>
                    <p>
                        Aplicamos protocolos de cifrado y medidas de seguridad técnicas para proteger las contraseñas e información de las cuentas frente a accesos indebidos. Te recomendamos utilizar contraseñas complejas y activar la autenticación 2FA.
                    </p><br>

                    <h2 class="cguSubtitle">Modificaciones de las condiciones</h2>
                    <p>
                        <?= SITE_NAME; ?> podrá actualizar estas Condiciones Generales y Políticas de Privacidad cuando sea necesario. Cualquier modificación sustancial se anunciará en la portada o en la sección de noticias del sitio.
                    </p><br>

                    <h1 class="cguTitle">
                        Uso de cookies
                    </h1>

                    <p>
                        Al navegar por nuestro sitio web, aceptas el uso de cookies técnicas necesarias para el correcto funcionamiento de tu sesión y preferencias.
                    </p><br>

                    <h2 class="cguSubtitle">1 - ¿Qué es una cookie?</h2>
                    <p>
                        Una cookie es un pequeño archivo almacenado en tu navegador que permite recordar tus preferencias de navegación, sesión de usuario y tema visual para mejorar tu experiencia en visitas posteriores.
                    </p><br>

                    <h2 class="cguSubtitle">2 - ¿Por qué utilizamos cookies?</h2>
                    <p>
                        Utilizamos cookies para mantener tu sesión iniciada de manera segura, guardar tu elección de modo oscuro o claro y proteger tu cuenta frente a ataques automatizados.
                    </p><br>

                    <h2 class="cguSubtitle">3 - ¿Cómo gestionar o desactivar las cookies?</h2>
                    <p>
                        Puedes configurar las preferencias de cookies directamente desde el menú de opciones de tu navegador web habitual:
                    </p><br>

                    <p>
                        <a href="https://support.mozilla.org/es/kb/habilitar-y-deshabilitar-cookies-sitios-web-rastrear-preferencias" target="_blank"><u>Mozilla Firefox</u></a> -
                        <a href="https://support.google.com/chrome/answer/95647?hl=es" target="_blank"><u>Google Chrome</u></a> -
                        <a href="https://support.microsoft.com/es-es/windows/eliminar-y-administrar-cookies-168dab11-0753-043d-7c16-ede5947fc64d" target="_blank"><u>Microsoft Edge</u></a> -
                        <a href="https://support.apple.com/es-es/guide/safari/sfri11471/mac" target="_blank"><u>Safari</u></a> -
                        <a href="https://help.opera.com/en/latest/web-preferences/#cookies" target="_blank"><u>Opera</u></a>
                    </p><br>

                    <h1 class="cguTitle">Contacto y Soporte</h1>

                    <p> Para cualquier consulta, duda sobre las normas o solicitud de asistencia técnica, ponemos a tu disposición los siguientes canales de atención. Nuestro equipo procura responder en un plazo de 24 a 48 horas laborables. </p><br>

                    <h2 class="cguSubtitle">1 - Contacto por correo electrónico</h2>
                    <p> Puedes escribirnos directamente a nuestra casilla de soporte: <b>contact.support@hitty.ovh</b>. </p><br>

                    <h2 class="cguSubtitle">2 - Centro de ayuda y tickets</h2>
                    <p> También puedes abrir un ticket de asistencia a través del <a href="/support" style="color: #00b1ff;">Centro de Soporte</a> disponible en el hotel.</p><br>
                    <b>Última actualización: <strong>23/08/2026</strong>.</b>
                    <br>
                    <br>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
