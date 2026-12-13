<?php
declare(strict_types=1);

/** Persist admin access so the map and native server share the same travel permissions. */
final class WorldPortals {
    public const ADMIN_RANK = 7;

    public static function unlockForAdministrators(PDO $db, int $roomId, ?int $userId = null): int {
        $sql = 'INSERT IGNORE INTO world_portal_unlocks (user_id,portal_id)
            SELECT u.id,p.id FROM users u CROSS JOIN world_portals p
            WHERE u.`rank`>=? AND p.room_id=?';
        $params = [self::ADMIN_RANK, $roomId];
        if ($userId !== null) {
            $sql .= ' AND u.id=?';
            $params[] = $userId;
        }
        $sql .= ' AND NOT EXISTS (SELECT 1 FROM world_portal_unlocks unlocked
            WHERE unlocked.user_id=u.id AND unlocked.portal_id=p.id)';
        $query = $db->prepare($sql);
        $query->execute($params);
        return $query->rowCount();
    }
}
