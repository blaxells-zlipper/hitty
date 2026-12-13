package com.hitty.battleball;

import com.google.gson.Gson;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;

import java.util.ArrayDeque;
import java.util.ArrayList;
import java.util.Collections;
import java.util.Comparator;
import java.util.HashSet;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Random;
import java.util.Set;

import static com.hitty.battleball.BattleBallBoard.DIRECTIONS;
import static com.hitty.battleball.BattleBallBoard.Paint;
import static com.hitty.battleball.BattleBallBoard.Tile;

final class BattleBallArena {
    private static final Gson GSON = new com.google.gson.GsonBuilder().serializeNulls().create();
    private static final double STEP = .5;
    private static final double TICK = .05;
    private static final int DURATION = 120;

    enum Status { WAITING, PREPARING, COUNTDOWN, PLAYING, ENDED }

    record Movement(Tile from, Tile to, double started, double ends) {
        Map<String, Object> data() {
            return Map.of("from", coordinates(from), "to", coordinates(to), "started", started, "ends", ends);
        }
    }
    record Pickup(int id, Tile position, int type, double until) {}
    record Pin(int id, Tile position, double until) {}
    record Impact(Tile position, int type, double until, int direction) {}
    record Target(Tile position, int priority) {}

    static final class Player {
        final String id;
        final String name;
        final boolean bot;
        String figure;
        int team;
        double seen;
        Tile position = new Tile(0, 0);
        int direction = 2;
        final ArrayDeque<Tile> path = new ArrayDeque<>();
        Tile goal;
        final ArrayDeque<List<Object>> trail = new ArrayDeque<>();
        String effect = "normal";
        String by;
        double until;
        int power;
        int score;
        int seq;
        double think;
        Movement motion;
        Movement flight;
        Double cannonStun;

        Player(String id, String name, String figure, int team, boolean bot, double now) {
            this.id = id;
            this.name = name.substring(0, name.offsetByCodePoints(0, Math.min(32, name.codePointCount(0, name.length()))));
            this.figure = figure;
            this.team = team;
            this.bot = bot;
            this.seen = now;
        }

        Map<String, Object> snapshot(boolean includeTrail) {
            Map<String, Object> value = new LinkedHashMap<>();
            value.put("id", bot ? id : Integer.valueOf(id));
            value.put("name", name);
            value.put("figure", figure);
            value.put("team", team);
            value.put("bot", bot);
            value.put("x", position.x());
            value.put("y", position.y());
            value.put("direction", direction);
            value.put("effect", effect);
            value.put("until", until);
            value.put("by", by);
            value.put("power", power);
            value.put("score", score);
            value.put("seq", seq);
            value.put("vote", 0);
            if (includeTrail) value.put("trail", List.copyOf(trail));
            if (motion != null) value.put("motion", motion.data());
            if (flight != null) value.put("flight", flight.data());
            if (cannonStun != null) value.put("cannonStun", cannonStun);
            return value;
        }
    }

    final String id;
    final boolean practice;
    final double created;
    final Map<String, Player> players = new LinkedHashMap<>();
    final int[] score = {0, 0};
    private final Map<Integer, JsonObject> maps;
    private final Random random;
    private final Map<Tile, Paint> tiles = new LinkedHashMap<>();
    private final List<Pickup> powers = new ArrayList<>();
    private final List<Pin> pins = new ArrayList<>();
    private final List<Impact> effects = new ArrayList<>();
    private final ArrayDeque<JsonObject> frames = new ArrayDeque<>();
    private List<Map<String, Object>> resultPlayers;
    private Map<String, Object> roulette;
    private BattleBallBoard board;
    private double nextPower;
    private int serial;
    int mapId;
    Status status = Status.WAITING;
    double deadline;
    double starts;
    double ends;
    double tick;
    boolean recorded;
    Boolean ranked;

    BattleBallArena(String id, int mapId, boolean practice, double now, Map<Integer, JsonObject> maps, Random random) {
        this.id = id;
        this.mapId = mapId;
        this.practice = practice;
        this.created = now;
        this.maps = maps;
        this.random = random;
        this.deadline = now + (practice ? 2 : 15);
        this.tick = now;
    }

