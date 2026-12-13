<?php
// Transitional enemy AI/encounter snapshot. Player casts and mana use Godot.
require_once __DIR__.'/website/global/global.php';
require_once __DIR__.'/world/engine/WorldCombat.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}
$userManager->checkUserAccess();$uid=(int)$userSID;
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit(json_encode(['error'=>'Método no permitido.']));}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$room=(int)json_decode(file_get_contents(__DIR__.'/world/nitro-world.json'),true)['roomId'];
$q=$pdo->prepare('SELECT room_id FROM world_last_positions WHERE user_id=?');$q->execute([$uid]);$current=(int)$q->fetchColumn();
if(WorldDungeon::config($pdo,$current))$room=$current;
echo json_encode(['combat'=>WorldCombat::snapshot($pdo,$room,$uid)],JSON_UNESCAPED_UNICODE);
