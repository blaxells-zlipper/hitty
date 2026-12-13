package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.FurnitureType;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredExtra;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.rooms.RoomUnitType;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.math.BigDecimal;
import java.math.RoundingMode;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.Base64;
import java.util.BitSet;
import java.util.Comparator;
import java.util.HashSet;
import java.util.List;
import java.util.Locale;
import java.util.Objects;
import java.util.Set;

/** Room selector predicates and composition from PlusEMU's WiredSelectorModule (GPL-3.0). */
public abstract class WiredSelector extends InteractionWiredExtra implements WiredBridgeEditor.Configurable {
    enum Mode {
        FURNI_PICKS("furni-picks",false), FURNI_TYPE("furni-type",false), FURNI_ALTITUDE("furni-altitude",false),
        FURNI_AREA("furni-area",false), FURNI_ON_FURNI("furni-on-furni",false), USERS_ON_FURNI("users-on-furni",true),
        USERS_AREA("users-area",true), USERS_NAME("users-name",true), USERS_TYPE("users-type",true),
        USERS_HANDITEM("users-handitem",true), USERS_GROUP("users-group",true),
        FURNI_NEIGHBORHOOD("furni-neighborhood",false), USERS_NEIGHBORHOOD("users-neighborhood",true),
        FURNI_SIGNAL("furni-signal",false), USERS_SIGNAL("users-signal",true),
        FURNI_VAR("furni-with-var",false), USERS_VAR("users-with-var",true),
        USERS_ACTION("users-byaction",true), USERS_TEAM("users-team",true);

        final String id;
        final boolean users;
        Mode(String id,boolean users) { this.id=id; this.users=users; }
        String interaction() {
            return "wf_slc_"+switch(this) {
                case FURNI_TYPE -> "furni_bytype";
                case USERS_TYPE -> "users_bytype";
                case USERS_NAME -> "users_byname";
                case FURNI_ON_FURNI -> "furni_onfurni";
                case USERS_ON_FURNI -> "users_onfurni";
                default -> id.replace('-','_');
            };
        }
        Class<? extends WiredSelector> implementation() {
            return switch(this) {
                case FURNI_PICKS -> FurniturePicks.class;
                case FURNI_TYPE -> FurnitureTypeMatch.class;
                case FURNI_ALTITUDE -> FurnitureAltitude.class;
                case FURNI_AREA -> FurnitureArea.class;
                case FURNI_ON_FURNI -> FurnitureOnFurniture.class;
                case USERS_ON_FURNI -> AvatarsOnFurniture.class;
                case USERS_AREA -> AvatarsInArea.class;
                case USERS_NAME -> AvatarsByName.class;
                case USERS_TYPE -> AvatarsByType.class;
                case USERS_HANDITEM -> AvatarsWithHandItem.class;
                case USERS_GROUP -> AvatarsInGroup.class;
                case FURNI_NEIGHBORHOOD -> FurnitureNeighborhood.class;
                case USERS_NEIGHBORHOOD -> AvatarNeighborhood.class;
                case FURNI_SIGNAL -> FurnitureSignal.class;
                case USERS_SIGNAL -> AvatarSignal.class;
                case FURNI_VAR -> FurnitureVariable.class;
                case USERS_VAR -> AvatarVariable.class;
                case USERS_ACTION -> AvatarAction.class;
                case USERS_TEAM -> AvatarTeam.class;
            };
        }
    }

    private record Area(int x,int y,int width,int height) {
        boolean contains(int px,int py) { return px>=x && py>=y && px<x+width && py<y+height; }
    }

    private record Settings(boolean filter,boolean invert,List<Integer> picks,Area area,int option,String text,int rootX,int rootY) {}
    private final Mode mode;
    private volatile Settings config;

    private WiredSelector(ResultSet row,Item item,Mode mode) throws SQLException { super(row,item); this.mode=mode; this.config=defaults(); }
    private WiredSelector(int id,int uid,Item item,String data,int stack,int sells,Mode mode) {
        super(id,uid,item,data,stack,sells); this.mode=mode; this.config=defaults();
    }

