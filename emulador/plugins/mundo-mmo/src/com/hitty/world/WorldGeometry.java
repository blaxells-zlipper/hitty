package com.hitty.world;
import com.google.gson.*;
import java.nio.file.*;
import java.util.*;

/** The same proportional regions as PHP WorldGeometry; loaded once per world. */
final class WorldGeometry {
    static volatile int width=1280,height=800;
    private static volatile int plazaX=640,plazaY=400,legacyWidth=1280,legacyHeight=800;
    private static volatile List<int[]> regions=List.of();
    static void configure(Path path){
        try(var reader=Files.newBufferedReader(path)){
            JsonObject rules=new JsonParser().parse(reader).getAsJsonObject(),plaza=rules.getAsJsonObject("plaza"),legacy=rules.has("legacy")?rules.getAsJsonObject("legacy"):rules;
            plazaX=plaza.get("center").getAsInt();plazaY=plaza.get("centerY").getAsInt();legacyWidth=legacy.get("width").getAsInt();legacyHeight=legacy.get("height").getAsInt();
            List<int[]> next=new ArrayList<>();Map<String,Integer> habitats=Map.of("snow",0,"desert",1,"woodland",2,"ruins",3,"park",4,"forest",5,"meadow",6);
            if(rules.has("regions"))for(JsonElement entry:rules.getAsJsonArray("regions")){JsonObject r=entry.getAsJsonObject();next.add(new int[]{r.get("x").getAsInt(),r.get("y").getAsInt(),r.get("width").getAsInt(),r.get("height").getAsInt(),habitats.get(r.get("habitat").getAsString())});}regions=List.copyOf(next);
        }catch(Exception e){throw new IllegalStateException("Invalid shared continent geography",e);}
    }
    static int centerX(){return plazaX;} static int centerY(){return plazaY;}
    static int biome(int x,int y){
        for(int[] r:regions)if(x>=r[0]&&y>=r[1]&&x<r[0]+r[2]&&y<r[1]+r[3])return r[4];
        int w=legacyWidth,h=legacyHeight;
        if(y<h/5)return 0;if(x>=w*4/5)return 1;if(x<w/5)return 2;
        if(x>=w*3/5&&y<h/2)return 3;
        if(x>=w*2/5&&x<w*3/5&&y>=h*2/5&&y<h*3/5)return 4;
        if(x<w/2&&y<h/2)return 5;return 6;
    }
}
