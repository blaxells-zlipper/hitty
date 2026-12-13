package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWired;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredEffect;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.outgoing.wired.WiredConditionDataComposer;
import com.eu.habbo.messages.outgoing.wired.WiredEffectDataComposer;
import com.eu.habbo.messages.outgoing.wired.WiredTriggerDataComposer;
import com.google.gson.Gson;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.util.LinkedHashSet;
import java.util.List;

final class WiredBridgeEditor {
    private static final Gson JSON = new Gson();

    interface Configurable {
        JsonObject editorData();
        void applyEditorData(JsonObject value);
        default boolean mayConfigure(Habbo player) { return true; }
    }

    private WiredBridgeEditor() {}

    static boolean supports(Room room) {
        return room != null && room.getLayout() != null && !room.getLayout().getName().startsWith("hitty_");
    }

    static boolean canEdit(Habbo player, Room room) {
        if (player == null || !supports(room) || player.getHabboInfo().getCurrentRoom() != room) return false;
        int id = player.getHabboInfo().getId();
        return room.getOwnerId() == id || room.getUsersWithRights().containsKey(id);
    }

    static void open(GameClient client, Configurable item) {
        sendEditor(client, item.editorData());
    }

    private static void sendEditor(GameClient client, JsonObject data) {
        ServerMessage message = new ServerMessage(VoltBridgePlugin.WIRED_EDITOR);
        message.appendString(JSON.toJson(data));
        client.sendResponse(message);
    }

    static boolean openOnSelection(GameClient client, Room room, Object furniture) {
        Habbo player = client.getHabbo();
        if (!canEdit(player, room)) return false;
        if (furniture instanceof Configurable item) {
            if (!item.mayConfigure(player)) return false;
            JsonObject data = item.editorData();
            if ("chest-settings".equals(data.get("kind").getAsString())) return false;
            sendEditor(client, data);
        } else if (furniture instanceof WiredCalendarCondition calendar) {
            calendar.onClick(client, room, new Object[0]);
        } else {
            return openNative(client, room, furniture);
        }
        return true;
    }

    static JsonObject openItem(GameClient client, String key) {
        Room room = client.getHabbo().getHabboInfo().getCurrentRoom();
        int id;
        try { id = Integer.parseInt(key); }
        catch (NumberFormatException failure) { throw invalid(); }
        JsonObject result = new JsonObject();
        result.addProperty("opened", supports(room) && openOnSelection(client, room, room.getHabboItem(id)));
        return result;
    }

    private static boolean openNative(GameClient client, Room room, Object item) {
        if (item instanceof InteractionWiredTrigger trigger) client.sendResponse(new WiredTriggerDataComposer(trigger, room));
        else if (item instanceof InteractionWiredCondition condition) client.sendResponse(new WiredConditionDataComposer(condition, room));
        else if (item instanceof InteractionWiredEffect effect) client.sendResponse(new WiredEffectDataComposer(effect, room));
        else return false;
        return true;
    }

    static JsonObject creatorTools(Habbo player) {
        Room room = player.getHabboInfo().getCurrentRoom();
        if (!canEdit(player, room)) throw new IllegalArgumentException("Necesitas derechos en esta sala.");
        JsonArray items = new JsonArray();
        for (var item : room.getFloorItems()) {
            if (!(item instanceof InteractionWired) && !(item instanceof Configurable)) continue;
            JsonObject entry = new JsonObject();
            entry.addProperty("id", item.getId());
            entry.addProperty("sprite", item.getBaseItem().getSpriteId());
            items.add(entry);
        }
        JsonObject result = new JsonObject();
        result.add("items", items);
        return result;
    }

    static JsonObject defaults(GameClient client, String key) {
        Habbo player = client.getHabbo();
        Room room = player.getHabboInfo().getCurrentRoom();
        if (!canEdit(player, room)) throw new IllegalArgumentException("Necesitas derechos en esta sala.");
        int id;
        try { id = Integer.parseInt(key); }
        catch (NumberFormatException invalid) { throw invalid(); }
        var furniture = room.getHabboItem(id);
        if (furniture instanceof WiredCalendarCondition calendar) return calendar.defaultEditorData();
        if (!(furniture instanceof InteractionWired) && !(furniture instanceof Configurable)) throw invalid();
        if (furniture instanceof Configurable item && !item.mayConfigure(player)) throw invalid();
        try {
            var constructor = furniture.getClass().getDeclaredConstructor(int.class, int.class, Item.class, String.class, int.class, int.class);
            var fresh = constructor.newInstance(furniture.getId(), furniture.getUserId(), furniture.getBaseItem(), "", 0, 0);
            fresh.setRoomId(room.getId());
            fresh.setX(furniture.getX());
            fresh.setY(furniture.getY());
            if (fresh instanceof Configurable item) return item.editorData();
            if (!openNative(client, room, fresh)) throw invalid();
            return new JsonObject();
        } catch (ReflectiveOperationException error) {
            throw new IllegalArgumentException("Este mueble no admite restaurar sus valores de fábrica.");
        }
    }

    static JsonObject save(Habbo player, String payload) {
        JsonObject input;
        int id;
        try {
            input = new JsonParser().parse(payload).getAsJsonObject();
            id = input.get("item").getAsBigDecimal().intValueExact();
        } catch (RuntimeException failure) {
            throw invalid();
        }
        Room room = player.getHabboInfo().getCurrentRoom();
        if (!canEdit(player, room)) throw new IllegalArgumentException("Este WIRED no pertenece a una sala que puedas editar.");
        var furniture = room.getHabboItem(id);
        if (!(furniture instanceof Configurable item)) return WiredCalendarCondition.save(player, payload);
        if (!item.mayConfigure(player)) throw new IllegalArgumentException("Solo el propietario del mueble puede configurarlo.");
        try {
            if (furniture instanceof WiredItemStateTrigger trigger) trigger.capture(room,input);
            item.applyEditorData(input);
        } catch (RuntimeException failure) {
            throw invalid();
        }
        furniture.needsUpdate(true);
        Emulator.getThreading().run(furniture);
        if (furniture instanceof WiredRoomTrigger.ShortRepeat timer) timer.arm(room);
        if (furniture instanceof WiredItemStateTrigger trigger) trigger.prime(room);
        return item.editorData();
    }

    static int integer(JsonObject input, String key, int min, int max) {
        int value = input.get(key).getAsBigDecimal().intValueExact();
        if (value < min || value > max) throw invalid();
        return value;
    }

    static List<Integer> furnitureIds(JsonObject input) {
        return furnitureIds(input,"items");
    }

    static List<Integer> furnitureIds(JsonObject input,String field) {
        var values=input.getAsJsonArray(field);
        if (values.size()>20) throw invalid();
        var ids=new LinkedHashSet<Integer>();
        for (var value : values) {
            int id=value.getAsBigDecimal().intValueExact();
            if (id<1) throw invalid();
            ids.add(id);
        }
        return List.copyOf(ids);
    }

    static IllegalArgumentException invalid() {
        return new IllegalArgumentException("La configuración de WIRED no es válida.");
    }
}
