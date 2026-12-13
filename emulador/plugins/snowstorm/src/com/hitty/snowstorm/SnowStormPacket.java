package com.hitty.snowstorm;

import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.google.gson.Gson;
import com.google.gson.GsonBuilder;
import com.google.gson.JsonObject;
import io.netty.buffer.ByteBuf;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.List;

/** SnowStorm v1 wire format shared with the Nitro transport. */
public final class SnowStormPacket extends MessageHandler {
    static final int OPEN = 7100, JOIN = 7101, MOVE = 7102, THROW = 7103, MAKE = 7104,
        LEAVE = 7105, REMATCH = 7106, CLOSE = 7107, STATE = 7110, ERROR = 7111;
    private static final int VERSION = 1;
    private static final Gson GSON = new GsonBuilder().serializeNulls().disableHtmlEscaping().create();

    @Override
    public void handle() {
        if (client.getHabbo() == null) return;
        String requestId = "";
        try {
            ByteBuf body = packet.getBuffer();
            int version = body.readInt();
            requestId = readString(body, 64);
            if (version != VERSION || requestId.isEmpty()) throw new IllegalArgumentException();
            JsonObject action = decode(packet.getMessageId(), body);
            if (body.isReadable()) throw new IllegalArgumentException();
            WorldSnowStorm service = WorldSnowStormPlugin.service;
            if (service == null) {
                error(client, requestId, "UNAVAILABLE", "SnowStorm no está disponible.");
                return;
            }
            service.request(client, requestId, action);
        } catch (IndexOutOfBoundsException | IllegalArgumentException ex) {
            error(client, requestId, "INVALID_PACKET", "Paquete de SnowStorm no válido.");
        }
    }

    private static JsonObject decode(int header, ByteBuf body) {
        JsonObject input = new JsonObject();
        String action = switch (header) {
            case OPEN -> "state";
            case JOIN -> {
                boolean practice = body.readBoolean();
                String arena = readString(body, 7);
                if (!arena.matches("havana[1-7]")) throw new IllegalArgumentException();
                input.addProperty("arena", arena);
                yield practice ? "practice" : "join";
            }
            case MOVE, THROW, MAKE -> {
                int seq = body.readInt();
                if (seq < 1) throw new IllegalArgumentException();
                input.addProperty("seq", seq);
                if (header != MAKE) {
                    input.addProperty("x", bounded(body.readInt(), 127));
                    input.addProperty("y", bounded(body.readInt(), 127));
                }
                if (header == THROW) input.addProperty("lob", bounded(body.readInt(), 2));
                if (header != MOVE && body.readBoolean()) {
                    input.addProperty("px", bounded(body.readInt(), 128000) / 1000.0);
                    input.addProperty("py", bounded(body.readInt(), 128000) / 1000.0);
                }
                yield header == MOVE ? "move" : header == THROW ? "throw" : "make";
            }
            case LEAVE -> "leave";
            case REMATCH -> "rematch";
            case CLOSE -> "close";
            default -> throw new IllegalArgumentException();
        };
        input.addProperty("action", action);
        return input;
    }

    private static int bounded(int value, int max) {
        if (value < 0 || value > max) throw new IllegalArgumentException();
        return value;
    }

    private static String readString(ByteBuf body, int max) {
        return body.readCharSequence(bounded(body.readUnsignedShort(), max), StandardCharsets.UTF_8).toString();
    }

    static void state(GameClient client, String requestId, int revision, JsonObject snapshot) {
        String payload = GSON.toJson(snapshot);
        List<String> chunks = new ArrayList<>();
        // Nitro frames each string with a 16-bit byte length.
        for (int start = 0; start < payload.length();) {
            int end = Math.min(start + 8000, payload.length());
            if (end < payload.length() && Character.isHighSurrogate(payload.charAt(end - 1))) end--;
            chunks.add(payload.substring(start, end));
            start = end;
        }
        if (chunks.size() > 64) throw new IllegalStateException("SnowStorm snapshot exceeds protocol limit");
        ServerMessage message = new ServerMessage(STATE);
        message.appendInt(VERSION);
        message.appendInt(revision);
        message.appendString(requestId);
        message.appendInt(chunks.size());
        for (String chunk : chunks) message.appendString(chunk);
        client.sendResponse(message);
    }

    static void error(GameClient client, String requestId, String code, String text) {
        ServerMessage message = new ServerMessage(ERROR);
        message.appendInt(VERSION);
        message.appendString(requestId);
        message.appendString(code);
        message.appendString(text);
        client.sendResponse(message);
    }
}
