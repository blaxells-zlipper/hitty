package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Objects;

public final class WiredSelectionQuantity extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
    private static final Settings DEFAULTS=new Settings(false,200,1,0,List.of());
    private volatile Settings config=DEFAULTS;
    private record Settings(boolean furniture,int source,int comparison,int amount,List<Integer> items) {}

    public WiredSelectionQuantity(ResultSet row,Item item) throws SQLException { super(row,item); }
    public WiredSelectionQuantity(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells); }

    @Override public WiredConditionType getType() { return WiredConditionType.USER_COUNT; }
    @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
        if (!WiredBridgeEditor.supports(room)) return false;
        Settings settings=config;
        int count;
        if (settings.source()==200) {
            var selection=WiredSelector.select(room,getX(),getY(),settings.furniture(),!settings.furniture(),actor,event);
            count=settings.furniture()?selection.furniture().size():selection.avatars().size();
        } else if (settings.source()==100) {
            count=(int)settings.items().stream().map(room::getHabboItem).filter(Objects::nonNull).count();
        } else if (settings.furniture()) {
            count=event!=null && event.length>0 && event[0] instanceof HabboItem item && room.getHabboItem(item.getId())==item ? 1 : 0;
        } else count=actor!=null?1:0;
        return WiredSelector.compare(Integer.compare(count,settings.amount()),settings.comparison());
    }

    @Override public boolean saveData(WiredSettings settings) { return false; }
    @Override public void serializeWiredData(ServerMessage message,Room room) {}
    @Override public void onPickUp() { config=DEFAULTS; }
    @Override public String getWiredData() { return editorData().toString(); }
    @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
        String data=row.getString("wired_data");
        if (data==null || data.isBlank()) return;
        try { applyEditorData(new JsonParser().parse(data).getAsJsonObject()); }
        catch (RuntimeException ignored) { config=DEFAULTS; }
    }
    @Override public void onClick(GameClient client,Room room,Object[] arguments) {
        if (client!=null && WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
    }
    @Override public JsonObject editorData() {
        Settings settings=config;
        JsonObject data=new JsonObject();
        data.addProperty("item",getId()); data.addProperty("kind","selection-quantity");
        data.addProperty("furniture",settings.furniture()); data.addProperty("source",settings.source());
        data.addProperty("comparison",settings.comparison()); data.addProperty("amount",settings.amount());
        JsonArray items=new JsonArray(); settings.items().forEach(items::add); data.add("items",items);
        return data;
    }
    @Override public void applyEditorData(JsonObject data) {
        boolean furniture=data.get("furniture").getAsBoolean();
        int source=WiredBridgeEditor.integer(data,"source",0,200);
        if (source!=0 && source!=200 && !(furniture && source==100)) throw WiredBridgeEditor.invalid();
        config=new Settings(furniture,source,WiredBridgeEditor.integer(data,"comparison",0,4),
            WiredBridgeEditor.integer(data,"amount",0,Integer.MAX_VALUE),source==100?WiredBridgeEditor.furnitureIds(data):List.of());
    }
}
