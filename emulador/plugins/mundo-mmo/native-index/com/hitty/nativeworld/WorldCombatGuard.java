package com.hitty.nativeworld;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import java.sql.*;

/** Before native entry unloads the current room. No rank bypass. */
public final class WorldCombatGuard {
    public static boolean blocked(Habbo user,int destination){
        if(user==null)return false;
        Room room=user.getHabboInfo().getCurrentRoom();
        if(room==null||room.getId()==destination||!WorldTileIndex.handles(room))return false;
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement(
            "SELECT 1 FROM world_rpg_profiles r JOIN world_enemies e ON e.room_id=? AND e.health>0 AND e.kind IN('gnome','monsterplant') WHERE r.user_id=? AND r.health>0 AND (e.target_user_id=r.user_id OR (e.target_user_id IS NULL AND ABS(e.x-?)<=2 AND ABS(e.y-?)<=2)) LIMIT 1")){
            q.setInt(1,room.getId());q.setInt(2,user.getHabboInfo().getId());q.setInt(3,user.getRoomUnit().getX());q.setInt(4,user.getRoomUnit().getY());
            try(ResultSet r=q.executeQuery()){if(!r.next())return false;}
            user.whisper("No puedes cambiar de sala mientras un enemigo te persigue. Termina el combate.");
            return true;
        }catch(SQLException e){Emulator.getLogging().logErrorLine("[HittyCombat] Salida: "+e.getMessage());return true;}
    }
    public static void disconnect(Habbo user){
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection()){
            try(PreparedStatement q=c.prepareStatement("UPDATE world_enemies SET target_user_id=NULL WHERE target_user_id=?")){q.setInt(1,user.getHabboInfo().getId());q.executeUpdate();}
            try(PreparedStatement q=c.prepareStatement("UPDATE world_last_positions SET updated_at=NOW()-INTERVAL 16 SECOND WHERE user_id=?")){q.setInt(1,user.getHabboInfo().getId());q.executeUpdate();}
        }catch(SQLException e){Emulator.getLogging().logErrorLine("[HittyCombat] Desconexión: "+e.getMessage());}
    }
}
