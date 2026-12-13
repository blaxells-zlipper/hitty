package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.messages.incoming.MessageHandler;
import java.sql.Connection;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.Set;
import java.util.concurrent.ConcurrentHashMap;

/** Outdoor furniture is scenery for every rank; homes remain ordinary rooms. */
final class WorldFurniture {
    static final Set<Integer> chunks=ConcurrentHashMap.newKeySet();

    static void init() throws SQLException {
        chunks.clear();
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();
            ResultSet r=c.createStatement().executeQuery("SELECT room_id FROM world_nitro_chunks")) {
            while(r.next())chunks.add(r.getInt(1));
        }
    }

    static void protect(MessageHandler handler) {
        Room room=handler.client.getHabbo().getHabboInfo().getCurrentRoom();
        if(room!=null&&(WorldStream.worlds.contains(room.getId())||chunks.contains(room.getId())))
            handler.isCancelled=true;
    }
}
