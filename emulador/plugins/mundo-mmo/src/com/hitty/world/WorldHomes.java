package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.messages.outgoing.rooms.items.AddFloorItemComposer;
import java.sql.*;

/** Rental plots use inventory items and actual room furniture, never icon images. */
final class WorldHomes {
    static void protectPlot(MessageHandler handler,boolean pickup) {
        int offset=handler.packet.getBuffer().readerIndex();
        try {
            if(pickup)handler.packet.readInt();
            int item=handler.packet.readInt();
            if(WorldExploration.portals.containsKey(item)){handler.isCancelled=true;handler.client.getHabbo().whisper("Este portal permanece en el mundo. Acércate para abrir el mapa.");return;}
            Habbo user=handler.client.getHabbo();
            Room room=user.getHabboInfo().getCurrentRoom();if(room==null)return;
            try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_nitro_homes WHERE chunk_room_id=? AND (permit_item_id=? OR house_item_id=?)")) {
                q.setInt(1,room.getId());q.setInt(2,item);q.setInt(3,item);
                try(ResultSet r=q.executeQuery()) {
                    if(r.next()) {
                        handler.isCancelled=true;
                        user.whisper("La casa y su parcela permanecen en este lugar. Haz doble clic para entrar.");
                    }
                }
            }
        } catch(Exception e) {handler.isCancelled=true;Emulator.getLogging().logErrorLine("[HittyWorld] Protección de parcela: "+e.getMessage());}
        finally {handler.packet.getBuffer().readerIndex(offset);}
    }
    static void place(MessageHandler handler) {
        Habbo user=handler.client.getHabbo();
        Room room=user.getHabboInfo().getCurrentRoom();
        if(room==null)return;
        int offset=handler.packet.getBuffer().readerIndex();
        try {
            String[] parts=handler.packet.readString().split(" ");
            if(parts.length<4)return;
            HabboItem permit=user.getInventory().getItemsComponent().getHabboItem(Integer.parseInt(parts[0]));
            if(permit==null||!permit.getBaseItem().getName().equals("hblooza_spacerent5x5"))return;
            try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_nitro_chunks WHERE room_id=?")) {
                q.setInt(1,room.getId());try(ResultSet r=q.executeQuery()){if(!WorldStream.worlds.contains(room.getId())&&!r.next())return;}
            }
            handler.isCancelled=true;
            rent(user,room,permit,Integer.parseInt(parts[1]),Integer.parseInt(parts[2]));
        } catch(Exception e) {
            if(handler.isCancelled)user.whisper(e.getMessage()==null?"No se pudo colocar la parcela.":e.getMessage());
            Emulator.getLogging().logErrorLine("[HittyWorld] Parcela: "+e.getMessage());
        } finally {handler.packet.getBuffer().readerIndex(offset);}
    }

    private static synchronized void rent(Habbo user,Room room,HabboItem permit,int x,int y) throws Exception {
        boolean stream=WorldStream.worlds.contains(room.getId());int limitX=stream?WorldGeometry.width-8:40,limitY=stream?WorldGeometry.height-8:40,centerX=stream?WorldGeometry.centerX():24,centerY=stream?WorldGeometry.centerY():24;
        if(x<3||y<3||x>limitX||y>limitY)throw new IllegalArgumentException("Busca un espacio libre dentro del mundo.");
        if(Math.abs(user.getRoomUnit().getX()-x)+Math.abs(user.getRoomUnit().getY()-y)>12)throw new IllegalArgumentException("Acércate al espacio donde colocarás tu casa.");
        for(int yy=y;yy<y+5;yy++)for(int xx=x;xx<x+5;xx++) {
            if(Math.abs(xx-centerX)<=4||Math.abs(yy-centerY)<=4)throw new IllegalArgumentException("Deja la plaza y los caminos libres.");
            for(HabboItem item:room.getItemsAt(xx,yy)) {
                String name=item.getBaseItem().getName();
                if(!java.util.Set.of("country_grass","country_soil","kasja_sghibli_l_dirt","xmas11_stonefloor","fantasy_c22_cobblestonefloor","sandrug","sand_path","tiki_sand","wildwest_floor2","xmas_c15_snow","archi_23_floor_tile_01","archi_23_grass_patch_tile_01","archi_23_pebbles_floor_01").contains(name))throw new IllegalArgumentException("La parcela necesita 5 × 5 casillas libres.");
            }
        }
        int houseId;
        int uid=user.getHabboInfo().getId();
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();Statement s=c.createStatement()) {
            try(ResultSet r=s.executeQuery("SELECT GET_LOCK('hitty_world_plots',5)")){if(!r.next()||r.getInt(1)!=1)throw new IllegalStateException("Inténtalo otra vez.");}
            try {
                c.setAutoCommit(false);
                try(PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_nitro_homes WHERE user_id=? OR (chunk_room_id=? AND x<? AND x+5>? AND y<? AND y+5>?) FOR UPDATE")) {
                    q.setInt(1,uid);q.setInt(2,room.getId());q.setInt(3,x+5);q.setInt(4,x);q.setInt(5,y+5);q.setInt(6,y);
                    try(ResultSet r=q.executeQuery()){if(r.next())throw new IllegalArgumentException("Ya tienes casa o este espacio está alquilado.");}
                }
                int home=0;
                try(PreparedStatement q=c.prepareStatement("SELECT r.id FROM rooms r JOIN users_settings u ON u.home_room=r.id WHERE u.user_id=? AND r.owner_id=?")) {
                    q.setInt(1,uid);q.setInt(2,uid);try(ResultSet r=q.executeQuery()){if(r.next())home=r.getInt(1);}
                }
                if(home==0) {
                    try(PreparedStatement q=c.prepareStatement("INSERT INTO rooms(owner_id,owner_name,name,description,model,state,users_max,is_public) SELECT id,username,CONCAT('Casa de ',username),'Casa en Hitty World','model_a','open',25,'0' FROM users WHERE id=?",Statement.RETURN_GENERATED_KEYS)) {
                        q.setInt(1,uid);q.executeUpdate();try(ResultSet r=q.getGeneratedKeys()){r.next();home=r.getInt(1);}
                    }
                    try(PreparedStatement q=c.prepareStatement("UPDATE users_settings SET home_room=? WHERE user_id=?")){q.setInt(1,home);q.setInt(2,uid);q.executeUpdate();}
                }
                try(PreparedStatement q=c.prepareStatement("UPDATE items SET room_id=?,x=?,y=?,z=0,rot=0,extra_data=? WHERE id=? AND user_id=? AND room_id=0")) {
                    q.setInt(1,room.getId());q.setInt(2,x);q.setInt(3,y);
                    q.setString(4,uid+":2147483647");q.setInt(5,permit.getId());q.setInt(6,uid);
                    if(q.executeUpdate()!=1)throw new IllegalArgumentException("La parcela ya no está en tu inventario.");
                }
                try(PreparedStatement q=c.prepareStatement("INSERT INTO items(user_id,room_id,item_id,x,y,z,rot) SELECT u.id,?,b.id,?,?,0,0 FROM items_base b JOIN users u ON u.username='HittyAdmin' WHERE b.item_name='irinc_everland_mushroomhouse' LIMIT 1",Statement.RETURN_GENERATED_KEYS)) {
                    q.setInt(1,room.getId());q.setInt(2,x+1);q.setInt(3,y+1);if(q.executeUpdate()!=1)throw new IllegalStateException("Falta el furni de casa.");
                    try(ResultSet r=q.getGeneratedKeys()){r.next();houseId=r.getInt(1);}
                }
                try(PreparedStatement q=c.prepareStatement("INSERT INTO world_nitro_homes(user_id,home_room_id,chunk_room_id,x,y,permit_item_id,house_item_id) VALUES(?,?,?,?,?,?,?)")) {
                    q.setInt(1,uid);q.setInt(2,home);q.setInt(3,room.getId());q.setInt(4,x);q.setInt(5,y);q.setInt(6,permit.getId());q.setInt(7,houseId);q.executeUpdate();
                }
                c.commit();
            } catch(Exception e){c.rollback();throw e;}
            finally {c.setAutoCommit(true);s.execute("SELECT RELEASE_LOCK('hitty_world_plots')");}
        }
        user.removeFurniture(permit);
        permit=Emulator.getGameEnvironment().getItemManager().loadHabboItem(permit.getId());
        HabboItem house=Emulator.getGameEnvironment().getItemManager().loadHabboItem(houseId);
        for(HabboItem item:new HabboItem[]{permit,house}) {
            room.addHabboItem(item);item.onPlace(room);
            for(RoomTile tile:item.getOccupyingTiles(room.getLayout()))room.updateTile(tile);
            room.sendComposer(new AddFloorItemComposer(item,item==permit?user.getHabboInfo().getUsername():"HittyAdmin").compose());
        }
        user.whisper("Tu casa está lista. Haz doble clic para entrar; sal por la puerta para volver a tu parcela.");
    }

    static void use(MessageHandler handler) {
        int offset=handler.packet.getBuffer().readerIndex();
        try {
            int item=handler.packet.readInt();
            if(WorldDungeons.use(handler,item))return;
            if(WorldExploration.usePortal(handler,item))return;
            Habbo user=handler.client.getHabbo();Room room=user.getHabboInfo().getCurrentRoom();if(room==null)return;
            try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT home_room_id,x,y FROM world_nitro_homes WHERE chunk_room_id=? AND (house_item_id=? OR permit_item_id=?)")) {
                q.setInt(1,room.getId());q.setInt(2,item);q.setInt(3,item);
                try(ResultSet r=q.executeQuery()) {
                    if(!r.next())return;handler.isCancelled=true;
                    int home=r.getInt(1),x=r.getInt(2),y=r.getInt(3)+4;
                    user.getRoomUnit().setGoalLocation(room.getLayout().getTile((short)x,(short)y));
                    visit(user,room.getId(),home,x,y,120);
                }
            }
        } catch(Exception e){Emulator.getLogging().logErrorLine("[HittyWorld] Entrada de casa: "+e.getMessage());}
        finally {handler.packet.getBuffer().readerIndex(offset);}
    }
    private static void visit(Habbo user,int source,int home,int x,int y,int attempts) {
        Emulator.getThreading().run(()->{
            Room current=user.getHabboInfo().getCurrentRoom();
            if(!user.isOnline()||current==null||current.getId()!=source)return;
            if(Math.abs(user.getRoomUnit().getX()-x)+Math.abs(user.getRoomUnit().getY()-y)<=1)user.goToRoom(home);
            else if(attempts>0)visit(user,source,home,x,y,attempts-1);
        },500);
    }
    static void exit(Habbo user) {
        Room room=user.getHabboInfo().getCurrentRoom();if(room==null)return;
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT chunk_room_id,x,y FROM world_nitro_homes WHERE home_room_id=?")) {
            q.setInt(1,room.getId());try(ResultSet r=q.executeQuery()) {
                if(!r.next())return;int target=r.getInt(1),x=r.getInt(2),y=r.getInt(3)+4;
                Emulator.getThreading().run(()->{
                    if(!user.isOnline())return;
                    try(Connection arrival=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q2=arrival.prepareStatement("INSERT INTO world_nitro_arrivals(user_id,room_id,x,y) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id),x=VALUES(x),y=VALUES(y)")) {
                        q2.setInt(1,user.getHabboInfo().getId());q2.setInt(2,target);q2.setInt(3,x);q2.setInt(4,y);q2.executeUpdate();
                        // The door closes Nitro's active session. Forward first
                        // so the client opens a new native room session.
                        user.goToRoom(target);
                    } catch(Exception e){Emulator.getLogging().logErrorLine("[HittyWorld] Retorno de casa: "+e.getMessage());}
                },500);
            }
        } catch(Exception e){Emulator.getLogging().logErrorLine("[HittyWorld] Salida de casa: "+e.getMessage());}
    }
}
