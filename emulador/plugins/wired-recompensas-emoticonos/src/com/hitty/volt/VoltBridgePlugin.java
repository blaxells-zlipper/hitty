package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUserAction;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.items.interactions.InteractionWater;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.habbohotel.users.DanceType;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboBadge;
import com.eu.habbo.messages.ICallable;
import com.eu.habbo.messages.PacketManager;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.incoming.Incoming;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.messages.outgoing.friends.RoomInviteComposer;
import com.eu.habbo.messages.outgoing.rooms.items.lovelock.LoveLockFurniFinishedComposer;
import com.eu.habbo.messages.outgoing.rooms.items.ItemStateComposer;
import com.eu.habbo.messages.outgoing.rooms.pets.PetLevelUpComposer;
import com.eu.habbo.messages.outgoing.rooms.users.RoomUserEffectComposer;
import com.eu.habbo.messages.outgoing.rooms.users.RoomUserStatusComposer;
import com.eu.habbo.messages.outgoing.users.UserDataComposer;
import com.eu.habbo.plugin.EventHandler;
import com.eu.habbo.plugin.EventListener;
import com.eu.habbo.plugin.HabboPlugin;
import com.eu.habbo.plugin.events.emulator.EmulatorLoadedEvent;
import com.eu.habbo.plugin.events.emulator.EmulatorLoadItemsManagerEvent;
import com.eu.habbo.plugin.events.emulator.OutgoingPacketEvent;
import com.eu.habbo.plugin.events.furniture.*;
import com.eu.habbo.plugin.events.navigator.NavigatorRoomCreatedEvent;
import com.eu.habbo.plugin.events.rooms.RoomLoadedEvent;
import com.eu.habbo.plugin.events.users.*;
import com.eu.habbo.plugin.events.users.achievements.UserAchievementProgressEvent;
import com.eu.habbo.plugin.events.users.catalog.UserCatalogFurnitureBoughtEvent;
import com.eu.habbo.plugin.events.users.friends.UserFriendChatEvent;
import com.eu.habbo.plugin.events.users.friends.UserRelationShipEvent;
import com.eu.habbo.plugin.events.users.friends.UserRequestFriendshipEvent;
import com.google.gson.Gson;
import com.google.gson.JsonObject;
import java.sql.SQLException;
import java.util.Set;
import java.util.concurrent.ConcurrentHashMap;
import java.util.regex.Pattern;
import java.util.stream.Collectors;

public final class VoltBridgePlugin extends HabboPlugin implements EventListener {
    static final int REQUEST = 7190, RESPONSE = 7191, REACTION = 7192, WIRED_EDITOR = 7193, WIRED_CLICK = 7194;
    private static final Gson JSON = new Gson();
    private static final Pattern PRIVATE_ICON = Pattern.compile("\\[\\[hitty-emoticon:([1-9][0-9]{0,8})\\]\\]");
    // Effect 29 is the Volt swim effect. Hitty also ships native water with the
    // earlier deep/shallow effects and seasonal water effects.
    private static final Set<Integer> SWIM_EFFECTS = Set.of(28, 29, 30, 37, 185);
    private static final Set<String> ACTIONS = Set.of("icons", "favorite", "unfavorite", "buy", "buy_set", "claim_icon",
            "use_icon", "clear_unseen", "tracks", "buy_premium", "claim_prize", "save_wired", "wired_features", "wired_chest", "wired_room_menu",
            "wired_defaults", "wired_editor_list", "wired_open");
    private static volatile VoltState state;
    private final ICallable actionObserver=this::roomAction;
    private final ICallable danceObserver=this::roomDance;
    private final ICallable badgeObserver=this::wearBadge;
    private final ICallable followObserver=this::followFriend;
    private final ICallable petObserver=this::respectPet;
    private final ICallable tileClickObserver=this::roomTileClick;
    private final ICallable groupJoinObserver=WiredRoomInteractions::observeJoinPacket;
    private final ConcurrentHashMap<Integer,FollowIntent> followIntents=new ConcurrentHashMap<>();
    private final ConcurrentHashMap<Integer,Long> inviteTimes=new ConcurrentHashMap<>();
    private final ConcurrentHashMap<Integer,Integer> swimming = new ConcurrentHashMap<>();
    private record FollowIntent(int room,long expires) {}

