package com.hitty.snowstorm;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.PacketManager;
import com.eu.habbo.plugin.EventHandler;
import com.eu.habbo.plugin.EventListener;
import com.eu.habbo.plugin.HabboPlugin;
import com.eu.habbo.plugin.events.emulator.EmulatorLoadedEvent;
import com.eu.habbo.plugin.events.users.UserDisconnectEvent;

/** Registers SnowStorm on Arcturus's authenticated game connection. */
public final class WorldSnowStormPlugin extends HabboPlugin implements EventListener {
    static volatile WorldSnowStorm service;

    @Override
    public void onEnable() {
        Emulator.getPluginManager().registerEvents(this, this);
    }

    @EventHandler
    public void onLoaded(EmulatorLoadedEvent event) throws Exception {
        PacketManager packets = Emulator.getGameServer().getPacketManager();
        for (int header = SnowStormPacket.OPEN; header <= SnowStormPacket.CLOSE; header++) {
            packets.registerHandler(header, SnowStormPacket.class);
        }
        service = new WorldSnowStorm();
        Emulator.getLogging().logStart("[HittySnowStorm] Paquetes nativos de World registrados.");
    }

    @EventHandler
    public void onDisconnect(UserDisconnectEvent event) {
        WorldSnowStorm current = service;
        if (current != null) current.disconnect(event.habbo);
    }

    @Override
    public void onDisable() {
        WorldSnowStorm current = service;
        service = null;
        if (current != null) current.stop();
    }

    @Override
    public boolean hasPermission(Habbo habbo, String permission) {
        return false;
    }
}
