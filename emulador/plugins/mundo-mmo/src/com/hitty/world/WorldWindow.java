package com.hitty.world;

/** Bounded native view, with a compact rectangle instead of a huge padded wire string. */
public final class WorldWindow {
    public static final int WIDTH=96,HEIGHT=96,PREFETCH=16;
    public static int anchor(int coordinate,int limit,int span){return Math.max(0,Math.min(limit-span,(coordinate/16)*16-span/2+8));}
    /** Overlapping inner bands stop small back-and-forth walks from swapping windows. */
    public static int advanceAnchor(int coordinate,int current,int limit,int span){
        int margin=span/2-8;
        if(coordinate>=current+margin&&coordinate<current+span-margin)return current;
        int centered=(int)Math.round((coordinate-span/2)/12.0)*12;
        return Math.max(0,Math.min(limit-span,centered));
    }
    public static String heightmap(int bx,int by){
        return "hitty-window-v1:"+bx+":"+by+":"+WIDTH+":"+HEIGHT;
    }
    public static int firstChunk(int origin){return Math.max(0,origin-PREFETCH)/32;}
    public static int lastChunk(int origin,int span,int limit){return Math.min(limit-1,origin+span-1+PREFETCH)/32;}
}
