<?php
require_once __DIR__.'/website/global/global.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if(!$userManager->checkSessionPlayerId()){http_response_code(401);exit(json_encode(['error'=>'Inicia sesión para jugar.']));}
$userManager->checkUserAccess();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit(json_encode(['error'=>'Usa POST.']));}
try {
    $raw=file_get_contents('php://input',false,null,0,4097);
    if(strlen($raw)>4096)throw new InvalidArgumentException('Solicitud demasiado grande.');
    $body=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
    if(!is_array($body))throw new InvalidArgumentException('Solicitud no válida.');
    if(empty($_SESSION['world_csrf'])||!is_string($body['csrf']??null)||!hash_equals($_SESSION['world_csrf'],$body['csrf'])){http_response_code(403);exit(json_encode(['error'=>'Recarga el hotel para renovar la sesión.']));}
    if(!is_string($body['action']??null)||strlen($body['action'])>16)throw new InvalidArgumentException('Acción no válida.');
    $now=microtime(true);
    $rate=$_SESSION['battleball_rate']??['time'=>$now,'count'=>0];
    if($now-$rate['time']>1)$rate=['time'=>$now,'count'=>0];
    if(++$rate['count']>30){http_response_code(429);exit(json_encode(['error'=>'Espera un momento.']));}
    $_SESSION['battleball_rate']=$rate;
    $uid=(int)$userSID;
    $q=$pdo->prepare('SELECT id,username,look FROM users WHERE id=?');$q->execute([$uid]);$u=$q->fetch(PDO::FETCH_ASSOC);
    if(!$u)throw new RuntimeException('Cuenta no disponible.');
    session_write_close();
 $key=getenv('HITTY_BATTLEBALL_BRIDGE_KEY');
 $port=filter_var(getenv('HITTY_BATTLEBALL_BRIDGE_PORT') ?: 18135,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]);
 if(!$key || !$port)throw new RuntimeException('El complemento Battle Ball no está configurado.');
 $request=json_encode([
   'user'=>['id'=>$uid,'name'=>$u['username']??'','figure'=>$u['look']??''],
   'input'=>$body
 ],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 $bridge=curl_init("http://127.0.0.1:$port/battleball");
 curl_setopt_array($bridge,[
   CURLOPT_POST=>true,
   CURLOPT_POSTFIELDS=>$request,
   CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Hitty-BattleBall-Key: '.$key],
   CURLOPT_RETURNTRANSFER=>true,
   CURLOPT_CONNECTTIMEOUT_MS=>500,
   CURLOPT_TIMEOUT_MS=>2000,
 ]);
 try {
   $answer=curl_exec($bridge);
   $status=(int)curl_getinfo($bridge,CURLINFO_RESPONSE_CODE);
 } finally {
   curl_close($bridge);
 }
 if(!is_string($answer)||!in_array($status,[200,422],true))throw new RuntimeException('El complemento Battle Ball no respondió.');
 json_decode($answer,true,32,JSON_THROW_ON_ERROR);
 http_response_code($status);
 echo $answer;
}catch(InvalidArgumentException|JsonException $e){http_response_code(422);echo json_encode(['error'=>'Solicitud de BattleBall no válida.']);}
catch(Throwable $e){error_log('BattleBall: '.$e->getMessage());http_response_code(503);echo json_encode(['error'=>'No se pudo abrir BattleBall. Inténtalo de nuevo.']);}
