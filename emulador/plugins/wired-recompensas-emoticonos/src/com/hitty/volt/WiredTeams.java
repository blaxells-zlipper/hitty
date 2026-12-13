package com.hitty.volt;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.games.Game;
import com.eu.habbo.habbohotel.games.GameTeamColors;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.items.interactions.InteractionWiredCondition;
import com.eu.habbo.habbohotel.items.interactions.wired.WiredSettings;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.wired.WiredConditionType;
import com.eu.habbo.messages.ServerMessage;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;

abstract class WiredTeams extends InteractionWiredCondition implements WiredBridgeEditor.Configurable {
    private static final List<GameTeamColors> COLORS=List.of(GameTeamColors.RED,GameTeamColors.GREEN,GameTeamColors.BLUE,GameTeamColors.YELLOW);
    private record Config(int team,int compare,int amount,int source,boolean all) {}
    private static final Config DEFAULT=new Config(1,1,1,0,false);
    private final boolean rank;
    private volatile Config config=DEFAULT;

    WiredTeams(ResultSet row,Item item,boolean rank) throws SQLException { super(row,item); this.rank=rank; }
    WiredTeams(int id,int u,Item i,String d,int st,int sl,boolean rank) { super(id,u,i,d,st,sl); this.rank=rank; }
    @Override public WiredConditionType getType() { return WiredConditionType.MATCH_SSHOT; }
    @Override public boolean saveData(WiredSettings settings) { return false; }
    @Override public void serializeWiredData(ServerMessage m,Room r) {}
    @Override public void onPickUp() { config=DEFAULT; }
    @Override public String getWiredData() { return editorData().toString(); }
    @Override public void onClick(GameClient c,Room r,Object[] args) {
        if (c!=null&&WiredBridgeEditor.canEdit(c.getHabbo(),r)) WiredBridgeEditor.open(c,this);
    }
    @Override public void loadWiredData(ResultSet row,Room room) throws SQLException {
        try { applyEditorData(new JsonParser().parse(row.getString("wired_data")).getAsJsonObject()); }
        catch (RuntimeException invalid) { onPickUp(); }
    }
    @Override public void applyEditorData(JsonObject d) {
        int source=WiredBridgeEditor.integer(d,"source",0,900);
        if (!List.of(0,200,900).contains(source)) throw WiredBridgeEditor.invalid();
        config=new Config(WiredBridgeEditor.integer(d,"team",0,4),WiredBridgeEditor.integer(d,"compare",0,5),
            WiredBridgeEditor.integer(d,"amount",rank?1:0,rank?4:Integer.MAX_VALUE),source,d.get("all").getAsBoolean());
    }
    @Override public JsonObject editorData() {
        var current=config;
        JsonObject d=new JsonObject();
        d.addProperty("item",getId()); d.addProperty("kind",rank?"team-rank":"team-score");
        d.addProperty("team",current.team()); d.addProperty("compare",current.compare()); d.addProperty("amount",current.amount());
        d.addProperty("source",current.source()); d.addProperty("all",current.all());
        return d;
    }
    static List<Game> games(Room r) {
        return r.getGames().stream().sorted(java.util.Comparator.comparing(g->!g.isRunning)).toList();
    }
    static boolean onTeam(Room room,List<Game> games,RoomUnit unit,int team) {
        var player=room.getHabbo(unit);
        if (player==null) return false;
        var color=COLORS.get(team-1);
        return games.stream().anyMatch(game-> {
            var entry=game.getTeamForHabbo(player);
            return entry!=null&&entry.teamColor==color;
        });
    }
    private boolean matches(Game game,GameTeamColors team,Config current) {
        var member=game.getTeam(team);
        int score=member==null?0:member.getTotalScore();
        if (!rank) return WiredSelector.compare(Integer.compare(score,current.amount()),current.compare());
        long position=1+COLORS.stream().map(game::getTeam).filter(other->other!=null&&other.getTotalScore()>score).count();
        return position==current.amount();
    }
    @Override public boolean execute(RoomUnit actor,Room room,Object[] event) {
        if (!WiredBridgeEditor.supports(room)) return false;
        var games=games(room);
        if (games.isEmpty()) return false;
        var current=config;
        if (current.team()>0) return matches(games.get(0),COLORS.get(current.team()-1),current);
        Iterable<RoomUnit> users=switch(current.source()) {
            case 200 -> WiredSelector.select(room,getX(),getY(),false,true,actor,event).avatars();
            case 900 -> room.getRoomUnits();
            default -> actor==null?List.of():List.of(actor);
        };
        boolean found=false;
        for (var unit:users) {
            if (!unit.isInRoom()) continue;
            found=true;
            var user=room.getHabbo(unit);
            boolean matches=user!=null&&games.stream().anyMatch(game->{
                var team=game.getTeamForHabbo(user);
                return team!=null&&COLORS.contains(team.teamColor)&&matches(game,team.teamColor,current);
            });
            if (matches!=current.all()) return matches;
        }
        return found&&current.all();
    }
    public static final class Score extends WiredTeams {
        public Score(ResultSet row,Item item) throws SQLException { super(row,item,false); }
        public Score(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,false); }
    }
    public static final class Rank extends WiredTeams {
        public Rank(ResultSet row,Item item) throws SQLException { super(row,item,true); }
        public Rank(int id,int u,Item i,String d,int st,int sl) { super(id,u,i,d,st,sl,true); }
    }
}
