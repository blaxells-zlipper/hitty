<?php
require_once __DIR__.'/website/global/global.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}
$userManager->checkUserAccess();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit(json_encode(['error'=>'Solicitud no válida.']));}
$body=json_decode(file_get_contents('php://input'),true)??[];
if(empty($_SESSION['world_csrf'])||!hash_equals((string)$_SESSION['world_csrf'],(string)($body['csrf']??''))){http_response_code(403);exit(json_encode(['error'=>'Sesión caducada. Recarga el cliente.']));}
require_once __DIR__.'/world/engine/RpgIdentity.php';
if(!RpgIdentity::get($pdo,(int)$userSID)['class']){http_response_code(403);exit(json_encode(['error'=>'Elige tu clase antes de entrar al mundo.']));}
$meta=json_decode(file_get_contents(__DIR__.'/world/nitro-world.json'),true);
$room=(int)($meta['roomId']??0);
if(!$room){http_response_code(503);exit(json_encode(['error'=>'El mundo se está preparando.']));}
require_once __DIR__.'/world/NitroGate.php';
$admission=NitroGate::reserve($pdo,(int)$userSID,(int)$pdo->query('SELECT COUNT(*) FROM world_nitro_presence')->fetchColumn());
if(!$admission['admitted']){exit(json_encode(['admitted'=>false,'position'=>$admission['position']]));}
$x=(int)($meta['spawnX']??160);$y=(int)($meta['spawnY']??160);
$pdo->prepare('INSERT INTO world_nitro_arrivals(user_id,room_id,x,y) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id),x=VALUES(x),y=VALUES(y)')->execute([(int)$userSID,$room,$x,$y]);
echo json_encode(['admitted'=>true,'roomId'=>$room,'x'=>$x,'y'=>$y]);
