package com.hitty.world;

import com.hitty.nativeworld.WorldRoomUnits;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.rooms.RoomUserRotation;
import com.eu.habbo.habbohotel.rooms.RoomUnitType;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.bots.Bot;
import com.eu.habbo.habbohotel.pets.Pet;
import com.eu.habbo.habbohotel.pets.PetManager;
import com.eu.habbo.messages.outgoing.rooms.pets.RoomPetComposer;
import gnu.trove.map.hash.TIntObjectHashMap;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.outgoing.rooms.RoomHeightMapComposer;
import com.eu.habbo.messages.outgoing.rooms.items.*;
import com.eu.habbo.messages.outgoing.rooms.users.*;
import com.eu.habbo.plugin.events.emulator.OutgoingPacketEvent;
import gnu.trove.set.hash.THashSet;
import java.sql.*;
import java.nio.file.Path;
import java.util.*;
import java.util.concurrent.*;

/** One native room, global coordinates, per-player terrain/furniture/avatar windows. */
final class WorldStream {
    static final int CHUNK=32;
    static final Set<Integer> worlds=ConcurrentHashMap.newKeySet();
    private static final Map<Integer,View> views=new ConcurrentHashMap<>();
    private static final Map<Integer,Integer> pendingArrivals=new ConcurrentHashMap<>();
    private static final Set<String> loaded=ConcurrentHashMap.newKeySet();
    private static final Set<String> generated=ConcurrentHashMap.newKeySet();
    private static final Set<String> prefetching=ConcurrentHashMap.newKeySet();
    private static final Map<Class<?>,Boolean> placementHooks=new ConcurrentHashMap<>();
    private static final Set<Integer> preparing=ConcurrentHashMap.newKeySet();
    private static final Map<Integer,Long> nextPresence=new ConcurrentHashMap<>();
    private static final ExecutorService generator=Executors.newSingleThreadExecutor(r->{Thread t=new Thread(r,"Hitty chunk generator");t.setDaemon(true);return t;});
    private static final ExecutorService prefetcher=Executors.newSingleThreadExecutor(r->{Thread t=new Thread(r,"Hitty terrain prefetch");t.setDaemon(true);return t;});
    private static final ThreadLocal<Boolean> sending=ThreadLocal.withInitial(()->false);
    static final class View {
        final int room; volatile int cx,cy,bx,by,wantedX,wantedY; final Map<Integer,HabboItem> items=new ConcurrentHashMap<>();
        final Map<Integer,RoomUnit> users=new ConcurrentHashMap<>();
        View(int room,int x,int y){this.room=room;cx=x/CHUNK;cy=y/CHUNK;bx=wantedX=WorldWindow.anchor(x,WorldGeometry.width,WorldWindow.WIDTH);by=wantedY=WorldWindow.anchor(y,WorldGeometry.height,WorldWindow.HEIGHT);}
        int minX(){return bx;} int minY(){return by;}
        int maxX(){return bx+WorldWindow.WIDTH-1;} int maxY(){return by+WorldWindow.HEIGHT-1;}
        boolean contains(int x,int y){return x>=minX()&&x<=maxX()&&y>=minY()&&y<=maxY();}
    }
    static void init() throws SQLException {
        WorldGeometry.configure(Path.of("..","..","Pack Habboworld","habboworld.be","world","engine","rules.json").toAbsolutePath().normalize());
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();ResultSet r=c.createStatement().executeQuery("SELECT room_id,size,height FROM world_procedural_worlds")){while(r.next()){worlds.add(r.getInt(1));WorldGeometry.width=r.getInt(2);WorldGeometry.height=r.getInt(3);}}
    }
    static void enter(Habbo user,Room room) {
        if(!worlds.contains(room.getId())){views.remove(user.getHabboInfo().getId());pendingArrivals.remove(user.getHabboInfo().getId());return;}
        prepareEntry(user,room.getId());
        View v=views.get(user.getHabboInfo().getId());
        Emulator.getThreading().run(()->prepare(user,v,false),1500);
    }
    static void prepareEntry(Habbo user,int roomId) {
        if(!worlds.contains(roomId))return;
        int uid=user.getHabboInfo().getId();
        View existing=views.get(uid);
        if(existing!=null&&existing.room==roomId&&Objects.equals(pendingArrivals.get(uid),roomId))return;
        boolean arriving=false;
        int x=WorldGeometry.centerX(),y=WorldGeometry.centerY();
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT x,y FROM world_nitro_arrivals WHERE user_id=? AND room_id=?")) {
            q.setInt(1,uid);q.setInt(2,roomId);try(ResultSet r=q.executeQuery()){if(r.next()){x=r.getInt(1);y=r.getInt(2);arriving=true;}}
        }catch(Exception e){log(e);}
        if(existing!=null&&existing.room==roomId&&!arriving)return;
        if(arriving)pendingArrivals.put(uid,roomId);
        View v=new View(roomId,x,y);views.put(uid,v);
    }
    static void finishArrival(Habbo user){pendingArrivals.remove(user.getHabboInfo().getId());}
    static void disconnect(Habbo user){views.remove(user.getHabboInfo().getId());pendingArrivals.remove(user.getHabboInfo().getId());}
    static boolean visibleToViewer(Room room,int x,int y){
        return room.getHabbos().stream().anyMatch(h->{View v=views.get(h.getHabboInfo().getId());return v!=null&&v.room==room.getId()&&v.contains(x,y);});
    }
    static boolean step(Habbo user,Room room,int x,int y) {
        if(!worlds.contains(room.getId()))return false;
        // The native entrance walk happens before the requested arrival. Keep the
        // destination terrain window until that arrival has been applied.
        if(Objects.equals(pendingArrivals.get(user.getHabboInfo().getId()),room.getId()))return true;
        View v=views.computeIfAbsent(user.getHabboInfo().getId(),id->new View(room.getId(),x,y));
        int bx=WorldWindow.advanceAnchor(x,v.wantedX,WorldGeometry.width,WorldWindow.WIDTH),by=WorldWindow.advanceAnchor(y,v.wantedY,WorldGeometry.height,WorldWindow.HEIGHT);v.cx=x/CHUNK;v.cy=y/CHUNK;
        // Keep the old, complete window visible until its replacement is ready.
        if(bx!=v.wantedX||by!=v.wantedY){v.wantedX=bx;v.wantedY=by;prepare(user,v,true);}
        refreshPresence(room);
        return true;
    }
    static String heightmap(View v) {
        return WorldWindow.heightmap(v.bx,v.by);
    }
    private static ServerMessage mapMessage(View v){ServerMessage m=new ServerMessage(1301);m.appendBoolean(true);m.appendInt(-1);m.appendString(heightmap(v));return m;}
    static void outgoing(OutgoingPacketEvent event) {
        if(event.habbo==null||sending.get())return;
        Room room=event.habbo.getHabboInfo().getCurrentRoom();
        if(event.getComposer() instanceof RoomHeightMapComposer)room=((RoomHeightMapComposer)event.getComposer()).getRoom();
        if(room==null||!worlds.contains(room.getId()))return;
        final Room current=room;View v=views.computeIfAbsent(event.habbo.getHabboInfo().getId(),id->new View(current.getId(),WorldGeometry.centerX(),WorldGeometry.centerY()));
        Object composer=event.getComposer();
        if(composer instanceof RoomHeightMapComposer){event.setCustomMessage(mapMessage(v));}
        else if(composer instanceof RoomFloorItemsComposer){
            RoomFloorItemsComposer p=(RoomFloorItemsComposer)composer;THashSet<HabboItem> subset=new THashSet<>();v.items.clear();
            for(HabboItem item:p.getItems())if(v.contains(item.getX(),item.getY())){subset.add(item);v.items.put(item.getId(),item);}
            event.setCustomMessage(new RoomFloorItemsComposer(p.getFurniOwnerNames(),subset).compose());
        } else if(composer instanceof AddFloorItemComposer){
            HabboItem item=((AddFloorItemComposer)composer).getItem();if(!v.contains(item.getX(),item.getY()))event.setCancelled(true);else v.items.put(item.getId(),item);
        } else if(composer instanceof RoomUsersComposer){
            RoomUsersComposer p=(RoomUsersComposer)composer;Collection<Habbo> source=p.getHabbos();if(source==null&&p.getHabbo()!=null)source=List.of(p.getHabbo());
            if(source!=null){ArrayList<Habbo> subset=new ArrayList<>();for(Habbo h:source)if(h==event.habbo||v.contains(h.getRoomUnit().getX(),h.getRoomUnit().getY())){subset.add(h);v.users.put(h.getRoomUnit().getId(),h.getRoomUnit());}event.setCustomMessage(new RoomUsersComposer(subset).compose());}
            else {Collection<Bot> bots=p.getBots();if(bots==null&&p.getBot()!=null)bots=List.of(p.getBot());if(bots==null)return;ArrayList<Bot> subset=new ArrayList<>();for(Bot b:bots)if(v.contains(b.getRoomUnit().getX(),b.getRoomUnit().getY())){subset.add(b);v.users.put(b.getRoomUnit().getId(),b.getRoomUnit());}event.setCustomMessage(new RoomUsersComposer(subset,false).compose());}
        } else if(composer instanceof RoomPetComposer){
            RoomPetComposer p=(RoomPetComposer)composer;TIntObjectHashMap<Pet> subset=new TIntObjectHashMap<>();
            for(Pet pet:p.getPets().valueCollection())if(v.contains(pet.getRoomUnit().getX(),pet.getRoomUnit().getY())){subset.put(pet.getId(),pet);v.users.put(pet.getRoomUnit().getId(),pet.getRoomUnit());}
            event.setCustomMessage(new RoomPetComposer(subset).compose());
        } else if(composer instanceof RoomUserStatusComposer){
            // The native composer mutates previousLocation when serializing.
            // Re-composing a subset made start == target and erased interpolation.
            // Copy the exact original entries, including Z, mv, sitting and actions.
            io.netty.buffer.ByteBuf buffer=event.getOriginalMessage().get();
            try{
                byte[] body=new byte[buffer.readableBytes()-6];buffer.getBytes(6,body);
                byte[] filtered=WorldStatusFilter.filter(body,v.users.keySet());
                if(java.nio.ByteBuffer.wrap(filtered).getInt()==0)event.setCancelled(true);
                else if(!Arrays.equals(body,filtered)){ServerMessage message=new ServerMessage(event.getOriginalMessage().getHeader());message.appendRawBytes(filtered);event.setCustomMessage(message);}
            }catch(Exception error){event.setCancelled(true);log(error);}finally{buffer.release();}
        }
    }
    private static void refreshUsers(Habbo user,Room room){
        View v=views.get(user.getHabboInfo().getId());if(v==null||v.room!=room.getId()||!user.isOnline())return;
        Map<Integer,Habbo> near=new HashMap<>();for(Habbo h:room.getHabbos())if(h==user||v.contains(h.getRoomUnit().getX(),h.getRoomUnit().getY()))near.put(h.getRoomUnit().getId(),h);
        Map<Integer,Bot> bots=new HashMap<>();for(Bot b:WorldRoomUnits.copyBots(room).valueCollection())if(v.contains(b.getRoomUnit().getX(),b.getRoomUnit().getY()))bots.put(b.getRoomUnit().getId(),b);
        Map<Integer,Pet> pets=new HashMap<>();for(Pet p:WorldRoomUnits.copyPets(room).valueCollection())if(v.contains(p.getRoomUnit().getX(),p.getRoomUnit().getY()))pets.put(p.getRoomUnit().getId(),p);
        sending.set(true);try{
            for(Integer id:new ArrayList<>(v.users.keySet()))if(!near.containsKey(id)&&!bots.containsKey(id)&&!pets.containsKey(id)){RoomUnit unit=v.users.remove(id);if(unit!=null)user.getClient().sendResponse(new RoomUserRemoveComposer(unit));}
            for(Habbo h:near.values())if(v.users.putIfAbsent(h.getRoomUnit().getId(),h.getRoomUnit())==null){user.getClient().sendResponse(new RoomUsersComposer(h));user.getClient().sendResponse(new RoomUserStatusComposer(h.getRoomUnit()));}
            for(Bot b:bots.values())if(v.users.putIfAbsent(b.getRoomUnit().getId(),b.getRoomUnit())==null){user.getClient().sendResponse(new RoomUsersComposer(b));user.getClient().sendResponse(new RoomUserStatusComposer(b.getRoomUnit()));}
            for(Pet p:pets.values())if(v.users.putIfAbsent(p.getRoomUnit().getId(),p.getRoomUnit())==null){user.getClient().sendResponse(new RoomPetComposer(p));user.getClient().sendResponse(new RoomUserStatusComposer(p.getRoomUnit()));}
        }finally{sending.set(false);}
    }
    static void refreshPresence(Room room){
        long now=System.currentTimeMillis();Long prev=nextPresence.putIfAbsent(room.getId(),now+500);if(prev!=null){if(prev>now||!nextPresence.replace(room.getId(),prev,now+500))return;}
        Emulator.getThreading().run(()->{for(Habbo viewer:room.getHabbos())refreshUsers(viewer,room);},100);
    }
    private static void prepare(Habbo user,View v,boolean refresh){
        boolean missing=false;for(int y=v.wantedY/CHUNK;y<=(v.wantedY+WorldWindow.HEIGHT-1)/CHUNK;y++)for(int x=v.wantedX/CHUNK;x<=(v.wantedX+WorldWindow.WIDTH-1)/CHUNK;x++)if(!loaded.contains(v.room+":"+x+":"+y))missing=true;
        if(!refresh&&!missing)return;
        int uid=user.getHabboInfo().getId();if(!preparing.add(uid))return;
        generator.execute(()->{
            int startX=v.wantedX,startY=v.wantedY;
            try{
                Room room=user.getHabboInfo().getCurrentRoom();if(room==null||room.getId()!=v.room)return;
                for(int y=startY/CHUNK;y<=(startY+WorldWindow.HEIGHT-1)/CHUNK;y++)for(int x=startX/CHUNK;x<=(startX+WorldWindow.WIDTH-1)/CHUNK;x++)loadChunk(room,x,y);
                if(v.wantedX==startX&&v.wantedY==startY&&views.get(uid)==v){
                    boolean changed=v.bx!=startX||v.by!=startY;
                    v.bx=startX;v.by=startY;
                    syncItems(user,room,v,refresh||changed);
                    prefetch(user,v,startX,startY);
                }
            }catch(Exception e){
                log(e);
                Emulator.getThreading().run(()->{if(user.isOnline()&&views.get(uid)==v)prepare(user,v,true);},1500);
            }finally{
                preparing.remove(uid);
                if(user.isOnline()&&views.get(uid)==v&&(v.wantedX!=startX||v.wantedY!=startY))prepare(user,v,true);
            }
        });
    }
    private static void prefetch(Habbo user,View v,int bx,int by){
        // Database-only preparation: no extra client sprites, animals or bots.
        // One background worker and a deduplicated, bounded ring per window.
        for(int cy=WorldWindow.firstChunk(by);cy<=WorldWindow.lastChunk(by,WorldWindow.HEIGHT,WorldGeometry.height);cy++)for(int cx=WorldWindow.firstChunk(bx);cx<=WorldWindow.lastChunk(bx,WorldWindow.WIDTH,WorldGeometry.width);cx++){
            int x=cx,y=cy;String key=v.room+":"+x+":"+y;
            if(generated.contains(key)||loaded.contains(key)||!prefetching.add(key))continue;
            prefetcher.execute(()->{
                try{
                    if(!user.isOnline()||views.get(user.getHabboInfo().getId())!=v||v.wantedX!=bx||v.wantedY!=by)return;
                    generateChunk(v.room,x,y);
                }catch(Exception error){log(error);}finally{prefetching.remove(key);}
            });
        }
    }
    private static void generateChunk(int roomId,int cx,int cy)throws Exception {
        String key=roomId+":"+cx+":"+cy;if(generated.contains(key))return;
        boolean exists;
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_procedural_chunks WHERE room_id=? AND cx=? AND cy=?")){
            q.setInt(1,roomId);q.setInt(2,cx);q.setInt(3,cy);try(ResultSet r=q.executeQuery()){exists=r.next();}
        }
        if(!exists){
            Path file=Path.of("..","..","tools","generate-stream-chunk.php").toAbsolutePath().normalize();
            Process p=new ProcessBuilder("php",file.toString(),""+roomId,""+cx,""+cy).redirectErrorStream(true).start();
            if(!p.waitFor(30,TimeUnit.SECONDS)){p.destroyForcibly();throw new IllegalStateException("Generación agotada");}
            if(p.exitValue()!=0)throw new IllegalStateException(new String(p.getInputStream().readAllBytes()));
        }
        generated.add(key);
    }
    private static synchronized void loadChunk(Room room,int cx,int cy)throws Exception {
        String key=room.getId()+":"+cx+":"+cy;if(loaded.contains(key))return;
        generateChunk(room.getId(),cx,cy);
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT item_id FROM world_procedural_items WHERE room_id=? AND cx=? AND cy=?")){
            q.setInt(1,room.getId());q.setInt(2,cx);q.setInt(3,cy);try(ResultSet r=q.executeQuery()){while(r.next()){
                int id=r.getInt(1);if(room.getHabboItem(id)!=null)continue;
                HabboItem item=Emulator.getGameEnvironment().getItemManager().loadHabboItem(id);if(item==null)continue;
                room.addHabboItem(item);
                // These objects already exist in the database. The base onPlace
                // only recounts decoration achievements (two SQL updates and
                // room scans per tile). Preserve specialized initialization,
                // without treating thousands of streamed floors as new placements.
                Class<?> type=item.getClass();Boolean hook=placementHooks.get(type);
                if(hook==null){hook=type.getMethod("onPlace",Room.class).getDeclaringClass()!=HabboItem.class;placementHooks.put(type,hook);}
                if(hook)item.onPlace(room);
                for(var tile:item.getOccupyingTiles(room.getLayout()))room.updateTile(tile);
            }}
        }
        loaded.add(key);
        loadBots(room,cx,cy);
        loadPets(room,cx,cy);
        Emulator.getLogging().logStart("[HittyStream] Chunk "+cx+","+cy+" listo en sala "+room.getId());
    }
    private static void loadBots(Room room,int cx,int cy)throws SQLException {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT users.username owner_name,bots.* FROM bots JOIN users ON users.id=bots.user_id JOIN world_npcs n ON n.bot_id=bots.id WHERE n.room_id=? AND n.cx=? AND n.cy=?")){
            q.setInt(1,room.getId());q.setInt(2,cx);q.setInt(3,cy);try(ResultSet r=q.executeQuery()){while(r.next()){
                if(room.getBot(r.getInt("id"))!=null)continue;
                Bot b=Emulator.getGameEnvironment().getBotManager().loadBot(r);if(b==null)continue;
                RoomUnit unit=new RoomUnit();b.setRoom(room);b.setRoomUnit(unit);unit.setPathFinderRoom(room);unit.setLocation(room.getLayout().getTile(r.getShort("x"),r.getShort("y")));unit.setRotation(RoomUserRotation.fromValue(r.getInt("rot")));unit.setRoomUnitType(RoomUnitType.BOT);unit.setInRoom(true);unit.setCanWalk(true);b.setCanWalk(r.getBoolean("freeroam"));WorldRoaming.registerBot(b,room,r.getBoolean("freeroam"));room.addBot(b);
            }}
        }
    }
    private static void loadPets(Room room,int cx,int cy)throws SQLException {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT users.username pet_owner_name,p.*,w.home_x,w.home_y FROM users_pets p JOIN users ON users.id=p.user_id JOIN world_wildlife w ON w.pet_id=p.id WHERE w.room_id=? AND w.cx=? AND w.cy=?")){
            q.setInt(1,room.getId());q.setInt(2,cx);q.setInt(3,cy);try(ResultSet r=q.executeQuery()){while(r.next()){
                if(room.getPet(r.getInt("id"))!=null)continue;
                Pet p=PetManager.loadPet(r);if(p==null)continue;RoomUnit unit=new RoomUnit();p.setRoom(room);p.setRoomUnit(unit);unit.setPathFinderRoom(room);unit.setLocation(room.getLayout().getTile(r.getShort("x"),r.getShort("y")));unit.setRotation(RoomUserRotation.fromValue(r.getInt("rot")));unit.setRoomUnitType(RoomUnitType.PET);unit.setInRoom(true);unit.setCanWalk(true);WorldRoaming.registerPet(p,room,r.getInt("home_x"),r.getInt("home_y"));room.addPet(p);room.getFurniOwnerNames().put(p.getUserId(),r.getString("pet_owner_name"));
            }}
        }
    }
    static void travel(Habbo user,Room room,int x,int y){
        generator.execute(()->{
            try{
                View destination=new View(room.getId(),x,y);
                for(int yy=destination.minY()/CHUNK;yy<=destination.maxY()/CHUNK;yy++)for(int xx=destination.minX()/CHUNK;xx<=destination.maxX()/CHUNK;xx++)loadChunk(room,xx,yy);
                Emulator.getThreading().run(()->{
                    if(!user.isOnline()||user.getHabboInfo().getCurrentRoom()!=room)return;
                    // Recheck proximity after generation; walking away cancels the trip.
                    boolean atPortal=false;for(var p:WorldExploration.portals.values())if(p.room()==room.getId()&&Math.abs(user.getRoomUnit().getX()-p.x())+Math.abs(user.getRoomUnit().getY()-p.y())<=2)atPortal=true;
                    if(!atPortal){WorldExploration.failed(user,"Te alejaste del portal. Vuelve a intentarlo.");return;}
                    View v=views.get(user.getHabboInfo().getId());if(v==null)return;
                    v.cx=destination.cx;v.cy=destination.cy;v.bx=v.wantedX=destination.bx;v.by=v.wantedY=destination.by;
                    user.getRoomUnit().stopWalking();syncItems(user,room,v,true);room.teleportHabboToLocation(user,(short)x,(short)y);user.getRoomUnit().isTeleporting=false;
                    WorldExploration.arrived(user,room,x,y);refreshPresence(room);prefetch(user,v,v.bx,v.by);
                },0);
            }catch(Exception e){log(e);WorldExploration.failed(user,"No se pudo preparar el destino. Inténtalo de nuevo.");}
        });
    }
    private static void syncItems(Habbo user,Room room,View v,boolean map){
        if(!user.isOnline()||user.getHabboInfo().getCurrentRoom()!=room)return;
        Map<Integer,HabboItem> near=new HashMap<>();for(HabboItem item:room.getFloorItems())if(v.contains(item.getX(),item.getY()))near.put(item.getId(),item);
        sending.set(true);try{
            if(map)user.getClient().sendResponse(mapMessage(v));
            for(Integer id:new ArrayList<>(v.items.keySet()))if(!near.containsKey(id)){HabboItem item=v.items.remove(id);if(item!=null)user.getClient().sendResponse(new RemoveFloorItemComposer(item,true));}
            for(HabboItem item:near.values())if(v.items.putIfAbsent(item.getId(),item)==null)user.getClient().sendResponse(new AddFloorItemComposer(item,"HittyAdmin"));
        }finally{sending.set(false);}
        refreshUsers(user,room);
        Emulator.getLogging().logStart("[HittyStream] Vista "+user.getHabboInfo().getId()+" "+v.cx+","+v.cy+" · "+near.size()+" furnis");
    }
    private static void log(Exception e){Emulator.getLogging().logErrorLine("[HittyStream] "+e);}
}
