package com.hitty.battleball;

import com.google.gson.JsonArray;
import com.google.gson.JsonElement;
import com.google.gson.JsonObject;

import java.util.ArrayDeque;
import java.util.ArrayList;
import java.util.Collections;
import java.util.Comparator;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Set;

final class BattleBallBoard {
    record Tile(int x, int y) {
        Tile offset(Tile direction) {
            return new Tile(x + direction.x, y + direction.y);
        }

        int distanceSquared(Tile other) {
            int dx = x - other.x;
            int dy = y - other.y;
            return dx * dx + dy * dy;
        }
    }

    record PaintPoints(int team, String playerId, int points) {}

    static final class Paint {
        private int team = -1;
        private int stage;
        private final List<PaintPoints> history = new ArrayList<>();

        void apply(int nextTeam, String playerId, int nextStage) {
            int points = STAGE_POINTS[nextStage];
            if (team != nextTeam) {
                history.clear();
                if (team >= 0) points += 2;
            }
            team = nextTeam;
            stage = nextStage;
            if (points > 0) history.add(new PaintPoints(team, playerId, points));
        }

        void clear() {
            team = -1;
            stage = 0;
            history.clear();
        }

        void clearHistory() {
            history.clear();
        }

        int team() { return team; }
        int stage() { return stage; }
        List<PaintPoints> history() { return List.copyOf(history); }
    }

    private static final int[] STAGE_POINTS = {0, 2, 6, 10, 14};
    static final List<Tile> DIRECTIONS = List.of(
        new Tile(0, -1), new Tile(1, -1), new Tile(1, 0), new Tile(1, 1),
        new Tile(0, 1), new Tile(-1, 1), new Tile(-1, 0), new Tile(-1, -1)
    );

    private final int width;
    private final int height;
    private final List<String> elevations;
    private final List<String> mask;

    BattleBallBoard(JsonObject map) {
        width = map.get("width").getAsInt();
        height = map.get("height").getAsInt();
        elevations = rows(map.getAsJsonArray("heightmap"));
        mask = rows(map.getAsJsonArray("mask"));
    }

    private static List<String> rows(JsonArray data) {
        List<String> rows = new ArrayList<>();
        for (JsonElement row : data) rows.add(row.getAsString());
        return List.copyOf(rows);
    }

    boolean walkable(Tile tile) {
        if (tile.x < 0 || tile.y < 0 || tile.x >= width || tile.y >= height) return false;
        char value = cell(elevations, tile);
        return (value >= '0' && value <= '9') || cell(mask, tile) == '1';
    }

    List<Tile> path(Tile start, Tile target, Set<Tile> occupied) {
        if (!walkable(target) || occupied.contains(target)) return List.of();
        ArrayDeque<Tile> open = new ArrayDeque<>();
        Map<Tile, Tile> previous = new HashMap<>();
        open.add(start);
        previous.put(start, null);

        while (!open.isEmpty() && !previous.containsKey(target)) {
            Tile current = open.remove();
            List<Tile> neighbors = new ArrayList<>(DIRECTIONS);
            neighbors.sort(Comparator.comparingInt(step -> current.offset(step).distanceSquared(target)));
            for (Tile step : neighbors) {
                Tile next = current.offset(step);
                if (previous.containsKey(next) || occupied.contains(next) || !walkable(next)) continue;
                boolean diagonal = step.x != 0 && step.y != 0;
                if (diagonal && (!walkable(new Tile(next.x, current.y))
                        || !walkable(new Tile(current.x, next.y)))) continue;
                if (elevation(next) - elevation(current) > 1) continue;
                previous.put(next, current);
                open.add(next);
            }
        }

        if (!previous.containsKey(target)) return List.of();
        List<Tile> path = new ArrayList<>();
        for (Tile tile = target; !tile.equals(start); tile = previous.get(tile)) path.add(tile);
        Collections.reverse(path);
        return path;
    }

    private int elevation(Tile tile) {
        char value = cell(elevations, tile);
        return value >= '0' && value <= '9' ? value - '0' : 0;
    }

    private static char cell(List<String> rows, Tile tile) {
        if (tile.y < 0 || tile.y >= rows.size() || tile.x < 0) return 'x';
        String row = rows.get(tile.y);
        return tile.x < row.length() ? row.charAt(tile.x) : 'x';
    }
}
