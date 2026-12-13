package com.hitty.mobile;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.messenger.Message;
import com.eu.habbo.habbohotel.messenger.MessengerBuddy;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboManager;
import com.eu.habbo.messages.outgoing.friends.FriendChatMessageComposer;
import com.eu.habbo.messages.outgoing.friends.UpdateFriendComposer;
import com.eu.habbo.plugin.EventHandler;
import com.eu.habbo.plugin.EventListener;
import com.eu.habbo.plugin.HabboPlugin;
import com.eu.habbo.plugin.events.users.friends.UserFriendChatEvent;
import com.eu.habbo.plugin.events.users.UserLoginEvent;
import com.eu.habbo.habbohotel.users.subscriptions.Subscription;
import com.eu.habbo.habbohotel.users.subscriptions.SubscriptionHabboClub;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.Statement;
import java.util.HashSet;
import java.util.Map;
import java.util.Set;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;

public final class MobileBridgePlugin extends HabboPlugin implements EventListener {
    private static MobileBridgePlugin instance;
    private ScheduledExecutorService scheduler;

    @Override
    public void onEnable() {
        instance = this;
        Emulator.getPluginManager().registerEvents(this, this);
        scheduler = Executors.newSingleThreadScheduledExecutor(runnable -> {
            Thread thread = new Thread(runnable, "hitty-mobile-bridge");
            thread.setDaemon(true);
            return thread;
        });
        scheduler.scheduleWithFixedDelay(this::sync, 1, 2, TimeUnit.SECONDS);
        Emulator.getLogging().logStart("[HittyMobileBridge] Presencia y chat móvil activados.");
    }

    @Override
    public void onDisable() {
        if (scheduler != null) scheduler.shutdownNow();
        instance = null;
    }

    @Override
    public boolean hasPermission(Habbo habbo, String permission) {
        return false;
    }

    @EventHandler
    public static void onLogin(UserLoginEvent event) {
        if (event == null || event.habbo == null) return;
        // Permanent entitlement, independent of registration date or stored expiry.
        event.habbo.getHabboStats().subscriptions.removeIf(item -> Subscription.HABBO_CLUB.equals(item.getSubscriptionType()));
        event.habbo.getHabboStats().subscriptions.add(new PermanentClub(event.habbo.getHabboInfo().getId()));
    }

    public static final class PermanentClub extends SubscriptionHabboClub {
        private static final int DISPLAY_DURATION = 315360000;
        public PermanentClub(int userId) {
            super(0, userId, Subscription.HABBO_CLUB, Emulator.getIntUnixTimestamp(), DISPLAY_DURATION, true);
        }
        @Override public int getRemaining() { return DISPLAY_DURATION; }
        @Override public int getTimestampEnd() { return Integer.MAX_VALUE; }
        @Override public boolean isActive() { return true; }
        @Override public void setActive(boolean active) { }
        @Override public void addDuration(int duration) { }
        @Override public void onExpired() { }
    }

    @EventHandler
    public static void onFriendChat(UserFriendChatEvent event) {
        MobileBridgePlugin plugin = instance;
        if (plugin == null || event == null || event.friend == null || event.habbo == null) return;
        plugin.captureMessageForMobile(event);
    }

