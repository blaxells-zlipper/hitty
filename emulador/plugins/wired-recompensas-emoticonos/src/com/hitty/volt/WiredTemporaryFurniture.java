package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.items.FurnitureType;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.items.interactions.InteractionDefault;
import com.eu.habbo.habbohotel.rooms.FurnitureMovementError;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.outgoing.rooms.items.AddFloorItemComposer;
import com.eu.habbo.messages.outgoing.rooms.items.AddWallItemComposer;
import com.eu.habbo.messages.outgoing.rooms.items.RemoveFloorItemComposer;
import com.eu.habbo.messages.outgoing.rooms.items.RemoveWallItemComposer;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.Comparator;
import java.util.List;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

final class WiredTemporaryFurniture {
    private static final int LIMIT = 100;
    private static final Pattern WALL = Pattern.compile(":w=(-?\\d+),(-?\\d+) l=(-?\\d+),(-?\\d+) ([lr])");

    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_act_place_furni", Place.class));
        items.addItemInteraction(new ItemInteraction("wf_act_remove_furni", Remove.class));
    }

    static final class Copy extends InteractionDefault {
        final int template;
        Copy(int id, HabboItem origin) {
            super(id, origin.getUserId(), origin.getBaseItem(), origin.getExtradata(), 0, 0);
            template = origin.getId();
        }
        @Override public void run() { }
    }

    private static List<HabboItem> targets(HabboItem box, WiredStackTools.Config config, RoomUnit actor, Room room, Object[] event) {
        if (config.option() == 0) return config.items().stream().map(room::getHabboItem).filter(java.util.Objects::nonNull).toList();
        if (config.option() == 1) return WiredSelector.select(room, box.getX(), box.getY(), true, false, actor, event)
            .furniture().stream().sorted(Comparator.comparingInt(HabboItem::getId)).limit(20).toList();
        return event != null && event.length > 0 && event[0] instanceof HabboItem item && room.getHabboItem(item.getId()) == item
            ? List.of(item) : List.of();
    }

    private static int slot(Room room) {
        for (int index = 0; index < LIMIT; index++) {
            int id = Integer.MAX_VALUE - index;
            if (room.getHabboItem(id) == null) return id;
        }
        return 0;
    }

    private static boolean place(Room room, HabboItem origin, int dx, int dy) {
        if (origin instanceof Copy || !origin.getBaseItem().getInteractionType().getType().equals(InteractionDefault.class)) return false;
        int id = slot(room);
        if (id == 0) return false;
        Copy copy = new Copy(id, origin);
        copy.setRoomId(room.getId());
        copy.setRotation(origin.getRotation());
        String owner = room.getFurniOwnerName(origin.getUserId());
        if (owner == null) owner = room.getOwnerName();
        if (origin.getBaseItem().getType() == FurnitureType.WALL) {
            Matcher wall = WALL.matcher(origin.getWallPosition());
            if (!wall.matches()) return false;
            int x = Integer.parseInt(wall.group(1)) + dx, y = Integer.parseInt(wall.group(2)) + dy;
            if (x < 0 || y < 0 || x > Short.MAX_VALUE || y > Short.MAX_VALUE ||
                room.getLayout().getTile((short)x, (short)y) == null) return false;
            copy.setWallPosition(":w=" + x + "," + y + " l=" + wall.group(3) + "," + wall.group(4) + " " + wall.group(5));
            room.addHabboItem(copy);
            room.sendComposer(new AddWallItemComposer(copy, owner).compose());
            return true;
        }
        if (origin.getBaseItem().getType() != FurnitureType.FLOOR) return false;
        var tile = room.getLayout().getTile((short)(origin.getX() + dx), (short)(origin.getY() + dy));
        if (tile == null || room.furnitureFitsAt(tile, copy, copy.getRotation()) != FurnitureMovementError.NONE) return false;
        copy.setX(tile.x);
        copy.setY(tile.y);
        copy.setZ(room.getStackHeight(tile.x, tile.y, true, copy));
        if (!Double.isFinite(copy.getZ()) || copy.getZ() > 40) return false;
        room.addHabboItem(copy);
        for (var affected : copy.getOccupyingTiles(room.getLayout())) room.updateTile(affected);
        room.sendComposer(new AddFloorItemComposer(copy, owner).compose());
        return true;
    }

    public static final class Place extends WiredStackTools.Effect {
        public Place(ResultSet row, Item item) throws SQLException { super(row, item, "temporary-place"); }
        public Place(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, "temporary-place"); }
        @Override public void applyEditorData(com.google.gson.JsonObject data) {
            var text = data.get("text").getAsString();
            if (!text.isBlank() && !text.matches("-?[0-9]{1,2},-?[0-9]{1,2}")) throw WiredBridgeEditor.invalid();
            super.applyEditorData(data);
        }
        @Override public boolean execute(RoomUnit actor, Room room, Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current = config();
            var offsets = current.text().isBlank() ? new String[]{"0", "0"} : current.text().split(",");
            boolean changed = false;
            synchronized (room) {
                for (var origin : targets(this, current, actor, room, event))
                    changed |= place(room, origin, Integer.parseInt(offsets[0]), Integer.parseInt(offsets[1]));
            }
            return changed;
        }
    }

    public static final class Remove extends WiredStackTools.Effect {
        public Remove(ResultSet row, Item item) throws SQLException { super(row, item, "temporary-remove"); }
        public Remove(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, "temporary-remove"); }
        @Override public boolean execute(RoomUnit actor, Room room, Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current = config();
            var selected = targets(this, current, actor, room, event);
            boolean changed = false;
            synchronized (room) {
                var copies = new java.util.ArrayList<HabboItem>(room.getFloorItems());
                copies.addAll(room.getWallItems());
                for (var item : copies) {
                    if (!(item instanceof Copy copy) ||
                        !selected.contains(copy) && !(current.option() == 0 && current.items().contains(copy.template))) continue;
                    room.removeHabboItem(copy);
                    if (copy.getBaseItem().getType() == FurnitureType.WALL) {
                        room.sendComposer(new RemoveWallItemComposer(copy).compose());
                    } else {
                        for (var tile : copy.getOccupyingTiles(room.getLayout())) room.updateTile(tile);
                        room.sendComposer(new RemoveFloorItemComposer(copy, true).compose());
                    }
                    changed = true;
                }
            }
            return changed;
        }
    }
}
