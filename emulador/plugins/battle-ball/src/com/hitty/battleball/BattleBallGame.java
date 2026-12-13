package com.hitty.battleball;

import com.google.gson.Gson;
import com.google.gson.GsonBuilder;
import com.google.gson.JsonElement;
import com.google.gson.JsonNull;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.util.Comparator;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Random;
import java.util.Set;
import java.util.UUID;

import static com.hitty.battleball.BattleBallArena.Player;
import static com.hitty.battleball.BattleBallArena.Status;
import static com.hitty.battleball.BattleBallBoard.Tile;

final class BattleBallGame {
    private static final int CAPACITY = 8;
    private static final Set<String> ACTIONS = Set.of("state", "join", "practice", "vote", "team", "move", "power", "rematch", "leave");
    private static final List<String> BOT_FIGURES = List.of(
        "hr-115-42.hd-180-1.ch-210-66.lg-270-82.sh-290-80",
        "hr-100-61.hd-190-1.ch-210-92.lg-270-82.sh-290-80",
        "hr-125-31.hd-180-7.ch-215-62.lg-275-82.sh-290-80"
    );
    private static final Gson GSON = new GsonBuilder().serializeNulls().create();

    record User(int id, String name, String figure) {}
    record Leader(String name, int score, int games, int wins) {}

    private final Map<Integer, JsonObject> maps;
    private final Map<String, BattleBallArena> arenas = new LinkedHashMap<>();
    private final Map<String, Leader> leaders = new LinkedHashMap<>();
    private final Random random;
    private final Path leaderboard;

    BattleBallGame(Map<Integer, JsonObject> maps, Random random, Path leaderboard) throws IOException {
        this.maps = Map.copyOf(maps);
        this.random = random;
        this.leaderboard = leaderboard;
        if (leaderboard != null && Files.isRegularFile(leaderboard)) {
            try (var reader = Files.newBufferedReader(leaderboard)) {
                JsonObject data = new JsonParser().parse(reader).getAsJsonObject();
                for (var entry : data.entrySet()) {
                    JsonObject row = entry.getValue().getAsJsonObject();
                    leaders.put(entry.getKey(), new Leader(row.get("name").getAsString(), row.get("score").getAsInt(),
                        row.get("games").getAsInt(), row.get("wins").getAsInt()));
                }
            }
        }
    }

    synchronized JsonObject request(User user, JsonObject input, double now) throws IOException {
        String action = string(input, "action", "state");
        if (user.id() < 1 || !ACTIONS.contains(action)) throw new IllegalArgumentException("Solicitud no válida.");
        String id = Integer.toString(user.id());
        BattleBallArena present = null;
        boolean changedLeaders = false;
        for (var it = arenas.values().iterator(); it.hasNext();) {
            BattleBallArena arena = it.next();
            arena.players.values().removeIf(p -> !p.bot && !p.id.equals(id) && now - p.seen > 30);
            arena.advance(now);
            if (arena.status == Status.ENDED && !arena.recorded) changedLeaders |= record(arena);
            boolean empty = arena.players.values().stream().noneMatch(p -> !p.bot);
            boolean inactive = arena.status == Status.ENDED && now - arena.ends > 180
                && arena.players.values().stream().filter(p -> !p.bot).allMatch(p -> now - p.seen > 30);
            if (empty || inactive) it.remove();
            else if (arena.players.containsKey(id)) {
                present = arena;
                arena.players.get(id).seen = now;
            }
        }
        if (changedLeaders) saveLeaders();

        if (action.equals("leave") && present != null) {
            present.players.remove(id);
            present = null;
        }
        if (action.equals("join") || action.equals("practice") || action.equals("rematch")) {
            if (present != null && present.status == Status.ENDED) {
                present.players.remove(id);
                present = null;
            }
            if (present == null) present = join(user, input, action, now);
        }
        if (present != null) apply(present, present.players.get(id), input, action, now);

        JsonObject result = new JsonObject();
        result.addProperty("me", user.id());
        result.addProperty("now", now);
        if (present == null) result.add("room", JsonNull.INSTANCE);
        else {
            String knownRoom = string(input, "knownRoom", "");
            int knownMap = integer(input, "knownMap", 0, false);
            Double since = number(input.get("since"));
            result.add("room", present.snapshot(knownRoom, knownMap, since));
        }
        result.add("leaders", GSON.toJsonTree(leaders.values().stream()
            .sorted(Comparator.comparingInt(Leader::score).reversed()).limit(30).toList()));
        return result;
    }

