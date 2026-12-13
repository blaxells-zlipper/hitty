<?php
require_once __DIR__.'/website/global/global.php';
require_once __DIR__.'/world/engine/RpgIdentity.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión.']));}
$userManager->checkUserAccess();$uid=(int)$userSID;
if($_SERVER['REQUEST_METHOD']==='POST') {
    $body=json_decode(file_get_contents('php://input'),true)??[];
    if(empty($_SESSION['world_csrf'])||!hash_equals($_SESSION['world_csrf'],(string)($body['csrf']??''))){http_response_code(403);exit(json_encode(['error'=>'Recarga la página para renovar tu sesión.']));}
    try {
        switch($body['action']??'') {
            case 'class':RpgIdentity::choose($pdo,$uid,(string)($body['class']??''));break;
            case 'name-horse':RpgIdentity::nameHorse($pdo,$uid,(string)($body['name']??''));break;
            case 'mount':RpgIdentity::mount($pdo,$uid,($body['mounted']??false)===true);break;
            case 'power-order':RpgIdentity::savePowerOrder($pdo,$uid,$body['order']??null);break;
            default:throw new InvalidArgumentException('Acción no válida.');
        }
    } catch(InvalidArgumentException $e){http_response_code(422);exit(json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE));}
}
echo json_encode(RpgIdentity::get($pdo,$uid),JSON_UNESCAPED_UNICODE);
