package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.outgoing.inventory.AddHabboItemComposer;
import com.eu.habbo.messages.outgoing.inventory.RemoveHabboItemComposer;
import com.eu.habbo.messages.outgoing.users.UserCreditsComposer;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

final class WiredChestStore {
    private WiredChestStore() {}

    record Stock(int credits, int items, Map<Integer,Integer> byType) {}
    record Terms(int deposit, int withdraw, int receiveCount, int receiveType, List<Integer> offer, int offerType) {}

    static void initialize() throws SQLException {
        try (var db = connect(); var stmt = db.createStatement()) {
            stmt.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_volt_wired_chest (
                    item_id INT PRIMARY KEY,
                    owner_id INT NOT NULL,
                    credits INT UNSIGNED NOT NULL DEFAULT 0
                ) ENGINE=InnoDB
                """);
            stmt.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_volt_wired_chest_log (
                    id BIGINT AUTO_INCREMENT PRIMARY KEY,
                    room_id INT NOT NULL, user_id INT NOT NULL, source_id INT NOT NULL,
                    coin_box INT NOT NULL, furniture_box INT NOT NULL,
                    credits_in INT NOT NULL, credits_out INT NOT NULL,
                    items_in VARCHAR(250) NOT NULL, items_out VARCHAR(250) NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX by_room(room_id,id)
                ) ENGINE=InnoDB
                """);
        }
    }

    private static Connection connect() throws SQLException {
        return Emulator.getDatabase().getDataSource().getConnection();
    }

    private static PreparedStatement query(Connection db, String sql, Object... values) throws SQLException {
        var stmt = db.prepareStatement(sql);
        try {
            for (int index = 0; index < values.length; index++) stmt.setObject(index+1, values[index]);
            return stmt;
        } catch (SQLException error) {
            stmt.close();
            throw error;
        }
    }

    private static int update(Connection db, String sql, Object... values) throws SQLException {
        try (var stmt = query(db, sql, values)) { return stmt.executeUpdate(); }
    }

    private static int count(Connection db, String sql, Object... values) throws SQLException {
        try (var stmt = query(db, sql, values); var rows = stmt.executeQuery()) {
            return rows.next() ? rows.getInt(1) : 0;
        }
    }

    static Stock stock(WiredChest.Chest box) throws SQLException {
        try (var db = connect()) {
            if (box.coins) {
                int amount = count(db,"SELECT credits FROM hitty_volt_wired_chest WHERE item_id=? AND owner_id=?",box.getId(),box.getUserId());
                return new Stock(amount,0,Map.of());
            }
            var counts = new HashMap<Integer,Integer>();
            int total = 0;
            try (var stmt = query(db,"SELECT item_id,COUNT(*) FROM items WHERE room_id=? GROUP BY item_id",-box.getId());
                 var rows = stmt.executeQuery()) {
                while (rows.next()) {
                    int amount = rows.getInt(2);
                    counts.put(rows.getInt(1),amount);
                    total += amount;
                }
            }
            return new Stock(0,total,Map.copyOf(counts));
        }
    }

    private static void lockChest(Connection db, Room room, WiredChest.Chest box) throws SQLException {
        if (box == null) return;
        try (var stmt = query(db,"SELECT user_id FROM items WHERE id=? AND room_id=? FOR UPDATE",box.getId(),room.getId());
             var rows = stmt.executeQuery()) {
            if (!rows.next() || rows.getInt(1)!=box.getUserId()) throw WiredChest.refused("El cofre ya no está disponible.");
        }
    }

    static void move(Room room, Habbo player, int source, WiredChest.Chest coins, WiredChest.Chest furni, Terms terms) throws SQLException {
        int uid = player.getHabboInfo().getId();
        var inventory = player.getInventory().getItemsComponent();
        int credits = player.getHabboInfo().getCredits();
        int nextCredits = credits;
        var offered = new ArrayList<HabboItem>();
        var received = new ArrayList<HabboItem>();
        if (terms.deposit() > credits) throw WiredChest.refused("Créditos insuficientes.");
        if ((terms.deposit()!=0 || terms.withdraw()!=0) && coins==null ||
            (!terms.offer().isEmpty() || terms.receiveCount()!=0) && furni==null) throw WiredChest.refused("Falta un cofre compatible.");
        for (int id : terms.offer()) {
            var item = inventory.getHabboItem(id);
            if (item == null || item.getRoomId()!=0 || item.getUserId()!=uid || !item.getBaseItem().allowTrade()
                || item instanceof com.eu.habbo.habbohotel.items.interactions.InteractionWired)
                throw WiredChest.refused("Hay un mueble que ya no puedes ofrecer.");
            if (terms.offerType()!=0 && item.getBaseItem().getId()!=terms.offerType()) throw WiredChest.refused("El tipo de mueble ofrecido no coincide.");
            offered.add(item);
        }
        try (var db = connect()) {
            db.setAutoCommit(false);
            try {
                try (var stmt = query(db,"SELECT id FROM users WHERE id=? FOR UPDATE",uid); var row=stmt.executeQuery()) {
                    if (!row.next()) throw WiredChest.refused("No se encontró tu cuenta.");
                }
                if (coins!=null && furni!=null && furni.getId()<coins.getId()) {
                    lockChest(db,room,furni);
                    lockChest(db,room,coins);
                } else {
                    lockChest(db,room,coins);
                    lockChest(db,room,furni);
                }
                if (coins!=null) {
                    update(db,"INSERT IGNORE INTO hitty_volt_wired_chest(item_id,owner_id) VALUES (?,?)",coins.getId(),coins.getUserId());
                    int balance = count(db,"SELECT credits FROM hitty_volt_wired_chest WHERE item_id=? AND owner_id=? FOR UPDATE",coins.getId(),coins.getUserId());
                    long next=(long)balance+terms.deposit()-terms.withdraw();
                    long wallet=(long)credits-terms.deposit()+terms.withdraw();
                    if (terms.withdraw()>balance || next>coins.capacity() || wallet>Integer.MAX_VALUE)
                        throw WiredChest.refused("El saldo o la capacidad del cofre es insuficiente.");
                    nextCredits=(int)wallet;
                    update(db,"UPDATE hitty_volt_wired_chest SET credits=? WHERE item_id=? AND owner_id=?",next,coins.getId(),coins.getUserId());
                    update(db,"UPDATE users SET credits=? WHERE id=?",nextCredits,uid);
                }
                if (furni!=null) {
                    String filter = terms.receiveType()==0 ? "" : " AND item_id=?";
                    Object[] args = terms.receiveType()==0 ? new Object[]{-furni.getId(),terms.receiveCount()} :
                        new Object[]{-furni.getId(),terms.receiveType(),terms.receiveCount()};
                    try (var stmt = query(db,"SELECT * FROM items WHERE room_id=?"+filter+" ORDER BY id LIMIT ? FOR UPDATE",args);
                         var rows = stmt.executeQuery()) {
                        while (rows.next()) {
                            var item = Emulator.getGameEnvironment().getItemManager().loadHabboItem(rows);
                            if (item==null) throw WiredChest.refused("No se pudo recuperar un mueble del cofre.");
                            received.add(item);
                        }
                    }
                    if (received.size()!=terms.receiveCount()) throw WiredChest.refused("El cofre no tiene los muebles requeridos.");
                    int stored = count(db,"SELECT COUNT(*) FROM items WHERE room_id=?",-furni.getId());
                    if (stored+offered.size()-received.size()>furni.capacity()) throw WiredChest.refused("El cofre está lleno.");
                    for (var item : offered)
                        if (update(db,"UPDATE items SET room_id=? WHERE id=? AND room_id=0 AND user_id=?",-furni.getId(),item.getId(),uid)!=1)
                            throw WiredChest.refused("Uno de tus muebles cambió de lugar.");
                    for (var item : received)
                        if (update(db,"UPDATE items SET room_id=0,user_id=? WHERE id=? AND room_id=?",uid,item.getId(),-furni.getId())!=1)
                            throw WiredChest.refused("El contenido del cofre cambió.");
                }
                update(db,"INSERT INTO hitty_volt_wired_chest_log(room_id,user_id,source_id,coin_box,furniture_box,credits_in,credits_out,items_in,items_out) VALUES (?,?,?,?,?,?,?,?,?)",
                    room.getId(),uid,source,coins==null?0:coins.getId(),furni==null?0:furni.getId(),terms.deposit(),terms.withdraw(),
                    ids(offered),ids(received));
                db.commit();
            } catch (SQLException | RuntimeException error) {
                db.rollback();
                throw error;
            }
        }
        if (nextCredits!=credits) {
            player.getHabboInfo().setCredits(nextCredits);
            player.getClient().sendResponse(new UserCreditsComposer(player));
        }
        for (var item : offered) {
            inventory.removeHabboItem(item);
            item.setRoomId(-furni.getId());
            player.getClient().sendResponse(new RemoveHabboItemComposer(item.getId()));
        }
        for (var item : received) {
            item.setRoomId(0);
            item.setUserId(uid);
            inventory.addItem(item);
            player.getClient().sendResponse(new AddHabboItemComposer(item));
        }
    }

    private static String ids(List<HabboItem> items) {
        return String.join(",",items.stream().map(item -> Integer.toString(item.getId())).toList());
    }
}
