package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.*;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.incoming.MessageHandler;
import java.sql.*;
import java.util.*;
import java.util.concurrent.*;

/** Server-authoritative exploration, last positions and discovered travel stations. */
final class WorldExploration {
    record Position(int room,int x,int y){}
    record Portal(int id,int room,int x,int y,int item){}
    static final Map<Integer,Portal> portals=new ConcurrentHashMap<>();
    private static final Set<Integer> homes=ConcurrentHashMap.newKeySet();
    private static final Map<Integer,Position> positions=new ConcurrentHashMap<>();
    // Native disconnect fires before leaveRoom; ignore that later exit and delayed entry callbacks.
    private static final Map<Habbo,Boolean> closedUsers=Collections.synchronizedMap(new WeakHashMap<>());
    private static final Map<Integer,Position> saved=new ConcurrentHashMap<>();
    private static final Map<Integer,Integer> activePortals=new ConcurrentHashMap<>();
    private static final ScheduledExecutorService worker=Executors.newSingleThreadScheduledExecutor(r->{Thread t=new Thread(r,"Hitty exploration persistence");t.setDaemon(true);return t;});
    static void init()throws SQLException {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();Statement s=c.createStatement()){
            try(ResultSet r=s.executeQuery("SELECT home_room_id FROM world_nitro_homes")){while(r.next())homes.add(r.getInt(1));}
            try(ResultSet r=s.executeQuery("SELECT * FROM world_portals")){while(r.next()){Portal p=new Portal(r.getInt("id"),r.getInt("room_id"),r.getInt("x"),r.getInt("y"),r.getInt("item_id"));portals.put(p.item,p);}}
        }
        worker.scheduleWithFixedDelay(WorldExploration::tick,2,2,TimeUnit.SECONDS);
        worker.scheduleWithFixedDelay(WorldExploration::flushMovement,200,200,TimeUnit.MILLISECONDS);
    }
    static void step(Habbo u,Room r,int x,int y){
        if(closedUsers.containsKey(u))return;
        positions.put(u.getHabboInfo().getId(),new Position(r.getId(),x,y));
    }
    static void entered(Habbo u,Room r){
        if(!WorldStream.worlds.contains(r.getId()))try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_nitro_homes WHERE home_room_id=?")){q.setInt(1,r.getId());try(ResultSet rows=q.executeQuery()){if(rows.next())homes.add(r.getId());}}catch(Exception e){log(e);}
        Emulator.getThreading().run(()->{if(u.isOnline()&&u.getHabboInfo().getCurrentRoom()==r)step(u,r,u.getRoomUnit().getX(),u.getRoomUnit().getY());},2000);
    }
    static void disconnect(Habbo u){
        exit(u);
        closedUsers.put(u,Boolean.TRUE);
        int id=u.getHabboInfo().getId();Position p=positions.remove(id);
        if(p!=null)try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){persist(c,id,p);}catch(Exception e){log(e);}
        saved.remove(id);activePortals.remove(id);
    }
    static void exit(Habbo u){
        Room room=u.getHabboInfo().getCurrentRoom();
        if(room!=null&&u.getRoomUnit().isInRoom())step(u,room,u.getRoomUnit().getX(),u.getRoomUnit().getY());
    }
    private static void persist(Connection c,int id,Position p)throws SQLException {
        boolean world=WorldStream.worlds.contains(p.room);
        try(PreparedStatement q=c.prepareStatement("INSERT INTO world_last_positions(user_id,room_id,x,y,world_id,world_x,world_y) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id),x=VALUES(x),y=VALUES(y),world_id=IF(VALUES(world_id)>0,VALUES(world_id),world_id),world_x=IF(VALUES(world_id)>0,VALUES(world_x),world_x),world_y=IF(VALUES(world_id)>0,VALUES(world_y),world_y),updated_at=NOW()")){
            q.setInt(1,id);q.setInt(2,p.room);q.setInt(3,p.x);q.setInt(4,p.y);q.setInt(5,world?p.room:0);q.setInt(6,world?p.x:WorldGeometry.centerX());q.setInt(7,world?p.y:WorldGeometry.centerY());q.executeUpdate();
        }
        if(world){
            try(PreparedStatement q=c.prepareStatement("INSERT IGNORE INTO world_native_discoveries(user_id,room_id,cx,cy) VALUES(?,?,?,?)")){q.setInt(1,id);q.setInt(2,p.room);q.setInt(3,p.x/32);q.setInt(4,p.y/32);q.executeUpdate();}
        }
    }
    private static void tick(){
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){
            // The in-memory position is also updated on every native step, so disconnect saves the exact last tile.
            for(Integer roomId:WorldStream.worlds){Room room=Emulator.getGameEnvironment().getRoomManager().getRoom(roomId);if(room==null)continue;WorldStream.refreshPresence(room);}
            for(var entry:positions.entrySet()){
                int uid=entry.getKey();Position p=entry.getValue();
                // Keep the heartbeat fresh even when standing at a station.
                persist(c,uid,p);saved.put(uid,p);
                Integer near=null;
                for(Portal portal:portals.values())if(portal.room==p.room&&Math.abs(portal.x-p.x)+Math.abs(portal.y-p.y)<=2){near=portal.id;break;}
                if(near!=null&&!near.equals(activePortals.get(uid))){try(PreparedStatement q=c.prepareStatement("INSERT IGNORE INTO world_portal_unlocks(user_id,portal_id) VALUES(?,?)")){q.setInt(1,uid);q.setInt(2,near);q.executeUpdate();}activePortals.put(uid,near);}
                else if(near==null)activePortals.remove(uid);
            }
            try(PreparedStatement q=c.prepareStatement("SELECT * FROM world_travel_requests WHERE status='pending'");ResultSet r=q.executeQuery()){
                while(r.next())travel(c,r.getInt("user_id"),r.getInt("source_id"),r.getInt("target_id"));
            }
            c.createStatement().executeUpdate("UPDATE world_travel_requests SET status='failed',message='El viaje caducó. Vuelve a intentarlo desde el portal.' WHERE status IN ('pending','loading') AND created_at<NOW()-INTERVAL 45 SECOND");
        }catch(Exception e){log(e);}
    }
    private static void travel(Connection c,int uid,int source,int target)throws SQLException {
        Portal from=portals.values().stream().filter(p->p.id==source).findFirst().orElse(null),to=portals.values().stream().filter(p->p.id==target).findFirst().orElse(null);
        Habbo u=Emulator.getGameEnvironment().getHabboManager().getHabbo(uid);boolean valid=u!=null&&u.isOnline()&&from!=null&&to!=null&&from.room==to.room&&u.getHabboInfo().getCurrentRoom()!=null&&u.getHabboInfo().getCurrentRoom().getId()==from.room;
        if(valid)valid=Math.abs(u.getRoomUnit().getX()-from.x)+Math.abs(u.getRoomUnit().getY()-from.y)<=2;
        if(valid){try(PreparedStatement q=c.prepareStatement("SELECT COUNT(*) FROM world_portal_unlocks WHERE user_id=? AND portal_id IN (?,?)")){q.setInt(1,uid);q.setInt(2,source);q.setInt(3,target);try(ResultSet r=q.executeQuery()){valid=r.next()&&r.getInt(1)==2;}}}
        try(PreparedStatement q=c.prepareStatement("UPDATE world_travel_requests SET status=?,message=? WHERE user_id=? AND status='pending'")){q.setString(1,valid?"loading":"rejected");q.setString(2,valid?"Preparando destino…":"Debes estar en un portal y haber descubierto el destino.");q.setInt(3,uid);q.executeUpdate();}
        if(valid)WorldStream.travel(u,u.getHabboInfo().getCurrentRoom(),to.x,to.y+2);
    }
    /** Persist changed native positions off the room thread for prompt aggro/chasing. */
    private static void flushMovement(){
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){
            for(var entry:positions.entrySet())if(!entry.getValue().equals(saved.get(entry.getKey()))){
                persist(c,entry.getKey(),entry.getValue());saved.put(entry.getKey(),entry.getValue());
            }
        }catch(Exception e){log(e);}
    }
    static void arrived(Habbo u,Room room,int x,int y){
        step(u,room,x,y);
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("UPDATE world_travel_requests SET status='done',message='Has llegado al destino.' WHERE user_id=?")){q.setInt(1,u.getHabboInfo().getId());q.executeUpdate();}catch(Exception e){log(e);}
    }
    static void failed(Habbo u,String message){try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("UPDATE world_travel_requests SET status='failed',message=? WHERE user_id=?")){q.setString(1,message);q.setInt(2,u.getHabboInfo().getId());q.executeUpdate();}catch(Exception e){log(e);}}
    static boolean usePortal(MessageHandler h,int item){
        Portal p=portals.get(item);Habbo u=h.client.getHabbo();Room r=u.getHabboInfo().getCurrentRoom();if(p==null||r==null||r.getId()!=p.room)return false;
        h.isCancelled=true;u.getRoomUnit().setGoalLocation(r.getLayout().getTile((short)p.x,(short)(p.y+1)));return true;
    }
    private static void log(Exception e){Emulator.getLogging().logErrorLine("[HittyExploration] "+e);}
}