    void advance(double now) {
        boolean hasTeams = players.values().stream().map(p -> p.team).distinct().count() > 1;
        if (status == Status.WAITING && now >= deadline && hasTeams) {
            status = Status.PREPARING;
            deadline = now + 8;
            mapId = 1 + random.nextInt(5);
            roulette = Map.of("started", now, "stops", deadline - 2, "winner", mapId, "turns", 4 + random.nextInt(3));
        }
        if (status == Status.PREPARING && now >= deadline) {
            if (hasTeams) start(now);
            else {
                status = Status.WAITING;
                deadline = now + 15;
                roulette = null;
            }
        }
        if (status == Status.COUNTDOWN && now >= starts) status = Status.PLAYING;
        if (status != Status.PLAYING) return;

        double stop = Math.min(now, ends);
        long number = Math.round((tick - starts) / TICK);
        while (starts + (number + 1) * TICK <= stop + .000001) {
            tick = starts + (++number) * TICK;
            advanceTick(tick);
        }
        updateScore();
        if (now >= ends) {
            status = Status.ENDED;
            players.values().forEach(player -> player.path.clear());
            resultPlayers = players.values().stream().map(p -> p.snapshot(true)).toList();
        }
    }

    private void start(double now) {
        JsonObject map = maps.get(mapId);
        board = new BattleBallBoard(map);
        JsonArray mask = map.getAsJsonArray("mask");
        for (int y = 0; y < mask.size(); y++) {
            String row = mask.get(y).getAsString();
            for (int x = 0; x < row.length(); x++) {
                if (row.charAt(x) == '1') tiles.put(new Tile(x, y), new Paint());
            }
        }
        int[] count = {0, 0};
        for (Player player : players.values()) {
            List<JsonArray> spawns = new ArrayList<>();
            for (var raw : map.getAsJsonArray("spawns")) {
                var spawn = raw.getAsJsonArray();
                if (spawn.get(3).getAsInt() == player.team) spawns.add(spawn);
            }
            var spawn = spawns.get(count[player.team]++ % spawns.size());
            player.position = new Tile(spawn.get(0).getAsInt(), spawn.get(1).getAsInt());
            player.direction = spawn.get(2).getAsInt();
            player.path.clear();
            player.motion = null;
            player.flight = null;
            player.trail.clear();
            player.trail.add(point(now, player.position));
            player.effect = "normal";
            player.score = 0;
            player.power = 0;
            land(player);
        }
        status = Status.COUNTDOWN;
        starts = now + 3;
        ends = starts + DURATION;
        nextPower = starts + 2;
        tick = starts;
        updateScore();
        capture(starts);
    }

    private void advanceTick(double at) {
        effects.removeIf(effect -> effect.until <= at);
        pins.removeIf(pin -> pin.until <= at);
        powers.removeIf(power -> power.until <= at);
        for (Player player : players.values()) {
            if (player.cannonStun != null && player.cannonStun <= at) {
                player.cannonStun = null;
                setEffect(player, "stun", at + 5, null);
            }
            if (!player.effect.equals("normal") && player.until <= at) {
                player.effect = "normal";
                player.by = null;
            }
            if (blocked(player)) {
                player.path.clear();
                player.motion = null;
                continue;
            }
            if (player.motion != null && player.motion.ends <= at + .000001) finishMove(player, at);
            if (player.motion == null && player.bot && player.think <= at) {
                player.think = at + (player.path.isEmpty() ? .5 : 2);
                bot(player, at);
            }
            planMotion(player, at);
        }
        if (at >= nextPower) {
            nextPower = at + 6 + random.nextInt(5);
            if (powers.size() < 2) {
                Set<Tile> occupied = occupied(null);
                powers.forEach(power -> occupied.add(power.position));
                pins.forEach(pin -> occupied.add(pin.position));
                List<Tile> free = tiles.keySet().stream().filter(tile -> !occupied.contains(tile)).toList();
                if (!free.isEmpty()) powers.add(new Pickup(++serial, free.get(random.nextInt(free.size())), 1 + random.nextInt(9), at + 15));
            }
        }
        updateScore();
        capture(at);
    }

    private static boolean blocked(Player player) {
        return switch (player.effect) {
            case "stun", "broken", "flying" -> true;
            default -> false;
        };
    }

    private Set<Tile> occupied(Player excluded) {
        Set<Tile> occupied = new HashSet<>();
        for (Player other : players.values()) {
            if (other == excluded) continue;
            occupied.add(other.position);
            if (other.motion != null) occupied.add(other.motion.to);
        }
        return occupied;
    }

