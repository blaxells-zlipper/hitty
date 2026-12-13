package com.hitty.snowstorm;

import com.cometproject.server.game.snowstorm.nativegame.SnowStormEngine;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.users.Habbo;
import com.google.gson.JsonElement;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.io.IOException;
import java.nio.file.AtomicMoveNotSupportedException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.util.HashMap;
import java.util.HashSet;
import java.util.Iterator;
import java.util.Map;
import java.util.Set;
import java.util.WeakHashMap;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/** Authoritative World games. Only authenticated subscribers receive snapshots. */
final class WorldSnowStorm {
    private static final Logger LOG = LoggerFactory.getLogger(WorldSnowStorm.class);
    private final SnowStormEngine engine = new SnowStormEngine(null);
    private final Map<Integer, Subscription> subscriptions = new HashMap<>();
    private final Map<GameClient, RateLimit> requestLimits = new WeakHashMap<>();
    private final Path leadersFile = Path.of("world-snowstorm", "leaders.json");
    private final long epochMillis = System.currentTimeMillis(), epochNanos = System.nanoTime();
    private final ScheduledExecutorService executor;
    private String savedLeaders;
    private int revision;
    private int ticks;
    private boolean stopped;

    private static final class Subscription {
        final GameClient client;
        final Habbo habbo;
        String map = "";

        Subscription(GameClient client, Habbo habbo) {
            this.client = client;
            this.habbo = habbo;
        }
    }

    private static final class RateLimit {
        long since = System.nanoTime();
        int requests;

        boolean allowsRequest() {
            long now = System.nanoTime();
            if (now - since >= 1_000_000_000L) {
                since = now;
                requests = 0;
            }
            return ++requests <= 40;
        }
    }

    WorldSnowStorm() throws IOException {
        for (int map = 1; map <= 7; map++) engine.arena("havana" + map);
        if (Files.exists(leadersFile)) {
            engine.restoreLeaders(JsonParser.parseString(Files.readString(leadersFile)).getAsJsonObject());
            savedLeaders = engine.exportLeaders().toString();
        } else {
            Path legacy = Path.of("..", "..", ".local-hotel", "private", "snowstorm", "state.json");
            if (Files.exists(legacy)) {
                JsonElement leaders = JsonParser.parseString(Files.readString(legacy)).getAsJsonObject().get("leaders");
                if (leaders != null && leaders.isJsonObject()) engine.restoreLeaders(leaders.getAsJsonObject());
            }
            // Save the import once. Active PHP rooms have no live native subscribers.
            saveLeaders();
        }
        executor = Executors.newSingleThreadScheduledExecutor(task -> {
            Thread thread = new Thread(task, "World-SnowStorm");
            thread.setDaemon(true);
            return thread;
        });
        executor.scheduleAtFixedRate(this::tick, 50, 50, TimeUnit.MILLISECONDS);
    }

    synchronized void request(GameClient client, String requestId, JsonObject input) {
        Habbo habbo = client.getHabbo();
        if (stopped || habbo == null || !client.getChannel().isActive()) return;
        if (!requestLimits.computeIfAbsent(client, key -> new RateLimit()).allowsRequest()) {
            SnowStormPacket.error(client, requestId, "RATE_LIMIT", "Espera un momento.");
            return;
        }
        int id = habbo.getHabboInfo().getId();
        String action = input.get("action").getAsString();
        Subscription subscription = subscriptions.get(id);
        double time = now();
        try {
            if ("state".equals(action)) {
                if (subscription != null && subscription.client != client) leave(subscription, time);
                if (subscription == null || subscription.client != client) {
                    subscription = new Subscription(client, habbo);
                    subscriptions.put(id, subscription);
                }
                subscription.map = "";
            } else if (subscription == null || subscription.client != client) {
                if ("close".equals(action)) {
                    SnowStormPacket.state(client, requestId, ++revision, engine.snapshot(Integer.toString(id), "", time));
                } else {
                    SnowStormPacket.error(client, requestId, "NOT_OPEN", "Vuelve a abrir SnowStorm.");
                }
                return;
            }

            boolean close = "close".equals(action);
            if (close) input.addProperty("action", "leave");
            input.addProperty("map", subscription.map);
            JsonObject snapshot = engine.request(user(habbo), input, time);
            send(subscription, requestId, snapshot);
            if (close) subscriptions.remove(id);
            if (close || "leave".equals(action)) saveLeaders();
        } catch (IllegalArgumentException ex) {
            SnowStormPacket.error(client, requestId, "INVALID_ACTION", ex.getMessage());
        } catch (RuntimeException ex) {
            LOG.error("World SnowStorm request failed", ex);
            SnowStormPacket.error(client, requestId, "UNAVAILABLE", "SnowStorm no está disponible.");
        }
    }

