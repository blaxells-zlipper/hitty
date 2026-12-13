package com.hitty.nativeworld;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.ClientMessage;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.messages.incoming.rooms.users.RoomUserWalkEvent;
import io.netty.buffer.Unpooled;
import java.util.*;
import java.util.function.LongSupplier;
import java.util.function.BiConsumer;

/** Keep the latest outdoor destination, with bounded native path recalculation. */
public final class WorldWalkIntent {
    public static final long INTERVAL_MS=100;
    private static final Map<GameClient,Latest> clients=Collections.synchronizedMap(new WeakHashMap<>());

    private static boolean walkHandler(MessageHandler handler){
        return handler instanceof RoomUserWalkEvent||handler.getClass().getName().equals("com.furnibuilder.walkingfix.incoming.RoomUserWalkEventPlugin");
    }

    private static boolean outdoor(GameClient client){
        Habbo user=client==null?null:client.getHabbo();
        Room room=user==null?null:user.getHabboInfo().getCurrentRoom();
        return room!=null&&room.getLayout()!=null&&room.getLayout().getName().startsWith("hitty_stream_");
    }
    // PacketManager asks before assigning handler.client. Use its actual client
    // argument, and leave the original rate limit intact for every other packet.
    public static int rateLimit(MessageHandler handler,GameClient client){
        return walkHandler(handler)&&outdoor(client)?0:handler.getRatelimit();
    }
    public static void handle(MessageHandler handler)throws Exception{
        if(!walkHandler(handler)||!outdoor(handler.client)){handler.handle();return;}
        GameClient client=handler.client;Habbo user=client.getHabbo();
        Room room=user.getHabboInfo().getCurrentRoom();Object unit=user.getRoomUnit();
        int offset=handler.packet.getBuffer().readerIndex();
        // Read without advancing or retaining Netty's short-lived incoming buffer.
        int x=handler.packet.getBuffer().getInt(offset),y=handler.packet.getBuffer().getInt(offset+4);
        int header=handler.packet.getMessageId();
        Class<? extends MessageHandler> type=handler.getClass();
        Latest latest;
        synchronized(clients){latest=clients.computeIfAbsent(client,k->new Latest(
            ()->System.nanoTime()/1_000_000,(task,delay)->Emulator.getThreading().run(task,delay)));}
        latest.offer(()->{
            if(client.getHabbo()!=user||!user.isOnline()||user.getHabboInfo().getCurrentRoom()!=room||user.getRoomUnit()!=unit)return;
            ClientMessage packet=new ClientMessage(header,Unpooled.buffer(8).writeInt(x).writeInt(y));
            try{MessageHandler replay=type.getDeclaredConstructor().newInstance();replay.client=client;replay.packet=packet;replay.handle();}
            catch(Exception e){Emulator.getLogging().logErrorLine("[HittyWalk] "+e);}
            finally{packet.release();}
        });
    }
    public static void forget(Habbo user){
        if(user==null)return;Latest latest=clients.remove(user.getClient());if(latest!=null)latest.cancel();
    }
    public static void stop(){List<Latest> old;synchronized(clients){old=new ArrayList<>(clients.values());clients.clear();}for(Latest latest:old)latest.cancel();}

    /** One timer and one latest intent per client; no growing click/path queue. */
    public static final class Latest {
        private final LongSupplier clock;
        private final BiConsumer<Runnable,Long> schedule;
        private long next;
        private boolean scheduled=false,cancelled=false;
        private Runnable pending;
        public Latest(LongSupplier clock,BiConsumer<Runnable,Long> schedule){this.clock=clock;this.schedule=schedule;next=clock.getAsLong();}
        public synchronized void offer(Runnable action){
            if(cancelled)return;pending=action;
            if(scheduled)return;
            long delay=next-clock.getAsLong();
            if(delay<=0)flush();
            else{scheduled=true;schedule.accept(this::flush,delay);}
        }
        private synchronized void flush(){
            scheduled=false;
            if(cancelled||pending==null)return;
            long delay=next-clock.getAsLong();
            if(delay>0){scheduled=true;schedule.accept(this::flush,delay);return;}
            Runnable action=pending;pending=null;next=clock.getAsLong()+INTERVAL_MS;
            action.run();
        }
        public synchronized void cancel(){cancelled=true;pending=null;}
    }
}
