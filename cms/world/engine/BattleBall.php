<?php
declare(strict_types=1);

/** Browser adaptation of original BattleBall rules from Havana / Daybreak wired2.
 * All movement, tile ownership, powers and scores are owned by this service.
 * Each hotel gets an isolated state directory; no emulator tables are migrated.
 */
final class BattleBall
{
    public const STEP=.5, TICK=.05, DURATION=120, QUEUE=15, PREPARE=8, CAPACITY=8;
    public const DIRS=[[0,-1],[1,-1],[1,0],[1,1],[0,1],[-1,1],[-1,0],[-1,-1]];
    private string $path;
    public function __construct(string $directory) {
        if(!is_dir($directory)&&!mkdir($directory,0700,true)&&!is_dir($directory))throw new RuntimeException('Estado no disponible.');
        $this->path=$directory.'/state.json';
    }
    public static function map(int $id):array {
        if($id<1||$id>5)throw new InvalidArgumentException('Mapa no válido.');
        static $maps=[];
        return $maps[$id]??=json_decode(file_get_contents(__DIR__.'/../battleball-maps/'.$id.'.json'),true,512,JSON_THROW_ON_ERROR);
    }
    public static function walkable(array $map,int $x,int $y):bool {
        return $x>=0&&$y>=0&&$x<$map['width']&&$y<$map['height']&&
            (ctype_digit($map['heightmap'][$y][$x]??'x')||$map['mask'][$y][$x]==='1');
    }
    public static function path(array $map,int $sx,int $sy,int $tx,int $ty,array $occupied=[]):array {
        if(!self::walkable($map,$tx,$ty)||isset($occupied["$tx,$ty"]))return [];
        $start="$sx,$sy";$end="$tx,$ty";$queue=[[$sx,$sy]];$came=[$start=>null];
        for($i=0;$i<count($queue)&&!array_key_exists($end,$came);$i++) {
            [$x,$y]=$queue[$i];
            $directions=self::DIRS;
            usort($directions,fn($a,$b)=>(($tx-$x-$a[0])**2+($ty-$y-$a[1])**2)<=>(($tx-$x-$b[0])**2+($ty-$y-$b[1])**2));
            foreach($directions as [$dx,$dy]) {
                $nx=$x+$dx;$ny=$y+$dy;$k="$nx,$ny";
                if(array_key_exists($k,$came)||!self::walkable($map,$nx,$ny)||isset($occupied[$k]))continue;
                if($dx&&$dy&&(!self::walkable($map,$x+$dx,$y)||!self::walkable($map,$x,$y+$dy)))continue;
                $a=(int)($map['heightmap'][$y][$x]??0);$b=(int)($map['heightmap'][$ny][$nx]??0);
                if($b-$a>1)continue;
                $came[$k]="$x,$y";$queue[]=[$nx,$ny];
            }
        }
        if(!array_key_exists($end,$came))return [];
        $result=[];for($k=$end;$k!==$start;$k=$came[$k])$result[]=array_map('intval',explode(',',$k));
        return array_reverse($result);
    }
    public function request(array $user,array $input,?float $time=null):array {
        $action=$input['action']??'state';$id=(string)(int)$user['id'];
        if((int)$id<1||!in_array($action,['state','join','practice','vote','team','move','power','rematch','leave'],true))throw new InvalidArgumentException('Solicitud no válida.');
        $lock=fopen($this->path.'.lock','c+b');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Juego ocupado.');
        try {
            $now=$time??microtime(true);
            $state=is_file($this->path)?json_decode(file_get_contents($this->path),true,512,JSON_THROW_ON_ERROR):['rooms'=>[],'leaders'=>[]];
            $key=null;
            foreach($state['rooms'] as $k=>&$r) {
                foreach($r['players'] as $pid=>$p)if(!$p['bot']&&(string)$pid!==$id&&$now-$p['seen']>30)unset($r['players'][$pid]);
                $this->advance($r,$now);
                if($r['status']==='ended'&&!$r['recorded']) {
                    $teams=[];foreach($r['players'] as $p)if(!$p['bot'])$teams[$p['team']]=true;
                    $r['ranked']=!$r['practice']&&count($teams)>1;
                    if($r['ranked'])foreach($r['players'] as $pid=>$p)if(!$p['bot']) {
                        $old=$state['leaders'][$pid]??['score'=>0,'games'=>0,'wins'=>0];
                        $state['leaders'][$pid]=['name'=>$p['name'],'score'=>$old['score']+$p['score'],'games'=>$old['games']+1,
                            'wins'=>$old['wins']+(int)($r['score'][$p['team']]>$r['score'][1-$p['team']])];
                    }
                    $r['recorded']=true;
                }
                $humans=array_filter($r['players'],fn($p)=>!$p['bot']);
                if(!$humans||($r['status']==='ended'&&$now-$r['ends']>180&&$now-max(array_column($humans,'seen'))>30))unset($state['rooms'][$k]);
                elseif(isset($r['players'][$id])){$key=$k;$r['players'][$id]['seen']=$now;}
            }unset($r);
            if($key!==null&&$action==='leave'){unset($state['rooms'][$key]['players'][$id]);$key=null;}
            if(in_array($action,['join','practice','rematch'],true)) {
                if($key!==null&&$state['rooms'][$key]['status']==='ended'){unset($state['rooms'][$key]['players'][$id]);$key=null;}
                if($key===null) {
                    $practice=$action==='practice'||($action==='rematch'&&!empty($input['practice']));
                    $map=filter_var($input['mapId']??1,FILTER_VALIDATE_INT);self::map($map===false?0:$map);
                    if(!$practice)foreach($state['rooms'] as $k=>$r)if(!$r['practice']&&$r['status']==='waiting'&&count($r['players'])<self::CAPACITY){$key=$k;break;}
                    if($key===null) {
                        if(count($state['rooms'])>=32)throw new InvalidArgumentException('Todas las arenas están ocupadas.');
                        $key=bin2hex(random_bytes(8));
                        $state['rooms'][$key]=['id'=>$key,'mapId'=>$map,'practice'=>$practice,'status'=>'waiting','players'=>[],
                            'teams'=>2,'created'=>$now,'deadline'=>$now+self::QUEUE,'starts'=>0,'ends'=>0,'tick'=>$now,
                            'tiles'=>[],'powers'=>[],'pins'=>[],'effects'=>[],'score'=>[0,0],'serial'=>0,'recorded'=>false];
                    }
                    $r=&$state['rooms'][$key];$counts=array_fill(0,$r['teams'],0);foreach($r['players'] as $p)$counts[$p['team']]++;
                    $team=array_search(min($counts),$counts,true);$r['players'][$id]=$this->player($user,$team,false,$now);
                    if($practice) {
                        for($i=1;$i<self::CAPACITY;$i++)$r['players']['bot'.$i]=$this->player(['id'=>'bot'.$i,'name'=>'Bot de práctica '.$i,
                            'figure'=>['hr-115-42.hd-180-1.ch-210-66.lg-270-82.sh-290-80','hr-100-61.hd-190-1.ch-210-92.lg-270-82.sh-290-80','hr-125-31.hd-180-7.ch-215-62.lg-275-82.sh-290-80'][($i-1)%3]],$i%2,true,$now);
                        // Practice uses the same waiting -> roulette -> arena flow.
                        $r['deadline']=$now+2;
                    }unset($r);
                }
            }
            if($key!==null) {
                $r=&$state['rooms'][$key];$p=&$r['players'][$id];
                if($action==='vote'&&in_array($r['status'],['waiting','preparing'],true)) {
                    // Validate legacy requests, but only the server's draw selects
                    // the arena. Browsing carousel cards cannot replace the draw.
                    $map=filter_var($input['mapId']??0,FILTER_VALIDATE_INT);self::map($map===false?0:$map);
                }
                if($action==='team'&&in_array($r['status'],['waiting','preparing'],true)) {
                    $team=$input['team']??-1;if(!is_int($team)||$team<0||$team>=$r['teams'])throw new InvalidArgumentException('Equipo no válido.');
                    if(count(array_filter($r['players'],fn($v)=>$v['team']===$team))>=self::CAPACITY/2)throw new InvalidArgumentException('Equipo completo.');
                    $p['team']=$team;
                }
                if(in_array($action,['move','power'],true)&&$r['status']==='playing') {
                    $seq=$input['seq']??0;if(!is_int($seq)||$seq<1||$seq>2147483647)throw new InvalidArgumentException('Secuencia no válida.');
                    if($seq>$p['seq']) {
                        $p['seq']=$seq;
                        if($action==='move'&&!in_array($p['effect'],['stun','broken','flying'],true)) {
                            $x=$input['x']??null;$y=$input['y']??null;if(!is_int($x)||!is_int($y))throw new InvalidArgumentException('Casilla no válida.');
                            $from=$p['motion']['to']??[$p['x'],$p['y']];
                            $path=self::path(self::map($r['mapId']),$from[0],$from[1],$x,$y,$this->occupied($r,$id));
                            if($path||$from===[$x,$y]){
                                $p['path']=isset($p['motion'])?array_merge([$from],$path):$path;$p['goal']=[$x,$y];
                                unset($p);$this->planMotion($r,$id,$now);$this->capture($r,$now);$p=&$r['players'][$id];
                            }
                        }elseif($action==='power'&&!in_array($p['effect'],['stun','broken','flying'],true)&&$p['power']>0) {
                            $type=$p['power'];$p['power']=0;unset($p);$this->power($r,$id,$type,$now);$p=&$r['players'][$id];
                            $this->capture($r,$now);
                        }
                    }
                }
                unset($p,$r);
            }
            if(count($state['leaders'])>500){uasort($state['leaders'],fn($a,$b)=>$b['score']<=>$a['score']);$state['leaders']=array_slice($state['leaders'],0,500,true);}
            $json=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            if(file_put_contents($this->path.'.tmp',$json)===false||!rename($this->path.'.tmp',$this->path))throw new RuntimeException('No se pudo guardar la partida.');
            $leaders=array_values($state['leaders']);usort($leaders,fn($a,$b)=>$b['score']<=>$a['score']);
            $room=$key!==null?$state['rooms'][$key]:null;
            if($room) {
                $room['map']=self::map($room['mapId']);
                $room['tiles']=array_map(fn($t)=>[$t['x'],$t['y'],$t['color'],$t['stage']],array_values($room['tiles']));
                $room['players']=array_values(array_map(function($p){unset($p['path'],$p['goal'],$p['think'],$p['seen']);return $p;},$room['resultPlayers']??$room['players']));
                unset($room['resultPlayers']);
                $room['powers']=array_values($room['powers']);$room['pins']=array_values($room['pins']);
                if(($input['knownRoom']??null)===$room['id']&&($input['knownMap']??null)===$room['mapId']){
                    unset($room['map']);
                    $since=$input['since']??null;$frames=$room['frames']??[];
                    if(is_numeric($since)&&is_finite((float)$since)&&$frames){
                        $first=$frames[0]['at'];$last=$frames[count($frames)-1]['at'];
                        // A cursor outside the retained history needs a complete reset.
                        $room['framesReset']=$since<$first||$since>$last;
                        if(!$room['framesReset'])$room['frames']=array_values(array_filter($frames,fn($f)=>$f['at']>$since));
                    }
                    foreach($room['players'] as &$player)unset($player['trail']);unset($player);
                }
            }
            return ['me'=>(int)$id,'now'=>$now,'room'=>$room,'leaders'=>array_slice($leaders,0,30)];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function player(array $u,int $team,bool $bot,float $now):array {
        return ['id'=>$u['id'],'name'=>mb_substr($u['name'],0,32),'figure'=>$u['figure'],'team'=>$team,'bot'=>$bot,'seen'=>$now,
            'x'=>0,'y'=>0,'direction'=>2,'path'=>[],'goal'=>null,'trail'=>[],'effect'=>'normal','until'=>0,'by'=>null,
            'power'=>0,'score'=>0,'seq'=>0,'vote'=>0,'think'=>0];
    }
    private function occupied(array $r,string $exclude):array {
        $out=[];foreach($r['players'] as $id=>$p)if((string)$id!==$exclude){$out[$p['x'].','.$p['y']]=true;if(isset($p['motion']))$out[implode(',',$p['motion']['to'])]=true;}return $out;
    }
    private function planMotion(array &$r,string $id,float $now):void {
        $p=&$r['players'][$id];
        if(isset($p['motion'])||!$p['path']||in_array($p['effect'],['stun','broken','flying'],true))return;
        $occupied=$this->occupied($r,$id);$next=$p['path'][0];
        if(isset($occupied[implode(',',$next)])){
            $goal=$p['goal'];$p['path']=$goal?self::path(self::map($r['mapId']),$p['x'],$p['y'],$goal[0],$goal[1],$occupied):[];
            if(!$p['path'])return;$next=$p['path'][0];
        }
        $p['motion']=['from'=>[$p['x'],$p['y']],'to'=>$next,'started'=>$now,
            'ends'=>$r['starts']+ceil(($now+self::STEP-$r['starts']-.000001)/self::TICK)*self::TICK];
    }
    private function start(array &$r,float $now):void {
        $map=self::map($r['mapId']);$r['tiles']=[];$r['powers']=[];$r['pins']=[];$r['effects']=[];$r['score']=[0,0];$r['recorded']=false;
        for($y=0;$y<$map['height'];$y++)for($x=0;$x<$map['width'];$x++)if($map['mask'][$y][$x]==='1')$r['tiles']["$x,$y"]=['x'=>$x,'y'=>$y,'color'=>-1,'stage'=>0,'refs'=>[]];
        $counts=[0,0];foreach($r['players'] as $id=>&$p) {
            $spawns=array_values(array_filter($map['spawns'],fn($s)=>$s[3]===$p['team']));$s=$spawns[$counts[$p['team']]++%count($spawns)];
            [$p['x'],$p['y'],$p['direction']]=$s;$p['path']=[];unset($p['motion'],$p['flight']);$p['trail']=[[$now,$p['x'],$p['y']]];$p['effect']='normal';$p['score']=0;$p['power']=0;
            $this->land($r,(string)$id,$p['x'],$p['y']);
        }unset($p);
        $r['status']='countdown';$r['starts']=$now+3;$r['ends']=$r['starts']+self::DURATION;$r['tick']=$r['starts'];$r['nextPower']=$r['starts']+2;
        $this->scores($r);
        $r['frames']=[];$this->capture($r,$r['starts']);
    }
    private function advance(array &$r,float $now):void {
        if($r['status']==='waiting'&&$now>=$r['deadline']&&count(array_unique(array_column($r['players'],'team')))>1) {
            $r['status']='preparing';$r['deadline']=$now+self::PREPARE;
            $r['mapId']=random_int(1,5);
            $r['roulette']=['started'=>$now,'stops'=>$r['deadline']-2,'winner'=>$r['mapId'],'turns'=>random_int(4,6)];
        }
        if($r['status']==='preparing'&&$now>=$r['deadline']) {
            if(count(array_unique(array_column($r['players'],'team')))<2){$r['status']='waiting';$r['deadline']=$now+self::QUEUE;unset($r['roulette']);}
            else $this->start($r,$now);
        }
        if($r['status']==='countdown'&&$now>=$r['starts'])$r['status']='playing';
        if($r['status']!=='playing')return;
        $until=min($now,$r['ends']);$map=self::map($r['mapId']);
        $tickNo=(int)round(($r['tick']-$r['starts'])/self::TICK);
        while($r['starts']+($tickNo+1)*self::TICK<=$until+.000001) {
            $r['tick']=$r['starts']+(++$tickNo)*self::TICK;$t=$r['tick'];
            $r['effects']=array_values(array_filter($r['effects'],fn($e)=>$e['until']>$t));
            foreach($r['pins'] as $k=>$pin)if($pin['until']<=$t)unset($r['pins'][$k]);
            foreach($r['powers'] as $k=>$power)if($power['until']<=$t)unset($r['powers'][$k]);
            foreach(array_keys($r['players']) as $id) {
                $p=&$r['players'][$id];
                if(isset($p['cannonStun'])&&$p['cannonStun']<=$t){unset($p['cannonStun']);$this->effect($p,'stun',$t+5);}
                if($p['effect']!=='normal'&&$p['until']<=$t){$p['effect']='normal';$p['by']=null;}
                if(in_array($p['effect'],['stun','broken','flying'],true)){$p['path']=[];unset($p['motion']);unset($p);continue;}
                if(isset($p['motion'])&&$p['motion']['ends']<=$t+.000001) {
                    [$x,$y]=$p['motion']['to'];unset($p['motion']);
                    if(isset($this->occupied($r,(string)$id)["$x,$y"])) {
                        $goal=$p['goal'];$p['path']=$goal?self::path($map,$p['x'],$p['y'],$goal[0],$goal[1],$this->occupied($r,(string)$id)):[];
                    }else {
                        array_shift($p['path']);$dx=$x-$p['x'];$dy=$y-$p['y'];$p['direction']=array_search([$dx,$dy],self::DIRS,true)?:0;
                        $p['x']=$x;$p['y']=$y;$p['trail'][]=[$t,$x,$y];$p['trail']=array_slice($p['trail'],-24);
                        foreach($r['powers'] as $k=>$power)if(!$p['power']&&$power['x']===$x&&$power['y']===$y){$p['power']=$power['type']===9?random_int(1,8):$power['type'];unset($r['powers'][$k]);break;}
                        $hit=false;foreach($r['pins'] as $k=>$pin)if($pin['x']===$x&&$pin['y']===$y){unset($r['pins'][$k]);$p['effect']='broken';$p['until']=$t+5;$p['path']=[];$hit=true;break;}
                        if(!$hit){unset($p);$this->land($r,(string)$id,$x,$y);$p=&$r['players'][$id];}
                    }
                }
                if(!isset($p['motion'])&&$p['bot']&&$p['think']<=$t) {
                    $p['think']=$t+($p['path']?2:.5);unset($p);$this->bot($r,(string)$id,$t);$p=&$r['players'][$id];
                }
                unset($p);$this->planMotion($r,(string)$id,$t);
            }
            if($t>=$r['nextPower']) {
                $r['nextPower']=$t+random_int(6,10);
                if(count($r['powers'])<2) {
                    $taken=$this->occupied($r,'');foreach(array_merge($r['powers'],$r['pins']) as $object)$taken[$object['x'].','.$object['y']]=true;
                    $free=array_values(array_filter($r['tiles'],fn($tile)=>!isset($taken["{$tile['x']},{$tile['y']}"])));
                    if($free){$tile=$free[array_rand($free)];$k=++$r['serial'];$r['powers'][$k]=['id'=>$k,'x'=>$tile['x'],'y'=>$tile['y'],'type'=>random_int(1,9),'until'=>$t+15];}
                }
            }
            $this->scores($r);$this->capture($r,$t);
        }
        $this->scores($r);
        if($now>=$r['ends']){$r['status']='ended';foreach($r['players'] as &$p)$p['path']=[];unset($p);$r['resultPlayers']=$r['players'];}
    }
    /** A short shared clock history keeps landings, paint and pickups in one frame. */
    private function capture(array &$r,float $at):void {
        $players=array_values(array_map(function($p){unset($p['path'],$p['goal'],$p['think'],$p['seen'],$p['trail']);return $p;},$r['players']));
        $frame=['at'=>$at,'players'=>$players,'tiles'=>array_map(fn($v)=>[$v['x'],$v['y'],$v['color'],$v['stage']],array_values($r['tiles'])),
            'powers'=>array_values($r['powers']),'pins'=>array_values($r['pins']),'effects'=>$r['effects'],'score'=>$r['score']];
        $previous=empty($r['frames'])?false:end($r['frames']);if($previous){unset($previous['at']);$compare=$frame;unset($compare['at']);if($previous===$compare)return;}
        $r['frames'][]=$frame;$r['frames']=array_slice($r['frames'],-12);
    }
    private function bot(array &$r,string $id,float $now):void {
        $p=$r['players'][$id];if($p['power'])$this->power($r,$id,$p['power'],$now);$r['players'][$id]['power']=0;
        $targets=[];foreach($r['powers'] as $v)$targets[]=['x'=>$v['x'],'y'=>$v['y'],'priority'=>-12];
        foreach($r['tiles'] as $v)if($v['stage']<4)$targets[]=['x'=>$v['x'],'y'=>$v['y'],'priority'=>$v['color']===$p['team']?-3:0];
        $occupied=$this->occupied($r,$id);shuffle($targets);
        usort($targets,fn($a,$b)=>(hypot($a['x']-$p['x'],$a['y']-$p['y'])+$a['priority'])<=>(hypot($b['x']-$p['x'],$b['y']-$p['y'])+$b['priority']));
        foreach(array_slice($targets,0,18) as $v) {
            if($v['x']===$p['x']&&$v['y']===$p['y'])continue;
            $path=self::path(self::map($r['mapId']),$p['x'],$p['y'],$v['x'],$v['y'],$occupied);
            if($path){$r['players'][$id]['path']=$path;$r['players'][$id]['goal']=[$v['x'],$v['y']];return;}
        }
        $r['players'][$id]['path']=[];
    }
    /** Tile points belong to their current paint history, not a permanent running counter. */
    public static function paint(array &$tile,int $team,string $uid,int $stage):void {
        $old=$tile['color'];if($old!==$team)$tile['refs']=[];
        $points=[0,2,6,10,14][$stage]+(($old>=0&&$old!==$team)?2:0);
        $tile['color']=$team;$tile['stage']=$stage;if($points)$tile['refs'][]=[$team,$uid,$points];
    }
    private function land(array &$r,string $id,int $x,int $y):void {
        $key="$x,$y";if(!isset($r['tiles'][$key]))return;$p=$r['players'][$id];$tile=&$r['tiles'][$key];
        if($p['effect']==='drill'){$tile['color']=-1;$tile['stage']=0;$tile['refs']=[];return;}
        if($tile['stage']===4)return;
        $source=$p['effect']==='harlequin'&&isset($r['players'][$p['by']])?$r['players'][$p['by']]:$p;
        $team=$source['team'];$uid=(string)$source['id'];
        $stage=$p['effect']==='spring'?4:($tile['color']===$team?min(4,$tile['stage']+1):($r['mapId']===5?1:2));
        if($p['effect']==='spring')$tile['refs']=[];
        self::paint($tile,$team,$uid,$stage);unset($tile);
        if($stage===4)$this->fill($r,$team,$uid,$x,$y);
    }
    private function fill(array &$r,int $team,string $uid,int $x,int $y):void {
        $visited=[];
        foreach(self::DIRS as [$dx,$dy]) {
            $start=($x+$dx).','.($y+$dy);if(isset($visited[$start])||!isset($r['tiles'][$start]))continue;
            $region=[];$queue=[$start];$bounded=true;
            for($i=0;$i<count($queue);$i++) {
                $key=$queue[$i];if(isset($region[$key]))continue;$tile=$r['tiles'][$key];
                if($tile['color']===$team&&$tile['stage']===4)continue;
                $region[$key]=true;$visited[$key]=true;
                foreach(self::DIRS as [$a,$b]) {
                    $k=($tile['x']+$a).','.($tile['y']+$b);
                    if(!isset($r['tiles'][$k])){$bounded=false;continue;}
                    $t=$r['tiles'][$k];if(($t['color']!==$team||$t['stage']!==4)&&!isset($region[$k]))$queue[]=$k;
                }
            }
            if($bounded)foreach($region as $k=>$_)self::paint($r['tiles'][$k],$team,$uid,4);
        }
    }
    private function scores(array &$r):void {
        $r['score']=[0,0];foreach($r['players'] as &$p)$p['score']=0;unset($p);
        foreach($r['tiles'] as $tile)foreach($tile['refs'] as [$team,$id,$points]) {
            $r['score'][$team]+=$points;if(isset($r['players'][$id]))$r['players'][$id]['score']+=$points;
        }
    }
    private function effect(array &$p,string $kind,float $until,?string $by=null):void {
        $p['effect']=$kind;$p['until']=$until;$p['by']=$by;
        if(in_array($kind,['stun','broken','flying'],true)){$p['path']=[];unset($p['motion']);}
    }
    private function power(array &$r,string $id,int $type,float $now):void {
        if($type===9)$type=random_int(1,8);$p=$r['players'][$id];$r['players'][$id]['power']=0;
        $source=$p['effect']==='harlequin'&&isset($r['players'][$p['by']])?$r['players'][$p['by']]:$p;
        $paintTeam=$source['team'];$paintUser=(string)$source['id'];
        $r['effects'][]=['x'=>$p['x'],'y'=>$p['y'],'type'=>$type,'until'=>$now+1,'direction'=>$p['direction']];
        if($type===2||$type===8){$this->effect($r['players'][$id],$type===2?'spring':'drill',$now+10);return;}
        if($type===6){foreach($r['players'] as &$v)if($v['team']!==$p['team']&&$v['effect']==='normal')$this->effect($v,'harlequin',$now+10,$id);unset($v);return;}
        if($type===5) {
            [$dx,$dy]=self::DIRS[$p['direction']];$cx=$p['x']+$dx*6;$cy=$p['y']+$dy*6;
            $candidates=array_values(array_filter($r['tiles'],fn($v)=>hypot($v['x']-$cx,$v['y']-$cy)<=3&&($v['x']!==$p['x']||$v['y']!==$p['y'])));shuffle($candidates);
            foreach(array_slice($candidates,0,random_int(8,15)) as $v){$k=++$r['serial'];$r['pins'][$k]=['id'=>$k,'x'=>$v['x'],'y'=>$v['y'],'until'=>$now+14];}return;
        }
        $keys=[];
        if($type===1||$type===7)foreach($r['tiles'] as $k=>$tile)if(hypot($tile['x']-$p['x'],$tile['y']-$p['y'])<=($type===1?5:3))$keys[]=$k;
        if($type===3||$type===4) {
            [$dx,$dy]=self::DIRS[$p['direction']];$x=$p['x'];$y=$p['y'];
            while(isset($r['tiles'][($x+$dx).','.($y+$dy)])){
                $x+=$dx;$y+=$dy;$keys[]="$x,$y";
                if($type===4)foreach(array_keys($r['players']) as $otherId)if((string)$otherId!==$id&&$r['players'][$otherId]['x']===$x&&$r['players'][$otherId]['y']===$y){
                    foreach([2,-2] as $side){[$sx,$sy]=self::DIRS[($p['direction']+$side+8)%8];if($this->displace($r,(string)$otherId,$x+$sx,$y+$sy,$now))break;}
                    $this->effect($r['players'][$otherId],'stun',$now+5);
                }
            }
            if($type===4&&$keys) {
                $occupied=$this->occupied($r,$id);$landing=null;
                foreach($keys as $k)if(!isset($occupied[$k]))$landing=$k;
                if($landing){[$x,$y]=array_map('intval',explode(',',$landing));$v=&$r['players'][$id];$v['flight']=['from'=>[$v['x'],$v['y']],'to'=>[$x,$y],'started'=>$now,'ends'=>$now+.8];$v['x']=$x;$v['y']=$y;$v['trail'][]=[$now,$x,$y,'cannon'];$this->effect($v,'flying',$now+.8);$v['cannonStun']=$now+.8;unset($v);}
            }
        }
        foreach($keys as $k) {
            $tile=&$r['tiles'][$k];
            if($type===7){$tile['color']=-1;$tile['stage']=0;$tile['refs']=[];unset($tile);continue;}
            if($tile['stage']===4){unset($tile);continue;}
            $stage=$type===4?4:($tile['color']===$paintTeam?max(2,min(4,$tile['stage']+1)):2);
            self::paint($tile,$paintTeam,$paintUser,$stage);$x=$tile['x'];$y=$tile['y'];unset($tile);if($stage===4)$this->fill($r,$paintTeam,$paintUser,$x,$y);
        }
        if($type===7)foreach(array_keys($r['players']) as $otherId){
            $v=$r['players'][$otherId];if(hypot($v['x']-$p['x'],$v['y']-$p['y'])>7)continue;
            if((string)$otherId!==$id)$this->displace($r,(string)$otherId,$v['x']+($v['x']<=>$p['x']),$v['y']+($v['y']<=>$p['y']),$now);
            $this->effect($r['players'][$otherId],'stun',$now+5);
        }
        $this->scores($r);
    }
    private function displace(array &$r,string $id,int $x,int $y,float $now):bool {
        if(!isset($r['tiles']["$x,$y"])||isset($this->occupied($r,$id)["$x,$y"]))return false;
        $p=&$r['players'][$id];$p['x']=$x;$p['y']=$y;$p['path']=[];unset($p['motion']);$p['trail'][]=[$now,$x,$y];return true;
    }
}
