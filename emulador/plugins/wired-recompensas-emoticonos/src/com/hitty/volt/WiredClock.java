package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionDefault;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredEffect;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.games.InteractionGameTimer;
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
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.Arrays;
import java.util.List;
import java.util.Objects;

/** Half-second elapsed clocks and their WIRED actions and predicates. */
final class WiredClock {
    private static final long MAX=Integer.MAX_VALUE*2L;
    private record Pulse(HabboItem clock,long before,long current) {}
    private enum State { STOPPED, RUNNING, PAUSED }
    private WiredClock() {}

    abstract static class Counter extends InteractionDefault {
        private final boolean gameAware;
        private State state=State.STOPPED;
        private long halfSeconds;
        private long started;
        private long version;

        Counter(ResultSet row,Item item,boolean gameAware) throws SQLException {
            super(row,item); this.gameAware=gameAware; this.halfSeconds=parseTime(getExtradata());
        }
        Counter(int id,int user,Item item,String data,int stack,int sells,boolean gameAware) {
            super(id,user,item,data,stack,sells); this.gameAware=gameAware; this.halfSeconds=parseTime(data);
        }
        private static long parseTime(String data) {
            try { return Math.max(0,Math.min(Integer.MAX_VALUE,Long.parseLong(data)))*2; }
            catch (NumberFormatException ignored) { return 0; }
        }
        private long elapsed() {
            long live=state==State.RUNNING ? Math.max(0,(System.nanoTime()-started)/500_000_000L) : 0;
            return Math.min(MAX,halfSeconds+live);
        }
        private long lastPublished;
        private synchronized long time() { return elapsed(); }

        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client==null||!WiredBridgeEditor.canEdit(client.getHabbo(),room)||getRoomId()!=room.getId()) return;
            int request=args!=null&&args.length>0&&args[0] instanceof Integer code?code:0;
            control(room,client.getHabbo().getRoomUnit(),request);
        }
        @Override public void onPickUp(Room room) {
            synchronized (this) {
                if (state!=State.STOPPED) control(room,null,1);
                halfSeconds=0; lastPublished=0; setExtradata("0");
            }
            super.onPickUp(room);
        }
        private synchronized boolean control(Room room,RoomUnit actor,int operation) {
            if (!WiredBridgeEditor.supports(room)||getRoomId()!=room.getId()) return false;
            State old=state;
            long previous=elapsed();
            switch(operation) {
                case 0 -> {
                    if (old==State.RUNNING&&!gameAware) return false;
                    if (old!=State.STOPPED&&gameAware) game(room,actor,false);
                    start(room,0);
                    if (gameAware) game(room,actor,true);
                }
                case 1,2,3 -> {
                    if (operation==3&&old!=State.RUNNING) return false;
                    state=operation==3?State.PAUSED:State.STOPPED;
                    version++;
                    halfSeconds=operation==2?0:previous;
                    if (gameAware&&old!=State.STOPPED&&operation!=3) game(room,actor,false);
                }
                case 4 -> {
                    if (old!=State.PAUSED) return false;
                    start(room,previous);
                }
                default -> { return false; }
            }
            publish(room,actor,elapsed());
            return true;
        }
        private void start(Room room,long value) {
            halfSeconds=value;
            started=System.nanoTime();
            state=State.RUNNING;
            arm(room,++version);
        }
        private synchronized void adjust(Room room,RoomUnit actor,int operation,long value) {
            long previous=elapsed();
            halfSeconds=adjusted(previous,operation,value);
            started=System.nanoTime();
            publish(room,actor,halfSeconds);
        }
        private void arm(Room room,long generation) {
            Emulator.getThreading().run(()->{
                synchronized (this) {
                    if (state!=State.RUNNING||version!=generation||room.getHabboItem(getId())!=this||!room.isLoaded()) return;
                    long time=elapsed();
                    publish(room,null,time);
                    if (time<MAX) arm(room,generation);
                }
            },500);
        }
        private void publish(Room room,RoomUnit actor,long time) {
            long previous=lastPublished;
            lastPublished=time;
            if (previous/2!=time/2||!Objects.equals(getExtradata(),Long.toString(time/2))) {
                setExtradata(Long.toString(time/2));
                room.updateItemState(this);
                needsUpdate(true);
                if (state!=State.RUNNING) Emulator.getThreading().run(this);
            }
            if (time>previous) Emulator.getThreading().run(()->{
                if (room.getHabboItem(getId())==this)
                    WiredHandler.handleCustomTrigger(Trigger.class,actor,room,new Object[]{this,new Pulse(this,previous,time)});
            });
        }
    }

    private static void game(Room room,RoomUnit actor,boolean start) {
        for (var game:room.getGames()) {
            if (start&&!game.isRunning) game.start();
            else if (!start&&game.isRunning) game.stop();
        }
        Emulator.getThreading().run(()->WiredHandler.handle(
            start?WiredTriggerType.GAME_STARTS:WiredTriggerType.GAME_ENDS,actor,room,new Object[0]));
    }
    private static long adjusted(long current,int operation,long step) {
        return Math.max(0,Math.min(MAX,switch (operation) { case 0->current+step;case 1->current-step;default->step; }));
    }
    private record Config(List<Integer> items,int source,int option,int halfSeconds,boolean every) {
        static final Config DEFAULT=new Config(List.of(),100,0,0,false);
        static Config parse(JsonObject data) {
            int source=WiredBridgeEditor.integer(data,"source",0,200);
            if (!List.of(0,100,200).contains(source)) throw WiredBridgeEditor.invalid();
            return new Config(WiredBridgeEditor.furnitureIds(data),source,WiredBridgeEditor.integer(data,"option",0,5),
                WiredBridgeEditor.integer(data,"halfSeconds",0,Integer.MAX_VALUE),data.get("every").getAsBoolean());
        }
        JsonObject data(int id,String kind) {
            var data=new JsonObject();
            data.addProperty("item",id); data.addProperty("kind",kind);
            data.addProperty("source",source); data.addProperty("option",option);
            data.addProperty("halfSeconds",halfSeconds); data.addProperty("every",every);
            var pick=new JsonArray(); items.forEach(pick::add); data.add("items",pick);
            return data;
        }
    }
    private static JsonObject data(ResultSet row) throws SQLException { return new JsonParser().parse(row.getString("wired_data")).getAsJsonObject(); }
    private static List<HabboItem> clocks(Room room,HabboItem box,Config config,RoomUnit actor,Object[] event) {
        var items=switch(config.source()) {
            case 0 -> event==null?java.util.stream.Stream.<HabboItem>empty():
                Arrays.stream(event).filter(HabboItem.class::isInstance).map(HabboItem.class::cast);
            case 200 -> WiredSelector.select(room,box.getX(),box.getY(),true,false,actor,event).furniture().stream();
            default -> config.items().stream().map(room::getHabboItem);
        };
        return items.filter(Objects::nonNull).filter(item->item.getRoomId()==room.getId())
            .filter(item->item instanceof Counter||item instanceof InteractionGameTimer).toList();
    }

    abstract static class Effect extends InteractionWiredEffect implements WiredBridgeEditor.Configurable {
        private volatile Config config=Config.DEFAULT;
        private final boolean adjust;
        Effect(ResultSet row,Item i,boolean adjust) throws SQLException { super(row,i); this.adjust=adjust; }
        Effect(int id,int u,Item i,String d,int st,int sl,boolean adjust) { super(id,u,i,d,st,sl); this.adjust=adjust; }
        @Override public WiredEffectType getType() { return WiredEffectType.CALL_STACKS; }
        @Override public boolean requiresTriggeringUser() { return false; }
        @Override public boolean saveData(WiredSettings s,GameClient c) { return false; }
        @Override public void serializeWiredData(ServerMessage m,Room r) {}
        @Override public void onPickUp() { config=Config.DEFAULT; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null&&WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(data(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject d) {
            var next=Config.parse(d);
            if (next.option()>(adjust?2:4)) throw WiredBridgeEditor.invalid();
            config=next;
        }
        @Override public JsonObject editorData() { return config.data(getId(),adjust?"clock-adjust":"clock-control"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config;
            boolean changed=false;
            for (var item:clocks(room,this,current,actor,event)) {
                if (item instanceof Counter clock) {
                    if (adjust) { clock.adjust(room,actor,current.option(),current.halfSeconds()); changed=true; }
                    else changed|=clock.control(room,actor,current.option());
                } else if (item instanceof InteractionGameTimer clock) {
                    if (adjust) {
                        clock.setTimeNow((int)(adjusted(Math.max(0,clock.getTimeNow())*2L,current.option(),current.halfSeconds())/2));
                        room.updateItem(clock);
                    } else switch(current.option()) {
                        case 0 -> clock.startTimer(room);
                        case 1 -> clock.endGame(room);
                        case 2 -> { clock.endGame(room); clock.setTimeNow(30); room.updateItem(clock); }
                        case 3 -> { if (clock.isRunning()&&!clock.isPaused()) clock.pauseTimer(room); }
                        case 4 -> { if (clock.isPaused()) clock.resumeTimer(room); }
                    }
                    changed=true;
                }
            }
            return changed;
        }
    }
    public static final class Condition extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
        private volatile Config config=Config.DEFAULT;
        public Condition(ResultSet row,Item i) throws SQLException { super(row,i); }
        public Condition(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl); }
        @Override public WiredConditionType getType() { return WiredConditionType.MATCH_SSHOT; }
        @Override public boolean saveData(WiredSettings s) { return false; }
        @Override public void serializeWiredData(ServerMessage m,Room r) {}
        @Override public void onPickUp() { config=Config.DEFAULT; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null&&WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(data(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject d) { config=Config.parse(d); }
        @Override public JsonObject editorData() { return config.data(getId(),"clock-condition"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config;
            var selected=clocks(room,this,current,actor,event);
            if (selected.isEmpty()) return false;
            for (var item:selected) {
                long time=item instanceof Counter c?c.time():((InteractionGameTimer)item).getTimeNow()*2L;
                boolean matches=WiredSelector.compare(Long.compare(time,current.halfSeconds()),current.option());
                if (matches!=current.every()) return matches;
            }
            return current.every();
        }
    }

    public static final class Trigger extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
        private volatile Config config=Config.DEFAULT;
        public Trigger(ResultSet row,Item i) throws SQLException { super(row,i); }
        public Trigger(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl); }
        @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
        @Override public boolean isTriggeredByRoomUnit() { return false; }
        @Override public boolean saveData(WiredSettings s) { return false; }
        @Override public void serializeWiredData(ServerMessage m,Room r) {}
        @Override public void onPickUp() { config=Config.DEFAULT; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null&&WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(data(row)); } catch (RuntimeException invalid) { onPickUp(); }
        }
        @Override public void applyEditorData(JsonObject d) { config=Config.parse(d); }
        @Override public JsonObject editorData() { return config.data(getId(),"clock-trigger"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)||event==null||event.length!=2||!(event[1] instanceof Pulse pulse)) return false;
            var current=config;
            return pulse.before()<current.halfSeconds()&&pulse.current()>=current.halfSeconds()
                &&clocks(room,this,current,actor,event).contains(pulse.clock());
        }
    }

    public static final class Plain extends Counter {
        public Plain(ResultSet row,Item i) throws SQLException { super(row,i,false); }
        public Plain(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,false); }
    }
    public static final class PlainAlternate extends Counter {
        public PlainAlternate(ResultSet row,Item i) throws SQLException { super(row,i,false); }
        public PlainAlternate(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,false); }
    }
    public static final class GameCounter extends Counter {
        public GameCounter(ResultSet row,Item i) throws SQLException { super(row,i,true); }
        public GameCounter(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,true); }
    }
    public static final class GameAlternate extends Counter {
        public GameAlternate(ResultSet row,Item i) throws SQLException { super(row,i,true); }
        public GameAlternate(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,true); }
    }
    public static final class Control extends Effect {
        public Control(ResultSet row,Item i) throws SQLException { super(row,i,false); }
        public Control(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,false); }
    }
    public static final class Adjust extends Effect {
        public Adjust(ResultSet row,Item i) throws SQLException { super(row,i,true); }
        public Adjust(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,true); }
    }
}
