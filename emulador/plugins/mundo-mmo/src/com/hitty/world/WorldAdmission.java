package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import java.sql.*;

final class WorldAdmission {
    static boolean isWorld(Connection c, int room) throws SQLException {
        if(WorldStream.worlds.contains(room)||WorldDungeons.rooms.containsKey(room))return true;
        try(PreparedStatement q=c.prepareStatement("SELECT room_id FROM world_nitro_chunks WHERE room_id=? UNION ALL SELECT home_room_id FROM world_nitro_homes WHERE home_room_id=? LIMIT 1")) {
            q.setInt(1,room);q.setInt(2,room);try(ResultSet r=q.executeQuery()){return r.next();}
        }
    }
    static boolean enter(Habbo user,int room) throws SQLException {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection()) {
            if(!isWorld(c,room)) { release(user.getHabboInfo().getId());return true; }
            if(!WorldRpg.chosen(user.getHabboInfo().getId()))return false;
            try(Statement s=c.createStatement()) {
                try(ResultSet lock=s.executeQuery("SELECT GET_LOCK('hitty_nitro_gate',5)")){if(!lock.next()||lock.getInt(1)!=1)return false;}
                try {
                    int id=user.getHabboInfo().getId();
                    boolean present;
                    try(PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_nitro_presence WHERE user_id=?")){q.setInt(1,id);try(ResultSet r=q.executeQuery()){present=r.next();}}
                    if(!present) {
                        try(ResultSet r=s.executeQuery("SELECT COUNT(*) FROM world_nitro_presence")){r.next();if(r.getInt(1)>=100)return false;}
                        try(PreparedStatement q=c.prepareStatement("SELECT 1 FROM world_nitro_reservations WHERE user_id=? AND expires_at>NOW(6)")){q.setInt(1,id);try(ResultSet r=q.executeQuery()){if(!r.next())return false;}}
                    }
                    try(PreparedStatement q=c.prepareStatement("INSERT INTO world_nitro_presence(user_id,room_id) VALUES(?,?) ON DUPLICATE KEY UPDATE room_id=VALUES(room_id)")){q.setInt(1,id);q.setInt(2,room);q.executeUpdate();}
                    try(PreparedStatement q=c.prepareStatement("DELETE FROM world_nitro_reservations WHERE user_id=?")){q.setInt(1,id);q.executeUpdate();}
                    return true;
                } finally {s.execute("SELECT RELEASE_LOCK('hitty_nitro_gate')");}
            }
        }
    }
    static void release(int id) throws SQLException {
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();PreparedStatement q=c.prepareStatement("DELETE FROM world_nitro_presence WHERE user_id=?")){q.setInt(1,id);q.executeUpdate();}
    }
}
