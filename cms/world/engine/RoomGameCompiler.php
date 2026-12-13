<?php
declare(strict_types=1);
require_once __DIR__.'/RoomFurnitureDesign.php';
/** A tested native Wired round: queue, reserved seats, countdown, race and rematch. */
final class RoomGameCompiler {
    public static function race(array $context,array $catalog,array $options):array {
        $players=$options['players']??2;$distance=$options['distance']??3;$seconds=$options['startDelay']??2;$limit=$options['timeLimit']??0;
        if(!is_int($players)||$players<1||$players>4||!is_int($distance)||$distance<1||$distance>8||!is_int($seconds)||$seconds<1||$seconds>10)throw new InvalidArgumentException('La carrera admite 1–4 jugadores, 1–8 pasos y 1–10 segundos de preparación.');
        if(!is_int($limit)||$limit<0||$limit>3600)throw new InvalidArgumentException('El límite de partida debe ser de 0 a 3600 segundos; 0 significa sin límite.');
        $assets=[];$types=[];foreach($catalog as $f){$assets[$f['asset']]??=$f['id'];$types[$f['interaction']]??=$f['id'];}
        $get=static function(string $asset)use($assets):int {if(!isset($assets[$asset]))throw new InvalidArgumentException('Falta el accesorio '.$asset.' en el catálogo.');return $assets[$asset];};
        $moving=$options['movingBaseId']??$get('wf_box');$base=$catalog[$moving]??null;
        if(!$base||$base['wired']!==null||$base['width']!==1||$base['length']!==1||$base['walkable'])throw new InvalidArgumentException('El objeto de la carrera debe ocupar una casilla y no ser transitable.');
        $width=max(8,$distance+5,$players*2+2);$stackRows=max(3,(int)ceil((5*$players+6+($limit>0?2:0))/($width-1)));$height=$players*3+4+$stackRows;$grid=explode("\n",$context['heightmap']);$occupied=[];
        foreach($context['existing'] as $i){$w=(int)$i['width'];$l=(int)$i['length'];if(in_array((int)$i['rot'],[2,6],true))[$w,$l]=[$l,$w];for($x=(int)$i['x'];$x<(int)$i['x']+$w;$x++)for($y=(int)$i['y'];$y<(int)$i['y']+$l;$y++)$occupied["$x:$y"]=true;}
        $origin=null;
        for($y=0;$y<=count($grid)-$height&&!$origin;$y++)for($x=0;$x<strlen($grid[$y]??'')&&!$origin;$x++){
            $fits=true;for($dy=0;$dy<$height&&$fits;$dy++)for($dx=0;$dx<$width;$dx++)if(!isset($grid[$y+$dy][$x+$dx])||strtolower($grid[$y+$dy][$x+$dx])==='x'||[$x+$dx,$y+$dy]===$context['door']||isset($occupied[($x+$dx).':'.($y+$dy)])){$fits=false;break;}
            if($fits)$origin=[$x,$y];
        }
        if(!$origin)throw new InvalidArgumentException('Esta sala no tiene un espacio libre de '.$width.' × '.$height.' para la fila, los carriles y las pilas. Usa una sala más amplia o libera esa zona.');
        $items=[];$refs=[];$stackTiles=[];$z=[];
        $add=static function(string $ref,int $id,int $x,int $y,string $state='0',?array $wired=null)use(&$items,&$refs,$origin,&$z):void {
            $key="$x:$y";$item=['ref'=>'race_'.$ref,'baseId'=>$id,'x'=>$origin[0]+$x,'y'=>$origin[1]+$y,'z'=>$wired===null?0:($z[$key]??0),'rotation'=>0,'state'=>$state,'wired'=>$wired];$z[$key]=($z[$key]??0)+1;$items[]=$item;$refs[$ref]=$item;
        };
        $normal=static fn($ref,$asset,$x,$y,$state='0')=>$add($ref,$get($asset),$x,$y,$state);
        $setting=static fn(array $selected=[],array $params=[],array $snapshots=[],string $text='',int $delay=0)=>['params'=>$params,'text'=>$text,'selected'=>array_map(static fn($r)=>'race_'.$r,$selected),'delay'=>$delay,'snapshots'=>$snapshots];
        $snap=static function(string $ref,?string $state=null,?int $x=null,?int $y=null)use(&$refs,$origin):array {$r=$refs[$ref];return ['ref'=>$r['ref'],'x'=>$x===null?$r['x']:$origin[0]+$x,'y'=>$y===null?$r['y']:$origin[1]+$y,'rotation'=>$r['rotation'],'state'=>$state??$r['state']];};
        $wired=static function(string $ref,string $interaction,string $stack,array $s)use($add,$types,&$stackTiles,$width,$players,$stackRows):void {
            if(!isset($types[$interaction]))throw new InvalidArgumentException('Falta el Wired '.$interaction.' en el catálogo.');
            if(!isset($stackTiles[$stack])){$n=count($stackTiles);$stackTiles[$stack]=[1+$n%($width-1),$players*3+4+intdiv($n,$width-1)];if($stackTiles[$stack][1]>$players*3+3+$stackRows)throw new InvalidArgumentException('No caben las pilas de esta partida.');}
            [$x,$y]=$stackTiles[$stack];$add($ref,$types[$interaction],$x,$y,'0',$s);
        };
        $match=static function(string $ref,string $stack,array $states)use($wired,$setting,$snap):void {$shots=[];foreach($states as $r=>$state)$shots[]=$snap($r,$state);$wired($ref,'wf_cnd_match_snapshot',$stack,$setting(array_keys($states),[1,0,0],$shots));};
        $capture=static function(string $ref,string $stack,array $states,bool $positions=false)use($wired,$setting,$snap):void {$shots=[];foreach($states as $r=>$state)$shots[]=$snap($r,$state);$wired($ref,'wf_act_match_to_sshot',$stack,$setting(array_keys($states),[1,0,$positions?1:0],$shots));};
        $call=static fn($ref,$stack,$targets,$delay=0)=>$wired($ref,'wf_act_execute_stack_custom',$stack,$setting($targets,[],[],'',$delay));
        // Real catalogue floors: a granite queue and controls, marble playing lanes.
        $floors=[];$floor=static function(int $x,int $y,string $asset)use(&$floors,$normal):void {if(isset($floors["$x:$y"]))return;$floors["$x:$y"]=true;$normal('floor_'.count($floors),$asset,$x,$y);};
        for($y=0;$y<=$players*3+2;$y++)$floor(0,$y,'tile_brown');
        for($i=0;$i<$players;$i++){$floor(2+$i*2,1,'tile_marble');$sy=3+$i*3;for($x=2;$x<=3+$distance;$x++){$floor($x,$sy,'tile_marble');$floor($x,$sy+1,'tile_brown');}}
        $normal('queue','wf_ringplate',0,1);$normal('entry','wf_floor_switch1',0,0);$normal('phase','wf_floor_switch2',1,$players*3+4);
        // A one-tile passage from the room door remains open on the left. Each
        // lobby and each control seat is enclosed: spectators cannot walk in.
        $walls=[];$wall=static function(int $x,int $y)use(&$walls):void {$walls["$x:$y"]=[$x,$y];};
        // GameTeamColors.values(): NONE, RED, GREEN, BLUE, YELLOW.
        $colors=['red','green','blue','yellow'];
        for($i=0;$i<$players;$i++){
            $lx=2+$i*2;$sy=3+$i*3;$normal('lobby_'.$i,'wf_ringplate',$lx,1);$normal('start_'.$i,'wf_ringplate',2,$sy);$normal('control_'.$i,'wf_floor_switch1',2,$sy+1);$normal('goal_'.$i,'wf_ringplate',3+$distance,$sy);$add('object_'.$i,$moving,3,$sy);$normal('seat_'.$i,'wf_floor_switch1',2+$i,$players*3+4);
            for($x=$lx-1;$x<=$lx+1;$x++){$wall($x,0);$wall($x,2);}$wall($lx-1,1);$wall($lx+1,1);
            $right=$distance+4;for($x=1;$x<=$right;$x++){$wall($x,$sy-1);$wall($x,$sy+2);}foreach([[1,$sy],[1,$sy+1],[$right,$sy],[$right,$sy+1]] as [$x,$y])$wall($x,$y);
        }
        foreach($walls as[$x,$y])$normal('barrier_'.($x.'_'.$y),'wf_maze',$x,$y);
        RoomFurnitureDesign::orientMaze($items,$catalog);
        // Router checks reservations serially. Capturing a seat precedes its
        // teleport, so simultaneous clicks cannot occupy the same slot.
        $wired('entry_trigger','wf_trg_state_changed','entry',$setting(['entry']));
        $targets=[];for($i=0;$i<$players;$i++){
            $s='admit_'.$i;$targets[]='reserve_'.$i;$match('entry_phase_'.$i,$s,['phase'=>'0','seat_'.$i=>'0']);$wired('queue_check_'.$i,'wf_cnd_trggrer_on_frn',$s,$setting(['queue']));$capture('reserve_'.$i,$s,['seat_'.$i=>'1']);$wired('team_'.$i,'wf_act_join_team',$s,$setting([],[$i+1]));$wired('lobby_tp_'.$i,'wf_act_teleport_to',$s,$setting(['lobby_'.$i]));
        }
        $call('admit','entry',$targets);$call('arm_call','entry',['arm'],4);
        $match('arm_phase','arm',['phase'=>'0']);$lobbies=[];for($i=0;$i<$players;$i++)$lobbies[]='lobby_'.$i;
        $wired('all_present','wf_cnd_furnis_hv_avtrs','arm',$setting($lobbies));$capture('arm','arm',['phase'=>'1']);$wired('countdown_reset','wf_act_reset_timers','arm',$setting());
        $wired('countdown','wf_trg_at_given_time','timer',$setting([],[$seconds*2]));$call('begin_call','timer',['begin']);
        $match('begin_phase','begin',['phase'=>'1']);$wired('begin_present','wf_cnd_furnis_hv_avtrs','begin',$setting($lobbies));$capture('begin','begin',['phase'=>'2']);
        for($i=0;$i<$players;$i++)$wired('begin_tp_'.$i,'wf_act_teleport_'.$colors[$i],'begin',$setting(['start_'.$i]));
        for($i=0;$i<$players;$i++){
            $s='play_'.$i;$wired('control_trigger_'.$i,'wf_trg_state_changed',$s,$setting(['control_'.$i]));$match('play_phase_'.$i,$s,['phase'=>'2']);$wired('play_seat_'.$i,'wf_cnd_trggrer_on_frn',$s,$setting(['start_'.$i]));$wired('play_team_'.$i,'wf_cnd_actor_in_team',$s,$setting([],[$i+1]));$wired('move_'.$i,'wf_act_move_rotate',$s,$setting(['object_'.$i],[5,0]));$call('goal_call_'.$i,$s,['win_'.$i],1);
            $s='victory_'.$i;$match('victory_phase_'.$i,$s,['phase'=>'2']);$shot=$snap('object_'.$i,null,3+$distance,3+$i*3);$wired('goal_check_'.$i,'wf_cnd_match_snapshot',$s,$setting(['object_'.$i],[0,0,1],[$shot]));
            $state=['phase'=>'0'];for($j=0;$j<$players;$j++)$state['seat_'.$j]=$j===$i?'1':'0';$capture('win_'.$i,$s,$state);
            $objects=[];for($j=0;$j<$players;$j++)$objects['object_'.$j]='0';$capture('reset_objects_'.$i,$s,$objects,true);
            for($j=0;$j<$players;$j++)$wired('return_'.$i.'_'.$j,'wf_act_teleport_'.$colors[$j],$s,$setting([$j===$i?'lobby_'.$j:'queue']));
            $wired('announce_'.$i,'wf_act_show_message',$s,$setting([],[],[],$players===1?'¡Llegaste a la meta! Vuelves a tu plaza.':'¡Ganó el jugador '.($i+1).'! El ganador conserva su plaza.'));
        }
        // Vacated reservations and interrupted countdowns recover automatically.
        $wired('watchdog','wf_trg_periodically','watchdog',$setting([],[2]));
        $clean=[];$aborts=[];
        for($i=0;$i<$players;$i++){
            $s='cleanup_'.$i;$clean[]='clear_'.$i;$match('cleanup_phase_'.$i,$s,['phase'=>'0','seat_'.$i=>'1']);$wired('lobby_empty_'.$i,'wf_cnd_not_hv_avtrs',$s,$setting(['lobby_'.$i]));$capture('clear_'.$i,$s,['seat_'.$i=>'0']);
            $s='abort_'.$i;$aborts[]='abort_round_'.$i;$match('abort_phase_'.$i,$s,['phase'=>'1']);$wired('countdown_empty_'.$i,'wf_cnd_not_hv_avtrs',$s,$setting(['lobby_'.$i]));$capture('abort_round_'.$i,$s,['phase'=>'0']);
        }
        $call('cleanup_call','watchdog',$clean,8);$call('abort_call','watchdog',$aborts,2);$call('arm_watchdog','watchdog',['arm']);
        // Check every participant position, not the whole room: spectators may stay.
        $match('empty_phase','empty_reset',['phase'=>'2']);
        $reset=['phase'=>'0'];$objects=[];
        for($i=0;$i<$players;$i++){$wired('empty_player_'.$i,'wf_cnd_not_hv_avtrs','empty_reset',$setting(['lobby_'.$i,'start_'.$i]));$reset['seat_'.$i]='0';$objects['object_'.$i]='0';}
        $capture('empty_reset','empty_reset',$reset);$capture('empty_objects','empty_reset',$objects,true);$wired('empty_timers','wf_act_reset_timers','empty_reset',$setting());$call('empty_call','watchdog',['empty_reset'],4);
        if($limit>0){
            // Timers are reset at the start of countdown: include its duration.
            $wired('time_limit','wf_trg_at_given_time','expiry',$setting([], [($seconds+$limit)*2]));$call('time_limit_call','expiry',['timeout']);
            $match('timeout_phase','timeout',['phase'=>'2']);$capture('timeout','timeout',$reset);$capture('timeout_objects','timeout',$objects,true);
            for($i=0;$i<$players;$i++)$wired('timeout_return_'.$i,'wf_act_teleport_'.$colors[$i],'timeout',$setting(['queue']));
        }
        return ['name'=>mb_substr((string)($options['name']??'Carrera de '.($players===1?'un jugador':$players.' jugadores')),0,80),'instructions'=>'Espera en la placa de la fila y haz doble clic en la palanca de entrada. Ocuparás una plaza libre. Cuando estén las '.$players.' plazas completas comienza una cuenta de '.$seconds.' segundos. Ya en tu carril, usa tu palanca para mover el objeto hasta la meta. '.($players===1?'Al terminar vuelves a tu plaza.':'El primero gana: vuelve a su misma plaza y los demás regresan a la fila.').' La entrada permanece cerrada durante la partida y se habilita al terminar.','items'=>$items];
    }
}
