package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Objects;
import java.util.WeakHashMap;

/** State changes are observed after Arcturus has published the changed furniture. */
public final class WiredItemStateTrigger extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
    private record Configuration(boolean exact,List<Integer> items,Map<Integer,String> states) {}
    private record Change(HabboItem item,String value) {}
    private static final Configuration EMPTY=new Configuration(false,List.of(),Map.of());
    private static final Map<HabboItem,String> observed=new WeakHashMap<>();
    private volatile Configuration configuration=EMPTY;

    public WiredItemStateTrigger(ResultSet row,Item item) throws SQLException { super(row,item); }
    public WiredItemStateTrigger(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells); }

    @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
    @Override public boolean isTriggeredByRoomUnit() { return false; }
    @Override public boolean saveData(WiredSettings settings) { return false; }
    @Override public void serializeWiredData(ServerMessage message,Room room) {}
    @Override public void onPickUp() { configuration=EMPTY; }
    @Override public String getWiredData() { return editorData().toString(); }

    @Override public void onClick(GameClient client,Room room,Object[] params) {
        if (client!=null && WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
    }

    @Override public boolean execute(RoomUnit unit,Room room,Object[] event) {
        Configuration current=configuration;
        if (!WiredBridgeEditor.supports(room)||event.length!=2||!(event[1] instanceof Change change)) return false;
        int id=change.item().getId();
        return current.items().contains(id)&&(!current.exact()||Objects.equals(current.states().get(id),change.value()));
    }

    @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
        String data=row.getString("wired_data");
        if (data==null||data.isBlank()) return;
        try { applyEditorData(new JsonParser().parse(data).getAsJsonObject()); }
        catch (RuntimeException invalid) { configuration=EMPTY; }
    }

    @Override public JsonObject editorData() {
        var current=configuration;
        var data=new JsonObject();
        data.addProperty("item",getId()); data.addProperty("kind","item-state"); data.addProperty("exact",current.exact());
        JsonArray items=new JsonArray(); current.items().forEach(items::add); data.add("items",items);
        JsonObject states=new JsonObject(); current.states().forEach((id,state)->states.addProperty(id.toString(),state)); data.add("states",states);
        return data;
    }

    void capture(Room room,JsonObject data) {
        JsonObject snapshots=new JsonObject();
        for (int id:WiredBridgeEditor.furnitureIds(data)) {
            var item=room.getHabboItem(id);
            if (item==null||item instanceof com.eu.habbo.habbohotel.items.interactions.InteractionWired) throw WiredBridgeEditor.invalid();
            if (data.get("exact").getAsBoolean()) snapshots.addProperty(Integer.toString(id),item.getExtradata());
        }
        data.add("states",snapshots);
    }

    @Override public void applyEditorData(JsonObject data) {
        var ids=WiredBridgeEditor.furnitureIds(data);
        boolean exact=data.get("exact").getAsBoolean();
        var states=new HashMap<Integer,String>();
        if (exact) for (int id:ids) {
            String state=data.getAsJsonObject("states").get(Integer.toString(id)).getAsString();
            if (state.length()>1024) throw WiredBridgeEditor.invalid();
            states.put(id,state);
        }
        configuration=new Configuration(exact,ids,Map.copyOf(states));
    }

    void prime(Room room) {
        synchronized(observed) {
            for (int id:configuration.items()) {
                HabboItem item=room.getHabboItem(id);
                if (item!=null) observed.put(item,item.getExtradata());
            }
        }
    }

    static void onItemUpdate(Room room,HabboItem item) {
        if (room==null||item.getRoomId()!=room.getId()) return;
        String value=item.getExtradata();
        synchronized(observed) {
            if (!observed.containsKey(item)||Objects.equals(observed.put(item,value),value)) return;
        }
        WiredHandler.handleCustomTrigger(WiredItemStateTrigger.class,null,room,new Object[]{item,new Change(item,value)});
    }
}
