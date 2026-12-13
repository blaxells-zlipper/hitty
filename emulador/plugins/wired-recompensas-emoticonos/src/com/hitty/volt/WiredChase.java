package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.FurnitureType;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.items.interactions.InteractionWired;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.items.interactions.wired.effects.WiredEffectMoveFurniTowards;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.incoming.wired.WiredSaveException;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import gnu.trove.set.hash.THashSet;
import java.lang.reflect.Field;
import java.sql.ResultSet;
import java.sql.SQLException;

/** Bridges Volt inputs to Arcturus' existing chase effect and legacy data format. */
public final class WiredChase extends WiredEffectMoveFurniTowards implements WiredBridgeEditor.Configurable {
    private static final Field PICKS=field(WiredEffectMoveFurniTowards.class,"items");
    private int source=100;

    public WiredChase(ResultSet row,Item item) throws SQLException { super(row,item); }
    public WiredChase(int id,int owner,Item item,String data,int stack,int sales) { super(id,owner,item,data,stack,sales); }

    static boolean register(ItemManager manager) {
        try {
            var interactions=(THashSet<?>)field(ItemManager.class,"interactionsList").get(manager);
            var current=interactions.stream().filter(ItemInteraction.class::isInstance).map(ItemInteraction.class::cast)
                .filter(item->item.getName().equals("wf_act_chase")).findFirst().orElse(null);
            if (current==null || current.getType()==WiredChase.class) return false;
            interactions.remove(current);
            try { manager.addItemInteraction(new ItemInteraction("wf_act_chase",WiredChase.class)); }
            catch (RuntimeException failure) { manager.addItemInteraction(current); throw failure; }
            return true;
        } catch (IllegalAccessException failure) { throw new IllegalStateException(failure); }
    }

    private static Field field(Class<?> owner,String name) {
        try {
            var field=owner.getDeclaredField(name);
            field.setAccessible(true);
            return field;
        } catch (ReflectiveOperationException failure) { throw new IllegalStateException(failure); }
    }

    private void replacePicks(Object picks) {
        try { PICKS.set(this,picks); }
        catch (IllegalAccessException failure) { throw new IllegalStateException(failure); }
    }

    @Override public synchronized boolean execute(RoomUnit actor,Room room,Object[] event) {
        if (source==100 || !WiredBridgeEditor.supports(room)) return super.execute(actor,room,event);
        try {
            Object saved=PICKS.get(this);
            var targets=new THashSet<HabboItem>();
            WiredSources.furniture(source,room,this,java.util.List.of(),actor,event).stream()
                .filter(item->!(item instanceof InteractionWired) && item.getRoomId()==room.getId()
                    && item.getBaseItem().getType()==FurnitureType.FLOOR).forEach(targets::add);
            replacePicks(targets);
            try { return super.execute(actor,room,event); }
            finally { replacePicks(saved); }
        } catch (IllegalAccessException failure) { throw new IllegalStateException(failure); }
    }

    @Override public synchronized String getWiredData() {
        var legacy=super.getWiredData();
        if (source==100) return legacy;
        var data=new JsonParser().parse(legacy).getAsJsonObject();
        data.addProperty("source",source);
        return data.toString();
    }

    @Override public synchronized void loadWiredData(ResultSet row,Room room) throws SQLException {
        super.loadWiredData(row,room);
        String saved=row.getString("wired_data");
        source=100;
        if (saved!=null && saved.startsWith("{")) {
            var data=new JsonParser().parse(saved).getAsJsonObject();
            if (data.has("source")) source=WiredSources.validate(data.get("source").getAsInt());
        }
    }

    @Override public synchronized void onPickUp() { super.onPickUp(); source=100; }
    @Override public synchronized void serializeWiredData(ServerMessage packet,Room room) { super.serializeWiredData(packet,room); }
    @Override public synchronized boolean saveData(WiredSettings settings,GameClient client) throws WiredSaveException {
        if (!super.saveData(settings,client)) return false;
        source=100;
        return true;
    }

    @Override public void onClick(GameClient client,Room room,Object[] args) {
        if (client!=null && WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
    }

    @Override public synchronized JsonObject editorData() {
        var data=new JsonParser().parse(super.getWiredData()).getAsJsonObject();
        data.add("items",data.remove("itemIds"));
        data.addProperty("item",getId());
        data.addProperty("kind","legacy-chase");
        data.addProperty("source",source);
        return data;
    }

    @Override public synchronized void applyEditorData(JsonObject data) {
        int nextSource=WiredSources.validate(WiredBridgeEditor.integer(data,"source",0,201));
        int delay=WiredBridgeEditor.integer(data,"delay",0,20);
        var ids=WiredBridgeEditor.furnitureIds(data);
        var room=Emulator.getGameEnvironment().getRoomManager().getRoom(getRoomId());
        if (room==null || !WiredBridgeEditor.supports(room)) throw WiredBridgeEditor.invalid();
        var picks=new THashSet<HabboItem>();
        for (int id:ids) {
            var item=room.getHabboItem(id);
            if (item==null || item instanceof InteractionWired || item.getBaseItem().getType()!=FurnitureType.FLOOR) throw WiredBridgeEditor.invalid();
            picks.add(item);
        }
        replacePicks(picks);
        setDelay(delay);
        source=nextSource;
    }
}