    void move(Player player, Tile target, double now) {
        if (blocked(player)) return;
        Tile start = player.motion == null ? player.position : player.motion.to;
        var route = board.path(start, target, occupied(player));
        if (!route.isEmpty() || start.equals(target)) {
            player.path.clear();
            if (player.motion != null) player.path.add(start);
            player.path.addAll(route);
            player.goal = target;
            planMotion(player, now);
            capture(now);
        }
    }

    private void planMotion(Player player, double at) {
        if (player.motion != null || player.path.isEmpty() || blocked(player)) return;
        Set<Tile> occupied = occupied(player);
        if (occupied.contains(player.path.peek())) {
            player.path.clear();
            if (player.goal != null) player.path.addAll(board.path(player.position, player.goal, occupied));
            if (player.path.isEmpty()) return;
        }
        double arrival = starts + Math.ceil((at + STEP - starts - .000001) / TICK) * TICK;
        player.motion = new Movement(player.position, player.path.peek(), at, arrival);
    }

    private void finishMove(Player player, double at) {
        Tile next = player.motion.to;
        player.motion = null;
        Set<Tile> occupied = occupied(player);
        if (occupied.contains(next)) {
            player.path.clear();
            if (player.goal != null) player.path.addAll(board.path(player.position, player.goal, occupied));
            return;
        }

        player.path.poll();
        int dir = DIRECTIONS.indexOf(new Tile(next.x() - player.position.x(), next.y() - player.position.y()));
        player.direction = Math.max(0, dir);
        player.position = next;
        player.trail.add(point(at, next));
        while (player.trail.size() > 24) player.trail.removeFirst();

        if (player.power == 0) {
            for (var it = powers.iterator(); it.hasNext();) {
                Pickup power = it.next();
                if (!power.position.equals(next)) continue;
                player.power = power.type == 9 ? 1 + random.nextInt(8) : power.type;
                it.remove();
                break;
            }
        }
        for (var it = pins.iterator(); it.hasNext();) {
            Pin pin = it.next();
            if (!pin.position.equals(next)) continue;
            it.remove();
            player.effect = "broken";
            player.until = at + 5;
            player.path.clear();
            return;
        }
        land(player);
    }

    private void bot(Player player, double at) {
        if (player.power != 0) power(player, player.power, at);
        List<Target> targets = new ArrayList<>();
        for (Pickup power : powers) targets.add(new Target(power.position, -12));
        tiles.forEach((tile, paint) -> {
            if (paint.stage() < 4) targets.add(new Target(tile, paint.team() == player.team ? -3 : 0));
        });
        Collections.shuffle(targets, random);
        targets.sort(Comparator.comparingDouble(target -> Math.sqrt(player.position.distanceSquared(target.position)) + target.priority));
        Set<Tile> occupied = occupied(player);
        player.path.clear();
        for (Target target : targets.subList(0, Math.min(targets.size(), 18))) {
            if (target.position.equals(player.position)) continue;
            var path = board.path(player.position, target.position, occupied);
            if (!path.isEmpty()) {
                player.path.addAll(path);
                player.goal = target.position;
                return;
            }
        }
    }

    private Player owner(Player player) {
        return player.effect.equals("harlequin") && players.containsKey(player.by) ? players.get(player.by) : player;
    }

    private void land(Player player) {
        Paint paint = tiles.get(player.position);
        if (paint == null) return;
        if (player.effect.equals("drill")) {
            paint.clear();
            return;
        }
        if (paint.stage() == 4) return;
        Player owner = owner(player);
        boolean spring = player.effect.equals("spring");
        int stage = spring ? 4 : paint.team() == owner.team ? Math.min(4, paint.stage() + 1) : mapId == 5 ? 1 : 2;
        if (spring) paint.clearHistory();
        paint.apply(owner.team, owner.id, stage);
        if (stage == 4) fill(player.position, owner);
    }

