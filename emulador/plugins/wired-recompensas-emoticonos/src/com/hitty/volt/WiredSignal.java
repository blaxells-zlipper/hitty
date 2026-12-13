package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionDefault;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredEffect;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredEffectType;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.Set;
import java.util.WeakHashMap;

/** Local antenna routing. Selections travel with the signal until the receiving stack runs. */
final class WiredSignal {
    private WiredSignal() {}

    record Payload(HabboItem antenna,Set<HabboItem> furniture,Set<RoomUnit> avatars) {}
    private record SenderConfig(List<Integer> antennas,List<Integer> furniture,int furnitureSource,int userSource,
                                boolean splitItems,boolean splitUsers) {}
    private static final SenderConfig EMPTY=new SenderConfig(List.of(),List.of(),100,0,false,false);
    private static final ThreadLocal<Integer> DEPTH=ThreadLocal.withInitial(()->0);
    private static final Map<Room,DispatchWindow> LIMITS=new WeakHashMap<>();
    private record DispatchWindow(long starts,int sends) {}

    static Payload payload(Object[] data) {
        if (data!=null) for (Object entry:data) if (entry instanceof Payload signal) return signal;
        return null;
    }

    private static boolean dispatch(Room room,RoomUnit actor,HabboItem antenna,Set<HabboItem> furniture,Set<RoomUnit> avatars) {
        int depth=DEPTH.get();
        if (depth>=12||antenna.getRoomId()!=room.getId()||!allowDispatch(room)) return false;
        DEPTH.set(depth+1);
        try {
            return WiredHandler.handleCustomTrigger(Receive.class,actor,room,new Object[]{antenna,new Payload(antenna,furniture,avatars)});
        } finally {
            if (depth==0) DEPTH.remove(); else DEPTH.set(depth);
        }
    }

    private static boolean allowDispatch(Room room) {
        long now=System.nanoTime();
        synchronized (LIMITS) {
            var current=LIMITS.get(room);
            if (current==null||now-current.starts()>=1_000_000_000L) {
                LIMITS.put(room,new DispatchWindow(now,1));
                return true;
            }
            if (current.sends()>=100) return false;
            LIMITS.put(room,new DispatchWindow(current.starts(),current.sends()+1));
            return true;
        }
    }

    private static void writeIds(JsonObject data,String name,List<Integer> ids) {
        JsonArray array=new JsonArray();
        ids.forEach(array::add);
        data.add(name,array);
    }

    private static JsonObject parse(ResultSet row) throws SQLException {
        String value=row.getString("wired_data");
        if (value==null||value.isBlank()) throw WiredBridgeEditor.invalid();
        return new JsonParser().parse(value).getAsJsonObject();
    }

