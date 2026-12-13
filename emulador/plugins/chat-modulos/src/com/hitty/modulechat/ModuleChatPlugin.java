package com.hitty.modulechat;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.outgoing.rooms.users.RoomUserTalkComposer;
import com.eu.habbo.plugin.EventHandler;
import com.eu.habbo.plugin.EventListener;
import com.eu.habbo.plugin.HabboPlugin;
import com.eu.habbo.plugin.events.emulator.OutgoingPacketEvent;

import java.nio.ByteBuffer;
import java.util.Locale;
import java.util.Map;

public final class ModuleChatPlugin extends HabboPlugin implements EventListener {
    private static final int COLOR_OFFSET = 10_000;
    private static final Map<String, String> MODULES = Map.of(
        ":snowstorm", "Hitty World SnowStorm",
        ":battleball", "Hitty Battle Ball",
        ":variable", "Hitty Battle Ball",
        ":lido", "Hitty Lido Diving",
        ":mmo", "Hitty World Chunks",
        ":recompensas", "Hitty Reward Track",
        ":emoticonos", "Hitty Emoticons"
    );

    @Override
    public void onEnable() {
        Emulator.getPluginManager().registerEvents(this, this);
    }

    @EventHandler
    public void onTalk(OutgoingPacketEvent event) {
        if (event.isCancelled() || event.hasCustomMessage() || !(event.getComposer() instanceof RoomUserTalkComposer talk)) return;
        String literal = talk.getRoomChatMessage().getMessage();
        String module = MODULES.get(literal.toLowerCase(Locale.ROOT));
        if (module == null || !loaded(module)) return;

        var original = event.getOriginalMessage();
        var buffer = original.get();
        try {
            // The existing room-chat payload is preserved apart from its style integer.
            final int header = 6;
            final int stringLengthOffset = header + Integer.BYTES;
            if (buffer.writerIndex() < stringLengthOffset + Short.BYTES) return;
            int length = buffer.getUnsignedShort(stringLengthOffset);
            int styleOffset = stringLengthOffset + Short.BYTES + length + Integer.BYTES;
            if (buffer.writerIndex() < styleOffset + Integer.BYTES) return;
            int style = buffer.getInt(styleOffset);
            if (style < 0 || style >= COLOR_OFFSET) return;

            byte[] payload = new byte[buffer.writerIndex() - header];
            buffer.getBytes(header, payload);
            ByteBuffer.wrap(payload).putInt(styleOffset - header, style + COLOR_OFFSET);
            var marked = new ServerMessage(original.getHeader());
            marked.appendRawBytes(payload);
            event.setCustomMessage(marked);
        } finally {
            buffer.release();
        }
    }

    private static boolean loaded(String name) {
        if (name.equals("Hitty Battle Ball") && !configured("HITTY_BATTLEBALL_BRIDGE_KEY")) return false;
        if (name.equals("Hitty Lido Diving") && !configured("HITTY_LIDO_BRIDGE_KEY")) return false;
        for (HabboPlugin plugin : Emulator.getPluginManager().getPlugins()) {
            if (plugin.configuration != null && name.equals(plugin.configuration.name)) return true;
        }
        return false;
    }

    private static boolean configured(String key) {
        String value = System.getenv(key);
        return value != null && !value.isBlank();
    }

    @Override public void onDisable() { }
    @Override public boolean hasPermission(Habbo habbo, String permission) { return false; }
}
