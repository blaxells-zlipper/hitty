<?php
require_once __DIR__ . '/website/global/global.php';
if (!$userManager->checkSessionPlayerId()) { header('Location: /index'); exit; }
$userManager->checkUserAccess();
require_once __DIR__.'/world/engine/RpgIdentity.php';
require_once __DIR__.'/world/engine/Equipment.php';
$_SESSION['world_csrf']??=bin2hex(random_bytes(24));
if(!RpgIdentity::get($pdo,(int)$userSID)['class']){require __DIR__.'/world/class-choice.php';exit;}
(new Equipment($pdo))->seed((int)$userSID);
$settings = json_decode((string)file_get_contents(__DIR__ . '/world/nitro-world.json'), true);
$spawnX=(int)($settings['spawnX']??160);$spawnY=(int)($settings['spawnY']??160);
$worldId = (int)($settings['roomId'] ?? 0);
if (!$worldId) { http_response_code(503); exit('El mundo se está preparando.'); }
$roomId = $worldId;
require_once __DIR__ . '/world/NitroHomes.php';
NitroHomes::givePermit($pdo,(int)$userSID);
$plot = $pdo->prepare('SELECT * FROM world_nitro_homes WHERE user_id=?');
$plot->execute([(int)$userSID]);$plot=$plot->fetch(PDO::FETCH_ASSOC);
$mode=$_GET['room'] ?? '';
$atHome = $mode === 'home' || ($mode === '' && $plot);
$last=$pdo->prepare('SELECT * FROM world_last_positions WHERE user_id=?');$last->execute([(int)$userSID]);$last=$last->fetch(PDO::FETCH_ASSOC);
$resume=false;
if($mode===''){
    require_once __DIR__.'/world/WorldEntry.php';
    $destination=WorldEntry::resolve($pdo,(int)$userSID,$worldId,$spawnX,$spawnY);
    WorldEntry::prepare($pdo,(int)$userSID,$destination);
    $roomId=$destination['roomId'];$atHome=$destination['atHome'];$resume=true;
}
if ($atHome&&!$resume) {
    $roomId = $plot ? (int)$plot['home_room_id'] : NitroHomes::ownRoom($pdo,(int)$userSID,(string)$userManager->getUserColumn((int)$userSID,'username'));
} elseif($mode==='plaza') {
    $roomId=$worldId;
    $pdo->prepare('INSERT INTO world_nitro_arrivals(user_id,room_id,x,y) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id),x=VALUES(x),y=VALUES(y)')->execute([(int)$userSID,$roomId,$spawnX,$spawnY]);
} elseif($mode==='world' && $last&&(int)$last['world_id']===$worldId) {
    $roomId=$worldId;$pdo->prepare('INSERT INTO world_nitro_arrivals(user_id,room_id,x,y) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id),x=VALUES(x),y=VALUES(y)')->execute([(int)$userSID,$roomId,(int)$last['world_x'],(int)$last['world_y']]);
} elseif($mode==='world' && $plot) {
    $roomId=(int)$plot['chunk_room_id'];
    $pdo->prepare('INSERT INTO world_nitro_arrivals(user_id,room_id,x,y) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id),x=VALUES(x),y=VALUES(y)')->execute([(int)$userSID,$roomId,(int)$plot['x'],(int)$plot['y']+4]);
}
$capacity = $pdo->prepare('SELECT users, users_max FROM rooms WHERE id = ?');
$capacity->execute([$roomId]);
$room = $capacity->fetch(PDO::FETCH_ASSOC);
if (!$room) { http_response_code(503); exit('El mundo no está disponible.'); }
$worldOnline = (int)$pdo->query('SELECT COUNT(*) FROM world_nitro_presence')->fetchColumn();
$admission = ['admitted' => true, 'position' => 0];
if (!$atHome || $plot) {
    require_once __DIR__ . '/world/NitroGate.php';
    $admission = NitroGate::reserve($pdo, (int)$userSID, $worldOnline);
}
$full = !$admission['admitted'] || ($atHome && (int)$room['users'] >= (int)$room['users_max']);
if (!$full) {
    $ticket = 'HittyWorld-' . bin2hex(random_bytes(24));
    $userManager->updateUser((int)$userSID, 'auth_ticket', $ticket);
    $src = rtrim(NITRO_URL, '/') . '/index.html?' . http_build_query([
        'sso' => $ticket,
        'room' => $roomId,
        'uid' => (int)$userSID,
        'world' => 1,
    ], '', '&', PHP_QUERY_RFC3986);
}
$_SESSION['world_csrf']??=bin2hex(random_bytes(24));$csrf=$_SESSION['world_csrf'];
$nitroParts=parse_url(NITRO_URL);
$nitroOrigin=$nitroParts['scheme'].'://'.$nitroParts['host'].(isset($nitroParts['port'])?':'.$nitroParts['port']:'');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Hitty World</title>
  <style>
    html,body{margin:0;width:100%;height:100%;overflow:hidden;background:#101b29;font-family:Arial,sans-serif}
    iframe{display:block;width:100%;height:100%;border:0}
    .queue{display:grid;place-items:center;height:100%;color:#fff;text-align:center}.queue div{max-width:360px;padding:30px;background:#1d344a;border:2px solid #6896ab;border-radius:12px}.queue h1{font-size:24px}.queue p{line-height:1.5}
  </style>
</head>
<body>
  <?php if ($full): ?>
    <div class="queue"><div><h1><?= $atHome ? 'La sala está llena' : 'El mundo está lleno' ?></h1><p>Tu acceso se comprobará automáticamente hasta que quede un lugar.</p><p id="queue-count"><?= $atHome ? (int)$room['users'] . ' / ' . (int)$room['users_max'] : $worldOnline . ' / 100 · Puesto ' . (int)$admission['position'] ?></p></div></div>
    <script>setInterval(()=>location.reload(),5000)</script>
  <?php else: ?>
    <iframe src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>" title="Cliente original de Hitty" allow="fullscreen" allowfullscreen></iframe>
  <?php endif; ?>
  <script>window.HittyWorldMapConfig=<?= json_encode(['csrf'=>$csrf,'worldId'=>$worldId,'nitroOrigin'=>$nitroOrigin]) ?>;</script>
  <link rel="stylesheet" href="/world/map-rpg.css?v=18">
  <link rel="stylesheet" href="/world/identity.css?v=1"><link rel="stylesheet" href="/world/habbo-ui.css?v=2"><link rel="stylesheet" href="/world/identity-reference.css?v=1"><link rel="stylesheet" href="/world/map-reference.css?v=6">
  <script type="module" src="/world/identity.js?v=2"></script>
  <script type="module" src="/world/equipment-bridge.js?v=4"></script>
  <script type="module" src="/world/powers-bridge.js?v=7"></script>
  <script type="module" src="/world/power-bar-bridge.js?v=1"></script>
  <script type="module" src="/world/builder-bridge.js?v=1"></script>
  <script type="module" src="/world/pokemon-bridge.js?v=1"></script>
  <script type="module" src="/world/battleball-bridge.js?v=2"></script>
  <script type="module" src="/world/lido-bridge.js?v=3"></script>
  <script type="module" src="/world/reward-track-bridge.js"></script>
  <link rel="stylesheet" href="/world/logout.css?v=1">
  <script type="module" src="/world/logout.js?v=1"></script>
  <link rel="preload" as="image" href="/world/assets/atlas-frame.png">
  <script type="module" src="/world/map.js?v=31"></script>
  <link rel="stylesheet" href="/world/introduction.css?v=1">
  <script type="module" src="/world/introduction.js?v=1"></script>
  <script type="module" src="/world/navigation.js?v=5"></script>
  <script>
    let navigationDialog;
    function confirmNavigation(title,destination){
      if(navigationDialog)navigationDialog.remove();
      navigationDialog=document.createElement('div');
      navigationDialog.className='world-map';
      navigationDialog.innerHTML='<section class="world-map-panel world-navigation" role="dialog" aria-modal="true" aria-labelledby="navigation-title"><header class="world-map-header"><h2 id="navigation-title"></h2><button class="world-map-close" aria-label="Cerrar confirmación">×</button></header><p></p><footer><button class="navigation-cancel">Cancelar</button><button class="navigation-go">Ir ahora</button></footer></section>';
      navigationDialog.querySelector('h2').textContent=title;
      navigationDialog.querySelector('p').textContent=title==='Mi sala'?'¿Quieres ir a tu sala?':'¿Quieres volver al mundo?';
      const dismiss=()=>{navigationDialog?.remove();navigationDialog=null;};
      navigationDialog.querySelector('.world-map-close').onclick=dismiss;
      navigationDialog.querySelector('.navigation-cancel').onclick=dismiss;
      navigationDialog.querySelector('.navigation-go').onclick=()=>{dismiss();document.querySelector('iframe')?.contentWindow.postMessage({type:'hitty:request-plaza'},window.HittyWorldMapConfig.nitroOrigin);};
      navigationDialog.onkeydown=event=>{if(event.key==='Escape')dismiss();};
      document.body.append(navigationDialog);
      navigationDialog.querySelector('.navigation-go').focus();
    }
    window.addEventListener('message',event=>{
      const frame=document.querySelector('iframe');
      if(!frame || event.source!==frame.contentWindow || event.origin!==new URL(frame.src).origin)return;
      if(event.data?.type==='hitty:home')location.href='/world';
      if(event.data?.type==='hitty:world')confirmNavigation('Volver al mundo','/world?room=world');
    });
  </script>
</body>
</html>
