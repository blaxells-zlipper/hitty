package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredEffect;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredExtra;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredEffectType;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.plugin.events.furniture.wired.WiredConditionFailedEvent;
import com.eu.habbo.plugin.events.furniture.wired.WiredStackTriggeredEvent;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import gnu.trove.set.hash.THashSet;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.Collections;
import java.util.Comparator;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;
import java.util.function.ToIntFunction;

/** Stack-scoped execution limits, selection caps, and effects for failed conditions. */
final class WiredStackTools {
    private WiredStackTools() {}
    private static final ThreadLocal<Set<Integer>> FAILED=new ThreadLocal<>();

    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_xtra_execution_limit",Limit.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_filter_furni",FurnitureLimit.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_filter_users",UserLimit.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_exec_in_order",InOrder.class));
        try {
            Class.forName("com.hitty.wired.OrderedWired").getMethod("register",Class.class).invoke(null,InOrder.class);
        } catch (ReflectiveOperationException failure) {
            Emulator.getLogging().logErrorLine("[HittyVolt] No se pudo habilitar el orden WIRED del emulador.");
        }
        items.addItemInteraction(new ItemInteraction("wf_act_log",Log.class));
        items.addItemInteraction(new ItemInteraction("wf_act_neg_log",NegativeLog.class));
        items.addItemInteraction(new ItemInteraction("wf_act_neg_call_stacks",NegativeCall.class));
        items.addItemInteraction(new ItemInteraction("wf_act_neg_send_signal",WiredSignal.Negative.class));
    }

    record Config(int amount,int option,int variable,String text,List<Integer> items) {
        static final Config EMPTY=new Config(1,0,0,"",List.of());
        static Config from(JsonObject json) {
            int amount=WiredBridgeEditor.integer(json,"amount",0,864000);
            int option=WiredBridgeEditor.integer(json,"option",0,3);
            int variable=WiredBridgeEditor.integer(json,"variable",0,Integer.MAX_VALUE);
            String text=json.get("text").getAsString().strip();
            if (text.length()>600 || text.codePoints().anyMatch(code->Character.isISOControl(code)&&code!='\n')) throw WiredBridgeEditor.invalid();
            return new Config(amount,option,variable,text,WiredBridgeEditor.furnitureIds(json));
        }
        JsonObject toJson(HabboItem box,String kind) {
            var json=new JsonObject();
            json.addProperty("item",box.getId()); json.addProperty("kind",kind);
            json.addProperty("amount",amount); json.addProperty("option",option);
            json.addProperty("variable",variable); json.addProperty("text",text);
            var array=new JsonArray(); items.forEach(array::add); json.add("items",array);
            return json;
        }
    }

    private static JsonObject read(ResultSet row) throws SQLException {
        return new JsonParser().parse(row.getString("wired_data")).getAsJsonObject();
    }

    private static <T> List<T> stack(Room room,short x,short y,Class<T> type) {
        return room.getItemsAt(x,y).stream()
            .filter(item->item.getX()==x&&item.getY()==y&&type.isInstance(item))
            .sorted(Comparator.comparingDouble(HabboItem::getZ).thenComparingInt(HabboItem::getId))
            .map(type::cast).toList();
    }

    static void onRunning(WiredStackTriggeredEvent event) {
        if (event.isCancelled()||!WiredBridgeEditor.supports(event.room)) return;
        var limits=stack(event.room,event.trigger.getX(),event.trigger.getY(),Limit.class);
        if (limits.isEmpty()) return;
        synchronized (event.room) {
            long now=System.nanoTime();
            if (limits.stream().anyMatch(limit->!limit.available(now))) event.setCancelled(true);
            else limits.forEach(limit->limit.record(now));
        }
    }

    interface OnFailure {
        void failed(RoomUnit actor,Room room,InteractionWiredEffect effect);
    }

    static void onFailed(WiredConditionFailedEvent event) {
        if (event.isCancelled()||!WiredBridgeEditor.supports(event.room)) return;
        var group=stack(event.room,event.trigger.getX(),event.trigger.getY(),InteractionWiredEffect.class);
        var active=FAILED.get();
        boolean root=active==null;
        if (root) {
            active=new LinkedHashSet<>();
            FAILED.set(active);
        }
        try {
            for (var effect:group) {
                if (!(effect instanceof OnFailure branch)||active.size()>=32||!active.add(effect.getId())) continue;
                branch.failed(event.roomUnit,event.room,effect);
            }
        } finally {
            if (root) FAILED.remove();
        }
    }

    static <T> Set<T> cap(Room room,short x,short y,Set<T> selected,boolean users,ToIntFunction<T> identity,
                          RoomUnit actor,Object[] event) {
        if (selected.isEmpty()) return selected;
        int limit=selected.size();
        boolean random=false;
        for (var addon:stack(room,x,y,TargetLimit.class)) {
            if (addon.users!=users) continue;
            var current=addon.config();
            var value=current.variable()==0 ? Long.valueOf(current.amount()) :
                WiredVariables.readNumber(room,current.variable(),actor,event);
            int max=value==null?0:(int)Math.max(0,Math.min(10000,value));
            if (max<limit) { limit=max; random=current.variable()==0; }
        }
        if (limit==selected.size()) return selected;
        var sorted=new ArrayList<>(selected);
        sorted.sort(Comparator.comparingInt(identity));
        if (random) Collections.shuffle(sorted,new java.util.Random(System.identityHashCode(event)));
        return new LinkedHashSet<>(sorted.subList(0,limit));
    }

    abstract static class Addon extends InteractionWiredExtra implements WiredBridgeEditor.Configurable {
        private final String kind;
        private volatile Config config=Config.EMPTY;
        Addon(ResultSet row,Item item,String kind) throws SQLException { super(row,item); this.kind=kind; }
        Addon(int id,int uid,Item i,String d,int st,int sl,String kind) { super(id,uid,i,d,st,sl); this.kind=kind; }
        Config config() { return config; }
        void reset() {}
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) { return false; }
        @Override public void serializeWiredData(ServerMessage m,Room r) {}
        @Override public void onPickUp() { config=Config.EMPTY; reset(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(read(row)); } catch (RuntimeException failure) { onPickUp(); }
        }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public JsonObject editorData() { return config.toJson(this,kind); }
        @Override public void applyEditorData(JsonObject input) { config=Config.from(input); reset(); }
    }

    public static final class Limit extends Addon {
        private long starts;
        private int fired;
        public Limit(ResultSet row,Item item) throws SQLException { super(row,item,"stack-limit"); }
        public Limit(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"stack-limit"); }
        private synchronized boolean available(long now) {
            if (starts==0||now-starts>=Math.max(1,config().variable())*100_000_000L) reset();
            return fired<config().amount();
        }
        private synchronized void record(long now) { if (starts==0) starts=now; fired++; }
        @Override synchronized void reset() { starts=0; fired=0; }
        @Override public void onMove(Room room,RoomTile oldTile,RoomTile newTile) {
            super.onMove(room,oldTile,newTile);
            reset();
        }
    }

    public static final class InOrder extends Addon {
        public InOrder(ResultSet row,Item item) throws SQLException { super(row,item,"stack-in-order"); }
        public InOrder(int id,int uid,Item item,String d,int st,int sl) { super(id,uid,item,d,st,sl,"stack-in-order"); }
    }
    abstract static class TargetLimit extends Addon {
        private final boolean users;
        TargetLimit(ResultSet row,Item item,boolean users) throws SQLException { super(row,item,users?"cap-users":"cap-furniture"); this.users=users; }
        TargetLimit(int id,int uid,Item i,String d,int st,int sl,boolean users) { super(id,uid,i,d,st,sl,users?"cap-users":"cap-furniture"); this.users=users; }
    }
    public static final class FurnitureLimit extends TargetLimit {
        public FurnitureLimit(ResultSet row,Item item) throws SQLException { super(row,item,false); }
        public FurnitureLimit(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,false); }
    }
    public static final class UserLimit extends TargetLimit {
        public UserLimit(ResultSet row,Item item) throws SQLException { super(row,item,true); }
        public UserLimit(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,true); }
    }

    abstract static class Effect extends InteractionWiredEffect implements WiredBridgeEditor.Configurable {
        private final String kind;
        private volatile Config config=Config.EMPTY;
        Effect(ResultSet row,Item item,String kind) throws SQLException { super(row,item); this.kind=kind; }
        Effect(int id,int uid,Item i,String d,int st,int sl,String kind) { super(id,uid,i,d,st,sl); this.kind=kind; }
        @Override public WiredEffectType getType() { return WiredEffectType.CALL_STACKS; }
        @Override public boolean requiresTriggeringUser() { return false; }
        @Override public boolean saveData(WiredSettings s,GameClient c) { return false; }
        @Override public void serializeWiredData(ServerMessage m,Room r) {}
        @Override public void onPickUp() { config=Config.EMPTY; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null&&WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(read(row)); } catch (RuntimeException error) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject data) { config=Config.from(data); }
        @Override public JsonObject editorData() { return config.toJson(this,kind); }
        Config config() { return config; }
        boolean log(Room room,RoomUnit actor,Object[] event) {
            var current=config;
            if (!WiredBridgeEditor.supports(room)||current.text().isBlank()) return false;
            String severity=switch(current.option()) {case 1->"Aviso";case 2->"Error";case 3->"Depuración";default->"Info";};
            String content=WiredVariableAddons.text(room,this,actor,event,current.text()).replace('\n',' ');
            String message="[WIRED sala "+room.getId()+", caja "+getId()+", "+severity+"] "+content;
            Emulator.getLogging().logStart(message);
            return true;
        }
        void callStacks(Room r,RoomUnit actor) {
            var tiles=new THashSet<RoomTile>();
            for (int id:config.items()) {
                var item=r.getHabboItem(id);
                if (item==null||item.getX()==getX()&&item.getY()==getY()) continue;
                var tile=r.getLayout().getTile(item.getX(),item.getY());
                if (tile!=null) tiles.add(tile);
            }
            if (!tiles.isEmpty()) WiredHandler.executeEffectsAtTiles(tiles,actor,r,new Object[0]);
        }
    }
    public static final class Log extends Effect {
        public Log(ResultSet row,Item i) throws SQLException { super(row,i,"stack-log"); }
        public Log(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"stack-log"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) { return log(room,actor,event); }
    }
    public static final class NegativeLog extends Effect implements OnFailure {
        public NegativeLog(ResultSet row,Item i) throws SQLException { super(row,i,"stack-negative-log"); }
        public NegativeLog(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"stack-negative-log"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) { return false; }
        @Override public void failed(RoomUnit actor,Room room,InteractionWiredEffect effect) { log(room,actor,new Object[0]); }
    }
    public static final class NegativeCall extends Effect implements OnFailure {
        public NegativeCall(ResultSet row,Item i) throws SQLException { super(row,i,"stack-negative-call"); }
        public NegativeCall(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"stack-negative-call"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) { return false; }
        @Override public void failed(RoomUnit actor,Room room,InteractionWiredEffect effect) { callStacks(room,actor); }
    }
}
