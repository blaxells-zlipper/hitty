<?php
declare(strict_types=1);
/** One shared native room, separate from the streamed continent. */
final class WorldDungeon {
    public const MODEL='hitty_dungeon_monkey';
    // The visual scale does not enlarge the ground collision or melee distance.
    public const SIZE=80, BOSS_X=40, BOSS_Y=32, RADIUS=0, SCALE=10;
    public const BROOD_LIMIT=6, FAN_ANGLE=M_PI/3;
    public const FAN_BANDS=4, FAN_STEP=.22;
    public static function config(PDO $db,int $room):?array {
        static $rows=null;
        $rows??=$db->query('SELECT * FROM world_dungeons')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
        return $rows[$room]??null;
    }
    public static function point(array $enemy,int $x,int $y):array {
        $r=$enemy['kind']==='demonmonkey'?self::RADIUS:0;
        return [max($enemy['x']-$r,min($enemy['x']+$r,$x)),max($enemy['y']-$r,min($enemy['y']+$r,$y))];
    }
    public static function distance(array $enemy,int $x,int $y):int {
        [$a,$b]=self::point($enemy,$x,$y);return (int)max(abs($a-$x),abs($b-$y));
    }
    public static function rayImpact(array $enemy,array $from,array $to):?float {
        $min=0.0;$max=1.0;$radius=self::RADIUS+.45;
        foreach([0=>'x',1=>'y'] as $i=>$axis){
            $delta=$to[$i]-$from[$i];$low=$enemy[$axis]-$radius;$high=$enemy[$axis]+$radius;
            if(abs($delta)<.00001){if($from[$i]<$low||$from[$i]>$high)return null;continue;}
            $a=($low-$from[$i])/$delta;$b=($high-$from[$i])/$delta;
            $min=max($min,min($a,$b));$max=min($max,max($a,$b));if($min>$max)return null;
        }
        return $min;
    }
    public static function install(PDO $db):void {
        $db->exec('CREATE TABLE IF NOT EXISTS world_dungeon_state(enemy_id BIGINT UNSIGNED PRIMARY KEY,next_skill DOUBLE NOT NULL DEFAULT 0,sequence INT NOT NULL DEFAULT 0)');
        $db->exec('CREATE TABLE IF NOT EXISTS world_dungeon_casts(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,room_id INT NOT NULL,enemy_id BIGINT UNSIGNED NOT NULL,kind VARCHAR(20) NOT NULL,from_x INT NOT NULL,from_y INT NOT NULL,x INT NOT NULL,y INT NOT NULL,radius DOUBLE NOT NULL,started DOUBLE NOT NULL,launches DOUBLE NOT NULL,hits DOUBLE NOT NULL,ends DOUBLE NOT NULL,resolved TINYINT NOT NULL DEFAULT 0,INDEX active(room_id,ends))');
        $db->exec('CREATE TABLE IF NOT EXISTS world_dungeon_fan_hits(cast_id BIGINT UNSIGNED NOT NULL,user_id INT NOT NULL,PRIMARY KEY(cast_id,user_id))');
        $db->exec('CREATE TABLE IF NOT EXISTS world_dungeon_body(room_id INT NOT NULL,item_id INT PRIMARY KEY,dx INT NOT NULL,dy INT NOT NULL,INDEX room_body(room_id))');
    }
    public static function casts(PDO $db,int $room,float $now):array {
        $q=$db->prepare('SELECT * FROM world_dungeon_casts WHERE room_id=? AND ends>? ORDER BY id');$q->execute([$room,$now]);$result=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $c)$result[]=['id'=>(int)$c['id'],'roomId'=>$room,'enemyId'=>(int)$c['enemy_id'],'kind'=>$c['kind'],'fromX'=>(int)$c['from_x'],'fromY'=>(int)$c['from_y'],'x'=>(int)$c['x'],'y'=>(int)$c['y'],'radius'=>(float)$c['radius'],'started'=>(float)$c['started'],'launches'=>(float)$c['launches'],'hits'=>(float)$c['hits'],'ends'=>(float)$c['ends']];
        return $result;
    }
    private static function reset(PDO $db,array $boss,float $now):void {
        self::clearBrood($db,(int)$boss['room_id']);
        $db->prepare('UPDATE world_enemies SET x=40,y=32,from_x=NULL,from_y=NULL,move_started=0,next_move=?,health=max_health,died_at=0,respawn_at=0,last_hit=0,last_attack=0,target_user_id=NULL,next_attack=?,direction=4 WHERE id=?')->execute([$now+2,$now+2,$boss['id']]);
        $db->prepare('DELETE FROM world_combat_effects WHERE room_id=?')->execute([$boss['room_id']]);
        $db->prepare('DELETE FROM world_dungeon_casts WHERE room_id=?')->execute([$boss['room_id']]);
        $db->prepare('REPLACE INTO world_dungeon_state VALUES(?,?,0)')->execute([$boss['id'],$now+4]);
    }
    /** Check the whole eleven-tile body, excluding its own moving colliders. */
    public static function free(PDO $db,int $room,int $x,int $y,array $people):bool {
        if($x<26||$x>53||$y<18||$y>61)return false;
        foreach($people as $p)if(abs($p['x']-$x)<=self::RADIUS&&abs($p['y']-$y)<=self::RADIUS)return false;
        static $cache=[];$key=$room.':'.(int)(microtime(true)/2);
        if(!isset($cache[$key])){
            $q=$db->prepare("SELECT i.x,i.y,IF(i.rot IN(2,6),b.length,b.width) w,IF(i.rot IN(2,6),b.width,b.length) h FROM items i JOIN items_base b ON b.id=i.item_id LEFT JOIN world_dungeon_body own ON own.item_id=i.id WHERE i.room_id=? AND b.type='s' AND b.allow_walk='0' AND own.item_id IS NULL");$q->execute([$room]);$cache=[$key=>$q->fetchAll(PDO::FETCH_ASSOC)];
        }
        foreach($cache[$key] as $b)if($x+self::RADIUS>=$b['x']&&$x-self::RADIUS<$b['x']+$b['w']&&$y+self::RADIUS>=$b['y']&&$y-self::RADIUS<$b['y']+$b['h'])return false;
        return true;
    }
    private static function clearBrood(PDO $db,int $room):void {
        $db->prepare("DELETE FROM world_enemies WHERE room_id=? AND kind='demonling'")->execute([$room]);
    }
    /** Locked 120 degree sector. Its ground warning uses the same origin and radius. */
    public static function contains(array $cast,int $x,int $y):bool {
        if($cast['kind']!=='fan')return max(abs($x-$cast['x']),abs($y-$cast['y']))<=$cast['radius'];
        $dx=$x-$cast['from_x'];$dy=$y-$cast['from_y'];$length=hypot($dx,$dy);
        if($length>$cast['radius'])return false;
        if($length<.001)return true;
        $ax=$cast['x']-$cast['from_x'];$ay=$cast['y']-$cast['from_y'];
        return ($dx*$ax+$dy*$ay)/($length*max(.001,hypot($ax,$ay)))>=cos(self::FAN_ANGLE);
    }
    public static function fanBand(array $cast,int $x,int $y):?int {
        if(!self::contains($cast,$x,$y))return null;
        return min(self::FAN_BANDS-1,(int)floor(hypot($x-$cast['from_x'],$y-$cast['from_y'])/$cast['radius']*self::FAN_BANDS));
    }
    private static function smallFree(PDO $db,int $room,int $x,int $y,array $boss,array $people,array $brood):bool {
        if($x<10||$x>69||$y<10||$y>67||self::distance($boss,$x,$y)===0)return false;
        foreach(array_merge($people,$brood) as $p)if((int)$p['x']===$x&&(int)$p['y']===$y)return false;
        static $cache=[];$key=$room.':'.(int)(microtime(true)/2);
        if(!isset($cache[$key])){
            $q=$db->prepare("SELECT i.x,i.y,IF(i.rot IN(2,6),b.length,b.width) w,IF(i.rot IN(2,6),b.width,b.length) h FROM items i JOIN items_base b ON b.id=i.item_id LEFT JOIN world_dungeon_body own ON own.item_id=i.id WHERE i.room_id=? AND b.type='s' AND b.allow_walk='0' AND own.item_id IS NULL");$q->execute([$room]);$cache=[$key=>$q->fetchAll(PDO::FETCH_ASSOC)];
        }
        foreach($cache[$key] as $b)if($x>=$b['x']&&$x<$b['x']+$b['w']&&$y>=$b['y']&&$y<$b['y']+$b['h'])return false;
        return true;
    }
    private static function summon(PDO $db,array $boss,array $people,float $now):void {
        $room=(int)$boss['room_id'];
        $db->prepare("DELETE FROM world_enemies WHERE room_id=? AND kind='demonling' AND health<=0 AND died_at<?")->execute([$room,$now-3]);
        $q=$db->prepare("SELECT * FROM world_enemies WHERE room_id=? AND kind='demonling'");$q->execute([$room]);$brood=$q->fetchAll(PDO::FETCH_ASSOC);$slots=array_column($brood,'cy');$made=0;
        foreach([[0,7],[-7,0],[7,0],[0,-7],[-7,7],[7,7],[-7,-7],[7,-7]] as [$dx,$dy]){
            if(count($brood)>=self::BROOD_LIMIT||$made>=3)break;
            $x=(int)$boss['x']+$dx;$y=(int)$boss['y']+$dy;
            if(!self::smallFree($db,$room,$x,$y,$boss,$people,$brood))continue;
            $slot=0;while(in_array($slot,$slots))$slot++;
            $db->prepare("INSERT INTO world_enemies(room_id,cx,cy,kind,variant,x,y,direction,level,health,max_health,target_user_id,next_attack,next_move) VALUES(?,-2,?,'demonling','native',?,?,4,10,700,700,?,?,?)")->execute([$room,$slot,$x,$y,$boss['target_user_id'],$now+1.2,$now+.5]);
            $slots[]=$slot;$brood[]=['x'=>$x,'y'=>$y];$made++;
        }
    }
    private static function lineOfFire(PDO $db,int $room,array $mini,array $target,array $boss):bool {
        $steps=max(abs($target['x']-$mini['x']),abs($target['y']-$mini['y']));
        for($i=1;$i<$steps;$i++)if(!self::smallFree($db,$room,(int)round($mini['x']+($target['x']-$mini['x'])*$i/$steps),(int)round($mini['y']+($target['y']-$mini['y'])*$i/$steps),$boss,[],[]))return false;
        return true;
    }
    private static function brood(PDO $db,array $boss,array $people,float $now):void {
        $room=(int)$boss['room_id'];$q=$db->prepare("SELECT * FROM world_enemies WHERE room_id=? AND kind='demonling' AND health>0");$q->execute([$room]);$brood=$q->fetchAll(PDO::FETCH_ASSOC);
        foreach($brood as $i=>$mini){
            $targets=$people;usort($targets,fn($a,$b)=>hypot($a['x']-$mini['x'],$a['y']-$mini['y'])<=>hypot($b['x']-$mini['x'],$b['y']-$mini['y']));$target=$targets[0]??null;if(!$target)continue;
            $distance=max(abs($target['x']-$mini['x']),abs($target['y']-$mini['y']));
            $visible=self::lineOfFire($db,$room,$mini,$target,$boss);
            $db->prepare('UPDATE world_enemies SET target_user_id=? WHERE id=?')->execute([$target['user_id'],$mini['id']]);
            $q=$db->prepare('SELECT 1 FROM world_dungeon_casts WHERE enemy_id=? AND resolved=0 LIMIT 1');$q->execute([$mini['id']]);if($q->fetchColumn())continue;
            // Prefer fire at four to six tiles. Use claws when cornered at melee range.
            if($mini['move_started']+$mini['move_duration']<=$now&&$mini['next_attack']<=$now&&$distance<=7&&$visible){
                self::cast($db,$mini,$target,$distance<=1?'claw':'spit',$now);continue;
            }
            if($mini['next_move']>$now||($distance>=4&&$distance<=6&&$visible))continue;
            $choices=[[0,-1],[1,0],[0,1],[-1,0]];
            $score=fn($x,$y)=>abs(hypot($x-$target['x'],$y-$target['y'])-5);
            usort($choices,fn($a,$b)=>$score($mini['x']+$a[0],$mini['y']+$a[1])<=>$score($mini['x']+$b[0],$mini['y']+$b[1]));
            foreach($choices as [$dx,$dy]){ $x=(int)$mini['x']+$dx;$y=(int)$mini['y']+$dy;
                if(($visible&&$score($x,$y)>=$score($mini['x'],$mini['y']))||!self::smallFree($db,$room,$x,$y,$boss,$people,$brood))continue;
                $db->prepare('UPDATE world_enemies SET from_x=x,from_y=y,x=?,y=?,direction=?,move_started=?,move_duration=.55,next_move=? WHERE id=?')->execute([$x,$y,((int)round(atan2($dy,$dx)/(M_PI/4))+10)%8,$now,$now+.6,$mini['id']]);
                $brood[$i]['x']=$x;$brood[$i]['y']=$y;break;
            }
        }
    }
    private static function cast(PDO $db,array $boss,array $target,string $kind,float $now):void {
        $slam=$kind==='slam';$windup=match($kind){'cleave'=>.65,'claw'=>.45,'spit'=>.7,'summon'=>1.8,'fan'=>1.4,default=>1.6};$flight=in_array($kind,['ember','spit'],true)?.65:0;
        $x=$slam||$kind==='summon'?$boss['x']:$target['x'];$y=$slam||$kind==='summon'?$boss['y']:$target['y'];$radius=match($kind){'slam'=>8,'fan'=>13,'summon'=>7,'ember'=>2.5,'spit'=>.8,default=>1.2};
        $db->prepare('INSERT INTO world_dungeon_casts(room_id,enemy_id,kind,from_x,from_y,x,y,radius,started,launches,hits,ends) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$boss['room_id'],$boss['id'],$kind,$boss['x'],$boss['y'],$x,$y,$radius,$now,$now+$windup,$now+$windup+$flight,$now+$windup+$flight+($kind==='fan'?1.4:1)]);
        $direction=((int)round(atan2($target['y']-$boss['y'],$target['x']-$boss['x'])/(M_PI/4))+10)%8;
        $db->prepare('UPDATE world_enemies SET direction=?,last_attack=?,next_attack=?,next_move=GREATEST(next_move,?) WHERE id=?')->execute([$direction,$now,$now+$windup+$flight+1.6,$now+$windup+$flight,$boss['id']]);
    }
    /** Tile pursuit, interruptible windups and damage at the announced impact. */
    public static function tick(PDO $db,int $room,float $now):void {
        // Transitional handoff: caller holds combat:<room>. Godot renews this
        // lease atomically with encounter state; expired leases allow recovery.
        try{$native=$db->prepare('SELECT 1 FROM world_native_encounter_authority WHERE room_id=? AND expires>UNIX_TIMESTAMP(NOW(6))');$native->execute([$room]);if($native->fetchColumn())return;}
        catch(PDOException $e){if(($e->errorInfo[1]??0)!==1146)throw $e;}
        $q=$db->prepare("SELECT * FROM world_enemies WHERE room_id=? AND kind='demonmonkey' LIMIT 1");$q->execute([$room]);$boss=$q->fetch(PDO::FETCH_ASSOC);if(!$boss)return;
        $q=$db->prepare('SELECT p.user_id,p.x,p.y,r.health,r.power9_until FROM world_last_positions p JOIN world_nitro_presence n ON n.user_id=p.user_id AND n.room_id=p.room_id JOIN world_rpg_profiles r ON r.user_id=p.user_id WHERE p.room_id=? AND p.updated_at>NOW()-INTERVAL 15 SECOND');$q->execute([$room]);$people=$q->fetchAll(PDO::FETCH_ASSOC);
        $alive=array_values(array_filter($people,fn($p)=>$p['health']>0));
        // Wipes/empty rooms reset the fight; a kill remains visible for a minute.
        if(!$alive||($boss['health']<=0&&$boss['respawn_at']<=$now)){
            self::clearBrood($db,$room);
            if($boss['target_user_id']||$boss['health']!=$boss['max_health']||$boss['x']!=40||$boss['y']!=32)self::reset($db,$boss,$now);return;
        }
        if($boss['health']<=0){self::clearBrood($db,$room);$db->prepare('DELETE FROM world_dungeon_casts WHERE room_id=?')->execute([$room]);return;}
        usort($alive,fn($a,$b)=>self::distance($boss,$a['x'],$a['y'])<=>self::distance($boss,$b['x'],$b['y']));
        $target=null;foreach($alive as $p)if((int)$p['user_id']===(int)$boss['target_user_id'])$target=$p;
        if(!$target&&self::distance($boss,$alive[0]['x'],$alive[0]['y'])<=8)$target=$alive[0];
        if(!$target&&$boss['target_user_id']){self::reset($db,$boss,$now);return;}
        // Returning to the entrance breaks aggro and restores the guardian.
        if($target&&($target['y']>=69||self::distance($boss,$target['x'],$target['y'])>30)){
            self::reset($db,$boss,$now);return;
        }
        $q=$db->prepare("SELECT * FROM world_dungeon_casts WHERE room_id=? AND (resolved=0 OR (kind='fan' AND resolved<4))");$q->execute([$room]);$pending=false;
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $cast){
            $q=$db->prepare('SELECT health FROM world_enemies WHERE id=?');$q->execute([$cast['enemy_id']]);
            if((int)$q->fetchColumn()<=0){$db->prepare('DELETE FROM world_dungeon_casts WHERE id=?')->execute([$cast['id']]);continue;}
            if($cast['hits']>$now){if((int)$cast['enemy_id']===(int)$boss['id'])$pending=true;continue;}
            $first=(int)$cast['resolved'];
            $last=$cast['kind']==='fan'?min(self::FAN_BANDS-1,(int)floor(($now-$cast['hits']+1e-9)/self::FAN_STEP)):0;
            if($cast['kind']==='fan'&&$last<self::FAN_BANDS-1)$pending=true;
            if($last<$first)continue;
            $db->prepare('UPDATE world_dungeon_casts SET resolved=? WHERE id=?')->execute([$last+1,$cast['id']]);
            if($cast['kind']==='summon'){self::summon($db,$boss,$alive,$now);continue;}
            // Evaluate current native positions, so running out of the warning dodges it.
            foreach($alive as $p)if(self::contains($cast,(int)$p['x'],(int)$p['y'])){
                if($cast['kind']==='fan'){
                    $band=self::fanBand($cast,(int)$p['x'],(int)$p['y']);
                    if($band<$first||$band>$last)continue;
                    // Movement across the expanding bands never multiplies one fan's damage.
                    $hit=$db->prepare('INSERT IGNORE INTO world_dungeon_fan_hits(cast_id,user_id) VALUES(?,?)');$hit->execute([$cast['id'],$p['user_id']]);if(!$hit->rowCount())continue;
                }
                $damage=$p['power9_until']>$now?0:match($cast['kind']){'cleave'=>65,'slam'=>85,'fan'=>95,'claw'=>18,'spit'=>24,default=>75};
                $db->prepare('UPDATE world_rpg_profiles SET health=GREATEST(0,health-?) WHERE user_id=?')->execute([$damage,$p['user_id']]);
                $db->prepare('INSERT INTO world_enemy_attacks(room_id,enemy_id,user_id,x,y,started,damage) VALUES(?,?,?,?,?,?,?)')->execute([$room,$cast['enemy_id'],$p['user_id'],$p['x'],$p['y'],$now,$damage]);
            }
        }
        $db->prepare('DELETE FROM world_dungeon_casts WHERE room_id=? AND ends<?')->execute([$room,$now-3]);
        $db->exec('DELETE h FROM world_dungeon_fan_hits h LEFT JOIN world_dungeon_casts c ON c.id=h.cast_id WHERE c.id IS NULL');
        $db->prepare('DELETE FROM world_enemy_attacks WHERE room_id=? AND started<?')->execute([$room,$now-10]);
        self::brood($db,$boss,$alive,$now);
        if($pending)return;
        if($target){
            $db->prepare('UPDATE world_enemies SET target_user_id=? WHERE id=?')->execute([$target['user_id'],$boss['id']]);
            $db->prepare('INSERT IGNORE INTO world_dungeon_state VALUES(?,?,0)')->execute([$boss['id'],$now+3]);
            $q=$db->prepare('SELECT * FROM world_dungeon_state WHERE enemy_id=?');$q->execute([$boss['id']]);$state=$q->fetch(PDO::FETCH_ASSOC);
            if($boss['move_started']+$boss['move_duration']<=$now&&$boss['next_attack']<=$now){
                // Chase first; only the brood ritual can interrupt pursuit at a distance.
                $kind=['fan','summon','slam','ember'][(int)$state['sequence']%4];
                if($state['next_skill']<=$now&&($kind==='summon'||self::distance($boss,$target['x'],$target['y'])<=($kind==='fan'?6:3))){self::cast($db,$boss,$target,$kind,$now);$db->prepare('UPDATE world_dungeon_state SET sequence=sequence+1,next_skill=? WHERE enemy_id=?')->execute([$now+7,$boss['id']]);return;}
                if(self::distance($boss,$target['x'],$target['y'])<=1){self::cast($db,$boss,$target,'cleave',$now);return;}
            }
        }
        if($boss['next_move']>$now)return;
        if($target&&self::distance($boss,$target['x'],$target['y'])<=1)return;
        $goal=$target?:['x'=>40+(((int)($now/5)%4<2)?2:-2),'y'=>32+(((int)($now/5)%4%3)?3:0)];
        $choices=[[0,-1],[1,0],[0,1],[-1,0]];usort($choices,fn($a,$b)=>hypot($boss['x']+$a[0]-$goal['x'],$boss['y']+$a[1]-$goal['y'])<=>hypot($boss['x']+$b[0]-$goal['x'],$boss['y']+$b[1]-$goal['y']));
        foreach($choices as [$dx,$dy]){
            $x=$boss['x']+$dx;$y=$boss['y']+$dy;
            if(hypot($x-$goal['x'],$y-$goal['y'])>=hypot($boss['x']-$goal['x'],$boss['y']-$goal['y'])||!self::free($db,$room,$x,$y,$people))continue;
            $db->prepare('UPDATE world_enemies SET from_x=x,from_y=y,x=?,y=?,direction=?,move_started=?,move_duration=.8,next_move=? WHERE id=?')->execute([$x,$y,((int)round(atan2($dy,$dx)/(M_PI/4))+10)%8,$now,$now+($target?.8:1.2),$boss['id']]);break;
        }
    }
}