    private void fill(Tile origin, Player owner) {
        Set<Tile> visited = new HashSet<>();
        for (Tile direction : DIRECTIONS) {
            Tile start = origin.offset(direction);
            if (visited.contains(start) || !tiles.containsKey(start)) continue;
            Set<Tile> region = new HashSet<>();
            ArrayDeque<Tile> pending = new ArrayDeque<>();
            pending.add(start);
            boolean bounded = true;
            while (!pending.isEmpty()) {
                Tile tile = pending.remove();
                Paint paint = tiles.get(tile);
                if (paint.stage() == 4 && paint.team() == owner.team || !region.add(tile)) continue;
                visited.add(tile);
                for (Tile step : DIRECTIONS) {
                    Tile neighbor = tile.offset(step);
                    Paint next = tiles.get(neighbor);
                    if (next == null) bounded = false;
                    else if ((next.stage() != 4 || next.team() != owner.team) && !region.contains(neighbor)) pending.add(neighbor);
                }
            }
            if (bounded) region.forEach(tile -> tiles.get(tile).apply(owner.team, owner.id, 4));
        }
    }

    private void updateScore() {
        score[0] = score[1] = 0;
        players.values().forEach(player -> player.score = 0);
        for (Paint paint : tiles.values()) {
            for (var points : paint.history()) {
                score[points.team()] += points.points();
                Player player = players.get(points.playerId());
                if (player != null) player.score += points.points();
            }
        }
    }

    private void setEffect(Player player, String effect, double until, String by) {
        player.effect = effect;
        player.until = until;
        player.by = by;
        if (blocked(player)) {
            player.path.clear();
            player.motion = null;
        }
    }

    void usePower(Player player, double now) {
        if (player.power <= 0 || blocked(player)) return;
        power(player, player.power, now);
        capture(now);
    }

    private void power(Player player, int kind, double at) {
        int type = kind == 9 ? 1 + random.nextInt(8) : kind;
        player.power = 0;
        Player owner = owner(player);
        Tile origin = player.position;
        effects.add(new Impact(origin, type, at + 1, player.direction));
        if (type == 2 || type == 8) {
            setEffect(player, type == 2 ? "spring" : "drill", at + 10, null);
            return;
        }
        if (type == 6) {
            for (Player other : players.values()) {
                if (other.team != player.team && other.effect.equals("normal")) setEffect(other, "harlequin", at + 10, player.id);
            }
            return;
        }
        Tile direction = DIRECTIONS.get(player.direction);
        if (type == 5) {
            Tile center = new Tile(origin.x() + direction.x() * 6, origin.y() + direction.y() * 6);
            List<Tile> candidates = new ArrayList<>();
            for (Tile tile : tiles.keySet()) if (!tile.equals(origin) && center.distanceSquared(tile) <= 9) candidates.add(tile);
            Collections.shuffle(candidates, random);
            int limit = Math.min(candidates.size(), 8 + random.nextInt(8));
            for (int i = 0; i < limit; i++) pins.add(new Pin(++serial, candidates.get(i), at + 14));
            return;
        }

        List<Tile> changed = new ArrayList<>();
        if (type == 1 || type == 7) {
            int squaredRadius = type == 1 ? 25 : 9;
            for (Tile tile : tiles.keySet()) if (tile.distanceSquared(origin) <= squaredRadius) changed.add(tile);
        } else if (type == 3 || type == 4) {
            for (Tile tile = origin.offset(direction); tiles.containsKey(tile); tile = tile.offset(direction)) {
                changed.add(tile);
                if (type != 4) continue;
                for (Player other : players.values()) {
                    if (other == player || !other.position.equals(tile)) continue;
                    if (!displace(other, tile.offset(DIRECTIONS.get((player.direction + 2) % 8)), at)) {
                        displace(other, tile.offset(DIRECTIONS.get((player.direction + 6) % 8)), at);
                    }
                    setEffect(other, "stun", at + 5, null);
                }
            }
            if (type == 4) {
                Set<Tile> blocked = occupied(player);
                Tile landing = null;
                for (Tile tile : changed) if (!blocked.contains(tile)) landing = tile;
                if (landing != null) {
                    player.flight = new Movement(origin, landing, at, at + .8);
                    player.position = landing;
                    player.trail.add(List.of(at, landing.x(), landing.y(), "cannon"));
                    setEffect(player, "flying", at + .8, null);
                    player.cannonStun = at + .8;
                }
            }
        }

        for (Tile tile : changed) {
            Paint paint = tiles.get(tile);
            if (type == 7) paint.clear();
            else if (paint.stage() != 4) {
                int stage = type == 4 ? 4 : paint.team() == owner.team ? Math.max(2, Math.min(4, paint.stage() + 1)) : 2;
                paint.apply(owner.team, owner.id, stage);
                if (stage == 4) fill(tile, owner);
            }
        }
        if (type == 7) {
            for (Player other : players.values()) {
                Tile position = other.position;
                if (position.distanceSquared(origin) > 49) continue;
                if (other != player) {
                    displace(other, new Tile(position.x() + Integer.compare(position.x(), origin.x()),
                        position.y() + Integer.compare(position.y(), origin.y())), at);
                }
                setEffect(other, "stun", at + 5, null);
            }
        }
        updateScore();
    }