    private Settings defaults() {
        int option=mode==Mode.USERS_TYPE||mode==Mode.FURNI_ALTITUDE||mode==Mode.USERS_ACTION||mode==Mode.USERS_TEAM||mode==Mode.USERS_NEIGHBORHOOD ? 1 : 0;
        String text=mode==Mode.FURNI_ALTITUDE?"0":mode==Mode.USERS_ACTION?"-1":"";
        return new Settings(false,false,List.of(),new Area(0,0,0,0),option,text,0,0);
    }

    record Selection(Set<HabboItem> furniture,Set<RoomUnit> avatars) {}
    private record Entry(WiredSelector box,Settings config) {}
    private record FurnitureKind(int type,String state) {}

    static Selection select(Room room,short x,short y,boolean needFurniture,boolean needAvatars,RoomUnit actor,Object[] event) {
        return select(room,x,y,needFurniture,needAvatars,actor,event,new HashSet<>(),new int[]{128});
    }

    private static Selection select(Room room,short x,short y,boolean needFurniture,boolean needAvatars,RoomUnit actor,Object[] event,
                                    Set<Long> active,int[] remaining) {
        var furniture=new HashSet<HabboItem>();
        var avatars=new HashSet<RoomUnit>();
        long tile=coordinates(x,y);
        if (remaining[0]--<=0||active.size()>=24||!active.add(tile)) return new Selection(furniture,avatars);
        try {
            return selectAt(room,x,y,needFurniture,needAvatars,actor,event,active,remaining,furniture,avatars);
        } finally { active.remove(tile); }
    }
    private static Selection selectAt(Room room,short x,short y,boolean needFurniture,boolean needAvatars,RoomUnit actor,Object[] event,
                                      Set<Long> active,int[] remaining,Set<HabboItem> furniture,Set<RoomUnit> avatars) {
        var entries=room.getItemsAt(x,y).stream().filter(WiredSelector.class::isInstance).map(WiredSelector.class::cast)
            .filter(box->box.getX()==x&&box.getY()==y)
            .map(box->new Entry(box,box.config)).toList();
        boolean withFurniture=needFurniture||entries.stream().anyMatch(entry->needAvatars&&isNeighborhood(entry.box().mode)&&entry.config().option()==5);
        boolean withAvatars=needAvatars||entries.stream().anyMatch(entry->needFurniture&&isNeighborhood(entry.box().mode)&&entry.config().option()==3);
        var boxes=entries.stream().filter(entry->entry.box().mode.users?withAvatars:withFurniture)
            .sorted(Comparator.comparing((Entry e)->e.config().filter())
                .thenComparingDouble(e->e.box().getZ()).thenComparingInt(e->e.box().getId())).toList();
        var remotes=room.getItemsAt(x,y).stream().filter(Remote.class::isInstance).map(Remote.class::cast)
            .filter(box->box.getX()==x&&box.getY()==y).sorted(Comparator.comparingInt(HabboItem::getId)).toList();
        if (boxes.isEmpty()&&remotes.isEmpty()) return new Selection(furniture,avatars);
        Set<HabboItem> floor=withFurniture?new HashSet<>(room.getFloorItems()):Set.of();
        Set<HabboItem> all=new HashSet<>(floor);
        if (withFurniture) all.addAll(room.getWallItems());
        var units=withAvatars?room.getRoomUnits().stream().filter(RoomUnit::isInRoom).toList():List.<RoomUnit>of();
        for (Entry entry:boxes) {
            if (entry.box().mode.users) {
                var matches=entry.box().matchAvatars(room,units,entry.config(),actor,event,furniture,avatars);
                compose(avatars,matches,units,entry.config());
            } else {
                var matches=entry.box().matchFurniture(room,floor,all,entry.config(),actor,event,furniture,avatars);
                compose(furniture,matches,all,entry.config());
            }
        }
        for (var remote:remotes) {
            var config=remote.config();
            var stacks=new java.util.LinkedHashMap<Long,HabboItem>();
            for (int id:config.items()) {
                var anchor=room.getHabboItem(id);
                if (anchor!=null) {
                    long position=coordinates(anchor.getX(),anchor.getY());
                    if (!active.contains(position)) stacks.putIfAbsent(position,anchor);
                }
            }
            var distinct=new java.util.ArrayList<>(stacks.values());
            if (config.amount()>0&&distinct.size()>config.amount()) {
                java.util.Collections.shuffle(distinct,new java.util.Random(System.identityHashCode(event)));
                distinct.subList(config.amount(),distinct.size()).clear();
            }
            var remoteFurni=new HashSet<HabboItem>();
            var remoteUsers=new HashSet<RoomUnit>();
            boolean first=true;
            for (var anchor:distinct) {
                var results=select(room,anchor.getX(),anchor.getY(),withFurniture,withAvatars,actor,event,active,remaining);
                if (!first&&(config.option()&1)!=0) {
                    remoteFurni.retainAll(results.furniture()); remoteUsers.retainAll(results.avatars());
                } else {
                    remoteFurni.addAll(results.furniture()); remoteUsers.addAll(results.avatars());
                }
                first=false;
            }
            if ((config.option()&2)!=0) { furniture.retainAll(remoteFurni); avatars.retainAll(remoteUsers); }
            else { furniture.addAll(remoteFurni); avatars.addAll(remoteUsers); }
        }
        return new Selection(WiredStackTools.cap(room,x,y,WiredVariableAddons.filter(room,x,y,furniture,false,event),false,HabboItem::getId,actor,event),
            WiredStackTools.cap(room,x,y,WiredVariableAddons.filter(room,x,y,avatars,true,event),true,RoomUnit::getId,actor,event));
    }

