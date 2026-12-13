package com.hitty.world;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.ICycleable;
import com.eu.habbo.habbohotel.items.interactions.*;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.items.interactions.wired.interfaces.InteractionWiredMatchFurniSettings;
import com.eu.habbo.habbohotel.wired.WiredMatchFurniSetting;
import com.eu.habbo.habbohotel.rooms.*;
import com.eu.habbo.habbohotel.users.*;
import com.eu.habbo.messages.outgoing.rooms.users.*;
import com.eu.habbo.messages.outgoing.rooms.items.*;
import com.eu.habbo.threading.runnables.RoomUnitTeleport;
import com.google.gson.*;
import com.eu.habbo.messages.ClientMessage;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import io.netty.buffer.Unpooled;
import io.netty.buffer.ByteBuf;
import java.lang.reflect.*;
import java.io.*;
import java.nio.charset.StandardCharsets;
import java.nio.file.Path;
import java.sql.*;
import java.util.*;
import java.util.concurrent.*;

/** Only native furniture/selection/stack operations; every composer is broadcast to the room. */
final class WorldRoomBuilder {
    private static final Map<Integer,Build> active=new ConcurrentHashMap<>();
    private static final ScheduledExecutorService worker=Executors.newSingleThreadScheduledExecutor(r->{Thread t=new Thread(r,"Hitty room builder");t.setDaemon(true);return t;});
    private static JsonObject knowledge;
    private static final ExecutorService planners=Executors.newFixedThreadPool(2,r->{Thread t=new Thread(r,"Hitty AI room planner");t.setDaemon(true);return t;});
    private static final Set<Integer> designing=ConcurrentHashMap.newKeySet();
    static void init()throws Exception {
        try(InputStream in=WorldRoomBuilder.class.getResourceAsStream("/wired-knowledge.json")){if(in==null)throw new IOException("Missing Wired reference");knowledge=JsonParser.parseReader(new InputStreamReader(in,StandardCharsets.UTF_8)).getAsJsonObject();}
        try(Connection c=connection()){c.createStatement().executeUpdate("CREATE TABLE IF NOT EXISTS world_room_build_jobs(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,room_id INT NOT NULL,status VARCHAR(20) NOT NULL,prompt TEXT NOT NULL,plan MEDIUMTEXT NULL,message TEXT NOT NULL,created_ids MEDIUMTEXT NULL,progress INT NOT NULL DEFAULT 0,total INT NOT NULL DEFAULT 0,cancelled TINYINT NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX(user_id,status),INDEX(status,created_at))");c.createStatement().executeUpdate("UPDATE world_room_build_jobs SET status='failed',message='El servidor se reinició durante la construcción. Los muebles colocados se conservan.' WHERE status IN ('building','designing')");}
        WorldBuilderWired.init();
        worker.scheduleWithFixedDelay(WorldRoomBuilder::scan,1,1,TimeUnit.SECONDS);
    }
    private static Connection connection()throws SQLException{return Emulator.getDatabase().getDataSource().getConnection();}
    static void stop(){planners.shutdownNow();for(Build b:active.values())b.finish(false,"La construcción se interrumpió.");worker.shutdown();}
    private static boolean allowed(Habbo u,Room room){return u!=null&&u.isOnline()&&u.getHabboInfo().getRank().getId()>=7&&u.getHabboInfo().getCurrentRoom()==room&&!WorldStream.worlds.contains(room.getId())&&!room.getLayout().getName().startsWith("hitty_");}
    private static void scan(){
        WorldBuilderWired.prune();
        try(Connection c=connection()){
            try(PreparedStatement q=c.prepareStatement("SELECT id FROM world_room_build_jobs WHERE status='requested' AND cancelled=0 ORDER BY id LIMIT 2");ResultSet r=q.executeQuery()){
                while(r.next()){int id=r.getInt(1);if(designing.size()>=2||!designing.add(id))break;try(PreparedStatement claim=c.prepareStatement("UPDATE world_room_build_jobs SET status='designing' WHERE id=? AND status='requested' AND cancelled=0")){claim.setInt(1,id);if(claim.executeUpdate()!=1){designing.remove(id);continue;}}planners.execute(()->plan(id));}
            }
            for(Build b:active.values())try(PreparedStatement q=c.prepareStatement("SELECT cancelled FROM world_room_build_jobs WHERE id=?")){q.setInt(1,b.id);try(ResultSet r=q.executeQuery()){if(r.next()&&r.getBoolean(1))b.cancelled=true;}}
            try(PreparedStatement q=c.prepareStatement("SELECT id,user_id,room_id,plan,cancelled FROM world_room_build_jobs WHERE status='queued' ORDER BY id LIMIT 4");ResultSet r=q.executeQuery()){
                while(r.next()){
                    int id=r.getInt(1),uid=r.getInt(2),rid=r.getInt(3);Habbo u=Emulator.getGameEnvironment().getHabboManager().getHabbo(uid);Room room=Emulator.getGameEnvironment().getRoomManager().getRoom(rid);
                    if(room==null||!allowed(u,room)||r.getBoolean(5)){status(id,"failed","Debes permanecer en una sala normal como administrador.",0,"[]");continue;}
                    if(active.values().stream().anyMatch(b->b.room==room))continue;
                    try(PreparedStatement claim=c.prepareStatement("UPDATE world_room_build_jobs SET status='building',message='Construyendo la sala…' WHERE id=? AND status='queued' AND cancelled=0")){claim.setInt(1,id);if(claim.executeUpdate()!=1)continue;}
                    Build b=new Build(id,u,room,JsonParser.parseString(r.getString(4)).getAsJsonObject());active.put(id,b);room.scheduledTasks.add(b::step);
                }
            }
            c.createStatement().executeUpdate("UPDATE world_room_build_jobs SET status='failed',message='La construcción fue cancelada.' WHERE status IN ('requested','queued') AND cancelled=1");
        }catch(Exception e){Emulator.getLogging().logErrorLine("[HittyBuilder] "+e.getClass().getSimpleName()+": "+e.getMessage());}
    }
    private static void plan(int id){Process p=null;try{String php=System.getenv().getOrDefault("HITTY_BUILDER_PHP","php");Path script=Path.of("..","..","tools","run-room-builder.php").toAbsolutePath().normalize();p=new ProcessBuilder(php,script.toString(),String.valueOf(id)).redirectOutput(ProcessBuilder.Redirect.DISCARD).redirectError(ProcessBuilder.Redirect.DISCARD).start();if(!p.waitFor(540,TimeUnit.SECONDS)){p.destroyForcibly();status(id,"failed","El diseño tardó demasiado. Vuelve a intentarlo.",0,"[]");}else if(p.exitValue()!=0)try(Connection c=connection();PreparedStatement q=c.prepareStatement("UPDATE world_room_build_jobs SET status='failed',message='El proceso de diseño no pudo finalizar.' WHERE id=? AND status='designing'")){q.setInt(1,id);q.executeUpdate();}}catch(Exception e){if(p!=null)p.destroyForcibly();status(id,"failed","No se pudo iniciar el motor de diseño.",0,"[]");}finally{designing.remove(id);}}
    private static void status(int id,String status,String message,int progress,String ids){
        try(Connection c=connection();PreparedStatement q=c.prepareStatement("UPDATE world_room_build_jobs SET status=?,message=?,progress=?,created_ids=? WHERE id=?")){q.setString(1,status);q.setString(2,message);q.setInt(3,progress);q.setString(4,ids);q.setInt(5,id);q.executeUpdate();}catch(Exception e){Emulator.getLogging().logErrorLine("[HittyBuilder] persistence failed");}
    }
    private static final class Build {
        final int id;final Habbo user;final Room room;final JsonArray items;final Map<String,HabboItem> created=new LinkedHashMap<>();final List<HabboItem> allocated=new ArrayList<>();
        int next=0;boolean begun=false,wasInvisible,canWalk;volatile boolean finished=false,cancelled=false;
        Build(int id,Habbo user,Room room,JsonObject plan){this.id=id;this.user=user;this.room=room;this.items=plan.getAsJsonArray("items");}
        void step(){
            if(finished)return;
            try{
                if(cancelled||!allowed(user,room))throw new IllegalStateException("La construcción se canceló al salir de la sala.");
                if(!begun){if(items.size()<1||items.size()>300)throw new IllegalArgumentException("Número de muebles inválido.");begun=true;RoomUnit unit=user.getRoomUnit();wasInvisible=unit.isInvisible();canWalk=unit.canWalk();unit.setCanWalk(false);unit.setInvisible(true);room.sendComposer(new RoomUserRemoveComposer(unit).compose());RoomTile door=room.getLayout().getDoorTile();new RoomUnitTeleport(unit,room,door.x,door.y,door.getStackHeight(),unit.getEffectId()).run();}
                // Small native room-cycle batch: keep the construction visible to other players.
                int end=Math.min(items.size(),next+3);for(;next<end;next++)place(items.get(next).getAsJsonObject());
                if(next==items.size()){for(JsonElement element:items)configure(element.getAsJsonObject());for(HabboItem item:created.values()){item.needsUpdate(true);item.run();}finish(true,"Sala construida. Ya puedes jugar.");}
                else{worker.execute(()->status(id,"building","Colocando muebles y pilas Wired…",next,ids()));Emulator.getThreading().run(()->{if(!finished)room.scheduledTasks.add(this::step);},120);}
            }catch(Throwable e){finish(false,"No se pudo construir: "+(e.getCause()!=null?e.getCause().getMessage():e.getMessage()));}
        }
        private void place(JsonObject data)throws Exception {
            String ref=data.get("ref").getAsString();if(created.containsKey(ref))throw new IllegalArgumentException("Referencia duplicada.");
            Item base=Emulator.getGameEnvironment().getItemManager().getItem(data.get("baseId").getAsInt());if(base==null)throw new IllegalArgumentException("Mueble inexistente.");
            HabboItem item=Emulator.getGameEnvironment().getItemManager().createItem(user.getHabboInfo().getId(),base,0,0,data.get("state").getAsString());if(item==null)throw new IllegalStateException("No se pudo crear el mueble.");allocated.add(item);
            if(item instanceof InteractionWired){JsonElement k=knowledge.get(base.getInteractionType().getName());if(k==null||!k.getAsJsonObject().get("class").getAsString().equals(item.getClass().getName()))throw new IllegalArgumentException("Wired sin referencia nativa válida.");}
            int x=data.get("x").getAsInt(),y=data.get("y").getAsInt();if(x<0||y<0||x>100||y>100)throw new IllegalArgumentException("Posición inválida.");RoomTile tile=room.getLayout().getTile((short)x,(short)y);if(tile==null||tile.state==RoomTileState.INVALID||tile==room.getLayout().getDoorTile())throw new IllegalArgumentException("Mueble fuera de la sala o en la entrada.");
            FurnitureMovementError result=room.placeFloorFurniAt(item,tile,data.get("rotation").getAsInt(),user);if(result!=FurnitureMovementError.NONE)throw new IllegalArgumentException("No cabe el mueble "+ref+" ("+result+").");
            created.put(ref,item);
            // Newly built stacks stay inactive until every selection and condition is saved.
            if(item instanceof InteractionWiredTrigger trigger){room.getRoomSpecialTypes().removeTrigger(trigger);if(item instanceof ICycleable cycle)room.getRoomSpecialTypes().removeCycleTask(cycle);}
        }
        private void configure(JsonObject data)throws Exception {
            HabboItem item=created.get(data.get("ref").getAsString());if(!(item instanceof InteractionWired wired))return;
            JsonObject config=data.getAsJsonObject("wired");int[] params=new int[config.getAsJsonArray("params").size()],ids=new int[config.getAsJsonArray("selected").size()];
            for(int i=0;i<params.length;i++)params[i]=config.getAsJsonArray("params").get(i).getAsInt();
            if(ids.length>Emulator.getConfig().getInt("hotel.wired.furni.selection.count",5))throw new IllegalArgumentException("Demasiados muebles seleccionados.");
            for(int i=0;i<ids.length;i++){HabboItem selected=created.get(config.getAsJsonArray("selected").get(i).getAsString());if(selected==null)throw new IllegalArgumentException("Selección Wired desconocida.");ids[i]=selected.getId();}
            WiredSettings settings=new WiredSettings(params,config.get("text").getAsString(),ids,0,config.get("delay").getAsInt());boolean saved=saveSettings(wired,settings,user.getClient());
            if(!saved)throw new IllegalArgumentException("El Wired rechazó su configuración.");
            JsonArray snapshots=config.getAsJsonArray("snapshots");if(snapshots.size()>0){
                if(!(wired instanceof InteractionWiredMatchFurniSettings match))throw new IllegalArgumentException("Este Wired no admite capturas de posición.");
                for(JsonElement element:snapshots){JsonObject snapshot=element.getAsJsonObject();HabboItem selected=created.get(snapshot.get("ref").getAsString());match.getMatchFurniSettings().removeIf(s->s.item_id==selected.getId());match.getMatchFurniSettings().add(new WiredMatchFurniSetting(selected.getId(),snapshot.get("state").getAsString(),snapshot.get("rotation").getAsInt(),snapshot.get("x").getAsInt(),snapshot.get("y").getAsInt()));}
            }
            wired.needsUpdate(true);wired.run();
        }
        private String ids(){JsonArray out=new JsonArray();for(HabboItem i:created.values())out.add(i.getId());return out.toString();}
        private void finish(boolean success,String message){
            if(finished)return;finished=true;
            if(success)WorldBuilderWired.mark(room,items,created.values());
            for(HabboItem item:created.values())if(item instanceof InteractionWiredTrigger trigger){room.getRoomSpecialTypes().addTrigger(trigger);if(item instanceof ICycleable cycle)room.getRoomSpecialTypes().addCycleTask(cycle);}
            if(!success)for(HabboItem item:allocated)try{if(item.getRoomId()==room.getId()){room.removeHabboItem(item);room.sendComposer(new RemoveFloorItemComposer(item).compose());room.updateTiles(room.getLayout().getTilesAt(room.getLayout().getTile(item.getX(),item.getY()),item.getBaseItem().getWidth(),item.getBaseItem().getLength(),item.getRotation()));}Emulator.getGameEnvironment().getItemManager().deleteItem(item);}catch(Throwable ignored){}
            if(begun){RoomUnit unit=user.getRoomUnit();unit.setCanWalk(canWalk);unit.setInvisible(wasInvisible);if(!wasInvisible&&user.isOnline()&&user.getHabboInfo().getCurrentRoom()==room){room.sendComposer(new RoomUsersComposer(user).compose());room.sendComposer(new RoomUserStatusComposer(unit).compose());}}
            active.remove(id);worker.execute(()->status(id,success?"done":"failed",message,success?items.size():0,success?ids():"[]"));
        }
    }
    /** Match the emulator's supported native and legacy plugin save methods. */
    static boolean saveSettings(InteractionWired wired,WiredSettings settings,GameClient client)throws Exception {
        Method chosen=null;for(Method m:wired.getClass().getMethods())if(m.getName().equals("saveData")&&!Modifier.isAbstract(m.getModifiers())&&m.getParameterCount()>0){if(m.getParameterTypes()[0]==WiredSettings.class){chosen=m;break;}if(m.getParameterTypes()[0]==ClientMessage.class)chosen=m;}
        if(chosen==null)return wired instanceof InteractionWiredExtra;
        if(chosen.getParameterTypes()[0]==WiredSettings.class)return Boolean.TRUE.equals(chosen.getParameterCount()==2?chosen.invoke(wired,settings,client):chosen.invoke(wired,settings));
        ByteBuf buffer=Unpooled.buffer();buffer.writeInt(settings.getIntParams().length);for(int value:settings.getIntParams())buffer.writeInt(value);byte[] text=settings.getStringParam().getBytes(StandardCharsets.UTF_8);buffer.writeShort(text.length);buffer.writeBytes(text);buffer.writeInt(settings.getFurniIds().length);for(int value:settings.getFurniIds())buffer.writeInt(value);if(wired instanceof InteractionWiredEffect)buffer.writeInt(settings.getDelay());buffer.writeInt(settings.getStuffTypeSelectionCode());
        ClientMessage packet=new ClientMessage(0,buffer);try{return Boolean.TRUE.equals(chosen.getParameterCount()==2?chosen.invoke(wired,packet,client):chosen.invoke(wired,packet));}finally{packet.release();}
    }
}
