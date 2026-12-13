package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ItemInteraction;
import com.eu.habbo.habbohotel.items.ItemManager;
import com.eu.habbo.habbohotel.items.interactions.InteractionWired;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredTrigger;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.habbohotel.wired.WiredHandler;
import com.eu.habbo.habbohotel.wired.WiredTriggerType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.Comparator;
import java.util.List;
import java.util.UUID;
import java.util.concurrent.ConcurrentHashMap;

final class WiredChest {
    private static final ConcurrentHashMap<Habbo,Pending> PENDING = new ConcurrentHashMap<>();
    private static final int[] MAX = {100, 5000};
    private record Proposal(int pay, int reward, int offer, int offerType, int receive, int receiveType) {
        boolean empty() { return pay==0 && reward==0 && offer==0 && receive==0; }
    }
    private record Pending(String token, Room room, Start source, Contract contract, Chest coins, Chest furni, Proposal terms) {}
    private record Completion(int source, int contract, int code, int itemCount, int credits) {}

    private WiredChest() {}

    static void register(ItemManager manager) {
        manager.addItemInteraction(new ItemInteraction("wf_storage_coins1", Coins.class));
        manager.addItemInteraction(new ItemInteraction("wf_storage_coins2", CoinsLarge.class));
        manager.addItemInteraction(new ItemInteraction("wf_storage_furni1", Furniture.class));
        manager.addItemInteraction(new ItemInteraction("wf_storage_furni2", FurnitureLarge.class));
        manager.addItemInteraction(new ItemInteraction("wf_contract_payment", Payment.class));
        manager.addItemInteraction(new ItemInteraction("wf_contract_reward", Reward.class));
        manager.addItemInteraction(new ItemInteraction("wf_contract_trade", Trade.class));
        manager.addItemInteraction(new ItemInteraction("wf_act_init_transaction", Start.class));
        manager.addItemInteraction(new ItemInteraction("wf_act_cancel_transaction", Cancel.class));
        manager.addItemInteraction(new ItemInteraction("wf_act_give_currency", GiveCredits.class));
        manager.addItemInteraction(new ItemInteraction("wf_act_give_furni", GiveFurniture.class));
        manager.addItemInteraction(new ItemInteraction("wf_cnd_chest_has_items", HasItems.class));
        manager.addItemInteraction(new ItemInteraction("wf_cnd_chest_has_item_type", HasType.class));
        manager.addItemInteraction(new ItemInteraction("wf_trg_transaction_complete", Completed.class));
        manager.addItemInteraction(new ItemInteraction("wf_trg_transaction_fail", Failed.class));
        manager.addItemInteraction(new ItemInteraction("wf_xtra_custom_contract", Custom.class));
        manager.addItemInteraction(new ItemInteraction("wf_xtra_scan_chest_furni_by_type", Scan.class));
    }

    static IllegalArgumentException refused(String text) { return new IllegalArgumentException(text); }

    private static boolean owner(Habbo player, HabboItem box) { return player.getHabboInfo().getId()==box.getUserId(); }

    private static boolean live(Room room, Habbo player) {
        return WiredBridgeEditor.supports(room) && player.getClient()!=null && player.getClient().getChannel().isActive() &&
            player.getHabboInfo().getCurrentRoom()==room && player.getRoomUnit()!=null && player.getRoomUnit().isInRoom();
    }

    private static boolean local(Room room, HabboItem box) { return room.getHabboItem(box.getId())==box; }

    private static boolean usable(Room room, HabboItem source, Chest chest) {
        return chest!=null && local(room,source) && local(room,chest) && chest.getUserId()==source.getUserId() && chest.config().option()==1;
    }

    private static boolean tradeAllowed(Room room, Habbo player) {
        return live(room,player) && player.getHabboStats().allowTrade() && room.getActiveTradeForHabbo(player)==null;
    }

