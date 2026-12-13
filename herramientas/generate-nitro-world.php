<?php
declare(strict_types=1);

// Creates the first outdoor world as an ordinary Habbo room. Nitro and the
// emulator then own avatar movement, chat, actions, furniture and collision.
require dirname(__DIR__) . '/Pack Habboworld/habboworld.be/app/src/Database.php';
$db = (new Database())->getConnection();
$catalog = json_decode((string)file_get_contents(dirname(__DIR__) . '/Pack Habboworld/habboworld.be/world/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
$chunkX = (int)(getenv('HITTY_WORLD_CHUNK_X') ?: 0);
$chunkY = (int)(getenv('HITTY_WORLD_CHUNK_Y') ?: 0);
$seed = getenv('HITTY_WORLD_SEED') ?: 'hitty-world-v1';
if (abs($chunkX) > 4096 || abs($chunkY) > 4096 || strlen($seed) > 80) throw new RuntimeException('Coordenadas o semilla inválidas.');
$lock = 'hwgen:' . substr(hash('sha256', "$seed:$chunkX:$chunkY"), 0, 48);
$acquire = $db->prepare('SELECT GET_LOCK(?, 15)');
$acquire->execute([$lock]);
if ((int)$acquire->fetchColumn() !== 1) throw new RuntimeException('El sector se está generando.');
$part = static fn(int $n): string => ($n < 0 ? 'm' . abs($n) : 'p' . $n);
$name = $seed === 'hitty-world-v1' ? ($chunkX === 0 && $chunkY === 0 ? 'hitty_world_v3' : 'hitty_w_' . $part($chunkX) . '_' . $part($chunkY)) : 'hw_' . substr(hash('sha256', "$seed:$chunkX:$chunkY"), 0, 16);
$db->exec('CREATE TABLE IF NOT EXISTS world_nitro_chunks (cx INT NOT NULL, cy INT NOT NULL, room_id INT NOT NULL, seed VARCHAR(80) NOT NULL, PRIMARY KEY (cx, cy), UNIQUE KEY world_nitro_room (room_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$mapped=$db->prepare('SELECT seed FROM world_nitro_chunks WHERE cx=? AND cy=?');
$mapped->execute([$chunkX,$chunkY]);
if (($savedSeed=$mapped->fetchColumn()) && $savedSeed!==$seed) throw new RuntimeException('Este servidor ya tiene otra semilla; usa una base de datos nueva para otro mundo.');
$existing = $db->prepare('SELECT id FROM rooms WHERE model = ?');
$existing->execute([$name]);
if ($roomId = $existing->fetchColumn()) {
    $db->prepare('INSERT INTO world_nitro_chunks (cx, cy, room_id, seed) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE room_id = VALUES(room_id), seed = VALUES(seed)')->execute([$chunkX, $chunkY, (int)$roomId, $seed]);
    echo "El mundo Nitro ya existe: sala $roomId\n";
    if($chunkX===0&&$chunkY===0)file_put_contents(dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/nitro-world.json',json_encode(['roomId'=>(int)$roomId,'model'=>$name,'seed'=>$seed,'size'=>48,'engine'=>'nitro','procedural'=>true],JSON_PRETTY_PRINT)."\n");
    exit;
}
$owner = $db->query("SELECT id FROM users WHERE username = 'HittyAdmin'")->fetchColumn();
if (!$owner) throw new RuntimeException('Falta HittyAdmin.');

$size = 48;
$center = intdiv($size, 2);
$map = [];
for ($y = 0; $y < $size; $y++) {
    $map[] = str_repeat('0', $size);
}
$heightmap = implode("\r\n", $map);
$base = [];
foreach ($db->query("SELECT id, item_name, width, length, type, allow_walk FROM items_base WHERE type = 's'") as $item) {
    $base[$item['item_name']] = $item;
}
$palette = [];
foreach ($catalog['palette'] as $kind => $entries) {
    $palette[$kind] = array_values(array_filter(array_map(static fn(array $e) => $base[$e['classname']] ?? null, $entries)));
}
$outdoor = [
    'tree' => ['eco_tree1', 'eco_tree2', 'env_tree1', 'env_tree2', 'env_tree3', 'env_tree4', 'ashtree'],
    'plant' => ['plant_weedbush1', 'archi_23_hedge_01', 'archi_23_hedge_01_01'],
    'stone' => ['zengarden_rock1', 'zengarden_rock2', 'zengarden_rock3', 'zengarden_stone1', 'zengarden_stone2'],
    'seat' => ['archi_23_concrete_bench_01', 'urban_bench', 'es_bench'],
    'lamp' => ['modrn_lamp', 'cabana_lamp'],
    'wall' => ['urban_fence', 'rusticroots_wall'],
];
foreach ($outdoor as $kind => $names) {
    $palette[$kind] = array_values(array_filter(array_map(static fn(string $n) => $base[$n] ?? null, $names)));
}
$terrain = array_map(static fn(string $n) => $base[$n] ?? null, $catalog['terrain']);
foreach ($terrain as $item) if (!$item) throw new RuntimeException('Falta un piso del catálogo.');

function randomFor(int $x, int $y, int $salt = 0): int {
    global $chunkX, $chunkY, $seed;
    return (int)(crc32("$seed:$chunkX:$chunkY:$x:$y:$salt") & 0x7fffffff);
}
function ground(int $x, int $y): string {
    global $chunkX, $chunkY;
    if ($chunkX === 0 && $chunkY === 0 && abs($x - 24) <= 6 && abs($y - 24) <= 6) return 'plaza';
    if (abs($x - 24) <= 2 || abs($y - 24) <= 2) return 'plaza';
    if ($chunkX !== 0 || $chunkY !== 0) {
        $biomes = ['forest', 'meadow', 'ruins'];
        return $biomes[randomFor(intdiv($x, 12), intdiv($y, 12), 18) % 3];
    }
    if ($x < 19 && $y < 19) return 'forest';
    if ($x > 29 && $y < 19) return 'ruins';
    return 'meadow';
}
$occupied = [];
$pieces = [];
function place(array $item, int $x, int $y, array &$occupied, array &$pieces, bool $floor = false): bool {
    $w = max(1, (int)$item['width']); $h = max(1, (int)$item['length']);
    if ($x < 2 || $y < 2 || $x + $w > 46 || $y + $h > 46) return false;
    if (!$floor) {
        for ($dy = 0; $dy < $h; $dy++) for ($dx = 0; $dx < $w; $dx++) {
            if (isset($occupied[($x + $dx) . ',' . ($y + $dy)])) return false;
            if (abs($x + $dx - 24) <= 3 || abs($y + $dy - 24) <= 3) return false;
        }
        for ($dy = 0; $dy < $h; $dy++) for ($dx = 0; $dx < $w; $dx++) $occupied[($x + $dx) . ',' . ($y + $dy)] = true;
    }
    $pieces[] = [(int)$item['id'], $x, $y];
    return true;
}
// The original room-floor furnis form the plaza, roads and patches of grass.
for ($y = 2; $y < 46; $y++) for ($x = 2; $x < 46; $x++) {
    $biome = ground($x, $y);
    if ($biome === 'plaza') {
        place($terrain['plaza'], $x, $y, $occupied, $pieces, true);
    } elseif ($biome === 'forest' && randomFor($x, $y, 9) % 8 === 0) {
        place($terrain['forest'], $x, $y, $occupied, $pieces, true);
    } elseif ($biome === 'ruins' && $x % 2 === 0 && $y % 2 === 0 && randomFor($x, $y, 9) % 4 === 0) {
        place($terrain['ruins'], $x, $y, $occupied, $pieces, true);
    } elseif ($biome === 'meadow' && randomFor($x, $y, 9) % 13 === 0) {
        place($terrain['meadow'], $x, $y, $occupied, $pieces, true);
    }
}
for ($y = 3; $y < 45; $y++) for ($x = 3; $x < 45; $x++) {
    $biome = ground($x, $y);
    if ($biome === 'plaza') continue;
    $roll = randomFor($x, $y, 1) % 100;
    $kind = match ($biome) {
        'forest' => $roll < 8 ? 'tree' : ($roll < 13 ? 'plant' : ($roll < 15 ? 'stone' : null)),
        'ruins' => $roll < 6 ? 'stone' : ($roll < 9 ? 'wall' : ($roll < 11 ? 'plant' : null)),
        default => $roll < 2 ? 'tree' : ($roll < 5 ? 'plant' : ($roll < 6 ? 'stone' : null)),
    };
    if (!$kind || !$palette[$kind]) continue;
    $item = $palette[$kind][randomFor($x, $y, 2) % count($palette[$kind])];
    if ((int)$item['width'] > 3 || (int)$item['length'] > 3) continue;
    place($item, $x, $y, $occupied, $pieces);
}
foreach ([[17, 20, 'seat'], [32, 20, 'seat'], [17, 29, 'seat'], [32, 29, 'seat'], [18, 18, 'lamp'], [31, 18, 'lamp'], [18, 31, 'lamp'], [31, 31, 'lamp']] as [$x, $y, $kind]) {
    foreach ($palette[$kind] as $item) if (place($item, $x, $y, $occupied, $pieces)) break;
}
if(getenv('HITTY_WORLD_PROCEDURAL')==='0')$pieces=[];

$db->beginTransaction();
$db->prepare("INSERT INTO room_models (name, door_x, door_y, door_dir, heightmap, public_items, club_only) VALUES (?, ?, ?, 2, ?, '', '0')")
    ->execute([$name, $center, $center, $heightmap]);
$db->prepare("INSERT INTO rooms (owner_id, owner_name, name, description, model, state, users_max, is_public, allow_walkthrough, allow_hidewall, move_diagonally, paper_floor) VALUES (?, 'HittyAdmin', 'Hitty World', 'Mundo procedural · plaza, bosque, pradera y ruinas', ?, 'open', 100, '1', '1', '1', '1', '108')")
    ->execute([(int)$owner, $name]);
$roomId = (int)$db->lastInsertId();
$db->prepare('INSERT INTO world_nitro_chunks (cx, cy, room_id, seed) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE room_id = VALUES(room_id), seed = VALUES(seed)')->execute([$chunkX, $chunkY, $roomId, $seed]);
$insert = $db->prepare('INSERT INTO items (user_id, room_id, item_id, x, y, z, rot) VALUES (?, ?, ?, ?, ?, 0, 0)');
foreach ($pieces as [$itemId, $x, $y]) $insert->execute([(int)$owner, $roomId, $itemId, $x, $y]);
$db->commit();
if ($chunkX === 0 && $chunkY === 0) {
    $out = dirname(__DIR__) . '/Pack Habboworld/habboworld.be/world/nitro-world.json';
    file_put_contents($out, json_encode(['roomId' => $roomId, 'model' => $name, 'seed' => $seed, 'size' => $size, 'engine'=>'nitro','procedural'=>getenv('HITTY_WORLD_PROCEDURAL')!=='0'], JSON_PRETTY_PRINT) . "\n");
}
echo "Sala $roomId creada: $size x $size, " . count($pieces) . " furnis originales.\n";
