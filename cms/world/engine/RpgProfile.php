<?php
declare(strict_types=1);
require_once __DIR__.'/WorldCombat.php';
/** Server-timed mana and casts. Heartbeats renew presence, never a spell's duration. */
final class RpgProfile {
    public const DRAIN=1.3, REGEN=0.3, LEASE=3.0, AURA_SECONDS=60.0, CAST_COST=10.0;
    public const ADMIN_RANK=7, ADMIN_REGEN=20.0;
    public const ADMIN_MANA_STEP=10.0, ADMIN_MANA_INTERVAL=0.5;
    public const BITS=[4=>1,8=>2,6=>4,9=>8], CAST_SECONDS=[9=>0.0,6=>1.9,8=>1.333], DURATIONS=[9=>30.0,6=>60.0,8=>60.0];
    public const COOLDOWNS=[1=>0.5,2=>0.5,3=>0.5,5=>1.867,6=>61.9,7=>0.5,8=>61.333,9=>30.0,10=>WorldCombat::BASIC_GCD,11=>WorldCombat::BASIC_GCD];
    private static function cooldownField(int $key):string {return in_array($key,[5,6,8,9],true)?'power'.$key.'_until':'cooldown'.$key.'_until';}
    public static function install(PDO $db):void {
        $db->exec('CREATE TABLE IF NOT EXISTS world_rpg_profiles(user_id INT PRIMARY KEY,health INT NOT NULL DEFAULT 1000,max_health INT NOT NULL DEFAULT 1000,mana INT NOT NULL DEFAULT 100,max_mana INT NOT NULL DEFAULT 100,updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $type=$db->query("SHOW COLUMNS FROM world_rpg_profiles LIKE 'mana'")->fetch(PDO::FETCH_ASSOC)['Type'];
        if(!str_starts_with($type,'decimal'))$db->exec('ALTER TABLE world_rpg_profiles MODIFY mana DECIMAL(8,3) NOT NULL DEFAULT 100');
        $newShield=!$db->query("SHOW COLUMNS FROM world_rpg_profiles LIKE 'power9_until'")->fetch();
        if(!$db->query("SHOW COLUMNS FROM world_rpg_profiles LIKE 'health_regen_remainder'")->fetch())$db->exec('ALTER TABLE world_rpg_profiles ADD health_regen_remainder DECIMAL(6,3) NOT NULL DEFAULT 0');
        if(!$db->query("SHOW COLUMNS FROM world_rpg_profiles LIKE 'mana_regen_elapsed'")->fetch())$db->exec('ALTER TABLE world_rpg_profiles ADD mana_regen_elapsed DOUBLE NOT NULL DEFAULT 0');
        foreach(['mana_time'=>'DOUBLE NOT NULL DEFAULT 0','power_mask'=>'INT NOT NULL DEFAULT 0','power_until'=>'DOUBLE NOT NULL DEFAULT 0','power6_until'=>'DOUBLE NOT NULL DEFAULT 0','power8_until'=>'DOUBLE NOT NULL DEFAULT 0','power5_until'=>'DOUBLE NOT NULL DEFAULT 0','power1_until'=>'DOUBLE NOT NULL DEFAULT 0','power9_until'=>'DOUBLE NOT NULL DEFAULT 0','next_cast'=>'DOUBLE NOT NULL DEFAULT 0'] as $name=>$type)
            if(!$db->query("SHOW COLUMNS FROM world_rpg_profiles LIKE '$name'")->fetch())$db->exec("ALTER TABLE world_rpg_profiles ADD $name $type");
        foreach([1,2,3,7,10,11] as $key){$name=self::cooldownField($key);if(!$db->query("SHOW COLUMNS FROM world_rpg_profiles LIKE '$name'")->fetch())$db->exec("ALTER TABLE world_rpg_profiles ADD $name DOUBLE NOT NULL DEFAULT 0");}
        $db->exec('CREATE TABLE IF NOT EXISTS world_spell_casts(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,room_id INT NOT NULL,power INT NOT NULL,x INT NOT NULL,y INT NOT NULL,started DOUBLE NOT NULL,ends DOUBLE NOT NULL,targets TEXT NOT NULL,INDEX room_time(room_id,started),INDEX user_power(user_id,power))');
        if(!$db->query("SHOW INDEX FROM world_spell_casts WHERE Key_name='spell_expiration'")->fetch())$db->exec('ALTER TABLE world_spell_casts ADD INDEX spell_expiration(ends)');
        if($newShield){$db->exec('UPDATE world_rpg_profiles SET power_mask=power_mask & ~8,power1_until=0');$db->prepare('UPDATE world_spell_casts SET ends=LEAST(ends,?) WHERE power=1')->execute([microtime(true)]);}
        WorldCombat::install($db);
    }
    public static function get(PDO $db,int $user,int $explored):array {
        $db->beginTransaction();try{$p=self::advance(self::renewPresence($db,$user,self::load($db,$user)),microtime(true));self::save($db,$user,$p);$db->commit();return self::snapshot($p,$explored);}catch(Throwable $e){$db->rollBack();throw $e;}
    }
    private static function renewPresence(PDO $db,int $user,array $p):array {
        // The emulator writes presence even when the browser suspends its timers.
        // Only a live world session renews the lease; visibility is not logout.
        if(!$p['power_mask'])return $p;
        $q=$db->prepare('SELECT room_id,UNIX_TIMESTAMP(updated_at) AS seen FROM world_last_positions WHERE user_id=?');$q->execute([$user]);$pos=$q->fetch(PDO::FETCH_ASSOC);
        $world=(int)json_decode(file_get_contents(dirname(__DIR__).'/nitro-world.json'),true)['roomId'];
        if($pos&&((int)$pos['room_id']===$world||WorldDungeon::config($db,(int)$pos['room_id'])))$p['power_until']=max((float)$p['power_until'],(float)$pos['seen']+self::LEASE);
        return $p;
    }
    public static function advance(array $p,float $now):array {
        $start=(float)$p['mana_time'];if($start<=0)$start=$now;
        $admin=(int)($p['rank']??0)>=self::ADMIN_RANK;$regen=$admin?0:self::REGEN;
        // Preserve fractions across frequent polls while keeping health as whole points.
        $recovery=$admin?max(0,$now-$start)*self::ADMIN_REGEN+(float)($p['health_regen_remainder']??0):0;
        $whole=(int)floor($recovery+0.000001);
        $before=(int)$p['health'];$p['health']=min((int)$p['max_health'],$before+$whole);
        $p['_healing']=$p['health']-$before;
        $p['health_regen_remainder']=$admin&&$p['health']<$p['max_health']?round($recovery-$whole,3):0;
        $mask=(int)$p['power_mask'];$mana=(float)$p['mana'];$end=max($start,$now);
        $lease=(float)$p['power_until'];
        $one=(float)($p['power9_until']??0);$six=(float)($p['power6_until']??0);$eight=(float)($p['power8_until']??0);
        // Split elapsed time at expirations, so regeneration begins at the exact boundary.
        $boundaries=[$start,$end];foreach([$lease,$one,$six,$eight] as $t)if($t>$start&&$t<$end)$boundaries[]=$t;
        $carry=$admin?max(0,min(self::ADMIN_MANA_INTERVAL,(float)($p['mana_regen_elapsed']??0))):0;
        sort($boundaries,SORT_NUMERIC);$boundaries=array_values(array_unique($boundaries));
        for($i=0;$i<count($boundaries)-1;$i++){
            $t=$boundaries[$i];$dt=$boundaries[$i+1]-$t;
            if($t>=$lease)$mask=0;
            if($one>0&&$t>=$one)$mask&=~8;
            if($six>0&&$t>=$six)$mask&=~4;
            if($eight>0&&$t>=$eight)$mask&=~2;
            if($admin){
                $ticks=(int)floor(($carry+$dt+1e-8)/self::ADMIN_MANA_INTERVAL);
                $drain=function(float $seconds)use(&$mana,&$mask):void{if($mask&1){$mana=max(0,$mana-$seconds*self::DRAIN);if($mana<=0.00001)$mask&=~1;}};
                if($ticks){
                    $first=self::ADMIN_MANA_INTERVAL-$carry;$drain($first);$mana=min((float)$p['max_mana'],$mana+self::ADMIN_MANA_STEP);
                    // Between full ticks the gain is positive, including with power 4 active.
                    $gain=self::ADMIN_MANA_STEP-(($mask&1)?self::DRAIN*self::ADMIN_MANA_INTERVAL:0);
                    $mana=min((float)$p['max_mana'],$mana+($ticks-1)*$gain);
                    $tail=max(0,$carry+$dt-$ticks*self::ADMIN_MANA_INTERVAL);$drain($tail);$carry=$tail;
                }else{$drain($dt);$carry+=$dt;}
                continue;
            }
            $count=(int)(bool)($mask&1);$net=$count*self::DRAIN-$regen;
            if($net>0){$used=min($dt,max(0,$mana)/$net);$mana-=$used*$net;if($used<$dt||$mana<=0.00001){$mask&=~1;$mana=max(0,$mana)+($dt-$used)*$regen;}}
            else $mana-=$dt*$net;
            $mana=min((float)$p['max_mana'],max(0,$mana));
        }
        if($now>=$lease)$mask=0;
        if($one>0&&$now>=$one)$mask&=~8;
        if($six>0&&$now>=$six)$mask&=~4;
        if($eight>0&&$now>=$eight)$mask&=~2;
        $p['mana_regen_elapsed']=$admin?$carry:0;
        $p['mana']=round($mana,3);$p['mana_time']=$now;$p['power_mask']=$mask;return $p;
    }
    public static function snapshot(array $p,int $explored=0):array {
        $active=[];foreach(self::BITS as $key=>$bit)if($p['power_mask']&$bit)$active[]=$key;
        $cooldowns=[];foreach(self::COOLDOWNS as $key=>$seconds)$cooldowns[$key]=(float)($p[self::cooldownField($key)]??0);
        return ['health'=>(int)$p['health'],'max_health'=>(int)$p['max_health'],'mana'=>(float)$p['mana'],'max_mana'=>(int)$p['max_mana'],
            'activePowers'=>$active,'manaPowers'=>array_values(array_intersect($active,[4])),
            'powerExpires'=>[9=>(float)($p['power9_until']??0),6=>(float)($p['power6_until']??0),8=>(float)($p['power8_until']??0)],
            'powerCooldowns'=>$cooldowns,'cooldownDurations'=>self::COOLDOWNS,'safePlaza'=>WorldGeometry::plazaBounds(),
            'regen'=>(int)($p['rank']??0)>=self::ADMIN_RANK?self::ADMIN_REGEN:self::REGEN,'healthRegen'=>(int)($p['rank']??0)>=self::ADMIN_RANK?self::ADMIN_REGEN:0,'drainPerPower'=>self::DRAIN,'serverTime'=>(float)$p['mana_time'],
            'manaRegenStep'=>(int)($p['rank']??0)>=self::ADMIN_RANK?self::ADMIN_MANA_STEP:0,'manaRegenInterval'=>self::ADMIN_MANA_INTERVAL,'manaRegenElapsed'=>(float)($p['mana_regen_elapsed']??0),
            'level'=>1+intdiv($explored,10),'experience'=>$explored%10,'nextLevel'=>10,'combatEnabled'=>true];
    }
    private static function load(PDO $db,int $user):array {
        $db->prepare('INSERT IGNORE INTO world_rpg_profiles(user_id) VALUES(?)')->execute([$user]);
        $q=$db->prepare('SELECT * FROM world_rpg_profiles WHERE user_id=? FOR UPDATE');$q->execute([$user]);$p=$q->fetch(PDO::FETCH_ASSOC);
        $q=$db->prepare('SELECT `rank` FROM users WHERE id=?');$q->execute([$user]);$p['rank']=(int)$q->fetchColumn();return $p;
    }
    private static function save(PDO $db,int $user,array $p):void {
        if(($p['_healing']??0)>0)WorldCombat::recordHealing($db,$user,(int)$p['_healing'],(float)$p['mana_time']);
        $db->prepare('UPDATE world_rpg_profiles SET mana_regen_elapsed=? WHERE user_id=?')->execute([$p['mana_regen_elapsed']??0,$user]);
        $db->prepare('UPDATE world_rpg_profiles SET health=?,health_regen_remainder=? WHERE user_id=?')->execute([$p['health'],$p['health_regen_remainder'],$user]);
        $db->prepare('UPDATE world_rpg_profiles SET mana=?,mana_time=?,power_mask=?,power_until=?,power6_until=?,power8_until=?,power5_until=?,power9_until=?,next_cast=?,cooldown1_until=?,cooldown2_until=?,cooldown3_until=?,cooldown7_until=?,cooldown10_until=?,cooldown11_until=?,updated_at=NOW() WHERE user_id=?')->execute([$p['mana'],$p['mana_time'],$p['power_mask'],$p['power_until'],$p['power6_until']??0,$p['power8_until']??0,$p['power5_until']??0,$p['power9_until']??0,$p['next_cast']??0,$p['cooldown1_until']??0,$p['cooldown2_until']??0,$p['cooldown3_until']??0,$p['cooldown7_until']??0,$p['cooldown10_until']??0,$p['cooldown11_until']??0,$user]);
        foreach([9,4,6,8] as $key)if(!($p['power_mask']&self::BITS[$key]))
            $db->prepare('UPDATE world_spell_casts SET ends=LEAST(ends,?) WHERE user_id=? AND power=? AND ends>?')->execute([$p['mana_time'],$user,$key,$p['mana_time']]);
    }
    public static function powers(PDO $db,int $user,array $requested,bool $activate=false,?int $cast=null,?int $target=null,?array $aim=null):array {
        foreach($requested as $key)if(!is_int($key)||!isset(self::BITS[$key]))throw new DomainException('Poder no disponible.');
        if($cast!==null&&!in_array($cast,[1,2,3,5,6,7,8,9,10,11],true))throw new DomainException('Casteo no disponible.');
        $requested=array_values(array_unique($requested));
        $db->beginTransaction();try {
            $now=microtime(true);$p=self::advance(self::renewPresence($db,$user,self::load($db,$user)),$now);$settled=(int)$p['power_mask'];
            $q=$db->prepare('SELECT *,updated_at>NOW()-INTERVAL 15 SECOND AS fresh FROM world_last_positions WHERE user_id=?');$q->execute([$user]);$pos=$q->fetch(PDO::FETCH_ASSOC);
            $world=(int)json_decode(file_get_contents(dirname(__DIR__).'/nitro-world.json'),true)['roomId'];
            $outdoor=$pos&&(bool)$pos['fresh']&&(int)$pos['room_id']===$world;
            $combatRoom=$outdoor||($pos&&(bool)$pos['fresh']&&WorldDungeon::config($db,(int)$pos['room_id']));
            if($combatRoom)$world=(int)$pos['room_id'];
            // Only an explicit new click may start an aura. A renewal cannot resurrect it.
            $mask=0;foreach($requested as $key){$bit=self::BITS[$key];if(($settled&$bit)||($key===4&&$activate&&$p['mana']>=self::DRAIN))$mask|=$bit;}
            if(!$combatRoom){$mask=0;$cast=null;}
            // Sanctuary attacks consume neither mana nor cooldown and emit no cast.
            if($outdoor&&in_array($cast,WorldCombat::OFFENSIVE,true)&&WorldGeometry::safePlaza((int)$pos['x'],(int)$pos['y']))$cast=null;
            // Ignore a repeated press silently; other powers have independent clocks.
            if($cast!==null&&$now<(float)($p[self::cooldownField($cast)]??0))$cast=null;
            $newCast=null;
            if(($mask&1)&&!($settled&1))$newCast=self::insertCast($db,$user,$world,4,$pos,$now,$now+86400,[$user]);
            if(in_array($cast,WorldCombat::OFFENSIVE,true)){
                $basic=in_array($cast,[10,11],true);$cost=$basic?0:self::CAST_COST;
                if($basic){$class=$db->prepare('SELECT character_class FROM world_rpg_identity WHERE user_id=?');$class->execute([$user]);if($cast!==($class->fetchColumn()==='mage'?10:11))throw new DomainException('Ese ataque no corresponde a tu clase.');}
                if($p['mana']<$cost)throw new DomainException('Necesitas 10 de maná.');
                $plan=WorldCombat::prepare($db,$user,$world,$cast,$pos,$now,$target,$aim);
                $p['mana']-=$cost;$p[self::cooldownField($cast)]=$now+self::COOLDOWNS[$cast];
                $end=in_array($cast,[1,10],true)?$plan['hitAt']+.2:$now+($cast===3?1.5:$plan['duration']);
                $newCast=self::insertCast($db,$user,$world,$cast,$pos,$now,$end,[], $plan);
                WorldCombat::schedule($db,$newCast,$plan);
            } elseif($cast===5&&$now>=(float)$p['power5_until']&&$p['mana']>=self::CAST_COST){
                $q=$db->prepare('SELECT user_id FROM world_last_positions WHERE room_id=? AND updated_at>NOW()-INTERVAL 15 SECOND AND ABS(x-?)<=1 AND ABS(y-?)<=1');$q->execute([$world,$pos['x'],$pos['y']]);
                $targets=array_values(array_unique(array_merge([$user],array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN)))));
                $p['mana']-=self::CAST_COST;$p['power5_until']=$now+1.867;$newCast=self::insertCast($db,$user,$world,5,$pos,$now,$now+1.867,$targets);
            } elseif(in_array($cast,[9,6,8],true)&&!($settled&self::BITS[$cast])&&$p['mana']>=self::CAST_COST){
                $p['mana']-=self::CAST_COST;$mask|=self::BITS[$cast];$p['power'.$cast.'_until']=$now+self::CAST_SECONDS[$cast]+self::DURATIONS[$cast];
                $newCast=self::insertCast($db,$user,$world,$cast,$pos,$now,$p['power'.$cast.'_until'],[$user]);
            }
            if($p['mana']<0.01)$mask&=~1;
            $p['power_mask']=$mask;$p['power_until']=$mask?$now+self::LEASE:0;
            self::save($db,$user,$p);$db->commit();$result=self::snapshot($p);$result['cast']=$newCast;return $result;
        }catch(Throwable $e){$db->rollBack();throw $e;}
    }
    private static function insertCast(PDO $db,int $user,int $room,int $key,array $pos,float $start,float $end,array $targets,?array $combat=null):array {
        $event=['userId'=>$user,'roomId'=>$room,'power'=>$key,'x'=>(int)$pos['x'],'y'=>(int)$pos['y'],'started'=>$start,'ends'=>$end,'targets'=>$targets];
        $db->prepare('INSERT INTO world_spell_casts(user_id,room_id,power,x,y,started,ends,targets,combat) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$user,$room,$key,$event['x'],$event['y'],$start,$end,json_encode($targets),$combat?json_encode($combat):null]);
        if($combat)$event['combat']=$combat;
        $event['id']=(int)$db->lastInsertId();if($event['id']%64===0){$db->prepare('DELETE FROM world_spell_casts WHERE ends<?')->execute([$start-120]);$db->prepare('DELETE FROM world_combat_hits WHERE started<?')->execute([$start-120]);}return $event;
    }
    public static function events(PDO $db,int $room,int $user):array {
        $q=$db->prepare('SELECT *,updated_at>NOW()-INTERVAL 15 SECOND AS fresh FROM world_last_positions WHERE user_id=?');$q->execute([$user]);$viewer=$q->fetch(PDO::FETCH_ASSOC);
        if(!$viewer||!$viewer['fresh']||(int)$viewer['room_id']!==$room)return [];
        $now=microtime(true);$q=$db->prepare('SELECT c.*,p.power_mask,UNIX_TIMESTAMP(pos.updated_at) AS presence, pos.room_id AS current_room FROM world_spell_casts c LEFT JOIN world_rpg_profiles p ON p.user_id=c.user_id LEFT JOIN world_last_positions pos ON pos.user_id=c.user_id WHERE c.room_id=? AND (c.started>? OR (c.power=4 AND c.ends>?)) AND ABS(IF(c.power IN(1,2,3,5,7),c.x,pos.x)-?)<=96 AND ABS(IF(c.power IN(1,2,3,5,7),c.y,pos.y)-?)<=96 ORDER BY c.id DESC LIMIT 128');$q->execute([$room,$now-65,$now,$viewer['x'],$viewer['y']]);
        $out=[];foreach(array_reverse($q->fetchAll(PDO::FETCH_ASSOC)) as $r){if((int)$r['power']===4){$live=(float)$r['ends']>$now&&($r['power_mask']&1)&&(int)$r['current_room']===$room&&(float)$r['presence']+4>$now;$r['ends']=$live?$now+3:min((float)$r['ends'],$now);}$out[]=['id'=>(int)$r['id'],'userId'=>(int)$r['user_id'],'roomId'=>(int)$r['room_id'],'power'=>(int)$r['power'],'x'=>(int)$r['x'],'y'=>(int)$r['y'],'started'=>(float)$r['started'],'ends'=>(float)$r['ends'],'targets'=>json_decode($r['targets'],true),'combat'=>$r['combat']?json_decode($r['combat'],true):null];}return $out;
    }
}
