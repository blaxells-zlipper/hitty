<?php
declare(strict_types=1);
final class NitroHomes
{
    public static function ownRoom(PDO $db, int $userId, string $name): int
    {
        $key = 'hw-home:' . $userId;
        $lock=$db->prepare('SELECT GET_LOCK(?,5)');$lock->execute([$key]);
        if ((int)$lock->fetchColumn()!==1) throw new RuntimeException('Tu sala se está preparando.');
        try {
            $q=$db->prepare('SELECT r.id FROM rooms r JOIN users_settings s ON s.home_room=r.id WHERE s.user_id=? AND r.owner_id=?');
            $q->execute([$userId,$userId]);
            if ($id=$q->fetchColumn()) return (int)$id;
            $db->beginTransaction();
            $db->prepare("INSERT INTO rooms(owner_id,owner_name,name,description,model,state,users_max,is_public) VALUES(?,?,?,'Tu propia sala en Hitty World','model_a','open',25,'0')")->execute([$userId,$name,'Sala de '.$name]);
            $id=(int)$db->lastInsertId();
            $db->prepare('UPDATE users_settings SET home_room=? WHERE user_id=?')->execute([$id,$userId]);
            $db->commit();
            return $id;
        } catch(Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
        finally {$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$key]);}
    }
    public static function givePermit(PDO $db,int $userId): void
    {
        $key='hw-permit:'.$userId;
        $q=$db->prepare('SELECT GET_LOCK(?,5)');$q->execute([$key]);
        if((int)$q->fetchColumn()!==1)return;
        try {
            $q=$db->prepare('SELECT 1 FROM world_nitro_permits WHERE user_id=?');$q->execute([$userId]);if($q->fetchColumn())return;
            $db->beginTransaction();
            $db->prepare("INSERT INTO items(user_id,room_id,item_id) SELECT ?,0,id FROM items_base WHERE item_name='hblooza_spacerent5x5' LIMIT 1")->execute([$userId]);
            $item=(int)$db->lastInsertId();
            if(!$item)throw new RuntimeException('Falta el furni de alquiler.');
            $db->prepare('INSERT INTO world_nitro_permits(user_id,item_id) VALUES(?,?)')->execute([$userId,$item]);
            $db->commit();
        } catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        finally {$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$key]);}
    }
}
