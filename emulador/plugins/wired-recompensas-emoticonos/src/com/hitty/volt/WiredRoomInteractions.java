package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.guilds.Guild;
import com.eu.habbo.habbohotel.guilds.GuildMembershipStatus;
import com.eu.habbo.habbohotel.guilds.GuildState;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.outgoing.guilds.GuildInfoComposer;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.UUID;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.TimeUnit;

final class WiredRoomInteractions {
    private static final ConcurrentHashMap<Habbo,Invitation> INVITES = new ConcurrentHashMap<>();
    private record Invitation(Room room,Guild guild,String token) {}
    private record GroupChange(int group,boolean joined) {}
    private record ContextClick(String key,RoomUnit target) {}
    private WiredRoomInteractions() {}

    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_act_invite_to_group", Invite.class));
        items.addItemInteraction(new ItemInteraction("wf_act_remove_from_group", Remove.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_group_membership", Membership.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_click_context_menu", MenuClick.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_context_menu_item", ContextOption.class));
    }

    private static Guild guild(int id) { return Emulator.getGameEnvironment().getGuildManager().getGuild(id); }
    private static int id(Habbo player) { return player.getHabboInfo().getId(); }
    private static boolean active(Habbo player,Room room) {
        return player!=null && player.getClient()!=null && WiredBridgeEditor.supports(room) &&
            player.getHabboInfo().getCurrentRoom()==room && player.getRoomUnit()!=null && player.getRoomUnit().isInRoom();
    }

    private static boolean member(Guild guild,Habbo player) {
        var info=Emulator.getGameEnvironment().getGuildManager().getGuildMember(guild,player);
        return info!=null && info.getMembershipStatus()==GuildMembershipStatus.MEMBER;
    }

    static void observe(Guild group,Habbo player,boolean joined) {
        if (player==null || player.getClient()==null || group==null || member(group,player)==joined) return;
        var room=player.getHabboInfo().getCurrentRoom();
        if (!active(player,room)) return;
        player.getClient().getChannel().eventLoop().schedule(()->{
            if (active(player,room) && member(group,player)==joined) fire(room,player,group,joined);
        },250,TimeUnit.MILLISECONDS);
    }

    private static void fire(Room room,Habbo player,Guild group,boolean joined) {
        WiredHandler.handleCustomTrigger(Membership.class,player.getRoomUnit(),room,new Object[]{new GroupChange(group.getId(),joined)});
    }

    static void leave(Habbo player) { INVITES.remove(player); }

    static JsonObject request(Habbo player,String payload) {
        JsonObject data;
        String action;
        try {
            data=new JsonParser().parse(payload).getAsJsonObject();
            action=data.get("action").getAsString();
        } catch (RuntimeException error) { throw WiredBridgeEditor.invalid(); }
        var room=player.getHabboInfo().getCurrentRoom();
        if (!active(player,room)) throw WiredBridgeEditor.invalid();
        if (action.equals("join") || action.equals("decline")) {
            var invite=INVITES.get(player);
            if (invite==null || invite.room()!=room || !data.has("token") ||
                !invite.token().equals(data.get("token").getAsString()) || !INVITES.remove(player,invite)) throw WiredBridgeEditor.invalid();
            if (action.equals("join")) {
                var group=guild(invite.guild().getId());
                if (group!=invite.guild() || member(group,player)) return new JsonObject();
                var manager=Emulator.getGameEnvironment().getGuildManager();
                if (group.getState()==GuildState.OPEN || group.getState()==GuildState.LARGE || group.getState()==GuildState.EXCLUSIVE) {
                    manager.joinGuild(group,player.getClient(),0,false);
                    if (member(group,player)) fire(room,player,group,true);
                }
                player.getClient().sendResponse(new GuildInfoComposer(group,player.getClient(),true,manager.getGuildMember(group,player)));
            }
            return new JsonObject();
        }
        int targetId=WiredBridgeEditor.integer(data,"target",0,Integer.MAX_VALUE);
        var target=room.getRoomUnits().stream().filter(unit->unit.getId()==targetId&&unit.isInRoom()).findFirst().orElse(null);
        if (target==null) throw WiredBridgeEditor.invalid();
        var options=room.getFloorItems().stream().filter(ContextOption.class::isInstance).map(ContextOption.class::cast)
            .sorted(java.util.Comparator.comparingInt(HabboItem::getId)).filter(box->box.applies(room,player,target)).limit(8).toList();
        if (action.equals("click")) {
            if (!data.has("key")) throw WiredBridgeEditor.invalid();
            String key=data.get("key").getAsString();
            if (options.stream().noneMatch(box->box.spec.key().equals(key)&&box.enabled(room,player)))
                throw WiredBridgeEditor.invalid();
            WiredHandler.handleCustomTrigger(MenuClick.class,player.getRoomUnit(),room,new Object[]{target,new ContextClick(key,target)});
            return new JsonObject();
        }
        if (!action.equals("menu")) throw WiredBridgeEditor.invalid();
        var result=new JsonObject();
        var buttons=new JsonArray();
        var keys=new java.util.HashSet<String>();
        for (var box:options) {
            var spec=box.spec;
            if (!keys.add(spec.key())) continue;
            var button=new JsonObject();
            button.addProperty("key",spec.key());
            button.addProperty("label",WiredVariableAddons.text(room,box,player.getRoomUnit(),new Object[]{target},spec.text()));
            button.addProperty("enabled",box.enabled(room,player));
            buttons.add(button);
        }
        result.add("options",buttons);
        return result;
    }

    static void observeJoinPacket(com.eu.habbo.messages.incoming.MessageHandler handler) {
        var player=handler.client.getHabbo();
        var input=handler.packet.getBuffer();
        if (player==null || handler.isCancelled || input.readableBytes()<4) return;
        observe(guild(input.getInt(input.readerIndex())),player,true);
    }

    abstract static class GroupEffect extends WiredStackTools.Effect {
        final boolean invite;
        GroupEffect(ResultSet row,Item item,boolean invite) throws SQLException { super(row,item,invite?"group-invite":"group-remove"); this.invite=invite; }
        GroupEffect(int id,int uid,Item item,String data,int stack,int sells,boolean invite) {
            super(id,uid,item,data,stack,sells,invite?"group-invite":"group-remove"); this.invite=invite;
        }
        @Override public boolean mayConfigure(Habbo player) { return id(player)==getUserId(); }
        @Override public void applyEditorData(JsonObject data) {
            int number=WiredBridgeEditor.integer(data,"variable",0,Integer.MAX_VALUE);
            var group=number==0?null:guild(number);
            if (number!=0 && (group==null || group.getOwnerId()!=getUserId())) throw WiredBridgeEditor.invalid();
            super.applyEditorData(data);
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var saved=config();
            var group=guild(saved.variable());
            if (group==null || group.getOwnerId()!=getUserId()) return false;
            var units=saved.option()==1 ? WiredSelector.select(room,getX(),getY(),false,true,actor,event).avatars() : actor==null?java.util.Set.<RoomUnit>of():java.util.Set.of(actor);
            boolean acted=false;
            for (var target:units) {
                var player=room.getHabbo(target);
                if (!active(player,room) || id(player)==group.getOwnerId()) continue;
                if (!invite) {
                    var current=INVITES.get(player);
                    if (saved.amount()==1 && current!=null && current.guild()==group) acted|=INVITES.remove(player,current);
                    if (!member(group,player)) continue;
                    acted=true;
                    player.getClient().getChannel().eventLoop().execute(()->{
                        if (!active(player,room) || !member(group,player)) return;
                        Emulator.getGameEnvironment().getGuildManager().removeMember(group,id(player));
                        if (!member(group,player)) fire(room,player,group,false);
                    });
                    continue;
                }
                if (member(group,player)) continue;
                var invitation=new Invitation(room,group,UUID.randomUUID().toString());
                if (INVITES.putIfAbsent(player,invitation)!=null) continue;
                acted=true;
                var data=new JsonObject();
                data.addProperty("kind","group-invitation");
                data.addProperty("title",group.getName());
                data.addProperty("token",invitation.token());
                var packet=new ServerMessage(VoltBridgePlugin.WIRED_EDITOR);
                packet.appendString(data.toString());
                player.getClient().sendResponse(packet);
                player.getClient().getChannel().eventLoop().schedule(()->INVITES.remove(player,invitation),60,TimeUnit.SECONDS);
            }
            return acted;
        }
    }
    public static final class Invite extends GroupEffect {
        public Invite(ResultSet row,Item item) throws SQLException { super(row,item,true); }
        public Invite(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,true); }
    }
    public static final class Remove extends GroupEffect {
        public Remove(ResultSet row,Item item) throws SQLException { super(row,item,false); }
        public Remove(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,false); }
    }

    abstract static class Trigger extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
        private final String kind;
        volatile WiredStackTools.Config config=WiredStackTools.Config.EMPTY;
        Trigger(ResultSet row,Item item,String kind) throws SQLException { super(row,item); this.kind=kind; }
        Trigger(int id,int uid,Item item,String data,int stack,int sells,String kind) { super(id,uid,item,data,stack,sells); this.kind=kind; }
        @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
        @Override public boolean isTriggeredByRoomUnit() { return true; }
        @Override public boolean saveData(WiredSettings settings) { return false; }
        @Override public void serializeWiredData(ServerMessage message,Room room) {}
        @Override public void onPickUp() { config=WiredStackTools.Config.EMPTY; }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(new JsonParser().parse(row.getString("wired_data")).getAsJsonObject()); } catch (RuntimeException error) { onPickUp(); }
        }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public JsonObject editorData() { return config.toJson(this,kind); }
        @Override public void applyEditorData(JsonObject data) { config=WiredStackTools.Config.from(data); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
    }
    public static final class Membership extends Trigger {
        public Membership(ResultSet row,Item item) throws SQLException { super(row,item,"group-membership"); }
        public Membership(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"group-membership"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            return WiredBridgeEditor.supports(room) && actor!=null && event.length==1 && event[0] instanceof GroupChange change &&
                change.group()==(config.variable()==0?room.getGuildId():config.variable()) && change.joined()==(config.option()==0);
        }
    }
    public static final class MenuClick extends Trigger {
        public MenuClick(ResultSet row,Item item) throws SQLException { super(row,item,"context-click"); }
        public MenuClick(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"context-click"); }
        @Override public void applyEditorData(JsonObject data) {
            if (!data.get("text").getAsString().matches("[A-Za-z0-9_]{0,32}")) throw WiredBridgeEditor.invalid();
            super.applyEditorData(data);
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            return WiredBridgeEditor.supports(room) && actor!=null && event.length==2 && event[1] instanceof ContextClick click && config.text().equals(click.key());
        }
    }

    private record Criterion(int variable,int operation,int number) {
        boolean matches(Room room,RoomUnit subject) {
            var value=WiredVariables.readNumber(room,variable,subject,new Object[0]);
            if (operation==6) return value!=null;
            if (operation==7) return value==null;
            if (value==null) return false;
            return switch(operation) {case 0->value<number;case 1->value==number;case 2->value>number;case 3->value<=number;case 4->value!=number;default->value>=number;};
        }
        JsonObject json() {
            var row=new JsonObject();
            row.addProperty("variable",variable);
            row.addProperty("operation",operation);
            row.addProperty("number",number);
            return row;
        }
    }
    private record MenuSpec(String key,String text,int users,int pets,boolean bots,List<Criterion> visible,List<Criterion> enabled) {
        static final MenuSpec EMPTY=new MenuSpec("","",2,0,false,List.of(),List.of());
        static List<Criterion> rules(JsonArray values) {
            if (values.size()>3) throw WiredBridgeEditor.invalid();
            var list=new java.util.ArrayList<Criterion>();
            for (var value:values) {
                var entry=value.getAsJsonObject();
                list.add(new Criterion(WiredBridgeEditor.integer(entry,"variable",1,Integer.MAX_VALUE),
                    WiredBridgeEditor.integer(entry,"operation",0,7),WiredBridgeEditor.integer(entry,"number",Integer.MIN_VALUE,Integer.MAX_VALUE)));
            }
            return List.copyOf(list);
        }
    }
    public static final class ContextOption extends WiredStackTools.Addon {
        private volatile MenuSpec spec=MenuSpec.EMPTY;
        public ContextOption(ResultSet row,Item item) throws SQLException { super(row,item,"context-option"); }
        public ContextOption(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"context-option"); }
        @Override public void onPickUp() { spec=MenuSpec.EMPTY; }
        @Override public JsonObject editorData() {
            var data=super.editorData();
            var current=spec;
            data.addProperty("key",current.key());
            data.addProperty("label",current.text());
            data.addProperty("users",current.users());
            data.addProperty("pets",current.pets());
            data.addProperty("bots",current.bots());
            var visible=new JsonArray();
            current.visible().forEach(rule->visible.add(rule.json()));
            var enabled=new JsonArray();
            current.enabled().forEach(rule->enabled.add(rule.json()));
            data.add("visible",visible);
            data.add("enabled",enabled);
            return data;
        }
        @Override public void applyEditorData(JsonObject data) {
            String key=data.get("key").getAsString().strip(), label=data.get("label").getAsString().strip();
            if (!key.matches("[A-Za-z0-9_]{0,32}") || label.length()>64 || label.codePoints().anyMatch(Character::isISOControl) ||
                !key.isEmpty()&&label.isEmpty()) throw WiredBridgeEditor.invalid();
            spec=new MenuSpec(key,label,WiredBridgeEditor.integer(data,"users",0,3),WiredBridgeEditor.integer(data,"pets",0,2),
                data.get("bots").getAsBoolean(),MenuSpec.rules(data.getAsJsonArray("visible")),MenuSpec.rules(data.getAsJsonArray("enabled")));
        }
        boolean applies(Room room,Habbo user,RoomUnit target) {
            var current=spec;
            if (current.key().isEmpty()) return false;
            var tile=target.getCurrentLocation();
            var pet=tile==null?null:room.getPetsAt(tile).stream().filter(candidate->candidate.getRoomUnit()==target).findFirst().orElse(null);
            boolean audience=pet!=null ? current.pets()==1 || current.pets()==2 && pet.getUserId()==id(user)
                : room.getHabbo(target)==null ? current.bots()
                : switch(current.users()) {case 1->true;case 2->target!=user.getRoomUnit();case 3->target==user.getRoomUnit();default->false;};
            return audience && current.visible().stream().allMatch(rule->rule.matches(room,user.getRoomUnit()));
        }
        boolean enabled(Room room,Habbo user) { return spec.enabled().stream().allMatch(rule->rule.matches(room,user.getRoomUnit())); }
    }
}
