<?php
require_once __DIR__.'/Wardrobe.php';
final class WorldPopulation {
    public static function seedChunk(PDO $db,int $room,array $chunk,array $plots=[]):void {
        static $wardrobe=null;$wardrobe??=new Wardrobe();$cx=$chunk['cx'];$cy=$chunk['cy'];
        $q=$db->prepare('SELECT 1 FROM world_npcs WHERE room_id=? AND cx=? AND cy=? AND slot=0');$q->execute([$room,$cx,$cy]);if($q->fetchColumn())return;
        $blocked=[];foreach($chunk['items'] as $p)if($p['layer']!=='terrain')for($y=$p['y'];$y<$p['y']+$p['length'];$y++)for($x=$p['x'];$x<$p['x']+$p['width'];$x++)$blocked["$x,$y"]=true;
        foreach($plots as $p)for($y=$p['y'];$y<$p['y']+5;$y++)for($x=$p['x'];$x<$p['x']+5;$x++)$blocked["$x,$y"]=true;
        $points=$chunk['walkTiles']??[];if(!$points)return;
        [$x,$y]=$points[(crc32("population:$room:$cx:$cy")&0x7fffffff)%count($points)];
        if(isset($blocked["$x,$y"]))return;
        $seed=crc32("population:$room:$cx:$cy")&0x7fffffff;$biome=ProceduralWorld::biomeAt($x,$y);$look=$wardrobe->figure($biome,$seed);
        $names=['Lina','Tomás','Nora','Bruno','Sara','Mateo','Elena','Leo','Alma','Diego'];
        self::insert($db,$room,$cx,$cy,0,$biome,'wanderer',$names[$seed%count($names)],$look['roleLabel'].' · '.WorldGeometry::rules()['biomes'][$biome]['label'],$look,$x,$y,true);
        [$px,$py]=WorldGeometry::center();if($cx===intdiv($px,32)&&$cy===intdiv($py,32)){
            foreach([['Clara','Guía de la plaza',$px,$py-6],['Damián','Explorador · misiones próximamente',$px+4,$py-6],['Iris','Guía de viajes rápidos',$px+4,$py+2]] as $i=>[$name,$motto,$xx,$yy]){
                $q=$db->prepare('SELECT 1 FROM world_npcs WHERE room_id=? AND cx=? AND cy=? AND slot=?');$q->execute([$room,$cx,$cy,$i+1]);if($q->fetchColumn())continue;self::insert($db,$room,$cx,$cy,$i+1,'park','guide',$name,$motto,$wardrobe->figure('park',$i+42,true),$xx,$yy,false);}
        }
    }
    private static function insert(PDO $db,int $room,int $cx,int $cy,int $slot,string $biome,string $role,string $name,string $motto,array $look,int $x,int $y,bool $walk):void {
        $owner=(int)$db->query("SELECT id FROM users WHERE username='HittyAdmin'")->fetchColumn();
        $db->prepare("INSERT INTO bots(user_id,room_id,name,motto,figure,gender,x,y,z,rot,chat_lines,chat_auto,chat_random,freeroam,type) VALUES(?,?,?,?,?,?,?,?,0,2,'','0','0',?,'generic')")->execute([$owner,$room,$name,$motto,$look['figure'],$look['gender'],$x,$y,$walk?'1':'0']);
        $db->prepare('INSERT INTO world_npcs VALUES(?,?,?,?,?,?,?)')->execute([(int)$db->lastInsertId(),$room,$cx,$cy,$slot,$biome,$role]);
    }
}
