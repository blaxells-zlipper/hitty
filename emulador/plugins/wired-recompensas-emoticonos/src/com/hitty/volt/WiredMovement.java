package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.FurnitureType;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWired;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredEffect;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.FurnitureMovementError;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.rooms.RoomUserRotation;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredEffectType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.Collections;
import java.util.List;
import java.util.Map;
import java.util.WeakHashMap;

/** Movement and avatar state effects using the room's regular collision and item update APIs. */
abstract class WiredMovement extends InteractionWiredEffect implements WiredBridgeEditor.Configurable {
    enum Mode {
        ALTITUDE("set_altitude"), OFFSET("rel_mov"), FURNI_FURNI("furni_to_furni"),
        FURNI_USER("furni_to_user"), USER_FURNI("user_to_furni"), USER_STEP("move_rotate_user"),
        FREEZE("freeze"), THAW("unfreeze"), GROUP("move_furni_as_group");

        final String id;
        Mode(String id) { this.id=id; }
        String interaction() { return "wf_act_"+id; }
        Class<? extends WiredMovement> implementation() {
            return switch (this) {
                case ALTITUDE -> Altitude.class;
                case OFFSET -> Offset.class;
                case FURNI_FURNI -> FurniToFurni.class;
                case FURNI_USER -> FurniToUser.class;
                case USER_FURNI -> UserToFurni.class;
                case USER_STEP -> UserStep.class;
                case FREEZE -> Freeze.class;
                case THAW -> Thaw.class;
                case GROUP -> Group.class;
            };
        }
    }

    private record Config(List<Integer> items,List<Integer> targets,int itemSource,int userSource,int first,int second) {}
    private record FreezeState(Room room,boolean couldWalk) {}
    private static final Config EMPTY=new Config(List.of(),List.of(),100,0,0,0);
    private static final Map<RoomUnit,FreezeState> FROZEN=new WeakHashMap<>();
    private final Mode mode;
    private volatile Config config=EMPTY;

    WiredMovement(ResultSet row,Item item,Mode mode) throws SQLException { super(row,item); this.mode=mode; }
    WiredMovement(int id,int user,Item item,String data,int stack,int sells,Mode mode) {
        super(id,user,item,data,stack,sells); this.mode=mode;
    }

