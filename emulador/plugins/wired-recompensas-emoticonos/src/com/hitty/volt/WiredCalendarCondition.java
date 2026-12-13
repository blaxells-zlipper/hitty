package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.*;
import java.sql.*;
import java.time.*;

/** Calendar predicates ported from PlusEMU's WiredTimeConditions (GPL-3.0). */
public abstract class WiredCalendarCondition extends InteractionWiredCondition {
    private static final int[] TIME_DEFAULT={0,0,0,0,0,0,0,0,0};
    private static final int[] DATE_DEFAULT={127,0,1,31,4095,0,0,0};
    private static final int[] TIME_MIN={0,0,0,0,0,0,0,0,0};
    private static final int[] TIME_MAX={2,23,23,2,59,59,2,59,59};
    private static final int[] DATE_MIN={0,0,1,1,0,0,0,0};
    private static final int[] DATE_MAX={127,2,31,31,4095,2,9999,9999};
    private static final Gson GSON=new Gson();
    private final boolean date;
    private volatile Configuration config;

    private record Configuration(String zone, int[] values) {}

    protected WiredCalendarCondition(ResultSet result,Item item,boolean date) throws SQLException {
        super(result,item);
        this.date=date;
        this.config=defaults();
    }

    protected WiredCalendarCondition(int id,int userId,Item item,String data,int limitedStack,int limitedSells,boolean date) {
        super(id,userId,item,data,limitedStack,limitedSells);
        this.date=date;
        this.config=defaults();
    }

    @Override public WiredConditionType getType() { return WiredConditionType.DATE_RANGE; }

    private Configuration defaults() { return new Configuration("",(date ? DATE_DEFAULT : TIME_DEFAULT).clone()); }

    static boolean matches(boolean date,int[] p,ZonedDateTime now) {
        if (!date) return part(now.getHour(),p[0],p[1],p[2]) && part(now.getMinute(),p[3],p[4],p[5])
            && part(now.getSecond(),p[6],p[7],p[8]);
        return (p[0] & (1 << (now.getDayOfWeek().getValue()-1))) != 0
            && (p[4] & (1 << (now.getMonthValue()-1))) != 0
            && part(now.getDayOfMonth(),p[1],p[2],p[3]) && part(now.getYear(),p[5],p[6],p[7]);
    }

    private static boolean part(int value,int mode,int from,int to) {
        return switch (mode) {
            case 0 -> true;
            case 1 -> value==from;
            case 2 -> from<=to ? value>=from && value<=to : value>=from || value<=to;
            default -> false;
        };
    }

    @Override public boolean execute(RoomUnit unit,Room room,Object[] trigger) {
        Configuration settings=config;
        ZoneId zone=settings.zone().isEmpty() ? ZoneId.systemDefault() : ZoneId.of(settings.zone());
        return matches(date,settings.values(),ZonedDateTime.now(zone));
    }

    @Override public String getWiredData() { return GSON.toJson(describe()); }

    @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
        String data=row.getString("wired_data");
        if (data==null || data.isBlank()) return;
        try { config=read(new JsonParser().parse(data).getAsJsonObject()); }
        catch (RuntimeException badData) { config=defaults(); }
    }

    @Override public void onPickUp() { config=defaults(); }
    @Override public boolean saveData(WiredSettings settings) { return false; }
    @Override public void serializeWiredData(ServerMessage message,Room room) {}

    @Override public void onClick(GameClient client,Room room,Object[] arguments) {
        if (client==null || client.getHabbo()==null || !editable(client.getHabbo(),room)) return;
        ServerMessage open=new ServerMessage(VoltBridgePlugin.WIRED_EDITOR);
        open.appendString(GSON.toJson(describe()));
        client.sendResponse(open);
        activateBox(room);
    }

    private JsonObject describe() {
        return describe(config);
    }

    JsonObject defaultEditorData() { return describe(defaults()); }

    private JsonObject describe(Configuration current) {
        JsonObject out=new JsonObject();
        out.addProperty("item",getId());
        out.addProperty("kind",date ? "date" : "time");
        out.addProperty("zone",current.zone());
        out.add("values",GSON.toJsonTree(current.values()));
        return out;
    }

    private Configuration read(JsonObject json) {
        String zone=json.get("zone").getAsString().trim();
        if (zone.length()>60 || !zone.isEmpty() && !ZoneId.getAvailableZoneIds().contains(zone))
            throw new IllegalArgumentException("Usa una zona horaria IANA como America/Lima o UTC.");
        JsonArray values=json.getAsJsonArray("values");
        int[] min=date?DATE_MIN:TIME_MIN, max=date?DATE_MAX:TIME_MAX;
        if (values.size()!=min.length) throw new IllegalArgumentException("La configuración de WIRED no es válida.");
        int[] result=new int[min.length];
        for (int index=0;index<min.length;index++) {
            JsonPrimitive field=values.get(index).getAsJsonPrimitive();
            int value;
            try { value=field.getAsBigDecimal().intValueExact(); }
            catch (ArithmeticException | NumberFormatException badValue) { throw new IllegalArgumentException("Usa números enteros."); }
            if (value<min[index] || value>max[index]) throw new IllegalArgumentException("Uno de los valores está fuera del rango.");
            result[index]=value;
        }
        return new Configuration(zone,result);
    }

    static JsonObject save(Habbo player,String payload) {
        JsonObject input;
        int id;
        try {
            input=new JsonParser().parse(payload).getAsJsonObject();
            id=input.get("item").getAsInt();
        } catch (RuntimeException malformed) {
            throw new IllegalArgumentException("La configuración de WIRED no es válida.");
        }
        Room room=player.getHabboInfo().getCurrentRoom();
        if (room==null || !(room.getHabboItem(id) instanceof WiredCalendarCondition item) || !item.editable(player,room))
            throw new IllegalArgumentException("Este WIRED no pertenece a una sala que puedas editar.");
        try {
            item.config=item.read(input);
        } catch (JsonParseException | IllegalStateException | NullPointerException malformed) {
            throw new IllegalArgumentException("La configuración de WIRED no es válida.");
        }
        item.needsUpdate(true);
        Emulator.getThreading().run(item);
        return item.describe();
    }

    private boolean editable(Habbo player,Room room) {
        return room.getLayout()!=null && !room.getLayout().getName().startsWith("hitty_")
            && (room.getOwnerId()==player.getHabboInfo().getId() || room.hasRights(player));
    }

    public static final class Date extends WiredCalendarCondition {
        public Date(ResultSet row,Item item) throws SQLException { super(row,item,true); }
        public Date(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells,true); }
    }

    public static final class Time extends WiredCalendarCondition {
        public Time(ResultSet row,Item item) throws SQLException { super(row,item,false); }
        public Time(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells,false); }
    }
}