    @Override public void onEnable() throws Exception {
        Emulator.getPluginManager().registerEvents(this, this);
        if (Emulator.isReady) {
            registerWired(null);
            var items=Emulator.getGameEnvironment().getItemManager();
            WiredChase.register(items);
            items.loadItems();
            attach();
        }
    }

    @EventHandler public void onLoaded(EmulatorLoadedEvent event) throws Exception {
        var items=Emulator.getGameEnvironment().getItemManager();
        if (WiredChase.register(items)) items.loadItems();
        attach();
    }

    @EventHandler
    public void registerWired(EmulatorLoadItemsManagerEvent event) {
        ItemManager items=Emulator.getGameEnvironment().getItemManager();
        WiredStackTools.register(items);
        WiredLinks.register(items);
        WiredMotionAddons.register(items);
        WiredVariableAddons.register(items);
        WiredVisual.register(items);
        WiredTravel.register(items);
        WiredTemporaryFurniture.register(items);
        WiredChest.register(items);
        WiredRoomInteractions.register(items);
        WiredVariableApi.register(items);
        items.addItemInteraction(new ItemInteraction("wf_slc_remote",WiredSelector.Remote.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_match_date",WiredCalendarCondition.Date.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_match_time",WiredCalendarCondition.Time.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_actor_dir",WiredActorCondition.Direction.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_not_has_handitem",WiredActorCondition.MissingHandItem.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_triggerer_match",WiredActorCondition.Triggerer.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_not_triggerer_match",WiredActorCondition.NotTriggerer.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_has_altitude",WiredAltitudeCondition.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_slc_quantity",WiredSelectionQuantity.class));
        for (var mode : WiredSelector.Mode.values()) {
            items.addItemInteraction(new ItemInteraction(mode.interaction(),mode.implementation()));
        }
        for (var mode : WiredMovement.Mode.values()) {
            items.addItemInteraction(new ItemInteraction(mode.interaction(),mode.implementation()));
        }
        items.addItemInteraction(new ItemInteraction("wf_antenna1",WiredSignal.SmallAntenna.class));
        items.addItemInteraction(new ItemInteraction("wf_antenna2",WiredSignal.LargeAntenna.class));
        items.addItemInteraction(new ItemInteraction("wf_act_send_signal",WiredSignal.Send.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_recv_signal",WiredSignal.Receive.class));
        items.addItemInteraction(new ItemInteraction("wf_var_room",WiredVariables.RoomDefinition.class));
        items.addItemInteraction(new ItemInteraction("wf_var_user",WiredVariables.UserDefinition.class));
        items.addItemInteraction(new ItemInteraction("wf_var_furni",WiredVariables.FurnitureDefinition.class));
        items.addItemInteraction(new ItemInteraction("wf_var_context",WiredVariables.ContextDefinition.class));
        items.addItemInteraction(new ItemInteraction("wf_var_echo",WiredVariables.EchoDefinition.class));
        items.addItemInteraction(new ItemInteraction("wf_act_give_var",WiredVariables.Give.class));
        items.addItemInteraction(new ItemInteraction("wf_act_change_var_val",WiredVariables.Modify.class));
        items.addItemInteraction(new ItemInteraction("wf_act_remove_var",WiredVariables.Remove.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_has_var",WiredVariables.Has.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_neg_has_var",WiredVariables.Missing.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_var_val_match",WiredVariables.Compare.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_var_age_match",WiredVariables.Age.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_var_changed",WiredVariables.Changed.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_user_performs_action",WiredAvatarActions.Trigger.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_user_performs_action",WiredAvatarActions.Performing.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_not_user_performs_action",WiredAvatarActions.NotPerforming.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_team_has_score",WiredTeams.Score.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_team_has_rank",WiredTeams.Rank.class));
        items.addItemInteraction(new ItemInteraction("wf_upcounter1",WiredClock.Plain.class));
        items.addItemInteraction(new ItemInteraction("wf_upcounter2",WiredClock.PlainAlternate.class));
        items.addItemInteraction(new ItemInteraction("wf_game_upcounter1",WiredClock.GameCounter.class));
        items.addItemInteraction(new ItemInteraction("wf_game_upcounter2",WiredClock.GameAlternate.class));
        items.addItemInteraction(new ItemInteraction("wf_act_control_clock",WiredClock.Control.class));
        items.addItemInteraction(new ItemInteraction("wf_act_adjust_clock",WiredClock.Adjust.class));
        items.addItemInteraction(new ItemInteraction("wf_cnd_counter_time_matches",WiredClock.Condition.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_clock_counter",WiredClock.Trigger.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_room_initializes",WiredRoomTrigger.Initialize.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_leave_room",WiredRoomTrigger.Leave.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_period_short",WiredRoomTrigger.ShortRepeat.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_click_tile",WiredRoomTrigger.ClickTile.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_click_furni",WiredRoomTrigger.ClickFurniture.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_click_user",WiredRoomTrigger.ClickUser.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_stuff_state",WiredItemStateTrigger.class));
    }

    @EventHandler public void onWiredRunning(com.eu.habbo.plugin.events.furniture.wired.WiredStackTriggeredEvent event) {
        WiredStackTools.onRunning(event);
        WiredChest.scan(event);
    }

    @EventHandler public void onTemporaryFurniturePickup(FurniturePickedUpEvent event) {
        if (event.furniture instanceof WiredTemporaryFurniture.Copy || !WiredChest.canPickUp(event.furniture)) event.setCancelled(true);
    }

    @EventHandler public void onWiredFailed(com.eu.habbo.plugin.events.furniture.wired.WiredConditionFailedEvent event) {
        WiredStackTools.onFailed(event);
    }

    private synchronized void attach() throws Exception {
        if (state != null) return;
        VoltState service = new VoltState();
        WiredVariables.initialize();
        WiredChestStore.initialize();
        PacketManager packets=Emulator.getGameServer().getPacketManager();
        packets.registerHandler(REQUEST, Request.class);
        packets.registerHandler(WIRED_CLICK, WiredClick.class);
        packets.registerCallable(Incoming.RoomUserActionEvent,actionObserver);
        packets.registerCallable(Incoming.RoomUserDanceEvent,danceObserver);
        packets.registerCallable(Incoming.UserWearBadgeEvent,badgeObserver);
        packets.registerCallable(Incoming.StalkFriendEvent,followObserver);
        packets.registerCallable(Incoming.ScratchPetEvent,petObserver);
        packets.registerCallable(Incoming.RoomUserWalkEvent,tileClickObserver);
        packets.registerCallable(Incoming.RequestGuildJoinEvent,groupJoinObserver);
        state = service;
        WiredVariableApi.start();
        Emulator.getLogging().logStart("[HittyVolt] Emoticonos y Reward Track listos.");
    }

    @Override public void onDisable() {
        WiredVariableApi.stop();
        if (state!=null) {
            PacketManager packets=Emulator.getGameServer().getPacketManager();
            packets.unregisterCallables(Incoming.RoomUserActionEvent,actionObserver);
            packets.unregisterCallables(Incoming.RoomUserDanceEvent,danceObserver);
            packets.unregisterCallables(Incoming.UserWearBadgeEvent,badgeObserver);
            packets.unregisterCallables(Incoming.StalkFriendEvent,followObserver);
            packets.unregisterCallables(Incoming.ScratchPetEvent,petObserver);
            packets.unregisterCallables(Incoming.RoomUserWalkEvent,tileClickObserver);
            packets.unregisterCallables(Incoming.RequestGuildJoinEvent,groupJoinObserver);
        }
        state = null;
    }
    @Override public boolean hasPermission(Habbo habbo, String permission) { return false; }

    private static final Set<String> REWARD_OPERATIONS = Set.of("tracks", "buy_premium", "claim_prize");
    private static final Set<String> ICON_OPERATIONS = Set.of(
        "icons", "favorite", "unfavorite", "buy", "buy_set", "claim_icon", "use_icon", "clear_unseen"
    );

    private static boolean featureAccepts(String module, String action) {
        for (HabboPlugin plugin : Emulator.getPluginManager().getPlugins()) {
            if (plugin.configuration == null || !module.equals(plugin.configuration.name)) continue;
            try {
                return Boolean.TRUE.equals(plugin.getClass().getMethod("accepts", String.class).invoke(plugin, action));
            } catch (ReflectiveOperationException failure) {
                Emulator.getLogging().logErrorLine("[HittyVolt] No se pudo consultar " + module);
                return false;
            }
        }
        return false;
    }

    public static final class Request extends MessageHandler {
        @Override public int getRatelimit() { return 350; }
        @Override public void handle() {
            Habbo habbo = client.getHabbo();
            VoltState bridge = state;
            if (habbo == null || bridge == null) return;
            int revision = packet.readInt();
            String action = packet.readString();
            String key = packet.readString();
            if (revision < 1 || action.length() > 24 || !ACTIONS.contains(action)
                || key.length() > (action.equals("save_wired") || action.equals("wired_chest") || action.equals("wired_room_menu") ? 1120 : 60)) return;
            JsonObject result = new JsonObject();
            try {
                if (REWARD_OPERATIONS.contains(action) && !featureAccepts("Hitty Reward Track", action))
                    result.addProperty("error", "El complemento de recompensas no está disponible.");
                else if (ICON_OPERATIONS.contains(action) && !featureAccepts("Hitty Emoticons", action))
                    result.addProperty("error", "El complemento de emoticonos no está disponible.");
                else if (action.equals("wired_features")) result.addProperty("furnitureClick",true);
                else if (action.equals("wired_defaults")) result=WiredBridgeEditor.defaults(client,key);
                else if (action.equals("wired_editor_list")) result=WiredBridgeEditor.creatorTools(habbo);
                else if (action.equals("wired_open")) result=WiredBridgeEditor.openItem(client,key);
                else if (action.equals("wired_chest")) result=WiredChest.request(habbo,key);
                else if (action.equals("wired_room_menu")) result=WiredRoomInteractions.request(habbo,key);
                else result = action.equals("save_wired") ? WiredBridgeEditor.save(habbo, key) : bridge.handle(habbo, action, key);
            } catch (IllegalArgumentException failure) {
                result.addProperty("error", failure.getMessage());
            } catch (SQLException failure) {
                Emulator.getLogging().logErrorLine("[HittyVolt] " + failure.getMessage());
                result.addProperty("error", "La operación no se pudo guardar.");
            }
            ServerMessage reply = new ServerMessage(RESPONSE);
            reply.appendInt(revision);
            reply.appendString(JSON.toJson(result));
            client.sendResponse(reply);
        }
    }

    public static final class WiredClick extends MessageHandler {
        @Override public int getRatelimit() { return 120; }
        @Override public void handle() {
            Habbo player=client.getHabbo();
            int size=packet.getBuffer().readableBytes();
            if (player==null || (size!=8 && size!=9)) return;
            int roomId=packet.readInt(), itemId=packet.readInt();
            boolean configure=size==9 && packet.readBoolean();
            Room room=player.getHabboInfo().getCurrentRoom();
            if (!WiredBridgeEditor.supports(room) || room.getId()!=roomId || player.getRoomUnit()==null || !player.getRoomUnit().isInRoom()) return;
            if (itemId<0) {
                int index=-(itemId+1);
                var clicked=room.getRoomUnits().stream().filter(unit->unit.isInRoom()&&unit.getId()==index).findFirst().orElse(null);
                if (clicked!=null&&clicked!=player.getRoomUnit())
                    WiredHandler.handleCustomTrigger(WiredRoomTrigger.ClickUser.class,player.getRoomUnit(),room,new Object[]{clicked});
                return;
            }
            var item=room.getHabboItem(itemId);
            if (item instanceof com.eu.habbo.habbohotel.items.interactions.InteractionWired && !WiredBridgeEditor.canEdit(player,room)) return;
            if (configure) WiredBridgeEditor.openOnSelection(client,room,item);
            if (item!=null) WiredHandler.handleCustomTrigger(WiredRoomTrigger.ClickFurniture.class,player.getRoomUnit(),room,new Object[]{item});
        }
    }

    private void roomTileClick(MessageHandler handler) {
        Habbo player=handler.client.getHabbo();
        if (handler.isCancelled || player==null || player.getRoomUnit()==null || !player.getRoomUnit().isInRoom()) return;
        Room room=player.getHabboInfo().getCurrentRoom();
        if (!WiredBridgeEditor.supports(room)) return;
        var data=handler.packet.getBuffer();
        if (data.readableBytes()<8) return;
        int index=data.readerIndex(), x=data.getInt(index), y=data.getInt(index+4);
        if (x<0 || x>Short.MAX_VALUE || y<0 || y>Short.MAX_VALUE) return;
        var tile=room.getLayout().getTile((short)x,(short)y);
        if (tile!=null) WiredHandler.handleCustomTrigger(WiredRoomTrigger.ClickTile.class,player.getRoomUnit(),room,new Object[]{tile});
    }

    @EventHandler public void onTalk(UserTalkEvent event) {
        Room room = event.habbo.getHabboInfo().getCurrentRoom();
        if (!event.isCancelled()&&event.chatType!=com.eu.habbo.habbohotel.rooms.RoomChatType.WHISPER&&event.chatMessage!=null)
            WiredVariableAddons.captureSpeech(room,event.habbo.getRoomUnit(),event.chatMessage.getMessage());
        if (!event.isCancelled() && room != null && room.getUserCount() > 1) progress(event.habbo, "chat_with_someone");
    }
    @EventHandler public void onJoinedRoom(HabboAddedToRoomEvent event) {
        if (event.isCancelled() || event.habbo==null) return;
        WiredVisual.join(event.room,event.habbo);
        if (event.room.getOwnerId()!=event.habbo.getHabboInfo().getId()) progress(event.habbo,"enter_other_users_room");
        FollowIntent pending=followIntents.remove(event.habbo.getHabboInfo().getId());
        if (pending!=null && pending.room()==event.room.getId() && pending.expires()>=System.currentTimeMillis())
            progress(event.habbo,"follow_friend");
        if (event.habbo.getRoomUnit()!=null && event.habbo.getRoomUnit().isLeavingTeleporter)
            progress(event.habbo,"teleport");
    }
    @EventHandler public void onDisconnect(UserDisconnectEvent event) {
        if (event.habbo==null) return;
        WiredChest.leave(event.habbo);
        WiredRoomInteractions.leave(event.habbo);
        int id=event.habbo.getHabboInfo().getId();
        followIntents.remove(id);
        inviteTimes.remove(id);
        swimming.remove(id);
    }
    @EventHandler public void onExitRoom(UserExitRoomEvent event) {
        if (event.isCancelled() || event.habbo == null) return;
        WiredChest.leave(event.habbo);
        WiredRoomInteractions.leave(event.habbo);
        var player = event.habbo.getHabboInfo();
        swimming.remove(player.getId());
        Room room = player.getCurrentRoom();
        WiredMovement.thaw(room,event.habbo.getRoomUnit());
        if (event.reason == UserExitRoomEvent.UserExitRoomReason.DOOR && WiredBridgeEditor.supports(room)) {
            WiredHandler.handleCustomTrigger(WiredRoomTrigger.Leave.class, event.habbo.getRoomUnit(), room,
                new Object[]{player.getUsername()});
        }
    }
    @EventHandler public void onRoomLoaded(RoomLoadedEvent event) {
        Room room = event.room;
        if (!WiredBridgeEditor.supports(room)) return;
        var triggers = room.getRoomSpecialTypes().getTriggers(WiredTriggerType.CUSTOM);
        if (triggers == null) return;
        for (var trigger : triggers) if (trigger instanceof WiredItemStateTrigger stateTrigger) stateTrigger.prime(room);
        WiredRoomTrigger.Initialize.fire(room,triggers);
        for (var trigger : triggers) if (trigger instanceof WiredRoomTrigger.ShortRepeat timer) timer.arm(room);
    }

    @EventHandler public void onGuildAccept(com.eu.habbo.plugin.events.guilds.GuildAcceptedMembershipEvent event) {
        if (!event.isCancelled()) WiredRoomInteractions.observe(event.guild,event.user,true);
    }

    @EventHandler public void onGuildRemove(com.eu.habbo.plugin.events.guilds.GuildRemovedMemberEvent event) {
        if (!event.isCancelled()) WiredRoomInteractions.observe(event.guild,event.guildMember,false);
    }
    @EventHandler public void onOutgoingPacket(OutgoingPacketEvent event) {
        if (event.isCancelled() || event.habbo==null || state==null) return;
        if (event.getComposer() instanceof ItemStateComposer update) {
            WiredItemStateTrigger.onItemUpdate(event.habbo.getHabboInfo().getCurrentRoom(),update.getItem());
            return;
        }
        if (event.getComposer() instanceof RoomUserStatusComposer status && status.getRoomUnits()!=null
                && status.getRoomUnits().contains(event.habbo.getRoomUnit())) {
            WiredAvatarActions.observePosture(event.habbo.getHabboInfo().getCurrentRoom(),event.habbo.getRoomUnit());
            return;
        }
        int uid=event.habbo.getHabboInfo().getId();
        if (event.getComposer() instanceof RoomUserEffectComposer effect &&
            effect.getRoomUnit() == event.habbo.getRoomUnit()) {
            var unit = effect.getRoomUnit();
            // The native one-argument composer stores -1 and reads the unit's effect when encoding.
            final int effectId = effect.getEffectId() == -1 ? unit.getEffectId() : effect.getEffectId();
            if (SWIM_EFFECTS.contains(effectId)) {
                Habbo player = event.habbo;
                Emulator.getThreading().run(() -> {
                    if (player.getRoomUnit() != unit || unit.getEffectId() != effectId) return;
                    var position = unit.getCurrentLocation();
                    Room room = player.getHabboInfo().getCurrentRoom();
                    if (room == null || position == null) return;
                    var surface = room.getTopItemAt(position.x, position.y);
                    if (surface instanceof InteractionWater && !Integer.valueOf(effectId).equals(swimming.put(uid,effectId))) {
                        progress(player, "swim");
                    }
                }, 125);
            } else {
                swimming.remove(uid);
            }
        } else if (event.getComposer() instanceof UserDataComposer data && data.getHabbo() == event.habbo) {
            observeRespect(event.habbo);
        } else if (event.getComposer() instanceof RoomInviteComposer invite) {
            int sender=invite.getUserId();
            long now=System.currentTimeMillis();
            Long prior=inviteTimes.put(sender,now);
            if (prior==null || now-prior>=500) {
                Habbo player=Emulator.getGameEnvironment().getHabboManager().getHabbo(sender);
                Emulator.getThreading().run(()->progress(player,"send_messenger_invite"));
            }
        } else if (event.getComposer() instanceof LoveLockFurniFinishedComposer finished) {
            var lock=finished.getLoveLock();
            if (lock.userOneId==uid || lock.userTwoId==uid) {
                int id=lock.getId();
                Emulator.getThreading().run(()->progressOnce(uid,"friend_furni_locked",id));
            }
        } else if (event.getComposer() instanceof PetLevelUpComposer achieved) {
            var pet=achieved.getPet();
            if (pet.getUserId()==uid) {
                long source=((long)pet.getId()<<16)|pet.getLevel();
                Emulator.getThreading().run(()->progressOnce(uid,"pet_level",source));
            }
        }
    }
    @EventHandler public void onPlace(FurniturePlacedEvent event) {
        if (!event.isCancelled()) progress(event.habbo, "place_item");
    }
    @EventHandler public void onMove(FurnitureMovedEvent event) {
        if (!event.isCancelled()) progress(event.habbo, "move_item");
    }
    @EventHandler public void onRotate(FurnitureRotatedEvent event) {
        if (!event.isCancelled()) progress(event.habbo, "rotate_item");
    }
    @EventHandler public void onUse(FurnitureToggleEvent event) {
        if (event.isCancelled()) return;
        progress(event.habbo, "switch_item_state");
        if (event.habbo==null || event.habbo.getRoomUnit()==null) return;
        int before=event.habbo.getRoomUnit().getHandItem();
        Emulator.getThreading().run(()->{
            if (event.habbo.getRoomUnit()==null) return;
            int after=event.habbo.getRoomUnit().getHandItem();
            if (after>0 && after!=before) progress(event.habbo,"find_hand_item");
        },150);
    }
    @EventHandler public void onLook(UserSavedLookEvent event) {
        if (!event.isCancelled()) progress(event.habbo, "change_figure");
    }
    @EventHandler public void onMotto(UserSavedMottoEvent event) {
        if (!event.isCancelled()) progress(event.habbo, "change_motto");
    }
    @EventHandler public void onRespect(UserRespectedEvent event) {
        if (event.isCancelled() || event.from == null) return;
        Habbo sender = event.from;
        int before = sender.getHabboStats().respectPointsToGive;
        Emulator.getThreading().run(() -> {
            if (!event.isCancelled() && sender.getHabboStats().respectPointsToGive < before) {
                progress(sender, "give_respect");
                observeRespect(sender);
                WiredAvatarActions.publish(sender.getHabboInfo().getCurrentRoom(),sender.getRoomUnit(),12,-1);
            }
        }, 120);
    }
    @EventHandler public void onPetFeeding(UserAchievementProgressEvent event) {
        if (event.isCancelled() || event.progressed <= 0) return;
        switch (event.achievement.name) {
            case "PetFeeding", "GnomeFeeding", "LeprechaunFeeding" -> progress(event.habbo, "pet_eat");
        }
    }
    @EventHandler public void onPurchase(UserCatalogFurnitureBoughtEvent event) {
        if (!event.isCancelled() && !event.furniture.isEmpty()) progress(event.habbo, "buy_from_catalogue");
    }
    @EventHandler public void onPicture(UserPublishPictureEvent event) {
        if (!event.isCancelled()) progress(event.habbo, "publish_picture");
    }
    @EventHandler public void onFriendRequest(UserRequestFriendshipEvent event) {
        if (!event.isCancelled()) progress(event.habbo, "request_friend");
    }
    @EventHandler public void onPrivateMessage(UserFriendChatEvent event) {
        if (event.isCancelled()) return;
        var icon = PRIVATE_ICON.matcher(event.message);
        if (!icon.matches()) {
            progress(event.habbo, "send_messenger_message");
            return;
        }
        if (!featureAccepts("Hitty Emoticons", "use_icon")) {
            event.setCancelled(true);
            return;
        }
        var recipient = Emulator.getGameServer().getGameClientManager().getHabbo(event.friend.getId());
        VoltState bridge = state;
        if (bridge == null || recipient == null || recipient.getHabboStats().userIgnored(event.habbo.getHabboInfo().getId())) {
            event.setCancelled(true);
            return;
        }
        try {
            bridge.usePrivateIcon(event.habbo, Integer.parseInt(icon.group(1)));
        } catch (IllegalArgumentException rejected) {
            event.setCancelled(true);
        } catch (SQLException failure) {
            event.setCancelled(true);
            Emulator.getLogging().logErrorLine("[HittyVolt] " + failure.getMessage());
        }
    }
    @EventHandler public void onRelationship(UserRelationShipEvent event) {
        if (!event.isCancelled() && event.relationShip>0) progress(event.habbo, "set_relationship_status");
    }
    @EventHandler public void onCreateRoom(NavigatorRoomCreatedEvent event) {
        if (!event.isCancelled()) progress(event.habbo, "create_room");
    }
    @EventHandler public void onDance(UserIdleEvent event) {
        if (event.isCancelled()||event.habbo.getRoomUnit()==null) return;
        if (event.reason==UserIdleEvent.IdleReason.DANCE) {
            if (event.habbo.getRoomUnit().getDanceType()!=DanceType.NONE) progress(event.habbo,"dance");
            return;
        }
        var player=event.habbo;
        boolean after=event.idle;
        var unit=player.getRoomUnit();
        if (unit.isIdle()!=after) Emulator.getThreading().run(()->{
            if (!event.isCancelled()&&unit==player.getRoomUnit()&&unit.isIdle()==after)
                WiredAvatarActions.publish(player.getHabboInfo().getCurrentRoom(),unit,after?5:4,-1);
        },100);
    }

    @EventHandler public void onSign(UserSignEvent event) {
        if (!event.isCancelled()) Emulator.getThreading().run(()->{
            if (!event.isCancelled()) WiredAvatarActions.publish(event.habbo.getHabboInfo().getCurrentRoom(),event.habbo.getRoomUnit(),9,event.sign);
        },100);
    }

    private void roomDance(MessageHandler handler) {
        Habbo player=handler.client.getHabbo();
        if (player==null||player.getRoomUnit()==null||handler.isCancelled) return;
        var unit=player.getRoomUnit();
        DanceType before=unit.getDanceType();
        Emulator.getThreading().run(()->{
            DanceType after=unit.getDanceType();
            if (!handler.isCancelled&&unit==player.getRoomUnit()&&after!=null&&after!=DanceType.NONE&&after!=before)
                WiredAvatarActions.publish(player.getHabboInfo().getCurrentRoom(),unit,10,after.getType());
        },100);
    }

    private void roomAction(MessageHandler handler) {
        Habbo player=handler.client.getHabbo();
        if (handler.isCancelled || player==null || player.getHabboInfo().getCurrentRoom()==null ||
            player.getRoomUnit()==null || player.getRoomUnit().getCacheable().get("control")!=null) return;
        var payload=handler.packet.getBuffer();
        if (payload.readableBytes()<Integer.BYTES) return;
        var expression=RoomUserAction.fromValue(payload.getInt(payload.readerIndex()));
        if (expression==null) return;
        int type=switch (expression) { case WAVE->1; case BLOW_KISS->2; case LAUGH->3; case THUMB_UP->11; default->0; };
        if (type>0) Emulator.getThreading().run(()->{
            if (handler.isCancelled) return;
            if (type==1) progress(player,"wave");
            WiredAvatarActions.publish(player.getHabboInfo().getCurrentRoom(),player.getRoomUnit(),type,-1);
        },150);
    }

    private void wearBadge(MessageHandler handler) {
        Habbo player=handler.client.getHabbo();
        if (handler.isCancelled || player==null) return;
        Set<String> before=equippedBadges(player);
        Emulator.getThreading().run(()->{
            if (!handler.isCancelled && equippedBadges(player).stream().anyMatch(badge -> !before.contains(badge)))
                progress(player,"wear_badge");
        },150);
    }

    private Set<String> equippedBadges(Habbo player) {
        return player.getInventory().getBadgesComponent().getWearingBadges().stream()
            .map(HabboBadge::getCode).collect(Collectors.toSet());
    }

    private void followFriend(MessageHandler handler) {
        Habbo player=handler.client.getHabbo();
        var data=handler.packet.getBuffer();
        if (handler.isCancelled || player==null || data.readableBytes()<Integer.BYTES) return;
        int target=data.getInt(data.readerIndex());
        if (player.getMessenger().getFriend(target)==null) return;
        Habbo friend=Emulator.getGameEnvironment().getHabboManager().getHabbo(target);
        if (friend==null) return;
        Room destination=friend.getHabboInfo().getCurrentRoom();
        if (destination==null || destination==player.getHabboInfo().getCurrentRoom()) return;
        int uid=player.getHabboInfo().getId();
        FollowIntent intent=new FollowIntent(destination.getId(),System.currentTimeMillis()+15000);
        followIntents.put(uid,intent);
        Emulator.getThreading().run(()->followIntents.remove(uid,intent),15000);
    }

    private void respectPet(MessageHandler handler) {
        Habbo player=handler.client.getHabbo();
        var data=handler.packet.getBuffer();
        if (handler.isCancelled || player==null || data.readableBytes()<Integer.BYTES) return;
        Room room=player.getHabboInfo().getCurrentRoom();
        if (room==null) return;
        var pet=room.getPet(data.getInt(data.readerIndex()));
        if (pet==null) return;
        int before=pet.getRespect(), allowance=player.getHabboStats().petRespectPointsToGive;
        Emulator.getThreading().run(()->{
            if (!handler.isCancelled && pet.getRespect()>before && player.getHabboStats().petRespectPointsToGive<allowance)
                progress(player,"pet_respect");
        },350);
    }

    static void progress(Habbo habbo, String action) {
        VoltState bridge = state;
        if (bridge == null || habbo == null || !featureAccepts("Hitty Reward Track", "tracks")) return;
        try {
            bridge.progress(habbo.getHabboInfo().getId(), action);
        } catch (SQLException failure) {
            Emulator.getLogging().logErrorLine("[HittyVolt] " + failure.getMessage());
        }
    }

    private static void observeRespect(Habbo habbo) {
        VoltState bridge = state;
        if (bridge == null) return;
        synchronized (habbo.getHabboStats()) {
            try {
                bridge.observeRespectAllowance(habbo.getHabboInfo().getId(), habbo.getHabboStats().respectPointsToGive);
            } catch (SQLException failure) {
                Emulator.getLogging().logErrorLine("[HittyVolt] " + failure.getMessage());
            }
        }
    }

    private static void progressOnce(int user,String action,long source) {
        VoltState bridge=state;
        if (bridge==null || !featureAccepts("Hitty Reward Track", "tracks")) return;
        try { bridge.progressOnce(user,action,source); }
        catch (SQLException failure) { Emulator.getLogging().logErrorLine("[HittyVolt] " + failure.getMessage()); }
    }
}
