package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomState;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.rooms.RoomUserRotation;
import com.eu.habbo.habbohotel.users.Habbo;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;

/** Room forwarding uses normal room admission and reciprocal links from the same owner. */
final class WiredTravel {
    private WiredTravel() {}
    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_room_linker",Linker.class));
        items.addItemInteraction(new ItemInteraction("wf_act_teleport_to_room",Forward.class));
    }
    private record Destination(Room room,Linker endpoint) {}

    private static Destination resolve(Room from,WiredStackTools.Config policy) {
        var manager=Emulator.getGameEnvironment().getRoomManager();
        if (policy.items().isEmpty()) {
            var room=manager.getRoom(policy.variable());
            return room!=null&&room!=from&&WiredBridgeEditor.supports(room)?new Destination(room,null):null;
        }
        for (int i=policy.items().size()-1;i>=0;i--) {
            if (!(from.getHabboItem(policy.items().get(i)) instanceof Linker source)) continue;
            var room=manager.getRoom(source.config().variable());
            if (!WiredBridgeEditor.supports(room)) continue;
            var other=room.getHabboItem(source.peer());
            if (other instanceof Linker endpoint&&source!=endpoint&&source.getUserId()==endpoint.getUserId()
                &&endpoint.config().variable()==from.getId()&&endpoint.peer()==source.getId()) return new Destination(room,endpoint);
        }
        return null;
    }

    private static void send(Room room,Habbo habbo,Destination dest) {
        if (habbo.getClient()==null||habbo.getHabboInfo().getCurrentRoom()!=room) return;
        if (dest.endpoint()!=null&&dest.room().getHabboItem(dest.endpoint().getId())!=dest.endpoint()) return;
        if (room==dest.room()&&dest.endpoint()!=null) {
            room.teleportRoomUnitToItem(habbo.getRoomUnit(),dest.endpoint());
            habbo.getRoomUnit().setRotation(RoomUserRotation.fromValue(dest.endpoint().getRotation()));
            habbo.getRoomUnit().statusUpdate(true);
        } else if (dest.room().getState()==RoomState.OPEN) {
            var manager=Emulator.getGameEnvironment().getRoomManager();
            var tile=dest.endpoint()==null?null:dest.room().getLayout().getTile(dest.endpoint().getX(),dest.endpoint().getY());
            manager.enterRoom(habbo,dest.room().getId(),"",false,tile);
        }
    }

    public static final class Linker extends WiredStackTools.Addon {
        public Linker(ResultSet row,Item item) throws SQLException { super(row,item,"travel-link"); }
        public Linker(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"travel-link"); }
        @Override public boolean mayConfigure(Habbo user) { return getUserId()==user.getHabboInfo().getId(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&client.getHabbo()!=null&&mayConfigure(client.getHabbo())) super.onClick(client,room,args);
        }
        @Override public void applyEditorData(com.google.gson.JsonObject data) {
            if (Integer.parseInt(data.get("text").getAsString())<1) throw WiredBridgeEditor.invalid();
            super.applyEditorData(data);
        }
        int peer() { return config().text().isBlank()?0:Integer.parseInt(config().text()); }
    }
    public static final class Forward extends WiredStackTools.Effect {
        public Forward(ResultSet row,Item item) throws SQLException { super(row,item,"travel-forward"); }
        public Forward(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"travel-forward"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var policy=config();
            var destination=resolve(room,policy);
            if (destination==null) return false;
            var targets=switch(policy.option()) {
                case 1 -> WiredSelector.select(room,getX(),getY(),false,true,actor,event).avatars().stream().toList();
                case 2 -> room.getRoomUnits().stream().toList();
                default -> actor==null?List.<RoomUnit>of():List.of(actor);
            };
            for (var unit:targets) {
                var user=room.getHabbo(unit);
                if (user!=null) Emulator.getThreading().run(()->send(room,user,destination),950);
            }
            return !targets.isEmpty();
        }
    }
}
