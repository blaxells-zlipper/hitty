package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.*;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.pets.*;
import com.eu.habbo.threading.runnables.RoomUnitRidePet;
import com.hitty.nativeworld.WorldRpgRuntime;
import java.sql.*;
import java.util.*;
import java.util.concurrent.*;

/** Persistent classes and a single owned native horse per account. */
final class WorldRpg {
    private static final Map<Integer,RideablePet> summoned=new ConcurrentHashMap<>();
    private static final ScheduledExecutorService worker=Executors.newSingleThreadScheduledExecutor(r->{Thread t=new Thread(r,"Hitty classes and companions");t.setDaemon(true);return t;});
    static void init()throws SQLException {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){c.createStatement().executeUpdate("UPDATE world_rpg_identity SET mounted=0");}
        WorldRpgRuntime.start();worker.scheduleWithFixedDelay(WorldRpg::tick,0,500,TimeUnit.MILLISECONDS);
    }
    static boolean chosen(int id)throws SQLException {try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT character_class FROM world_rpg_identity WHERE user_id=?")){q.setInt(1,id);try(ResultSet r=q.executeQuery()){return !r.next()||r.getString(1)!=null;}}}
    static int classEffect(String characterClass){return "mage".equals(characterClass)?26:27;}
    static void entered(Habbo u,Room room){
        if(!mountRoom(room))putAway(u);
        if(!combatRoom(room))clearClassEffect(u,room);
        else try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT character_class FROM world_rpg_identity WHERE user_id=?")){q.setInt(1,u.getHabboInfo().getId());try(ResultSet rows=q.executeQuery()){if(rows.next()&&rows.getString(1)!=null)WorldRpgRuntime.classEffect(u.getRoomUnit(),classEffect(rows.getString(1)));}}catch(Exception e){log(e);}
        Emulator.getThreading().run(()->{if(u.isOnline()&&u.getHabboInfo().getCurrentRoom()==room)tick();},1200);
    }
    private static void clearClassEffect(Habbo u,Room room){if(WorldRpgRuntime.clearClassEffect(u.getRoomUnit())&&room!=null)room.giveEffect(u,0,0);}
    static void exit(Habbo u){putAway(u);}
    static void disconnect(Habbo u){putAway(u);WorldRpgRuntime.forget(u);}
    static boolean mountRoom(Room room){return room!=null&&WorldStream.worlds.contains(room.getId());}
    static boolean combatRoom(Room room){return mountRoom(room)||room!=null&&WorldDungeons.rooms.containsKey(room.getId());}
    private static void putAway(Habbo u){
        Room room=u.getHabboInfo().getCurrentRoom();
        // Serialize against placement using the native room lock, never the tick lock.
        if(room!=null)synchronized(room.roomUnitLock){clearPosition(u);dismiss(u);WorldRpgRuntime.unride(u);}
        else{clearPosition(u);dismiss(u);WorldRpgRuntime.unride(u);}
    }
    static void clearPosition(Connection c,int userId)throws SQLException {try(PreparedStatement q=c.prepareStatement("UPDATE world_rpg_identity SET mount_requested=0,mounted=0,mounted_room=0,mounted_unit=-1,mounted_pet_unit=-1 WHERE user_id=?")){q.setInt(1,userId);q.executeUpdate();}}
    private static void clearPosition(Habbo u){try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){clearPosition(c,u.getHabboInfo().getId());}catch(Exception e){log(e);}}
    static void stop(){worker.shutdownNow();WorldRpgRuntime.stop();}
    static void nativeDismount(Habbo u){if(summoned.containsKey(u.getHabboInfo().getId()))try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("UPDATE world_rpg_identity SET mount_requested=0 WHERE user_id=?")){q.setInt(1,u.getHabboInfo().getId());q.executeUpdate();}catch(Exception e){log(e);}}
    private static synchronized void tick(){
        try(Connection equipment=Emulator.getDatabase().getDataSource().getConnection()){WorldEquipment.tick(equipment);}catch(Exception e){log(e);}
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();Statement s=c.createStatement();ResultSet rows=s.executeQuery("SELECT * FROM world_rpg_identity WHERE character_class IS NOT NULL")){
            while(rows.next()) {
                int id=rows.getInt("user_id");Habbo u=Emulator.getGameEnvironment().getHabboManager().getHabbo(id);if(u==null||!u.isOnline())continue;
                Room r=u.getHabboInfo().getCurrentRoom();if(r==null||!u.getRoomUnit().isInRoom())continue;
                boolean desired=rows.getBoolean("mount_requested");RideablePet own=summoned.get(id);
                if(!combatRoom(r)){
                    clearClassEffect(u,r);
                    if(own!=null||desired||rows.getBoolean("mounted")||rows.getInt("mounted_room")!=0)putAway(u);
                    continue;
                }
                int effect=classEffect(rows.getString("character_class"));
                if(WorldRpgRuntime.effect(u.getRoomUnit(),0)!=effect||u.getRoomUnit().getEffectId()!=effect){WorldRpgRuntime.classEffect(u.getRoomUnit(),effect);r.giveEffect(u,effect,-1);}
                if(!mountRoom(r)){if(own!=null||desired||rows.getBoolean("mounted")||rows.getInt("mounted_room")!=0)putAway(u);continue;}
                if(own!=null&&(own.getRoom()!=r||!desired)){dismiss(u);own=null;}
                if(desired&&own==null&&rows.getInt("horse_pet_id")>0) {
                    try{summon(c,u,r,rows.getInt("horse_pet_id"));}
                    catch(Exception e){log(e);try(PreparedStatement q=c.prepareStatement("UPDATE world_rpg_identity SET mount_requested=0,mounted=0,mount_message='No se pudo sacar tu caballo aquí. Inténtalo de nuevo.' WHERE user_id=?")){q.setInt(1,id);q.executeUpdate();}}
                }
                RideablePet ridden=u.getHabboInfo().getRiding();
                if(ridden!=null){WorldRpgRuntime.ride(u,ridden);}else WorldRpgRuntime.unride(u);
                boolean mounted=ridden!=null;int room=mounted?r.getId():0,unit=mounted?u.getRoomUnit().getId():-1,petUnit=mounted?ridden.getRoomUnit().getId():-1;
                try(PreparedStatement q=c.prepareStatement("UPDATE world_rpg_identity SET mounted=?,mounted_room=?,mounted_unit=?,mounted_pet_unit=? WHERE user_id=? AND (mounted<>? OR mounted_room<>? OR mounted_unit<>? OR mounted_pet_unit<>?)")){q.setInt(1,mounted?1:0);q.setInt(2,room);q.setInt(3,unit);q.setInt(4,petUnit);q.setInt(5,id);q.setInt(6,mounted?1:0);q.setInt(7,room);q.setInt(8,unit);q.setInt(9,petUnit);q.executeUpdate();}
            }
        }catch(Exception e){log(e);}
    }
    private static void summon(Connection c,Habbo u,Room r,int id)throws Exception {
        synchronized(r.roomUnitLock){
            // The row read by tick may predate an exit or room change.
            if(!canSummon(c,u,r))return;
            if(u.getHabboInfo().getRiding()!=null)u.getHabboInfo().dismountPet(true);
            Pet pet=u.getInventory().getPetsComponent().getPet(id);
            if(pet==null){try(PreparedStatement q=c.prepareStatement("SELECT p.*,users.username pet_owner_name FROM users_pets p JOIN users ON users.id=p.user_id WHERE p.id=? AND p.user_id=?")){q.setInt(1,id);q.setInt(2,u.getHabboInfo().getId());try(ResultSet rows=q.executeQuery()){if(!rows.next())throw new IllegalStateException("Caballo no pertenece al usuario");pet=PetManager.loadPet(rows);}}u.getInventory().getPetsComponent().addPet(pet);}
            if(!(pet instanceof RideablePet))throw new IllegalStateException("Mascota no montable");
            RideablePet horse=(RideablePet)pet;horse.hasSaddle(true);horse.setAnyoneCanRide(false);horse.setTask(PetTasks.NONE);
            RoomTile tile=u.getRoomUnit().getCurrentLocation();u.getRoomUnit().stopWalking();
            r.placePet(horse,tile.x,tile.y,tile.getStackHeight(),u.getRoomUnit().getBodyRotation().getValue());
            horse.getRoomUnit().setWalkTimeOut(Emulator.getIntUnixTimestamp()+3600);u.getRoomUnit().setGoalLocation(tile);
            new RoomUnitRidePet(horse,u,tile).run();
            if(u.getHabboInfo().getRiding()!=horse)throw new IllegalStateException("Montura no se enlazó");
            summoned.put(u.getHabboInfo().getId(),horse);WorldRpgRuntime.ride(u,horse);
        }
    }
    static boolean canSummon(Connection c,Habbo u,Room room)throws SQLException {
        if(!mountRoom(room)||!u.isOnline()||u.getHabboInfo().getCurrentRoom()!=room||!u.getRoomUnit().isInRoom())return false;
        try(PreparedStatement q=c.prepareStatement("SELECT mount_requested FROM world_rpg_identity WHERE user_id=?")){
            q.setInt(1,u.getHabboInfo().getId());try(ResultSet rows=q.executeQuery()){return rows.next()&&rows.getBoolean(1);}
        }
    }
    private static void dismiss(Habbo u){RideablePet p=summoned.remove(u.getHabboInfo().getId());if(p==null)return;WorldRpgRuntime.unride(u);Room r=p.getRoom();if(r!=null)synchronized(r.roomUnitLock){if(u.getHabboInfo().getRiding()==p)u.getHabboInfo().dismountPet(true);p.setRider(null);r.removePet(p.getId());p.setRoom(null);p.setTask(PetTasks.NONE);u.getInventory().getPetsComponent().addPet(p);p.run();}}
    private static void log(Exception e){Emulator.getLogging().logErrorLine("[HittyRpg] "+e);}
}
