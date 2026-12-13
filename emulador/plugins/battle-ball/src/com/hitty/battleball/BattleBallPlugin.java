package com.hitty.battleball;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.plugin.HabboPlugin;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpServer;

import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.net.InetSocketAddress;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public final class BattleBallPlugin extends HabboPlugin {
    private HttpServer server;
    private ExecutorService workers;
    private BattleBallGame game;
    private byte[] secret;

    @Override
    public void onEnable() throws Exception {
        String key = System.getenv("HITTY_BATTLEBALL_BRIDGE_KEY");
        if (key == null || key.isBlank()) {
            Emulator.getLogging().logStart("[Hitty Battle Ball] Puente sin configurar.");
            return;
        }
        secret = key.getBytes(StandardCharsets.UTF_8);
        int port = Integer.parseInt(System.getenv().getOrDefault("HITTY_BATTLEBALL_BRIDGE_PORT", "18135"));
        java.util.Map<Integer, JsonObject> maps = new java.util.LinkedHashMap<>();
        for (int id = 1; id <= 5; id++) maps.put(id, load(Integer.toString(id)));
        java.nio.file.Path directory = java.nio.file.Path.of(System.getenv().getOrDefault(
            "HITTY_BATTLEBALL_DATA", "battle-ball-data"
        )).toAbsolutePath();
        java.nio.file.Files.createDirectories(directory);
        java.nio.file.Path leaders = directory.resolve("leaders.json");
        java.nio.file.Path legacy = directory.resolve("state.json");
        if (!java.nio.file.Files.exists(leaders) && java.nio.file.Files.isRegularFile(legacy)) {
            try (var reader = java.nio.file.Files.newBufferedReader(legacy)) {
                JsonObject previous = new JsonParser().parse(reader).getAsJsonObject();
                if (previous.has("leaders") && previous.get("leaders").isJsonObject()) {
                    java.nio.file.Files.writeString(leaders, previous.get("leaders").toString());
                }
            }
        }
        game = new BattleBallGame(maps, new java.security.SecureRandom(), leaders);
        workers = Executors.newFixedThreadPool(2);
        try {
            server = HttpServer.create(new InetSocketAddress("127.0.0.1", port), 32);
            server.createContext("/battleball", this::handle);
            server.setExecutor(workers);
            server.start();
        } catch (Exception failure) {
            onDisable();
            throw failure;
        }
    }

    private JsonObject load(String area) throws IOException {
        InputStream resource = getClass().getResourceAsStream("/battleball/" + area + ".json");
        if (resource == null) throw new IOException("Missing Battle Ball map " + area);
        try (InputStreamReader reader = new InputStreamReader(resource, StandardCharsets.UTF_8)) {
            return new JsonParser().parse(reader).getAsJsonObject();
        }
    }

    private void handle(HttpExchange exchange) throws IOException {
        try {
            if (!exchange.getRequestURI().getPath().equals("/battleball")) {
                reply(exchange, 404, error("Ruta no disponible."));
                return;
            }
            if (!exchange.getRequestMethod().equals("POST")) {
                reply(exchange, 405, error("Usa POST."));
                return;
            }
            String supplied = exchange.getRequestHeaders().getFirst("X-Hitty-BattleBall-Key");
            if (supplied == null || !MessageDigest.isEqual(secret, supplied.getBytes(StandardCharsets.UTF_8))) {
                reply(exchange, 403, error("Acceso denegado."));
                return;
            }
            byte[] body = exchange.getRequestBody().readNBytes(4097);
            if (body.length > 4096) {
                reply(exchange, 413, error("Solicitud demasiado grande."));
                return;
            }
            JsonObject request = new JsonParser().parse(new String(body, StandardCharsets.UTF_8)).getAsJsonObject();
            JsonObject player = request.getAsJsonObject("user");
            BattleBallGame.User user = new BattleBallGame.User(
                player.get("id").getAsInt(), player.get("name").getAsString(), player.get("figure").getAsString()
            );
            reply(exchange, 200, game.request(user, request.getAsJsonObject("input"), System.currentTimeMillis() / 1000.0));
        } catch (com.google.gson.JsonParseException | IllegalArgumentException invalid) {
            reply(exchange, 422, error(invalid.getMessage() == null ? "Solicitud no válida." : invalid.getMessage()));
        } catch (RuntimeException failure) {
            reply(exchange, 503, error("No se pudo abrir Battle Ball."));
        } finally {
            exchange.close();
        }
    }

    private static JsonObject error(String message) {
        JsonObject result = new JsonObject();
        result.addProperty("error", message);
        return result;
    }

    private static void reply(HttpExchange exchange, int status, JsonObject result) throws IOException {
        byte[] bytes = result.toString().getBytes(StandardCharsets.UTF_8);
        exchange.getResponseHeaders().set("Content-Type", "application/json; charset=utf-8");
        exchange.getResponseHeaders().set("Cache-Control", "no-store");
        exchange.sendResponseHeaders(status, bytes.length);
        exchange.getResponseBody().write(bytes);
    }

    @Override
    public void onDisable() {
        if (server != null) server.stop(0);
        if (workers != null) workers.shutdownNow();
    }

    @Override
    public boolean hasPermission(Habbo habbo, String permission) {
        return false;
    }
}