    private static JsonObject inventory(Habbo player, int targetType) {
        var data = new JsonObject();
        var entries = new JsonArray();
        player.getInventory().getItemsComponent().getItemsAsValueCollection().stream()
            .filter(item -> item.getBaseItem().allowTrade() && !(item instanceof InteractionWired) &&
                (targetType==0 || targetType==item.getBaseItem().getId()))
            .sorted(Comparator.comparingInt(HabboItem::getId)).limit(200).forEach(item -> {
                var row=new JsonObject();
                row.addProperty("id",item.getId());
                row.addProperty("name",item.getBaseItem().getFullName());
                entries.add(row);
            });
        data.add("inventory",entries);
        return data;
    }

    static boolean canPickUp(HabboItem item) {
        if (!(item instanceof Chest chest)) return true;
        try {
            var stock = WiredChestStore.stock(chest);
            return stock.credits()==0 && stock.items()==0;
        } catch (SQLException error) { return false; }
    }

    static JsonObject request(Habbo player, String payload) throws SQLException {
        JsonObject data;
        String action;
        try {
            data = new JsonParser().parse(payload).getAsJsonObject();
            action=data.get("action").getAsString();
        }
        catch (RuntimeException invalid) { throw WiredBridgeEditor.invalid(); }
        Room room=player.getHabboInfo().getCurrentRoom();
        if (!live(room,player)) throw refused("Abre este cofre desde su sala.");
        if (action.equals("confirm") || action.equals("reject") || action.equals("contractStock")) {
            var pending = PENDING.get(player);
            if (pending==null || pending.room()!=room || !data.has("token") || !pending.token().equals(data.get("token").getAsString()))
                throw refused("Esta propuesta ya expiró.");
            if (action.equals("contractStock")) return inventory(player,pending.terms().offerType());
            var ids = action.equals("confirm") ? WiredBridgeEditor.furnitureIds(data) : List.<Integer>of();
            if (!PENDING.remove(player,pending)) throw refused("Esta propuesta ya fue atendida.");
            if (action.equals("reject")) {
                complete(player,pending,1);
                return new JsonObject();
            }
            var terms=pending.terms();
            try {
                if (!tradeAllowed(room,player) || !local(room,pending.contract()) ||
                    (terms.pay()>0 || terms.reward()>0) && !usable(room,pending.source(),pending.coins()) ||
                    (terms.offer()>0 || terms.receive()>0) && !usable(room,pending.source(),pending.furni()) ||
                    ids.size()!=terms.offer()) throw refused("La propuesta o los muebles ofrecidos ya no están disponibles.");
                WiredChestStore.move(room,player,pending.source().getId(),pending.coins(),pending.furni(),
                    new WiredChestStore.Terms(terms.pay(),terms.reward(),terms.receive(),terms.receiveType(),ids,terms.offerType()));
            } catch (SQLException | IllegalArgumentException failure) {
                complete(player,pending,3);
                throw failure;
            }
            complete(player,pending,0);
            return new JsonObject();
        }
        int id=WiredBridgeEditor.integer(data,"item",1,Integer.MAX_VALUE);
        if (!(room.getHabboItem(id) instanceof Chest chest) ||
            !owner(player,chest) && chest.config().option()!=2) throw refused("No tienes acceso a este cofre.");
        if (action.equals("stock")) return stock(player,chest);
        if (!action.equals("deposit") && !action.equals("withdraw")) throw WiredBridgeEditor.invalid();
        if (!tradeAllowed(room,player) || action.equals("withdraw") && !owner(player,chest)) throw refused("No puedes realizar este movimiento.");
        int amount=WiredBridgeEditor.integer(data,"amount",0,chest.coins?chest.capacity():20);
        boolean deposits=action.equals("deposit");
        var items=deposits&&!chest.coins ? WiredBridgeEditor.furnitureIds(data) : List.<Integer>of();
        if (deposits&&!chest.coins ? items.isEmpty() : amount==0) throw refused("Elige qué quieres mover.");
        WiredChestStore.move(room,player,chest.getId(),chest.coins?chest:null,chest.coins?null:chest,
            new WiredChestStore.Terms(chest.coins&&deposits?amount:0,chest.coins&&!deposits?amount:0,
                !chest.coins&&!deposits?amount:0,0,items,0));
        return stock(player,chest);
    }

