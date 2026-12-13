package com.hitty.world;

import java.io.ByteArrayOutputStream;
import java.nio.ByteBuffer;
import java.util.Set;

/** Filter already serialized statuses. Composing twice changes previousLocation. */
public final class WorldStatusFilter {
    public static byte[] filter(byte[] body, Set<Integer> visible) {
        ByteBuffer in=ByteBuffer.wrap(body);int count=in.getInt(),kept=0;
        if(count<0||count>10000)throw new IllegalArgumentException("Invalid status count");
        ByteArrayOutputStream entries=new ByteArrayOutputStream();
        for(int i=0;i<count;i++){
            int start=in.position(),id=in.getInt();in.getInt();in.getInt();skipString(in);in.getInt();in.getInt();skipString(in);
            if(visible.contains(id)){entries.write(body,start,in.position()-start);kept++;}
        }
        if(in.hasRemaining())throw new IllegalArgumentException("Unexpected status bytes");
        ByteBuffer out=ByteBuffer.allocate(4+entries.size());out.putInt(kept).put(entries.toByteArray());return out.array();
    }
    private static void skipString(ByteBuffer in){int len=Short.toUnsignedInt(in.getShort());if(len>in.remaining())throw new IllegalArgumentException("Truncated status");in.position(in.position()+len);}
}