    private boolean displace(Player player, Tile target, double at) {
        if (!tiles.containsKey(target) || occupied(player).contains(target)) return false;
        player.position = target;
        player.path.clear();
        player.motion = null;
        player.trail.add(point(at, target));
        return true;
    }

    private static List<Object> point(double at, Tile tile) { return List.of(at, tile.x(), tile.y()); }
    private static List<Integer> coordinates(Tile tile) { return List.of(tile.x(), tile.y()); }

    private Map<String, Object> picture(boolean includeTrail) {
        Map<String, Object> data = new LinkedHashMap<>();
        data.put("tiles", tiles.entrySet().stream().map(entry -> List.of(
            entry.getKey().x(), entry.getKey().y(), entry.getValue().team(), entry.getValue().stage()
        )).toList());
        data.put("players", players.values().stream().map(player -> player.snapshot(includeTrail)).toList());
        data.put("powers", powers.stream().map(p -> Map.of("id", p.id, "x", p.position.x(), "y", p.position.y(), "type", p.type, "until", p.until)).toList());
        data.put("pins", pins.stream().map(p -> Map.of("id", p.id, "x", p.position.x(), "y", p.position.y(), "until", p.until)).toList());
        data.put("effects", effects.stream().map(e -> Map.of("x", e.position.x(), "y", e.position.y(), "type", e.type, "until", e.until, "direction", e.direction)).toList());
        data.put("score", List.of(score[0], score[1]));
        return data;
    }

    private void capture(double at) {
        JsonObject frame = GSON.toJsonTree(picture(false)).getAsJsonObject();
        JsonObject previous = frames.peekLast();
        if (previous != null) {
            JsonObject comparable = new JsonObject();
            for (var entry : previous.entrySet()) if (!entry.getKey().equals("at")) comparable.add(entry.getKey(), entry.getValue());
            if (comparable.equals(frame)) return;
        }
        frame.addProperty("at", at);
        frames.add(frame);
        while (frames.size() > 12) frames.removeFirst();
    }

    JsonObject snapshot(String knownRoom, int knownMap, Double since) {
        boolean known = id.equals(knownRoom) && mapId == knownMap;
        Map<String, Object> data = picture(!known);
        if (resultPlayers != null) {
            if (known) {
                data.put("players", resultPlayers.stream().map(origin -> {
                    var player = new LinkedHashMap<>(origin);
                    player.remove("trail");
                    return player;
                }).toList());
            } else data.put("players", resultPlayers);
        }
        data.put("id", id);
        data.put("mapId", mapId);
        data.put("practice", practice);
        data.put("status", status.name().toLowerCase(java.util.Locale.ROOT));
        data.put("teams", 2);
        data.put("created", created);
        data.put("deadline", deadline);
        data.put("starts", starts);
        data.put("ends", ends);
        data.put("tick", tick);
        data.put("serial", serial);
        data.put("recorded", recorded);
        if (ranked != null) data.put("ranked", ranked);
        if (roulette != null) data.put("roulette", roulette);
        if (!known) data.put("map", maps.get(mapId));
        if (starts != 0) {
            data.put("nextPower", nextPower);
            if (known && since != null && !frames.isEmpty()) {
                boolean reset = since < frames.peekFirst().get("at").getAsDouble()
                    || since > frames.peekLast().get("at").getAsDouble();
                data.put("framesReset", reset);
                data.put("frames", reset ? List.copyOf(frames) : frames.stream().filter(frame -> frame.get("at").getAsDouble() > since).toList());
            } else data.put("frames", List.copyOf(frames));
        }
        return GSON.toJsonTree(data).getAsJsonObject();
    }
}
