package com.hitty.wired;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredEffect;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredExtra;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.threading.ThreadPooling;
import java.util.ArrayDeque;
import java.util.ArrayList;
import java.util.Comparator;
import java.util.Deque;
import java.util.List;
import java.util.concurrent.ScheduledFuture;

/** Keeps the native dispatcher and groups equal-delay effects for opted-in stacks. */
public final class OrderedWired {
    private static final ThreadLocal<Deque<List<Action>>> BATCHES=ThreadLocal.withInitial(ArrayDeque::new);
    private record Action(Room room,InteractionWiredEffect effect,Runnable run,long delay,short x,short y,double z,int id) {}
    private OrderedWired() {}

    public static void begin() { BATCHES.get().push(new ArrayList<>()); }

    public static ScheduledFuture<?> schedule(ThreadPooling pool,Runnable task,long delay,Room room,InteractionWiredEffect effect) {
        var batches=BATCHES.get();
        if (batches.isEmpty() || !ordered(room,effect)) {
            if (batches.isEmpty()) BATCHES.remove();
            return pool.run(task,delay);
        }
        var actions=batches.peek();
        actions.add(new Action(room,effect,task,delay,effect.getX(),effect.getY(),effect.getZ(),effect.getId()));
        return null;
    }

    private static boolean ordered(Room room,InteractionWiredEffect effect) {
        if (room.getLayout()==null || room.getLayout().getName().startsWith("hitty_")) return false;
        return room.getRoomSpecialTypes().hasExtraType(effect.getX(),effect.getY(),ExtraLookup.TYPE) && ExtraLookup.TYPE!=InteractionWiredExtra.class;
    }

    private static final class ExtraLookup {
        static volatile Class<? extends InteractionWiredExtra> TYPE=InteractionWiredExtra.class;
    }

    public static void register(Class<? extends InteractionWiredExtra> type) { ExtraLookup.TYPE=type; }

    public static void end() {
        var batches=BATCHES.get();
        var ready=batches.pop();
        if (batches.isEmpty()) BATCHES.remove();
        if (ready.isEmpty()) return;
        ready.sort(Comparator.comparingLong(Action::delay).thenComparingDouble(Action::z).thenComparingInt(Action::id));
        int start=0;
        while (start<ready.size()) {
            long delay=ready.get(start).delay();
            int end=start+1;
            while (end<ready.size() && ready.get(end).delay()==delay) end++;
            var group=List.copyOf(ready.subList(start,end));
            Emulator.getThreading().run(()->{
                for (var action:group) {
                    if (!action.room().isLoaded() || action.room().getHabboItem(action.id())!=action.effect() ||
                        action.effect().getX()!=action.x() || action.effect().getY()!=action.y()) continue;
                    try { action.run().run(); }
                    catch (RuntimeException error) { Emulator.getLogging().logErrorLine("[Hitty WIRED ordenado] "+error.getMessage()); }
                }
            },delay);
            start=end;
        }
    }

    public static void abort() {
        var batches=BATCHES.get();
        batches.pop();
        if (batches.isEmpty()) BATCHES.remove();
    }
}