    private static <T> void compose(Set<T> picked,Set<T> matches,Iterable<T> all,Settings settings) {
        if (settings.filter()) picked.removeIf(value->matches.contains(value)==settings.invert());
        else if (settings.invert()) for (T value:all) { if (!matches.contains(value)) picked.add(value); }
        else picked.addAll(matches);
    }

    private Set<HabboItem> matchFurniture(Room room,Set<HabboItem> floor,Set<HabboItem> all,Settings settings,RoomUnit actor,Object[] event,
                                         Set<HabboItem> selectedFurniture,Set<RoomUnit> selectedAvatars) {
        var selected=new HashSet<HabboItem>();
        var anchors=settings.picks().stream().map(room::getHabboItem).filter(Objects::nonNull).toList();
        switch(mode) {
            case FURNI_PICKS -> selected.addAll(anchors);
            case FURNI_TYPE -> {
                boolean state=settings.option()==1;
                var types=new HashSet<FurnitureKind>();
                for (var anchor:anchors) types.add(kind(anchor,state));
                for (var item:all) if (types.contains(kind(item,state))) selected.add(item);
            }
            case FURNI_ALTITUDE -> {
                BigDecimal target=new BigDecimal(settings.text());
                for (var item:floor) {
                    if (Double.isFinite(item.getZ()) && compare(BigDecimal.valueOf(item.getZ()).setScale(9,RoundingMode.HALF_EVEN).compareTo(target),settings.option())) selected.add(item);
                }
            }
            case FURNI_AREA -> {
                for (var item:floor) for (var tile:footprint(room,item)) {
                    if (settings.area().contains(tile.x,tile.y)) { selected.add(item); break; }
                }
            }
            case FURNI_ON_FURNI -> {
                for (var anchor:anchors) {
                    if (anchor.getBaseItem().getType()!=FurnitureType.FLOOR) continue;
                    for (var item:room.getItemsAt(anchor.getX(),anchor.getY())) {
                        if (item.getBaseItem().getType()!=FurnitureType.FLOOR) continue;
                        int difference=Double.compare(item.getZ(),anchor.getZ());
                        if (switch (settings.option()) {case 0->difference>0;case 1->difference<0;case 2->difference==0;default->true;}) selected.add(item);
                    }
                }
            }
            case FURNI_NEIGHBORHOOD -> {
                var neighborhood=neighborhood(room,settings,actor,event,selectedFurniture,selectedAvatars);
                for (var item:floor) for (var tile:footprint(room,item)) {
                    if (neighborhood.contains(coordinates(tile.x,tile.y))) { selected.add(item); break; }
                }
            }
            case FURNI_SIGNAL -> {
                var signal=WiredSignal.payload(event);
                if (signal!=null) for (var item:signal.furniture()) if (all.contains(item)) selected.add(item);
            }
            case FURNI_VAR -> {
                var ids=WiredVariables.holders(room,settings.option(),false,event);
                for (var item:all) if (ids.contains(item.getId())) selected.add(item);
            }
            default -> throw new IllegalStateException(mode.id);
        }
        return selected;
    }

