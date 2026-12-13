<?php
declare(strict_types=1);
require_once __DIR__.'/website/global/global.php';
require_once __DIR__.'/world/engine/WorldPokemon.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
try{
 if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}$userManager->checkUserAccess();$uid=(int)$userSID;
 $action=(string)($_GET['action']??'snapshot');$body=[];
 if($_SERVER['REQUEST_METHOD']==='POST'){$body=json_decode(file_get_contents('php://input'),true,16,JSON_THROW_ON_ERROR);if(empty($_SESSION['world_csrf'])||!hash_equals($_SESSION['world_csrf'],(string)($body['csrf']??''))){http_response_code(403);exit(json_encode(['error'=>'Recarga el cliente.']));}}
 elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
 if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
 $data=$_SERVER['REQUEST_METHOD']==='GET'?match($action){'snapshot'=>WorldPokemon::snapshot($pdo,$uid),'collection'=>WorldPokemon::collection($pdo,$uid),default=>throw new DomainException('Acción no válida.')}:match($body['action']??''){
  'capture'=>WorldPokemon::capture($pdo,$uid,(int)($body['id']??0)),
  'equip'=>WorldPokemon::equip($pdo,$uid,(int)($body['id']??0)),
  'spawn'=>WorldPokemon::adminSpawn($pdo,$uid),default=>throw new DomainException('Acción no válida.')};
 echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(DomainException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('World Pokémon: '.$e);http_response_code(500);echo json_encode(['error'=>'No se pudo actualizar la mascota.']);}
