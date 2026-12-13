package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.items.interactions.*;
import com.eu.habbo.habbohotel.items.interactions.wired.conditions.WiredConditionMatchStatePosition;
import com.eu.habbo.habbohotel.items.interactions.wired.effects.WiredEffectMatchFurni;
import com.eu.habbo.habbohotel.items.interactions.wired.effects.WiredEffectWhisper;
import com.eu.habbo.habbohotel.rooms.*;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.plugin.events.furniture.wired.WiredStackTriggeredEvent;
import com.google.gson.*;
import java.sql.*;
import java.lang.ref.WeakReference;
import java.util.*;
import java.util.concurrent.ConcurrentHashMap;

/** Serializes snapshot checks and immediate state changes for builder-created games. */
final class WorldBuilderWired {
    private static final Set<String> coordinatedEffects=Set.of("wf_act_match_to_sshot","wf_act_show_message","wf_act_show_message_room","wf_act_teleport_to","wf_act_join_team","wf_act_teleport_red","wf_act_teleport_blue","wf_act_teleport_green","wf_act_teleport_yellow","wf_act_reset_timers");
    private static final Set<String> coordinatedConditions=Set.of("wf_cnd_match_snapshot","wf_cnd_furnis_hv_avtrs","wf_cnd_not_hv_avtrs","wf_cnd_trggrer_on_frn","wf_cnd_actor_in_team","wf_cnd_not_in_team");
    private static final Set<Integer> built=ConcurrentHashMap.newKeySet();
    private static final Map<Integer,Coordinator> rooms=new ConcurrentHashMap<>();
    private static final Map<Integer,Round> rounds=new ConcurrentHashMap<>();
    private record Reservation(RoomUnit actor,long until){}
    private static final class Pending implements Comparable<Pending>{
        final long due;final Runnable task;
        Pending(long due,Runnable task){this.due=due;this.task=task;}
        public int compareTo(Pending other){return Long.compare(due,other.due);}
    }
    private static final class Coordinator{
        final WeakReference<Room> room;final PriorityQueue<Pending> queue=new PriorityQueue<>();final Map<Integer,Reservation> reservations=new HashMap<>();long revision;
        Coordinator(Room room){this.room=new WeakReference<>(room);}
        synchronized void enqueue(int delay,Runnable task){queue.add(new Pending(System.nanoTime()+delay*500_000_000L,task));schedule();}
        private void schedule(){if(queue.isEmpty())return;long token=++revision;long millis=Math.max(0,(queue.peek().due-System.nanoTime()+999_999L)/1_000_000L);Emulator.getThreading().run(()->drain(token),millis);}
        private synchronized void drain(long token){
            if(token!=revision)return;
            Room current=room.get();if(current==null||!current.isLoaded()){queue.clear();return;}
            while(!queue.isEmpty()&&queue.peek().due<=System.nanoTime())queue.remove().task.run();
            schedule();
        }
        synchronized boolean inactive(){Room current=room.get();return current==null||(!current.isLoaded()&&queue.isEmpty());}
        boolean reserve(Room current,RoomUnit actor,List<HabboItem> destinations){
            long now=System.nanoTime();reservations.entrySet().removeIf(e->e.getValue().until<now||current.getHabbos().stream().noneMatch(h->h.getRoomUnit()==e.getValue().actor));
            if(actor==null||destinations.isEmpty()||reservations.values().stream().anyMatch(r->r.actor==actor))return false;
            for(HabboItem target:destinations)if(reservations.containsKey(target.getId())||current.hasHabbosAt(target.getX(),target.getY()))return false;
            for(HabboItem target:destinations)reservations.put(target.getId(),new Reservation(actor,now+4_000_000_000L));return true;
        }
    }
    static void init()throws SQLException {
        built.clear();rounds.clear();
        try(Connection c=Emulator.getDatabase().getDataSource().getConnection();Statement q=c.createStatement();ResultSet r=q.executeQuery("SELECT room_id,plan,created_ids FROM world_room_build_jobs WHERE status='done' AND created_ids IS NOT NULL ORDER BY id")){
            while(r.next())try{JsonArray ids=JsonParser.parseString(r.getString(3)).getAsJsonArray();for(JsonElement id:ids)built.add(id.getAsInt());registerRound(r.getInt(1),JsonParser.parseString(r.getString(2)).getAsJsonObject().getAsJsonArray("items"),ids);}catch(RuntimeException ignored){}
        }
        Emulator.getLogging().logStart("[HittyBuilder] Snapshot coordination loaded for "+built.size()+" built items.");
    }
    static void mark(Room room,JsonArray plan,Collection<HabboItem> items){JsonArray ids=new JsonArray();for(HabboItem item:items){built.add(item.getId());ids.add(item.getId());}registerRound(room.getId(),plan,ids);}
    static void stop(){built.clear();rooms.clear();rounds.clear();}
    static void prune(){rooms.entrySet().removeIf(entry->entry.getValue().inactive());for(Room room:Emulator.getGameEnvironment().getRoomManager().getActiveRooms()){Round round=rounds.get(room.getId());if(round!=null&&room.isLoaded()){Coordinator coordinator=coordinator(room);coordinator.enqueue(0,()->round.check(room));}}}
    private static Coordinator coordinator(Room room){return rooms.compute(room.getId(),(id,old)->old!=null&&old.room.get()==room?old:new Coordinator(room));}
    /** Existing compiled races also recover; decorative rooms and hand-made games are untouched. */
    private static final class Round{
        final Map<String,Integer> refs;long emptySince;
        Round(Map<String,Integer> refs){this.refs=refs;}
        HabboItem item(Room room,String ref){Integer id=refs.get(ref);return id==null?null:room.getHabboItem(id);}
        void check(Room room){
            HabboItem phase=item(room,"race_phase");if(phase==null||!phase.getExtradata().equals("2")){emptySince=0;return;}
            for(String ref:refs.keySet())if(ref.startsWith("race_lobby_")||ref.startsWith("race_start_")){HabboItem place=item(room,ref);if(place==null){emptySince=0;return;}if(room.hasHabbosAt(place.getX(),place.getY())){emptySince=0;return;}}
            long now=System.nanoTime();if(emptySince==0){emptySince=now;return;}if(now-emptySince<3_000_000_000L)return;
            HabboItem restore=item(room,"race_reset_objects_0");if(!(restore instanceof InteractionWiredEffect effect))return;
            effect.execute(null,room,new Object[0]);
            for(String ref:refs.keySet())if(ref.equals("race_phase")||ref.startsWith("race_seat_")){HabboItem marker=item(room,ref);if(marker!=null){marker.setExtradata("0");marker.needsUpdate(true);room.updateItemState(marker);}}
            HabboItem reset=item(room,"race_countdown_reset");if(reset instanceof InteractionWiredEffect timer)timer.execute(null,room,new Object[0]);emptySince=0;
        }
    }
    private static void registerRound(int roomId,JsonArray plan,JsonArray ids){
        if(plan.size()!=ids.size())return;Map<String,Integer> refs=new HashMap<>();for(int i=0;i<plan.size();i++)refs.put(plan.get(i).getAsJsonObject().get("ref").getAsString(),ids.get(i).getAsInt());
        if(refs.containsKey("race_phase")&&refs.containsKey("race_start_0")&&refs.containsKey("race_lobby_0")&&refs.containsKey("race_reset_objects_0"))rounds.put(roomId,new Round(refs));
    }
    /** Native pick-all can leave cached boxes behind; they must not participate in a new game. */
    private static void removeStale(Room room,int x,int y){
        var special=room.getRoomSpecialTypes();
        for(var c:new ArrayList<>(special.getConditions(x,y)))if(room.getHabboItem(c.getId())!=c)special.removeCondition(c);
        for(var e:new ArrayList<>(special.getEffects(x,y)))if(room.getHabboItem(e.getId())!=e)special.removeEffect(e);
        for(var e:new ArrayList<>(special.getExtras(x,y)))if(room.getHabboItem(e.getId())!=e)special.removeExtra(e);
    }
    private static List<int[]> targets(InteractionWiredEffect call,Room room){
        // Installed legacy plugin stores delay<TAB>selectedID;selectedID;.
        String[] data=call.getWiredData().split("\\t",-1);if(data.length!=2)return List.of();
        List<int[]> tiles=new ArrayList<>();Set<String> seen=new HashSet<>();
        for(String token:data[1].split(";")){if(token.isEmpty())continue;HabboItem selected=room.getHabboItem(Integer.parseInt(token));if(selected==null)continue;String tile=selected.getX()+":"+selected.getY();if(seen.add(tile))tiles.add(new int[]{selected.getX(),selected.getY()});}
        return tiles;
    }
    private static boolean supported(Room room,List<int[]> tiles){
        if(tiles.isEmpty())return false;
        for(int[] tile:tiles){
            removeStale(room,tile[0],tile[1]);
            if(!room.getRoomSpecialTypes().getExtras(tile[0],tile[1]).isEmpty())return false;
            var conditions=room.getRoomSpecialTypes().getConditions(tile[0],tile[1]);if(conditions.isEmpty())return false;
            for(InteractionWiredCondition c:conditions)if(!coordinatedConditions.contains(c.getBaseItem().getInteractionType().getName()))return false;
            var effects=room.getRoomSpecialTypes().getEffects(tile[0],tile[1]);if(effects.isEmpty())return false;boolean capture=false;
            for(InteractionWiredEffect effect:effects){if(effect.getDelay()!=0||!coordinatedEffects.contains(effect.getBaseItem().getInteractionType().getName()))return false;if(effect instanceof WiredEffectMatchFurni)capture=true;}
            if(!capture)return false;
        }
        return true;
    }
    static void onStack(WiredStackTriggeredEvent event){
        if(event.room.getHabboItem(event.trigger.getId())!=event.trigger){event.effects.clear();return;}
        removeStale(event.room,event.trigger.getX(),event.trigger.getY());
        event.effects.removeIf(effect->event.room.getHabboItem(effect.getId())!=effect);
        if(event.isCancelled()||!event.room.getRoomSpecialTypes().getExtras(event.trigger.getX(),event.trigger.getY()).isEmpty())return;
        for(InteractionWiredEffect call:new ArrayList<>(event.effects)){
            if(!built.contains(call.getId())||!call.getBaseItem().getInteractionType().getName().equals("wf_act_execute_stack_custom"))continue;
            try{
                List<int[]> tiles=targets(call,event.room);if(!supported(event.room,tiles))continue;
                // getEffects(x,y) returns a new set: only edits this activation.
                event.effects.remove(call);long now=System.currentTimeMillis();if(!call.canExecute(now))continue;call.setCooldown(now);
                Coordinator coordinator=coordinator(event.room);
                coordinator.enqueue(call.getDelay(),()->execute(event,call,tiles,coordinator));
            }catch(RuntimeException e){Emulator.getLogging().logErrorLine("[HittyBuilder] Snapshot stack could not be scheduled.");}
        }
    }
    private static void execute(WiredStackTriggeredEvent event,InteractionWiredEffect call,List<int[]> tiles,Coordinator coordinator){
        Room room=event.room;if(!room.isLoaded()||room.getHabboItem(call.getId())!=call||!supported(room,tiles))return;
        Object[] stuff={event.trigger,call};long now=System.currentTimeMillis();
        try{
            for(int[] tile:tiles){
                // The room coordinator runs in order: no other generated goal check can pass
                // between checking the shared latch and updating it here.
                boolean matches=true;for(InteractionWiredCondition c:room.getRoomSpecialTypes().getConditions(tile[0],tile[1]))if(!c.execute(event.roomUnit,room,stuff)){matches=false;break;}
                if(!matches)continue;
                List<InteractionWiredEffect> effects=new ArrayList<>(room.getRoomSpecialTypes().getEffects(tile[0],tile[1]));
                if(effects.stream().anyMatch(effect->!effect.canExecute(now)))continue;
                boolean admission=effects.stream().anyMatch(e->e.getBaseItem().getInteractionType().getName().equals("wf_act_join_team"))&&effects.stream().anyMatch(e->e.getBaseItem().getInteractionType().getName().equals("wf_act_teleport_to"));
                if(admission){List<HabboItem> destinations=new ArrayList<>();for(var e:effects)if(e.getBaseItem().getInteractionType().getName().equals("wf_act_teleport_to")){for(JsonElement id:JsonParser.parseString(e.getWiredData()).getAsJsonObject().getAsJsonArray("itemIds")){HabboItem target=room.getHabboItem(id.getAsInt());if(target!=null)destinations.add(target);}}if(!coordinator.reserve(room,event.roomUnit,destinations))continue;}
                effects.sort(Comparator.comparingInt(effect->effect instanceof WiredEffectMatchFurni?0:effect.getBaseItem().getInteractionType().getName().equals("wf_act_join_team")?1:2));
                for(InteractionWiredEffect effect:effects)if(effect.canExecute(now)&&(!effect.requiresTriggeringUser()||event.roomUnit!=null)){
                    if(effect.execute(event.roomUnit,room,stuff)){effect.setCooldown(now);effect.activateBox(room,event.roomUnit,now);}
                }
                // An entry router admits the triggering user to ONE free slot.
                // Reservations are captured above before another click can check
                // them; team assignment precedes the native teleport animation.
                if(admission)break;
            }
            call.activateBox(room,event.roomUnit,now);
        }catch(RuntimeException e){Emulator.getLogging().logErrorLine("[HittyBuilder] Snapshot stack failed: "+e.getClass().getSimpleName());}
    }
}