    private Set<RoomUnit> matchAvatars(Room room,List<RoomUnit> units,Settings settings,RoomUnit actor,Object[] event,
                                     Set<HabboItem> selectedFurniture,Set<RoomUnit> selectedAvatars) {
        var selected=new HashSet<RoomUnit>();
        var tiles=new HashSet<RoomTile>();
        if (mode==Mode.USERS_ON_FURNI) for (int id:settings.picks()) {
            HabboItem item=room.getHabboItem(id);
            if (item!=null && item.getBaseItem().getType()==FurnitureType.FLOOR) tiles.addAll(footprint(room,item));
        }
        Set<String> names=mode==Mode.USERS_NAME
            ? new HashSet<>(List.of(settings.text().toLowerCase(Locale.ROOT).split("\\t"))) : Set.of();
        var neighborhood=mode==Mode.USERS_NEIGHBORHOOD?neighborhood(room,settings,actor,event,selectedFurniture,selectedAvatars):Set.<Long>of();
        int group=mode==Mode.USERS_GROUP?(settings.option()==0?room.getGuildId():settings.option()):0;
        var signal=mode==Mode.USERS_SIGNAL?WiredSignal.payload(event):null;
        var variableHolders=mode==Mode.USERS_VAR?WiredVariables.holders(room,settings.option(),true,event):Set.<Integer>of();
        var games=mode==Mode.USERS_TEAM?WiredTeams.games(room):List.<com.eu.habbo.habbohotel.games.Game>of();
        int actionParam=mode==Mode.USERS_ACTION?Integer.parseInt(settings.text()):-1;
        for (var unit:units) if (switch (mode) {
            case USERS_ON_FURNI -> tiles.contains(unit.getCurrentLocation());
            case USERS_AREA -> settings.area().contains(unit.getX(),unit.getY());
            case USERS_NAME -> !settings.text().isEmpty() && names.contains(avatarName(room,unit).toLowerCase(Locale.ROOT));
            case USERS_TYPE -> avatarType(unit)==settings.option();
            case USERS_HANDITEM -> unit.getRoomUnitType()==RoomUnitType.USER && unit.getHandItem()==settings.option();
            case USERS_GROUP -> {
                var player=group>0?room.getHabbo(unit):null;
                yield player!=null && player.getHabboStats().hasGuild(group);
            }
            case USERS_NEIGHBORHOOD -> neighborhood.contains(coordinates(unit.getX(),unit.getY()));
            case USERS_SIGNAL -> signal!=null && signal.avatars().contains(unit);
            case USERS_VAR -> {
                var player=room.getHabbo(unit);
                yield player!=null && variableHolders.contains(player.getHabboInfo().getId());
            }
            case USERS_ACTION -> WiredAvatarActions.isPerforming(unit,settings.option(),actionParam,event);
            case USERS_TEAM -> WiredTeams.onTeam(room,games,unit,settings.option());
            default -> throw new IllegalStateException(mode.id);
        }) selected.add(unit);
        return selected;
    }

    private static String avatarName(Room room,RoomUnit unit) {
        return switch (unit.getRoomUnitType()) {
            case USER -> room.getHabbo(unit)==null?"":room.getHabbo(unit).getHabboInfo().getUsername();
            case BOT -> room.getBot(unit)==null?"":room.getBot(unit).getName();
            case PET -> room.getPet(unit)==null?"":room.getPet(unit).getName();
            default -> "";
        };
    }

