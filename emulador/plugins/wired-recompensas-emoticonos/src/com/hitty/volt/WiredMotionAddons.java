package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonObject;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Set;

final class WiredMotionAddons {
    private WiredMotionAddons() {}
    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_xtra_mov_no_animation",NoAnimation.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_mov_carry_users",Carry.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_valid_moves",ValidMoves.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_anim_time",AnimationTime.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_mov_curve",Curve.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_mov_physics",Physics.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_rotate_to_dir",Rotation.class));
    }

    static boolean hasNoAnimation(Room room,HabboItem effect) {
        return room.getItemsAt(effect.getX(),effect.getY()).stream().anyMatch(NoAnimation.class::isInstance);
    }
    private static <T> T extra(Room room,HabboItem effect,Class<T> kind) {
        return room.getItemsAt(effect.getX(),effect.getY()).stream().filter(kind::isInstance).map(kind::cast).findFirst().orElse(null);
    }
    record Motion(int rotation,Double height,int duration,int curve,int strength,boolean blocked) {}
    static Motion motion(Room room,HabboItem box,HabboItem item,RoomTile tile,Double height) {
        int rotation=item.getRotation(), dx=tile.x-item.getX(), dy=tile.y-item.getY();
        var rotate=extra(room,box,Rotation.class);
        if (rotate!=null&&(dx!=0||dy!=0)&&(rotate.config().items().isEmpty()||rotate.config().items().contains(item.getId()))) {
            int direction;
            if (rotate.config().option()==0&&dx!=0&&dy!=0) direction=dx>0?(dy>0?3:1):(dy>0?5:7);
            else if (Math.abs(dx)>=Math.abs(dy)) direction=dx>0?2:6;
            else direction=dy>0?4:0;
            rotation=(direction+rotate.config().amount())%8;
        }
        var physics=extra(room,box,Physics.class);
        boolean blocked=false;
        if (physics!=null) {
            var settings=physics.config();
            if ((settings.option()&1)!=0&&height==null) height=item.getZ();
            if (!settings.items().isEmpty()) {
                var covered=room.getLayout().getTilesAt(tile,item.getBaseItem().getWidth(),item.getBaseItem().getLength(),rotation);
                blocked=covered.stream().anyMatch(spot->room.getItemsAt(spot.x,spot.y).stream()
                    .anyMatch(obstacle->obstacle!=item&&settings.items().contains(obstacle.getId())));
            }
            if ((settings.option()&2)!=0&&room.hasHabbosAt(tile.x,tile.y)) blocked=true;
        }
        var timer=extra(room,box,AnimationTime.class);
        var curve=extra(room,box,Curve.class);
        int duration=timer==null?(curve==null?0:500):Math.max(50,Math.min(2000,timer.config().amount()));
        return new Motion(rotation,height,duration,curve==null?0:curve.config().option(),
            curve==null?0:Math.max(-1000,Math.min(1000,curve.config().amount()-1000)),blocked);
    }

    record Passenger(RoomUnit unit,double offset) {}
    static List<Passenger> passengers(Room room,HabboItem effect,HabboItem mover) {
        var rule=room.getItemsAt(effect.getX(),effect.getY()).stream().filter(Carry.class::isInstance).map(Carry.class::cast).findFirst().orElse(null);
        if (rule==null) return List.of();
        double top=mover.getZ()+mover.getBaseItem().getHeight();
        return room.getRoomUnits().stream().filter(unit->unit.isInRoom()&&unit.getCurrentLocation()!=null)
            .filter(unit->unit.getCurrentLocation().unitIsOnFurniOnTile(unit,mover.getBaseItem())&&
                room.getItemsAt(unit.getX(),unit.getY()).contains(mover))
            .filter(unit->Math.abs(unit.getZ()-top)<0.3 || rule.config().option()==1&&unit.getZ()>=top)
            .map(unit->new Passenger(unit,unit.getZ()-mover.getZ())).toList();
    }

    static void followFurniture(Room room,HabboItem mover,List<Passenger> passengers,int dx,int dy) {
        for (var passenger:passengers) {
            var unit=passenger.unit();
            short x=(short)(unit.getX()+dx),y=(short)(unit.getY()+dy);
            if (unit.isInRoom()&&room.getLayout().getTile(x,y)!=null)
                room.teleportRoomUnitToLocation(unit,x,y,mover.getZ()+passenger.offset());
        }
    }

    public static final class NoAnimation extends WiredStackTools.Addon {
        public NoAnimation(ResultSet r,Item i) throws SQLException { super(r,i,"move-no-animation"); }
        public NoAnimation(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"move-no-animation"); }
    }
    public static final class Carry extends WiredStackTools.Addon {
        public Carry(ResultSet r,Item i) throws SQLException { super(r,i,"move-carry-users"); }
        public Carry(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"move-carry-users"); }
    }
    public static final class AnimationTime extends WiredStackTools.Addon {
        public AnimationTime(ResultSet row,Item i) throws SQLException { super(row,i,"move-duration"); }
        public AnimationTime(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"move-duration"); }
    }
    public static final class Curve extends WiredStackTools.Addon {
        public Curve(ResultSet row,Item i) throws SQLException { super(row,i,"move-curve"); }
        public Curve(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"move-curve"); }
    }
    public static final class Physics extends WiredStackTools.Addon {
        public Physics(ResultSet row,Item i) throws SQLException { super(row,i,"move-physics"); }
        public Physics(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"move-physics"); }
    }
    public static final class Rotation extends WiredStackTools.Addon {
        public Rotation(ResultSet row,Item i) throws SQLException { super(row,i,"move-facing"); }
        public Rotation(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"move-facing"); }
    }
    public static final class ValidMoves extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
        public ValidMoves(ResultSet r,Item i) throws SQLException { super(r,i); }
        public ValidMoves(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl); }
        @Override public WiredConditionType getType() { return WiredConditionType.MATCH_SSHOT; }
        @Override public boolean saveData(WiredSettings s) { return false; }
        @Override public void serializeWiredData(ServerMessage data,Room room) {}
        @Override public void onPickUp() {}
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null&&WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) {}
        @Override public void applyEditorData(JsonObject value) {}
        @Override public JsonObject editorData() {
            JsonObject data=new JsonObject();
            data.addProperty("item",getId()); data.addProperty("kind","move-valid");
            return data;
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            return WiredBridgeEditor.supports(room)&&room.getItemsAt(getX(),getY()).stream()
                .filter(WiredMovement.class::isInstance).map(WiredMovement.class::cast)
                .allMatch(move->move.hasValidMoves(room,actor,event));
        }
    }
}