    private static JsonObject stock(Habbo player, Chest chest) throws SQLException {
        var result = chest.coins ? new JsonObject() : inventory(player,0);
        var stock=WiredChestStore.stock(chest);
        result.addProperty("amount",chest.coins?stock.credits():stock.items());
        result.addProperty("canWithdraw",owner(player,chest));
        result.addProperty("capacity",chest.capacity());
        return result;
    }

    static void leave(Habbo player) {
        PENDING.remove(player);
    }

    private static void complete(Habbo player, Pending pending, int code) {
        Room room=pending.room();
        if (!live(room,player)) return;
        publish(player,"chest-outcome",pending.source().getId(),"",pending.token());
        var terms=pending.terms();
        int delta=code==0 ? terms.reward()-terms.pay() : 0;
        int items=code==0 ? terms.receive()-terms.offer() : 0;
        var result=new Completion(pending.source().getId(),pending.contract().getId(),code,items,delta);
        WiredHandler.handleCustomTrigger(code==0?Completed.class:Failed.class,player.getRoomUnit(),room,new Object[]{result});
    }

    private static void publish(Habbo player, String kind, int item, String title, String token) {
        var view=new JsonObject();
        view.addProperty("kind",kind);
        view.addProperty("item",item);
        view.addProperty("title",title);
        view.addProperty("token",token);
        var packet=new ServerMessage(VoltBridgePlugin.WIRED_EDITOR);
        packet.appendString(view.toString());
        player.getClient().sendResponse(packet);
    }

    private static List<Chest> selected(Room room, HabboItem box, WiredStackTools.Config config, RoomUnit actor, Object[] event) {
        var candidates=config.items().isEmpty() ? WiredSelector.select(room,box.getX(),box.getY(),true,false,actor,event).furniture().stream()
            .sorted(Comparator.comparingInt(HabboItem::getId)).toList() :
            config.items().stream().map(room::getHabboItem).toList();
        return candidates.stream().filter(Chest.class::isInstance).map(Chest.class::cast).filter(chest->usable(room,box,chest)).toList();
    }

    abstract static class Chest extends WiredStackTools.Addon {
        final boolean coins, large;
        Chest(ResultSet row,Item item,boolean coins,boolean large) throws SQLException { super(row,item,"chest-settings"); this.coins=coins; this.large=large; }
        Chest(int id,int uid,Item item,String data,int stack,int sells,boolean coins,boolean large) { super(id,uid,item,data,stack,sells,"chest-settings"); this.coins=coins; this.large=large; }
        int capacity() { return (coins ? MAX[1] : MAX[0]) * (large ? 2 : 1); }
        @Override public boolean mayConfigure(Habbo player) { return owner(player,this); }
        @Override public void onClick(GameClient client,Room room,Object[] args) {
            if (client==null || !live(room,client.getHabbo())) return;
            Habbo player=client.getHabbo();
            if (owner(player,this) || config().option()==2) {
                var view=editorData();
                view.addProperty("kind",coins?"chest-credits":"chest-furniture");
                view.addProperty("title",config().text().isBlank()?getBaseItem().getFullName():config().text());
                var packet=new ServerMessage(VoltBridgePlugin.WIRED_EDITOR);
                packet.appendString(view.toString());
                client.sendResponse(packet);
            }
        }
    }

