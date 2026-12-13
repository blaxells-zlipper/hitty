package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.rooms.RoomUnitType;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.function.Predicate;

/** Actor predicates from PlusEMU WiredModernCondition (GPL-3.0). */
public abstract class WiredActorCondition extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
    private final Kind kind;
    private volatile Selection selection;
    private record Selection(int value, int subject, int quantifier, String name) {}
    private enum Kind {
        DIRECTION("actor-direction", 255, 0, false, WiredConditionType.MATCH_SSHOT),
        MISSING_HANDITEM("missing-handitem", 0, 1, true, WiredConditionType.ACTOR_HAS_HANDITEM),
        TRIGGERER("triggerer", 1, 0, false, WiredConditionType.ACTOR_IN_GROUP),
        NOT_TRIGGERER("not-triggerer", 1, 0, true, WiredConditionType.NOT_ACTOR_IN_GROUP);

        final String editor;
        final int value, quantifier;
        final boolean negative;
        final WiredConditionType nativeType;

        Kind(String editor, int value, int quantifier, boolean negative, WiredConditionType nativeType) {
            this.editor = editor;
            this.value = value;
            this.quantifier = quantifier;
            this.negative = negative;
            this.nativeType = nativeType;
        }

        boolean checksIdentity() { return this == TRIGGERER || this == NOT_TRIGGERER; }
    }

    private WiredActorCondition(ResultSet row, Item item, Kind kind) throws SQLException {
        super(row, item);
        this.kind = kind;
        selection = defaults();
    }

    private WiredActorCondition(int id, int user, Item item, String data, int stack, int sells, Kind kind) {
        super(id, user, item, data, stack, sells);
        this.kind = kind;
        selection = defaults();
    }

    private Selection defaults() { return new Selection(kind.value, 0, kind.quantifier, ""); }

    @Override public WiredConditionType getType() { return kind.nativeType; }

    @Override public boolean execute(RoomUnit unit, Room room, Object[] event) {
        if (!WiredBridgeEditor.supports(room)) return false;
        Selection config = selection;
        Predicate<RoomUnit> matches = switch (kind) {
            case DIRECTION -> actor -> (config.value() & (1 << actor.getBodyRotation().getValue())) != 0;
            case MISSING_HANDITEM -> actor -> actor.getHandItem() == config.value();
            default -> actor -> matchesIdentity(room, actor, config);
        };
        boolean result;
        if (config.subject() == 0) {
            result = unit != null && matches.test(unit);
        } else {
            boolean found = false;
            var candidates = config.subject() == 200 ? WiredSelector.select(room,getX(),getY(),false,true,unit,event).avatars() : room.getRoomUnits();
            for (RoomUnit actor : candidates) {
                if (!actor.isInRoom()) continue;
                found = true;
                boolean match = matches.test(actor);
                if (config.quantifier() == 0 && !match) return kind.negative;
                if (config.quantifier() != 0 && match) return !kind.negative;
            }
            result = config.quantifier() == 0 && found;
        }
        return kind.negative != result;
    }

    private static boolean matchesIdentity(Room room, RoomUnit actor, Selection config) {
        RoomUnitType type = actor.getRoomUnitType();
        int mask = type == RoomUnitType.PET ? 2 : type == RoomUnitType.BOT ? 4 : 1;
        if ((config.value() & mask) == 0) return false;
        if (config.name().isEmpty()) return true;
        if (type == RoomUnitType.PET) {
            var pet = room.getPet(actor);
            return pet != null && config.name().equalsIgnoreCase(pet.getName());
        }
        if (type == RoomUnitType.BOT) {
            var bot = room.getBot(actor);
            return bot != null && config.name().equalsIgnoreCase(bot.getName());
        }
        var player = room.getHabbo(actor);
        return player != null && config.name().equals(player.getHabboInfo().getUsername());
    }

    @Override public boolean saveData(WiredSettings settings) { return false; }
    @Override public void serializeWiredData(ServerMessage message, Room room) {}
    @Override public String getWiredData() { return editorData().toString(); }

    @Override public void loadWiredData(ResultSet row, Room room) throws SQLException {
        String saved = row.getString("wired_data");
        if (saved == null || saved.isBlank()) return;
        try {
            applyEditorData(new JsonParser().parse(saved).getAsJsonObject());
        } catch (RuntimeException ignored) {
            selection = defaults();
        }
    }

    @Override public void onClick(GameClient client, Room room, Object[] arguments) {
        if (client == null || !WiredBridgeEditor.canEdit(client.getHabbo(), room)) return;
        WiredBridgeEditor.open(client, this);
        activateBox(room);
    }

    @Override public void onPickUp() { selection = defaults(); }

    @Override public JsonObject editorData() {
        Selection config = selection;
        JsonObject value = new JsonObject();
        value.addProperty("item", getId());
        value.addProperty("kind", kind.editor);
        value.addProperty("value", config.value());
        value.addProperty("subject", config.subject());
        value.addProperty("quantifier", config.quantifier());
        if (kind.checksIdentity()) value.addProperty("name", config.name());
        return value;
    }

    @Override public void applyEditorData(JsonObject input) {
        int value = switch (kind) {
            case DIRECTION -> WiredBridgeEditor.integer(input, "value", 0, 255);
            case MISSING_HANDITEM -> WiredBridgeEditor.integer(input, "value", Integer.MIN_VALUE, Integer.MAX_VALUE);
            default -> WiredBridgeEditor.integer(input, "value", 1, 7);
        };
        int subject = WiredBridgeEditor.integer(input, "subject", 0, 900);
        if (subject != 0 && subject != 200 && subject != 900) throw WiredBridgeEditor.invalid();
        int quantifier = WiredBridgeEditor.integer(input, "quantifier", 0, 1);
        String name = kind.checksIdentity() ? input.get("name").getAsString().strip() : "";
        if (name.length() > 32) throw WiredBridgeEditor.invalid();
        selection = new Selection(value, subject, quantifier, name);
    }

    public static final class Direction extends WiredActorCondition {
        public Direction(ResultSet row, Item item) throws SQLException { super(row, item, Kind.DIRECTION); }
        public Direction(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, Kind.DIRECTION); }
    }

    public static final class MissingHandItem extends WiredActorCondition {
        public MissingHandItem(ResultSet row, Item item) throws SQLException { super(row, item, Kind.MISSING_HANDITEM); }
        public MissingHandItem(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, Kind.MISSING_HANDITEM); }
    }

    public static final class Triggerer extends WiredActorCondition {
        public Triggerer(ResultSet row, Item item) throws SQLException { super(row, item, Kind.TRIGGERER); }
        public Triggerer(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, Kind.TRIGGERER); }
    }

    public static final class NotTriggerer extends WiredActorCondition {
        public NotTriggerer(ResultSet row, Item item) throws SQLException { super(row, item, Kind.NOT_TRIGGERER); }
        public NotTriggerer(int id, int uid, Item item, String data, int stack, int sells) { super(id, uid, item, data, stack, sells, Kind.NOT_TRIGGERER); }
    }
}
