<?php
declare(strict_types=1);

final class WorldService
{
    private PDO $db;
    private array $catalog;
    private const CHUNK = 24;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->catalog = json_decode((string)file_get_contents(__DIR__ . '/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public function install(): void
    {
        try {
            if ((int)$this->db->query('SELECT version FROM world_meta WHERE id = 1')->fetchColumn() >= 3) return;
        } catch (PDOException $e) {
            if (!str_contains($e->getMessage(), "world_meta")) throw $e;
        }
        if ((int)$this->db->query("SELECT GET_LOCK('hitty_world_schema', 10)")->fetchColumn() !== 1)
            throw new RuntimeException('No se pudo preparar el mundo.');
        try {
            try {
                if ((int)$this->db->query('SELECT version FROM world_meta WHERE id = 1')->fetchColumn() >= 3) return;
            } catch (PDOException $e) {
                if (!str_contains($e->getMessage(), "world_meta")) throw $e;
            }
            foreach (explode(';', (string)file_get_contents(__DIR__ . '/schema.sql')) as $statement) {
                if (trim($statement) !== '') $this->db->exec($statement);
            }
            foreach (['world_sessions', 'world_messages'] as $table) {
                foreach (['dungeon_x', 'dungeon_y'] as $column) {
                    if (!$this->db->query("SHOW COLUMNS FROM $table LIKE '$column'")->fetchColumn())
                        $this->db->exec("ALTER TABLE $table ADD COLUMN $column INT NULL");
                }
            }
            if (!$this->db->query("SHOW INDEX FROM world_sessions WHERE Key_name = 'world_sessions_dungeon'")->fetchColumn())
                $this->db->exec('CREATE INDEX world_sessions_dungeon ON world_sessions (dungeon_x, dungeon_y, admitted)');
            if (!$this->db->query("SHOW INDEX FROM world_messages WHERE Key_name = 'world_messages_dungeon'")->fetchColumn())
                $this->db->exec('CREATE INDEX world_messages_dungeon ON world_messages (dungeon_x, dungeon_y, id)');
            $this->db->exec('CREATE TABLE IF NOT EXISTS world_meta (id TINYINT PRIMARY KEY, version SMALLINT NOT NULL) ENGINE=InnoDB');
            $this->db->exec('INSERT INTO world_meta (id, version) VALUES (1, 3) ON DUPLICATE KEY UPDATE version = 3');
        } finally {
            $this->db->query("SELECT RELEASE_LOCK('hitty_world_schema')");
        }
    }

    public function catalogue(): array { return $this->catalog; }

    private function discover(int $userId, string $kind, string $key, int $xp): void
    {
        $stmt = $this->db->prepare('INSERT IGNORE INTO world_discoveries (user_id, kind, discovery_key) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $kind, $key]);
        if ($stmt->rowCount() === 1) {
            $this->db->prepare('INSERT INTO world_progress (user_id, xp) VALUES (?, ?) ON DUPLICATE KEY UPDATE xp = xp + VALUES(xp)')->execute([$userId, $xp]);
        }
    }

    private function discoverWorld(int $userId, int $x, int $y): void
    {
        $cx = (int)floor($x / self::CHUNK); $cy = (int)floor($y / self::CHUNK);
        $this->discover($userId, 'chunk', "$cx,$cy", 8);
        $biome = $this->tile($x, $y)[0];
        if ($biome === 2) $this->discover($userId, 'milestone', 'forest', 35);
        if ($biome === 3) $this->discover($userId, 'milestone', 'ruins', 35);
    }

    public function progress(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT xp FROM world_progress WHERE user_id = ?');
        $stmt->execute([$userId]);
        $xp = (int)$stmt->fetchColumn();
        $level = 1 + (int)floor(sqrt($xp / 50));
        $milestones = $this->db->prepare("SELECT discovery_key FROM world_discoveries WHERE user_id = ? AND kind = 'milestone'");
        $milestones->execute([$userId]);
        $visited = $this->db->prepare("SELECT COUNT(*) FROM world_discoveries WHERE user_id = ? AND kind = 'chunk'");
        $visited->execute([$userId]);
        return ['xp' => $xp, 'level' => $level, 'nextLevelXp' => 50 * $level * $level,
            'visitedChunks' => (int)$visited->fetchColumn(), 'milestones' => $milestones->fetchAll(PDO::FETCH_COLUMN)];
    }

    public function searchCatalogue(int $userId, string $query, string $category, int $page): array
    {
        $this->active($userId);
        $query = mb_substr(trim($query), 0, 50);
        $page = max(0, min(100, $page));
        $patterns = [
            'tree' => '(^|_)(tree|pine|oak|palm|fir|willow)',
            'plant' => '(^|_)(plant|bush|flower|mushroom|hedge)',
            'seat' => '(^|_)(bench|chair|stool|sofa|couch)',
            'table' => '(^|_)(table|desk)',
            'wall' => '(^|_)(wall|fence|pillar)',
            'lamp' => '(^|_)(lamp|lantern|light)',
            'stone' => '(^|_)(stone|rock|crystal|ruin)',
        ];
        $where = ["b.type = 's'", 'b.width BETWEEN 1 AND 3', 'b.length BETWEEN 1 AND 3', 'c.cost_credits >= 0', 'c.cost_points = 0', "b.item_name REGEXP '^[A-Za-z0-9_]+$'"];
        $params = [$userId];
        if ($query !== '') {
            $where[] = '(b.item_name LIKE ? OR b.public_name LIKE ?)';
            $params[] = '%' . addcslashes($query, '%_\\') . '%';
            $params[] = '%' . addcslashes($query, '%_\\') . '%';
        }
        if (isset($patterns[$category])) { $where[] = 'b.item_name REGEXP ?'; $params[] = $patterns[$category]; }
        $sql = 'SELECT b.id, b.item_name AS classname, COALESCE(NULLIF(TRIM(b.public_name), \'\'), b.item_name) AS name, b.width, b.length, MIN(c.cost_credits) AS price FROM catalog_items c JOIN catalog_pages p ON p.id = c.page_id JOIN users viewer ON viewer.id = ? AND viewer.rank >= p.min_rank JOIN items_base b ON b.id = c.item_ids WHERE p.visible = \'1\' AND p.enabled = \'1\' AND ' . implode(' AND ', $where) . ' GROUP BY b.id, b.item_name, b.public_name, b.width, b.length ORDER BY name, b.id LIMIT 49 OFFSET ' . ($page * 48);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $hasMore = count($items) > 48;
        if ($hasMore) array_pop($items);
        $balance = $this->db->prepare('SELECT credits FROM users WHERE id = ?');
        $balance->execute([$userId]);
        return ['items' => $items, 'page' => $page, 'hasMore' => $hasMore, 'credits' => (int)$balance->fetchColumn()];
    }

    public function inventory(int $userId): array
    {
        $this->active($userId);
        $stmt = $this->db->prepare('SELECT i.item_id AS id, i.quantity, b.item_name AS classname, COALESCE(NULLIF(TRIM(b.public_name), \'\'), b.item_name) AS name, b.width, b.length FROM world_inventory i JOIN items_base b ON b.id = i.item_id WHERE i.user_id = ? AND i.quantity > 0 ORDER BY name, b.id LIMIT 500');
        $stmt->execute([$userId]);
        return ['permitAvailable' => $this->home($userId) === null, 'items' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function buy(int $userId, int $itemId): array
    {
        $this->active($userId);
        $this->db->beginTransaction();
        try {
            $item = $this->db->prepare("SELECT b.id, b.item_name, b.public_name, MIN(c.cost_credits) AS price FROM catalog_items c JOIN catalog_pages p ON p.id = c.page_id JOIN users viewer ON viewer.id = ? AND viewer.rank >= p.min_rank JOIN items_base b ON b.id = c.item_ids WHERE p.visible = '1' AND p.enabled = '1' AND b.id = ? AND b.type = 's' AND b.width BETWEEN 1 AND 3 AND b.length BETWEEN 1 AND 3 AND b.item_name REGEXP '^[A-Za-z0-9_]+$' AND c.cost_points = 0 AND c.cost_credits >= 0 GROUP BY b.id, b.item_name, b.public_name");
            $item->execute([$userId, $itemId]);
            $row = $item->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new DomainException('Este furni no está disponible en el catálogo del mundo.');
            if (!is_file(dirname(__DIR__, 2) . '/cdm.habboworld.be/dcr/hof_furni/icon/' . $row['item_name'] . '_icon.png'))
                throw new DomainException('Este furni aún no tiene un icono compatible con el mundo.');
            $price = (int)$row['price'];
            $balance = $this->db->prepare('SELECT credits FROM users WHERE id = ? FOR UPDATE');
            $balance->execute([$userId]);
            $currentCredits = $balance->fetchColumn();
            if ($currentCredits === false || (int)$currentCredits < $price) throw new DomainException('No tienes créditos suficientes.');
            if ($price > 0) $this->db->prepare('UPDATE users SET credits = credits - ? WHERE id = ?')->execute([$price, $userId]);
            $add = $this->db->prepare('INSERT INTO world_inventory (user_id, item_id, quantity) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE quantity = quantity + 1');
            $add->execute([$userId, $itemId]);
            $balance = $this->db->prepare('SELECT credits FROM users WHERE id = ?');
            $balance->execute([$userId]);
            $credits = (int)$balance->fetchColumn();
            $this->db->commit();
            return ['itemId' => $itemId, 'name' => trim((string)$row['public_name']) ?: $row['item_name'], 'credits' => $credits];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function placeItem(int $userId, int $itemId, int $x, int $y, int $rotation): array
    {
        $self = $this->active($userId);
        $home = $this->home($userId);
        if (!$home || (int)$self['house_id'] !== (int)$home['id']) throw new DomainException('Solo puedes colocar furnis dentro de tu casa.');
        if (!in_array($rotation, [0, 1], true)) throw new DomainException('Rotación inválida.');
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM world_houses WHERE id = ? AND owner_id = ? FOR UPDATE');
            $lock->execute([$home['id'], $userId]);
            if (!$lock->fetchColumn()) throw new DomainException('La casa ya no está disponible.');
            $item = $this->db->prepare('SELECT i.quantity, b.width, b.length FROM world_inventory i JOIN items_base b ON b.id = i.item_id WHERE i.user_id = ? AND i.item_id = ? FOR UPDATE');
            $item->execute([$userId, $itemId]);
            $owned = $item->fetch(PDO::FETCH_ASSOC);
            if (!$owned || (int)$owned['quantity'] < 1) throw new DomainException('Ese furni no está en tu mochila.');
            $width = (int)($rotation ? $owned['length'] : $owned['width']);
            $length = (int)($rotation ? $owned['width'] : $owned['length']);
            if ($width < 1 || $length < 1 || $x < 1 || $y < 1 || $x + $width - 1 > 10 || $y + $length - 1 > 8)
                throw new DomainException('Coloca el furni dentro del suelo libre de la casa.');
            // Keep the spawn point and exit clear for everyone.
            if ($x <= 6 && $x + $width - 1 >= 5 && $y <= 8 && $y + $length - 1 >= 7)
                throw new DomainException('Deja libre la entrada de la casa.');
            $placed = $this->db->prepare('SELECT w.x, w.y, w.rotation, b.width, b.length FROM world_house_items w JOIN items_base b ON b.id = w.item_id WHERE w.house_id = ?');
            $placed->execute([$home['id']]);
            foreach ($placed->fetchAll(PDO::FETCH_ASSOC) as $other) {
                $ow = (int)($other['rotation'] ? $other['length'] : $other['width']);
                $ol = (int)($other['rotation'] ? $other['width'] : $other['length']);
                if ($x < (int)$other['x'] + $ow && $x + $width > (int)$other['x'] && $y < (int)$other['y'] + $ol && $y + $length > (int)$other['y'])
                    throw new DomainException('Ya hay otro furni en ese espacio.');
            }
            $players = $this->db->prepare('SELECT x, y FROM world_sessions WHERE house_id = ? AND admitted = 1');
            $players->execute([$home['id']]);
            foreach ($players->fetchAll(PDO::FETCH_ASSOC) as $player) {
                if ((int)$player['x'] >= $x && (int)$player['x'] < $x + $width && (int)$player['y'] >= $y && (int)$player['y'] < $y + $length)
                    throw new DomainException('Hay una persona en ese espacio.');
            }
            $this->db->prepare('INSERT INTO world_house_items (house_id, item_id, x, y, rotation) VALUES (?, ?, ?, ?, ?)')->execute([$home['id'], $itemId, $x, $y, $rotation]);
            $placedId = (int)$this->db->lastInsertId();
            $this->db->prepare('UPDATE world_inventory SET quantity = quantity - 1 WHERE user_id = ? AND item_id = ?')->execute([$userId, $itemId]);
            $this->db->commit();
            return ['id' => $placedId, 'x' => $x, 'y' => $y];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function pickUpItem(int $userId, int $placedId): array
    {
        $self = $this->active($userId);
        $home = $this->home($userId);
        if (!$home || (int)$self['house_id'] !== (int)$home['id']) throw new DomainException('Solo puedes recoger furnis dentro de tu casa.');
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM world_houses WHERE id = ? AND owner_id = ? FOR UPDATE');
            $lock->execute([$home['id'], $userId]);
            if (!$lock->fetchColumn()) throw new DomainException('La casa ya no está disponible.');
            $item = $this->db->prepare('SELECT item_id FROM world_house_items WHERE id = ? AND house_id = ? FOR UPDATE');
            $item->execute([$placedId, $home['id']]);
            $itemId = $item->fetchColumn();
            if ($itemId === false) throw new DomainException('No se encontró ese furni.');
            $this->db->prepare('DELETE FROM world_house_items WHERE id = ?')->execute([$placedId]);
            $this->db->prepare('INSERT INTO world_inventory (user_id, item_id, quantity) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE quantity = quantity + 1')->execute([$userId, $itemId]);
            $this->db->commit();
            return ['itemId' => (int)$itemId];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function hash(int $x, int $y, int $salt = 0): int
    {
        return (int)sprintf('%u', crc32("hitty-world-v1:$salt:$x:$y"));
    }

    private function mod(int $value, int $divisor): int
    {
        return (($value % $divisor) + $divisor) % $divisor;
    }

    public function isPlot(int $x, int $y): bool
    {
        return $this->mod($x - 12, self::CHUNK) === 0
            && $this->mod($y - 12, self::CHUNK) === 0
            && (abs($x) > 18 || abs($y) > 18);
    }

    public function isDungeonEntrance(int $x, int $y): bool
    {
        if ($x === 30 && $y === 6) return true; // The first ruins are reachable from the plaza.
        if ($this->mod($x, self::CHUNK) !== 6 || $this->mod($y, self::CHUNK) !== 6) return false;
        if (max(abs($x), abs($y)) < 25) return false;
        $biome = 1 + $this->hash((int)floor($x / 72), (int)floor($y / 72), 1) % 3;
        return $biome === 3 && $this->hash((int)floor($x / self::CHUNK), (int)floor($y / self::CHUNK), 9) % 4 === 0;
    }

    private function nearDungeonEntrance(int $x, int $y): bool
    {
        $cx = (int)round(($x - 6) / self::CHUNK) * self::CHUNK + 6;
        $cy = (int)round(($y - 6) / self::CHUNK) * self::CHUNK + 6;
        return $this->isDungeonEntrance($cx, $cy) && abs($x - $cx) <= 2 && abs($y - $cy) <= 2;
    }

    private function nearPlot(int $x, int $y): bool
    {
        $px = (int)floor(($x - 12) / self::CHUNK) * self::CHUNK + 12;
        $py = (int)floor(($y - 12) / self::CHUNK) * self::CHUNK + 12;
        return abs($x - $px) <= 5 && abs($y - $py) <= 5;
    }

    public function tile(int $x, int $y): array
    {
        if (max(abs($x), abs($y)) <= 9) return [0, -1, -1]; // Central plaza.
        if ($this->isDungeonEntrance($x, $y)) return [6, -1, -1];
        if ($this->nearDungeonEntrance($x, $y)) return [3, -1, -1];
        $onRoad = $this->mod($x, self::CHUNK) <= 1 || $this->mod($y, self::CHUNK) <= 1;
        $regionX = (int)floor($x / 72);
        $regionY = (int)floor($y / 72);
        $biome = 1 + $this->hash($regionX, $regionY, 1) % 3; // meadow, forest, ruins
        if ($onRoad) return [4, -1, -1];
        if ($this->nearPlot($x, $y)) return [5, -1, -1];
        $roll = $this->hash($x, $y, 2) % 100;
        $kinds = $biome === 2 ? ['tree', 'tree', 'plant', 'stone']
            : ($biome === 3 ? ['stone', 'wall', 'lamp', 'stone'] : ['plant', 'seat', 'table', 'lamp']);
        $threshold = $biome === 2 ? 12 : ($biome === 3 ? 9 : 5);
        if ($roll >= $threshold) return [$biome, -1, -1];
        $kind = $kinds[$this->hash($x, $y, 3) % count($kinds)];
        $kindIndex = array_search($kind, array_keys($this->catalog['palette']), true);
        $items = $this->catalog['palette'][$kind];
        return [$biome, $kindIndex, $this->hash($x, $y, 4) % count($items)];
    }

    public function chunk(int $cx, int $cy): array
    {
        if (abs($cx) > 100000 || abs($cy) > 100000) throw new DomainException('Coordenadas fuera del mundo.');
        $tiles = [];
        for ($y = $cy * self::CHUNK; $y < ($cy + 1) * self::CHUNK; $y++) {
            for ($x = $cx * self::CHUNK; $x < ($cx + 1) * self::CHUNK; $x++) $tiles[] = $this->tile($x, $y);
        }
        $entranceX = $cx * self::CHUNK + 6;
        $entranceY = $cy * self::CHUNK + 6;
        return ['cx' => $cx, 'cy' => $cy, 'tiles' => $tiles,
            'entrance' => $this->isDungeonEntrance($entranceX, $entranceY) ? ['x' => $entranceX, 'y' => $entranceY] : null];
    }

    private function dungeonMap(int $worldX, int $worldY): array
    {
        $map = array_fill(0, 21 * 21, 1);
        $stack = [[0, 0]];
        $visited = ['0,0' => true];
        $map[1 + 21] = 0;
        while ($stack) {
            [$cx, $cy] = $stack[count($stack) - 1];
            $neighbors = [];
            foreach ([[1, 0], [0, 1], [-1, 0], [0, -1]] as [$dx, $dy]) {
                $nx = $cx + $dx; $ny = $cy + $dy;
                if ($nx >= 0 && $nx < 10 && $ny >= 0 && $ny < 10 && !isset($visited["$nx,$ny"]))
                    $neighbors[] = [$nx, $ny, $dx, $dy];
            }
            if (!$neighbors) { array_pop($stack); continue; }
            usort($neighbors, fn($a, $b) => $this->hash($worldX + $a[0] * 101, $worldY + $a[1] * 97, 12)
                <=> $this->hash($worldX + $b[0] * 101, $worldY + $b[1] * 97, 12));
            [$nx, $ny, $dx, $dy] = $neighbors[0];
            $visited["$nx,$ny"] = true;
            $map[(1 + 2 * $cx + $dx) + 21 * (1 + 2 * $cy + $dy)] = 0;
            $map[(1 + 2 * $nx) + 21 * (1 + 2 * $ny)] = 0;
            $stack[] = [$nx, $ny];
        }
        // A few loops make exploration less linear while preserving connectivity.
        for ($y = 1; $y < 20; $y++) for ($x = 1; $x < 20; $x++) {
            if ($map[$x + 21 * $y] === 1 && ($x % 2 !== $y % 2) && $this->hash($worldX + $x, $worldY + $y, 13) % 13 === 0)
                $map[$x + 21 * $y] = 0;
        }
        return $map;
    }

    public function dungeon(int $userId): array
    {
        $self = $this->active($userId);
        if ($self['dungeon_x'] === null || $self['dungeon_y'] === null) throw new DomainException('No estás dentro de una mazmorra.');
        $map = $this->dungeonMap((int)$self['dungeon_x'], (int)$self['dungeon_y']);
        return ['origin' => ['x' => (int)$self['dungeon_x'], 'y' => (int)$self['dungeon_y']],
            'size' => 21, 'tiles' => $map];
    }

    public function enterDungeon(int $userId, int $x, int $y): array
    {
        $self = $this->active($userId);
        if ($self['house_id'] !== null || $self['dungeon_x'] !== null || !$this->isDungeonEntrance($x, $y)
            || abs((int)$self['x'] - $x) > 4 || abs((int)$self['y'] - $y) > 4)
            throw new DomainException('Acércate a la entrada de la mazmorra.');
        $this->db->prepare('UPDATE world_sessions SET dungeon_x = ?, dungeon_y = ?, x = 1, y = 1, last_move_at = NULL WHERE user_id = ?')->execute([$x, $y, $userId]);
        $this->discover($userId, 'milestone', 'dungeon', 65);
        return ['dungeon' => ['x' => $x, 'y' => $y], 'x' => 1, 'y' => 1];
    }

    public function leaveDungeon(int $userId): array
    {
        $self = $this->active($userId);
        if ($self['dungeon_x'] === null) throw new DomainException('No estás dentro de una mazmorra.');
        $x = (int)$self['dungeon_x']; $y = (int)$self['dungeon_y'] + 2;
        $this->db->prepare('UPDATE world_sessions SET dungeon_x = NULL, dungeon_y = NULL, x = ?, y = ?, last_move_at = NULL WHERE user_id = ?')->execute([$x, $y, $userId]);
        return ['dungeon' => null, 'x' => $x, 'y' => $y];
    }

    private function home(int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT id, owner_id, x, y, is_open FROM world_houses WHERE owner_id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function touch(int $userId): array
    {
        $this->db->beginTransaction();
        try {
            $this->db->query('SELECT capacity FROM world_gate WHERE id = 1 FOR UPDATE')->fetchColumn();
            $this->db->exec('DELETE FROM world_sessions WHERE seen_at < NOW(6) - INTERVAL 35 SECOND');
            $stmt = $this->db->prepare('SELECT * FROM world_sessions WHERE user_id = ? FOR UPDATE');
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $home = $this->home($userId);
                $insert = $this->db->prepare('INSERT INTO world_sessions (user_id, queued_at, seen_at, x, y, house_id) VALUES (?, NOW(6), NOW(6), ?, ?, ?)');
                $insert->execute([$userId, $home ? 5 : 0, $home ? 5 : 0, $home['id'] ?? null]);
            } else {
                $this->db->prepare('UPDATE world_sessions SET seen_at = NOW(6) WHERE user_id = ?')->execute([$userId]);
            }
            $capacity = (int)$this->db->query('SELECT capacity FROM world_gate WHERE id = 1')->fetchColumn();
            $admitted = (int)$this->db->query('SELECT COUNT(*) FROM world_sessions WHERE admitted = 1')->fetchColumn();
            $free = max(0, $capacity - $admitted);
            if ($free > 0) {
                $promote = $this->db->prepare("UPDATE world_sessions SET admitted = 1 WHERE admitted = 0 ORDER BY queued_at, user_id LIMIT $free");
                $promote->execute();
            }
            $stmt->execute([$userId]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            $queue = 0;
            if (!(int)$session['admitted']) {
                $q = $this->db->prepare('SELECT COUNT(*) FROM world_sessions WHERE admitted = 0 AND (queued_at < ? OR (queued_at = ? AND user_id <= ?))');
                $q->execute([$session['queued_at'], $session['queued_at'], $userId]);
                $queue = (int)$q->fetchColumn();
            }
            $online = (int)$this->db->query('SELECT COUNT(*) FROM world_sessions WHERE admitted = 1')->fetchColumn();
            $this->db->commit();
            if ((int)$session['admitted'] && $session['house_id'] === null && $session['dungeon_x'] === null)
                $this->discoverWorld($userId, (int)$session['x'], (int)$session['y']);
            return ['admitted' => (bool)$session['admitted'], 'queue' => $queue, 'online' => $online, 'capacity' => $capacity,
                'x' => (int)$session['x'], 'y' => (int)$session['y'], 'houseId' => $session['house_id'] === null ? null : (int)$session['house_id'],
                'dungeon' => $session['dungeon_x'] === null ? null : ['x' => (int)$session['dungeon_x'], 'y' => (int)$session['dungeon_y']],
                'home' => $this->home($userId)];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function active(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM world_sessions WHERE user_id = ? AND admitted = 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('Espera tu turno para entrar al mundo.');
        return $row;
    }

    public function state(int $userId, int $after): array
    {
        $self = $this->touch($userId);
        if (!$self['admitted']) return $self;
        $houseId = $self['houseId'];
        if ($self['dungeon'] !== null) {
            $origin = $self['dungeon'];
            $players = $this->db->prepare('SELECT s.user_id AS id, u.username, u.look, s.x, s.y FROM world_sessions s JOIN users u ON u.id = s.user_id WHERE s.admitted = 1 AND s.dungeon_x = ? AND s.dungeon_y = ? ORDER BY (s.user_id = ?) DESC, ABS(s.x - ?) + ABS(s.y - ?), s.user_id LIMIT 24');
            $players->execute([$origin['x'], $origin['y'], $userId, $self['x'], $self['y']]);
            $houses = null;
            $order = $after === 0 ? 'DESC' : 'ASC';
            $messages = $this->db->prepare("SELECT m.id, u.username, m.message, m.x, m.y FROM world_messages m JOIN users u ON u.id = m.user_id WHERE m.id > ? AND m.dungeon_x = ? AND m.dungeon_y = ? ORDER BY m.id $order LIMIT 30");
            $messages->execute([$after, $origin['x'], $origin['y']]);
            $items = [];
        } elseif ($houseId === null) {
            // Interest management: a client only receives its closest 24 avatars.
            $players = $this->db->prepare('SELECT s.user_id AS id, u.username, u.look, s.x, s.y FROM world_sessions s JOIN users u ON u.id = s.user_id WHERE s.admitted = 1 AND s.house_id IS NULL AND s.dungeon_x IS NULL AND s.x BETWEEN ? AND ? AND s.y BETWEEN ? AND ? ORDER BY (s.user_id = ?) DESC, ABS(s.x - ?) + ABS(s.y - ?), s.user_id LIMIT 24');
            $players->execute([$self['x'] - 18, $self['x'] + 18, $self['y'] - 18, $self['y'] + 18, $userId, $self['x'], $self['y']]);
            $houses = $this->db->prepare('SELECT h.id, h.owner_id, u.username AS owner, h.x, h.y, h.is_open FROM world_houses h JOIN users u ON u.id = h.owner_id WHERE h.x BETWEEN ? AND ? AND h.y BETWEEN ? AND ?');
            $houses->execute([$self['x'] - 28, $self['x'] + 28, $self['y'] - 28, $self['y'] + 28]);
            $order = $after === 0 ? 'DESC' : 'ASC';
            $messages = $this->db->prepare("SELECT m.id, u.username, m.message, m.x, m.y FROM world_messages m JOIN users u ON u.id = m.user_id WHERE m.id > ? AND m.house_id IS NULL AND m.dungeon_x IS NULL AND m.x BETWEEN ? AND ? AND m.y BETWEEN ? AND ? ORDER BY m.id $order LIMIT 30");
            $messages->execute([$after, $self['x'] - 16, $self['x'] + 16, $self['y'] - 16, $self['y'] + 16]);
            $items = [];
        } else {
            $players = $this->db->prepare('SELECT s.user_id AS id, u.username, u.look, s.x, s.y FROM world_sessions s JOIN users u ON u.id = s.user_id WHERE s.admitted = 1 AND s.house_id = ? ORDER BY (s.user_id = ?) DESC, ABS(s.x - ?) + ABS(s.y - ?), s.user_id LIMIT 24');
            $players->execute([$houseId, $userId, $self['x'], $self['y']]);
            $houses = null;
            $order = $after === 0 ? 'DESC' : 'ASC';
            $messages = $this->db->prepare("SELECT m.id, u.username, m.message, m.x, m.y FROM world_messages m JOIN users u ON u.id = m.user_id WHERE m.id > ? AND m.house_id = ? ORDER BY m.id $order LIMIT 30");
            $messages->execute([$after, $houseId]);
            $houseItems = $this->db->prepare('SELECT w.id, w.x, w.y, w.rotation, b.id AS item_id, b.item_name AS classname, COALESCE(NULLIF(TRIM(b.public_name), \'\'), b.item_name) AS name, b.width, b.length, b.allow_walk FROM world_house_items w JOIN items_base b ON b.id = w.item_id WHERE w.house_id = ? ORDER BY w.y, w.x');
            $houseItems->execute([$houseId]);
            $items = $houseItems->fetchAll(PDO::FETCH_ASSOC);
        }
        $newMessages = $messages->fetchAll(PDO::FETCH_ASSOC);
        if ($after === 0) $newMessages = array_reverse($newMessages);
        return $self + ['players' => $players->fetchAll(PDO::FETCH_ASSOC), 'houses' => $houses ? $houses->fetchAll(PDO::FETCH_ASSOC) : [], 'items' => $items, 'messages' => $newMessages,
            'progress' => $this->progress($userId)];
    }

    public function move(int $userId, int $dx, int $dy): array
    {
        if (abs($dx) + abs($dy) !== 1) throw new DomainException('Movimiento inválido.');
        $self = $this->active($userId);
        $x = (int)$self['x'] + $dx;
        $y = (int)$self['y'] + $dy;
        if (abs($x) > 2400000 || abs($y) > 2400000) throw new DomainException('Límite del mundo.');
        if ($self['dungeon_x'] !== null) {
            $map = $this->dungeonMap((int)$self['dungeon_x'], (int)$self['dungeon_y']);
            if ($x < 0 || $x >= 21 || $y < 0 || $y >= 21 || $map[$x + $y * 21] !== 0)
                throw new DomainException('Hay una pared en la mazmorra.');
        } elseif ($self['house_id'] !== null) {
            if ($x < 1 || $x > 10 || $y < 1 || $y > 8) throw new DomainException('Hay una pared.');
            $furniture = $this->db->prepare("SELECT w.x, w.y, w.rotation, b.width, b.length FROM world_house_items w JOIN items_base b ON b.id = w.item_id WHERE w.house_id = ? AND b.allow_walk = '0' AND w.x BETWEEN ? AND ? AND w.y BETWEEN ? AND ?");
            $furniture->execute([$self['house_id'], $x - 3, $x, $y - 3, $y]);
            foreach ($furniture->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $width = (int)($item['rotation'] ? $item['length'] : $item['width']);
                $length = (int)($item['rotation'] ? $item['width'] : $item['length']);
                if ($x >= (int)$item['x'] && $x < (int)$item['x'] + $width && $y >= (int)$item['y'] && $y < (int)$item['y'] + $length)
                    throw new DomainException('Hay un furni en el camino.');
            }
        } else {
            $tile = $this->tile($x, $y);
            if ($tile[1] >= 0) throw new DomainException('Hay un furni en el camino.');
            $houses = $this->db->prepare('SELECT 1 FROM world_houses WHERE x BETWEEN ? AND ? AND y BETWEEN ? AND ? LIMIT 1');
            $houses->execute([$x - 2, $x + 2, $y - 2, $y + 2]);
            if ($houses->fetchColumn()) throw new DomainException('Entra por la puerta de la casa.');
        }
        $update = $this->db->prepare('UPDATE world_sessions SET x = ?, y = ?, last_move_at = NOW(6) WHERE user_id = ? AND admitted = 1 AND (last_move_at IS NULL OR last_move_at < NOW(6) - INTERVAL 85000 MICROSECOND)');
        $update->execute([$x, $y, $userId]);
        if ($update->rowCount() === 0) throw new DomainException('Muévete un poco más despacio.');
        return ['x' => $x, 'y' => $y];
    }

    public function claim(int $userId, int $x, int $y): array
    {
        $self = $this->active($userId);
        if ($self['house_id'] !== null || $self['dungeon_x'] !== null || abs((int)$self['x'] - $x) > 4 || abs((int)$self['y'] - $y) > 4 || !$this->isPlot($x, $y))
            throw new DomainException('Acércate a una parcela libre para colocar el furni de alquiler.');
        if ($this->home($userId)) throw new DomainException('Ya tienes una casa.');
        try {
            $stmt = $this->db->prepare('INSERT INTO world_houses (owner_id, x, y) VALUES (?, ?, ?)');
            $stmt->execute([$userId, $x, $y]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') throw new DomainException('Esa parcela ya está ocupada o ya tienes una casa.');
            throw $e;
        }
        $home = $this->home($userId);
        $this->discover($userId, 'milestone', 'home', 50);
        return ['id' => (int)$home['id'], 'x' => $x, 'y' => $y];
    }

    public function enter(int $userId, int $houseId): array
    {
        $self = $this->active($userId);
        if ($self['house_id'] !== null || $self['dungeon_x'] !== null) throw new DomainException('Primero sal del lugar actual.');
        $stmt = $this->db->prepare('SELECT * FROM world_houses WHERE id = ?');
        $stmt->execute([$houseId]);
        $house = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$house || (!(int)$house['is_open'] && (int)$house['owner_id'] !== $userId)) throw new DomainException('Esta casa está cerrada.');
        if (abs((int)$self['x'] - (int)$house['x']) > 5 || abs((int)$self['y'] - (int)$house['y']) > 5)
            throw new DomainException('Acércate a la entrada de la casa.');
        $this->db->prepare('UPDATE world_sessions SET house_id = ?, x = 5, y = 7, last_move_at = NULL WHERE user_id = ?')->execute([$houseId, $userId]);
        return ['houseId' => $houseId, 'x' => 5, 'y' => 7];
    }

    public function leaveHouse(int $userId): array
    {
        $self = $this->active($userId);
        if ($self['house_id'] === null) throw new DomainException('No estás dentro de una casa.');
        $stmt = $this->db->prepare('SELECT x, y FROM world_houses WHERE id = ?');
        $stmt->execute([$self['house_id']]);
        $house = $stmt->fetch(PDO::FETCH_ASSOC);
        $x = (int)$house['x']; $y = (int)$house['y'] + 4;
        $this->db->prepare('UPDATE world_sessions SET house_id = NULL, x = ?, y = ?, last_move_at = NULL WHERE user_id = ?')->execute([$x, $y, $userId]);
        return ['houseId' => null, 'x' => $x, 'y' => $y];
    }

    public function toggleHome(int $userId): array
    {
        $this->active($userId);
        $this->db->prepare('UPDATE world_houses SET is_open = 1 - is_open WHERE owner_id = ?')->execute([$userId]);
        $home = $this->home($userId);
        if (!$home) throw new DomainException('Todavía no tienes una casa.');
        return ['open' => (bool)$home['is_open']];
    }

    public function chat(int $userId, string $message): array
    {
        $self = $this->active($userId);
        $message = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', $message) ?? '');
        if ($message === '' || mb_strlen($message) > 200) throw new DomainException('Escribe un mensaje de hasta 200 caracteres.');
        $rate = $this->db->prepare('SELECT created_at FROM world_messages WHERE user_id = ? ORDER BY id DESC LIMIT 1');
        $rate->execute([$userId]);
        $last = $rate->fetchColumn();
        if ($last && strtotime((string)$last) >= time() - 1) throw new DomainException('Espera un momento antes de volver a hablar.');
        $stmt = $this->db->prepare('INSERT INTO world_messages (user_id, house_id, dungeon_x, dungeon_y, x, y, message) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $self['house_id'], $self['dungeon_x'], $self['dungeon_y'], $self['x'], $self['y'], $message]);
        return ['id' => (int)$this->db->lastInsertId()];
    }

    public function leave(int $userId): void
    {
        $this->db->prepare('DELETE FROM world_sessions WHERE user_id = ?')->execute([$userId]);
    }
}
