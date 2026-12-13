package com.hitty.rewards;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.plugin.HabboPlugin;

import java.util.Set;

public final class RewardTrackPlugin extends HabboPlugin {
    private static final Set<String> ACTIONS = Set.of("tracks", "buy_premium", "claim_prize");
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
