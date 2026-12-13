<?php
declare(strict_types=1);
/** Both lazy generation and refresh use exactly the same protected geometry. */
final class WorldReservations {
    public static function get(PDO $db,int $room):array{
        $q=$db->prepare('SELECT x,y,5 AS width,5 AS length FROM world_nitro_homes WHERE chunk_room_id=? ORDER BY x,y');$q->execute([$room]);$plots=$q->fetchAll(PDO::FETCH_ASSOC);
        $q=$db->prepare('SELECT i.x,i.y,b.width,b.length FROM items i JOIN items_base b ON b.id=i.item_id WHERE i.room_id=? AND NOT EXISTS(SELECT 1 FROM world_procedural_items p WHERE p.item_id=i.id) ORDER BY i.id');$q->execute([$room]);
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $p)$plots[]=$p;
        return $plots;
    }
}
