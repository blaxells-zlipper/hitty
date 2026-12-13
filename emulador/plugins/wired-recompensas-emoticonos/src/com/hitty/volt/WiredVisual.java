package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.WeakHashMap;

final class WiredVisual {
    static final int PACKET=7195;
    private static final Map<Room,Map<String,JsonObject>> PUBLIC=new WeakHashMap<>();
    private WiredVisual() {}

    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_act_set_visibility",Visibility.class));
        items.addItemInteraction(new ItemInteraction("wf_act_set_highlight",Highlight.class));
        items.addItemInteraction(new ItemInteraction("wf_label",Label.class));
        items.addItemInteraction(new ItemInteraction("wf_act_click_conf",Clicks.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_varfx_boss",Boss.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_varfx_hp",Health.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_varfx_levelling",Level.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_varfx_number",Number.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_varfx_prog",Progress.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_varfx_status",Status.class));
    }

    private static JsonObject data(Room room,String kind,int id,boolean user) {
        var data=new JsonObject();
        data.addProperty("room",room.getId()); data.addProperty("kind",kind);
        data.addProperty("id",id); data.addProperty("user",user);
        return data;
    }
    private static void publish(Habbo target,JsonObject data) {
        if (target.getClient()==null) return;
        var message=new ServerMessage(PACKET);
        message.appendString(data.toString());
        target.getClient().sendResponse(message);
    }

    static void leaderboard(Room room,Habbo viewer,HabboItem item,String title,JsonArray rows) {
        var view=data(room,"leaderboard",item.getId(),false);
        view.addProperty("caption",title); view.add("rows",rows);
        publish(viewer,view);
    }

    static void motion(Room room,HabboItem item,short oldX,short oldY,double oldZ,int duration,int curve,int strength) {
        var view=data(room,"motion",item.getId(),false);
        view.addProperty("oldX",oldX); view.addProperty("oldY",oldY); view.addProperty("oldZ",oldZ);
        view.addProperty("x",item.getX()); view.addProperty("y",item.getY()); view.addProperty("z",item.getZ());
        view.addProperty("duration",duration); view.addProperty("curve",curve); view.addProperty("strength",strength);
        for (Habbo user:room.getHabbos()) publish(user,view);
    }

    static void join(Room room,Habbo visitor) {
        if (!WiredBridgeEditor.supports(room)) return;
        if (visitor.getRoomUnit()!=null) {
            var clicks=data(room,"clicks",visitor.getRoomUnit().getId(),true);
            clicks.addProperty("avatar",0); clicks.addProperty("furniture",0);
            publish(visitor,clicks);
        }
        List<JsonObject> messages;
        synchronized (PUBLIC) { messages=List.copyOf(PUBLIC.getOrDefault(room,Map.of()).values()); }
        for (var message:messages) publish(visitor,message);
        for (var item:room.getFloorItems()) if (item instanceof Label label&&label.config().option()==1)
            publish(visitor,label.view(room));
    }

    private static void show(Room room,RoomUnit actor,boolean everyone,JsonObject view) {
        if (everyone) {
            if (!view.get("user").getAsBoolean()) synchronized (PUBLIC) {
                var entries=PUBLIC.computeIfAbsent(room,ignored->new LinkedHashMap<>());
                String key=view.get("kind").getAsString()+":"+view.get("id").getAsInt();
                if (!entries.containsKey(key)&&entries.size()>=128) entries.remove(entries.keySet().iterator().next());
                entries.put(key,view);
            }
            for (Habbo user:room.getHabbos()) publish(user,view);
        } else if (actor!=null) {
            var owner=room.getHabbo(actor);
            if (owner!=null) publish(owner,view);
        }
    }

    static void updated(Room room,RoomUnit actor,Object holder, int definition,long amount,Object[] event) {
        var variable=room.getHabboItem(definition);
        if (variable==null) return;
        for (var item:room.getItemsAt(variable.getX(),variable.getY())) {
            if (!(item instanceof Meter meter)||item.getX()!=variable.getX()||item.getY()!=variable.getY()) continue;
            var current=meter.config();
            if (current.variable()!=definition) continue;
            RoomUnit target=holder instanceof RoomUnit unit?unit:actor;
            boolean isUser=target!=null&&!(holder instanceof HabboItem)||holder==variable&&actor!=null;
            int targetId=isUser?target.getId():holder instanceof HabboItem furniture?furniture.getId():variable.getId();
            var message=data(room,meter.kind,targetId,isUser);
            message.addProperty("caption",current.text());
            message.addProperty("value",amount);
            message.addProperty("display",WiredVariableAddons.asText(room,definition,amount));
            message.addProperty("max",Math.max(1,current.amount()));
            show(room,actor,current.option()==1,message);
        }
    }

    public static final class Label extends WiredStackTools.Addon {
        public Label(ResultSet r,Item i) throws SQLException { super(r,i,"visual-label"); }
        public Label(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"visual-label"); }
        JsonObject view(Room room) {
            var result=data(room,"label",getId(),false);
            result.addProperty("caption",config().text());
            result.addProperty("fixed",config().option()==1);
            return result;
        }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client==null||client.getHabbo()==null||!WiredBridgeEditor.supports(room)) return;
            if (WiredBridgeEditor.canEdit(client.getHabbo(),room)&&args!=null&&args.length>0&&Integer.valueOf(0).equals(args[0])) {
                super.onClick(client,room,args);
            } else publish(client.getHabbo(),view(room));
        }
    }

    abstract static class Appearance extends WiredStackTools.Effect {
        private final boolean visibility;
        Appearance(ResultSet r,Item i,boolean visibility) throws SQLException { super(r,i,visibility?"visual-opacity":"visual-highlight"); this.visibility=visibility; }
        Appearance(int id,int uid,Item i,String d,int st,int sl,boolean visibility) {
            super(id,uid,i,d,st,sl,visibility?"visual-opacity":"visual-highlight"); this.visibility=visibility;
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config();
            boolean user=current.option()>=2;
            var selected=WiredSelector.select(room,getX(),getY(),!user&&current.items().isEmpty(),user,actor,event);
            List<Integer> ids;
            if (user) {
                ids=selected.avatars().isEmpty()?(actor==null?List.of():List.of(actor.getId())):
                    selected.avatars().stream().map(RoomUnit::getId).limit(32).toList();
            } else ids=current.items().isEmpty()?selected.furniture().stream().map(HabboItem::getId).limit(32).toList():
                current.items().stream().filter(id->room.getHabboItem(id)!=null).toList();
            for (int id:ids) {
                var result=data(room,visibility?"opacity":"highlight",id,user);
                result.addProperty("value",Math.min(100,current.amount()));
                result.addProperty("color",Math.min(0xffffff,current.variable()));
                show(room,actor,current.option()%2==1,result);
            }
            return !ids.isEmpty();
        }
    }
    public static final class Visibility extends Appearance {
        public Visibility(ResultSet r,Item i) throws SQLException { super(r,i,true); }
        public Visibility(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,true); }
    }
    public static final class Highlight extends Appearance {
        public Highlight(ResultSet r,Item i) throws SQLException { super(r,i,false); }
        public Highlight(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,false); }
    }
    public static final class Clicks extends WiredStackTools.Effect {
        public Clicks(ResultSet row,Item item) throws SQLException { super(row,item,"visual-clicks"); }
        public Clicks(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"visual-clicks"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config();
            var units=switch(current.option()) {
                case 1 -> WiredSelector.select(room,getX(),getY(),false,true,actor,event).avatars().stream().toList();
                case 2 -> room.getRoomUnits().stream().toList();
                default -> actor==null?List.<RoomUnit>of():List.of(actor);
            };
            for (var unit:units) {
                var user=room.getHabbo(unit);
                if (user==null) continue;
                var values=data(room,"clicks",unit.getId(),true);
                values.addProperty("avatar",Math.min(2,current.amount()));
                values.addProperty("furniture",Math.min(1,current.variable()));
                publish(user,values);
            }
            return !units.isEmpty();
        }
    }

    abstract static class Meter extends WiredStackTools.Addon {
        final String kind;
        Meter(ResultSet row,Item item,String kind) throws SQLException { super(row,item,"visual-"+kind); this.kind=kind; }
        Meter(int id,int uid,Item i,String d,int st,int sl,String kind) { super(id,uid,i,d,st,sl,"visual-"+kind); this.kind=kind; }
    }
    public static final class Boss extends Meter {
        public Boss(ResultSet row,Item item) throws SQLException { super(row,item,"boss"); }
        public Boss(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"boss"); }
    }
    public static final class Health extends Meter {
        public Health(ResultSet row,Item item) throws SQLException { super(row,item,"health"); }
        public Health(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"health"); }
    }
    public static final class Level extends Meter {
        public Level(ResultSet row,Item item) throws SQLException { super(row,item,"level"); }
        public Level(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"level"); }
    }
    public static final class Number extends Meter {
        public Number(ResultSet row,Item item) throws SQLException { super(row,item,"number"); }
        public Number(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"number"); }
    }
    public static final class Progress extends Meter {
        public Progress(ResultSet row,Item item) throws SQLException { super(row,item,"progress"); }
        public Progress(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"progress"); }
    }
    public static final class Status extends Meter {
        public Status(ResultSet row,Item item) throws SQLException { super(row,item,"status"); }
        public Status(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"status"); }
    }
}
