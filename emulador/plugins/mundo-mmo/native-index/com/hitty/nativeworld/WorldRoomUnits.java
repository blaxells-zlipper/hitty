package com.hitty.nativeworld;

import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.pets.Pet;
import com.eu.habbo.habbohotel.bots.Bot;
import gnu.trove.map.TIntObjectMap;
import gnu.trove.map.hash.TIntObjectHashMap;

/** A room tick iterates a stable membership while loaders add native units. */
public final class WorldRoomUnits {
    private record Snapshot(Room room,TIntObjectMap<Pet> pets,TIntObjectMap<Bot> bots){}
    private static final ThreadLocal<Snapshot> current=new ThreadLocal<>();
    public static void begin(Room room){
        if(!WorldTileIndex.handles(room))return;
        synchronized(room.roomUnitLock){current.set(new Snapshot(room,new TIntObjectHashMap<>(room.getCurrentPets()),new TIntObjectHashMap<>(room.getCurrentBots())));}
    }
    public static TIntObjectMap<Pet> pets(Room room){Snapshot s=current.get();return s!=null&&s.room==room?s.pets:room.getCurrentPets();}
    public static TIntObjectMap<Bot> bots(Room room){Snapshot s=current.get();return s!=null&&s.room==room?s.bots:room.getCurrentBots();}
    public static void end(){current.remove();}
    public static Pet removePet(Room room,int id){synchronized(room.roomUnitLock){return room.getCurrentPets().remove(id);}}
    public static TIntObjectMap<Pet> copyPets(Room room){synchronized(room.roomUnitLock){return new TIntObjectHashMap<>(room.getCurrentPets());}}
    public static TIntObjectMap<Bot> copyBots(Room room){synchronized(room.roomUnitLock){return new TIntObjectHashMap<>(room.getCurrentBots());}}
}
