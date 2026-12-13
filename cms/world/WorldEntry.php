<?php
declare(strict_types=1);
require_once __DIR__.'/engine/WorldDungeon.php';

/** Choose a login destination without opening or creating private rooms. */
final class WorldEntry
{
    public static function resolve(PDO $db,int $user,int $world,int $spawnX,int $spawnY):array
    {
        $q=$db->prepare('SELECT room_id FROM world_last_positions WHERE user_id=?');
        $q->execute([$user]);$last=(int)$q->fetchColumn();
        // Migrate destinations saved by the old room-based Lido integration.
        // A game window must never become the next native login destination.
        $overlay=(int)(json_decode((string)file_get_contents(__DIR__.'/lido/config.json'),true)['roomId']??0);
        if($last===$overlay)$last=0;
        if($last===0)return ['roomId'=>self::welcomeRoom($db,$world),'atHome'=>true,'arrival'=>null];
        if($last>0&&($dungeon=WorldDungeon::config($db,$last)))return [
            'roomId'=>$last,'atHome'=>false,'arrival'=>['x'=>(int)$dungeon['entry_x'],'y'=>(int)$dungeon['entry_y']]
        ];
        $room=null;
        if($last>0&&$last!==$world){
            $q=$db->prepare('SELECT id,owner_id,state FROM rooms WHERE id=?');
            $q->execute([$last]);$room=$q->fetch(PDO::FETCH_ASSOC)?:null;
            if(!self::canResume($room,$user)){
                $q=$db->prepare('SELECT id,owner_id,state FROM rooms WHERE owner_id=? AND id<>? ORDER BY RAND() LIMIT 1');
                $q->execute([$user,$world]);$room=$q->fetch(PDO::FETCH_ASSOC)?:null;
            }
        }
        return ['roomId'=>$room?(int)$room['id']:$world,'atHome'=>$room!==null,
            'arrival'=>$room?null:['x'=>$spawnX,'y'=>$spawnY]];
    }

    private static function welcomeRoom(PDO $db,int $world):int
    {
        $lock='hitty:official-test-room';
        $query=$db->prepare('SELECT GET_LOCK(?,5)');
        $query->execute([$lock]);
        if ((int)$query->fetchColumn()!==1) throw new RuntimeException('La sala oficial se está preparando.');
        try {
            $query=$db->prepare("SELECT id FROM rooms WHERE name=? AND model='model_a' AND state='open' AND is_public='0' AND owner_id=(SELECT owner_id FROM rooms WHERE id=?) ORDER BY id LIMIT 1");
            $query->execute(['Sala oficial de prueba',$world]);
            $id=$query->fetchColumn();
            if ($id) return (int)$id;
            $query=$db->prepare("INSERT INTO rooms(owner_id,owner_name,name,description,model,state,users_max,is_public) SELECT owner_id,owner_name,?,'Sala de bienvenida de Hitty','model_a','open',100,'0' FROM rooms WHERE id=?");
            $query->execute(['Sala oficial de prueba',$world]);
            return (int)$db->lastInsertId();
        } finally {
            $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
        }
    }

    public static function canResume(?array $room,int $user):bool
    {
        return $room!==null&&((int)$room['owner_id']===$user||$room['state']==='open');
    }

    public static function prepare(PDO $db,int $user,array $destination):void
    {
        if($destination['arrival']===null){
            // Normal rooms use their native entrance, never a stale world teleport.
            $db->prepare('DELETE FROM world_nitro_arrivals WHERE user_id=?')->execute([$user]);
            return;
        }
        $db->prepare('INSERT INTO world_nitro_arrivals(user_id,room_id,x,y) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id),x=VALUES(x),y=VALUES(y)')
            ->execute([$user,$destination['roomId'],$destination['arrival']['x'],$destination['arrival']['y']]);
    }
}
