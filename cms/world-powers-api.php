<?php
require_once __DIR__.'/website/global/global.php';
require_once __DIR__.'/world/engine/RpgProfile.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}
$userManager->checkUserAccess();$uid=(int)$userSID;
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit(json_encode(['error'=>'Método no permitido.']));}
$body=json_decode(file_get_contents('php://input'),true)??[];
if(empty($_SESSION['world_csrf'])||!hash_equals($_SESSION['world_csrf'],(string)($body['csrf']??''))){http_response_code(403);exit(json_encode(['error'=>'Recarga el cliente.']));}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
try{if(!is_array($body['active']??null)||count($body['active'])>4)throw new DomainException('Poderes no válidos.');$result=($body['poll']??false)===true?RpgProfile::get($pdo,$uid,0):RpgProfile::powers($pdo,$uid,$body['active'],($body['activate']??false)===true,isset($body['cast'])&&is_int($body['cast'])?$body['cast']:null,isset($body['targetId'])&&is_int($body['targetId'])?$body['targetId']:null,isset($body['aim'])&&is_array($body['aim'])?$body['aim']:null);$room=(int)json_decode(file_get_contents(__DIR__.'/world/nitro-world.json'),true)['roomId'];$q=$pdo->prepare('SELECT room_id FROM world_last_positions WHERE user_id=?');$q->execute([$uid]);$current=(int)$q->fetchColumn();if(WorldDungeon::config($pdo,$current))$room=$current;$result['combat']=WorldCombat::snapshot($pdo,$room,$uid);if(isset($result['combat']['health']))$result['health']=$result['combat']['health'];$result['events']=RpgProfile::events($pdo,$room,$uid);echo json_encode($result,JSON_UNESCAPED_UNICODE);}
catch(DomainException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage(),'code'=>match($e->getCode()){WorldCombat::TARGET_UNAVAILABLE=>'target_unavailable',WorldCombat::OUT_OF_RANGE=>'out_of_range',WorldCombat::SANCTUARY=>'sanctuary',default=>null}],JSON_UNESCAPED_UNICODE);}
