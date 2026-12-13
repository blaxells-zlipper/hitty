package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredEffect;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredExtra;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.habbohotel.wired.WiredEffectType;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.Connection;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.HashSet;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Objects;
import java.util.Set;
import java.util.WeakHashMap;

/** Volt variable holders and arithmetic backed by isolated room data. */
final class WiredVariables {
    private enum Domain { ROOM, USER, FURNI, CONTEXT, ECHO, POINTER, REFERENCE }
    private enum Operation { GIVE, CHANGE, REMOVE, HAS, MISSING, VALUE, AGE, CHANGED }
    record Value(long number,long changed) {}
    private record Key(int definition,int subject) {}
    private record Change(int definition,long subject,Value before,Value after) {}
    private record Frame(Object[] original) {}
    private static final Map<Room,Map<Key,Value>> ACTIVE=new WeakHashMap<>();
    private static final Map<Object[],Map<Key,Value>> CONTEXT=new WeakHashMap<>();
    private static final ThreadLocal<Integer> DEPTH=ThreadLocal.withInitial(()->0);

    private WiredVariables() {}

    static void initialize() throws SQLException {
        try (var connection=connect(); var statement=connection.createStatement()) {
            statement.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_wired_variables (
                    room_id INT NOT NULL,
                    definition_id INT NOT NULL,
                    subject_id INT NOT NULL,
                    amount BIGINT NOT NULL,
                    changed_at BIGINT NOT NULL,
                    PRIMARY KEY (room_id, definition_id, subject_id)
                ) ENGINE=InnoDB
                """);
        }
    }

    private static Connection connect() throws SQLException { return Emulator.getDatabase().getDataSource().getConnection(); }
    private static Object[] frame(Object[] event) {
        if (event!=null) for (Object entry:event) if (entry instanceof Frame frame) return frame.original();
        return event;
    }
    private static Definition definition(Room room,int id) {
        var item=room.getHabboItem(id);
        return item instanceof Definition definition&&definition.getRoomId()==room.getId()&&!definition.metadata.name().isBlank()
            ? definition : null;
    }
    private static Definition resolve(Room room,int id,Object[] event) {
        for (int hop=0;hop<16;hop++) {
            var definition=definition(room,id);
            if (definition==null) return null;
            var metadata=definition.metadata;
            if (definition.domain==Domain.ECHO) id=metadata.reference();
            else if (definition.domain==Domain.POINTER) {
                var accessor=definition(room,metadata.reference());
                if (accessor==null||accessor.domain!=Domain.CONTEXT) return null;
                try {
                    var value=read(room,accessor,0,event);
                    if (value==null||value.number()<=0||value.number()>Integer.MAX_VALUE) return null;
                    id=(int)value.number();
                } catch (SQLException failure) { log(failure); return null; }
            } else if (definition.domain==Domain.REFERENCE) {
                var source=sharedRoom(room,metadata.room(),metadata.reference());
                return source==null?null:definition(source,metadata.reference());
            } else return definition;
        }
        return null;
    }

    static Room sharedRoom(Room destination,int sourceRoom,int variable) {
        if (sourceRoom==destination.getId()) return null;
        var manager=Emulator.getGameEnvironment().getRoomManager();
        Room source=manager.getActiveRooms().stream().filter(room->room.getId()==sourceRoom).findFirst().orElse(null);
        if (!WiredBridgeEditor.supports(source)) return null;
        var definition=definition(source,variable);
        if (definition==null||!(definition.domain==Domain.ROOM||definition.domain==Domain.USER)||!definition.metadata.persist()) return null;
        return source.getItemsAt(definition.getX(),definition.getY()).stream().filter(WiredVariableAddons.Share.class::isInstance)
            .map(WiredVariableAddons.Share.class::cast).anyMatch(box->box.getUserId()==source.getOwnerId()&&box.config().variable()==variable&&
                (box.config().amount()==destination.getId()||box.config().amount()==0&&source.getOwnerId()==destination.getOwnerId()))?source:null;
    }

    private static int holder(Room room,Definition definition,Object subject) {
        return switch(definition.domain) {
            case ROOM,CONTEXT -> 0;
            case USER -> subject instanceof RoomUnit unit&&room.getHabbo(unit)!=null ? room.getHabbo(unit).getHabboInfo().getId() : -1;
            case FURNI -> subject instanceof HabboItem item&&item.getRoomId()==room.getId() ? item.getId() : -1;
            case ECHO,POINTER,REFERENCE -> -1;
        };
    }

    static Long readNumber(Room room,int id,Object subject,Object[] event) {
        var value=readBaseValue(room,id,subject,event);
        return value!=null?value.number():WiredVariableAddons.derived(room,id,subject,event);
    }

    static Value readBaseValue(Room room,int id,Object subject,Object[] event) {
        var definition=resolve(room,id,event);
        if (definition==null||!definition.metadata.valued()) return null;
        int subjectId=holder(room,definition,subject);
        if (subjectId<0) return null;
        try {
            return read(room,definition,subjectId,event);
        } catch (SQLException failure) { log(failure); return null; }
    }

    static boolean captureNumber(Room room,int id,Object subject,Object[] event,long number) {
        var definition=resolve(room,id,event);
        if (definition==null||!definition.metadata.valued()||definition.getRoomId()!=room.getId()||
            definition.domain==Domain.CONTEXT&&frame(event)==null) return false;
        int subjectId=holder(room,definition,subject);
        if (subjectId<0) return false;
        synchronized (definition) {
            try {
                write(room,definition,subjectId,event,new Value(number,System.currentTimeMillis()));
                WiredVisual.updated(room,subject instanceof RoomUnit unit?unit:null,subject,definition.getId(),number,event);
                return true;
            } catch (SQLException failure) { log(failure); return false; }
        }
    }

    static JsonObject externalAccess(Room room,int id,int holderId,Long number,boolean remove) throws SQLException {
        var definition=definition(room,id);
        if (definition==null || definition.getRoomId()!=room.getId() || !definition.metadata.valued() ||
            !(definition.domain==Domain.ROOM||definition.domain==Domain.USER||definition.domain==Domain.FURNI))
            throw WiredBridgeEditor.invalid();
        Object target;
        if (definition.domain==Domain.USER) {
            var player=room.getHabbos().stream().filter(user->user.getHabboInfo().getId()==holderId).findFirst().orElse(null);
            target=player==null?null:player.getRoomUnit();
        } else if (definition.domain==Domain.FURNI) target=room.getHabboItem(holderId);
        else target=definition;
        int subjectId=holder(room,definition,target);
        if (subjectId<0) throw WiredBridgeEditor.invalid();
        var frame=new Object[0];
        Value after;
        synchronized (definition) {
            var before=read(room,definition,subjectId,frame);
            after=number==null?before:new Value(number,System.currentTimeMillis());
            if (remove||number!=null) {
                if (remove) after=null;
                write(room,definition,subjectId,frame,after);
                emit(room,target instanceof RoomUnit unit?unit:null,target,frame,new Change(definition.getId(),subjectId,before,after));
                if (after!=null) WiredVisual.updated(room,target instanceof RoomUnit unit?unit:null,target,definition.getId(),after.number(),frame);
            }
        }
        var result=new JsonObject();
        result.addProperty("variable",id);
        result.addProperty("holder",subjectId);
        result.add("value",after==null?com.google.gson.JsonNull.INSTANCE:new com.google.gson.JsonPrimitive(after.number()));
        return result;
    }

    static Set<Integer> holders(Room room,int id,boolean users,Object[] event) {
        var definition=resolve(room,id,event);
        if (definition==null||definition.domain!=(users?Domain.USER:Domain.FURNI)) return Set.of();
        var holders=new HashSet<Integer>();
        if (!definition.metadata.persist()) {
            synchronized (ACTIVE) {
                for (var key:ACTIVE.getOrDefault(room,Map.of()).keySet()) if (key.definition()==definition.getId()) holders.add(key.subject());
            }
        } else {
            try (var connection=connect(); var statement=connection.prepareStatement(
                "SELECT subject_id FROM hitty_wired_variables WHERE room_id=? AND definition_id=?")) {
                statement.setInt(1,definition.getRoomId()); statement.setInt(2,definition.getId());
                try (var rows=statement.executeQuery()) { while (rows.next()) holders.add(rows.getInt(1)); }
            } catch (SQLException failure) { log(failure); }
        }
        return holders;
    }

    static JsonArray leaderboard(Room room,int id,int maximum,boolean ascending) {
        var output=new JsonArray();
        var definition=resolve(room,id,null);
        if (definition==null||definition.domain!=Domain.USER||!definition.metadata.persist()) return output;
        String order=ascending?"ASC":"DESC";
        String sql="""
            SELECT u.username,v.amount FROM hitty_wired_variables v JOIN users u ON u.id=v.subject_id
            WHERE v.room_id=? AND v.definition_id=? ORDER BY v.amount %s, u.id LIMIT ?
            """.formatted(order);
        try (var conn=connect(); var statement=conn.prepareStatement(sql)) {
            statement.setInt(1,definition.getRoomId()); statement.setInt(2,definition.getId());
            statement.setInt(3,Math.max(1,Math.min(25,maximum)));
            try (var rows=statement.executeQuery()) {
                while (rows.next()) {
                    var row=new JsonObject();
                    row.addProperty("name",rows.getString(1)); row.addProperty("value",rows.getLong(2));
                    output.add(row);
                }
            }
        } catch (SQLException failure) { log(failure); }
        return output;
    }

    private static Value read(Room room,Definition definition,int subject,Object[] event) throws SQLException {
        Value value;
        var key=new Key(definition.getId(),subject);
        if (definition.domain==Domain.CONTEXT) {
            var frame=frame(event);
            if (frame==null) return null;
            synchronized (CONTEXT) {
                value=CONTEXT.getOrDefault(frame,Map.of()).get(key);
            }
        } else if (!definition.metadata.persist()) {
            synchronized (ACTIVE) {
                value=ACTIVE.getOrDefault(room,Map.of()).get(key);
            }
        } else {
            try (var connection=connect(); var statement=connection.prepareStatement(
                "SELECT amount,changed_at FROM hitty_wired_variables WHERE room_id=? AND definition_id=? AND subject_id=?")) {
                statement.setInt(1,definition.getRoomId()); statement.setInt(2,key.definition()); statement.setInt(3,key.subject());
                try (var rows=statement.executeQuery()) { value=rows.next()?new Value(rows.getLong(1),rows.getLong(2)):null; }
            }
        }
        return value==null&&definition.domain==Domain.ROOM?new Value(0,0):value;
    }

    private static void write(Room room,Definition definition,int holder,Object[] event,Value value) throws SQLException {
        var key=new Key(definition.getId(),holder);
        if (definition.domain==Domain.CONTEXT) {
            var frame=frame(event);
            if (frame!=null) synchronized (CONTEXT) { assign(CONTEXT.computeIfAbsent(frame,ignored->new HashMap<>()),key,value); }
        } else if (!definition.metadata.persist()) {
            synchronized (ACTIVE) { assign(ACTIVE.computeIfAbsent(room,ignored->new HashMap<>()),key,value); }
        } else {
            String sql=value==null?"DELETE FROM hitty_wired_variables WHERE room_id=? AND definition_id=? AND subject_id=?":
                """
                INSERT INTO hitty_wired_variables (room_id,definition_id,subject_id,amount,changed_at)
                VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE amount=VALUES(amount),changed_at=VALUES(changed_at)
                """;
            try (var connection=connect(); var statement=connection.prepareStatement(sql)) {
                statement.setInt(1,room.getId()); statement.setInt(2,key.definition()); statement.setInt(3,key.subject());
                if (value!=null) { statement.setLong(4,value.number()); statement.setLong(5,value.changed()); }
                statement.executeUpdate();
            }
        }
    }
    private static void assign(Map<Key,Value> values,Key key,Value value) {
        if (value==null) values.remove(key); else values.put(key,value);
    }
    private static void log(SQLException failure) {
        Emulator.getLogging().logErrorLine("[HittyVolt] Falló el almacenamiento de variables WIRED: "+failure.getMessage());
    }

    private record Metadata(String name,boolean valued,boolean persist,int reference,int room) {
        static final Metadata EMPTY=new Metadata("",true,false,0,0);
        static Metadata load(Domain domain,JsonObject json) {
            String name=json.get("name").getAsString().strip().toLowerCase(Locale.ROOT).replace(' ','_');
            if (!name.matches("[a-z0-9_]{1,40}")) throw WiredBridgeEditor.invalid();
            return new Metadata(name,domain==Domain.ROOM||json.get("valued").getAsBoolean(),
                (domain==Domain.ROOM||domain==Domain.USER||domain==Domain.FURNI)&&json.get("persist").getAsBoolean(),
                (domain==Domain.ECHO||domain==Domain.POINTER||domain==Domain.REFERENCE)?WiredBridgeEditor.integer(json,"reference",1,Integer.MAX_VALUE):0,
                domain==Domain.REFERENCE?WiredBridgeEditor.integer(json,"room",1,Integer.MAX_VALUE):0);
        }
    }

    abstract static class Definition extends InteractionWiredExtra implements WiredBridgeEditor.Configurable {
        private final Domain domain;
        private volatile Metadata metadata=Metadata.EMPTY;
        Definition(ResultSet row,Item item,Domain domain) throws SQLException { super(row,item); this.domain=domain; }
        Definition(int id,int user,Item item,String data,int stack,int sells,Domain domain) {
            super(id,user,item,data,stack,sells); this.domain=domain;
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) { return false; }
        @Override public void serializeWiredData(ServerMessage data,Room room) {}
        @Override public void onPickUp() { metadata=Metadata.EMPTY; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(load(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject json) { metadata=Metadata.load(domain,json); }
        @Override public JsonObject editorData() {
            var current=metadata;
            var json=editor(this,"var-definition-"+domain.name().toLowerCase(Locale.ROOT));
            json.addProperty("name",current.name()); json.addProperty("persist",current.persist());
            json.addProperty("valued",current.valued()); json.addProperty("reference",current.reference());
            json.addProperty("room",current.room());
            return json;
        }
    }

    private record Configuration(int definition,int source,int choice,long value,boolean every,List<Integer> items) {
        static final Configuration EMPTY=new Configuration(0,0,0,0,false,List.of());
        static Configuration parse(JsonObject json) {
            int source=WiredBridgeEditor.integer(json,"source",0,900);
            if (!List.of(0,100,200,300,900).contains(source)) throw WiredBridgeEditor.invalid();
            return new Configuration(WiredBridgeEditor.integer(json,"definition",0,Integer.MAX_VALUE),source,
                WiredBridgeEditor.integer(json,"choice",0,10),json.get("value").getAsBigDecimal().longValueExact(),
                json.get("every").getAsBoolean(),WiredBridgeEditor.furnitureIds(json));
        }
        JsonObject editorData(HabboItem item,Operation action) {
            var json=editor(item,"var-"+action.name().toLowerCase(Locale.ROOT));
            json.addProperty("definition",definition); json.addProperty("source",source); json.addProperty("choice",choice);
            json.addProperty("value",value); json.addProperty("every",every);
            JsonArray picks=new JsonArray(); items.forEach(picks::add); json.add("items",picks);
            return json;
        }
    }

    private static JsonObject editor(HabboItem item,String kind) {
        JsonObject json=new JsonObject();
        json.addProperty("item",item.getId()); json.addProperty("kind",kind);
        return json;
    }
    private static JsonObject load(ResultSet row) throws SQLException { return new JsonParser().parse(row.getString("wired_data")).getAsJsonObject(); }
    private static List<?> targets(Room room,HabboItem box,Definition definition,Configuration config,RoomUnit actor,Object[] event) {
        if (definition.domain==Domain.ROOM||definition.domain==Domain.CONTEXT) return List.of(definition);
        boolean users=definition.domain==Domain.USER;
        return switch(config.source()) {
            case 200 -> {
                var selected=WiredSelector.select(room,box.getX(),box.getY(),!users,users,actor,event);
                yield users?List.copyOf(selected.avatars()):List.copyOf(selected.furniture());
            }
            case 300 -> {
                var signal=WiredSignal.payload(event);
                yield signal==null?List.of():users?List.copyOf(signal.avatars()):List.copyOf(signal.furniture());
            }
            case 900 -> users?new ArrayList<>(room.getRoomUnits()):new ArrayList<>(room.getFloorItems());
            case 100 -> users?List.of():config.items().stream().map(room::getHabboItem).filter(Objects::nonNull).toList();
            default -> users?(actor==null?List.of():List.of(actor)):
                event==null?List.of():java.util.Arrays.stream(event).filter(HabboItem.class::isInstance).limit(1).toList();
        };
    }

    abstract static class Effect extends InteractionWiredEffect implements WiredBridgeEditor.Configurable {
        private final Operation operation;
        private volatile Configuration config=Configuration.EMPTY;
        Effect(ResultSet row,Item item,Operation operation) throws SQLException { super(row,item); this.operation=operation; }
        Effect(int id,int user,Item item,String data,int stack,int sells,Operation operation) { super(id,user,item,data,stack,sells); this.operation=operation; }
        @Override public WiredEffectType getType() { return WiredEffectType.CALL_STACKS; }
        @Override public boolean requiresTriggeringUser() { return false; }
        @Override public boolean saveData(WiredSettings settings,GameClient client) { return false; }
        @Override public void serializeWiredData(ServerMessage message,Room room) {}
        @Override public void onPickUp() { config=Configuration.EMPTY; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(load(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject data) { config=Configuration.parse(data); }
        @Override public JsonObject editorData() { return config.editorData(this,operation); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config;
            var definition=resolve(room,current.definition(),event);
            if (definition==null || definition.getRoomId()!=room.getId()||definition.domain==Domain.CONTEXT&&frame(event)==null) return false;
            boolean changed=false;
            for (Object target:targets(room,this,definition,current,actor,event)) {
                int subject=holder(room,definition,target);
                if (subject<0) continue;
                try {
                    Change change=mutate(room,definition,subject,event,current);
                    if (change==null) continue;
                    changed=true;
                    RoomUnit triggering=target instanceof RoomUnit unit?unit:actor;
                    if (change.after()!=null) WiredVisual.updated(room,triggering,target,definition.getId(),change.after().number(),event);
                    emit(room,triggering,target,event,change);
                } catch (ArithmeticException invalidOperation) {
                    // Keep the current value if the result cannot be represented.
                } catch (SQLException failure) { log(failure); }
            }
            return changed;
        }
        private Change mutate(Room room,Definition definition,int subject,Object[] event,Configuration current) throws SQLException {
            synchronized (definition) {
                var before=read(room,definition,subject,event);
                long value=current.value();
                if (operation==Operation.GIVE&&before!=null||operation!=Operation.GIVE&&before==null
                        ||operation==Operation.REMOVE&&definition.domain==Domain.ROOM
                        ||operation==Operation.CHANGE&&!definition.metadata.valued()) return null;
                if (operation==Operation.CHANGE) {
                    long old=before.number();
                    value=switch(current.choice()) {
                        case 1 -> Math.addExact(old,value);
                        case 2 -> Math.subtractExact(old,value);
                        case 3 -> Math.multiplyExact(old,value);
                        case 4 -> old==Long.MIN_VALUE&&value==-1 ? Math.negateExact(old) : old/value;
                        case 5 -> old%value;
                        case 6 -> Math.min(old,value);
                        case 7 -> Math.max(old,value);
                        case 8 -> Math.negateExact(old);
                        case 9 -> old==Long.MIN_VALUE?Math.negateExact(old):Math.abs(old);
                        default -> value;
                    };
                    if (value==old) return null;
                }
                long now=System.currentTimeMillis();
                var after=operation==Operation.REMOVE?null:new Value(definition.metadata.valued()?value:0,now);
                write(room,definition,subject,event,after);
                return new Change(definition.getId(),subject,before,after);
            }
        }
    }

    abstract static class Condition extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
        private final Operation operation;
        private volatile Configuration config=Configuration.EMPTY;
        Condition(ResultSet row,Item item,Operation operation) throws SQLException { super(row,item); this.operation=operation; }
        Condition(int id,int user,Item item,String data,int stack,int sells,Operation operation) { super(id,user,item,data,stack,sells); this.operation=operation; }
        @Override public WiredConditionType getType() { return WiredConditionType.MATCH_SSHOT; }
        @Override public boolean saveData(WiredSettings settings) { return false; }
        @Override public void serializeWiredData(ServerMessage message,Room room) {}
        @Override public void onPickUp() { config=Configuration.EMPTY; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(load(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject data) { config=Configuration.parse(data); }
        @Override public JsonObject editorData() { return config.editorData(this,operation); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config;
            var definition=resolve(room,current.definition(),event);
            if (definition==null) {
                var derived=WiredVariableAddons.derived(room,current.definition(),actor,event);
                return switch(operation) {case VALUE->derived!=null&&WiredSelector.compare(Long.compare(derived,current.value()),current.choice());
                    case HAS->derived!=null;case MISSING->derived==null;default->false;};
            }
            var subjects=targets(room,this,definition,current,actor,event);
            if (subjects.isEmpty()) return false;
            try {
                for (var subject:subjects) {
                    int holder=holder(room,definition,subject);
                    var value=holder<0?null:read(room,definition,holder,event);
                    boolean matches=switch(operation) {
                        case HAS -> value!=null;
                        case MISSING -> value==null;
                        case VALUE -> value!=null&&definition.metadata.valued()&&WiredSelector.compare(Long.compare(value.number(),current.value()),current.choice());
                        case AGE -> value!=null&&WiredSelector.compare(Long.compare((System.currentTimeMillis()-value.changed())/1000,current.value()),current.choice());
                        default -> false;
                    };
                    if (matches!=current.every()) return matches;
                }
                return current.every();
            } catch (SQLException failure) { log(failure); return false; }
        }
    }

    private static void emit(Room room,RoomUnit actor,Object target,Object[] event,Change change) {
        int depth=DEPTH.get();
        if (depth>=12) return;
        DEPTH.set(depth+1);
        try {
            WiredHandler.handleCustomTrigger(Changed.class,actor,room,new Object[]{target,change,new Frame(frame(event))});
        } finally {
            if (depth==0) DEPTH.remove(); else DEPTH.set(depth);
        }
    }

    public static final class Changed extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
        private volatile Configuration config=Configuration.EMPTY;
        public Changed(ResultSet row,Item item) throws SQLException { super(row,item); }
        public Changed(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells); }
        @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
        @Override public boolean isTriggeredByRoomUnit() { return false; }
        @Override public boolean saveData(WiredSettings settings) { return false; }
        @Override public void serializeWiredData(ServerMessage message,Room room) {}
        @Override public void onPickUp() { config=Configuration.EMPTY; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client!=null&&WiredBridgeEditor.canEdit(client.getHabbo(),room)) WiredBridgeEditor.open(client,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(load(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject data) { config=Configuration.parse(data); }
        @Override public JsonObject editorData() { return config.editorData(this,Operation.CHANGED); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)||event==null) return false;
            var current=config;
            var definition=resolve(room,current.definition(),event);
            if (definition==null) return false;
            for (Object entry:event) if (entry instanceof Change change&&change.definition()==definition.getId())
                return switch(current.choice()) {
                    case 1 -> change.before()==null;
                    case 2 -> change.after()==null;
                    case 3 -> change.before()!=null&&change.after()!=null;
                    default -> true;
                };
            return false;
        }
    }

    public static final class RoomDefinition extends Definition {
        public RoomDefinition(ResultSet row,Item item) throws SQLException { super(row,item,Domain.ROOM); }
        public RoomDefinition(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Domain.ROOM);
        }
    }

    public static final class UserDefinition extends Definition {
        public UserDefinition(ResultSet row,Item item) throws SQLException { super(row,item,Domain.USER); }
        public UserDefinition(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Domain.USER);
        }
    }

    public static final class FurnitureDefinition extends Definition {
        public FurnitureDefinition(ResultSet row,Item item) throws SQLException { super(row,item,Domain.FURNI); }
        public FurnitureDefinition(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Domain.FURNI);
        }
    }

    public static final class ContextDefinition extends Definition {
        public ContextDefinition(ResultSet row,Item item) throws SQLException { super(row,item,Domain.CONTEXT); }
        public ContextDefinition(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Domain.CONTEXT);
        }
    }

    public static final class EchoDefinition extends Definition {
        public EchoDefinition(ResultSet row,Item item) throws SQLException { super(row,item,Domain.ECHO); }
        public EchoDefinition(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Domain.ECHO);
        }
    }
    public static final class PointerDefinition extends Definition {
        public PointerDefinition(ResultSet row,Item item) throws SQLException { super(row,item,Domain.POINTER); }
        public PointerDefinition(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells,Domain.POINTER); }
    }
    public static final class ReferenceDefinition extends Definition {
        public ReferenceDefinition(ResultSet row,Item item) throws SQLException { super(row,item,Domain.REFERENCE); }
        public ReferenceDefinition(int id,int user,Item item,String data,int stack,int sells) { super(id,user,item,data,stack,sells,Domain.REFERENCE); }
        int sourceRoom() { return super.metadata.room(); }
        int sourceVariable() { return super.metadata.reference(); }
    }

    public static final class Give extends Effect {
        public Give(ResultSet row,Item item) throws SQLException { super(row,item,Operation.GIVE); }
        public Give(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Operation.GIVE);
        }
    }

    public static final class Modify extends Effect {
        public Modify(ResultSet row,Item item) throws SQLException { super(row,item,Operation.CHANGE); }
        public Modify(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Operation.CHANGE);
        }
    }

    public static final class Remove extends Effect {
        public Remove(ResultSet row,Item item) throws SQLException { super(row,item,Operation.REMOVE); }
        public Remove(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Operation.REMOVE);
        }
    }

    public static final class Has extends Condition {
        public Has(ResultSet row,Item item) throws SQLException { super(row,item,Operation.HAS); }
        public Has(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Operation.HAS);
        }
    }

    public static final class Missing extends Condition {
        public Missing(ResultSet row,Item item) throws SQLException { super(row,item,Operation.MISSING); }
        public Missing(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Operation.MISSING);
        }
    }

    public static final class Compare extends Condition {
        public Compare(ResultSet row,Item item) throws SQLException { super(row,item,Operation.VALUE); }
        public Compare(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Operation.VALUE);
        }
    }

    public static final class Age extends Condition {
        public Age(ResultSet row,Item item) throws SQLException { super(row,item,Operation.AGE); }
        public Age(int id,int user,Item item,String data,int stack,int sells) {
            super(id,user,item,data,stack,sells,Operation.AGE);
        }
    }
}
