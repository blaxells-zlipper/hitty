package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomManager;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.plugin.EventHandler;
import com.eu.habbo.plugin.EventListener;
import com.eu.habbo.plugin.HabboPlugin;
import com.eu.habbo.plugin.events.users.UserTakeStepEvent;
import com.eu.habbo.plugin.events.users.UserEnterRoomEvent;
import com.eu.habbo.plugin.events.users.UserDisconnectEvent;
import com.eu.habbo.plugin.events.users.UserSavedLookEvent;
import com.eu.habbo.plugin.events.users.UserExitRoomEvent;
import com.eu.habbo.plugin.events.users.UserTalkEvent;
import com.eu.habbo.messages.ICallable;
import com.eu.habbo.messages.incoming.Incoming;
import com.eu.habbo.plugin.events.emulator.EmulatorLoadedEvent;
import com.eu.habbo.plugin.events.emulator.OutgoingPacketEvent;
import com.eu.habbo.plugin.events.furniture.wired.WiredStackTriggeredEvent;
import com.hitty.nativeworld.WorldCombatGuard;
import com.hitty.nativeworld.WorldWalkIntent;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import java.nio.file.Path;
import java.util.concurrent.TimeUnit;

/** Connects ordinary Nitro rooms as adjacent outdoor world chunks. */
public final class WorldChunksPlugin extends HabboPlugin implements EventListener {
    private static final Map<Integer, Long> lastTransit = new ConcurrentHashMap<>();
    private final ICallable placement = WorldHomes::place;
    private final ICallable houseUse = handler -> {WorldFurniture.protect(handler);WorldHomes.use(handler);};
    private final ICallable furnitureUse = WorldFurniture::protect;
    private final ICallable pokemonUse = WorldPokemon::protect;
    private static final int[] furniturePackets={Incoming.ToggleWallItemEvent,Incoming.UseRandomStateItemEvent,
        Incoming.TriggerDiceEvent,Incoming.CloseDiceEvent,Incoming.TriggerOneWayGateEvent,
        Incoming.MoodLightTurnOnEvent,Incoming.MoodLightSaveSettingsEvent};
    private final ICallable plotMove = handler -> WorldHomes.protectPlot(handler,false);
    private final ICallable plotPickup = handler -> WorldHomes.protectPlot(handler,true);
    private final ICallable nativeRide = handler -> {Habbo u=handler.client.getHabbo();if(u.getHabboInfo().getRiding()!=null)WorldRpg.nativeDismount(u);};
    private final ICallable combatExit = handler -> {if(WorldCombatGuard.blocked(handler.client.getHabbo(),-1))handler.isCancelled=true;};
    private final ICallable admission = handler -> {
        int offset=handler.packet.getBuffer().readerIndex();
        try {
            int room=handler.packet.readInt();
            if(WorldCombatGuard.blocked(handler.client.getHabbo(),room)){handler.isCancelled=true;return;}
            WorldStream.prepareEntry(handler.client.getHabbo(),room);
            boolean world;
            try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){world=WorldAdmission.isWorld(c,room);}
            if(world && !WorldAdmission.enter(handler.client.getHabbo(),room)) {
                handler.isCancelled=true;
                handler.client.getHabbo().alertWithUrl("Entra al mundo desde la web para conservar tu puesto en la cola.","https://hitty.fun/world");
            }
        } catch(Exception e) { handler.isCancelled=true; }
        finally {handler.packet.getBuffer().readerIndex(offset);}
    };

    @Override public void onEnable() {
        Emulator.getPluginManager().registerEvents(this, this);
        try (Connection c=Emulator.getDatabase().getDataSource().getConnection()) {
            c.createStatement().executeUpdate("DELETE FROM world_nitro_presence");
            c.createStatement().executeUpdate("UPDATE world_enemies SET target_user_id=NULL WHERE target_user_id IS NOT NULL");
        } catch(Exception e) {throw new IllegalStateException("No se pudo iniciar el acceso al mundo",e);}
        Emulator.getLogging().logStart("[HittyWorld] Transiciones entre sectores activadas.");
    }
    @EventHandler public void onLoaded(EmulatorLoadedEvent event) {
        try{WorldStream.init();WorldDungeons.init();WorldFurniture.init();WorldExploration.init();WorldRoaming.init();WorldRpg.init();WorldPokemon.init();}catch(Exception e){throw new IllegalStateException(e);}
        try{WorldRoomBuilder.init();}catch(Exception e){Emulator.getLogging().logErrorLine("[HittyBuilder] No se pudo iniciar el constructor: "+e.getClass().getSimpleName());}
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.HorseRideEvent,nativeRide);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.PetPlaceEvent,pokemonUse);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.PetPickupEvent,pokemonUse);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.MovePetEvent,pokemonUse);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.RoomPlaceItemEvent,placement);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.ToggleFloorItemEvent,houseUse);
        for(int packet:furniturePackets)Emulator.getGameServer().getPacketManager().registerCallable(packet,furnitureUse);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.RotateMoveItemEvent,plotMove);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.RoomPickupItemEvent,plotPickup);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.RequestRoomLoadEvent,admission);
        Emulator.getGameServer().getPacketManager().registerCallable(Incoming.HotelViewEvent,combatExit);
        Emulator.getLogging().logStart("[HittyWorld] Inventario, casas y cola conectados al protocolo nativo.");
        Emulator.getLogging().logStart("[HittyWorld] Uso de furnis bloqueado en exteriores para todos los rangos.");
    }

    @EventHandler public void onBuilderStack(WiredStackTriggeredEvent event) {WorldBuilderWired.onStack(event);}
    @EventHandler public void onPokemonCommand(UserTalkEvent event) {WorldPokemon.chat(event);}
    @Override public void onDisable() {
        lastTransit.clear();
        WorldDungeons.stop();
        WorldRpg.stop();
        WorldPokemon.stop();
        WorldRoomBuilder.stop();
        WorldBuilderWired.stop();
        WorldWalkIntent.stop();
        if(Emulator.getGameServer()==null)return;
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.RoomPlaceItemEvent,placement);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.ToggleFloorItemEvent,houseUse);
        for(int packet:furniturePackets)Emulator.getGameServer().getPacketManager().unregisterCallables(packet,furnitureUse);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.RotateMoveItemEvent,plotMove);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.RoomPickupItemEvent,plotPickup);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.RequestRoomLoadEvent,admission);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.HotelViewEvent,combatExit);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.HorseRideEvent,nativeRide);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.PetPlaceEvent,pokemonUse);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.PetPickupEvent,pokemonUse);
        Emulator.getGameServer().getPacketManager().unregisterCallables(Incoming.MovePetEvent,pokemonUse);
    }
    @Override public boolean hasPermission(Habbo habbo, String permission) { return false; }

    @EventHandler public static void onSaveLook(UserSavedLookEvent event) {
        if(WorldEquipment.locked(event.habbo.getHabboInfo().getId()))event.setCancelled(true);
    }

    @EventHandler public static void onEnter(UserEnterRoomEvent event) {
        WorldWalkIntent.forget(event.habbo);
        try {
            if(!WorldAdmission.enter(event.habbo,event.room.getId())) {
                event.setCancelled(true);
                // This Arcturus build only honors a cancelled entry after the
                // previous room has been left. This also covers friend follows.
                Room prior=event.habbo.getHabboInfo().getCurrentRoom();
                if(prior!=null)Emulator.getGameEnvironment().getRoomManager().leaveRoom(event.habbo,prior);
                event.habbo.alertWithUrl("El mundo está lleno o tu reserva ha vencido. Vuelve a la cola.","https://hitty.fun/world");
            } else {
                WorldStream.enter(event.habbo,event.room);
                if(WorldStream.worlds.contains(event.room.getId()))WorldRoaming.entered(event.room);
                event.habbo.getRoomUnit().setFastWalk(false);
                WorldExploration.entered(event.habbo,event.room);
                WorldRpg.entered(event.habbo,event.room);
                boolean outdoor=false, world=false;
                try(Connection c=Emulator.getDatabase().getDataSource().getConnection()) {
                    world=WorldAdmission.isWorld(c,event.room.getId());
                    outdoor=WorldStream.worlds.contains(event.room.getId());
                    try(PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_nitro_chunks WHERE room_id=?")) {
                        q.setInt(1,event.room.getId());try(ResultSet r=q.executeQuery()){outdoor=outdoor||r.next();}
                    }
                }
                if(outdoor)WorldFurniture.chunks.add(event.room.getId());
                if(world)finishEntry(event.habbo,event.room.getId(),outdoor,180);
                try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT x,y FROM world_nitro_arrivals WHERE user_id=? AND room_id=?")) {
                    q.setInt(1,event.habbo.getHabboInfo().getId());q.setInt(2,event.room.getId());
                    try(ResultSet r=q.executeQuery()) {
                        if(r.next()) {
                            short x=r.getShort(1),y=r.getShort(2);
                            try(PreparedStatement d=c.prepareStatement("DELETE FROM world_nitro_arrivals WHERE user_id=?")){d.setInt(1,event.habbo.getHabboInfo().getId());d.executeUpdate();}
                            Emulator.getThreading().run(()->{
                                Room current=event.habbo.getHabboInfo().getCurrentRoom();
                                  if(current==null||current.getId()==event.room.getId())finishArrival(event.habbo,event.room,x,y,450);
                            },1200);
                        }
                    }
                }
            }
        } catch(Exception e){event.setCancelled(true);Emulator.getLogging().logErrorLine("[HittyWorld] Acceso: "+e.getMessage());}
    }
    private static void finishArrival(Habbo user,Room room,short x,short y,int attempts) {
        if(!user.isOnline())return;
        Room current=user.getHabboInfo().getCurrentRoom();
        if(current!=null&&current!=room)return;
        if(current==null||!user.getRoomUnit().isInRoom()||!room.isLoaded()) {
            if(attempts>0)Emulator.getThreading().run(()->finishArrival(user,room,x,y,attempts-1),200);
            return;
        }
        // A native room entrance leaves a walking path. Clear it before teleporting,
        // otherwise the next room cycle sends the avatar back to the entrance.
        user.getRoomUnit().stopWalking();
        room.teleportHabboToLocation(user,x,y);
        user.getRoomUnit().isTeleporting=false;
        WorldStream.finishArrival(user);
        WorldStream.step(user,room,x,y);
        WorldExploration.arrived(user,room,x,y);
    }
    private static void finishEntry(Habbo user,int roomId,boolean outdoor,int attempts) {
        Emulator.getThreading().run(()->{
            Room current=user.getHabboInfo().getCurrentRoom();
            if(current!=null&&current.getId()==roomId&&user.getRoomUnit().isInRoom()) {
                // Arcturus treats a custom entrance tile as a teleporter. World
                // crossings have no teleporter item to clear this native flag.
                user.getRoomUnit().isTeleporting=false;
                user.getRoomUnit().setCanLeaveRoomByDoor(!outdoor);
                user.getRoomUnit().setFastWalk(false);
            } else if(user.isOnline()&&attempts>0)finishEntry(user,roomId,outdoor,attempts-1);
        },500);
    }
    @EventHandler public static void onDisconnect(UserDisconnectEvent event) {
        WorldWalkIntent.forget(event.habbo);
        WorldRpg.disconnect(event.habbo);
        WorldExploration.disconnect(event.habbo);
        WorldCombatGuard.disconnect(event.habbo);
        WorldStream.disconnect(event.habbo);
        lastTransit.remove(event.habbo.getHabboInfo().getId());
        try{WorldAdmission.release(event.habbo.getHabboInfo().getId());}catch(Exception ignored){}
    }
    @EventHandler public static void onExit(UserExitRoomEvent event) {
        WorldWalkIntent.forget(event.habbo);
        WorldExploration.exit(event.habbo);
        WorldRpg.exit(event.habbo);
        if(event.reason==UserExitRoomEvent.UserExitRoomReason.DOOR&&!WorldDungeons.exit(event.habbo)) WorldHomes.exit(event.habbo);
    }
    @EventHandler public static void onOutgoing(OutgoingPacketEvent event){WorldStream.outgoing(event);}

    @EventHandler
    public static void onStep(UserTakeStepEvent event) {
        if (event == null || event.habbo == null || event.toLocation == null) return;
        Habbo habbo = event.habbo;
        Room current = habbo.getHabboInfo().getCurrentRoom();
        if (current == null) return;
        WorldExploration.step(habbo,current,event.toLocation.x,event.toLocation.y);
        int x = event.toLocation.x, y = event.toLocation.y;
        if(WorldStream.step(habbo,current,x,y))return;
        if(WorldDungeons.rooms.containsKey(current.getId()))return;
        int dx = 0, dy = 0, entryX = x, entryY = y;
        if (x <= 1) { dx = -1; entryX = 46; }
        else if (x >= 46) { dx = 1; entryX = 1; }
        else if (y <= 1) { dy = -1; entryY = 46; }
        else if (y >= 46) { dy = 1; entryY = 1; }
        else return;
        int userId = habbo.getHabboInfo().getId();
        long now = System.currentTimeMillis();
        Long prior = lastTransit.get(userId);
        if (prior != null && now - prior < 2200) return;
        lastTransit.put(userId, now);
        final int sourceId = current.getId(), deltaX = dx, deltaY = dy;
        final int targetX = entryX, targetY = entryY;
        Emulator.getThreading().run(() -> transition(habbo, sourceId, deltaX, deltaY, targetX, targetY), 100);
    }

    private static void transition(Habbo habbo, int sourceId, int dx, int dy, int x, int y) {
        try {
            Room current = habbo.getHabboInfo().getCurrentRoom();
            if (current == null || current.getId() != sourceId) return;
            int targetId;
            int cx = 0, cy = 0;
            String seed = null;
            try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
                 PreparedStatement query = connection.prepareStatement(
                     "SELECT target.room_id, source.cx + ? AS cx, source.cy + ? AS cy, source.seed FROM world_nitro_chunks source " +
                     "LEFT JOIN world_nitro_chunks target ON target.cx = source.cx + ? AND target.cy = source.cy + ? AND target.seed = source.seed " +
                     "WHERE source.room_id = ? LIMIT 1")) {
                // A missing neighbor is generated once and persisted before entry.
                query.setInt(1, dx); query.setInt(2, dy); query.setInt(3, dx); query.setInt(4, dy); query.setInt(5, sourceId);
                try (ResultSet result = query.executeQuery()) {
                    if (!result.next()) return;
                    targetId = result.getInt(1);
                    cx = result.getInt(2); cy = result.getInt(3); seed = result.getString(4);
                }
            }
            if (targetId == 0) targetId = generateChunk(cx, cy, seed);
            if (targetId == 0) return;
            RoomManager rooms = Emulator.getGameEnvironment().getRoomManager();
            Room targetRoom = rooms.loadRoom(targetId);
            if (targetRoom == null) return;
            targetRoom.loadData();
            RoomTile tile = targetRoom.getLayout().getTile((short)x, (short)y);
            rooms.enterRoom(habbo, targetId, "", false, tile);
        } catch (Exception exception) {
            Emulator.getLogging().logErrorLine("[HittyWorld] Error de transición: " + exception.getMessage());
        }
    }

    private static synchronized int generateChunk(int x, int y, String seed) throws Exception {
        Path generator = Path.of("..", "..", "tools", "generate-nitro-world.php").toAbsolutePath().normalize();
        ProcessBuilder builder = new ProcessBuilder("php", generator.toString());
        builder.environment().put("HITTY_WORLD_CHUNK_X", Integer.toString(x));
        builder.environment().put("HITTY_WORLD_CHUNK_Y", Integer.toString(y));
        builder.environment().put("HITTY_WORLD_SEED", seed);
        builder.redirectErrorStream(true);
        Process process = builder.start();
        if (!process.waitFor(30, TimeUnit.SECONDS)) { process.destroyForcibly(); throw new IllegalStateException("Tiempo de generación agotado"); }
        if (process.exitValue() != 0) throw new IllegalStateException(new String(process.getInputStream().readAllBytes()));
        Emulator.getGameEnvironment().getRoomManager().loadRoomModels();
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement query = connection.prepareStatement("SELECT room_id FROM world_nitro_chunks WHERE cx=? AND cy=? AND seed=?")) {
            query.setInt(1,x); query.setInt(2,y); query.setString(3,seed);
            try(ResultSet result=query.executeQuery()) { return result.next()?result.getInt(1):0; }
        }
    }
}