    public static final class Coins extends Chest {
        public Coins(ResultSet row,Item item) throws SQLException { super(row,item,true,false); }
        public Coins(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,true,false); }
    }
    public static final class CoinsLarge extends Chest {
        public CoinsLarge(ResultSet row,Item item) throws SQLException { super(row,item,true,true); }
        public CoinsLarge(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,true,true); }
    }
    public static final class Furniture extends Chest {
        public Furniture(ResultSet row,Item item) throws SQLException { super(row,item,false,false); }
        public Furniture(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,false,false); }
    }
    public static final class FurnitureLarge extends Chest {
        public FurnitureLarge(ResultSet row,Item item) throws SQLException { super(row,item,false,true); }
        public FurnitureLarge(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,false,true); }
    }

    abstract static class Contract extends WiredStackTools.Addon {
        final int mode;
        Contract(ResultSet row,Item item,String kind,int mode) throws SQLException { super(row,item,kind); this.mode=mode; }
        Contract(int id,int uid,Item item,String data,int stack,int sells,String kind,int mode) { super(id,uid,item,data,stack,sells,kind); this.mode=mode; }
        @Override public boolean mayConfigure(Habbo player) { return owner(player,this); }
        Proposal proposal(Custom custom) {
            var terms=config();
            var details=custom==null?terms:custom.config();
            int offerCount=details.option()&1, rewardCount=(details.option()>>1)&1;
            int itemType=details.items().isEmpty()?0:details.items().get(0);
            if (custom!=null) {
                offerCount=Math.min(20,details.amount());
                rewardCount=Math.min(20,details.variable());
            }
            return new Proposal(mode!=1?terms.amount():0,mode!=0?Math.min(864000,terms.variable()):0,
                mode!=1?offerCount:0,itemType,mode!=0?rewardCount:0,itemType);
        }
    }
    public static final class Payment extends Contract {
        public Payment(ResultSet row,Item item) throws SQLException { super(row,item,"chest-payment",0); }
        public Payment(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"chest-payment",0); }
    }
    public static final class Reward extends Contract {
        public Reward(ResultSet row,Item item) throws SQLException { super(row,item,"chest-reward",1); }
        public Reward(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"chest-reward",1); }
    }
    public static final class Trade extends Contract {
        public Trade(ResultSet row,Item item) throws SQLException { super(row,item,"chest-trade",2); }
        public Trade(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"chest-trade",2); }
    }

    public static final class Start extends WiredStackTools.Effect {
        public Start(ResultSet row,Item item) throws SQLException { super(row,item,"chest-start"); }
        public Start(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"chest-start"); }
        @Override public boolean mayConfigure(Habbo player) { return owner(player,this); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room) || actor==null) return false;
            var player=room.getHabbo(actor);
            if (player==null || !tradeAllowed(room,player)) return false;
            var current=config();
            if (!(room.getHabboItem(current.variable()) instanceof Contract contract) || contract.getUserId()!=getUserId()) return false;
            var custom=room.getItemsAt(getX(),getY()).stream().filter(Custom.class::isInstance).map(Custom.class::cast)
                .filter(addon->addon.getX()==getX()&&addon.getY()==getY()&&addon.getUserId()==getUserId())
                .min(Comparator.comparingDouble(HabboItem::getZ)).orElse(null);
            var proposal=contract.proposal(custom);
            if (proposal.empty()) return false;
            var chests=selected(room,this,current,actor,event);
            var coins=chests.stream().filter(box->box.coins).findFirst().orElse(null);
            var furni=chests.stream().filter(box->!box.coins).findFirst().orElse(null);
            var pending=new Pending(UUID.randomUUID().toString(),room,this,contract,coins,furni,proposal);
            if (PENDING.putIfAbsent(player,pending)!=null) return false;
            var view=new JsonObject();
            view.addProperty("kind","chest-proposal");
            view.addProperty("item",getId());
            view.addProperty("token",pending.token());
            view.addProperty("title",contract.config().text().isBlank()?"Contrato WIRED":contract.config().text());
            view.addProperty("pay",proposal.pay());
            view.addProperty("reward",proposal.reward());
            view.addProperty("offer",proposal.offer());
            view.addProperty("receive",proposal.receive());
            var packet=new ServerMessage(VoltBridgePlugin.WIRED_EDITOR);
            packet.appendString(view.toString());
            player.getClient().sendResponse(packet);
            int seconds=Math.min(120,Math.max(10,current.amount()));
            player.getClient().getChannel().eventLoop().schedule(()->{
                if (PENDING.remove(player,pending)) complete(player,pending,2);
            },seconds,java.util.concurrent.TimeUnit.SECONDS);
            return true;
        }
    }
    public static final class Cancel extends WiredStackTools.Effect {
        public Cancel(ResultSet row,Item item) throws SQLException { super(row,item,"chest-cancel"); }
        public Cancel(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"chest-cancel"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room) || actor==null) return false;
            var player=room.getHabbo(actor);
            var pending=player==null?null:PENDING.get(player);
            if (pending==null || pending.room()!=room || pending.source().getUserId()!=getUserId() ||
                config().variable()!=0 && config().variable()!=pending.contract().getId()) return false;
            player.getClient().getChannel().eventLoop().execute(()->{ if (PENDING.remove(player,pending)) complete(player,pending,1); });
            return true;
        }
    }

    abstract static class Give extends WiredStackTools.Effect {
        final boolean credits;
        Give(ResultSet row,Item item,boolean credits) throws SQLException { super(row,item,credits?"chest-give-credits":"chest-give-furni"); this.credits=credits; }
        Give(int id,int uid,Item item,String data,int stack,int sells,boolean credits) { super(id,uid,item,data,stack,sells,credits?"chest-give-credits":"chest-give-furni"); this.credits=credits; }
        @Override public boolean mayConfigure(Habbo player) { return owner(player,this); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room) || actor==null) return false;
            var player=room.getHabbo(actor);
            if (player==null || !live(room,player)) return false;
            var current=config();
            var chest=selected(room,this,current,actor,event).stream().filter(box->box.coins==credits).findFirst().orElse(null);
            if (chest==null || current.amount()==0) return false;
            player.getClient().getChannel().eventLoop().execute(()->{
                if (!tradeAllowed(room,player) || !usable(room,this,chest)) return;
                int amount=Math.min(current.amount(),credits?chest.capacity():20);
                int code=0;
                try {
                    WiredChestStore.move(room,player,getId(),credits?chest:null,credits?null:chest,
                        new WiredChestStore.Terms(0,credits?amount:0,credits?0:amount,current.variable(),List.of(),0));
                } catch (SQLException | IllegalArgumentException failure) { code=3; }
                var outcome=new Completion(getId(),0,code,code==0&&!credits?amount:0,code==0&&credits?amount:0);
                WiredHandler.handleCustomTrigger(code==0?Completed.class:Failed.class,player.getRoomUnit(),room,new Object[]{outcome});
            });
            return true;
        }
    }
    public static final class GiveCredits extends Give {
        public GiveCredits(ResultSet row,Item item) throws SQLException { super(row,item,true); }
        public GiveCredits(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,true); }
    }
    public static final class GiveFurniture extends Give {
        public GiveFurniture(ResultSet row,Item item) throws SQLException { super(row,item,false); }
        public GiveFurniture(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,false); }
    }

    abstract static class Check extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
        final boolean type;
        private record CheckConfig(int amount,int comparison,int itemType,List<Integer> items,int source,
                                   int comparisonVariable,int variableTarget,int variableSource,List<Integer> targets) {}
        private static final CheckConfig EMPTY=new CheckConfig(0,4,0,List.of(),100,0,-10,0,List.of());
        private volatile CheckConfig config=EMPTY;
        Check(ResultSet row,Item item,boolean type) throws SQLException { super(row,item); this.type=type; }
        Check(int id,int uid,Item item,String data,int stack,int sells,boolean type) { super(id,uid,item,data,stack,sells); this.type=type; }
        @Override public WiredConditionType getType() { return WiredConditionType.FURNI_HAS_FURNI; }
        @Override public boolean saveData(WiredSettings settings) { return false; }
        @Override public void serializeWiredData(ServerMessage packet,Room room) {}
        @Override public void onPickUp() { config=EMPTY; }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(new JsonParser().parse(row.getString("wired_data")).getAsJsonObject()); } catch (RuntimeException error) { onPickUp(); }
        }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null && WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
        }
        @Override public String getWiredData() { return editorData().toString(); }
        private static int integer(JsonObject data,String key,int min,int max,int fallback) {
            return data.has(key)?WiredBridgeEditor.integer(data,key,min,max):fallback;
        }
        @Override public void applyEditorData(JsonObject data) {
            var items=WiredBridgeEditor.furnitureIds(data);
            int source=integer(data,"source",0,201,items.isEmpty()?200:100);
            int target=integer(data,"variableTarget",-20,1,-10);
            int variableSource=integer(data,"variableSource",0,201,0);
            if (target!=0 && target!=1 && target!=-10 && target!=-20) throw WiredBridgeEditor.invalid();
            if (target==1 && variableSource!=0 && variableSource!=200 && variableSource!=201) throw WiredBridgeEditor.invalid();
            config=new CheckConfig(WiredBridgeEditor.integer(data,"amount",0,1000000),
                WiredBridgeEditor.integer(data,"option",0,5),integer(data,"variable",0,Integer.MAX_VALUE,0),
                items,WiredSources.validate(source),integer(data,"comparisonVariable",0,Integer.MAX_VALUE,0),
                target,WiredSources.validate(variableSource),data.has("targets")?WiredBridgeEditor.furnitureIds(data,"targets"):List.of());
        }
        @Override public JsonObject editorData() {
            var state=config;
            var data=new WiredStackTools.Config(state.amount(),state.comparison(),state.itemType(),"",state.items())
                .toJson(this,type?"chest-has-type":"chest-has");
            data.addProperty("source",state.source());
            data.addProperty("comparisonVariable",state.comparisonVariable());
            data.addProperty("variableTarget",state.variableTarget());
            data.addProperty("variableSource",state.variableSource());
            var targets=new com.google.gson.JsonArray();
            state.targets().forEach(targets::add);
            data.add("targets",targets);
            return data;
        }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room)) return false;
            var current=config;
            var chests=WiredSources.furniture(current.source(),room,this,current.items(),actor,event).stream()
                .filter(Chest.class::isInstance).map(Chest.class::cast).filter(chest->usable(room,this,chest)).toList();
            if (chests.isEmpty()) return false;
            long total=0;
            try {
                for (var chest:chests) {
                    var stock=WiredChestStore.stock(chest);
                    total+=type?stock.byType().getOrDefault(current.itemType(),0):stock.credits()+stock.items();
                }
            } catch (SQLException failure) { return false; }
            if (current.comparisonVariable()==0) return compare(total,current.amount(),current.comparison());
            if (current.variableTarget()<0) return compareVariable(room,current,null,event,total);
            if (current.variableTarget()==0) for (var holder:WiredSources.furniture(current.variableSource(),room,this,current.targets(),actor,event)) {
                if (compareVariable(room,current,holder,event,total)) return true;
            }
            if (current.variableTarget()==1) for (var holder:WiredSources.avatars(current.variableSource(),room,this,actor,event)) {
                if (compareVariable(room,current,holder,event,total)) return true;
            }
            return false;
        }

        private boolean compareVariable(Room room,CheckConfig current,Object holder,Object[] event,long total) {
            var value=WiredVariables.readNumber(room,current.comparisonVariable(),holder,event);
            return value!=null && compare(total,value,current.comparison());
        }

        private static boolean compare(long total,long value,int operation) {
            return switch (operation) {
                case 1 -> total==value;
                case 2 -> total<=value;
                case 3 -> total!=value;
                case 4 -> total>value;
                case 5 -> total<value;
                default -> total>=value;
            };
        }
    }
    public static final class HasItems extends Check {
        public HasItems(ResultSet row,Item item) throws SQLException { super(row,item,false); }
        public HasItems(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,false); }
    }
    public static final class HasType extends Check {
        public HasType(ResultSet row,Item item) throws SQLException { super(row,item,true); }
        public HasType(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,true); }
    }

    abstract static class Result extends InteractionWiredTrigger implements WiredBridgeEditor.Configurable {
        final boolean success;
        private volatile WiredStackTools.Config config=WiredStackTools.Config.EMPTY;
        Result(ResultSet row,Item item,boolean success) throws SQLException { super(row,item); this.success=success; }
        Result(int id,int uid,Item item,String data,int stack,int sells,boolean success) { super(id,uid,item,data,stack,sells); this.success=success; }
        @Override public WiredTriggerType getType() { return WiredTriggerType.CUSTOM; }
        @Override public boolean saveData(WiredSettings settings) { return false; }
        @Override public boolean isTriggeredByRoomUnit() { return true; }
        @Override public void serializeWiredData(ServerMessage packet,Room room) {}
        @Override public void onPickUp() { config=WiredStackTools.Config.EMPTY; }
        @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
            try { applyEditorData(new JsonParser().parse(row.getString("wired_data")).getAsJsonObject()); } catch (RuntimeException error) { onPickUp(); }
        }
        @Override public void onClick(GameClient c,Room r,Object[] args) {
            if (c!=null&&WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
        }
        @Override public String getWiredData() { return editorData().toString(); }
        @Override public void applyEditorData(JsonObject data) { config=WiredStackTools.Config.from(data); }
        @Override public JsonObject editorData() { return config.toJson(this,success?"chest-completed":"chest-failed"); }
        @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
            if (!WiredBridgeEditor.supports(room) || actor==null || event==null || event.length!=1 || !(event[0] instanceof Completion result)) return false;
            var source=room.getHabboItem(result.source());
            return source!=null && source.getUserId()==getUserId() && (result.code()==0)==success &&
                (config.variable()==0||config.variable()==result.contract()) &&
                (config.items().isEmpty()||config.items().contains(result.source())) &&
                (success||config.option()==0||config.option()==result.code());
        }
    }
    public static final class Completed extends Result {
        public Completed(ResultSet row,Item item) throws SQLException { super(row,item,true); }
        public Completed(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,true); }
    }
    public static final class Failed extends Result {
        public Failed(ResultSet row,Item item) throws SQLException { super(row,item,false); }
        public Failed(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,false); }
    }
    public static final class Custom extends WiredStackTools.Addon {
        public Custom(ResultSet row,Item item) throws SQLException { super(row,item,"chest-custom"); }
        public Custom(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"chest-custom"); }
        @Override public boolean mayConfigure(Habbo player) { return owner(player,this); }
    }
    public static final class Scan extends WiredStackTools.Addon {
        public Scan(ResultSet row,Item item) throws SQLException { super(row,item,"chest-scan"); }
        public Scan(int id,int uid,Item item,String data,int stack,int sells) { super(id,uid,item,data,stack,sells,"chest-scan"); }
    }

    static void scan(com.eu.habbo.plugin.events.furniture.wired.WiredStackTriggeredEvent event) {
        if (event.isCancelled() || !WiredBridgeEditor.supports(event.room)) return;
        for (var item:event.room.getItemsAt(event.trigger.getX(),event.trigger.getY())) {
            if (!(item instanceof Scan scan) || scan.getX()!=event.trigger.getX() || scan.getY()!=event.trigger.getY()) continue;
            var current=scan.config();
            if (current.variable()==0) continue;
            int total=0;
            var chests=selected(event.room,scan,current,event.roomUnit,new Object[0]);
            try {
                for (var chest:chests) if (!chest.coins) total+=WiredChestStore.stock(chest).byType().getOrDefault(current.amount(),0);
                WiredVariables.captureNumber(event.room,current.variable(),event.roomUnit,new Object[0],total);
            } catch (SQLException ignored) { }
        }
    }
}
