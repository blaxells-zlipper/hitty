<?php
declare(strict_types=1);
require_once __DIR__.'/WorldGeometry.php';
require_once __DIR__.'/WorldDungeon.php';
require_once __DIR__.'/WorldEnemyPacks.php';

/** Shared enemies, cursor casts and melee AI; furniture, NPCs and pets stay separate. */
final class WorldCombat {
    public const RANGE=12, GCD=1.5, RESPAWN=60;
    public const OFFENSIVE=[1,2,3,7,10,11];
    public const TARGET_UNAVAILABLE=1001;
    public const OUT_OF_RANGE=1002;
    public const SANCTUARY=1003;
    public const BASIC_GCD=1.0;
    public const BASIC_PROJECTILE_SPEED=48.0;
    public const AGGRO_RANGE=2, CHASE_STEP=.7, WANDER_STEP=1.1;
    public const COLOURS=['gnome'=>['red'=>50,'blue'=>25,'brown'=>12,'green'=>8,'grey'=>4,'gold'=>1],'monsterplant'=>['palette-0'=>25,'palette-1'=>18,'palette-2'=>15,'palette-3'=>12,'palette-4'=>9,'palette-5'=>7,'palette-6'=>5,'palette-7'=>4,'palette-8'=>2,'palette-9'=>2,'palette-10'=>1]];
    public static function variant(string $kind,int $cx,int $cy,int $epoch=0):string {
        $roll=hexdec(substr(hash('sha256',"hitty:colour:$kind:$cx:$cy:$epoch"),0,6))%100;
        foreach(self::COLOURS[$kind] as $colour=>$chance){if($roll<$chance)return $colour;$roll-=$chance;}
        throw new LogicException('Invalid enemy colour distribution');
    }
    public static function install(PDO $db):void {
        WorldDungeon::install($db);
        $db->exec("CREATE TABLE IF NOT EXISTS world_enemies(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,room_id INT NOT NULL,cx INT NOT NULL,cy INT NOT NULL,kind VARCHAR(32) NOT NULL DEFAULT 'zuljin',x INT NOT NULL,y INT NOT NULL,direction INT NOT NULL,level INT NOT NULL,health INT NOT NULL,max_health INT NOT NULL,died_at DOUBLE NOT NULL DEFAULT 0,respawn_at DOUBLE NOT NULL DEFAULT 0,last_hit DOUBLE NOT NULL DEFAULT 0,UNIQUE sector(room_id,cx,cy),INDEX nearby(room_id,x,y))");
        $db->exec('CREATE TABLE IF NOT EXISTS world_combat_effects(cast_id BIGINT UNSIGNED PRIMARY KEY,room_id INT NOT NULL,user_id INT NOT NULL,power INT NOT NULL,target_id BIGINT UNSIGNED NULL,x INT NOT NULL,y INT NOT NULL,next_tick DOUBLE NOT NULL,ends DOUBLE NOT NULL,tick_interval DOUBLE NOT NULL,ticks_done INT NOT NULL DEFAULT 0,direct_damage INT NOT NULL,dot_damage INT NOT NULL,INDEX due(room_id,next_tick))');
        $db->exec('CREATE TABLE IF NOT EXISTS world_combat_hits(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,cast_id BIGINT UNSIGNED NOT NULL,room_id INT NOT NULL,enemy_id BIGINT UNSIGNED NOT NULL,damage INT NOT NULL,started DOUBLE NOT NULL,INDEX recent(room_id,started))');
        if(!$db->query("SHOW COLUMNS FROM world_spell_casts LIKE 'combat'")->fetch())$db->exec('ALTER TABLE world_spell_casts ADD combat TEXT NULL');
        foreach(['from_x'=>'INT NULL','from_y'=>'INT NULL','move_started'=>'DOUBLE NOT NULL DEFAULT 0','move_duration'=>'DOUBLE NOT NULL DEFAULT .65','target_user_id'=>'INT NULL','next_move'=>'DOUBLE NOT NULL DEFAULT 0','next_attack'=>'DOUBLE NOT NULL DEFAULT 0','last_attack'=>'DOUBLE NOT NULL DEFAULT 0'] as $name=>$type)
            if(!$db->query("SHOW COLUMNS FROM world_enemies LIKE '$name'")->fetch())$db->exec("ALTER TABLE world_enemies ADD $name $type");
        if(!$db->query("SHOW INDEX FROM world_enemies WHERE Key_name='enemy_target'")->fetch())$db->exec('ALTER TABLE world_enemies ADD INDEX enemy_target(target_user_id,health)');
        $db->exec('CREATE TABLE IF NOT EXISTS world_enemy_attacks(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,room_id INT NOT NULL,enemy_id BIGINT UNSIGNED NOT NULL,user_id INT NOT NULL,x INT NOT NULL,y INT NOT NULL,started DOUBLE NOT NULL,damage INT NOT NULL DEFAULT 3,INDEX recent(room_id,started))');
        $db->exec('CREATE TABLE IF NOT EXISTS world_combat_heals(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,room_id INT NOT NULL,user_id INT NOT NULL,healing INT NOT NULL,started DOUBLE NOT NULL,INDEX recent(room_id,started))');
        if(!$db->query("SHOW INDEX FROM items WHERE Key_name='hitty_world_position'")->fetch())$db->exec('ALTER TABLE items ADD INDEX hitty_world_position(room_id,x,y)');
        if(!$db->query("SHOW COLUMNS FROM world_enemies LIKE 'variant'")->fetch())$db->exec("ALTER TABLE world_enemies ADD variant VARCHAR(24) NOT NULL DEFAULT ''");
        foreach(['pack_slot'=>'INT NOT NULL DEFAULT -1','home_x'=>'INT NULL','home_y'=>'INT NULL'] as $name=>$type)
            if(!$db->query("SHOW COLUMNS FROM world_enemies LIKE '$name'")->fetch())$db->exec("ALTER TABLE world_enemies ADD $name $type");
        $sector=$db->query("SHOW INDEX FROM world_enemies WHERE Key_name='sector'")->fetchAll(PDO::FETCH_ASSOC);
        if(!in_array('pack_slot',array_column($sector,'Column_name'),true))$db->exec('ALTER TABLE world_enemies DROP INDEX sector, ADD UNIQUE sector(room_id,cx,cy,pack_slot)');
        // Preserve positions, health and timers when replacing the two old actors.
        foreach($db->query("SELECT id,cx,cy,kind FROM world_enemies WHERE kind IN('zuljin','dragonwhelpdarkshade') OR (kind IN('gnome','monsterplant') AND variant='') ")->fetchAll(PDO::FETCH_ASSOC) as $e){
            $kind=in_array($e['kind'],['gnome','monsterplant'],true)?$e['kind']:($e['kind']==='zuljin'?'gnome':'monsterplant');
            $db->prepare('UPDATE world_enemies SET kind=?,variant=? WHERE id=?')->execute([$kind,self::variant($kind,(int)$e['cx'],(int)$e['cy']),$e['id']]);
        }
    }
    public static function spellPower(int $level):float {return round(100*(1+.15*(max(1,$level)-1)),3);}
    public static function recordHealing(PDO $db,int $user,int $healing,float $now):void {
        if($healing<=0)return;
        $db->prepare('INSERT INTO world_combat_heals(room_id,user_id,healing,started) SELECT room_id,user_id,?,? FROM world_last_positions WHERE user_id=? AND updated_at>NOW()-INTERVAL 15 SECOND')->execute([$healing,$now,$user]);
        if((int)$db->lastInsertId()%64===0)$db->prepare('DELETE FROM world_combat_heals WHERE started<?')->execute([$now-120]);
    }
    public static function enemyHealth(int $level):int {return (int)round(1600*(1+.35*(max(1,$level)-1)));}
    public static function level(PDO $db,int $user,int $room):int {
        if(WorldDungeon::config($db,$room))$room=(int)json_decode(file_get_contents(dirname(__DIR__).'/nitro-world.json'),true)['roomId'];
        $q=$db->prepare('SELECT COUNT(*) FROM world_native_discoveries WHERE user_id=? AND room_id=?');$q->execute([$user,$room]);return 1+intdiv((int)$q->fetchColumn(),10);
    }
    public static function prepare(PDO $db,int $user,int $room,int $power,array $pos,float $now,?int $target,?array $aim=null):array {
        if(WorldGeometry::safePlaza((int)$pos['x'],(int)$pos['y']))throw new DomainException('Zona segura.',self::SANCTUARY);
        $enemy=null;
        if($aim!==null){
            if(count($aim)!==2||!is_int($aim[0])||!is_int($aim[1])||$aim[0]<0||$aim[1]<0||$aim[0]>=WorldGeometry::width()||$aim[1]>=WorldGeometry::height())throw new DomainException('Apunta a una casilla del continente.');
            [$x,$y]=$aim;
            if(max(abs($x-$pos['x']),abs($y-$pos['y']))>self::RANGE)throw new DomainException('Ese punto está fuera del alcance del poder.',self::OUT_OF_RANGE);
            if(in_array($power,[1,3,10,11],true)){
                // A cursor hit identifies a hostile, even while it is crossing a tile.
                // Validate the supplied identity against the aim and the launch range.
                if($target!==null){
                    $q=$db->prepare("SELECT * FROM world_enemies WHERE id=? AND room_id=? AND kind IN('gnome','monsterplant','demonmonkey','demonling') AND health>0");$q->execute([$target,$room]);$candidate=$q->fetch(PDO::FETCH_ASSOC);
                    if(!$candidate)throw new DomainException('Ese enemigo ya no está disponible.',self::TARGET_UNAVAILABLE);
                    if(WorldDungeon::distance($candidate,(int)$pos['x'],(int)$pos['y'])>self::RANGE)throw new DomainException('Ese punto está fuera del alcance del poder.',self::OUT_OF_RANGE);
                    $nearAim=min(max(abs($candidate['x']-$x),abs($candidate['y']-$y)),max(abs(($candidate['from_x']??$candidate['x'])-$x),abs(($candidate['from_y']??$candidate['y'])-$y)));
                    if($candidate['kind']==='demonmonkey')$nearAim=WorldDungeon::distance($candidate,$x,$y);
                    if($nearAim>1)throw new DomainException('Apunta al enemigo para dirigir ese ataque.');
                    $enemy=$candidate;
                }
                // Empty ground casts retain their straight trajectory and collision rule.
                if(!$enemy){
                $q=$db->prepare("SELECT * FROM world_enemies WHERE room_id=? AND kind IN('gnome','monsterplant','demonmonkey','demonling') AND health>0 AND ABS(x-?)<=12+IF(kind='demonmonkey',0,0) AND ABS(y-?)<=12+IF(kind='demonmonkey',0,0) ORDER BY id");$q->execute([$room,$pos['x'],$pos['y']]);
                $dx=$x-$pos['x'];$dy=$y-$pos['y'];$length=$dx*$dx+$dy*$dy;$first=2;
                foreach($q->fetchAll(PDO::FETCH_ASSOC) as $candidate){
                    if($candidate['kind']==='demonmonkey'){
                        if(in_array($power,[3,11],true)){if(WorldDungeon::distance($candidate,$x,$y)===0){$enemy=$candidate;break;}continue;}
                        $t=WorldDungeon::rayImpact($candidate,[(int)$pos['x'],(int)$pos['y']],[$x,$y]);if($t!==null&&$t<$first){$enemy=$candidate;$first=$t;}continue;
                    }
                    if(in_array($power,[3,11],true)){if((int)$candidate['x']===$x&&(int)$candidate['y']===$y){$enemy=$candidate;break;}continue;}
                    $t=$length?max(0,min(1,(($candidate['x']-$pos['x'])*$dx+($candidate['y']-$pos['y'])*$dy)/$length)):0;
                    if($t<$first&&max(abs($candidate['x']-($pos['x']+$dx*$t)),abs($candidate['y']-($pos['y']+$dy*$t)))<=.45){$enemy=$candidate;$first=$t;}
                }
                }
                if(in_array($power,[1,10],true)&&$enemy){$x=(int)$enemy['x'];$y=(int)$enemy['y'];}
            }
        }else{
            // Compatibility for existing server callers; the web client uses aim.
            if($target!==null){$q=$db->prepare("SELECT * FROM world_enemies WHERE id=? AND room_id=? AND kind IN('gnome','monsterplant','demonmonkey','demonling') AND health>0");$q->execute([$target,$room]);$enemy=$q->fetch(PDO::FETCH_ASSOC);if(!$enemy)throw new DomainException('Ese enemigo ya no está disponible.',self::TARGET_UNAVAILABLE);if(WorldDungeon::distance($enemy,(int)$pos['x'],(int)$pos['y'])>self::RANGE)throw new DomainException('Ese punto está fuera del alcance del poder.',self::OUT_OF_RANGE);}
            $x=(int)($enemy['x']??$pos['x']);$y=(int)($enemy['y']??$pos['y']);
        }
        if(WorldGeometry::safePlaza($x,$y))throw new DomainException('Zona segura.',self::SANCTUARY);
        if($enemy&&$enemy['kind']==='demonmonkey')[$x,$y]=WorldDungeon::point($enemy,(int)$pos['x'],(int)$pos['y']);
        if(WorldDungeon::config($db,$room)&&($x>=WorldDungeon::SIZE||$y>=WorldDungeon::SIZE))throw new DomainException('Apunta a una casilla de la dungeon.');
        if($power===11&&!self::meleeRange((int)$pos['x'],(int)$pos['y'],$x,$y))throw new DomainException('Acércate a una casilla vecina para golpear.',self::OUT_OF_RANGE);
        $sp=self::spellPower(self::level($db,$user,$room));
        // Current retail coefficients, without talents, crits or equipment bonuses.
        // Grobbulus is an NPC spell: its player coefficient is a Hitty adaptation.
        $duration=[1=>1.0,2=>1.5,3=>18.0,7=>1.5,10=>1.0,11=>.6][$power];
        $distance=hypot($x-$pos['x'],$y-$pos['y']);
        $travel=$power===10?max(.06,$distance/self::BASIC_PROJECTILE_SPEED):($power===1?max(.25,$distance/12):0);
        $direct=[1=>3.88125,2=>.60,3=>.935505,7=>.488,10=>1.0,11=>.35][$power];
        $dot=[1=>0,2=>0,3=>3.50814/9,7=>0,10=>0,11=>0][$power];
        $interval=[1=>1.0,2=>1.0,3=>2.0,7=>1.5,10=>1.0,11=>1.0][$power];
        return ['targetEnemyId'=>$enemy?(int)$enemy['id']:null,'homing'=>$enemy!==null&&in_array($power,[1,10],true),'targetX'=>$x,'targetY'=>$y,'hitAt'=>$now+$travel,
                'duration'=>$duration,'radius'=>$power===7?2:1,'spellPower'=>$sp,
                'directDamage'=>(int)round($direct*$sp),'dotDamage'=>(int)round($dot*$sp),'interval'=>$interval];
    }
    public static function schedule(PDO $db,array $event,array $plan):void {
        $power=$event['power'];$first=$plan['hitAt'];
        if(in_array($power,[3,11],true)&&!$plan['targetEnemyId'])return; // Empty targeted attacks do not splash onto neighbours.
        if($plan['targetEnemyId'])$db->prepare('UPDATE world_enemies SET target_user_id=COALESCE(target_user_id,?),next_move=LEAST(next_move,?) WHERE id=? AND room_id=? AND health>0')->execute([$event['userId'],$event['started'],$plan['targetEnemyId'],$event['roomId']]);
        $end=in_array($power,[1,2,7,10,11],true)?$plan['hitAt']+.01:$event['started']+$plan['duration']+.001;
        // Recasting Immolate refreshes its DoT; it cannot stack from one caster.
        if($power===3)$db->prepare('DELETE FROM world_combat_effects WHERE user_id=? AND power=3 AND target_id=?')->execute([$event['userId'],$plan['targetEnemyId']]);
        $db->prepare('INSERT INTO world_combat_effects(cast_id,room_id,user_id,power,target_id,x,y,next_tick,ends,tick_interval,direct_damage,dot_damage) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$event['id'],$event['roomId'],$event['userId'],$power,in_array($power,[1,3,10,11],true)?$plan['targetEnemyId']:null,$plan['targetX'],$plan['targetY'],$first,$end,$plan['interval'],$plan['directDamage'],$plan['dotDamage']]);
    }
    private static function free(PDO $db,int $room,int $x,int $y):bool {
        // One collision read per sector/request, rather than scanning furniture
        // separately for every wandering creature and every spawn candidate.
        static $cache=[],$span=null,$cachedAt=0;$time=microtime(true);if($time-$cachedAt>=1){$cache=[];$cachedAt=$time;}$span??=$db->query("SELECT GREATEST(1,MAX(width),MAX(length)) FROM items_base WHERE type='s' AND allow_walk='0'")->fetchColumn();$cx=(int)floor($x/32);$cy=(int)floor($y/32);$key="$room:$cx:$cy";
        if(!isset($cache[$key])){
            $left=$cx*32;$top=$cy*32;$blocked=[];
            $q=$db->prepare("SELECT i.x,i.y,IF(i.rot IN(2,6),b.length,b.width) w,IF(i.rot IN(2,6),b.width,b.length) h FROM items i JOIN items_base b ON b.id=i.item_id WHERE i.room_id=? AND b.type='s' AND b.allow_walk='0' AND i.x BETWEEN ? AND ? AND i.y BETWEEN ? AND ? AND i.x+IF(i.rot IN(2,6),b.length,b.width)>? AND i.y+IF(i.rot IN(2,6),b.width,b.length)>?");$q->execute([$room,$left-$span+1,$left+31,$top-$span+1,$top+31,$left,$top]);$boxes=$q->fetchAll(PDO::FETCH_ASSOC);
            $q=$db->prepare('SELECT x,y,5 AS w,5 AS h FROM world_nitro_homes WHERE chunk_room_id=? AND x<? AND y<? AND x+5>? AND y+5>?');$q->execute([$room,$left+32,$top+32,$left,$top]);$boxes=array_merge($boxes,$q->fetchAll(PDO::FETCH_ASSOC));
            foreach($boxes as $b)for($a=max($left,(int)$b['x']);$a<min($left+32,$b['x']+$b['w']);$a++)for($c=max($top,(int)$b['y']);$c<min($top+32,$b['y']+$b['h']);$c++)$blocked["$a:$c"]=true;
            $cache[$key]=$blocked;
        }
        return !isset($cache[$key]["$x:$y"]);
    }
    private static function spawn(PDO $db,int $room,int $cx,int $cy,int $epoch=0):?array {
        $r=WorldGeometry::rules();$p=$r['plaza'];
        for($attempt=0;$attempt<30;$attempt++){
            $hash=hash('sha256',$r['seed'].":zuljin:$cx:$cy:$epoch:$attempt");$x=$cx*32+3+hexdec(substr($hash,0,6))%26;$y=$cy*32+3+hexdec(substr($hash,6,6))%26;
            if($x>=$p['center']-$p['roadHalfWidth']&&$x<$p['center']+$p['roadHalfWidth']||$y>=($p['centerY']??$p['center'])-$p['roadHalfWidth']&&$y<($p['centerY']??$p['center'])+$p['roadHalfWidth'])continue;
            if(WorldGeometry::safePlaza($x,$y)||!self::free($db,$room,$x,$y))continue;
            $q=$db->prepare('SELECT 1 FROM world_enemies WHERE room_id=? AND health>0 AND ABS(x-?)<8 AND ABS(y-?)<8 LIMIT 1');$q->execute([$room,$x,$y]);if($q->fetchColumn())continue;
            $level=in_array(WorldGeometry::habitat($x,$y),['snow','ruins','desert'],true)?2:1;
            $kind=hexdec(substr(hash('sha256',"hitty:species:$cx:$cy"),0,2))%2?'gnome':'monsterplant';
            return ['x'=>$x,'y'=>$y,'kind'=>$kind,'direction'=>hexdec(substr($hash,12,2))%8,'level'=>$level,'variant'=>self::variant($kind,$cx,$cy,$epoch),'health'=>$kind==='gnome'?self::enemyHealth($level):(int)round(self::enemyHealth($level)*.5)];
        }
        return null;
    }
    private static function seed(PDO $db,int $room,array $viewer,float $now):void {
        if(self::nativeEnemies($db,$room))return;
        $cx=intdiv((int)$viewer['x'],32);$cy=intdiv((int)$viewer['y'],32);
        $q=$db->prepare('SELECT DISTINCT FLOOR(cx/2)*2 cx,FLOOR(cy/2)*2 cy FROM world_procedural_chunks WHERE room_id=? AND cx BETWEEN ? AND ? AND cy BETWEEN ? AND ?');$q->execute([$room,$cx-2,$cx+2,$cy-2,$cy+2]);
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $sector){
            $sx=(int)$sector['cx'];$sy=(int)$sector['cy'];$camp=WorldEnemyPacks::camp($sx,$sy,fn($x,$y)=>self::free($db,$room,$x,$y));if(!$camp)continue;
            $rows=$db->prepare('SELECT * FROM world_enemies WHERE room_id=? AND cx=? AND cy=? AND pack_slot>=0');$rows->execute([$room,$sx,$sy]);$members=array_column($rows->fetchAll(PDO::FETCH_ASSOC),null,'pack_slot');
            // Existing packs retain their identities and home tiles after decoration changes.
            $count=max($camp['count'],$members?max(array_keys($members))+1:0);
            for($slot=0;$slot<$count;$slot++){
                $old=$members[$slot]??null;if($old&&($old['health']>0||$old['respawn_at']>$now))continue;
                [$x,$y]=$old&&$old['home_x']!==null?[(int)$old['home_x'],(int)$old['home_y']]:$camp['homes'][$slot];
                if(!self::free($db,$room,$x,$y)||WorldGeometry::safePlaza($x,$y))continue;
                $epoch=$old?(int)$old['respawn_at']:0;$kind=hexdec(substr(hash('sha256',"camp:species:$sx:$sy"),0,2))%2?'gnome':'monsterplant';
                $level=in_array(WorldGeometry::habitat($x,$y),['snow','ruins','desert'],true)?2:1;$hp=$kind==='gnome'?self::enemyHealth($level):(int)round(self::enemyHealth($level)*.5);$variant=self::variant($kind,$sx+$slot,$sy,$epoch);
                if($old)$db->prepare('UPDATE world_enemies SET kind=?,variant=?,x=?,y=?,home_x=?,home_y=?,level=?,health=?,max_health=?,died_at=0,respawn_at=0,last_hit=0,from_x=NULL,from_y=NULL,move_started=0,target_user_id=NULL,next_move=0,next_attack=0,last_attack=0 WHERE id=? AND health=0 AND respawn_at<=?')->execute([$kind,$variant,$x,$y,$x,$y,$level,$hp,$hp,$old['id'],$now]);
                else $db->prepare('INSERT IGNORE INTO world_enemies(room_id,cx,cy,pack_slot,home_x,home_y,kind,variant,x,y,direction,level,health,max_health) VALUES(?,?,?,?,?,?,?,?,?,?,0,?,?,?)')->execute([$room,$sx,$sy,$slot,$x,$y,$kind,$variant,$x,$y,$level,$hp,$hp]);
            }
        }
    }
    private static function advance(PDO $db,int $room,float $now):void {
        // Godot owns player damage while its short lease is alive. The caller
        // already holds combat:<room>, so handoff cannot overlap a room tick.
        // The old web-only installation can run before native provisioning.
        try{$native=$db->prepare('SELECT 1 FROM world_native_damage_authority WHERE room_id=? AND expires>UNIX_TIMESTAMP(NOW(6))');$native->execute([$room]);if($native->fetchColumn())return;}
        catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;}
        $db->beginTransaction();try{
            $q=$db->prepare('SELECT * FROM world_combat_effects WHERE room_id=? AND next_tick<=? ORDER BY next_tick,cast_id FOR UPDATE');$q->execute([$room,$now]);
            foreach($q->fetchAll(PDO::FETCH_ASSOC) as $effect){
                $time=(float)$effect['next_tick'];$ticks=(int)$effect['ticks_done'];
                while($time<=$now&&$time<=(float)$effect['ends']){
                    $damage=($ticks===0)?(int)$effect['direct_damage']:(int)$effect['dot_damage'];
                    if($effect['target_id']){$enemies=$db->prepare("SELECT * FROM world_enemies WHERE id=? AND room_id=? AND kind IN('gnome','monsterplant','demonmonkey','demonling') AND health>0 FOR UPDATE");$enemies->execute([$effect['target_id'],$room]);}
                    elseif(in_array((int)$effect['power'],[1,10],true)){$enemies=$db->prepare("SELECT * FROM world_enemies WHERE room_id=? AND kind IN('gnome','monsterplant','demonmonkey','demonling') AND health>0 AND x=? AND y=? ORDER BY id LIMIT 1 FOR UPDATE");$enemies->execute([$room,$effect['x'],$effect['y']]);}
                    else{$radius=$effect['power']==7?2:1;$enemies=$db->prepare("SELECT * FROM world_enemies WHERE room_id=? AND kind IN('gnome','monsterplant','demonmonkey','demonling') AND health>0 AND ABS(x-?)<=?+IF(kind='demonmonkey',0,0) AND ABS(y-?)<=?+IF(kind='demonmonkey',0,0) FOR UPDATE");$enemies->execute([$room,$effect['x'],$radius,$effect['y'],$radius]);}
                    if((int)$effect['power']===3&&!$effect['target_id']){$time=(float)$effect['ends']+1;break;}
                    foreach($enemies->fetchAll(PDO::FETCH_ASSOC) as $enemy){if(WorldGeometry::safePlaza((int)$enemy['x'],(int)$enemy['y']))continue;$hit=min((int)$enemy['health'],$damage);if($hit<=0)continue;$health=(int)$enemy['health']-$hit;
                        $target=$health>0?($enemy['target_user_id']??$effect['user_id']):null;
                        $db->prepare('UPDATE world_enemies SET health=?,last_hit=?,died_at=?,respawn_at=?,target_user_id=?,next_move=IF(? AND target_user_id IS NOT NULL,LEAST(next_move,?),next_move) WHERE id=?')->execute([$health,$time,$health===0?$time:0,$health===0?$time+self::RESPAWN:0,$target,(int)($health>0),$time,$enemy['id']]);
                        $db->prepare('INSERT INTO world_combat_hits(cast_id,room_id,enemy_id,damage,started) VALUES(?,?,?,?,?)')->execute([$effect['cast_id'],$room,$enemy['id'],$hit,$time]);
                    }
                    $ticks++;$time+=(float)$effect['tick_interval'];
                }
                if($time>(float)$effect['ends'])$db->prepare('DELETE FROM world_combat_effects WHERE cast_id=?')->execute([$effect['cast_id']]);
                else $db->prepare('UPDATE world_combat_effects SET next_tick=?,ticks_done=? WHERE cast_id=?')->execute([$time,$ticks,$effect['cast_id']]);
            }
            $db->commit();
        }catch(Throwable $e){$db->rollBack();throw $e;}
    }
    public static function meleeRange(int $x,int $y,int $px,int $py):bool {return max(abs($x-$px),abs($y-$py))===1;}
    private static function facing(int $dx,int $dy):int {return ((int)round(atan2($dy,$dx)/(M_PI/4))+2+8)%8;}
    /** Once per due action, under the room lock. Never catches up old attacks. */
    public static function ai(PDO $db,int $room,float $now):void {
        if(self::nativeEnemies($db,$room))return;
        // A target is released only on death, leaving the world or disconnection.
        $q=$db->prepare('UPDATE world_enemies e LEFT JOIN world_last_positions p ON p.user_id=e.target_user_id AND p.room_id=e.room_id AND p.updated_at>NOW()-INTERVAL 15 SECOND LEFT JOIN world_nitro_presence live ON live.user_id=p.user_id AND live.room_id=e.room_id LEFT JOIN world_rpg_profiles r ON r.user_id=p.user_id SET e.target_user_id=NULL WHERE e.room_id=? AND e.target_user_id IS NOT NULL AND (e.health<=0 OR live.user_id IS NULL OR r.health<=0)');$q->execute([$room]);
        // Rehome existing creatures already inside the enlarged sanctuary.
        [$px,$py]=WorldGeometry::center();$pr=(int)WorldGeometry::rules()['plaza']['radius'];
        $q=$db->prepare('UPDATE world_enemies SET y=?,from_x=NULL,from_y=NULL,move_started=0,target_user_id=NULL WHERE room_id=? AND x>=? AND x<? AND y>=? AND y<?');$q->execute([$py-$pr-2,$room,$px-$pr,$px+$pr,$py-$pr,$py+$pr]);
        $q=$db->prepare('SELECT p.user_id,p.x,p.y,r.health FROM world_last_positions p JOIN world_nitro_presence live ON live.user_id=p.user_id AND live.room_id=p.room_id JOIN world_rpg_profiles r ON r.user_id=p.user_id WHERE p.room_id=? AND p.updated_at>NOW()-INTERVAL 15 SECOND AND r.health>0 ORDER BY p.user_id');$q->execute([$room]);$people=array_values(array_filter($q->fetchAll(PDO::FETCH_ASSOC),fn($p)=>!WorldGeometry::safePlaza((int)$p['x'],(int)$p['y'])));
        $db->prepare('UPDATE world_enemies e JOIN world_last_positions p ON p.user_id=e.target_user_id SET e.target_user_id=NULL WHERE e.room_id=? AND p.x>=? AND p.x<? AND p.y>=? AND p.y<?')->execute([$room,$px-$pr,$px+$pr,$py-$pr,$py+$pr]);
        if(!$people)return;
        $q=$db->prepare("SELECT DISTINCT e.* FROM world_enemies e JOIN world_last_positions p ON p.room_id=e.room_id AND ((ABS(e.x-p.x)<=64 AND ABS(e.y-p.y)<=64) OR e.target_user_id=p.user_id OR (e.home_x IS NOT NULL AND (ABS(e.x-e.home_x)>2 OR ABS(e.y-e.home_y)>2))) JOIN world_nitro_presence live ON live.user_id=p.user_id AND live.room_id=e.room_id WHERE e.room_id=? AND e.kind IN('gnome','monsterplant') AND e.health>0 AND p.updated_at>NOW()-INTERVAL 15 SECOND ORDER BY e.id");$q->execute([$room]);$mobs=$q->fetchAll(PDO::FETCH_ASSOC);
        if(!$mobs)return;$db->beginTransaction();try{
            // Lock player profiles in the same order as normal mana operations.
            foreach($people as &$p){$lock=$db->prepare('SELECT health FROM world_rpg_profiles WHERE user_id=? FOR UPDATE');$lock->execute([$p['user_id']]);$p['health']=(int)$lock->fetchColumn();}unset($p);
            $occupied=[];foreach($mobs as $e)$occupied[$e['x'].':'.$e['y']]=true;
            // Alert only companions in this camp, without chaining into neighbouring camps.
            $groups=[];$packTargets=[];
            foreach($mobs as $e){$key=WorldEnemyPacks::key($e);if($key===null)continue;$groups[$key][]=$e;
                foreach($people as $i=>$person)if($person['health']>0&&WorldEnemyPacks::homeDistance($e,(int)$person['x'],(int)$person['y'])<=WorldEnemyPacks::LEASH&&($e['target_user_id']==$person['user_id']||max(abs($e['x']-$person['x']),abs($e['y']-$person['y']))<=self::AGGRO_RANGE)){$packTargets[$key]??=$i;break;}}
            $goals=[];$claims=[];foreach($packTargets as $key=>$i)$goals+=WorldEnemyPacks::formation($groups[$key],$people[$i],$now,$claims);
            foreach($mobs as $e){
                $nearest=null;$distance=self::AGGRO_RANGE+1;
                $pack=WorldEnemyPacks::key($e);if($pack!==null)$nearest=$packTargets[$pack]??null;
                if($pack===null&&$e['target_user_id']!==null)foreach($people as $i=>$person)if($person['user_id']==$e['target_user_id']&&$person['health']>0){$nearest=$i;break;}
                if($pack===null&&$nearest===null)foreach($people as $i=>$person){if($person['health']<=0)continue;$d=max(abs($e['x']-$person['x']),abs($e['y']-$person['y']));if($d<$distance){$nearest=$i;$distance=$d;}}
                $p=$nearest===null?null:$people[$nearest];$direction=(int)$e['direction'];
                $goal=$goals[$e['id']]??($p?[(int)$p['x'],(int)$p['y']]:null);
                $frontline=$pack===null||($p&&max(abs($goal[0]-$p['x']),abs($goal[1]-$p['y']))===1);
                $crowded=false;if($pack!==null)foreach($mobs as $other)if($other['id']!==$e['id']&&max(abs($e['x']-$other['x']),abs($e['y']-$other['y']))<2){$crowded=true;break;}
                $target=$p?(int)$p['user_id']:null;
                if($target!==($e['target_user_id']===null?null:(int)$e['target_user_id'])){$db->prepare('UPDATE world_enemies SET target_user_id=?,next_move=LEAST(next_move,?) WHERE id=?')->execute([$target,$now,$e['id']]);$e['next_move']=min((float)$e['next_move'],$now);}
                if($p&&$frontline&&!$crowded&&self::meleeRange((int)$e['x'],(int)$e['y'],(int)$p['x'],(int)$p['y'])){
                    $direction=self::facing((int)$p['x']-(int)$e['x'],(int)$p['y']-(int)$e['y']);
                    if((float)$e['next_attack']<=$now&&(float)$e['move_started']+(float)$e['move_duration']<=$now){
                        $damage=min(3,(int)$p['health']);$db->prepare('UPDATE world_rpg_profiles SET health=GREATEST(0,health-3) WHERE user_id=?')->execute([$p['user_id']]);$people[$nearest]['health']=max(0,$p['health']-3);
                        $db->prepare('INSERT INTO world_enemy_attacks(room_id,enemy_id,user_id,x,y,started,damage) VALUES(?,?,?,?,?,?,?)')->execute([$room,$e['id'],$p['user_id'],$e['x'],$e['y'],$now,$damage]);
                        $db->prepare('UPDATE world_enemies SET direction=?,last_attack=?,next_attack=?,next_move=? WHERE id=?')->execute([$direction,$now,$now+2,$now+self::CHASE_STEP,$e['id']]);
                    }
                    continue;
                }
                if((float)$e['next_move']>$now)continue;
                if($p){$dx=(int)($goal[0]<=>$e['x']);$dy=(int)($goal[1]<=>$e['y']);if(!$dx&&!$dy&&!$crowded)continue;}
                else{$hash=hash('sha256',"wander:{$e['id']}:".(int)($now/1.5));$dx=hexdec(substr($hash,0,2))%3-1;$dy=hexdec(substr($hash,2,2))%3-1;
                    if($pack!==null){if(WorldEnemyPacks::homeDistance($e,(int)$e['x'],(int)$e['y'])>=WorldEnemyPacks::WANDER){$dx=(int)($e['home_x']<=>$e['x']);$dy=(int)($e['home_y']<=>$e['y']);}}
                    elseif($e['x']<$e['cx']*32||$e['x']>=($e['cx']+1)*32||$e['y']<$e['cy']*32||$e['y']>=($e['cy']+1)*32){$dx=(int)(($e['cx']*32+16)<=>$e['x']);$dy=(int)(($e['cy']*32+16)<=>$e['y']);}}
                $x=(int)$e['x']+$dx;$y=(int)$e['y']+$dy;$blocked=isset($occupied["$x:$y"]);
                foreach($people as $person)if($person['x']==$x&&$person['y']==$y)$blocked=true;
                // Wander near the home sector; an engaged creature follows throughout the world.
                $margin=6;$choices=[[$dx,$dy]];$alternatives=[];foreach([[-1,-1],[-1,0],[-1,1],[0,-1],[0,1],[1,-1],[1,0],[1,1]] as [$a,$b])if($a!==$dx||$b!==$dy)$alternatives[]=[$a,$b];
                if($p)usort($alternatives,fn($a,$b)=>hypot($e['x']+$a[0]-$goal[0],$e['y']+$a[1]-$goal[1])<=>hypot($e['x']+$b[0]-$goal[0],$e['y']+$b[1]-$goal[1]));
                elseif($pack!==null&&WorldEnemyPacks::homeDistance($e,(int)$e['x'],(int)$e['y'])>WorldEnemyPacks::WANDER)usort($alternatives,fn($a,$b)=>hypot($e['x']+$a[0]-$e['home_x'],$e['y']+$a[1]-$e['home_y'])<=>hypot($e['x']+$b[0]-$e['home_x'],$e['y']+$b[1]-$e['home_y']));
                $chosen=null;foreach(array_merge($choices,$alternatives) as [$a,$b]){
                    $xx=(int)$e['x']+$a;$yy=(int)$e['y']+$b;if(WorldGeometry::safePlaza($xx,$yy))continue;$blocked=isset($occupied["$xx:$yy"]);foreach($people as $person)if($person['x']==$xx&&$person['y']==$yy)$blocked=true;
                    if($pack!==null){
                        // Do not bunch up during the approach or drift away from the camp at rest.
                        if($p&&!$frontline){
                            $currentRadius=max(abs($e['x']-$p['x']),abs($e['y']-$p['y']));$nextRadius=max(abs($xx-$p['x']),abs($yy-$p['y']));
                            // Flank around the outside; never cut through the melee cluster.
                            if($nextRadius<min(3,$currentRadius+1))continue;
                        }
                        $homeDistance=WorldEnemyPacks::homeDistance($e,(int)$e['x'],(int)$e['y']);
                        if(!$p&&WorldEnemyPacks::homeDistance($e,$xx,$yy)>($homeDistance>WorldEnemyPacks::WANDER?$homeDistance+1:WorldEnemyPacks::WANDER))continue;
                        foreach($mobs as $other)if($other['id']!==$e['id']&&max(abs($xx-$other['x']),abs($yy-$other['y']))<2)$blocked=true;
                    }
                    if(!($a||$b)||$blocked||$xx<0||$xx>=WorldGeometry::width()||$yy<0||$yy>=WorldGeometry::height()||(!$p&&$pack===null&&($xx<max(0,$e['cx']*32-$margin)||$xx>=min(WorldGeometry::width(),($e['cx']+1)*32+$margin)||$yy<max(0,$e['cy']*32-$margin)||$yy>=min(WorldGeometry::height(),($e['cy']+1)*32+$margin)))||!self::free($db,$room,$xx,$yy))continue;
                    if($a&&$b&&(!self::free($db,$room,(int)$e['x']+$a,(int)$e['y'])||!self::free($db,$room,(int)$e['x'],(int)$e['y']+$b)))continue;
                    $chosen=[$xx,$yy,$a,$b];break;
                }
                if($chosen){[$x,$y,$dx,$dy]=$chosen;
                    unset($occupied[$e['x'].':'.$e['y']]);$occupied["$x:$y"]=true;
                    foreach($mobs as &$other)if($other['id']===$e['id']){$other['x']=$x;$other['y']=$y;break;}unset($other);
                    $duration=$p?self::CHASE_STEP:.65;$step=$p?self::CHASE_STEP:self::WANDER_STEP;
                    $db->prepare('UPDATE world_enemies SET from_x=x,from_y=y,x=?,y=?,direction=?,move_started=?,move_duration=?,next_move=? WHERE id=?')->execute([$x,$y,self::facing($dx,$dy),$now,$duration,$now+$step,$e['id']]);
                }else $db->prepare('UPDATE world_enemies SET next_move=? WHERE id=?')->execute([$now+($p?.2:1.5),$e['id']]);
            }
            $db->prepare('DELETE FROM world_enemy_attacks WHERE room_id=? AND started<?')->execute([$room,$now-10]);$db->commit();
        }catch(Throwable $e){$db->rollBack();throw $e;}
    }
    private static function nativeEnemies(PDO $db,int $room):bool {
        try{$q=$db->prepare('SELECT 1 FROM world_native_enemy_authority WHERE room_id=? AND expires>UNIX_TIMESTAMP(NOW(6))');$q->execute([$room]);return (bool)$q->fetchColumn();}
        catch(PDOException $e){if(($e->errorInfo[1]??0)!==1146)throw $e;return false;}
    }
    /** Shared cadence also works when the player isn't sending casts or polls. */
    public static function tick(PDO $db,int $room,float $now):bool {
        $q=$db->prepare('SELECT GET_LOCK(?,0)');$q->execute(["combat:$room"]);if((int)$q->fetchColumn()!==1)return false;
        try{self::advance($db,$room,$now);if(WorldDungeon::config($db,$room))WorldDungeon::tick($db,$room,$now);else self::ai($db,$room,$now);return true;}
        finally{$db->prepare('SELECT RELEASE_LOCK(?)')->execute(["combat:$room"]);}
    }
    public static function snapshot(PDO $db,int $room,int $user):array {
        $q=$db->prepare('SELECT *,updated_at>NOW()-INTERVAL 15 SECOND AS fresh FROM world_last_positions WHERE user_id=?');$q->execute([$user]);$viewer=$q->fetch(PDO::FETCH_ASSOC);
        if(!$viewer||!$viewer['fresh']||(int)$viewer['room_id']!==$room)return ['enemies'=>[],'hits'=>[]];
        $now=microtime(true);$lock="combat:$room";$q=$db->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);
        if((int)$q->fetchColumn()===1)try{self::advance($db,$room,$now);if(WorldDungeon::config($db,$room))WorldDungeon::tick($db,$room,$now);else{self::seed($db,$room,$viewer,$now);self::ai($db,$room,$now);}}finally{$db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);}
        $q=$db->prepare('SELECT * FROM world_enemies WHERE room_id=? AND ABS(x-?)<=64 AND ABS(y-?)<=64 ORDER BY id LIMIT 64');$q->execute([$room,$viewer['x'],$viewer['y']]);$enemies=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $e){$enemies[]=['scale'=>$e['kind']==='demonmonkey'?WorldDungeon::SCALE:($e['kind']==='demonling'?2:1),'radius'=>$e['kind']==='demonmonkey'?WorldDungeon::RADIUS:0,'roomId'=>$room,'id'=>(int)$e['id'],'kind'=>$e['kind'],'variant'=>$e['variant'],'rarityChance'=>self::COLOURS[$e['kind']][$e['variant']]??0,'x'=>(int)$e['x'],'y'=>(int)$e['y'],'direction'=>(int)$e['direction'],'level'=>(int)$e['level'],'health'=>(int)$e['health'],'maxHealth'=>(int)$e['max_health'],'diedAt'=>(float)$e['died_at'],'respawnAt'=>(float)$e['respawn_at'],'lastHit'=>(float)$e['last_hit'],'targetUserId'=>$e['target_user_id']===null?null:(int)$e['target_user_id'],'fromX'=>$e['from_x']===null?(int)$e['x']:(int)$e['from_x'],'fromY'=>$e['from_y']===null?(int)$e['y']:(int)$e['from_y'],'moveStarted'=>(float)$e['move_started'],'moveDuration'=>(float)$e['move_duration'],'lastAttack'=>(float)$e['last_attack']];}
        $q=$db->prepare('SELECT h.* FROM world_combat_hits h JOIN world_enemies e ON e.id=h.enemy_id WHERE h.room_id=? AND h.started>? AND ABS(e.x-?)<=64 AND ABS(e.y-?)<=64 ORDER BY h.id DESC LIMIT 64');$q->execute([$room,$now-3,$viewer['x'],$viewer['y']]);$hits=[];
        foreach(array_reverse($q->fetchAll(PDO::FETCH_ASSOC)) as $h)$hits[]=['id'=>(int)$h['id'],'enemyId'=>(int)$h['enemy_id'],'damage'=>(int)$h['damage'],'started'=>(float)$h['started']];
        $q=$db->prepare('SELECT a.* FROM world_enemy_attacks a JOIN world_enemies e ON e.id=a.enemy_id WHERE a.room_id=? AND a.started>? AND ABS(e.x-?)<=64 AND ABS(e.y-?)<=64 ORDER BY a.id');$q->execute([$room,$now-3,$viewer['x'],$viewer['y']]);$attacks=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $a)$attacks[]=['id'=>(int)$a['id'],'enemyId'=>(int)$a['enemy_id'],'userId'=>(int)$a['user_id'],'x'=>(int)$a['x'],'y'=>(int)$a['y'],'started'=>(float)$a['started'],'damage'=>(int)$a['damage']];
        $q=$db->prepare('SELECT h.* FROM world_combat_heals h JOIN world_last_positions p ON p.user_id=h.user_id AND p.room_id=h.room_id WHERE h.room_id=? AND h.started>? AND ABS(p.x-?)<=64 AND ABS(p.y-?)<=64 ORDER BY h.id');$q->execute([$room,$now-3,$viewer['x'],$viewer['y']]);$heals=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $h)$heals[]=['id'=>(int)$h['id'],'userId'=>(int)$h['user_id'],'healing'=>(int)$h['healing'],'started'=>(float)$h['started']];
        $q=$db->prepare('SELECT health FROM world_rpg_profiles WHERE user_id=?');$q->execute([$user]);
        $health=(int)$q->fetchColumn();$q=$db->prepare('SELECT 1 FROM world_enemies WHERE room_id=? AND target_user_id=? AND health>0 LIMIT 1');$q->execute([$room,$user]);
        $engaged=$health>0&&(bool)$q->fetchColumn();
        return ['enemies'=>$enemies,'hits'=>$hits,'attacks'=>$attacks,'bossCasts'=>WorldDungeon::config($db,$room)?WorldDungeon::casts($db,$room,$now):[],'heals'=>$heals,'health'=>$health,'engaged'=>$engaged,'serverTime'=>$now,'spellPower'=>self::spellPower(self::level($db,$user,$room))];
    }
}
