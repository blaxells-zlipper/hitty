<?php
declare(strict_types=1);
require_once __DIR__.'/ProceduralWorld.php';
/** Native pets persist in habitat-specific, connected clearings. */
final class WorldWildlife {
    public static function sites(array $chunk):array {
        $scene=$chunk['scene']??null;
        // Desert wildlife lives at water, not scattered over every dry chunk.
        if($chunk['biome']==='desert'&&($scene['type']??'')!=='oasis')return [];
        $cx=(int)($scene['x']??($chunk['cx']*32+16));$cy=(int)($scene['y']??($chunk['cy']*32+16));
        $points=$chunk['walkTiles']??[];
        usort($points,fn($a,$b)=>(abs($a[0]-$cx)+abs($a[1]-$cy))<=>(abs($b[0]-$cx)+abs($b[1]-$cy)));
        $chosen=[];
        foreach($points as [$x,$y]){
            [$px,$py]=WorldGeometry::center();if(in_array([$x,$y],[[$px,$py-6],[$px+4,$py-6],[$px+4,$py+2]],true))continue;
            if($chosen&&abs($x-$chosen[0][0])+abs($y-$chosen[0][1])<4)continue;
            $chosen[]=[$x,$y];if(count($chosen)===2)break;
        }
        return $chosen;
    }
    public static function seedChunk(PDO $db,int $room,array $chunk,array $plots=[],bool $refresh=false):void {
        $cx=$chunk['cx'];$cy=$chunk['cy'];
        $q=$db->prepare('SELECT w.slot,w.pet_id,p.type FROM world_wildlife w JOIN users_pets p ON p.id=w.pet_id WHERE w.room_id=? AND w.cx=? AND w.cy=?');$q->execute([$room,$cx,$cy]);$existing=array_column($q->fetchAll(PDO::FETCH_ASSOC),null,'slot');
        $rules=json_decode(file_get_contents(__DIR__.'/rules.json'),true);$sites=self::sites($chunk);
        $owner=(int)$db->query("SELECT id FROM users WHERE username='HittyAdmin'")->fetchColumn();
        $names=[1=>'Gato',4=>'Oso',9=>'Tortuga',10=>'Gallina',17=>'Conejo',21=>'Paloma'];
        foreach([0,1] as $slot){
            $old=$existing[$slot]??null;if($old&&!$refresh)continue;
            if(!isset($sites[$slot])){
                if($old&&$refresh){
                    $db->prepare('DELETE FROM world_wildlife WHERE pet_id=?')->execute([$old['pet_id']]);
                    $db->prepare('DELETE FROM users_pets WHERE id=? AND user_id=?')->execute([$old['pet_id'],$owner]);
                }
                continue;
            }
            [$x,$y]=$sites[$slot];$seed=crc32("wildlife:$room:$cx:$cy:$slot")&0x7fffffff;
            $biome=ProceduralWorld::biomeAt($x,$y);$types=$rules['biomes'][$biome]['wildlife']??[];if(!$types)continue;$type=$types[$seed%count($types)];
            if($old){
                $id=(int)$old['pet_id'];$db->prepare('UPDATE users_pets SET x=?,y=?,z=0,name=?,type=? WHERE id=? AND user_id=?')->execute([$x,$y,$names[$type],$type,$id,$owner]);
                $db->prepare('UPDATE world_wildlife SET biome=?,home_x=?,home_y=? WHERE pet_id=?')->execute([$biome,$x,$y,$id]);
            }else{
                $q=$db->prepare("INSERT INTO users_pets(user_id,room_id,name,race,type,color,happiness,experience,energy,hunger,thirst,created,x,y,z,rot) VALUES(?,?,?,0,?,'FFFFFF',100,0,100,0,0,?,?,?,0,2)");
                $q->execute([$owner,$room,$names[$type],$type,time(),$x,$y]);$id=(int)$db->lastInsertId();
                $db->prepare('INSERT INTO world_wildlife(pet_id,room_id,cx,cy,slot,biome,home_x,home_y) VALUES(?,?,?,?,?,?,?,?)')->execute([$id,$room,$cx,$cy,$slot,$biome,$x,$y]);
            }
        }
    }
}

