package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.LinkedHashMap;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Map;
import java.util.concurrent.atomic.AtomicInteger;

/** Messages and keyed values between loaded, owner-isolated Volt links. */
final class WiredLinks {
    static void register(ItemManager items) {
        items.addItemInteraction(new ItemInteraction("wf_link",Endpoint.class));
        items.addItemInteraction(new ItemInteraction("wf_act_send_message",SendMessage.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_receive_message",ReceiveMessage.class));
        items.addItemInteraction(new ItemInteraction("wf_act_send_dataframe",SendFrame.class));
        items.addItemInteraction(new ItemInteraction("wf_trg_receive_dataframe",ReceiveFrame.class));
        items.addItemInteraction(new ItemInteraction("wf_xtra_link_speaker",Speaker.class));
    }

    private record Row(String text,Long number) {}
    private record Delivery(int hops,Endpoint endpoint,String message,Map<String,Row> frame,AtomicInteger remaining) {}
    private WiredLinks() {}

    private static Delivery payload(Object[] event) {
        if (event!=null) for (Object value:event) if (value instanceof Delivery message) return message;
        return null;
    }

    private static Map<String,String> rows(String text) {
        var result=new LinkedHashMap<String,String>();
        for (String line:text.lines().toList()) {
            if (line.isBlank()) continue;
            String[] pair=line.split("=",2);
            if (pair.length!=2||!pair[0].matches("[a-zA-Z0-9_]{1,30}")||result.size()>=12||
                result.putIfAbsent(pair[0],pair[1])!=null) throw WiredBridgeEditor.invalid();
        }
        return result;
    }

    public static final class Endpoint extends WiredStackTools.Addon {
        public Endpoint(ResultSet r,Item i) throws SQLException { super(r,i,"link-endpoint"); }
        public Endpoint(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"link-endpoint"); }
        @Override public boolean mayConfigure(Habbo actor) { return actor.getHabboInfo().getId()==getUserId(); }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null&&c.getHabbo()!=null&&mayConfigure(c.getHabbo())) super.onClick(c,r,args);
        }
        @Override public void applyEditorData(JsonObject data) {
            if (!data.get("text").getAsString().matches("[a-zA-Z0-9_ -]{0,36}")) throw WiredBridgeEditor.invalid();
            super.applyEditorData(data);
        }
        String network() { return config().text().toLowerCase(java.util.Locale.ROOT); }
        boolean receiveLocal() { return config().option()==1; }
    }

    abstract static class Sender extends WiredStackTools.Effect {
        private final boolean dataframe;
        Sender(ResultSet r,Item i,boolean dataframe) throws SQLException { super(r,i,dataframe?"link-send-frame":"link-send"); this.dataframe=dataframe; }
        Sender(int id,int uid,Item i,String d,int st,int sl,boolean df) { super(id,uid,i,d,st,sl,df?"link-send-frame":"link-send"); this.dataframe=df; }
        @Override public void applyEditorData(JsonObject json) {
            if (dataframe) rows(json.get("text").getAsString());
            super.applyEditorData(json);
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var config=config();
            var incoming=payload(event);
            int hops=incoming==null?0:incoming.hops()+1;
            if (hops>9||config.items().isEmpty()) return false;
            Map<String,Row> data=null;
            String message="";
            if (dataframe) {
                data=new LinkedHashMap<>();
                for (var row:rows(config.text()).entrySet()) {
                    var text=WiredVariableAddons.text(room,this,actor,event,row.getValue());
                    Long number=null;
                    try {
                        if (text.matches("\\$[1-9][0-9]{0,9}")) number=WiredVariables.readNumber(room,Integer.parseInt(text.substring(1)),actor,event);
                        else number=Long.valueOf(text);
                    } catch (NumberFormatException ignored) {}
                    data.put(row.getKey(),new Row(number==null?text:number.toString(),number));
                }
            } else if (config.option()==1) {
                message=WiredVariableAddons.text(room,this,actor,event,config.text());
            } else if (incoming!=null&&incoming.frame()==null) {
                message=incoming.message();
            } else {
                message=event==null?"null":java.util.Arrays.stream(event).filter(String.class::isInstance)
                    .map(String.class::cast).findFirst().orElse("null");
            }
            var endpoints=config.items().stream().map(room::getHabboItem).filter(Endpoint.class::isInstance)
                .map(Endpoint.class::cast).toList();
            return send(room,endpoints,new Delivery(hops,null,message,data==null?null:Map.copyOf(data),
                incoming==null?new AtomicInteger(128):incoming.remaining()));
        }
    }

    private static boolean send(Room room,List<Endpoint> endpoints,Delivery message) {
        if (endpoints.isEmpty()) return false;
        var reached=new LinkedHashSet<Integer>();
        boolean delivered=false;
        for (Endpoint source:endpoints) {
            if (source.getRoomId()!=room.getId()) continue;
            if (source.receiveLocal()&&reached.add(source.getId())) {
                if (message.remaining().getAndDecrement()<=0) return delivered;
                deliver(room,source,message);
                delivered=true;
            }
            if (source.network().isBlank()) continue;
            var rooms=Emulator.getGameEnvironment().getRoomManager().getActiveRooms();
            for (Room dest:rooms) {
                if (!WiredBridgeEditor.supports(dest)||!dest.isLoaded()) continue;
                for (HabboItem furniture:dest.getFloorItems()) {
                    if (reached.size()>=64) return delivered;
                    if (!(furniture instanceof Endpoint endpoint)||endpoint==source||endpoint.getUserId()!=source.getUserId()||
                        !endpoint.network().equals(source.network())||dest==room&&!endpoint.receiveLocal()||!reached.add(endpoint.getId())) continue;
                    if (message.remaining().getAndDecrement()<=0) return delivered;
                    if (room==dest) deliver(room,endpoint,message);
                    else Emulator.getThreading().run(()->deliver(dest,endpoint,message));
                    delivered=true;
                }
            }
        }
        return delivered;
    }

    private static void deliver(Room room,Endpoint endpoint,Delivery original) {
        if (!room.isLoaded()||room.getHabboItem(endpoint.getId())!=endpoint) return;
        var incoming=new Delivery(original.hops(),endpoint,original.message(),original.frame(),original.remaining());
        for (HabboItem box:room.getFloorItems()) if (box instanceof Speaker speaker&&speaker.config().items().contains(endpoint.getId())) {
            String message=original.frame()==null?original.message():original.frame().entrySet().stream()
                .map(row->row.getKey()+"="+row.getValue().text()).collect(java.util.stream.Collectors.joining(" · "));
            for (Habbo user:room.getHabbos()) user.whisper(message.length()>240?message.substring(0,240):message);
        }
        WiredHandler.handleCustomTrigger(original.frame()==null?ReceiveMessage.class:ReceiveFrame.class,null,room,new Object[]{endpoint,incoming});
    }

    public static final class SendMessage extends Sender {
        public SendMessage(ResultSet r,Item i) throws SQLException { super(r,i,false); }
        public SendMessage(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,false); }
    }
    public static final class SendFrame extends Sender {
        public SendFrame(ResultSet r,Item i) throws SQLException { super(r,i,true); }
        public SendFrame(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,true); }
    }
    public static final class Speaker extends WiredStackTools.Addon {
        public Speaker(ResultSet r,Item i) throws SQLException { super(r,i,"link-speaker"); }
        public Speaker(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,"link-speaker"); }
    }

    abstract static class Receiver extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
        private final boolean dataframe;
        private volatile WiredStackTools.Config config=WiredStackTools.Config.EMPTY;
        Receiver(ResultSet r,Item i,boolean df) throws SQLException { super(r,i); dataframe=df; }
        Receiver(int id,int uid,Item i,String d,int st,int sl,boolean df) { super(id,uid,i,d,st,sl); dataframe=df; }
        @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
        @Override public boolean isTriggeredByRoomUnit() { return false; }
        @Override public boolean saveData(WiredSettings s) { return false; }
        @Override public void serializeWiredData(ServerMessage m,Room r) {}
        @Override public void onPickUp() { config=WiredStackTools.Config.EMPTY; }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null&&WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
        }
        @Override public JsonObject editorData() { return config.toJson(this,dataframe?"link-receive-frame":"link-receive"); }
        @Override public void applyEditorData(JsonObject data) {
            if (dataframe) rows(data.get("text").getAsString()).values().forEach(value->{
                if (Integer.parseInt(value)<1) throw WiredBridgeEditor.invalid();
            });
            config=WiredStackTools.Config.from(data);
        }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(new JsonParser().parse(row.getString("wired_data")).getAsJsonObject()); }
            catch (RuntimeException failure) { onPickUp(); }
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            var message=payload(event);
            var current=config;
            if (!WiredBridgeEditor.supports(room)||message==null||!current.items().contains(message.endpoint().getId())||
                dataframe!=(message.frame()!=null)) return false;
            if (!dataframe) return current.text().isBlank()||current.text().equals(message.message());
            for (var binding:rows(current.text()).entrySet()) {
                var value=message.frame().get(binding.getKey());
                if (value==null||value.number()==null||
                    !WiredVariables.captureNumber(room,Integer.parseInt(binding.getValue()),message.endpoint(),event,value.number())) return false;
            }
            return true;
        }
    }
    public static final class ReceiveMessage extends Receiver {
        public ReceiveMessage(ResultSet r,Item i) throws SQLException { super(r,i,false); }
        public ReceiveMessage(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,false); }
    }
    public static final class ReceiveFrame extends Receiver {
        public ReceiveFrame(ResultSet r,Item i) throws SQLException { super(r,i,true); }
        public ReceiveFrame(int id,int uid,Item i,String d,int st,int sl) { super(id,uid,i,d,st,sl,true); }
    }
}
