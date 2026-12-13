<?php
declare(strict_types=1);
ini_set('memory_limit','256M');
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/app/src/Database.php';
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/engine/ProceduralWorld.php';
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/engine/WorldPopulation.php';
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/engine/WorldWildlife.php';
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/engine/WorldReservations.php';
$db=(new Database())->getConnection();$room=(int)($argv[1]??0);$cx=(int)($argv[2]??-1);$cy=(int)($argv[3]??-1);
$q=$db->prepare('SELECT * FROM world_procedural_worlds WHERE room_id=?');$q->execute([$room]);$world=$q->fetch(PDO::FETCH_ASSOC);if(!$world)throw new RuntimeException('Mundo desconocido');
$lock="stream:$room:$cx:$cy";$q=$db->prepare('SELECT GET_LOCK(?,30)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)throw new RuntimeException('Chunk ocupado');
try{
 $q=$db->prepare('SELECT 1 FROM world_procedural_chunks WHERE room_id=? AND cx=? AND cy=?');$q->execute([$room,$cx,$cy]);if($q->fetchColumn()){echo "Existente $cx,$cy\n";exit;}
 $rules=json_decode(file_get_contents(dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/engine/rules.json'),true);$rules['seed']=$world['seed'];
 $engine=new ProceduralWorld($db->query('SELECT * FROM items_base')->fetchAll(PDO::FETCH_ASSOC),$rules);
 $plots=WorldReservations::get($db,$room);$chunk=$engine->chunk($cx,$cy,$plots);
 $owner=(int)$db->query("SELECT id FROM users WHERE username='HittyAdmin'")->fetchColumn();$db->beginTransaction();
 $insert=$db->prepare('INSERT INTO items(user_id,room_id,item_id,x,y,z,rot,extra_data) VALUES(?,?,?,?,?,?,?,?)');
 $index=$db->prepare('INSERT INTO world_procedural_items VALUES(?,?,?,?,?,?)');
 foreach($chunk['items'] as $p){$insert->execute([$owner,$room,$p['baseId'],$p['x'],$p['y'],$p['z']??0,$p['rot']??0,$p['extradata']??'0']);$index->execute([(int)$db->lastInsertId(),$room,$cx,$cy,$p['layer'],$p['category']]);}
 WorldPopulation::seedChunk($db,$room,$chunk,$plots);
 WorldWildlife::seedChunk($db,$room,$chunk,$plots);
 $db->prepare('INSERT INTO world_procedural_chunks(room_id,cx,cy,biome,item_count) VALUES(?,?,?,?,?)')->execute([$room,$cx,$cy,$chunk['biome'],count($chunk['items'])]);$db->commit();echo "Chunk $cx,$cy: ".count($chunk['items'])." furnis; 1024 casillas cubiertas\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}finally{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
