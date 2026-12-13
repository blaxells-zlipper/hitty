package com.hitty.nativeworld;

import com.eu.habbo.habbohotel.rooms.*;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.habbohotel.items.FurnitureType;
import gnu.trove.set.hash.THashSet;
import java.util.*;
import java.util.concurrent.ConcurrentHashMap;

/** Live spatial lookup for the outdoor world. Ordinary rooms use native code. */
public final class WorldTileIndex {
    private static final Map<Integer,State> rooms=new ConcurrentHashMap<>();
    private static final Map<Integer,State> owners=new ConcurrentHashMap<>();
    public static final class Grid<T> {
        private final Map<Integer,Set<T>> cells=new HashMap<>();
        private final Map<T,int[]> bounds=new HashMap<>();
        private int key(int x,int y){return (y<<16)|(x&65535);}
        public synchronized void put(T item,int x,int y,int width,int length){
            remove(item);int[] rect={x,y,Math.max(1,width),Math.max(1,length)};bounds.put(item,rect);
            for(int yy=y;yy<y+rect[3];yy++)for(int xx=x;xx<x+rect[2];xx++)cells.computeIfAbsent(key(xx,yy),k->new HashSet<>()).add(item);
        }
        public synchronized void remove(T item){
            int[] r=bounds.remove(item);if(r==null)return;
            for(int y=r[1];y<r[1]+r[3];y++)for(int x=r[0];x<r[0]+r[2];x++){int k=key(x,y);Set<T> s=cells.get(k);if(s!=null){s.remove(item);if(s.isEmpty())cells.remove(k);}}
        }
        public synchronized Set<T> at(int x,int y){Set<T> s=cells.get(key(x,y));return s==null?Set.of():new HashSet<>(s);}
        public synchronized int cellCount(){return cells.size();}
        public synchronized Set<Integer> positions(){return new HashSet<>(cells.keySet());}
    }
    private static final class State {
        final Room room;final Grid<HabboItem> grid=new Grid<>();
        final Map<Integer,HabboItem> dirty=new ConcurrentHashMap<>();
        State(Room room){this.room=room;}
        void put(HabboItem item){
            if(item==null||item.getBaseItem().getType()!=FurnitureType.FLOOR)return;
            int w=Math.max(1,item.getBaseItem().getWidth()),l=Math.max(1,item.getBaseItem().getLength());
            if(item.getRotation()==2||item.getRotation()==6){int swap=w;w=l;l=swap;}
            grid.put(item,item.getX(),item.getY(),w,l);owners.put(item.getId(),this);
        }
        synchronized void drain(){
            for(var e:dirty.entrySet())if(dirty.remove(e.getKey(),e.getValue())){
                HabboItem live=room.getHabboItem(e.getKey());
                if(live!=null)put(live);else {grid.remove(e.getValue());owners.remove(e.getKey(),this);}
            }
        }
    }
    public static void begin(Room room){
        RoomLayout layout=room.getLayout();if(layout==null||!layout.getName().startsWith("hitty_stream_"))return;
        dispose(room);long start=System.nanoTime();State state=new State(room);
        for(HabboItem item:room.getFloorItems())state.put(item);
        Collection<HabboItem> items=room.getFloorItems();
        for(int n=0;n<64;n++){
            int x=(n*83)%layout.getMapSizeX(),y=(n*47)%layout.getMapSizeY();Set<HabboItem> expected=new HashSet<>();
            for(HabboItem item:items){int w=Math.max(1,item.getBaseItem().getWidth()),l=Math.max(1,item.getBaseItem().getLength());if(item.getRotation()==2||item.getRotation()==6){int s=w;w=l;l=s;}if(x>=item.getX()&&x<item.getX()+w&&y>=item.getY()&&y<item.getY()+l)expected.add(item);}
            if(!expected.equals(state.grid.at(x,y)))throw new IllegalStateException("World index differs from native furniture at "+x+","+y);
        }
        rooms.put(room.getId(),state);
        System.out.println("[HittyStream] Índice persistente: "+state.grid.cellCount()+" casillas, 64 comparaciones correctas, "+((System.nanoTime()-start)/1000000)+" ms");
    }
    public static boolean handles(Room room){State s=rooms.get(room.getId());return s!=null&&s.room==room;}
    /** Empty outdoor cells already have their native flat height and OPEN state.
     * Rebuild occupied cells and previously cached cells, avoiding millions of empty cache entries. */
    public static boolean initialize(Room room){
        RoomLayout layout=room.getLayout();if(layout==null||!layout.getName().startsWith("hitty_stream_"))return false;
        Set<Integer> cells=new HashSet<>();for(RoomTile tile:room.tileCache.keySet())cells.add((tile.y<<16)|(tile.x&65535));
        begin(room);cells.addAll(rooms.get(room.getId()).grid.positions());
        for(int key:cells)room.updateTile(layout.getTile((short)(key&65535),(short)(key>>>16)));
        return true;
    }
    /** Outdoor scenery occupies its footprint even when a flat terrain item is
     * fractionally taller. A solid trunk or stall cannot be covered by grass. */
    public static RoomTileState tileState(Room room,RoomTile tile,HabboItem ignored){
        return tileState(room,tile,query(room,tile),ignored);
    }
    public static RoomTileState tileState(Room room,RoomTile tile,Collection<HabboItem> items,HabboItem ignored){
        if(tile==null||tile.state==RoomTileState.INVALID)return RoomTileState.INVALID;
        RoomTileState result=RoomTileState.OPEN;
        for(HabboItem item:items){
            if(item==ignored)continue;
            RoomTileState state=item.getOverrideTileState(tile,room);
            if(state==null){
                if(item.getBaseItem().allowLay())state=RoomTileState.LAY;
                else if(item.getBaseItem().allowSit())state=RoomTileState.SIT;
                else state=item.isWalkable()?RoomTileState.OPEN:RoomTileState.BLOCKED;
            }
            if(state==RoomTileState.BLOCKED||state==RoomTileState.INVALID)return state;
            if(state==RoomTileState.LAY||state==RoomTileState.SIT)result=state;
        }
        return result;
    }
    public static THashSet<HabboItem> query(Room room,RoomTile tile){
        State s=rooms.get(room.getId());if(tile==null||s==null)return new THashSet<>();
        s.drain();THashSet<HabboItem> result=new THashSet<>(s.grid.at(tile.x,tile.y));room.tileCache.put(tile,result);return result;
    }
    public static void added(Room room,HabboItem item){State s=rooms.get(room.getId());if(s!=null&&s.room==room&&item!=null)s.dirty.put(item.getId(),item);}
    public static void removed(Room room,HabboItem item){State s=rooms.get(room.getId());if(s!=null&&s.room==room&&item!=null)synchronized(s){s.dirty.remove(item.getId());s.grid.remove(item);owners.remove(item.getId(),s);}}
    public static void changed(HabboItem item){
        State s=owners.get(item.getId());if(s!=null)s.dirty.put(item.getId(),item);
        State current=rooms.get(item.getRoomId());if(current!=null&&current!=s)current.dirty.put(item.getId(),item);
    }
    public static void end(Room room){/* Remain indexed across native cycles. */}
    public static void dispose(Room room){State s=rooms.get(room.getId());if(s!=null&&s.room==room&&rooms.remove(room.getId(),s))owners.entrySet().removeIf(e->e.getValue()==s);}
}
