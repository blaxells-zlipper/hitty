package com.hitty.emoticons;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.plugin.HabboPlugin;

import java.util.Set;

public final class EmoticonsPlugin extends HabboPlugin {
    private static final Set<String> ACTIONS = Set.of("icons", "favorite", "unfavorite", "buy", "buy_set", "claim_icon", "use_icon", "clear_unseen");
    private volatile boolean active;

    @Override
    public void onEnable() {
        active = true;
    }

    public boolean accepts(String action) {
        return active && ACTIONS.contains(action);
    }

    @Override
    public void onDisable() {
        active = false;
    }

    @Override
    public boolean hasPermission(Habbo habbo, String permission) {
        return false;
    }
}
