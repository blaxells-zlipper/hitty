package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.*;
import com.eu.habbo.habbohotel.pets.*;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.plugin.events.users.UserTalkEvent;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.messages.outgoing.rooms.pets.RoomPetComposer;
import com.eu.habbo.messages.outgoing.rooms.users.RoomUserRemoveComposer;
import java.sql.*;
import java.nio.file.*;
import java.util.*;
import java.util.concurrent.*;

/** Cosmetic native pets. Native room packets carry their positions to everyone. */
final class WorldPokemon {
    private static final ScheduledExecutorService worker=Executors.newSingleThreadScheduledExecutor(r->{Thread t=new Thread(r,"Hitty Pokemon companions");t.setDaemon(true);return t;});
    private static final Map<Integer,Companion> live=new ConcurrentHashMap<>();
    private static final Set<Integer> motionQueued=ConcurrentHashMap.newKeySet();

    private static long nextRead=0;
    static final class Companion {
        final ManagedPet pet;final int owner,homeX,homeY;
        long nextWander=0;int persistedX,persistedY;
        Companion(ManagedPet p,int uid){pet=p;owner=uid;homeX=p.getRoomUnit().getX();homeY=p.getRoomUnit().getY();persistedX=homeX;persistedY=homeY;}
    }
    // The stock Pet cycle randomly chooses tasks, speaks and seeks food. These
    // Pokémon have no combat or needs; keep only the native RoomUnit movement.
    static final class ManagedPet extends Pet {
        ManagedPet(ResultSet r)throws SQLException{super(r);setTask(PetTasks.NONE);setMuted(true);}
        @Override public void cycle(){}
        @Override public void run(){}
        @Override public void handleCommand(PetCommand command,Habbo u,String[] args){}
    }
    static void init(){worker.scheduleWithFixedDelay(WorldPokemon::tick,0,200,TimeUnit.MILLISECONDS);}
    static void stop(){worker.shutdownNow();}
    static void protect(MessageHandler handler){
        int offset=handler.packet.getBuffer().readerIndex();try{
            int id=handler.packet.readInt();
            try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_pokemon_spawns WHERE pet_id=? LIMIT 1")){q.setInt(1,id);try(ResultSet r=q.executeQuery()){if(r.next())handler.isCancelled=true;}}
        }catch(Exception e){handler.isCancelled=true;}finally{handler.packet.getBuffer().readerIndex(offset);}
    }
    static void chat(UserTalkEvent event){
        String command=event.chatMessage.getMessage().trim();if(!command.equalsIgnoreCase("/pokemon")&&!command.equalsIgnoreCase("/pokémon"))return;
        event.setCancelled(true);Habbo u=event.habbo;
        if(u.getHabboInfo().getRank().getId()<7){u.whisper("Comando exclusivo de administradores.");return;}
        if(!WorldRpg.mountRoom(u.getHabboInfo().getCurrentRoom())){u.whisper("Usa /pokemon en el mundo abierto.");return;}
        worker.execute(()->{try{
            Path root=Path.of(System.getProperty("user.dir")).getParent().getParent();
            Process p=new ProcessBuilder("php",root.resolve("tools/spawn-world-pokemon.php").toString(),String.valueOf(u.getHabboInfo().getId())).redirectErrorStream(true).start();
            if(!p.waitFor(10,TimeUnit.SECONDS)){p.destroyForcibly();return;}
            String result=new String(p.getInputStream().readAllBytes(),java.nio.charset.StandardCharsets.UTF_8).trim();if(u.isOnline()&&!result.isBlank())u.whisper(result);
        }catch(Exception e){log(e);}});
    }
    private static void tick(){try{
        long now=System.currentTimeMillis();if(now>=nextRead){nextRead=now+750;reconcile(now/1000.0);}
        for(Companion c:new ArrayList<>(live.values())){
            ManagedPet p=c.pet;Room room=p.getRoom();if(room==null)continue;
            Habbo owner=c.owner==0?null:Emulator.getGameEnvironment().getHabboManager().getHabbo(c.owner);
            if(c.owner>0&&(owner==null||!owner.isOnline()||owner.getHabboInfo().getCurrentRoom()!=room)){remove(p);live.remove(p.getId());continue;}
            if(owner!=null&&!owner.getRoomUnit().isInRoom())continue;
            if(!motionQueued.add(p.getId()))continue;
            room.scheduledTasks.add(()->{try{synchronized(room.roomUnitLock){
                if(live.get(p.getId())!=c||p.getRoom()!=room||(owner!=null&&owner.getHabboInfo().getCurrentRoom()!=room))return;
                RoomUnit follower=p.getRoomUnit();follower.setWalkTimeOut(Emulator.getIntUnixTimestamp()+3600);
                if(owner==null){
                    long clock=System.currentTimeMillis();
                    if(!follower.isWalking()&&clock>=c.nextWander){
                        c.nextWander=clock+ThreadLocalRandom.current().nextLong(1800,4300);
                        for(int attempt=0;attempt<16;attempt++){
                            int x=c.homeX+ThreadLocalRandom.current().nextInt(-4,5),y=c.homeY+ThreadLocalRandom.current().nextInt(-4,5);
                            RoomTile t=room.getLayout().getTile((short)x,(short)y);
                            if(t!=null&&t.isWalkable()&&!room.hasHabbosAt(x,y)&&!occupied(p,x,y)&&Math.max(Math.abs(x-follower.getX()),Math.abs(y-follower.getY()))>0){follower.setGoalLocation(t);break;}
                        }
                    }
                }else{
                    RoomUnit unit=owner.getRoomUnit();RoomTile target=beside(room,unit,follower);
                    int distance=Math.max(Math.abs(follower.getX()-unit.getX()),Math.abs(follower.getY()-unit.getY()));
                    if(target!=null){
                        if(distance>24){room.teleportRoomUnitToLocation(follower,target.x,target.y);refreshStream(room);}
                        else if((follower.getX()!=target.x||follower.getY()!=target.y)&&(follower.getGoal()==null||follower.getGoal().x!=target.x||follower.getGoal().y!=target.y)){
                            follower.setFastWalk(distance>4);follower.setGoalLocation(target);
                        }
                    }
                }
                // Refresh native chunk visibility as pets cross its boundaries.
                if(follower.isWalking())refreshStream(room);
            }}finally{motionQueued.remove(p.getId());}});
        }
    }catch(Exception e){log(e);}}
    private static boolean occupied(Pet self,int x,int y){
        for(Companion other:live.values())if(other.pet!=self&&other.pet.getRoom()==self.getRoom()&&other.pet.getRoomUnit().getX()==x&&other.pet.getRoomUnit().getY()==y)return true;
        return false;
    }
    private static RoomTile beside(Room room,RoomUnit owner,RoomUnit follower){
        int direction=owner.getBodyRotation().getValue();
        // Opposite diagonal tile offsets project horizontally, keeping the pet
        // outside the avatar silhouette. Back views use the other visible side.
        int side=(direction==0||direction==1||direction==7)?-1:1;
        RoomTile best=null;double score=Double.MAX_VALUE;
        for(int y=-2;y<=2;y++)for(int x=-2;x<=2;x++){
            if(x==0&&y==0||Math.max(Math.abs(x),Math.abs(y))>2)continue;
            RoomTile t=room.getLayout().getTile((short)(owner.getX()+x),(short)(owner.getY()+y));
            if(t==null||!t.isWalkable()||room.hasHabbosAt(t.x,t.y))continue;
            double horizontal=x-y,depth=x+y;
            double rank=Math.abs(x-side)*3+Math.abs(y+side)*3+(Math.abs(horizontal)<2?15:0)+(depth<0?8:0)+Math.hypot(t.x-follower.getX(),t.y-follower.getY())*.1;
            if(rank<score){score=rank;best=t;}
        }
        return best;
    }

