package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredEffect;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.items.FurnitureType;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.Gson;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import gnu.trove.set.hash.THashSet;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.HashSet;
import java.util.List;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicLong;

/** Room lifecycle and 50 ms repeater semantics from PlusEMU's modern triggers (GPL-3.0). */
public abstract class WiredRoomTrigger extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
    private static final Gson JSON = new Gson();
    private static final Object PULSE = new Object();
    private final String kind;
    private volatile String username = "";
    private volatile int ticks = 1;
    private volatile List<Integer> targets = List.of();
    private final AtomicLong generation = new AtomicLong();

    protected WiredRoomTrigger(ResultSet row, Item item, String kind) throws SQLException {
        super(row, item);
        this.kind = kind;
    }

    protected WiredRoomTrigger(int id, int user, Item item, String data, int stack, int sells, String kind) {
        super(id, user, item, data, stack, sells);
        this.kind = kind;
    }

    @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
    @Override public boolean isTriggeredByRoomUnit() { return switch(kind) {
        case "leave", "click-tile", "click-furniture", "click-user" -> true;
        default -> false;
    }; }
    @Override protected long requiredCooldown() { return kind.equals("repeat-short") ? 0 : super.requiredCooldown(); }
    @Override public boolean saveData(WiredSettings settings) { return false; }
    @Override public void serializeWiredData(ServerMessage message, Room room) {}
    @Override public String getWiredData() { return JSON.toJson(editorData()); }

    @Override public boolean execute(RoomUnit unit, Room room, Object[] trigger) {
        if (!WiredBridgeEditor.supports(room)) return false;
        return switch (kind) {
            case "leave" -> unit != null && trigger.length == 1 && trigger[0] instanceof String name &&
                (username.isEmpty() || username.equalsIgnoreCase(name));
            case "initialize" -> trigger.length == 1 && trigger[0] == Initialize.class;
            case "click-furniture" -> unit!=null && trigger.length==1 && trigger[0] instanceof HabboItem item && targets.contains(item.getId());
            case "click-tile" -> unit!=null && trigger.length==1 && trigger[0] instanceof RoomTile tile && targetCovers(room,tile);
            case "click-user" -> unit!=null&&trigger.length==1&&trigger[0] instanceof RoomUnit clicked&&
                (username.isBlank()||room.getHabbo(clicked)!=null&&username.equalsIgnoreCase(room.getHabbo(clicked).getHabboInfo().getUsername()));
            default -> trigger.length == 1 && trigger[0] == PULSE;
        };
    }

    @Override public void loadWiredData(ResultSet row, Room room) throws SQLException {
        String saved = row.getString("wired_data");
        if (saved == null || saved.isBlank()) return;
        try {
            read(new JsonParser().parse(saved).getAsJsonObject());
        } catch (RuntimeException ignored) {
            username = "";
            ticks = 1;
            targets = List.of();
        }
    }

    @Override public void onClick(GameClient client, Room room, Object[] arguments) {
        if (client == null || !WiredBridgeEditor.canEdit(client.getHabbo(), room)) return;
        WiredBridgeEditor.open(client, this);
        activateBox(room);
    }

    @Override public void onPlace(Room room) {
        super.onPlace(room);
        if (this instanceof ShortRepeat) arm(room);
    }

    @Override public void onPickUp() {
        generation.incrementAndGet();
        username = "";
        ticks = 1;
        targets = List.of();
    }

    @Override public JsonObject editorData() {
        JsonObject value = new JsonObject();
        value.addProperty("item", getId());
        value.addProperty("kind", kind);
        if (kind.equals("leave")||kind.equals("click-user")) value.addProperty("username", username);
        if (kind.equals("repeat-short")) value.addProperty("ticks", ticks);
        if (kind.startsWith("click-")) {
            JsonArray ids = new JsonArray();
            targets.forEach(ids::add);
            value.add("items",ids);
        }
        return value;
    }

    @Override public void applyEditorData(JsonObject input) { read(input); }

    private void read(JsonObject input) {
        switch (kind) {
            case "leave", "click-user" -> {
                String value = input.get("username").getAsString().strip();
                if (value.length() > 32) throw WiredBridgeEditor.invalid();
                username = value;
            }
            case "repeat-short" -> ticks = WiredBridgeEditor.integer(input, "ticks", 1, 10);
            case "click-tile", "click-furniture" -> targets = WiredBridgeEditor.furnitureIds(input);
        }
    }

    private boolean targetCovers(Room room,RoomTile tile) {
        var layout=room.getLayout();
        for (int id : targets) {
            var item=room.getHabboItem(id);
            if (item==null || item.getBaseItem().getType()!=FurnitureType.FLOOR) continue;
            var origin=layout.getTile(item.getX(),item.getY());
            if (origin==null) continue;
            if (layout.getTilesAt(origin,item.getBaseItem().getWidth(),item.getBaseItem().getLength(),item.getRotation()).contains(tile)) return true;
        }
        return false;
    }

    void arm(Room room) {
        if (!WiredBridgeEditor.supports(room)) return;
        long interval = TimeUnit.MILLISECONDS.toNanos(50L * ticks);
        schedule(room, generation.incrementAndGet(), System.nanoTime() + interval, 1);
    }

    private void schedule(Room room, long expected, long due, long minimumDelay) {
        long remaining = due - System.nanoTime();
        Emulator.getThreading().run(() -> pulse(room, expected, due), Math.max(minimumDelay, TimeUnit.NANOSECONDS.toMillis(remaining) + 1));
    }

    private void pulse(Room room, long expected, long due) {
        if (generation.get() != expected || !room.isLoaded() || room.getHabboItem(getId()) != this || Emulator.isShuttingDown) return;
        long now = System.nanoTime();
        boolean occupied = room.getUserCount() != 0;
        if (now >= due && occupied) WiredHandler.handle(this, null, room, new Object[]{PULSE});
        long interval = TimeUnit.MILLISECONDS.toNanos(50L * ticks);
        long next = now < due ? due : due + (1 + (now - due) / interval) * interval;
        if (generation.get() == expected) schedule(room, expected, next, occupied ? 1 : 500);
    }

    public static final class Initialize extends WiredRoomTrigger {
        public Initialize(ResultSet row, Item item) throws SQLException { super(row, item, "initialize"); }
        public Initialize(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, "initialize"); }

        static void fire(Room room, Iterable<InteractionWiredTrigger> triggers) {
            var effects = new THashSet<InteractionWiredEffect>();
            var activatedTiles = new HashSet<RoomTile>();
            Object[] event = {Initialize.class};
            for (var trigger : triggers) {
                if (!(trigger instanceof Initialize)) continue;
                var tile = room.getLayout().getTile(trigger.getX(),trigger.getY());
                if (tile == null || activatedTiles.contains(tile)) continue;
                var stack = new THashSet<InteractionWiredEffect>();
                if (WiredHandler.handle(trigger,null,room,event,stack)) {
                    activatedTiles.add(tile);
                    effects.addAll(stack);
                }
            }

            // The native queue discards effects when a room is still empty after loading.
            long now = System.currentTimeMillis();
            for (var effect : effects) {
                if (effect.requiresTriggeringUser() || !effect.canExecute(now)) continue;
                Emulator.getThreading().run(() -> {
                    if (!room.isLoaded() || room.getHabboItem(effect.getId()) != effect || Emulator.isShuttingDown) return;
                    try {
                        if (effect.execute(null,room,event)) {
                            effect.setCooldown(now);
                            effect.activateBox(room,null,now);
                        }
                    } catch (Exception failure) {
                        Emulator.getLogging().logErrorLine("[HittyVolt] Error de WIRED al inicializar una sala: " + failure.getMessage());
                    }
                },effect.getDelay() * 500L);
            }
        }
    }

    public static final class Leave extends WiredRoomTrigger {
        public Leave(ResultSet row, Item item) throws SQLException { super(row, item, "leave"); }
        public Leave(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, "leave"); }
    }

    public static final class ShortRepeat extends WiredRoomTrigger {
        public ShortRepeat(ResultSet row, Item item) throws SQLException { super(row, item, "repeat-short"); }
        public ShortRepeat(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, "repeat-short"); }
    }

    public static final class ClickTile extends WiredRoomTrigger {
        public ClickTile(ResultSet row,Item item) throws SQLException { super(row,item,"click-tile"); }
        public ClickTile(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"click-tile"); }
    }

    public static final class ClickFurniture extends WiredRoomTrigger {
        public ClickFurniture(ResultSet row,Item item) throws SQLException { super(row,item,"click-furniture"); }
        public ClickFurniture(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"click-furniture"); }
    }
    public static final class ClickUser extends WiredRoomTrigger {
        public ClickUser(ResultSet row,Item item) throws SQLException { super(row,item,"click-user"); }
        public ClickUser(int id,int uid,Item item,String d,int st,int sl) { super(id,uid,item,d,st,sl,"click-user"); }
    }
}
