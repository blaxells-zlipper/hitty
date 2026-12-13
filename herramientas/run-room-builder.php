<?php
// Launched by the native queue, never from a public URL or an HTTP worker.
require dirname(__DIR__).'/Pack Habboworld/habboworld.be/app/src/Database.php';require dirname(__DIR__).'/Pack Habboworld/habboworld.be/world/engine/RoomBuilder.php';
$db=(new Database())->getConnection();$id=(int)($argv[1]??0);$q=$db->prepare("SELECT * FROM world_room_build_jobs WHERE id=? AND status='designing' AND cancelled=0");$q->execute([$id]);$job=$q->fetch(PDO::FETCH_ASSOC);if(!$job)exit(1);
try{RoomBuilder::design($db,(int)$job['user_id'],(int)$job['room_id'],$job['prompt'],$id);}
catch(Throwable $e){$q=$db->prepare("UPDATE world_room_build_jobs SET status='failed',message=? WHERE id=? AND status='designing'");$q->execute([$e->getMessage(),$id]);exit(1);}
