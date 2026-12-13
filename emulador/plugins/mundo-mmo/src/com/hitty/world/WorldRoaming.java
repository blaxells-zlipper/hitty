package com.hitty.world;

import com.hitty.nativeworld.WorldRoomUnits;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.*;
import com.eu.habbo.habbohotel.bots.Bot;
import com.eu.habbo.habbohotel.pets.*;
import java.sql.*;
import java.util.*;
import java.util.concurrent.ConcurrentHashMap;

/** Nearby, short native paths. Never replace Habbo movement or animation. */
final class WorldRoaming {
    record Habitat(int room,int x,int y,boolean walk){}
    private static final Map<Integer,Habitat> bots=new ConcurrentHashMap<>(),pets=new ConcurrentHashMap<>();
    private static final Map<RoomUnit,Long> resting=new ConcurrentHashMap<>(),started=new ConcurrentHashMap<>();
    private static final Map<RoomUnit,Integer> lastCell=new ConcurrentHashMap<>();
    private static final Map<RoomUnit,Long> lastProgress=new ConcurrentHashMap<>();
    static void init()throws SQLException {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();Statement s=c.createStatement()){
            try(ResultSet r=s.executeQuery("SELECT b.id,n.room_id,b.x,b.y,n.role FROM world_npcs n JOIN bots b ON b.id=n.bot_id")){while(r.next())bots.put(r.getInt(1),new Habitat(r.getInt(2),r.getInt(3),r.getInt(4),r.getString(5).equals("wanderer")));}
            try(ResultSet r=s.executeQuery("SELECT pet_id,room_id,home_x,home_y FROM world_wildlife")){while(r.next())pets.put(r.getInt(1),new Habitat(r.getInt(2),r.getInt(3),r.getInt(4),true));}
        }
        tick();
    }
    static void bind(Bot bot){if(bots.containsKey(bot.getId())){bot.getRoomUnit().setWalkTimeOut(Emulator.getIntUnixTimestamp()+3600);bot.getRoomUnit().setFastWalk(false);}}
    static void registerBot(Bot b,Room r,boolean walk){bots.putIfAbsent(b.getId(),new Habitat(r.getId(),b.getRoomUnit().getX(),b.getRoomUnit().getY(),walk));bind(b);}
    static void registerPet(Pet p,Room r,int x,int y){pets.putIfAbsent(p.getId(),new Habitat(r.getId(),x,y,true));p.setTask(PetTasks.NONE);p.getRoomUnit().setWalkTimeOut(Emulator.getIntUnixTimestamp()+3600);}
    static void entered(Room room){
        for(Bot b:WorldRoomUnits.copyBots(room).valueCollection())bind(b);
        for(Pet p:WorldRoomUnits.copyPets(room).valueCollection())if(pets.containsKey(p.getId())){p.setTask(PetTasks.NONE);p.getRoomUnit().setWalkTimeOut(Emulator.getIntUnixTimestamp()+3600);}
    }
    private static void tick(){
        try{
            for(Integer id:WorldStream.worlds){Room room=Emulator.getGameEnvironment().getRoomManager().getRoom(id);if(room==null||!room.isLoaded())continue;
                for(Bot b:new ArrayList<>(WorldRoomUnits.copyBots(room).valueCollection())){Habitat h=bots.get(b.getId());if(h!=null)roam(room,b.getRoomUnit(),h);}
                for(Pet p:new ArrayList<>(WorldRoomUnits.copyPets(room).valueCollection())){Habitat h=pets.get(p.getId());if(h!=null){p.setTask(PetTasks.NONE);p.setEnergy(100);p.setLevelHunger(0);p.setLevelThirst(0);roam(room,p.getRoomUnit(),h);}}
                // Standing players also see inhabitants enter and leave their window.
                WorldStream.refreshPresence(room);
            }
            resting.keySet().removeIf(u->!u.isInRoom());started.keySet().removeIf(u->!u.isInRoom());lastCell.keySet().removeIf(u->!u.isInRoom());lastProgress.keySet().removeIf(u->!u.isInRoom());
        }catch(Exception e){Emulator.getLogging().logErrorLine("[HittyRoaming] "+e);}
        finally{Emulator.getThreading().run(WorldRoaming::tick,1000);}
    }
    private static void roam(Room room,RoomUnit unit,Habitat habitat){
        unit.setWalkTimeOut(Emulator.getIntUnixTimestamp()+3600);
        if(!habitat.walk)return;
        boolean nearby=WorldStream.visibleToViewer(room,unit.getX(),unit.getY());
        if(!nearby){unit.stopWalking();started.remove(unit);return;}
        long now=System.currentTimeMillis();unit.setCanWalk(true);
        int cell=(unit.getX()<<16)|(unit.getY()&65535);Integer previous=lastCell.put(unit,cell);
        if(previous==null||previous!=cell)lastProgress.put(unit,now);
        if(unit.isWalking()){
            if(now-lastProgress.getOrDefault(unit,now)>3500){unit.stopWalking();started.remove(unit);resting.put(unit,now+300);}
            return;
        }
        started.remove(unit);if(now<resting.getOrDefault(unit,0L))return;
        Random rng=Emulator.getRandom();
        // A short connected path stays inside the original habitat, across local obstacles.
        for(int attempt=0;attempt<8;attempt++){
            int x=unit.getX()+rng.nextInt(9)-4,y=unit.getY()+rng.nextInt(9)-4;
            if(Math.abs(x-habitat.x)>12||Math.abs(y-habitat.y)>12||(x==unit.getX()&&y==unit.getY())||biome(x,y)!=biome(habitat.x,habitat.y))continue;
            RoomTile tile=room.getLayout().getTile((short)x,(short)y);if(tile==null||!tile.isWalkable()||tile.hasUnits())continue;
            unit.setGoalLocation(tile); // Native setGoalLocation already runs findPath.
            if(unit.getPath()!=null&&!unit.getPath().isEmpty()){started.put(unit,now);lastProgress.put(unit,now);resting.put(unit,now+700+rng.nextInt(700));return;}
        }
        resting.put(unit,now+2000);
    }
    private static int biome(int x,int y){return WorldGeometry.biome(x,y);}
}