    @Override public WiredEffectType getType() { return WiredEffectType.MOVE_ROTATE; }
    @Override public boolean requiresTriggeringUser() { return false; }
    @Override public boolean saveData(WiredSettings settings,GameClient client) { return false; }
    @Override public void serializeWiredData(ServerMessage message,Room room) {}
    @Override public void onPickUp() { config=EMPTY; }
    @Override public String getWiredData() { return editorData().toString(); }
    @Override public void onClick(GameClient client,Room room,Object[] params) {
        if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
    }
    @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
        String saved=row.getString("wired_data");
        if (saved==null||saved.isBlank()) return;
        try { applyEditorData(new JsonParser().parse(saved).getAsJsonObject()); }
        catch (RuntimeException invalid) { config=EMPTY; }
    }

    @Override public JsonObject editorData() {
        Config current=config;
        JsonObject data=new JsonObject();
        data.addProperty("item",getId());
        data.addProperty("kind","move-"+mode.id);
        data.addProperty("itemSource",current.itemSource());
        data.addProperty("userSource",current.userSource());
        data.addProperty("first",current.first());
        data.addProperty("second",current.second());
        JsonArray items=new JsonArray(), targets=new JsonArray();
        current.items().forEach(items::add);
        current.targets().forEach(targets::add);
        data.add("items",items); data.add("targets",targets);
        return data;
    }
    @Override public void applyEditorData(JsonObject data) {
        int itemSource=WiredSources.validate(WiredBridgeEditor.integer(data,"itemSource",0,201));
        int userSource=WiredBridgeEditor.integer(data,"userSource",0,900);
        if (!List.of(0,200,201,900).contains(userSource)) throw WiredBridgeEditor.invalid();
        int first=WiredBridgeEditor.integer(data,"first",switch(mode) { case OFFSET -> -25; case USER_STEP -> -1; default -> 0; },
            switch(mode) { case ALTITUDE -> 8000; case OFFSET -> 25; case USER_STEP -> 7; case FREEZE -> 218; default -> 0; });
        int second=WiredBridgeEditor.integer(data,"second",switch(mode) { case OFFSET -> -25; case USER_STEP -> -1; default -> 0; },
            switch(mode) { case ALTITUDE, USER_FURNI, FREEZE -> 1; case OFFSET -> 25; case USER_STEP -> 9; default -> 0; });
        config=new Config(WiredBridgeEditor.furnitureIds(data),WiredBridgeEditor.furnitureIds(data,"targets"),itemSource,userSource,first,second);
    }

    @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
        if (!WiredBridgeEditor.supports(room)) return false;
        Config current=config;
        boolean furnishing=switch(mode) { case ALTITUDE, OFFSET, FURNI_FURNI, FURNI_USER, GROUP -> true; default -> false; };
        boolean units=switch(mode) { case FURNI_USER, USER_FURNI, USER_STEP, FREEZE, THAW -> true; default -> false; };
        var selection=WiredSelector.select(room,getX(),getY(),furnishing&&current.itemSource()==200,units&&current.userSource()==200,actor,event);
        List<HabboItem> items=furnishing?movers(room,current,selection,actor,event):List.of();
        List<RoomUnit> users=units ? switch(current.userSource()) {
            case 200 -> List.copyOf(selection.avatars());
            case 201 -> List.copyOf(WiredSources.avatars(201,room,this,actor,event));
            case 900 -> room.getRoomUnits().stream().filter(RoomUnit::isInRoom).toList();
            default -> actor!=null&&actor.isInRoom()?List.of(actor):List.of();
        } : List.of();
        var targets=furniture(room,current.targets());
        boolean changed=false;
        switch(mode) {
            case ALTITUDE -> {
                for (var item:items) {
                    double height=current.first()/100.0+(current.second()==1?item.getZ():0);
                    changed|=move(room,item,room.getLayout().getTile(item.getX(),item.getY()),height);
                }
            }
            case OFFSET -> {
                for (var item:items) changed|=move(room,item,room.getLayout().getTile(
                    (short)(item.getX()+current.first()),(short)(item.getY()+current.second())),null);
            }
            case GROUP -> changed=moveGroup(room,items,targets);
            case FURNI_FURNI -> {
                var dealt=shuffled(targets);
                for (int i=0;i<items.size()&&!dealt.isEmpty();i++) {
                    var item=items.get(i);
                    var target=dealt.get(i%dealt.size());
                    if (item!=target) changed|=move(room,item,room.getLayout().getTile(target.getX(),target.getY()),null);
                }
            }
            case FURNI_USER -> {
                var dealt=shuffled(users);
                for (int i=0;i<items.size()&&!dealt.isEmpty();i++) {
                    changed|=move(room,items.get(i),dealt.get(i%dealt.size()).getCurrentLocation(),null);
                }
            }
            case USER_FURNI -> {
                var dealt=shuffled(targets);
                for (int i=0;i<users.size()&&!dealt.isEmpty();i++) {
                    var user=users.get(i);
                    var target=dealt.get(i%dealt.size());
                    var tile=room.getLayout().getTile(target.getX(),target.getY());
                    if (tile==null) continue;
                    if (current.second()==1) {
                        if (!user.canWalk()||!room.tileWalkable(tile)) continue;
                        user.setGoalLocation(tile);
                    } else room.teleportRoomUnitToItem(user,target);
                    changed=true;
                }
            }
            case USER_STEP -> {
                for (var user:users) changed|=step(room,user,current.first(),current.second());
            }
            case FREEZE -> {
                for (var user:users) changed|=freeze(room,user,current.first(),current.second()==1);
            }
            case THAW -> {
                for (var user:users) changed|=thaw(room,user);
            }
        }
        return changed;
    }

    private static <T> List<T> shuffled(List<T> source) {
        var list=new ArrayList<>(source);
        Collections.shuffle(list);
        return list;
    }

    private static boolean step(Room room,RoomUnit user,int direction,int rotation) {
        boolean moved=false;
        if (direction>=0&&user.getCurrentLocation()!=null) {
            var tile=room.getLayout().getTileInFront(user.getCurrentLocation(),direction);
            if (tile!=null&&room.tileWalkable(tile)) {
                room.teleportRoomUnitToLocation(user,tile.x,tile.y);
                moved=true;
            }
        }
        if (rotation>=0) {
            int current=user.getBodyRotation().getValue();
            int heading=rotation==8?(current+6)%8:rotation==9?(current+2)%8:rotation;
            user.setRotation(RoomUserRotation.fromValue(heading));
            user.statusUpdate(true);
        }
        return moved||rotation>=0;
    }

    private static boolean freeze(Room room,RoomUnit user,int effect,boolean showEffect) {
        synchronized (FROZEN) {
            if (FROZEN.containsKey(user)) return false;
            FROZEN.put(user,new FreezeState(room,user.canWalk()));
            user.stopWalking();
            user.setCanWalk(false);
            if (showEffect&&effect>0) room.sendComposer(new com.eu.habbo.messages.outgoing.rooms.users.RoomUserEffectComposer(user,effect).compose());
        }
        return true;
    }

    static boolean thaw(Room room,RoomUnit user) {
        synchronized (FROZEN) {
            var previous=FROZEN.get(user);
            if (previous==null||previous.room()!=room) return false;
            FROZEN.remove(user);
            user.setCanWalk(previous.couldWalk());
            room.sendComposer(new com.eu.habbo.messages.outgoing.rooms.users.RoomUserEffectComposer(user,0).compose());
        }
        return true;
    }

    private boolean move(Room room,HabboItem item,RoomTile tile,Double height) {
        if (tile==null||(height!=null&&(height<0||height>Room.MAXIMUM_FURNI_HEIGHT))) return false;
        short oldX=item.getX(), oldY=item.getY();
        double oldZ=item.getZ();
        var passengers=WiredMotionAddons.passengers(room,this,item);
        boolean plain=WiredMotionAddons.hasNoAnimation(room,this);
        var motion=WiredMotionAddons.motion(room,this,item,tile,height);
        if (motion.blocked()) return false;
        var moved=motion.height()!=null ? room.moveFurniTo(item,tile,motion.rotation(),motion.height(),null,false,false)
            : plain||motion.duration()>0 ? room.moveFurniTo(item,tile,motion.rotation(),null)
            : room.slideFurniTo(item,tile,motion.rotation());
        if (moved==FurnitureMovementError.NONE) {
            WiredMotionAddons.followFurniture(room,item,passengers,item.getX()-oldX,item.getY()-oldY);
            if (!plain&&motion.duration()>0) WiredVisual.motion(room,item,oldX,oldY,oldZ,motion.duration(),motion.curve(),motion.strength());
        }
        return moved==FurnitureMovementError.NONE;
    }

    private List<HabboItem> movers(Room room,Config current,WiredSelector.Selection selection,RoomUnit actor,Object[] event) {
        return switch(current.itemSource()) {
            case 0 -> event==null?List.of():java.util.Arrays.stream(event).filter(HabboItem.class::isInstance)
                .map(HabboItem.class::cast).filter(item->floorItem(room,item)).limit(1).toList();
            case 200 -> selection.furniture().stream().filter(item->floorItem(room,item)).sorted(java.util.Comparator.comparingInt(HabboItem::getId)).toList();
            case 201 -> WiredSources.furniture(201,room,this,List.of(),actor,event).stream().filter(item->floorItem(room,item))
                .sorted(java.util.Comparator.comparingInt(HabboItem::getId)).toList();
            default -> furniture(room,current.items());
        };
    }

    private record Move(HabboItem item,RoomTile from,RoomTile to,double height) {}
    private static List<Move> groupPlan(Room room,List<HabboItem> items,List<HabboItem> targets) {
        if (items.isEmpty()||targets.isEmpty()) return List.of();
        HabboItem reference=items.get(0), target=targets.get(0);
        int dx=target.getX()-reference.getX(), dy=target.getY()-reference.getY();
        double dz=target.getZ()-reference.getZ();
        return items.stream().map(item->new Move(item,room.getLayout().getTile(item.getX(),item.getY()),
            room.getLayout().getTile((short)(item.getX()+dx),(short)(item.getY()+dy)),item.getZ()+dz)).toList();
    }

    private boolean fits(Room room,HabboItem item,RoomTile target) {
        if (target==null) return false;
        var policy=WiredMotionAddons.motion(room,this,item,target,null);
        return !policy.blocked()&&room.furnitureFitsAt(target,item,policy.rotation())==FurnitureMovementError.NONE;
    }

    private boolean moveGroup(Room room,List<HabboItem> items,List<HabboItem> targets) {
        synchronized(room.roomUnitLock) {
            var moves=groupPlan(room,items,targets);
            if (moves.isEmpty()||moves.stream().anyMatch(move->!fits(room,move.item(),move.to()))) return false;
            var moved=new ArrayList<Move>();
            var altitude=new java.util.HashMap<Integer,Double>();
            for (var plan:moves) {
                altitude.put(plan.item().getId(),plan.item().getZ());
                if (!move(room,plan.item(),plan.to(),plan.height())) {
                    Collections.reverse(moved);
                    for (var old:moved) move(room,old.item(),old.from(),altitude.get(old.item().getId()));
                    return false;
                }
                moved.add(plan);
            }
            return true;
        }
    }

    boolean hasValidMoves(Room room,RoomUnit actor,Object[] event) {
        if (mode!=Mode.GROUP&&mode!=Mode.OFFSET&&mode!=Mode.FURNI_FURNI) return true;
        var current=config;
        var selected=WiredSelector.select(room,getX(),getY(),current.itemSource()==200,false,actor,event);
        var items=movers(room,current,selected,actor,event);
        if (mode==Mode.GROUP) return groupPlan(room,items,furniture(room,current.targets())).stream()
            .allMatch(plan->fits(room,plan.item(),plan.to()));
        if (mode==Mode.FURNI_FURNI) {
            var targets=furniture(room,current.targets());
            return items.stream().allMatch(item->targets.stream().filter(target->target!=item)
                .allMatch(target->fits(room,item,room.getLayout().getTile(target.getX(),target.getY()))));
        }
        return items.stream().allMatch(item->fits(room,item,room.getLayout().getTile(
            (short)(item.getX()+current.first()),(short)(item.getY()+current.second()))));
    }
    private static List<HabboItem> furniture(Room room,List<Integer> ids) {
        var result=new ArrayList<HabboItem>();
        for (int id:ids) {
            HabboItem item=room.getHabboItem(id);
            if (floorItem(room,item)) result.add(item);
        }
        return result;
    }
    private static boolean floorItem(Room room,HabboItem item) {
        return item!=null&&item.getRoomId()==room.getId()&&item.getBaseItem().getType()==FurnitureType.FLOOR&&! (item instanceof InteractionWired);
    }

    public static final class Altitude extends WiredMovement {
        public Altitude(ResultSet r,Item i) throws SQLException { super(r,i,Mode.ALTITUDE); }
        public Altitude(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.ALTITUDE); }
    }
    public static final class Offset extends WiredMovement {
        public Offset(ResultSet r,Item i) throws SQLException { super(r,i,Mode.OFFSET); }
        public Offset(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.OFFSET); }
    }
    public static final class FurniToFurni extends WiredMovement {
        public FurniToFurni(ResultSet r,Item i) throws SQLException { super(r,i,Mode.FURNI_FURNI); }
        public FurniToFurni(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.FURNI_FURNI); }
    }
    public static final class FurniToUser extends WiredMovement {
        public FurniToUser(ResultSet r,Item i) throws SQLException { super(r,i,Mode.FURNI_USER); }
        public FurniToUser(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.FURNI_USER); }
    }
    public static final class UserToFurni extends WiredMovement {
        public UserToFurni(ResultSet r,Item i) throws SQLException { super(r,i,Mode.USER_FURNI); }
        public UserToFurni(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.USER_FURNI); }
    }
    public static final class UserStep extends WiredMovement {
        public UserStep(ResultSet r,Item i) throws SQLException { super(r,i,Mode.USER_STEP); }
        public UserStep(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.USER_STEP); }
    }
    public static final class Freeze extends WiredMovement {
        public Freeze(ResultSet r,Item i) throws SQLException { super(r,i,Mode.FREEZE); }
        public Freeze(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.FREEZE); }
    }
    public static final class Thaw extends WiredMovement {
        public Thaw(ResultSet r,Item i) throws SQLException { super(r,i,Mode.THAW); }
        public Thaw(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.THAW); }
    }
    public static final class Group extends WiredMovement {
        public Group(ResultSet r,Item i) throws SQLException { super(r,i,Mode.GROUP); }
        public Group(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,Mode.GROUP); }
    }
}
