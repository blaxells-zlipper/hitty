package com.hitty.volt;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.outgoing.users.UserCreditsComposer;
import com.eu.habbo.messages.outgoing.users.UserCurrencyComposer;
import com.google.gson.*;
import java.io.*;
import java.nio.charset.StandardCharsets;
import java.sql.*;
import java.util.*;

final class VoltState {
    private static final int UNOWNED = 0, CLAIMABLE = 1, OWNED = 2, FAVORITE = 3, LOCKED = 4, GRANT_ONLY = 5;
    private static final String INTRO = "introduction";
    private final Map<Integer, JsonObject> icons, sets;
    private final Map<String, JsonObject> tasks = new LinkedHashMap<>(), prizes = new LinkedHashMap<>();
    private final Map<String, List<JsonObject>> levels = new HashMap<>();
    private final Map<String, Integer> goalByAction = new HashMap<>();
    private final JsonObject track;

    VoltState() throws SQLException, IOException {
        JsonObject definitions;
        try (InputStream resource = VoltState.class.getResourceAsStream("/definitions.json")) {
            if (resource == null) throw new IOException("Missing Volt definitions");
            definitions = new JsonParser().parse(new InputStreamReader(resource, StandardCharsets.UTF_8)).getAsJsonObject();
        }
        icons = byId(definitions.getAsJsonArray("icons"));
        sets = byId(definitions.getAsJsonArray("collections"));
        track = rows(definitions, "tracks").stream().filter(row -> INTRO.equals(str(row,"id"))).findFirst().orElseThrow();
        for (JsonObject row : rows(definitions, "tasks")) if (INTRO.equals(str(row, "track_id"))) tasks.put(str(row,"id"), row);
        for (JsonObject row : rows(definitions, "levels")) {
            if (!INTRO.equals(str(row, "track_id"))) continue;
            JsonObject task = tasks.get(str(row,"task_id"));
            if (task == null) continue;
            levels.computeIfAbsent(str(row,"task_id"), ignored -> new ArrayList<>()).add(row);
            goalByAction.merge(str(task,"action_type"), num(row,"required_count"), Math::max);
        }
        for (JsonObject row : rows(definitions, "prizes")) if (INTRO.equals(str(row, "track_id"))) prizes.put(str(row,"id"), row);
        try (Connection db = connect(); Statement sql = db.createStatement()) {
            sql.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_volt_icons (
                    user_id INT NOT NULL, icon_id INT NOT NULL, status TINYINT NOT NULL,
                    unseen BOOLEAN NOT NULL DEFAULT FALSE, last_used DATETIME(6) NULL,
                    PRIMARY KEY (user_id,icon_id)
                ) ENGINE=InnoDB
                """);
            sql.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_volt_progress (
                    user_id INT NOT NULL, action VARCHAR(64) NOT NULL, value INT UNSIGNED NOT NULL,
                    PRIMARY KEY (user_id,action)
                ) ENGINE=InnoDB
                """);
            sql.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_volt_track_rights (
                    user_id INT NOT NULL, benefit VARCHAR(80) NOT NULL, PRIMARY KEY (user_id,benefit)
                ) ENGINE=InnoDB
                """);
            sql.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_volt_premium_baseline (
                    user_id INT NOT NULL, action VARCHAR(64) NOT NULL, value INT UNSIGNED NOT NULL,
                    PRIMARY KEY (user_id,action)
                ) ENGINE=InnoDB
                """);
            sql.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_volt_task_events (
                    user_id INT NOT NULL, action VARCHAR(64) NOT NULL, source BIGINT NOT NULL,
                    PRIMARY KEY (user_id,action,source)
                ) ENGINE=InnoDB
                """);
            sql.executeUpdate("""
                CREATE TABLE IF NOT EXISTS hitty_volt_respect_allowance (
                    user_id INT NOT NULL PRIMARY KEY, remaining INT NOT NULL
                ) ENGINE=InnoDB
                """);
        }
    }

    JsonObject handle(Habbo player, String action, String key) throws SQLException {
        int uid = player.getHabboInfo().getId();
        if (action.equals("use_icon")) return react(player, readId(key));
        synchronized (player.getHabboInfo()) {
            try (Connection db = connect()) {
                if (action.equals("icons")) return withIconWallet(iconState(db, uid), player);
                if (action.equals("tracks")) return trackState(db, uid);
                db.setAutoCommit(false);
                Wallet wallet = new Wallet(player);
                JsonObject result;
                try {
                    try (PreparedStatement lock = db.prepareStatement("SELECT id FROM users WHERE id=? FOR UPDATE")) {
                        lock.setInt(1, uid);
                        try (ResultSet row = lock.executeQuery()) {
                            if (!row.next()) throw rejected("Tu sesión ya no está disponible.");
                        }
                    }
                    switch (action) {
                        case "clear_unseen" -> {
                            if (key.isEmpty()) sql(db, "UPDATE hitty_volt_icons SET unseen=0 WHERE user_id=?", uid);
                            else sql(db, "UPDATE hitty_volt_icons SET unseen=0 WHERE user_id=? AND icon_id=?", uid, readId(key));
                            result = iconState(db, uid);
                        }
                        case "buy_premium", "claim_prize" -> {
                            changeTrack(db, player, wallet, action, key);
                            result = trackState(db, uid);
                        }
                        default -> {
                            changeIcon(db, uid, wallet, action, readId(key));
                            result = iconState(db, uid);
                        }
                    }
                    wallet.persist(db, uid);
                    db.commit();
                } catch (SQLException | RuntimeException error) {
                    db.rollback();
                    throw error;
                }
                wallet.apply();
                return result.has("icons") ? withIconWallet(result, player) : result;
            }
        }
    }

    private JsonObject withIconWallet(JsonObject state, Habbo player) {
        var amounts = new JsonObject();
        amounts.addProperty("-1", player.getHabboInfo().getCredits());
        for (var item : icons.values()) {
            int type = num(item, "points_type");
            amounts.addProperty(Integer.toString(type), player.getHabboInfo().getCurrencyAmount(type));
        }
        for (var item : sets.values()) {
            int type = num(item, "points_type");
            if (!amounts.has(Integer.toString(type))) amounts.addProperty(Integer.toString(type), player.getHabboInfo().getCurrencyAmount(type));
        }
        state.add("wallet", amounts);
        return state;
    }

    private JsonObject react(Habbo player, int id) throws SQLException {
        Room room = player.getHabboInfo().getCurrentRoom();
        if (room == null || !player.getRoomUnit().isInRoom()) throw rejected("Entra en una sala para enviar un emoticono.");
        if (room.isMuted(player) || player.getHabboStats().remainingMuteTime() > 0) throw rejected("El chat está silenciado.");
        int uid = player.getHabboInfo().getId();
        JsonObject result;
        synchronized (player.getHabboInfo()) {
            try (Connection db = connect()) {
                recordIconUse(db, uid, id);
                result = iconState(db, uid);
            }
        }
        if (player.getHabboInfo().getCurrentRoom() != room) return result;
        room.unIdle(player);
        for (Habbo recipient : room.getHabbos()) {
            if (recipient.getClient() == null || recipient.getHabboStats().userIgnored(uid)) continue;
            ServerMessage reaction = new ServerMessage(VoltBridgePlugin.REACTION);
            reaction.appendInt(room.getId());
            reaction.appendInt(player.getRoomUnit().getId());
            reaction.appendInt(id);
            recipient.getClient().sendResponse(reaction);
        }
        progress(uid, "use_habbicon");
        return result;
    }

    void usePrivateIcon(Habbo player, int id) throws SQLException {
        int uid = player.getHabboInfo().getId();
        synchronized (player.getHabboInfo()) {
            try (Connection db = connect()) {
                recordIconUse(db, uid, id);
            }
        }
        progress(uid, "use_habbicon");
    }

    private void recordIconUse(Connection db, int uid, int id) throws SQLException {
        Snapshot current = iconSnapshot(db, uid);
        if (!owned(current.status().getOrDefault(id, LOCKED))) throw rejected("Aún no tienes ese emoticono.");
        if (current.lastUse() != null && System.currentTimeMillis() - current.lastUse().getTime() < 1000)
            throw rejected("Espera un momento antes de volver a enviar.");
        sql(db, """
            INSERT INTO hitty_volt_icons (user_id,icon_id,status,unseen,last_used)
            VALUES (?,?,?,0,CURRENT_TIMESTAMP(6))
            ON DUPLICATE KEY UPDATE unseen=0,last_used=CURRENT_TIMESTAMP(6)
            """, uid, id, current.status().get(id));
    }

    private record Snapshot(Map<Integer,Integer> status, Set<Integer> unseen, List<Integer> recent, Timestamp lastUse) {}

    private Snapshot iconSnapshot(Connection db, int uid) throws SQLException {
        Map<Integer,Integer> status = new HashMap<>();
        for (JsonObject icon : icons.values()) {
            int id=num(icon,"id");
            JsonObject set=sets.get(num(icon,"collection_id"));
            boolean reward=set != null && num(set,"reward_id")==id;
            status.put(id, num(icon,"default_owned")!=0 ? OWNED : reward || num(icon,"available")==0 ? LOCKED
                : num(icon,"cost_credits")+num(icon,"cost_points")==0 ? GRANT_ONLY : UNOWNED);
        }
        Set<Integer> unseen = new HashSet<>();
        List<Integer> recent = new ArrayList<>();
        Timestamp last = null;
        try (PreparedStatement query = db.prepareStatement("""
            SELECT icon_id,status,unseen,last_used FROM hitty_volt_icons
            WHERE user_id=? ORDER BY last_used DESC,icon_id DESC
            """)) {
            query.setInt(1, uid);
            try (ResultSet rows = query.executeQuery()) {
                while (rows.next()) {
                    int id=rows.getInt(1);
                    if (!icons.containsKey(id)) continue;
                    int value=rows.getInt(2);
                    status.put(id,value);
                    if (rows.getBoolean(3)) unseen.add(id);
                    Timestamp used=rows.getTimestamp(4);
                    if (used != null && owned(value) && recent.size()<10) {
                        if (last==null) last=used;
                        recent.add(id);
                    }
                }
            }
        }
        for (JsonObject set : sets.values()) {
            int reward=num(set,"reward_id");
            List<Integer> members=members(set);
            if (status.getOrDefault(reward,UNOWNED)==LOCKED && !members.isEmpty()
                && members.stream().allMatch(id -> owned(status.get(id)))) status.put(reward,CLAIMABLE);
        }
        return new Snapshot(status,unseen,recent,last);
    }

    private JsonObject iconState(Connection db, int uid) throws SQLException {
        Snapshot snapshot=iconSnapshot(db, uid);
        JsonArray catalog=new JsonArray(), collections=new JsonArray(), recent=new JsonArray();
        for (JsonObject definition : icons.values()) {
            JsonObject icon=copy(definition);
            int id=num(icon,"id");
            icon.addProperty("state",snapshot.status().get(id));
            icon.addProperty("unseen",snapshot.unseen().contains(id));
            catalog.add(icon);
        }
        for (JsonObject set : sets.values()) collections.add(set);
        snapshot.recent().forEach(id -> recent.add(new JsonPrimitive(id)));
        JsonObject result=new JsonObject();
        result.add("icons",catalog); result.add("sets",collections); result.add("recent",recent);
        return result;
    }

    private void changeIcon(Connection db, int uid, Wallet wallet, String action, int id) throws SQLException {
        Snapshot snapshot=iconSnapshot(db, uid);
        if (action.equals("buy_set")) {
            JsonObject set=sets.get(id);
            if (set==null) throw rejected("La colección no existe.");
            List<Integer> missing=members(set).stream().filter(member -> !owned(snapshot.status().get(member))).toList();
            if (missing.isEmpty() || missing.stream().anyMatch(member -> snapshot.status().get(member)==LOCKED)
                || num(set,"cost_credits")+num(set,"cost_points")==0) throw rejected("Esta colección no se puede comprar.");
            wallet.charge(num(set,"cost_credits"),num(set,"cost_points"),num(set,"points_type"));
            for (int member : missing) saveIcon(db,uid,member,OWNED,true);
            return;
        }
        JsonObject icon=icons.get(id);
        if (icon==null) throw rejected("El emoticono no existe.");
        int status=snapshot.status().get(id);
        switch (action) {
            case "favorite", "unfavorite" -> {
                if (!owned(status)) throw rejected("Aún no tienes ese emoticono.");
                saveIcon(db,uid,id,action.equals("favorite") ? FAVORITE : OWNED,false);
            }
            case "buy" -> {
                if (status!=UNOWNED) throw rejected("Este emoticono no se puede comprar.");
                wallet.charge(num(icon,"cost_credits"),num(icon,"cost_points"),num(icon,"points_type"));
                saveIcon(db,uid,id,OWNED,true);
            }
            case "claim_icon" -> {
                if (status!=CLAIMABLE) throw rejected("Completa la colección para recibir el emoticono.");
                saveIcon(db,uid,id,OWNED,true);
            }
            default -> throw rejected("Acción de emoticonos desconocida.");
        }
    }

    private static void saveIcon(Connection db, int uid, int id, int status, boolean unseen) throws SQLException {
        sql(db, """
            INSERT INTO hitty_volt_icons(user_id,icon_id,status,unseen) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE status=VALUES(status),unseen=VALUES(unseen)
            """,uid,id,status,unseen);
    }

    void progress(int uid, String action) throws SQLException {
        Integer goal=goalByAction.get(action);
        if (goal==null) return;
        try (Connection db=connect()) {
            addProgress(db,uid,action,goal);
        }
    }

    void progressOnce(int uid,String action,long source) throws SQLException {
        Integer goal=goalByAction.get(action);
        if (goal==null) return;
        try (Connection db=connect()) {
            db.setAutoCommit(false);
            try {
                int inserted=sql(db,"INSERT IGNORE INTO hitty_volt_task_events(user_id,action,source) VALUES (?,?,?)",uid,action,source);
                if (inserted!=0) addProgress(db,uid,action,goal);
                db.commit();
            } catch (SQLException failure) {
                db.rollback();
                throw failure;
            }
        }
    }

    void observeRespectAllowance(int uid, int allowance) throws SQLException {
        Integer goal = goalByAction.get("replenish_respect");
        if (goal == null || allowance < 0) return;
        try (Connection db = connect()) {
            db.setAutoCommit(false);
            try {
                sql(db, "INSERT IGNORE INTO hitty_volt_respect_allowance (user_id, remaining) VALUES (?,?)", uid, allowance);
                int previous;
                try (PreparedStatement query = db.prepareStatement(
                    "SELECT remaining FROM hitty_volt_respect_allowance WHERE user_id=? FOR UPDATE")) {
                    query.setInt(1, uid);
                    try (ResultSet rows = query.executeQuery()) {
                        if (!rows.next()) throw new SQLException("Missing respect allowance for " + uid);
                        previous = rows.getInt(1);
                    }
                }
                if (previous != allowance) {
                    sql(db, "UPDATE hitty_volt_respect_allowance SET remaining=? WHERE user_id=?", allowance, uid);
                    if (allowance > previous) addProgress(db, uid, "replenish_respect", goal);
                }
                db.commit();
            } catch (SQLException failure) {
                db.rollback();
                throw failure;
            }
        }
    }

    private static void addProgress(Connection db,int uid,String action,int goal) throws SQLException {
        sql(db, """
            INSERT INTO hitty_volt_progress (user_id,action,value) VALUES (?,?,1)
            ON DUPLICATE KEY UPDATE value=LEAST(value+1,?)
            """,uid,action,goal);
    }

    private JsonObject trackState(Connection db, int uid) throws SQLException {
        Map<String,Integer> counts=actionCounts(db,uid,"hitty_volt_progress");
        Set<String> rights=new HashSet<>();
        try (PreparedStatement query=db.prepareStatement("SELECT benefit FROM hitty_volt_track_rights WHERE user_id=?")) {
            query.setInt(1,uid);
            try (ResultSet rows=query.executeQuery()) { while (rows.next()) rights.add(rows.getString(1)); }
        }
        boolean premium=rights.contains("premium");
        Map<String,Integer> beforePremium=premium ? actionCounts(db,uid,"hitty_volt_premium_baseline") : Map.of();
        int points=premium ? num(track,"premium_instant_points") : 0;
        JsonArray taskList=new JsonArray(), prizeList=new JsonArray();
        for (JsonObject definition : tasks.values()) {
            JsonObject task=copy(definition);
            String action=str(task,"action_type");
            int count=counts.getOrDefault(action,0);
            task.addProperty("progress",count);
            JsonArray taskLevels=new JsonArray();
            for (JsonObject row : levels.getOrDefault(str(task,"id"),List.of())) {
                JsonObject level=copy(row);
                int target=num(level,"required_count");
                boolean previouslyEarned=beforePremium.getOrDefault(action,0)>=target && num(level,"premium")==0;
                int reward=num(level,"points_reward");
                if (premium && !previouslyEarned) reward=(int)Math.round(reward*track.get("premium_task_points_boost").getAsDouble());
                level.addProperty("points_reward",reward);
                if (count>=target && (premium || num(level,"premium")==0)) points+=reward;
                taskLevels.add(level);
            }
            task.add("levels",taskLevels);
            taskList.add(task);
        }
        try (PreparedStatement badge=db.prepareStatement("SELECT 1 FROM users_badges WHERE user_id=? AND badge_code=? LIMIT 1")) {
            for (JsonObject definition : prizes.values()) {
                JsonObject prize=copy(definition);
                boolean claimed=rights.contains("prize:"+str(prize,"id"));
                if (!claimed) {
                    badge.setInt(1,uid);
                    badge.setString(2,str(prize,"reward_type"));
                    try (ResultSet previous=badge.executeQuery()) { claimed=previous.next(); }
                }
                prize.addProperty("claimed",claimed);
                prizeList.add(prize);
            }
        }
        JsonObject result=copy(track);
        result.addProperty("points",points);
        result.addProperty("premium",premium);
        result.add("tasks",taskList); result.add("prizes",prizeList);
        return result;
    }

    private static Map<String,Integer> actionCounts(Connection db,int uid,String table) throws SQLException {
        Map<String,Integer> counts=new HashMap<>();
        try (PreparedStatement query=db.prepareStatement("SELECT action,value FROM "+table+" WHERE user_id=?")) {
            query.setInt(1,uid);
            try (ResultSet rows=query.executeQuery()) { while (rows.next()) counts.put(rows.getString(1),rows.getInt(2)); }
        }
        return counts;
    }

    private void changeTrack(Connection db, Habbo player, Wallet wallet, String action, String key) throws SQLException {
        int uid=player.getHabboInfo().getId();
        JsonObject snapshot=trackState(db,uid);
        if (action.equals("buy_premium")) {
            if (snapshot.get("premium").getAsBoolean()) throw rejected("Ya tienes la ruta prémium.");
            wallet.charge(num(track,"premium_cost_credits"),num(track,"premium_cost_diamonds"),5);
            sql(db,"INSERT INTO hitty_volt_premium_baseline(user_id,action,value) SELECT user_id,action,value FROM hitty_volt_progress WHERE user_id=?",uid);
            sql(db,"INSERT INTO hitty_volt_track_rights(user_id,benefit) VALUES (?,'premium')",uid);
            return;
        }
        JsonObject reward=prizes.get(key);
        if (reward==null || num(snapshot,"points")<num(reward,"required_points")
            || num(reward,"premium")!=0 && !snapshot.get("premium").getAsBoolean()) throw rejected("La recompensa aún está bloqueada.");
        String badge=str(reward,"reward_type");
        if (!badge.startsWith("ACH_RewardTracksCompleted")) throw rejected("Tipo de recompensa no disponible.");
        sql(db,"INSERT IGNORE INTO hitty_volt_track_rights(user_id,benefit) VALUES (?,?)",uid,"prize:"+key);
        wallet.badge=badge;
    }

    private static final class Wallet {
        final Habbo player;
        Integer credits, amount, type;
        String badge;
        Wallet(Habbo player) { this.player=player; }
        void charge(int creditCost, int pointsCost, int pointType) {
            int haveCredits=player.getHabboInfo().getCredits();
            int havePoints=player.getHabboInfo().getCurrencyAmount(pointType);
            if (creditCost>haveCredits || pointsCost>havePoints) throw rejected("Saldo insuficiente.");
            if (creditCost>0) credits=haveCredits-creditCost;
            if (pointsCost>0) { type=pointType; amount=havePoints-pointsCost; }
        }
        void persist(Connection db,int uid) throws SQLException {
            if (credits!=null) sql(db,"UPDATE users SET credits=? WHERE id=?",credits,uid);
            if (amount!=null) sql(db,"""
                INSERT INTO users_currency(user_id,type,amount) VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE amount=VALUES(amount)
                """,uid,type,amount);
        }
        void apply() {
            if (credits!=null) {
                player.getHabboInfo().setCredits(credits);
                player.getClient().sendResponse(new UserCreditsComposer(player));
            }
            if (amount!=null) {
                player.getHabboInfo().setCurrencyAmount(type,amount);
                player.getClient().sendResponse(new UserCurrencyComposer(player));
            }
            if (badge!=null) player.addBadge(badge);
        }
    }

    private List<Integer> members(JsonObject set) {
        int group=num(set,"id"), reward=num(set,"reward_id");
        return icons.values().stream().filter(row -> num(row,"collection_id")==group && num(row,"id")!=reward)
            .map(row -> num(row,"id")).toList();
    }
    private static Connection connect() throws SQLException { return Emulator.getDatabase().getDataSource().getConnection(); }
    private static int sql(Connection db,String statement,Object... args) throws SQLException {
        try (PreparedStatement query=db.prepareStatement(statement)) {
            for (int i=0;i<args.length;i++) query.setObject(i+1,args[i]);
            return query.executeUpdate();
        }
    }
    private static boolean owned(int state) { return state==OWNED || state==FAVORITE; }
    private static JsonObject copy(JsonObject row) {
        JsonObject result=new JsonObject();
        row.entrySet().forEach(field -> result.add(field.getKey(),field.getValue()));
        return result;
    }
    private static int readId(String key) {
        try { return Integer.parseInt(key); }
        catch (NumberFormatException failure) { throw rejected("Identificador inválido."); }
    }
    private static IllegalArgumentException rejected(String message) { return new IllegalArgumentException(message); }
    private static int num(JsonObject row,String key) { return row.get(key).getAsInt(); }
    private static String str(JsonObject row,String key) { return row.get(key).getAsString(); }
    private static List<JsonObject> rows(JsonObject definitions,String name) {
        List<JsonObject> result=new ArrayList<>();
        for (JsonElement row : definitions.getAsJsonArray(name)) result.add(row.getAsJsonObject());
        return result;
    }
    private static Map<Integer,JsonObject> byId(JsonArray rows) {
        Map<Integer,JsonObject> result=new LinkedHashMap<>();
        for (JsonElement row : rows) {
            JsonObject record=row.getAsJsonObject();
            result.put(num(record,"id"),record);
        }
        return result;
    }
}
