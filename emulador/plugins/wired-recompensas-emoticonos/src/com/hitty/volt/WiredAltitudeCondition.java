package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.math.BigDecimal;
import java.math.RoundingMode;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Objects;

/** Altitude in hundredths, matching PlusEMU WiredItemConditions (GPL-3.0). */
public final class WiredAltitudeCondition extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
    private static final Settings DEFAULTS = new Settings(0, 1, 100, 0, List.of());
    private volatile Settings settings = DEFAULTS;
    private record Settings(int hundredths, int comparison, int source, int quantifier, List<Integer> items) {}

    public WiredAltitudeCondition(ResultSet row, Item item) throws SQLException { super(row, item); }
    public WiredAltitudeCondition(int id, int uid, Item item, String data, int stack, int sells) {
        super(id, uid, item, data, stack, sells);
    }

    @Override public WiredConditionType getType() { return WiredConditionType.TIME_MORE_THAN; }

    @Override public boolean execute(RoomUnit unit, Room room, Object[] event) {
        if (!WiredBridgeEditor.supports(room)) return false;
        Settings config = settings;
        java.util.Collection<HabboItem> items = switch(config.source()) {
            case 100 -> config.items().stream().map(room::getHabboItem).filter(Objects::nonNull).toList();
            case 200 -> WiredSelector.select(room,getX(),getY(),true,false,unit,event).furniture();
            default -> event != null && event.length > 0 && event[0] instanceof HabboItem item && room.getHabboItem(item.getId()) == item
                ? List.of(item) : List.of();
        };
        if (config.quantifier() == 0) return !items.isEmpty() && items.stream().allMatch(item -> matches(item, config));
        return items.stream().anyMatch(item -> matches(item, config));
    }

    private static boolean matches(HabboItem item, Settings config) {
        if (!Double.isFinite(item.getZ())) return false;
        long height = BigDecimal.valueOf(item.getZ()).movePointRight(2).setScale(0,RoundingMode.HALF_UP).longValue();
        int target = config.hundredths();
        return switch (config.comparison()) {
            case 0 -> height < target;
            case 1 -> height == target;
            case 2 -> height > target;
            default -> height <= target;
        };
    }

    @Override public boolean saveData(WiredSettings nativeSettings) { return false; }
    @Override public void serializeWiredData(ServerMessage message, Room room) {}
    @Override public String getWiredData() { return editorData().toString(); }
    @Override public void onPickUp() { settings = DEFAULTS; }

    @Override public void loadWiredData(ResultSet row, Room room) throws SQLException {
        String saved = row.getString("wired_data");
        if (saved == null || saved.isBlank()) return;
        try {
            applyEditorData(new JsonParser().parse(saved).getAsJsonObject());
        } catch (RuntimeException ignored) {
            settings = DEFAULTS;
        }
    }

    @Override public void onClick(GameClient client, Room room, Object[] arguments) {
        if (client == null || !WiredBridgeEditor.canEdit(client.getHabbo(), room)) return;
        WiredBridgeEditor.open(client, this);
        activateBox(room);
    }

    @Override public JsonObject editorData() {
        Settings config = settings;
        JsonObject data = new JsonObject();
        data.addProperty("item", getId());
        data.addProperty("kind", "altitude");
        data.addProperty("height", config.hundredths() / 100.0);
        data.addProperty("comparison", config.comparison());
        data.addProperty("source", config.source());
        data.addProperty("quantifier", config.quantifier());
        JsonArray ids = new JsonArray();
        config.items().forEach(ids::add);
        data.add("items", ids);
        return data;
    }

    @Override public void applyEditorData(JsonObject input) {
        int comparison = WiredBridgeEditor.integer(input, "comparison", 0, 3);
        int quantifier = WiredBridgeEditor.integer(input, "quantifier", 0, 1);
        int source = WiredBridgeEditor.integer(input, "source", 0, 200);
        if (source != 0 && source != 100 && source != 200) throw WiredBridgeEditor.invalid();
        BigDecimal height = input.get("height").getAsBigDecimal();
        if (height.signum() < 0 || height.compareTo(BigDecimal.valueOf(80)) > 0) throw WiredBridgeEditor.invalid();
        var ids = source == 100 ? WiredBridgeEditor.furnitureIds(input) : List.<Integer>of();
        settings = new Settings(height.movePointRight(2).setScale(0,RoundingMode.HALF_UP).intValueExact(),
            comparison, source, quantifier, ids);
    }
}