    private static int avatarType(RoomUnit unit) {
        return switch(unit.getRoomUnitType()) {case USER->1;case PET->2;case BOT->4;default->0;};
    }

    private static FurnitureKind kind(HabboItem item,boolean state) {
        return new FurnitureKind(item.getBaseItem().getId(),state?item.getExtradata():"");
    }

    private static long coordinates(int x,int y) { return ((long)x<<32) | (y&0xffffffffL); }

    private static boolean isNeighborhood(Mode mode) {
        return mode==Mode.FURNI_NEIGHBORHOOD||mode==Mode.USERS_NEIGHBORHOOD;
    }

    private static Set<Long> neighborhood(Room room,Settings config,RoomUnit actor,Object[] event,
                                          Set<HabboItem> selectedFurniture,Set<RoomUnit> selectedAvatars) {
        var result=new HashSet<Long>();
        var bits=BitSet.valueOf(Base64.getDecoder().decode(config.text()));
        var signal=WiredSignal.payload(event);
        var items=switch (config.option()) {
            case 0 -> config.picks().stream().map(room::getHabboItem).filter(Objects::nonNull).toList();
            case 2 -> WiredSources.triggeringFurniture(room,event);
            case 5 -> selectedFurniture;
            case 6 -> signal==null?Set.<HabboItem>of():signal.furniture();
            default -> List.<HabboItem>of();
        };
        var avatars=switch (config.option()) {
            case 1 -> actor==null?List.<RoomUnit>of():List.of(actor);
            case 3 -> selectedAvatars;
            case 4 -> signal==null?Set.<RoomUnit>of():signal.avatars();
            case 7 -> event!=null&&event.length>0&&event[0] instanceof RoomUnit unit?List.of(unit):List.<RoomUnit>of();
            default -> List.<RoomUnit>of();
        };
        for (var item:items) if (room.getHabboItem(item.getId())==item&&item.getBaseItem().getType()==FurnitureType.FLOOR) {
            addNeighborhood(result,bits,item.getX()-config.rootX(),item.getY()-config.rootY());
        }
        for (var avatar:avatars) if (avatar.isInRoom()) {
            addNeighborhood(result,bits,avatar.getX()-config.rootX(),avatar.getY()-config.rootY());
        }
        return result;
    }

    private static void addNeighborhood(Set<Long> result,BitSet bits,int x,int y) {
        for (int index=bits.nextSetBit(0);index>=0;index=bits.nextSetBit(index+1)) {
            result.add(coordinates(x+index%21-10,y+index/21-10));
        }
    }

    private static Set<RoomTile> footprint(Room room,HabboItem item) {
        var layout=room.getLayout();
        var tile=layout.getTile(item.getX(),item.getY());
        return tile==null?Set.of():layout.getTilesAt(tile,item.getBaseItem().getWidth(),item.getBaseItem().getLength(),item.getRotation());
    }

    static boolean compare(int sign,int comparison) {
        return switch(comparison) {case 0->sign<0;case 1->sign==0;case 2->sign>0;case 3->sign<=0;case 4->sign!=0;case 5->sign>=0;default->false;};
    }

    @Override public void onClick(GameClient client,Room room,Object[] arguments) {
        if (client!=null && WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
    }
    @Override public boolean execute(RoomUnit actor,Room room,Object[] event) { return false; }
    @Override public void serializeWiredData(ServerMessage message,Room room) {}
    @Override public void onPickUp() { config=defaults(); }
    @Override public String getWiredData() { return editorData().toString(); }
    @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
        String data=row.getString("wired_data");
        if (data==null || data.isBlank()) return;
        try { applyEditorData(new JsonParser().parse(data).getAsJsonObject()); }
        catch (RuntimeException ignored) { config=defaults(); }
    }

