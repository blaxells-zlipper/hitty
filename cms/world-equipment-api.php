<?php
declare(strict_types=1);
require_once __DIR__.'/website/global/global.php';
require_once __DIR__.'/world/engine/Equipment.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
$action=(string)($_GET['action']??'state');
try {
    $equipment=new Equipment($pdo);
    if(in_array($action,['definitions','figuredata'],true)&&$_SERVER['REQUEST_METHOD']==='GET'){
        // Public sprite definitions contain no account, balance or ownership data.
        if(($_SERVER['HTTP_ORIGIN']??'')===rtrim(NITRO_URL,'/'))header('Access-Control-Allow-Origin: '.rtrim(NITRO_URL,'/'));
        echo json_encode($action==='figuredata'?$equipment->figureData():$equipment->definitions(),JSON_THROW_ON_ERROR);exit;
    }
    if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}$userManager->checkUserAccess();$uid=(int)$userSID;
    $body=[];if($_SERVER['REQUEST_METHOD']==='POST'){
        $body=json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);
        if(empty($_SESSION['world_csrf'])||!hash_equals($_SESSION['world_csrf'],(string)($body['csrf']??''))){http_response_code(403);exit(json_encode(['error'=>'Recarga el cliente para renovar tu sesión.']));}
    }elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    $data=$_SERVER['REQUEST_METHOD']==='GET'?match($action){'catalog'=>$equipment->catalog($uid,$_GET),'appearance-options'=>$equipment->appearanceOptions($uid),'state'=>$equipment->state($uid),default=>throw new DomainException('Acción no válida.')}:match($body['action']??''){
        'appearance'=>$equipment->appearance($uid,(array)($body['traits']??[])),
        'buy'=>$equipment->buy($uid,(string)($body['key']??''),isset($body['color'])?(int)$body['color']:null,(string)($body['request']??''),isset($body['hex'])?(string)$body['hex']:null),
        'equip'=>$equipment->equip($uid,(int)($body['id']??0),(string)($body['slot']??''),false),
        'unequip'=>$equipment->equip($uid,(int)($body['id']??0),(string)($body['slot']??''),true),
        default=>throw new DomainException('Acción no válida.')};
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(DomainException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Hitty equipment: '.$e);http_response_code(500);echo json_encode(['error'=>'No se pudo actualizar tu equipo. Inténtalo de nuevo.']);}
