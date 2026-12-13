package com.hitty.volt;

import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.time.Instant;
import java.time.ZoneId;
import java.util.ArrayList;
import java.util.Comparator;
import java.util.LinkedHashMap;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;

final class WiredVariableAddons {
    private WiredVariableAddons() {}
    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_xtra_filter_furni_by_var",FilterFurniture.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_filter_users_by_var",FilterUsers.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_text_output_furni_name",FurnitureName.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_text_output_username",UserName.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_text_output_variable",VariableText.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_var_text_connector",Connector.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_var_lvlup_system",Level.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_var_time_util",Time.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_var_share",Share.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_var_import",Import.class));
        items.addItemInteraction(new ItemInteraction("wf_var_pointer",WiredVariables.PointerDefinition.class));
        items.addItemInteraction(new ItemInteraction("wf_var_reference",WiredVariables.ReferenceDefinition.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_text_input_variable",Speech.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_var_leaderboard",Leaderboard.class));
    }

    private record Ranked<T>(T holder,long number) {}

    static void captureSpeech(Room room,RoomUnit speaker,String said) {
        if (!WiredBridgeEditor.supports(room)||speaker==null||said==null) return;
        for (var item:room.getFloorItems()) {
            if (!(item instanceof Speech capture)) continue;
            var config=capture.config();
            var prefix=config.text()+" ";
            if (config.text().isBlank()||!said.startsWith(prefix)) continue;
            var tail=said.substring(prefix.length()).strip();
            if (!tail.matches("-?[0-9]{1,19}")) continue;
            if (room.getItemsAt(item.getX(),item.getY()).stream().noneMatch(
                com.eu.habbo.habbohotel.items.interactions.wired.triggers.WiredTriggerHabboSaysKeyword.class::isInstance)) continue;
            try { WiredVariables.captureNumber(room,config.variable(),speaker,null,Long.parseLong(tail)); }
            catch (NumberFormatException outOfRange) { /* The value exceeds the supported range. */ }
        }
    }
    static <T> Set<T> filter(Room room,short x,short y,Set<T> selected,boolean users,Object[] event) {
        for (var item:room.getItemsAt(x,y)) {
            if (!(item instanceof Filter filter)||item.getX()!=x||item.getY()!=y||filter.users!=users) continue;
            var config=filter.config();
            var ranked=new ArrayList<Ranked<T>>();
            for (var target:selected) {
                Long number=WiredVariables.readNumber(room,config.variable(),target,event);
                if (number!=null) ranked.add(new Ranked<>(target,number));
            }
            var order=Comparator.<Ranked<T>>comparingLong(Ranked::number);
            ranked.sort(config.option()==0?order.reversed():order);
            selected=new LinkedHashSet<>();
            for (int i=0;i<Math.min(ranked.size(),config.amount());i++) selected.add(ranked.get(i).holder());
        }
        return selected;
    }

    static String text(Room room,HabboItem effect,RoomUnit actor,Object[] event,String message) {
        for (var item:room.getItemsAt(effect.getX(),effect.getY())) {
            if (item.getX()!=effect.getX()||item.getY()!=effect.getY()||!(item instanceof Formatter format)) continue;
            var config=format.config();
            if (!config.text().matches("[a-zA-Z0-9_]{1,32}")) continue;
            String token="$("+config.text()+")";
            if (!message.contains(token)) continue;
            String value=switch (format.kind) {
                case "format-user" -> {
                    var target=actor==null?null:room.getHabbo(actor);
                    yield target==null?null:target.getHabboInfo().getUsername();
                }
                case "format-furniture" -> {
                    var furniture=config.items().stream().map(room::getHabboItem).filter(java.util.Objects::nonNull).findFirst().orElse(null);
                    if (furniture==null&&event!=null) furniture=java.util.Arrays.stream(event).filter(HabboItem.class::isInstance)
                        .map(HabboItem.class::cast).findFirst().orElse(null);
                    yield furniture==null?null:furniture.getBaseItem().getName();
                }
                default -> {
                    var subject=config.items().stream().map(room::getHabboItem).filter(java.util.Objects::nonNull).findFirst().orElse(null);
                    var number=WiredVariables.readNumber(room,config.variable(),subject==null?actor:subject,event);
                    yield number==null?null:asText(room,config.variable(),number);
                }
            };
            if (value!=null) message=message.replace(token,value);
        }
        return message;
    }

    static String asText(Room room,int variable,long number) {
        var definition=room.getHabboItem(variable);
        if (definition==null) return Long.toString(number);
        if (definition instanceof WiredVariables.ReferenceDefinition reference) {
            boolean allowed=room.getItemsAt(reference.getX(),reference.getY()).stream().filter(Import.class::isInstance)
                .map(Import.class::cast).anyMatch(box->box.config().variable()==variable&&(box.config().option()&1)!=0);
            if (!allowed) return Long.toString(number);
            Room source=WiredVariables.sharedRoom(room,reference.sourceRoom(),reference.sourceVariable());
            if (source==null) return Long.toString(number);
            var sourceDef=source.getHabboItem(reference.sourceVariable());
            boolean published=source.getItemsAt(sourceDef.getX(),sourceDef.getY()).stream().filter(Share.class::isInstance)
                .map(Share.class::cast).anyMatch(box->box.config().variable()==sourceDef.getId()&&(box.config().option()&1)!=0);
            if (published) return asText(source,reference.sourceVariable(),number);
        }
        for (var item:room.getItemsAt(definition.getX(),definition.getY())) {
            if (item instanceof Connector connector&&connector.config().variable()==variable) {
                var keys=parseMap(connector.config().text());
                return keys.getOrDefault(Long.toString(number),keys.getOrDefault("_",Long.toString(number)));
            }
        }
        return Long.toString(number);
    }

    static Long derived(Room room,int id,Object subject,Object[] event) {
        var item=room.getHabboItem(id);
        if (!(item instanceof Derived derivation)) return null;
        var config=derivation.config();
        var original=WiredVariables.readBaseValue(room,config.variable(),subject,event);
        if (original==null) return null;
        if (item instanceof Level) {
            var levels=thresholds(config.text());
            int passed=0;
            while (passed<levels.size()&&original.number()>=levels.get(passed)) passed++;
            return switch(config.option()) {
                case 1 -> original.number()-(passed==0?0:levels.get(passed-1));
                case 2 -> passed>=levels.size()?0L:levels.get(passed)-original.number();
                default -> (long)passed+1;
            };
        }
        long value=config.amount()==1?original.changed()/1000:original.number();
        try {
            var time=Instant.ofEpochSecond(value).atZone(ZoneId.of(config.text().isBlank()?"UTC":config.text()));
            return switch(config.option()) { case 1->(long)time.getMonthValue();case 2->(long)time.getDayOfMonth();
                case 3->(long)time.getHour();default->(long)time.getYear(); };
        } catch (java.time.DateTimeException outOfRange) { return null; }
    }

    private static List<Long> thresholds(String text) {
        if (text.isBlank()) return List.of();
        var values=new ArrayList<Long>();
        for (String textValue:text.split(",")) {
            long value=Long.parseLong(textValue.strip());
            if (value<=0||!values.isEmpty()&&value<=values.get(values.size()-1)||values.size()>=40) throw WiredBridgeEditor.invalid();
            values.add(value);
        }
        return values;
    }
    private static LinkedHashMap<String,String> parseMap(String text) {
        var keys=new LinkedHashMap<String,String>();
        for (String line:text.lines().toList()) {
            if (line.isBlank()) continue;
            String[] pair=line.split("=",2);
            if (pair.length!=2||!pair[0].matches("_|-?[0-9]{1,19}")||keys.size()>=40||keys.putIfAbsent(pair[0],pair[1])!=null)
                throw WiredBridgeEditor.invalid();
        }
        return keys;
    }

    abstract static class Filter extends WiredStackTools.Addon {
        private final boolean users;
        Filter(ResultSet r,Item i,boolean users) throws SQLException { super(r,i,users?"rank-users":"rank-furniture"); this.users=users; }
        Filter(int id,int uid,Item i,String d,int st,int sl,boolean users) { super(id,uid,i,d,st,sl,users?"rank-users":"rank-furniture"); this.users=users; }
    }
    public static final class FilterFurniture extends Filter {
        public FilterFurniture(ResultSet r,Item i) throws SQLException { super(r,i,false); }
        public FilterFurniture(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,false); }
    }
    public static final class FilterUsers extends Filter {
        public FilterUsers(ResultSet r,Item i) throws SQLException { super(r,i,true); }
        public FilterUsers(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,true); }
    }
    abstract static class Formatter extends WiredStackTools.Addon {
        final String kind;
        Formatter(ResultSet r,Item i,String kind) throws SQLException { super(r,i,kind); this.kind=kind; }
        Formatter(int id,int uid,Item i,String d,int st,int sl,String kind) { super(id,uid,i,d,st,sl,kind); this.kind=kind; }
    }
    public static final class FurnitureName extends Formatter {
        public FurnitureName(ResultSet r,Item i) throws SQLException { super(r,i,"format-furniture"); }
        public FurnitureName(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"format-furniture"); }
    }
    public static final class UserName extends Formatter {
        public UserName(ResultSet r,Item i) throws SQLException { super(r,i,"format-user"); }
        public UserName(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"format-user"); }
    }
    public static final class VariableText extends Formatter {
        public VariableText(ResultSet r,Item i) throws SQLException { super(r,i,"format-variable"); }
        public VariableText(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"format-variable"); }
    }
    public static final class Connector extends WiredStackTools.Addon {
        public Connector(ResultSet r,Item i) throws SQLException { super(r,i,"var-connector"); }
        public Connector(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"var-connector"); }
        @Override public void applyEditorData(com.google.gson.JsonObject data) {
            parseMap(data.get("text").getAsString());
            super.applyEditorData(data);
        }
    }
    abstract static class Derived extends WiredStackTools.Addon {
        Derived(ResultSet r,Item i,String kind) throws SQLException { super(r,i,kind); }
        Derived(int id,int uid,Item i,String d,int st,int sl,String kind) { super(id,uid,i,d,st,sl,kind); }
    }
    public static final class Level extends Derived {
        public Level(ResultSet r,Item i) throws SQLException { super(r,i,"var-level"); }
        public Level(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"var-level"); }
        @Override public void applyEditorData(com.google.gson.JsonObject data) {
            thresholds(data.get("text").getAsString());
            super.applyEditorData(data);
        }
    }
    public static final class Time extends Derived {
        public Time(ResultSet r,Item i) throws SQLException { super(r,i,"var-time"); }
        public Time(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"var-time"); }
        @Override public void applyEditorData(com.google.gson.JsonObject data) {
            String zone=data.get("text").getAsString();
            if (!zone.isBlank()) ZoneId.of(zone);
            super.applyEditorData(data);
        }
    }
    public static final class Share extends WiredStackTools.Addon {
        public Share(ResultSet row,Item item) throws SQLException { super(row,item,"var-share"); }
        public Share(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"var-share"); }
        @Override public boolean mayConfigure(com.eu.habbo.habbohotel.users.Habbo actor) { return getUserId()==actor.getHabboInfo().getId(); }
        @Override public void onClick(com.eu.habbo.habbohotel.gameclients.GameClient c,Room r,Object[] args) {
            if(c!=null&&c.getHabbo()!=null&&mayConfigure(c.getHabbo())) super.onClick(c,r,args);
        }
    }
    public static final class Import extends WiredStackTools.Addon {
        public Import(ResultSet row,Item item) throws SQLException { super(row,item,"var-import"); }
        public Import(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"var-import"); }
    }
    public static final class Speech extends WiredStackTools.Addon {
        public Speech(ResultSet row,Item item) throws SQLException { super(row,item,"var-speech"); }
        public Speech(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"var-speech"); }
    }
    public static final class Leaderboard extends WiredStackTools.Addon {
        public Leaderboard(ResultSet row,Item item) throws SQLException { super(row,item,"var-leaderboard"); }
        public Leaderboard(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"var-leaderboard"); }
        @Override public void onClick(com.eu.habbo.habbohotel.gameclients.GameClient client,Room room,Object[] args) {
            if(client==null||client.getHabbo()==null||!WiredBridgeEditor.supports(room)) return;
            var current=config();
            WiredVisual.leaderboard(room,client.getHabbo(),this,current.text(),
                WiredVariables.leaderboard(room,current.variable(),current.amount(),current.option()==1));
            if (WiredBridgeEditor.canEdit(client.getHabbo(),room)) super.onClick(client,room,args);
        }
    }
}