    @Override public JsonObject editorData() {
        Settings settings=config;
        var data=new JsonObject();
        data.addProperty("item",getId());
        data.addProperty("kind","selector-"+mode.id);
        data.addProperty("filter",settings.filter());
        data.addProperty("invert",settings.invert());
        var ids=new JsonArray(); settings.picks().forEach(ids::add); data.add("items",ids);
        data.addProperty("x",settings.area().x()); data.addProperty("y",settings.area().y());
        data.addProperty("width",settings.area().width()); data.addProperty("height",settings.area().height());
        data.addProperty("option",settings.option()); data.addProperty("text",settings.text());
        if (isNeighborhood(mode)) {
            data.addProperty("rootX",settings.rootX());
            data.addProperty("rootY",settings.rootY());
        }
        return data;
    }

    @Override public void applyEditorData(JsonObject data) {
        var initial=defaults();
        List<Integer> picks=initial.picks();
        Area area=initial.area();
        int option=initial.option();
        String text=initial.text();
        int rootX=0,rootY=0;
        switch (mode) {
            case FURNI_PICKS,USERS_ON_FURNI -> picks=WiredBridgeEditor.furnitureIds(data);
            case FURNI_TYPE,FURNI_ON_FURNI -> {
                picks=WiredBridgeEditor.furnitureIds(data);
                option=WiredBridgeEditor.integer(data,"option",0,mode==Mode.FURNI_TYPE?1:3);
            }
            case FURNI_AREA,USERS_AREA -> area=new Area(WiredBridgeEditor.integer(data,"x",0,Short.MAX_VALUE),
                WiredBridgeEditor.integer(data,"y",0,Short.MAX_VALUE),WiredBridgeEditor.integer(data,"width",0,Short.MAX_VALUE),
                WiredBridgeEditor.integer(data,"height",0,Short.MAX_VALUE));
            case USERS_NAME -> {
                text=data.get("text").getAsString().replace("\r","").replace('\n','\t');
                if (text.length()>320 || text.split("\\t",-1).length>20) throw WiredBridgeEditor.invalid();
            }
            case USERS_TYPE -> {
                option=WiredBridgeEditor.integer(data,"option",1,4);
                if (option==3) throw WiredBridgeEditor.invalid();
            }
            case USERS_HANDITEM,USERS_GROUP -> option=WiredBridgeEditor.integer(data,"option",0,Integer.MAX_VALUE);
            case FURNI_NEIGHBORHOOD,USERS_NEIGHBORHOOD -> {
                picks=WiredBridgeEditor.furnitureIds(data);
                option=WiredBridgeEditor.integer(data,"option",0,7);
                text=data.get("text").getAsString();
                if (text.length()>76 || BitSet.valueOf(Base64.getDecoder().decode(text)).length()>441) throw WiredBridgeEditor.invalid();
                rootX=data.has("rootX")?WiredBridgeEditor.integer(data,"rootX",-64,64):0;
                rootY=data.has("rootY")?WiredBridgeEditor.integer(data,"rootY",-64,64):0;
            }
            case FURNI_ALTITUDE -> {
                option=WiredBridgeEditor.integer(data,"option",0,5);
                text=data.get("text").getAsString();
                if (text.length()>24) throw WiredBridgeEditor.invalid();
                var altitude=new BigDecimal(text.isBlank()?"0":text);
                if (altitude.abs().compareTo(BigDecimal.valueOf(1000))>0) throw WiredBridgeEditor.invalid();
                text=altitude.toString();
            }
            case FURNI_SIGNAL,USERS_SIGNAL -> {}
            case FURNI_VAR,USERS_VAR -> option=WiredBridgeEditor.integer(data,"option",0,Integer.MAX_VALUE);
            case USERS_TEAM -> option=WiredBridgeEditor.integer(data,"option",1,4);
            case USERS_ACTION -> {
                option=WiredBridgeEditor.integer(data,"option",1,12);
                text=Integer.toString(WiredBridgeEditor.integer(data,"text",-1,255));
            }
        }
        config=new Settings(data.get("filter").getAsBoolean(),data.get("invert").getAsBoolean(),picks,area,option,text,rootX,rootY);
    }

