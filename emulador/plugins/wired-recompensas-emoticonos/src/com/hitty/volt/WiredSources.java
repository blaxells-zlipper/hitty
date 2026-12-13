package com.hitty.volt;

import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import java.util.Collection;
import java.util.List;
import java.util.Objects;

final class WiredSources {
    private WiredSources() {}

    static Collection<HabboItem> furniture(int source, Room room, HabboItem box, List<Integer> picks, RoomUnit actor, Object[] event) {
        return switch (source) {
            case 0 -> triggeringFurniture(room,event);
            case 100 -> picks.stream().map(room::getHabboItem).filter(Objects::nonNull).toList();
            case 200 -> WiredSelector.select(room,box.getX(),box.getY(),true,false,actor,event).furniture();
            case 201 -> {
                var signal=WiredSignal.payload(event);
                yield signal==null?List.of():signal.furniture().stream().filter(item->room.getHabboItem(item.getId())==item).toList();
            }
            default -> List.of();
        };
    }

    static List<HabboItem> triggeringFurniture(Room room,Object[] event) {
        if (event!=null) for (Object value:event) {
            if (value instanceof HabboItem item && room.getHabboItem(item.getId())==item) return List.of(item);
        }
        return List.of();
    }

    static Collection<RoomUnit> avatars(int source,Room room,HabboItem box,RoomUnit actor,Object[] event) {
        return switch (source) {
            case 200 -> WiredSelector.select(room,box.getX(),box.getY(),false,true,actor,event).avatars();
            case 201 -> {
                var signal=WiredSignal.payload(event);
                yield signal==null?List.of():signal.avatars().stream().filter(RoomUnit::isInRoom).toList();
            }
            default -> actor==null?List.of():List.of(actor);
        };
    }

    static int validate(int source) {
        if (source!=0 && source!=100 && source!=200 && source!=201) throw WiredBridgeEditor.invalid();
        return source;
    }
}
