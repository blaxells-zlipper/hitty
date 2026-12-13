<?php
declare(strict_types=1);
require_once __DIR__.'/WorldGeometry.php';
require_once __DIR__.'/WorldClock.php';
/** All ownership, rarity, clocks and capture arbitration live on the server. */
final class WorldPokemon {
 public static function species():array {static $s;return $s??=array_column(json_decode(file_get_contents(__DIR__.'/pokemon-species.json'),true,512,JSON_THROW_ON_ERROR),null,'type');}
 public static function install(PDO $db):void {
  $db->exec("CREATE TABLE IF NOT EXISTS world_pokemon_spawns(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,room_id INT NOT NULL,pet_id INT NOT NULL UNIQUE,species INT NOT NULL,x INT NOT NULL,y INT NOT NULL,appeared DOUBLE NOT NULL,expires DOUBLE NOT NULL,captured_by INT NULL,captured_at DOUBLE NULL,origin_x INT NULL,origin_y INT NULL,testing TINYINT NOT NULL DEFAULT 0,INDEX nearby(room_id,x,y),INDEX expiry(expires)) ENGINE=InnoDB");
  $db->exec("CREATE TABLE IF NOT EXISTS world_pokemon_owned(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,spawn_id BIGINT UNSIGNED NOT NULL UNIQUE,pet_id INT NOT NULL UNIQUE,species INT NOT NULL,captured_at DOUBLE NOT NULL,INDEX owner(user_id)) ENGINE=InnoDB");
  $db->exec("CREATE TABLE IF NOT EXISTS world_pokemon_equipped(user_id INT PRIMARY KEY,owned_id BIGINT UNSIGNED NULL) ENGINE=InnoDB");
  $db->exec("CREATE TABLE IF NOT EXISTS world_pokemon_clock(room_id INT PRIMARY KEY,next_attempt DOUBLE NOT NULL) ENGINE=InnoDB");
 }
 public static function world():int {static $id;return $id??=(int)json_decode(file_get_contents(__DIR__.'/../nitro-world.json'),true)['roomId'];}
 public static function hour(float $now):float {return fmod($now/WorldClock::CYCLE_SECONDS*24+WorldClock::START_HOUR,24);}
 public static function available(array $s,float $hour):bool {[$a,$b]=$s['hours'];return $a<$b?($hour>=$a&&$hour<$b):($hour>=$a||$hour<$b);}
 public static function position(PDO $db,int $uid):array {
  $q=$db->prepare('SELECT p.x,p.y,p.room_id FROM world_last_positions p JOIN world_nitro_presence n ON n.user_id=p.user_id AND n.room_id=p.room_id JOIN users u ON u.id=p.user_id AND u.online=\'1\' WHERE p.user_id=? AND p.updated_at>NOW()-INTERVAL 15 SECOND');$q->execute([$uid]);$p=$q->fetch(PDO::FETCH_ASSOC);
  if(!$p||(int)$p['room_id']!==self::world())throw new DomainException('Solo está disponible en el mundo abierto.');return $p;
 }
 public static function free(PDO $db,int $x,int $y):bool {
  if($x<1||$y<1||$x>=WorldGeometry::width()-1||$y>=WorldGeometry::height()-1)return false;
  $q=$db->prepare("SELECT 1 FROM items i JOIN items_base b ON b.id=i.item_id WHERE i.room_id=? AND b.type='s' AND b.allow_walk='0' AND i.x<=? AND i.y<=? AND i.x+IF(i.rot IN(2,6),b.length,b.width)>? AND i.y+IF(i.rot IN(2,6),b.width,b.length)>? LIMIT 1");$q->execute([self::world(),$x,$y,$x,$y]);if($q->fetchColumn())return false;
  $q=$db->prepare('SELECT 1 FROM world_nitro_homes WHERE chunk_room_id=? AND x<=? AND y<=? AND x+5>? AND y+5>? LIMIT 1');$q->execute([self::world(),$x,$y,$x,$y]);if($q->fetchColumn())return false;
  $q=$db->prepare('SELECT 1 FROM world_pokemon_spawns WHERE room_id=? AND x=? AND y=? AND captured_by IS NULL AND expires>? LIMIT 1');$q->execute([self::world(),$x,$y,microtime(true)]);return !$q->fetchColumn();
 }
 public static function spawn(PDO $db,array $s,int $x,int $y,bool $testing=false):int {
  $owner=(int)$db->query("SELECT id FROM users WHERE username='HittyAdmin'")->fetchColumn();$now=microtime(true);
  $db->prepare("INSERT INTO users_pets(user_id,room_id,name,race,type,color,happiness,experience,energy,hunger,thirst,created,x,y,z,rot) VALUES(?,0,?,0,?,'FFFFFF',100,0,100,0,0,?,?,?,0,2)")->execute([$owner,$s['name'],$s['type'],time(),$x,$y]);$pet=(int)$db->lastInsertId();
  $hour=self::hour($now);$end=$s['hours'][1];$remaining=fmod($end-$hour+24,24)/24*WorldClock::CYCLE_SECONDS;
  $expires=$now+($testing?300:min(random_int(120,300),max(1,$remaining)));
  $db->prepare('INSERT INTO world_pokemon_spawns(room_id,pet_id,species,x,y,appeared,expires,testing) VALUES(?,?,?,?,?,?,?,?)')->execute([self::world(),$pet,$s['type'],$x,$y,$now,$expires,(int)$testing]);return (int)$db->lastInsertId();
 }
 public static function ecology(PDO $db,float $now):void {
  // One roll for the WHOLE world every five minutes. Polling, walking, extra
  // clients and reconnecting cannot increase the number of attempts.
  $db->prepare('INSERT IGNORE INTO world_pokemon_clock VALUES(?,?)')->execute([self::world(),$now+random_int(60,300)]);
  $db->prepare('UPDATE world_pokemon_clock SET next_attempt=? WHERE room_id=? AND next_attempt<=?')->execute([$now+300,self::world(),$now]);
  if(!$db->query('SELECT ROW_COUNT()')->fetchColumn())return;
  if(random_int(1,100)>35)return;
  $q=$db->prepare('SELECT COUNT(*) FROM world_pokemon_spawns WHERE room_id=? AND testing=0 AND captured_by IS NULL AND expires>?');$q->execute([self::world(),$now]);if((int)$q->fetchColumn()>=2)return;
  $pool=array_values(array_filter(self::species(),fn($s)=>self::available($s,self::hour($now))));if(!$pool)return;
  $roll=random_int(1,array_sum(array_column($pool,'weight')));foreach($pool as $s){$roll-=$s['weight'];if($roll<=0)break;}
  $q=$db->prepare('SELECT cx,cy FROM world_procedural_chunks WHERE room_id=? ORDER BY RAND() LIMIT 80');$q->execute([self::world()]);
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $c)for($i=0;$i<4;$i++){
   $x=(int)$c['cx']*32+random_int(2,29);$y=(int)$c['cy']*32+random_int(2,29);
   if(!in_array(WorldGeometry::habitat($x,$y),$s['biomes'],true)||WorldGeometry::safePlaza($x,$y)||!self::free($db,$x,$y))continue;
   $db->beginTransaction();try{self::spawn($db,$s,$x,$y);$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}return;
  }
 }
 public static function adminSpawn(PDO $db,int $uid):array {
  $q=$db->prepare('SELECT `rank` FROM users WHERE id=?');$q->execute([$uid]);if((int)$q->fetchColumn()<7)throw new DomainException('Comando exclusivo de administradores.');$p=self::position($db,$uid);
  $q=$db->prepare('SELECT 1 FROM world_pokemon_spawns WHERE testing=1 AND appeared>? AND origin_x=? LIMIT 1');$q->execute([microtime(true)-3,-$uid]);if($q->fetchColumn())throw new DomainException('Espera un momento.');
  $q=$db->prepare('SELECT COUNT(*) FROM world_pokemon_spawns WHERE testing=1 AND captured_by IS NULL AND expires>?');$q->execute([microtime(true)]);if((int)$q->fetchColumn()>=10)throw new DomainException('Ya hay diez Pokémon de prueba activos. Captura uno antes de crear otro.');
  $list=array_values(self::species());$s=$list[random_int(0,count($list)-1)];
  for($r=2;$r<=7;$r++)for($i=0;$i<12;$i++){$x=(int)$p['x']+random_int(-$r,$r);$y=(int)$p['y']+random_int(-$r,$r);if(max(abs($x-$p['x']),abs($y-$p['y']))<2||!self::free($db,$x,$y))continue;
   $db->beginTransaction();try{$id=self::spawn($db,$s,$x,$y,true);$db->prepare('UPDATE world_pokemon_spawns SET origin_x=? WHERE id=?')->execute([-$uid,$id]);$db->commit();return ['spawned'=>$id,'name'=>$s['name']];}catch(Throwable $e){$db->rollBack();throw $e;}}
  throw new DomainException('No hay un espacio libre cerca.');
 }
 public static function collection(PDO $db,int $uid):array {
  $q=$db->prepare('SELECT o.*,e.owned_id FROM world_pokemon_owned o LEFT JOIN world_pokemon_equipped e ON e.user_id=o.user_id WHERE o.user_id=? ORDER BY o.captured_at DESC,o.id DESC');$q->execute([$uid]);$pets=[];
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $p){$s=self::species()[(int)$p['species']]??null;if($s)$pets[]=['id'=>(int)$p['id'],'species'=>$s['type'],'name'=>$s['name'],'rarity'=>$s['rarity'],'equipped'=>$p['owned_id']==$p['id'],'icon'=>'/assets/pokemon/'.$s['type'].'.png'];}return ['pets'=>$pets];
 }
 public static function equip(PDO $db,int $uid,int $id):array {
  if($id<0)throw new DomainException('Esa mascota no te pertenece.');
  $db->beginTransaction();try{
   $q=$db->prepare('SELECT id FROM world_pokemon_owned WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$id,$uid]);if($id>0&&!$q->fetchColumn())throw new DomainException('Esa mascota no te pertenece.');
   $db->prepare('INSERT INTO world_pokemon_equipped VALUES(?,?) ON DUPLICATE KEY UPDATE owned_id=VALUES(owned_id)')->execute([$uid,$id?:null]);$db->commit();return self::collection($db,$uid);
  }catch(Throwable $e){$db->rollBack();throw $e;}
 }
 public static function capture(PDO $db,int $uid,int $id):array {
  $p=self::position($db,$uid);$now=microtime(true);$db->beginTransaction();try{
   $q=$db->prepare('SELECT * FROM world_pokemon_spawns WHERE id=? FOR UPDATE');$q->execute([$id]);$s=$q->fetch(PDO::FETCH_ASSOC);
   if(!$s||(int)$s['room_id']!==self::world()||$s['captured_by']!==null||(float)$s['expires']<=$now)throw new DomainException('Ese Pokémon ya no está disponible.');
   if(max(abs($s['x']-$p['x']),abs($s['y']-$p['y']))>8)throw new DomainException('Acércate al Pokémon para capturarlo.');
   $db->prepare('UPDATE world_pokemon_spawns SET captured_by=?,captured_at=?,origin_x=?,origin_y=? WHERE id=?')->execute([$uid,$now,$p['x'],$p['y'],$id]);
   $db->prepare('INSERT INTO world_pokemon_owned(user_id,spawn_id,pet_id,species,captured_at) VALUES(?,?,?,?,?)')->execute([$uid,$id,$s['pet_id'],$s['species'],$now]);
   $db->prepare('UPDATE users_pets SET user_id=?,room_id=0 WHERE id=?')->execute([$uid,$s['pet_id']]);$db->commit();return ['captured'=>$id,'name'=>self::species()[(int)$s['species']]['name'],'collection'=>self::collection($db,$uid)];
  }catch(Throwable $e){$db->rollBack();throw $e;}
 }
 public static function snapshot(PDO $db,int $uid):array {
  try{$p=self::position($db,$uid);}catch(DomainException){return ['spawns'=>[],'serverTime'=>microtime(true)];}$now=microtime(true);self::ecology($db,$now);
  $q=$db->prepare('SELECT * FROM world_pokemon_spawns WHERE room_id=? AND ABS(x-?)<=64 AND ABS(y-?)<=64 AND ((captured_by IS NULL AND expires>?) OR captured_at>?) ORDER BY id LIMIT 24');$q->execute([self::world(),$p['x'],$p['y'],$now,$now-4]);$rows=[];
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){$s=self::species()[(int)$r['species']];$rows[]=['id'=>(int)$r['id'],'petId'=>(int)$r['pet_id'],'species'=>$s['type'],'name'=>$s['name'],'x'=>(int)$r['x'],'y'=>(int)$r['y'],'expires'=>(float)$r['expires'],'capturedBy'=>$r['captured_by']===null?null:(int)$r['captured_by'],'capturedAt'=>(float)($r['captured_at']??0),'originX'=>(int)$r['origin_x'],'originY'=>(int)$r['origin_y']];}
  return ['spawns'=>$rows,'serverTime'=>$now];
 }
}
