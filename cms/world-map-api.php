<?php
require_once __DIR__.'/website/global/global.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}
$userManager->checkUserAccess();$uid=(int)$userSID;
$meta=json_decode(file_get_contents(__DIR__.'/world/nitro-world.json'),true);$room=(int)$meta['roomId'];
require_once __DIR__.'/world/engine/WorldPortals.php';
WorldPortals::unlockForAdministrators($pdo,$room,$uid);
$q=$pdo->prepare('SELECT *,updated_at>NOW()-INTERVAL 15 SECOND AS fresh FROM world_last_positions WHERE user_id=?');$q->execute([$uid]);$position=$q->fetch(PDO::FETCH_ASSOC);
$q=$pdo->prepare('SELECT id,code,name,x,y,item_id FROM world_portals WHERE room_id=?');$q->execute([$room]);$portals=$q->fetchAll(PDO::FETCH_ASSOC);
$q=$pdo->prepare('SELECT portal_id FROM world_portal_unlocks WHERE user_id=?');$q->execute([$uid]);$unlocked=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
$active=null;if($position&&(int)$position['room_id']===$room&&(bool)$position['fresh']){foreach($portals as $p)if(abs((int)$position['x']-(int)$p['x'])+abs((int)$position['y']-(int)$p['y'])<=2){$active=(int)$p['id'];break;}}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $body=json_decode(file_get_contents('php://input'),true)??[];
 if(!hash_equals((string)($_SESSION['world_csrf']??''),(string)($body['csrf']??''))||empty($_SESSION['world_csrf'])){http_response_code(403);exit(json_encode(['error'=>'Sesión caducada. Recarga el cliente.']));}
 $target=(int)($body['target']??0);$valid=array_filter($portals,fn($p)=>(int)$p['id']===$target);
 if(!$active||!in_array($active,$unlocked,true)||!in_array($target,$unlocked,true)||!$valid){http_response_code(403);exit(json_encode(['error'=>'Visita ambos portales y acércate al portal de salida.']));}
 if($target===$active){http_response_code(422);exit(json_encode(['error'=>'Ya estás en este portal.']));}
 $pdo->prepare("INSERT INTO world_travel_requests(user_id,source_id,target_id,status,message,created_at) VALUES(?,?,?,'pending','',NOW()) ON DUPLICATE KEY UPDATE source_id=VALUES(source_id),target_id=VALUES(target_id),status='pending',message='',created_at=NOW()")->execute([$uid,$active,$target]);
 exit(json_encode(['ok'=>true,'message'=>'Preparando viaje…']));
}
require_once __DIR__.'/world/engine/ProceduralWorld.php';
$q=$pdo->prepare('SELECT cx,cy FROM world_native_discoveries WHERE user_id=? AND room_id=?');$q->execute([$uid,$room]);$cells=$q->fetchAll(PDO::FETCH_ASSOC);$known=[];
foreach($cells as &$cell){$cell['cx']=(int)$cell['cx'];$cell['cy']=(int)$cell['cy'];$cell['biome']=ProceduralWorld::biomeAt($cell['cx']*32+16,$cell['cy']*32+16);$known[$cell['cx'].','.$cell['cy']]=true;}unset($cell);
$visible=[];foreach($portals as $p)if(in_array((int)$p['id'],$unlocked,true)||isset($known[intdiv((int)$p['x'],32).','.intdiv((int)$p['y'],32)])){$p['id']=(int)$p['id'];$p['x']=(int)$p['x'];$p['y']=(int)$p['y'];$p['unlocked']=in_array($p['id'],$unlocked,true);$visible[]=$p;}
$q=$pdo->prepare('SELECT status,message FROM world_travel_requests WHERE user_id=?');$q->execute([$uid]);$travel=$q->fetch(PDO::FETCH_ASSOC);
require_once __DIR__.'/world/engine/RpgProfile.php';
require_once __DIR__.'/world/engine/RpgIdentity.php';
require_once __DIR__.'/world/engine/WorldClock.php';
$combatRoom=$position&&WorldDungeon::config($pdo,(int)$position['room_id'])?(int)$position['room_id']:$room;
$mounts=$pdo->query('SELECT mounted_room AS roomId,mounted_unit AS unit,mounted_pet_unit AS petUnit FROM world_rpg_identity WHERE mounted=1')->fetchAll(PDO::FETCH_ASSOC);
$nativeRpg=($_GET['nativeRpg']??'')==='1';
$nativeCombat=($_GET['nativeCombat']??'')==='1';
foreach($mounts as &$mount){foreach($mount as &$value)$value=(int)$value;unset($value);$mount['speed']=1.3;}unset($mount);
echo json_encode(['mounts'=>$mounts,'size'=>(int)$meta['size'],'width'=>(int)($meta['width']??$meta['size']),'height'=>(int)($meta['height']??$meta['size']),'chunkSize'=>32,'roomId'=>$room,'position'=>$position,'cells'=>$cells,'profile'=>$nativeRpg?null:RpgProfile::get($pdo,$uid,count($cells)),'combat'=>$nativeCombat?null:WorldCombat::snapshot($pdo,$combatRoom,$uid),'powerEvents'=>$nativeRpg?[]:RpgProfile::events($pdo,$combatRoom,$uid),'identity'=>RpgIdentity::get($pdo,$uid),'portalCount'=>count($portals),'unlockedCount'=>count(array_filter($portals,fn($p)=>in_array((int)$p['id'],$unlocked,true))),'portals'=>$visible,'activePortal'=>$active,'travel'=>$travel,'clock'=>WorldClock::snapshot()],JSON_UNESCAPED_UNICODE);
