<?php
declare(strict_types=1);
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/app/src/Database.php';
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/engine/WorldCombat.php';
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/engine/WorldPokemon.php';
$room=(int)json_decode(file_get_contents(dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/nitro-world.json'),true)['roomId'];
$db=null;$nextPokemon=0;
// Persistent cadence; the room lock makes this and HTTP snapshots idempotent.
while(true){
    $started=microtime(true);
    try{
        $db??=(new Database())->getConnection();
        $active=$db->query('SELECT DISTINCT room_id FROM world_nitro_presence')->fetchAll(PDO::FETCH_COLUMN);
        foreach($active as $combatRoom)if((int)$combatRoom===$room||WorldDungeon::config($db,(int)$combatRoom))WorldCombat::tick($db,(int)$combatRoom,$started);
        // Empty dungeons also need their encounter reset.
        foreach($db->query('SELECT room_id FROM world_dungeons')->fetchAll(PDO::FETCH_COLUMN) as $d)if(!in_array($d,$active))WorldCombat::tick($db,(int)$d,$started);
        if(in_array($room,$active)&&$started>=$nextPokemon){$nextPokemon=$started+10;WorldPokemon::ecology($db,$started);}
    }catch(Throwable $e){fwrite(STDERR,date('c').' '.$e->getMessage().PHP_EOL);$db=null;usleep(500000);}
    usleep((int)(max(0,.2-(microtime(true)-$started))*1000000));
}
