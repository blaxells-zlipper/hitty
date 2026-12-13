<?php
require_once __DIR__.'/website/global/global.php';require_once __DIR__.'/world/engine/RoomBuilder.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}
$userManager->checkUserAccess();$uid=(int)$userSID;
if((int)$userManager->getUserColumn($uid,'rank')<RoomBuilder::ADMIN_RANK){http_response_code(403);exit(json_encode(['error'=>'Solo para administradores.']));}
try{
    RoomBuilder::install($pdo);
    if($_SERVER['REQUEST_METHOD']==='GET')$result=['admin'=>true,'job'=>RoomBuilder::job($pdo,$uid)];
    else{
        $body=json_decode(file_get_contents('php://input'),true)??[];if(empty($_SESSION['world_csrf'])||!hash_equals($_SESSION['world_csrf'],(string)($body['csrf']??''))){http_response_code(403);exit(json_encode(['error'=>'Recarga para renovar la sesión.']));}
        session_write_close();set_time_limit(600);
        if(($body['action']??'')==='cancel'){$q=$pdo->prepare("UPDATE world_room_build_jobs SET cancelled=1 WHERE user_id=? AND id=? AND status IN ('requested','designing','queued','building')");$q->execute([$uid,(int)($body['id']??0)]);$result=['job'=>RoomBuilder::job($pdo,$uid)];}
        elseif(($body['action']??'')==='build')$result=['job'=>RoomBuilder::enqueue($pdo,$uid,(int)($body['roomId']??0),(string)($body['prompt']??''))];
        else throw new InvalidArgumentException('Acción no válida.');
    }echo json_encode($result,JSON_UNESCAPED_UNICODE);
}catch(InvalidArgumentException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}
catch(RuntimeException $e){http_response_code(503);echo json_encode(['error'=>$e instanceof PDOException?'No se pudo consultar el constructor. Intenta nuevamente.':$e->getMessage()],JSON_UNESCAPED_UNICODE);}
catch(Throwable $e){http_response_code(503);echo json_encode(['error'=>'No se pudo procesar la construcción. Intenta nuevamente.'],JSON_UNESCAPED_UNICODE);}
