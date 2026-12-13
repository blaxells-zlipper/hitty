package com.hitty.nativeworld;

import com.eu.habbo.habbohotel.rooms.*;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.pets.RideablePet;
import com.eu.habbo.messages.outgoing.rooms.users.RoomUserStatusComposer;
import java.util.*;
import java.util.concurrent.*;
import gnu.trove.set.hash.THashSet;

/** Enforces class effects and clocks native mounted steps without fast-walk skips. */
public final class WorldRpgRuntime {
    public static final double SPEED=1.3;
    public static final long STEP_NANOS=Math.round(500_000_000d/SPEED);
    private static final Map<RoomUnit,Integer> classes=Collections.synchronizedMap(new WeakHashMap<>());
    private static final Map<RoomUnit,Mount> mounts=new ConcurrentHashMap<>();
    private static final Set<RoomUnit> managed=ConcurrentHashMap.newKeySet();
    private static final ThreadLocal<Boolean> ticking=ThreadLocal.withInitial(()->false);
    private static ScheduledExecutorService executor;
    private static final class Mount {final Habbo user;final RideablePet pet;long next;Mount(Habbo u,RideablePet p){user=u;pet=p;next=System.nanoTime();}}
    public static void classEffect(RoomUnit unit,int effect){classes.put(unit,effect);unit.setEffectId(effect,-1);}
    public static boolean clearClassEffect(RoomUnit unit){
        Integer previous=classes.remove(unit);
        if(previous!=null||unit.getEffectId()==26||unit.getEffectId()==27){unit.setEffectId(0,0);return true;}
        return false;
    }
    public static int effect(RoomUnit unit,int requested){return classes.getOrDefault(unit,requested);}
    public static int duration(RoomUnit unit,int requested){return classes.containsKey(unit)?Integer.MAX_VALUE:requested;}
    public static boolean defer(RoomUnit unit){if(managed.contains(unit)&&!ticking.get()){unit.statusUpdate(false);return true;}return false;}
    public static synchronized void start(){if(executor!=null)return;executor=Executors.newSingleThreadScheduledExecutor(r->{Thread t=new Thread(r,"Hitty mounted native steps");t.setDaemon(true);return t;});executor.scheduleWithFixedDelay(WorldRpgRuntime::tick,0,10,TimeUnit.MILLISECONDS);}
    public static void ride(Habbo user,RideablePet pet){RoomUnit u=user.getRoomUnit();Mount old=mounts.get(u);if(old!=null&&old.pet==pet)return;unride(user);
        // Native mounting changes current Z but leaves the outgoing origin at
        // ground level. Publish the saddle height even before the first step.
        u.setZ(pet.getRoomUnit().getZ()+1.01);u.setPreviousLocationZ(u.getZ());u.statusUpdate(true);
        managed.add(u);managed.add(pet.getRoomUnit());mounts.put(u,new Mount(user,pet));}
    public static void unride(Habbo user){Mount old=mounts.remove(user.getRoomUnit());managed.remove(user.getRoomUnit());if(old!=null){managed.remove(old.pet.getRoomUnit());RoomUnit u=user.getRoomUnit();u.setPreviousLocationZ(u.getCurrentLocation().getStackHeight());}}
    public static void forget(Habbo user){unride(user);classes.remove(user.getRoomUnit());}
    public static synchronized void stop(){if(executor!=null)executor.shutdownNow();executor=null;mounts.clear();managed.clear();classes.clear();}
    private static void tick(){long now=System.nanoTime();for(Mount m:mounts.values())try{
        Habbo u=m.user;Room r=u.getHabboInfo().getCurrentRoom();
        if(!u.isOnline()||r==null||m.pet.getRoom()!=r||u.getHabboInfo().getRiding()!=m.pet){unride(u);continue;}
        if(now<m.next)continue;m.next=now-m.next>STEP_NANOS?now+STEP_NANOS:m.next+STEP_NANOS;
        synchronized(r.roomUnitLock){ticking.set(true);try{
            u.getRoomUnit().setFastWalk(false);u.getRoomUnit().cycle(r);m.pet.getRoomUnit().cycle(r);
            m.pet.getRoomUnit().setRotation(u.getRoomUnit().getBodyRotation());
            // Idle native cycles can restore the ground-height origin. Keep
            // both ends of the rider's interpolation on the saddle, also when
            // a room's first status packet arrives before its avatar objects.
            u.getRoomUnit().setZ(u.getRoomUnit().getCurrentLocation().getStackHeight()+1.01);
            u.getRoomUnit().setPreviousLocationZ(u.getRoomUnit().getPreviousLocation().getStackHeight()+1.01);
            // Both native steps arrive together, including idle turns and stop.
            THashSet<RoomUnit> pair=new THashSet<>();pair.add(u.getRoomUnit());pair.add(m.pet.getRoomUnit());
            r.sendComposer(new RoomUserStatusComposer(pair,true).compose());
            u.getRoomUnit().statusUpdate(false);m.pet.getRoomUnit().statusUpdate(false);
        }finally{ticking.set(false);}}
    }catch(Exception e){com.eu.habbo.Emulator.getLogging().logErrorLine("[HittyMountClock] "+e);}}
}
