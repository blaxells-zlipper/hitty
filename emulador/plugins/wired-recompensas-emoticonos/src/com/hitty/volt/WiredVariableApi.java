package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.users.Habbo;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpServer;
import java.io.IOException;
import java.net.InetSocketAddress;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.regex.Pattern;

final class WiredVariableApi {
    private static final int PORT=Integer.getInteger("hitty.wired.api.port",8133);
    private static final Pattern PATH=Pattern.compile("/wired/([1-9][0-9]{0,9})/([1-9][0-9]{0,9})/([1-9][0-9]{0,9})/(0|[1-9][0-9]{0,9})");
    private static HttpServer server;
    private static ExecutorService workers;
    private WiredVariableApi() {}

    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_xtra_var_web_api", Access.class));
    }

    static synchronized void start() {
        if (server!=null) return;
        try {
            var http=HttpServer.create(new InetSocketAddress("127.0.0.1",PORT),12);
            workers=Executors.newFixedThreadPool(2,task->{
                var thread=new Thread(task,"hitty-wired-api");
                thread.setDaemon(true);
                return thread;
            });
            http.setExecutor(workers);
            http.createContext("/wired/",WiredVariableApi::handle);
            http.start();
            server=http;
        } catch (IOException error) {
            Emulator.getLogging().logErrorLine("[HittyVolt] La API local de variables no abrió el puerto "+PORT);
        }
    }

    static synchronized void stop() {
        if (server!=null) server.stop(0);
        if (workers!=null) workers.shutdownNow();
        server=null;
        workers=null;
    }

    private static void reply(HttpExchange exchange,int code,String json) throws IOException {
        byte[] data=json.getBytes(StandardCharsets.UTF_8);
        exchange.getResponseHeaders().set("Content-Type","application/json; charset=utf-8");
        exchange.getResponseHeaders().set("Cache-Control","no-store");
        exchange.sendResponseHeaders(code,data.length);
        try (var out=exchange.getResponseBody()) { out.write(data); }
    }

    private static void handle(HttpExchange exchange) throws IOException {
        try {
            var path=PATH.matcher(exchange.getRequestURI().getRawPath());
            if (!path.matches()) { reply(exchange,404,"{}"); return; }
            int roomId=Integer.parseInt(path.group(1)), addon=Integer.parseInt(path.group(2)),
                variable=Integer.parseInt(path.group(3)), holder=Integer.parseInt(path.group(4));
            var room=Emulator.getGameEnvironment().getRoomManager().getActiveRooms().stream()
                .filter(candidate->candidate.getId()==roomId).findFirst().orElse(null);
            if (!WiredBridgeEditor.supports(room) || !(room.getHabboItem(addon) instanceof Access box) ||
                room.getOwnerId()!=box.getUserId()) { reply(exchange,404,"{}"); return; }
            var config=box.config();
            var header=exchange.getRequestHeaders().getFirst("Authorization");
            if (config.text().isEmpty() || header==null || header.length()!=71 || !header.startsWith("Bearer ") ||
                !MessageDigest.isEqual(config.text().getBytes(StandardCharsets.US_ASCII),header.substring(7).getBytes(StandardCharsets.US_ASCII))) {
                reply(exchange,401,"{}"); return;
            }
            if (!config.items().contains(variable)) { reply(exchange,404,"{}"); return; }
            String method=exchange.getRequestMethod();
            boolean remove=method.equals("DELETE"), write=method.equals("PUT")||method.equals("PATCH");
            if (!method.equals("GET") && !remove && !write) { reply(exchange,405,"{}"); return; }
            if ((remove||write) && config.option()!=1) { reply(exchange,403,"{}"); return; }
            Long number=null;
            if (write) {
                var data=exchange.getRequestBody().readNBytes(129);
                if (data.length>128) { reply(exchange,413,"{}"); return; }
                var body=new JsonParser().parse(new String(data,StandardCharsets.UTF_8)).getAsJsonObject();
                number=body.get("value").getAsBigDecimal().longValueExact();
            }
            var result=WiredVariables.externalAccess(room,variable,holder,number,remove);
            reply(exchange,200,result.toString());
        } catch (SQLException error) { reply(exchange,503,"{}"); }
        catch (RuntimeException error) { reply(exchange,400,"{}"); }
        finally { exchange.close(); }
    }

    public static final class Access extends WiredStackTools.Addon {
        public Access(ResultSet row,Item item) throws SQLException { super(row,item,"variable-api"); }
        public Access(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"variable-api"); }
        @Override public boolean mayConfigure(Habbo player) {
            return player.getHabboInfo().getId()==getUserId() && player.getHabboInfo().getCurrentRoom().getOwnerId()==getUserId();
        }
        @Override public void onClick(com.eu.habbo.habbohotel.gameclients.GameClient client,com.eu.habbo.habbohotel.rooms.Room room,Object[] args) {
            if (client!=null && WiredBridgeEditor.canEdit(client.getHabbo(),room) && mayConfigure(client.getHabbo()))
                WiredBridgeEditor.open(client,this);
        }
        @Override public void applyEditorData(JsonObject input) {
            if (!input.get("text").getAsString().matches("(?:[0-9a-f]{64})?")) throw WiredBridgeEditor.invalid();
            super.applyEditorData(input);
        }
    }
}
