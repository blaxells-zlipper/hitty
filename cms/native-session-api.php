<?php
declare(strict_types=1);
// Native Godot session bootstrap: no HTML page, iframe or browser client.
require_once __DIR__.'/website/global/global.php';
require_once __DIR__.'/world/engine/RpgIdentity.php';
require_once __DIR__.'/world/engine/Equipment.php';
require_once __DIR__.'/world/NitroHomes.php';
require_once __DIR__.'/world/NitroGate.php';
require_once __DIR__.'/world/WorldEntry.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit(json_encode(['error'=>'Solicitud no válida.']));}
if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}
$userManager->checkUserAccess();
$uid=(int)$userSID;
$_SESSION['world_csrf']??=bin2hex(random_bytes(24));
try {
    $identity=RpgIdentity::get($pdo,$uid);
    if(!$identity['class'])exit(json_encode(['requiresClass'=>true,'csrf'=>$_SESSION['world_csrf']]));
    (new Equipment($pdo))->seed($uid);
    NitroHomes::givePermit($pdo,$uid);
    $settings=json_decode((string)file_get_contents(__DIR__.'/world/nitro-world.json'),true,512,JSON_THROW_ON_ERROR);
    $world=(int)($settings['roomId']??0);
    if(!$world)throw new RuntimeException('El mundo se está preparando.');
    $destination=WorldEntry::resolve($pdo,$uid,$world,(int)($settings['spawnX']??160),(int)($settings['spawnY']??160));
    $q=$pdo->prepare('SELECT users,users_max FROM rooms WHERE id=?');$q->execute([$destination['roomId']]);$room=$q->fetch(PDO::FETCH_ASSOC);
    if(!$room)throw new RuntimeException('La sala no está disponible.');
    $admission=['admitted'=>true,'position'=>0];
    $q=$pdo->prepare('SELECT 1 FROM world_nitro_homes WHERE user_id=?');$q->execute([$uid]);$hasPlot=(bool)$q->fetchColumn();
    if(!$destination['atHome']||$hasPlot)$admission=NitroGate::reserve($pdo,$uid,(int)$pdo->query('SELECT COUNT(*) FROM world_nitro_presence')->fetchColumn());
    if(!$admission['admitted']||($destination['atHome']&&(int)$room['users']>=(int)$room['users_max'])){
        exit(json_encode(['queued'=>true,'position'=>$admission['position'],'csrf'=>$_SESSION['world_csrf']]));
    }
    WorldEntry::prepare($pdo,$uid,$destination);
    $ticket='HittyGodot-'.bin2hex(random_bytes(24));
    $userManager->updateUser($uid,'auth_ticket',$ticket);
    $native=[];
    $nativePath=dirname(__DIR__,2).'/.local-hotel/private/godot-server.json';
    if(is_file($nativePath)){
        $nativeConfig=json_decode(file_get_contents($nativePath),true,512,JSON_THROW_ON_ERROR);
        $payload=base64_encode(json_encode(['uid'=>$uid,'expires'=>time()+60,'nonce'=>bin2hex(random_bytes(16))],JSON_THROW_ON_ERROR));
        $native=['url'=>'ws://127.0.0.1:'.(int)$nativeConfig['port'],'ticket'=>$payload.'.'.hash_hmac('sha256',$payload,$nativeConfig['secret'])];
    }
    echo json_encode(['ticket'=>$ticket,'roomId'=>$destination['roomId'],'worldId'=>$world,'csrf'=>$_SESSION['world_csrf'],'identity'=>$identity,'nativeBackend'=>$native],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
} catch(Throwable $e){
    error_log('Hitty native session: '.$e);
    http_response_code(503);
    echo json_encode(['error'=>'No se pudo preparar tu acceso. Inténtalo nuevamente.']);
}