    private void captureMessageForMobile(UserFriendChatEvent event) {
        int receiverId = event.friend.getId();
        HabboManager manager = Emulator.getGameEnvironment().getHabboManager();
        if (manager.getHabbo(receiverId) != null) return;

        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection()) {
            if (!isMobileActive(connection, receiverId)) return;
            event.setCancelled(true);
            connection.setAutoCommit(false);
            int sentAt = Emulator.getIntUnixTimestamp();
            int offlineId;
            try (PreparedStatement offline = connection.prepareStatement(
                    "INSERT INTO messenger_offline (user_id, user_from_id, message, sended_on) VALUES (?, ?, ?, ?)",
                    Statement.RETURN_GENERATED_KEYS)) {
                offline.setInt(1, receiverId);
                offline.setInt(2, event.habbo.getHabboInfo().getId());
                offline.setString(3, event.message);
                offline.setInt(4, sentAt);
                offline.executeUpdate();
                try (ResultSet keys = offline.getGeneratedKeys()) {
                    offlineId = keys.next() ? keys.getInt(1) : 0;
                }
            }
            try (PreparedStatement save = connection.prepareStatement(
                    "INSERT INTO mobile_chat_messages " +
                            "(sender_id, receiver_id, message, sent_at, source_offline_id, origin) " +
                            "VALUES (?, ?, ?, ?, ?, 'game')")) {
                save.setInt(1, event.habbo.getHabboInfo().getId());
                save.setInt(2, receiverId);
                save.setString(3, event.message);
                save.setInt(4, sentAt);
                if (offlineId > 0) save.setInt(5, offlineId); else save.setNull(5, java.sql.Types.INTEGER);
                save.executeUpdate();
            }
            connection.commit();
        } catch (Exception exception) {
            Emulator.getLogging().logErrorLine("[HittyMobileBridge] No se pudo guardar el mensaje: " + exception.getMessage());
        }
    }

    private boolean isMobileActive(Connection connection, int userId) throws Exception {
        try (PreparedStatement statement = connection.prepareStatement(
                "SELECT 1 FROM mobile_presence WHERE user_id = ? AND heartbeat_at >= UNIX_TIMESTAMP() - 20 LIMIT 1")) {
            statement.setInt(1, userId);
            try (ResultSet result = statement.executeQuery()) {
                return result.next();
            }
        }
    }

    private void sync() {
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection()) {
            if (!tableExists(connection, "mobile_presence") || !tableExists(connection, "mobile_chat_messages")) return;
            syncPresence(connection);
            deliverMobileMessages(connection);
        } catch (Exception exception) {
            Emulator.getLogging().logErrorLine("[HittyMobileBridge] Error de sincronización: " + exception.getMessage());
        }
    }

    private boolean tableExists(Connection connection, String table) throws Exception {
        try (PreparedStatement statement = connection.prepareStatement(
                "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1")) {
            statement.setString(1, table);
            try (ResultSet result = statement.executeQuery()) {
                return result.next();
            }
        }
    }

    private void syncPresence(Connection connection) throws Exception {
        Set<Integer> mobileOnline = new HashSet<>();
        try (PreparedStatement statement = connection.prepareStatement(
                "SELECT user_id FROM mobile_presence WHERE heartbeat_at >= UNIX_TIMESTAMP() - 20");
             ResultSet result = statement.executeQuery()) {
            while (result.next()) mobileOnline.add(result.getInt(1));
        }

        HabboManager manager = Emulator.getGameEnvironment().getHabboManager();
        for (Habbo viewer : manager.getOnlineHabbos().values()) {
            if (viewer == null || viewer.getClient() == null) continue;
            for (Map.Entry<Integer, MessengerBuddy> entry : viewer.getMessenger().getFriends().entrySet()) {
                MessengerBuddy buddy = entry.getValue();
                boolean shouldBeOnline = manager.getHabbo(buddy.getId()) != null || mobileOnline.contains(buddy.getId());
                if ((buddy.getOnline() == 1) == shouldBeOnline) continue;
                buddy.setOnline(shouldBeOnline);
                viewer.getClient().sendResponse(new UpdateFriendComposer(viewer, buddy, 0));
            }
        }
    }

    private void deliverMobileMessages(Connection connection) throws Exception {
        try (PreparedStatement statement = connection.prepareStatement(
                "SELECT id, sender_id, receiver_id, message, source_offline_id " +
                        "FROM mobile_chat_messages " +
                        "WHERE origin = 'mobile' AND game_delivered_at IS NULL " +
                        "ORDER BY sent_at ASC, id ASC LIMIT 100");
             ResultSet result = statement.executeQuery()) {
            while (result.next()) {
                int receiverId = result.getInt("receiver_id");
                Habbo receiver = Emulator.getGameEnvironment().getHabboManager().getHabbo(receiverId);
                if (receiver == null || receiver.getClient() == null) continue;

                Message message = new Message(result.getInt("sender_id"), receiverId, result.getString("message"));
                receiver.getClient().sendResponse(new FriendChatMessageComposer(message));
                try (PreparedStatement delivered = connection.prepareStatement(
                        "UPDATE mobile_chat_messages SET game_delivered_at = UNIX_TIMESTAMP() WHERE id = ?")) {
                    delivered.setLong(1, result.getLong("id"));
                    delivered.executeUpdate();
                }
                int offlineId = result.getInt("source_offline_id");
                if (!result.wasNull() && offlineId > 0) {
                    try (PreparedStatement delete = connection.prepareStatement("DELETE FROM messenger_offline WHERE id = ?")) {
                        delete.setInt(1, offlineId);
                        delete.executeUpdate();
                    }
                }
            }
        }
    }
}
