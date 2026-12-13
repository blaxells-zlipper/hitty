package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.rooms.RoomUnitStatus;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.WeakHashMap;

final class WiredAvatarActions {
    private record Action(RoomUnit unit,int type,int value) {}
    private record Memory(int value,long until) {}
    private record Config(int action,int value,int source,boolean all) {
        static final Config DEFAULT=new Config(1,-1,0,false);
        static Config parse(JsonObject data) {
            int source=WiredBridgeEditor.integer(data,"source",0,900);
            if (!List.of(0,200,900).contains(source)) throw WiredBridgeEditor.invalid();
            return new Config(WiredBridgeEditor.integer(data,"action",1,12),
                WiredBridgeEditor.integer(data,"value",-1,255),source,data.get("all").getAsBoolean());
        }
        JsonObject data(int item,String kind) {
            var data=new JsonObject();
            data.addProperty("item",item); data.addProperty("kind",kind);
            data.addProperty("action",action); data.addProperty("value",value);
            data.addProperty("source",source); data.addProperty("all",all);
            return data;
        }
    }
    private static final Map<RoomUnit,Map<Integer,Memory>> RECENT=new WeakHashMap<>();
    private static final Map<RoomUnit,Integer> POSTURE=new WeakHashMap<>();
    private WiredAvatarActions() {}

    static void observePosture(Room room,RoomUnit subject) {
        if (!WiredBridgeEditor.supports(room)||subject==null||!subject.isInRoom()) return;
        int posture=subject.hasStatus(RoomUnitStatus.LAY)?8:subject.hasStatus(RoomUnitStatus.SIT)?6:7;
        Integer previous;
        synchronized (POSTURE) { previous=POSTURE.put(subject,posture); }
        if (previous!=null && previous!=posture)
            com.eu.habbo.Emulator.getThreading().run(()->publish(room,subject,posture,-1));
    }

    static void publish(Room room,RoomUnit subject,int type,int value) {
        if (!WiredBridgeEditor.supports(room)||subject==null||!subject.isInRoom()) return;
        long duration=switch(type) { case 9 -> 4000; case 12 -> 2500; default -> 1600; };
        synchronized (RECENT) {
            RECENT.computeIfAbsent(subject,ignored->new HashMap<>()).put(type,new Memory(value,System.currentTimeMillis()+duration));
        }
        WiredHandler.handleCustomTrigger(Trigger.class,subject,room,new Object[]{new Action(subject,type,value)});
    }

    static boolean isPerforming(RoomUnit unit,int action,int value,Object[] event) {
        if (event!=null) for (Object entry:event) if (entry instanceof Action trigger&&trigger.unit()==unit)
            if (trigger.type()==action&&(value<0||trigger.value()==value)) return true;
        return switch (action) {
            case 4 -> !unit.isIdle();
            case 5 -> unit.isIdle();
            case 6 -> unit.hasStatus(RoomUnitStatus.SIT);
            case 7 -> !unit.hasStatus(RoomUnitStatus.SIT)&&!unit.hasStatus(RoomUnitStatus.LAY);
            case 8 -> unit.hasStatus(RoomUnitStatus.LAY);
            case 10 -> unit.getDanceType()!=null&&unit.getDanceType().getType()>0&&(value<0||unit.getDanceType().getType()==value);
            default -> recent(unit,action,value);
        };
    }
    private static boolean recent(RoomUnit unit,int action,int value) {
        synchronized (RECENT) {
            var record=RECENT.getOrDefault(unit,Map.of()).get(action);
            return record!=null&&record.until()>System.currentTimeMillis()&&(value<0||record.value()==value);
        }
    }
    private static JsonObject read(ResultSet row) throws SQLException {
        return new JsonParser().parse(row.getString("wired_data")).getAsJsonObject();
    }

    public static final class Trigger extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
        private volatile Config config=Config.DEFAULT;
        public Trigger(ResultSet row,Item item) throws SQLException { super(row,item); }
        public Trigger(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl); }
        @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
        @Override public boolean isTriggeredByRoomUnit() { return true; }
        @Override public boolean saveData(WiredSettings settings) { return false; }
        @Override public void serializeWiredData(ServerMessage m,Room r) {}
        @Override public void onPickUp() { config=Config.DEFAULT; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(read(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject data) { config=Config.parse(data); }
        @Override public JsonObject editorData() { return config.data(getId(),"avatar-action-trigger"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            var current=config;
            return WiredBridgeEditor.supports(room)&&event!=null&&event.length==1&&event[0] instanceof Action action
                &&action.type()==current.action()&&(current.value()<0||action.value()==current.value());
        }
    }

    abstract static class Predicate extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
        private final boolean negative;
        private volatile Config config=Config.DEFAULT;
        Predicate(ResultSet row,Item item,boolean negative) throws SQLException { super(row,item); this.negative=negative; }
        Predicate(int id,int u,Item i,String d,int st,int sl,boolean negative) { super(id,u,i,d,st,sl); this.negative=negative; }
        @Override public WiredConditionType getType() { return WiredConditionType.MATCH_SSHOT; }
        @Override public boolean saveData(WiredSettings settings) { return false; }
        @Override public void serializeWiredData(ServerMessage m,Room r) {}
        @Override public void onPickUp() { config=Config.DEFAULT; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(read(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject data) { config=Config.parse(data); }
        @Override public JsonObject editorData() { return config.data(getId(),negative?"avatar-action-negative":"avatar-action-condition"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config;
            Iterable<RoomUnit> users=switch (current.source()) {
                case 200 -> WiredSelector.select(room,getX(),getY(),false,true,actor,event).avatars();
                case 900 -> room.getRoomUnits();
                default -> actor==null?List.of():List.of(actor);
            };
            boolean found=false;
            for (var subject:users) {
                if (!subject.isInRoom()) continue;
                found=true;
                boolean matches=isPerforming(subject,current.action(),current.value(),event)!=negative;
                if (matches!=current.all()) return matches;
            }
            return found&&current.all();
        }
    }
    public static final class Performing extends Predicate {
        public Performing(ResultSet row,Item item) throws SQLException { super(row,item,false); }
        public Performing(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,false); }
    }
    public static final class NotPerforming extends Predicate {
        public NotPerforming(ResultSet row,Item item) throws SQLException { super(row,item,true); }
        public NotPerforming(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,true); }
    }
}
