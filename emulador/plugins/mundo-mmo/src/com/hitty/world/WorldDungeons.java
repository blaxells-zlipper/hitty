package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.hitty.nativeworld.WorldCombatGuard;
import java.sql.*;
import java.util.*;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.*;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.messages.outgoing.rooms.items.FloorItemUpdateComposer;
import com.hitty.nativeworld.WorldTileIndex;
import gnu.trove.set.hash.THashSet;

/** Validate the actual native tile before forwarding to a separate dungeon. */
final class WorldDungeons {
    private static final int BODY_RADIUS=0; // Match WorldDungeon::RADIUS, independent of sprite scale.
    record Dungeon(int room,int source,int x,int y,String name,int exit,int entryX,int entryY){}
    static final Map<Integer,Dungeon> rooms=new ConcurrentHashMap<>();
    private static final Map<Integer,Long> transfers=new ConcurrentHashMap<>();
    private static final ScheduledExecutorService worker=Executors.newSingleThreadScheduledExecutor(r->{Thread t=new Thread(r,"Hitty dungeon recovery");t.setDaemon(true);return t;});
    static void init()throws SQLException {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();Statement s=c.createStatement();ResultSet r=s.executeQuery("SELECT * FROM world_dungeons")){
            while(r.next()){Dungeon d=new Dungeon(r.getInt("room_id"),r.getInt("source_room"),r.getInt("door_x"),r.getInt("door_y"),r.getString("door_name"),r.getInt("exit_item"),r.getInt("entry_x"),r.getInt("entry_y"));rooms.put(d.room,d);}
        }
        worker.scheduleWithFixedDelay(WorldDungeons::recover,500,500,TimeUnit.MILLISECONDS);
    }
    static void stop(){worker.shutdownNow();transfers.clear();}
    private static void recover(){
        syncBodies();
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();Statement s=c.createStatement();ResultSet r=s.executeQuery("SELECT p.user_id,n.room_id FROM world_rpg_profiles p JOIN world_nitro_presence n ON n.user_id=p.user_id JOIN world_dungeons d ON d.room_id=n.room_id WHERE p.health<=0")){
            while(r.next()){
                Habbo u=Emulator.getGameEnvironment().getHabboManager().getHabbo(r.getInt(1));Dungeon d=rooms.get(r.getInt(2));
                if(u==null||!u.isOnline()||d==null||u.getHabboInfo().getCurrentRoom()==null||u.getHabboInfo().getCurrentRoom().getId()!=d.room)continue;
                try(PreparedStatement q=c.prepareStatement("UPDATE world_rpg_profiles SET health=max_health,mana=max_mana,power_mask=0,power_until=0 WHERE user_id=? AND health<=0")){q.setInt(1,u.getHabboInfo().getId());if(q.executeUpdate()!=1)continue;}
                u.whisper("El guardián te ha derrotado. Regresas a la puerta del castillo.");transfer(u,d.source,d.x,d.y+1);
            }
        }catch(Exception e){Emulator.getLogging().logErrorLine("[HittyDungeon] Recuperación: "+e);}
    }
    /** Move native collision together with the overlay, without rebuilding the room. */
    private static void syncBodies(){
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();Statement s=c.createStatement();ResultSet rows=s.executeQuery("SELECT e.room_id,e.id,e.x,e.y,e.move_started FROM world_enemies e JOIN world_dungeons d ON d.room_id=e.room_id WHERE e.kind='demonmonkey'")){
            while(rows.next()){
                int roomId=rows.getInt(1),enemy=rows.getInt(2),x=rows.getInt(3),y=rows.getInt(4);double started=rows.getDouble(5);
                Room room=Emulator.getGameEnvironment().getRoomManager().getRoom(roomId);if(room==null||!room.isLoaded())continue;
                List<int[]> body=new ArrayList<>();try(PreparedStatement q=c.prepareStatement("SELECT item_id,dx,dy FROM world_dungeon_body WHERE room_id=?")){q.setInt(1,roomId);try(ResultSet r=q.executeQuery()){while(r.next())body.add(new int[]{r.getInt(1),r.getInt(2),r.getInt(3)});}}
                if(body.isEmpty())continue;HabboItem first=room.getHabboItem(body.get(0)[0]);if(first==null||first.getX()==x+body.get(0)[1]&&first.getY()==y+body.get(0)[2])continue;
                room.scheduledTasks.add(()->{synchronized(room.roomUnitLock){
                    HabboItem anchor=room.getHabboItem(body.get(0)[0]);if(anchor==null)return;int oldX=anchor.getX()-body.get(0)[1],oldY=anchor.getY()-body.get(0)[2];
                    if(oldX==x&&oldY==y)return;
                    // The PHP position can be up to one presence poll behind a walking avatar.
                    for(Habbo u:room.getHabbos())if(Math.abs(u.getRoomUnit().getX()-x)<=BODY_RADIUS&&Math.abs(u.getRoomUnit().getY()-y)<=BODY_RADIUS){
                        try(Connection db=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=db.prepareStatement("UPDATE world_enemies SET x=?,y=?,from_x=NULL,from_y=NULL,move_started=0,next_move=UNIX_TIMESTAMP(NOW(3))+.4 WHERE id=? AND x=? AND y=? AND move_started=?")){q.setInt(1,oldX);q.setInt(2,oldY);q.setInt(3,enemy);q.setInt(4,x);q.setInt(5,y);q.setDouble(6,started);q.executeUpdate();}catch(Exception e){Emulator.getLogging().logErrorLine("[HittyDungeon] Colisión: "+e);}return;
                    }
                    THashSet<RoomTile> changed=new THashSet<>();
                    for(int[] b:body){HabboItem item=room.getHabboItem(b[0]);if(item==null)continue;changed.add(room.getLayout().getTile(item.getX(),item.getY()));WorldTileIndex.removed(room,item);item.setX((short)(x+b[1]));item.setY((short)(y+b[2]));WorldTileIndex.added(room,item);changed.add(room.getLayout().getTile(item.getX(),item.getY()));room.sendComposer(new FloorItemUpdateComposer(item).compose());}
                    changed.remove(null);room.updateTiles(changed);
                    try(Connection db=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=db.prepareStatement("UPDATE items i JOIN world_dungeon_body b ON b.item_id=i.id SET i.x=?+b.dx,i.y=?+b.dy WHERE b.room_id=?")){q.setInt(1,x);q.setInt(2,y);q.setInt(3,roomId);q.executeUpdate();}catch(Exception e){Emulator.getLogging().logErrorLine("[HittyDungeon] Cuerpo: "+e);}
                }});
            }
        }catch(Exception e){Emulator.getLogging().logErrorLine("[HittyDungeon] Movimiento: "+e);}
    }
    static boolean inFront(int x,int y,int doorX,int doorY,boolean exit){return x>=doorX&&x<=doorX+1&&y==doorY+(exit?-1:1);}
    static boolean use(MessageHandler h,int itemId){
        Habbo u=h.client.getHabbo();Room r=u.getHabboInfo().getCurrentRoom();if(r==null)return false;
        HabboItem item=r.getHabboItem(itemId);if(item==null)return false;
        for(Dungeon d:rooms.values()){
            boolean enter=r.getId()==d.source&&item.getX()==d.x&&item.getY()==d.y&&item.getBaseItem().getName().equals(d.name);
            boolean exit=r.getId()==d.room&&itemId==d.exit;if(!enter&&!exit)continue;
            h.isCancelled=true;
            if(enter&&WorldCombatGuard.blocked(u,d.room))return true;
            if(!inFront(u.getRoomUnit().getX(),u.getRoomUnit().getY(),item.getX(),item.getY(),exit)||u.getRoomUnit().isWalking()){
                u.whisper("Párate justo enfrente de la puerta y haz doble clic para "+(exit?"volver al castillo.":"entrar en la dungeon."));return true;
            }
            long now=System.currentTimeMillis();if(now-transfers.getOrDefault(u.getHabboInfo().getId(),0L)<2500)return true;
            transfers.put(u.getHabboInfo().getId(),now);
            transfer(u,exit?d.source:d.room,exit?d.x:d.entryX,exit?d.y+1:d.entryY);return true;
        }
        return false;
    }
    private static void transfer(Habbo u,int room,int x,int y){
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("INSERT INTO world_nitro_arrivals(user_id,room_id,x,y) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id),x=VALUES(x),y=VALUES(y)")){
            q.setInt(1,u.getHabboInfo().getId());q.setInt(2,room);q.setInt(3,x);q.setInt(4,y);q.executeUpdate();u.goToRoom(room);
        }catch(Exception e){u.whisper("No se pudo abrir la puerta. Inténtalo de nuevo.");Emulator.getLogging().logErrorLine("[HittyDungeon] "+e);}
    }
    static boolean exit(Habbo u){Room r=u.getHabboInfo().getCurrentRoom();Dungeon d=r==null?null:rooms.get(r.getId());if(d==null)return false;Emulator.getThreading().run(()->{if(u.isOnline())transfer(u,d.source,d.x,d.y+1);},500);return true;}
}