    synchronized void disconnect(Habbo habbo) {
        int id = habbo.getHabboInfo().getId();
        Subscription subscription = subscriptions.get(id);
        if (subscription != null && subscription.habbo == habbo) {
            subscriptions.remove(id);
            leave(subscription, now());
        }
    }

    private synchronized void tick() {
        if (stopped) return;
        try {
            double time = now();
            Set<String> connected = new HashSet<>();
            Iterator<Map.Entry<Integer, Subscription>> iterator = subscriptions.entrySet().iterator();
            while (iterator.hasNext()) {
                Map.Entry<Integer, Subscription> entry = iterator.next();
                Subscription subscription = entry.getValue();
                if (subscription.client.getChannel().isActive() && subscription.client.getHabbo() == subscription.habbo) {
                    connected.add(entry.getKey().toString());
                } else {
                    iterator.remove();
                    leave(subscription, time);
                }
            }
            engine.tick(time, connected);
            if (++ticks % 2 == 0) {
                for (Map.Entry<Integer, Subscription> entry : subscriptions.entrySet()) {
                    Subscription subscription = entry.getValue();
                    if (subscription.map.isEmpty() || !subscription.client.getChannel().isWritable()) continue;
                    send(subscription, "", engine.snapshot(entry.getKey().toString(), subscription.map, time));
                }
            }
            if (ticks % 600 == 0) saveLeaders();
        } catch (RuntimeException ex) {
            LOG.error("World SnowStorm tick failed", ex);
        }
    }

    synchronized void stop() {
        stopped = true;
        executor.shutdown();
        saveLeaders();
        subscriptions.clear();
        requestLimits.clear();
    }

    private void leave(Subscription subscription, double time) {
        JsonObject input = new JsonObject();
        input.addProperty("action", "leave");
        engine.request(user(subscription.habbo), input, time);
    }

    private void send(Subscription subscription, String requestId, JsonObject snapshot) {
        SnowStormPacket.state(subscription.client, requestId, ++revision, snapshot);
        JsonElement room = snapshot.get("room");
        subscription.map = room.isJsonObject() ? room.getAsJsonObject().get("arena").getAsString() : "";
    }

    private static JsonObject user(Habbo habbo) {
        JsonObject result = new JsonObject();
        result.addProperty("id", habbo.getHabboInfo().getId());
        result.addProperty("name", habbo.getHabboInfo().getUsername());
        result.addProperty("figure", habbo.getHabboInfo().getLook());
        return result;
    }

    private double now() {
        return epochMillis / 1000.0 + (System.nanoTime() - epochNanos) / 1_000_000_000.0;
    }

    private void saveLeaders() {
        String payload = engine.exportLeaders().toString();
        if (payload.equals(savedLeaders)) return;
        try {
            Files.createDirectories(leadersFile.getParent());
            Path temporary = leadersFile.resolveSibling("leaders.json.tmp");
            Files.writeString(temporary, payload);
            try {
                Files.move(temporary, leadersFile, StandardCopyOption.ATOMIC_MOVE, StandardCopyOption.REPLACE_EXISTING);
            } catch (AtomicMoveNotSupportedException ex) {
                Files.move(temporary, leadersFile, StandardCopyOption.REPLACE_EXISTING);
            }
            savedLeaders = payload;
        } catch (IOException ex) {
            LOG.error("Could not save World SnowStorm ranking", ex);
        }
    }
}
