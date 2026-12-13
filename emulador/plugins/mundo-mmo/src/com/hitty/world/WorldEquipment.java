package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.outgoing.users.UpdateUserLookComposer;
import com.eu.habbo.messages.outgoing.users.UserCreditsComposer;
import com.eu.habbo.messages.outgoing.rooms.users.RoomUserDataComposer;
import java.sql.*;

/** Live currency stays owned by Arcturus; PHP never edits an online wallet. */
final class WorldEquipment {
    static void tick(Connection c) throws SQLException {
        try(Statement q=c.createStatement();ResultSet rows=q.executeQuery("SELECT id,user_id FROM world_equipment_purchases WHERE status='pending' ORDER BY id LIMIT 30")){
            while(rows.next())purchase(rows.getLong(1),rows.getInt(2));
        }
        try(Statement q=c.createStatement();ResultSet rows=q.executeQuery("SELECT e.user_id,e.figure FROM world_equipment_state e JOIN users u ON u.id=e.user_id WHERE u.online='1'")){
            while(rows.next()){
                Habbo u=Emulator.getGameEnvironment().getHabboManager().getHabbo(rows.getInt(1));
                if(u==null||!u.isOnline())continue;String figure=rows.getString(2);
                if(figure.equals(u.getHabboInfo().getLook()))continue;
                u.getHabboInfo().setLook(figure);u.getHabboInfo().run();
                u.getClient().sendResponse(new UpdateUserLookComposer(u));
                if(u.getHabboInfo().getCurrentRoom()!=null)u.getHabboInfo().getCurrentRoom().sendComposer(new RoomUserDataComposer(u).compose());
            }
        }
    }
    private static void purchase(long id,int uid) {
        Habbo u=Emulator.getGameEnvironment().getHabboManager().getHabbo(uid);
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){
            c.setAutoCommit(false);
            try(PreparedStatement q=c.prepareStatement("SELECT p.*,d.price,d.name,d.slot,d.category,d.gender FROM world_equipment_purchases p JOIN world_equipment_products d ON d.product_key=p.product_key WHERE p.id=? AND p.status='pending' FOR UPDATE")){
                q.setLong(1,id);try(ResultSet r=q.executeQuery()){
                    if(!r.next()){c.rollback();return;}
                    String error=null;int price=r.getInt("price");
                    if(u==null||!u.isOnline())error="Entra al mundo antes de comprar.";
                    else if(u.getHabboInfo().getCurrentRoom()==null||!WorldStream.worlds.contains(u.getHabboInfo().getCurrentRoom().getId()))error="Compra tus atuendos desde el mundo abierto.";
                    else if(!r.getString("gender").equals("U")&&!r.getString("gender").equals(u.getHabboInfo().getGender().name()))error="Prenda incompatible con tu personaje.";
                    else if(u.getHabboInfo().getCredits()<price)error="No tienes suficientes créditos.";
                    try(PreparedStatement count=c.prepareStatement("SELECT COUNT(*) FROM world_equipment_owned WHERE user_id=?")){count.setInt(1,uid);try(ResultSet n=count.executeQuery()){n.next();if(n.getInt(1)>=1000)error="Tu inventario está lleno (1000 objetos).";}}
                    if(error==null){
                        try(PreparedStatement insert=c.prepareStatement("INSERT INTO world_equipment_owned(user_id,product_key,name,slot,category,figure) VALUES(?,?,?,?,?,?)")){
                            insert.setInt(1,uid);insert.setString(2,r.getString("product_key"));insert.setString(3,r.getString("name"));insert.setString(4,r.getString("slot"));insert.setString(5,r.getString("category"));insert.setString(6,r.getString("figure"));insert.executeUpdate();
                        }
                        try(PreparedStatement balance=c.prepareStatement("UPDATE users SET credits=? WHERE id=?")){balance.setInt(1,u.getHabboInfo().getCredits()-price);balance.setInt(2,uid);balance.executeUpdate();}
                    }
                    try(PreparedStatement finish=c.prepareStatement("UPDATE world_equipment_purchases SET status=?,message=? WHERE id=?")){finish.setString(1,error==null?"done":"rejected");finish.setString(2,error==null?"Compra completada.":error);finish.setLong(3,id);finish.executeUpdate();}
                    c.commit();
                    if(error==null){u.getHabboInfo().addCredits(-price);u.getClient().sendResponse(new UserCreditsComposer(u));}
                }
            }catch(Exception e){c.rollback();throw e;}
        }catch(Exception e){Emulator.getLogging().logErrorLine("[HittyEquipment] "+e);}
    }
    static boolean locked(int uid) {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_equipment_state WHERE user_id=?")){q.setInt(1,uid);try(ResultSet r=q.executeQuery()){return r.next();}}
        catch(SQLException e){return true;}
    }
}