    abstract static class Antenna extends InteractionDefault {
        Antenna(ResultSet row,Item item) throws SQLException { super(row,item); }
        Antenna(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells); }
        @Override public void onClick(GameClient client,Room room,Object[] args) throws Exception {
            if (client==null||!WiredBridgeEditor.canEdit(client.getHabbo(),room)||getRoomId()!=room.getId()) return;
            super.onClick(client,room,args);
            dispatch(room,client.getHabbo().getRoomUnit(),this,Set.of(),Set.of());
        }
    }
    public static final class SmallAntenna extends Antenna {
        public SmallAntenna(ResultSet row,Item item) throws SQLException { super(row,item); }
        public SmallAntenna(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells); }
    }
    public static final class LargeAntenna extends Antenna {
        public LargeAntenna(ResultSet row,Item item) throws SQLException { super(row,item); }
        public LargeAntenna(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells); }
    }

    public static final class Receive extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
        private volatile List<Integer> antennas=List.of();
        public Receive(ResultSet row,Item item) throws SQLException { super(row,item); }
        public Receive(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells); }
        @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
        @Override public boolean isTriggeredByRoomUnit() { return false; }
        @Override public boolean saveData(WiredSettings settings) { return false; }
        @Override public void serializeWiredData(ServerMessage message,Room room) {}
        @Override public void onPickUp() { antennas=List.of(); }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(parse(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public JsonObject editorData() {
            JsonObject data=new JsonObject();
            data.addProperty("item",getId()); data.addProperty("kind","receive-signal");
            writeIds(data,"items",antennas);
            return data;
        }
        @Override public void applyEditorData(JsonObject data) { antennas=WiredBridgeEditor.furnitureIds(data); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            var signal=payload(event);
            return WiredBridgeEditor.supports(room)&&signal!=null&&antennas.contains(signal.antenna().getId());
        }
    }

    public static class Send extends InteractionWiredEffect implements WiredBridgeEditor.Configurable {
        private volatile SenderConfig config=EMPTY;
        public Send(ResultSet row,Item item) throws SQLException { super(row,item); }
        public Send(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells); }
        @Override public WiredEffectType getType() { return WiredEffectType.CALL_STACKS; }
        @Override public boolean requiresTriggeringUser() { return false; }
        @Override public boolean saveData(WiredSettings settings,GameClient client) { return false; }
        @Override public void serializeWiredData(ServerMessage message,Room room) {}
        @Override public void onPickUp() { config=EMPTY; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(parse(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public JsonObject editorData() {
            var current=config;
            JsonObject data=new JsonObject();
            data.addProperty("item",getId()); data.addProperty("kind",this instanceof Negative?"negative-signal":"send-signal");
            writeIds(data,"items",current.antennas()); writeIds(data,"targets",current.furniture());
            data.addProperty("itemSource",current.furnitureSource()); data.addProperty("userSource",current.userSource());
            data.addProperty("splitItems",current.splitItems()); data.addProperty("splitUsers",current.splitUsers());
            return data;
        }
        @Override public void applyEditorData(JsonObject data) {
            int itemSource=WiredBridgeEditor.integer(data,"itemSource",0,300);
            int userSource=WiredBridgeEditor.integer(data,"userSource",0,300);
            if (!List.of(0,100,200,300).contains(itemSource)||!List.of(0,200,300).contains(userSource)) throw WiredBridgeEditor.invalid();
            config=new SenderConfig(WiredBridgeEditor.furnitureIds(data),WiredBridgeEditor.furnitureIds(data,"targets"),itemSource,userSource,
                data.get("splitItems").getAsBoolean(),data.get("splitUsers").getAsBoolean());
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config;
            if (current.antennas().isEmpty()) return false;
            var inherited=payload(event);
            var selection=WiredSelector.select(room,getX(),getY(),current.furnitureSource()==200,current.userSource()==200,actor,event);
            List<HabboItem> items=switch (current.furnitureSource()) {
                case 100 -> roomItems(room,current.furniture());
                case 200 -> List.copyOf(selection.furniture());
                case 300 -> inherited==null?List.of():List.copyOf(inherited.furniture());
                default -> event==null?List.of():java.util.Arrays.stream(event).filter(HabboItem.class::isInstance).map(HabboItem.class::cast)
                    .filter(item->item.getRoomId()==room.getId()).limit(1).toList();
            };
            List<RoomUnit> users=switch (current.userSource()) {
                case 200 -> List.copyOf(selection.avatars());
                case 300 -> inherited==null?List.of():List.copyOf(inherited.avatars());
                default -> actor!=null&&actor.isInRoom()?List.of(actor):List.of();
            };
            var receivers=roomItems(room,current.antennas()).stream().filter(Antenna.class::isInstance).toList();
            if (receivers.isEmpty()) return false;
            var itemBatches=batches(items,current.splitItems());
            var userBatches=batches(users,current.splitUsers());
            boolean ran=false;
            for (var receiver:receivers) {
                int limit=100;
                for (var furniture:itemBatches) for (var avatars:userBatches) {
                    if (limit--<=0) break;
                    ran|=dispatch(room,actor,receiver,furniture,avatars);
                }
            }
            return ran;
        }
    }

    public static final class Negative extends Send implements WiredStackTools.OnFailure {
        public Negative(ResultSet row,Item item) throws SQLException { super(row,item); }
        public Negative(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) { return false; }
        @Override public void failed(RoomUnit actor,Room room,InteractionWiredEffect effect) {
            super.execute(actor,room,new Object[0]);
        }
    }

    private static List<HabboItem> roomItems(Room room,List<Integer> ids) {
        var items=new ArrayList<HabboItem>();
        for (int id:ids) {
            var item=room.getHabboItem(id);
            if (item!=null&&item.getRoomId()==room.getId()) items.add(item);
        }
        return items;
    }
    private static <T> List<Set<T>> batches(List<T> values,boolean split) {
        if (!split||values.isEmpty()) return List.of(Set.copyOf(values));
        return values.stream().map(Set::of).toList();
    }
}