    public static final class FurniturePicks extends WiredSelector {
        public FurniturePicks(ResultSet row,Item item) throws SQLException { super(row,item,Mode.FURNI_PICKS); }
        public FurniturePicks(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.FURNI_PICKS); }
    }
    public static final class FurnitureTypeMatch extends WiredSelector {
        public FurnitureTypeMatch(ResultSet row,Item item) throws SQLException { super(row,item,Mode.FURNI_TYPE); }
        public FurnitureTypeMatch(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.FURNI_TYPE); }
    }
    public static final class FurnitureAltitude extends WiredSelector {
        public FurnitureAltitude(ResultSet row,Item item) throws SQLException { super(row,item,Mode.FURNI_ALTITUDE); }
        public FurnitureAltitude(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.FURNI_ALTITUDE); }
    }
    public static final class FurnitureArea extends WiredSelector {
        public FurnitureArea(ResultSet row,Item item) throws SQLException { super(row,item,Mode.FURNI_AREA); }
        public FurnitureArea(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.FURNI_AREA); }
    }
    public static final class FurnitureOnFurniture extends WiredSelector {
        public FurnitureOnFurniture(ResultSet row,Item item) throws SQLException { super(row,item,Mode.FURNI_ON_FURNI); }
        public FurnitureOnFurniture(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.FURNI_ON_FURNI); }
    }
    public static final class AvatarsOnFurniture extends WiredSelector {
        public AvatarsOnFurniture(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_ON_FURNI); }
        public AvatarsOnFurniture(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_ON_FURNI); }
    }
    public static final class AvatarsInArea extends WiredSelector {
        public AvatarsInArea(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_AREA); }
        public AvatarsInArea(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_AREA); }
    }
    public static final class AvatarsByName extends WiredSelector {
        public AvatarsByName(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_NAME); }
        public AvatarsByName(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_NAME); }
    }
    public static final class AvatarsByType extends WiredSelector {
        public AvatarsByType(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_TYPE); }
        public AvatarsByType(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_TYPE); }
    }
    public static final class AvatarsWithHandItem extends WiredSelector {
        public AvatarsWithHandItem(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_HANDITEM); }
        public AvatarsWithHandItem(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_HANDITEM); }
    }
    public static final class AvatarsInGroup extends WiredSelector {
        public AvatarsInGroup(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_GROUP); }
        public AvatarsInGroup(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_GROUP); }
    }
    public static final class FurnitureNeighborhood extends WiredSelector {
        public FurnitureNeighborhood(ResultSet row,Item item) throws SQLException { super(row,item,Mode.FURNI_NEIGHBORHOOD); }
        public FurnitureNeighborhood(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.FURNI_NEIGHBORHOOD); }
    }
    public static final class AvatarNeighborhood extends WiredSelector {
        public AvatarNeighborhood(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_NEIGHBORHOOD); }
        public AvatarNeighborhood(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_NEIGHBORHOOD); }
    }
    public static final class FurnitureSignal extends WiredSelector {
        public FurnitureSignal(ResultSet row,Item item) throws SQLException { super(row,item,Mode.FURNI_SIGNAL); }
        public FurnitureSignal(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.FURNI_SIGNAL); }
    }
    public static final class AvatarSignal extends WiredSelector {
        public AvatarSignal(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_SIGNAL); }
        public AvatarSignal(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_SIGNAL); }
    }
    public static final class FurnitureVariable extends WiredSelector {
        public FurnitureVariable(ResultSet row,Item item) throws SQLException { super(row,item,Mode.FURNI_VAR); }
        public FurnitureVariable(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.FURNI_VAR); }
    }
    public static final class AvatarVariable extends WiredSelector {
        public AvatarVariable(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_VAR); }
        public AvatarVariable(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_VAR); }
    }
    public static final class AvatarAction extends WiredSelector {
        public AvatarAction(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_ACTION); }
        public AvatarAction(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_ACTION); }
    }
    public static final class AvatarTeam extends WiredSelector {
        public AvatarTeam(ResultSet row,Item item) throws SQLException { super(row,item,Mode.USERS_TEAM); }
        public AvatarTeam(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,Mode.USERS_TEAM); }
    }
    public static final class Remote extends WiredStackTools.Addon {
        public Remote(ResultSet r,Item i) throws SQLException { super(r,i,"selector-remote"); }
        public Remote(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"selector-remote"); }
    }
}
