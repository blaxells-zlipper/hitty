<?php
declare(strict_types=1);

final class NitroGate
{
    public static function reserve(PDO $db, int $userId, int $online, int $limit = 100): array
    {
        $db->exec('CREATE TABLE IF NOT EXISTS world_nitro_queue (user_id INT NOT NULL PRIMARY KEY, queued_at DATETIME(6) NOT NULL, seen_at DATETIME(6) NOT NULL, INDEX world_nitro_queue_order (queued_at, user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS world_nitro_reservations (user_id INT NOT NULL PRIMARY KEY, expires_at DATETIME(6) NOT NULL, INDEX world_nitro_reservations_expiry (expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        if ((int)$db->query("SELECT GET_LOCK('hitty_nitro_gate', 5)")->fetchColumn() !== 1)
            throw new RuntimeException('No se pudo comprobar el acceso al mundo.');
        try {
            $db->exec('DELETE FROM world_nitro_queue WHERE seen_at < NOW(6) - INTERVAL 30 SECOND');
            $db->exec('DELETE FROM world_nitro_reservations WHERE expires_at < NOW(6)');
            $present = $db->prepare('SELECT 1 FROM world_nitro_presence WHERE user_id=?');
            $present->execute([$userId]);
            if ($present->fetchColumn()) {
                $db->prepare('INSERT INTO world_nitro_reservations(user_id,expires_at) VALUES (?,NOW(6)+INTERVAL 120 SECOND) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at)')->execute([$userId]);
                return ['admitted'=>true,'position'=>0];
            }
            $reserved = $db->prepare('SELECT 1 FROM world_nitro_reservations WHERE user_id = ?');
            $reserved->execute([$userId]);
            if ($reserved->fetchColumn()) {
                // Give this new client load a full lease, even when reusing a prior admission.
                $db->prepare('UPDATE world_nitro_reservations SET expires_at=NOW(6)+INTERVAL 120 SECOND WHERE user_id=?')->execute([$userId]);
                return ['admitted' => true, 'position' => 0];
            }
            $db->prepare('INSERT INTO world_nitro_queue (user_id, queued_at, seen_at) VALUES (?, NOW(6), NOW(6)) ON DUPLICATE KEY UPDATE seen_at = NOW(6)')->execute([$userId]);
            $position = $db->prepare('SELECT COUNT(*) FROM world_nitro_queue WHERE queued_at < (SELECT queued_at FROM world_nitro_queue WHERE user_id = ?) OR (queued_at = (SELECT queued_at FROM world_nitro_queue WHERE user_id = ?) AND user_id <= ?)');
            $position->execute([$userId, $userId, $userId]);
            $place = (int)$position->fetchColumn();
            $leases = (int)$db->query('SELECT COUNT(*) FROM world_nitro_reservations r LEFT JOIN world_nitro_presence p ON p.user_id=r.user_id WHERE p.user_id IS NULL')->fetchColumn();
            if ($place === 1 && $online + $leases < $limit) {
                $db->prepare('DELETE FROM world_nitro_queue WHERE user_id = ?')->execute([$userId]);
                $db->prepare('INSERT INTO world_nitro_reservations (user_id, expires_at) VALUES (?, NOW(6) + INTERVAL 120 SECOND) ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at)')->execute([$userId]);
                return ['admitted' => true, 'position' => 0];
            }
            return ['admitted' => false, 'position' => max(1, $place)];
        } finally {
            $db->query("SELECT RELEASE_LOCK('hitty_nitro_gate')");
        }
    }
}