    private static void reconcile(double now)throws Exception{
        Set<Integer> wanted=new HashSet<>();
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){
            // Native motion is authoritative; persist live tiles for capture range
            // and snapshots. The conditional update cannot overwrite a capture.
            try(PreparedStatement update=c.prepareStatement("UPDATE world_pokemon_spawns SET x=?,y=? WHERE pet_id=? AND captured_by IS NULL AND expires>?")){
                for(Companion pet:live.values())if(pet.owner==0&&pet.pet.getRoom()!=null){
                    RoomUnit unit=pet.pet.getRoomUnit();int x=unit.getX(),y=unit.getY();
                    if(x!=pet.persistedX||y!=pet.persistedY){update.setInt(1,x);update.setInt(2,y);update.setInt(3,pet.pet.getId());update.setDouble(4,now);update.addBatch();pet.persistedX=x;pet.persistedY=y;}
                }update.executeBatch();
            }
            // Expired transient pets never become room inventory or ordinary pets.
            try(PreparedStatement q=c.prepareStatement("DELETE p FROM users_pets p JOIN world_pokemon_spawns s ON s.pet_id=p.id WHERE s.captured_by IS NULL AND s.expires<?")){q.setDouble(1,now);q.executeUpdate();}
            try(PreparedStatement q=c.prepareStatement("SELECT p.*,u.username pet_owner_name,s.room_id world_room,s.x spawn_x,s.y spawn_y,0 follower FROM world_pokemon_spawns s JOIN users_pets p ON p.id=s.pet_id JOIN users u ON u.id=p.user_id WHERE s.captured_by IS NULL AND s.expires>? UNION ALL SELECT p.*,u.username pet_owner_name,0 world_room,0 spawn_x,0 spawn_y,o.user_id follower FROM world_pokemon_equipped e JOIN world_pokemon_owned o ON o.id=e.owned_id AND o.user_id=e.user_id JOIN users_pets p ON p.id=o.pet_id JOIN users u ON u.id=o.user_id WHERE u.online='1'")){
                q.setDouble(1,now);try(ResultSet rows=q.executeQuery()){while(rows.next()){
                    int owner=rows.getInt("follower");Habbo user=owner==0?null:Emulator.getGameEnvironment().getHabboManager().getHabbo(owner);
                    Room room=owner==0?Emulator.getGameEnvironment().getRoomManager().getRoom(rows.getInt("world_room")):(user==null?null:user.getHabboInfo().getCurrentRoom());
                    if(room==null||!room.isLoaded()||room.getLayout()==null)continue;
                    if(owner==0&&!WorldStream.worlds.contains(room.getId()))continue;
                    if(owner!=0&&(user==null||user.getRoomUnit()==null||!user.getRoomUnit().isInRoom()))continue;
                    int id=rows.getInt("id");wanted.add(id);Companion existing=live.get(id);
                    if(existing!=null&&(existing.owner!=owner||existing.pet.getRoom()!=room)){remove(existing.pet);live.remove(id);existing=null;}
                    if(existing!=null)continue;
                    if(room.getPet(id)!=null)continue;
                    {
                        ManagedPet pet=new ManagedPet(rows);RoomUnit unit=new RoomUnit();String ownerName=rows.getString("pet_owner_name");
                        RoomTile tile=owner==0?room.getLayout().getTile(rows.getShort("spawn_x"),rows.getShort("spawn_y")):beside(room,user.getRoomUnit(),user.getRoomUnit());
                        if(tile==null&&user!=null)tile=user.getRoomUnit().getCurrentLocation();
                        if(tile==null)continue;
                        pet.setRoom(room);pet.setRoomUnit(unit);unit.setRoom(room);unit.setPathFinderRoom(room);unit.setLocation(tile);unit.setRotation(RoomUserRotation.fromValue(2));unit.setRoomUnitType(RoomUnitType.PET);unit.setInRoom(true);unit.setCanWalk(true);unit.setCanLeaveRoomByDoor(false);unit.setWalkTimeOut(Emulator.getIntUnixTimestamp()+3600);
                        Companion companion=new Companion(pet,owner);live.put(id,companion);
                        room.scheduledTasks.add(()->{synchronized(room.roomUnitLock){
                            if(live.get(id)!=companion)return;
                            if(!room.isLoaded() || (user!=null&&user.getHabboInfo().getCurrentRoom()!=room)){
                                live.remove(id,companion);return;
                            }
                            room.addPet(pet);room.getFurniOwnerNames().put(pet.getUserId(),ownerName);
                            if(!WorldStream.worlds.contains(room.getId()))for(Habbo viewer:room.getHabbos()){
                                if(viewer.getClient()!=null)viewer.getClient().sendResponse(new RoomPetComposer(pet));
                            }
                            refreshStream(room);
                        }});
                    }
                }}
            }
        }
        for(Integer id:new ArrayList<>(live.keySet()))if(!wanted.contains(id)){remove(live.remove(id).pet);}
    }
    private static void refreshStream(Room room){if(WorldStream.worlds.contains(room.getId()))WorldStream.refreshPresence(room);}
    private static void remove(Pet pet){
        Room room=pet.getRoom();
        if(room==null)return;
        room.scheduledTasks.add(()->{synchronized(room.roomUnitLock){
            RoomUnit unit=pet.getRoomUnit();
            unit.stopWalking();
            unit.setInRoom(false);
            if(room.getPet(pet.getId())==pet){
                room.removePet(pet.getId());
                if(!WorldStream.worlds.contains(room.getId()))for(Habbo viewer:room.getHabbos()){
                    if(viewer.getClient()!=null)viewer.getClient().sendResponse(new RoomUserRemoveComposer(unit));
                }
            }
            pet.setRoom(null);
            refreshStream(room);
        }});
    }
    private static void log(Exception e){Emulator.getLogging().logErrorLine("[HittyPokemon] "+e);}
}