    private BattleBallArena join(User user, JsonObject input, String action, double now) {
        boolean practice = action.equals("practice") || action.equals("rematch") && truth(input.get("practice"));
        int map = integer(input, "mapId", 1, false);
        validateMap(map);
        BattleBallArena arena = null;
        if (!practice) {
            arena = arenas.values().stream()
                .filter(room -> !room.practice && room.status == Status.WAITING && room.players.size() < CAPACITY)
                .findFirst().orElse(null);
        }
        if (arena == null) {
            if (arenas.size() >= 32) throw new IllegalArgumentException("Todas las arenas están ocupadas.");
            String roomId = UUID.randomUUID().toString().replace("-", "").substring(0, 16);
            arena = new BattleBallArena(roomId, map, practice, now, maps, random);
            arenas.put(roomId, arena);
        }
        int count = (int) arena.players.values().stream().filter(player -> player.team == 0).count();
        int team = count <= arena.players.size() - count ? 0 : 1;
        String id = Integer.toString(user.id());
        arena.players.put(id, new Player(id, user.name(), user.figure(), team, false, now));
        if (practice) {
            for (int i = 1; i < CAPACITY; i++) {
                String bot = "bot" + i;
                arena.players.put(bot, new Player(bot, "Bot de práctica " + i, BOT_FIGURES.get((i - 1) % 3), i % 2, true, now));
            }
        }
        return arena;
    }

    private void apply(BattleBallArena arena, Player player, JsonObject input, String action, double now) {
        if (arena.status == Status.WAITING || arena.status == Status.PREPARING) {
            if (action.equals("vote")) validateMap(integer(input, "mapId", 0, false));
            if (action.equals("team")) {
                int team = integer(input, "team", -1, true);
                if (team < 0 || team > 1) throw new IllegalArgumentException("Equipo no válido.");
                if (arena.players.values().stream().filter(other -> other.team == team).count() >= CAPACITY / 2) {
                    throw new IllegalArgumentException("Equipo completo.");
                }
                player.team = team;
            }
        }
        if (arena.status != Status.PLAYING || !(action.equals("move") || action.equals("power"))) return;
        int seq = integer(input, "seq", 0, true);
        if (seq < 1) throw new IllegalArgumentException("Secuencia no válida.");
        if (seq <= player.seq) return;

        if (action.equals("move")) {
            if (!Set.of("stun", "broken", "flying").contains(player.effect)) {
                int x = integer(input, "x", Integer.MIN_VALUE, true);
                int y = integer(input, "y", Integer.MIN_VALUE, true);
                if (!input.has("x") || !input.has("y")) throw new IllegalArgumentException("Casilla no válida.");
                player.seq = seq;
                arena.move(player, new Tile(x, y), now);
            } else player.seq = seq;
        } else {
            player.seq = seq;
            arena.usePower(player, now);
        }
    }

    private boolean record(BattleBallArena arena) {
        boolean ranked = !arena.practice && arena.players.values().stream()
            .filter(player -> !player.bot).map(player -> player.team).distinct().count() > 1;
        arena.ranked = ranked;
        if (ranked) {
            for (Player player : arena.players.values()) {
                if (player.bot) continue;
                Leader old = leaders.getOrDefault(player.id, new Leader(player.name, 0, 0, 0));
                int won = arena.score[player.team] > arena.score[1 - player.team] ? 1 : 0;
                leaders.put(player.id, new Leader(player.name, old.score() + player.score, old.games() + 1, old.wins() + won));
            }
        }
        arena.recorded = true;
        return ranked;
    }

    private void saveLeaders() throws IOException {
        if (leaders.size() > 500) {
            List<Map.Entry<String, Leader>> kept = leaders.entrySet().stream()
                .sorted(Map.Entry.<String, Leader>comparingByValue(Comparator.comparingInt(Leader::score).reversed()))
                .limit(500).toList();
            leaders.clear();
            for (var entry : kept) leaders.put(entry.getKey(), entry.getValue());
        }
        if (leaderboard != null) {
            Path temporary = Files.createTempFile(leaderboard.getParent(), "battle-ball-", ".json");
            try {
                Files.writeString(temporary, GSON.toJson(leaders));
                Files.move(temporary, leaderboard, StandardCopyOption.REPLACE_EXISTING, StandardCopyOption.ATOMIC_MOVE);
            } finally {
                Files.deleteIfExists(temporary);
            }
        }
    }

    private void validateMap(int id) {
        if (!maps.containsKey(id)) throw new IllegalArgumentException("Mapa no válido.");
    }

    private static String string(JsonObject input, String key, String fallback) {
        JsonElement value = input.get(key);
        return value != null && value.isJsonPrimitive() ? value.getAsString() : fallback;
    }

    private static boolean truth(JsonElement value) {
        return value != null && value.isJsonPrimitive()
            && !Set.of("", "0", "false").contains(value.getAsString());
    }

    private static Double number(JsonElement value) {
        if (value == null || !value.isJsonPrimitive()) return null;
        try {
            double number = value.getAsDouble();
            return Double.isFinite(number) ? number : null;
        } catch (NumberFormatException invalid) {
            return null;
        }
    }

    private static int integer(JsonObject input, String key, int fallback, boolean strict) {
        JsonElement value = input.get(key);
        if (value == null || value.isJsonNull()) return fallback;
        if (!value.isJsonPrimitive() || strict && !value.getAsJsonPrimitive().isNumber()) {
            throw new IllegalArgumentException("Número no válido.");
        }
        try {
            return Integer.parseInt(value.getAsString().trim());
        } catch (NumberFormatException invalid) {
            throw new IllegalArgumentException("Número no válido.");
        }
    }
}
