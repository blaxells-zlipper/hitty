<?php
declare(strict_types=1);

/** Browser adaptation. Rules are informed by the recovered AIR client;
 * layouts are imported from Havana with adapted local object artwork.
 * State and simulation are server-owned and serialized by an exclusive lock.
 */
final class SnowStorm
{
    public const STEP = 0.05;
    public const DURATION = 120;
    public const MATCHMAKING = 15;
    public const PREPARATION = 15;
    public const REMATCH = 15;
    public const MACHINE_CAPACITY = 5;
    public const MACHINE_REFILL = 1.5;
    private string $path;
    public function __construct(string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo preparar SnowStorm.');
        }
        $this->path = $directory.'/state.json';
    }

    public static function arena(string $id): array
    {
        static $maps = [];
        if (!preg_match('/^havana[1-7]$/D', $id)) $id = 'havana1';
        if (isset($maps[$id])) return $maps[$id];
        $map = json_decode(file_get_contents(__DIR__.'/../snowstorm-maps/'.$id.'.json'), true, 512, JSON_THROW_ON_ERROR);
        $map['blocked'] = [];
        foreach ($map['objects'] as $o) if ($o['height']>0) $map['blocked'][$o['x'].','.$o['y']] = $o['height'];
        $valid = [];
        foreach ($map['spawnClusters'] as [$cx,$cy,$radius]) {
            for ($d=0;$d<=$radius+8;$d++) {
                for ($y=$cy-$d;$y<=$cy+$d;$y++) for ($x=$cx-$d;$x<=$cx+$d;$x++) {
                    if (self::walkable($map,$x,$y)) {$valid[]=[$x,$y];break 3;}
                }
            }
        }
        if(!$valid)throw new RuntimeException('Mapa sin aparición.');
        $queue=[$valid[0]];$connected=[$valid[0][0].','.$valid[0][1]=>true];$index=0;
        while($index<count($queue)) {
            [$x,$y]=$queue[$index++];
            foreach([[1,0],[-1,0],[0,1],[0,-1]] as [$dx,$dy]) {
                $nx=$x+$dx;$ny=$y+$dy;$key="$nx,$ny";
                if(!isset($connected[$key])&&self::walkable($map,$nx,$ny)){$connected[$key]=true;$queue[]=[$nx,$ny];}
            }
        }
        $valid=array_values(array_filter($valid,fn($p)=>isset($connected[$p[0].','.$p[1]])));
        if(count($valid)===1){
            $farthest=$valid[0];$distance=-1;
            foreach($queue as [$x,$y]){$d=hypot($x-$valid[0][0],$y-$valid[0][1]);if($d>$distance){$distance=$d;$farthest=[$x,$y];}}
            $valid[]=$farthest;
        }
        if (count($valid)<2) throw new RuntimeException('Mapa sin zonas de aparición.');
        // Use the most separated pair of the published spawn clusters for two teams.
        $pair=[$valid[0],$valid[1]];$distance=-1;
        foreach($valid as $a)foreach($valid as $b){$d=hypot($a[0]-$b[0],$a[1]-$b[1]);if($d>$distance){$distance=$d;$pair=[$a,$b];}}
        $map['spawns']=$pair;
        return $maps[$id]=$map;
    }

    public function request(array $user, array $input, ?float $time=null): array
    {
        $now = $time ?? microtime(true); $uid = (string)(int)$user['id'];
        $action = (string)($input['action']??'state');
        if (!in_array($action,['state','join','practice','vote','rematch','move','throw','make','leave'],true)) throw new InvalidArgumentException('Acción no válida.');
        $file = fopen($this->path.'.lock','c+b');
        if (!$file || !flock($file,LOCK_EX)) throw new RuntimeException('SnowStorm está ocupado.');
        try {
            $now=$time??microtime(true);
            $raw = is_file($this->path) ? file_get_contents($this->path) : '';
            $state = $raw === '' ? ['rooms'=>[],'leaders'=>[]] : json_decode($raw,true,512,JSON_THROW_ON_ERROR);
            foreach ($state['rooms'] as $key=>&$room) {
                foreach ($room['players'] as $id=>$p) if (!$p['bot'] && $now-$p['seen']>18) unset($room['players'][$id]);
                $this->advance($room,$now);
                if ($room['status']==='ended' && !$room['recorded']) {
                    if (!$room['practice']) foreach ($room['players'] as $id=>$p) {
                        $previous = $state['leaders'][$id]??['name'=>$p['name'],'score'=>0,'games'=>0];
                        $state['leaders'][$id] = ['name'=>$p['name'],'score'=>$previous['score']+$p['score'],'games'=>$previous['games']+1];
                    }
                    $room['recorded']=true;
                    if(count($state['leaders'])>500){uasort($state['leaders'],fn($a,$b)=>$b['score']<=>$a['score']);$state['leaders']=array_slice($state['leaders'],0,500,true);}
                }
                $humans = array_filter($room['players'],fn($p)=>!$p['bot']);
                if (!$humans || ($room['status']==='ended' && $now-$room['ends']>35)) unset($state['rooms'][$key]);
            }
            unset($room);
            // Only players who explicitly opt in enter the next round together.
            foreach (array_keys($state['rooms']) as $oldKey) {
                $old =& $state['rooms'][$oldKey];
                if($old['status']!=='ended'||!empty($old['rematchProcessed'])||$now<$old['ends']+self::REMATCH){unset($old);continue;}
                $old['rematchProcessed']=true;
                $ready=array_filter($old['players'],fn($p)=>!$p['bot']&&!empty($p['rematch']));
                if(!$ready||count($state['rooms'])>=32){unset($old);continue;}
                $next=$this->newRoom($old['arena'],$old['practice'],$now);
                $counts=[0,0];foreach($ready as $id=>$p){$team=$counts[0]<=$counts[1]?0:1;$next['players'][$id]=$this->player($p,$team,$next['arena'],$now,false,$counts[$team]++);$next['players'][$id]['careerScore']=$state['leaders'][$id]['score']??0;unset($old['players'][$id]);}
                if($next['practice'])$this->addBots($next,$now);
                if(count($next['players'])>=2)$this->prepareRound($next,$now);
                $state['rooms'][$next['id']]=$next;unset($old);
            }
            $key = null;
            foreach ($state['rooms'] as $k=>$r) if(isset($r['players'][$uid])) {$key=$k;break;}
            if($key!==null) $state['rooms'][$key]['players'][$uid]['seen']=$now;
            if ($action==='leave' && $key!==null) {unset($state['rooms'][$key]['players'][$uid]);$key=null;}
            if (in_array($action,['join','practice'],true)) {
                if ($key!==null && $state['rooms'][$key]['status']==='ended') {unset($state['rooms'][$key]['players'][$uid]);$key=null;}
                if ($key===null) {
                    $arenaId = preg_match('/^havana[1-7]$/D',(string)($input['arena']??'')) ? $input['arena'] : 'havana1';
                    $practice = $action==='practice';
                    if (!$practice) foreach($state['rooms'] as $k=>$r) if(!$r['practice']&&$r['status']==='waiting'&&count($r['players'])<10) {$key=$k;break;}
                    if ($key===null) {
                        if(count($state['rooms'])>=32) throw new InvalidArgumentException('Todas las arenas están ocupadas.');
                        $new=$this->newRoom($arenaId,$practice,$now);$key=$new['id'];$state['rooms'][$key]=$new;
                    }
                    $room =& $state['rooms'][$key];
                    $counts=[0,0];foreach($room['players'] as $p)$counts[$p['team']]++;
                    $team=$counts[0]<=$counts[1]?0:1;
                    $room['players'][$uid]=$this->player($user,$team,$room['arena'],$now,false,$counts[$team]);
                    $room['players'][$uid]['careerScore']=(int)($state['leaders'][$uid]['score']??0);
                    if($practice) {
                        $this->addBots($room,$now);
                    }
                    unset($room);
                }
            }
            if($key!==null) {
                $room =& $state['rooms'][$key]; $p =& $room['players'][$uid];
                $this->advance($room,$now);
                if($action==='vote'&&$room['status']==='preparing'){
                    $vote=(string)($input['arena']??'');if(!preg_match('/^havana[1-7]$/D',$vote))throw new InvalidArgumentException('Mapa no válido.');
                    // Older open clients may still send votes. They cannot change the draw.
                }
                if($action==='rematch'&&$room['status']==='ended'&&$now<$room['ends']+self::REMATCH)$p['rematch']=true;
                if(in_array($action,['move','throw','make'],true) && $room['status']==='playing') {
                    $seq=filter_var($input['seq']??null,FILTER_VALIDATE_INT);
                    if($seq===false||$seq<1||$seq>2147483647) throw new InvalidArgumentException('Secuencia no válida.');
                    if($seq>$p['seq']) {
                        $p['seq']=$seq;
                        if($p['stun']<=$now && $p['making']<=$now) {
                            $map=self::arena($room['arena']);
                            if($action==='make' && $p['ammo']<5) {
                                $this->stopAtVisiblePosition($p,$input,$now);
                                $p['path']=[];$p['walking']=false;$this->beginPickup($room,$p,$now);
                            }
                            if($action==='move') {
                                [$x,$y]=$this->coordinates($input,$map);
                                $p['path']=$this->movementPath($map,$room,$uid,$x,$y,$now);
                            }
                            if($action==='throw') {
                                [$x,$y]=$this->coordinates($input,$map);
                                if($p['ammo']>0&&$now-$p['lastThrow']>=.25)$this->stopAtVisiblePosition($p,$input,$now);
                                $this->launch($room,$uid,$x,$y,max(0,min(2,(int)($input['lob']??0))),$now);
                            }
                        }
                    }
                }
                unset($p,$room);
            }
            $leaders=array_values($state['leaders']);usort($leaders,fn($a,$b)=>$b['score']<=>$a['score']);
            $result=['now'=>$now,'me'=>(int)$uid,'leaders'=>array_slice($leaders,0,10),'room'=>null];
            if($key!==null) {
                $r=$state['rooms'][$key];
                foreach($r['players'] as $id=>&$p){if((string)$id===$uid)$p['route']=array_slice($p['path'],0,32);unset($p['path'],$p['seen'],$p['think'],$p['reroute']);}unset($p);
                $r['players']=array_values($r['players']);unset($r['recorded'],$r['serial']);
                if(($input['map']??'')!==$r['arena']){$r['map']=self::arena($r['arena']);unset($r['map']['blocked'],$r['map']['spawns']);}
                $result['room']=$r;
            }
            $json=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $temporary=$this->path.'.tmp';
            if(file_put_contents($temporary,$json)!==strlen($json)||!rename($temporary,$this->path))throw new RuntimeException('No se pudo guardar la partida.');
            return $result;
        } finally {flock($file,LOCK_UN);fclose($file);}
    }

    private function newRoom(string $arena,bool $practice,float $now): array
    {
        return ['id'=>bin2hex(random_bytes(6)),'arena'=>$arena,'practice'=>$practice,'status'=>'waiting','matchEnds'=>$now+self::MATCHMAKING,'prepareEnds'=>0,'starts'=>0,'ends'=>0,'tick'=>$now,'players'=>[],'balls'=>[],'score'=>[0,0],'recorded'=>false,'serial'=>0,'machines'=>[],'objectHits'=>[]];
    }
    private function addBots(array &$room,float $now): void
    {
        $figures=['hr-100-42.hd-180-1','hr-165-45.hd-180-2','hr-115-31.hd-180-3'];
        for($i=1;$i<=3;$i++)$room['players']['bot'.$i]=$this->player(['id'=>'bot'.$i,'name'=>'Bot de práctica '.$i,'figure'=>$figures[$i-1]],$i===3?0:1,$room['arena'],$now,true,$i);
    }
    private function prepareRound(array &$room,float $now): void
    {
        $room['status']='preparing';$room['prepareEnds']=$now+self::PREPARATION;
        $winner=random_int(1,7);$room['arena']='havana'.$winner;
        $room['roulette']=['started'=>$now,'stops'=>$room['prepareEnds']-2,'winner'=>$winner,'turns'=>random_int(4,6)];
    }
    private function positionRound(array &$room,float $now): void
    {
        $room['machines']=[];
        foreach(self::arena($room['arena'])['objects'] as $o)if($o['asset']==='machine')$room['machines'][$o['x'].','.$o['y']]=['x'=>$o['x'],'y'=>$o['y'],'stock'=>self::MACHINE_CAPACITY,'next'=>null];
        $counts=[0,0];
        foreach($room['players'] as &$p){$old=$p;$p=$this->player($old,$old['team'],$room['arena'],$now,$old['bot'],$counts[$old['team']]++);$p['seen']=$old['seen'];$p['seq']=$old['seq'];$p['careerScore']=$old['careerScore']??0;$p['immune']=$room['starts']+3;}unset($p);
    }

    private function coordinates(array $input,array $map): array
    {
        $x=filter_var($input['x']??null,FILTER_VALIDATE_INT);$y=filter_var($input['y']??null,FILTER_VALIDATE_INT);
        if($x===false||$y===false||$x<0||$y<0||$x>=$map['width']||$y>=$map['height']) throw new InvalidArgumentException('Destino no válido.');
        return [$x,$y];
    }
    private function player(array $u,int $team,string $arena,float $now,bool $bot,int $offset=0): array
    {
        $map=self::arena($arena);[$x,$y]=$map['spawns'][$team];$candidates=[];
        for($radius=0;$radius<5;$radius++)for($dy=-$radius;$dy<=$radius;$dy++)for($dx=-$radius;$dx<=$radius;$dx++){
            if(max(abs($dx),abs($dy))!==$radius)continue;
            if(self::walkable($map,$x+$dx,$y+$dy))$candidates[]=[$x+$dx,$y+$dy];
        }
        [$x,$y]=$candidates[$offset%count($candidates)];
        return ['id'=>$u['id'],'name'=>mb_substr((string)$u['name'],0,32),'figure'=>substr((string)$u['figure'],0,300),'team'=>$team,'x'=>(float)$x,'y'=>(float)$y,'direction'=>$team?6:2,'hp'=>5,'ammo'=>5,'score'=>0,'hits'=>0,'knockdowns'=>0,'path'=>[],'stun'=>0,'immune'=>$now+3,'making'=>0,'lastThrow'=>0,'lastHit'=>0,'walking'=>false,'seen'=>$now,'seq'=>0,'bot'=>$bot,'think'=>$now];
    }
    public static function walkable(array $m,int $x,int $y): bool
    {
        return $x>=0 && $y>=0 && $x<$m['width'] && $y<$m['height'] && !in_array($m['tiles'][$y][$x],['x','w'],true) && !isset($m['blocked']["$x,$y"]);
    }
    /** Eight-direction BFS. Diagonals cannot cut through obstacle corners. */
    public static function path(array $m,int $sx,int $sy,int $tx,int $ty): array
    {
        if(!self::walkable($m,$tx,$ty)) return [];
        $start="$sx,$sy";$target="$tx,$ty";$queue=[[$sx,$sy]];$came=[$start=>null];$index=0;
        while($index<count($queue)) {
            [$x,$y]=$queue[$index++];if("$x,$y"===$target)break;
            foreach([[1,0],[-1,0],[0,1],[0,-1],[1,1],[-1,-1],[1,-1],[-1,1]] as [$dx,$dy]) {
                $nx=$x+$dx;$ny=$y+$dy;$key="$nx,$ny";
                if($dx!==0&&$dy!==0&&(!self::walkable($m,$x+$dx,$y)||!self::walkable($m,$x,$y+$dy)))continue;
                if(!array_key_exists($key,$came)&&self::walkable($m,$nx,$ny)) {$came[$key]="$x,$y";$queue[]=[$nx,$ny];}
            }
        }
        if(!array_key_exists($target,$came))return [];
        $path=[];for($k=$target;$k!==$start;$k=$came[$k])$path[]=array_map('intval',explode(',',$k));return array_reverse($path);
    }
    private function movementPath(array $map,array $room,string $id,int $tx,int $ty,float $now): array
    {
        $p=$room['players'][$id];
        foreach($room['players'] as $otherId=>$other)if((string)$otherId!==$id&&$other['stun']<=$now)$map['blocked'][(int)round($other['x']).','.(int)round($other['y'])]=1;
        $targets=[[$tx,$ty]];
        if(!self::walkable($map,$tx,$ty)){
            // A player on the destination is approached from an adjacent tile;
            // scenery and map void remain invalid destinations.
            $base=self::arena($room['arena']);if(!self::walkable($base,$tx,$ty))return [];
            $targets=[];foreach([[1,0],[-1,0],[0,1],[0,-1],[1,1],[-1,-1],[1,-1],[-1,1]] as [$dx,$dy])if(self::walkable($map,$tx+$dx,$ty+$dy))$targets[]=[$tx+$dx,$ty+$dy];
            usort($targets,fn($a,$b)=>hypot($a[0]-$p['x'],$a[1]-$p['y'])<=>hypot($b[0]-$p['x'],$b[1]-$p['y']));
        }
        foreach($targets as [$x,$y]){$route=self::path($map,(int)round($p['x']),(int)round($p['y']),$x,$y);if($route)return $route;}
        return [];
    }
    private function launch(array &$r,string $id,int $x,int $y,int $lob,float $now): void
    {
        $p =& $r['players'][$id];$distance=hypot($x-$p['x'],$y-$p['y']);
        if($p['ammo']<=0||$now-$p['lastThrow']<0.25||$distance<0.4||$distance>($lob===2?31:($lob?19:14)))return;
        $p['ammo']--;$p['lastThrow']=$now;$p['path']=[];$p['walking']=false;$p['direction']=$this->direction($x-$p['x'],$y-$p['y']);
        $duration=$distance/($lob===2?8:($lob?10:13));
        $r['balls'][]=['id'=>++$r['serial'],'owner'=>$id,'seq'=>$p['seq'],'team'=>$p['team'],'sx'=>$p['x'],'sy'=>$p['y'],'tx'=>$x,'ty'=>$y,'x'=>$p['x'],'y'=>$p['y'],'start'=>$now,'end'=>$now+$duration,'lob'=>$lob,'z'=>0];
    }
    private function direction(float $x,float $y): int
    {
        return ((int)round(atan2($y,$x)/(M_PI/4))+2+8)%8;
    }
    private function takeMachineBall(array &$machine,float $now): void
    {
        $machine['stock']--;
        if(($machine['next']??null)===null)$machine['next']=$now+self::MACHINE_REFILL;
    }
    private function beginPickup(array &$room,array &$p,float $now,bool $automatic=false): bool
    {
        if($p['ammo']>=5||$p['making']>$now||$p['stun']>$now)return false;
        foreach($room['machines'] as &$machine){
            if(hypot($p['x']-$machine['x'],$p['y']-$machine['y']-1)>=($automatic?.4:1.6))continue;
            // An empty machine never falls back to creating a ball from the ground.
            if($machine['stock']<=0)return false;
            $this->takeMachineBall($machine,$now);
            $p['making']=$now+.25;$p['makingSource']='machine';return true;
        }unset($machine);
        if($automatic)return false;
        $p['making']=$now+1;$p['makingSource']='ground';return true;
    }
    /** A stop may refer only to a point the server actually traversed recently.
     * This compensates presentation/network delay, without accepting arbitrary
     * client positions or skipping obstacles. Damage, ammo and cooldown stay here.
     */
    private function stopAtVisiblePosition(array &$p,array $input,float $now): void
    {
        $x=$input['px']??null;$y=$input['py']??null;
        if(!is_numeric($x)||!is_numeric($y)||!is_finite((float)$x)||!is_finite((float)$y))return;
        $x=(float)$x;$y=(float)$y;$valid=hypot($x-$p['x'],$y-$p['y'])<.025;
        $trail=$p['trail']??[];
        for($i=1;!$valid&&$i<count($trail);$i++){
            [$at,$ax,$ay]=$trail[$i-1];[$bt,$bx,$by]=$trail[$i];
            if($at<$now-2)continue;
            $dx=$bx-$ax;$dy=$by-$ay;$length=$dx*$dx+$dy*$dy;
            $f=$length>0?max(0,min(1,(($x-$ax)*$dx+($y-$ay)*$dy)/$length)):0;
            $valid=hypot($x-($ax+$dx*$f),$y-($ay+$dy*$f))<.025;
        }
        if($valid){$p['x']=$x;$p['y']=$y;$p['trail']=[[$now,$x,$y]];$p['walking']=false;}
    }
    private function advance(array &$r,float $now): void
    {
        if($r['status']==='ended')return;
        if($r['status']==='waiting'){
            $r['matchEnds']??=$now+self::MATCHMAKING;
            if(count($r['players'])>=2&&$now>=$r['matchEnds'])$this->prepareRound($r,$now);
        }
        // Let already-open preparation rooms finish with one shared draw after an update.
        if($r['status']==='preparing'&&!isset($r['roulette'])){
            $winner=random_int(1,7);$r['arena']='havana'.$winner;
            $r['roulette']=['started'=>$now,'stops'=>max($now,$r['prepareEnds']-2),'winner'=>$winner,'turns'=>4];
        }
        if($r['status']==='preparing'&&$now>=$r['prepareEnds']){
            if(count($r['players'])<2){$r['status']='waiting';$r['matchEnds']=$now+self::MATCHMAKING;}
            else{$r['status']='countdown';$r['starts']=$now+4;$r['ends']=$r['starts']+self::DURATION;$this->positionRound($r,$now);}
        }
        if($r['status']==='countdown' && $now>=$r['starts']) {$r['status']='playing';$r['tick']=$r['starts'];}
        if($r['status']!=='playing') {$r['tick']=$now;return;}
        $r['splashes']??=[];
        $map=self::arena($r['arena']);$until=min($now,$r['ends']);
        // There is no game progress during a long period without any connected player.
        // Bound catch-up work; disconnected players are evicted on the same request.
        if($until-$r['tick']>20)$r['tick']=$until-20;
        while($r['tick']+self::STEP<=$until+0.00001) {
            $r['tick']+=self::STEP;$t=$r['tick'];
            $r['splashes']=array_values(array_filter($r['splashes'],fn($s)=>$s['at']+.5>$t));
            foreach($r['machines'] as &$machine){
                if($machine['stock']>=self::MACHINE_CAPACITY){$machine['stock']=self::MACHINE_CAPACITY;$machine['next']=null;continue;}
                if(($machine['next']??null)===null)$machine['next']=$t+self::MACHINE_REFILL;
                if($machine['next']<=$t+.000001){$machine['stock']++;$machine['next']=$machine['stock']>=self::MACHINE_CAPACITY?null:$machine['next']+self::MACHINE_REFILL;}
            }unset($machine);
            foreach($r['players'] as $id=>&$p) {
                $p['trail']??=[[$t-self::STEP,$p['x'],$p['y']]];
                $p['trail']=array_values(array_filter($p['trail'],fn($v)=>$v[0]>=$t-2.5));
                $p['trail'][]=[$t,$p['x'],$p['y']];
                $p['walking']=false;
                if($p['stun']>$t)continue;
                if($p['making']>0 && $p['making']<=$t) {$p['ammo']=min(5,$p['ammo']+1);$p['making']=0;unset($p['makingSource']);}
                if($p['making']>$t)continue;
                if($p['hp']<=0) {$p['hp']=5;$p['immune']=$t+3;}
                if($p['bot'] && $p['think']<=$t) {
                    $p['think']=$t+0.5;
                    $enemies=array_filter($r['players'],fn($v)=>$v['team']!==$p['team']&&$v['stun']<=$t);
                    uasort($enemies,fn($a,$b)=>hypot($a['x']-$p['x'],$a['y']-$p['y'])<=>hypot($b['x']-$p['x'],$b['y']-$p['y']));
                    $enemy=reset($enemies);
                    if(!$p['ammo']) {$this->beginPickup($r,$p,$t);$p['path']=[];}
                    elseif($enemy && hypot($enemy['x']-$p['x'],$enemy['y']-$p['y'])<10) {
                        $this->launch($r,(string)$id,(int)round($enemy['x']),(int)round($enemy['y']),1,$t);
                    } elseif($enemy) {
                        $p['path']=self::path($map,(int)round($p['x']),(int)round($p['y']),(int)round($enemy['x']),(int)round($enemy['y']));
                    }
                }
                if($p['path']) {
                    $p['walking']=true;
                    [$x,$y]=$p['path'][0];$dx=$x-$p['x'];$dy=$y-$p['y'];$distance=hypot($dx,$dy);$step=3.34*self::STEP;
                    $p['direction']=$this->direction($dx,$dy);
                    $nextX=$distance<=$step?(float)$x:$p['x']+$dx/$distance*$step;
                    $nextY=$distance<=$step?(float)$y:$p['y']+$dy/$distance*$step;
                    $occupied=false;
                    foreach($r['players'] as $otherId=>$other)if((string)$otherId!==(string)$id&&$other['stun']<=$t&&hypot($nextX-$other['x'],$nextY-$other['y'])<.62){$occupied=true;break;}
                    if(!$occupied){$p['x']=$nextX;$p['y']=$nextY;$p['trail'][]=[$t,$p['x'],$p['y']];if($distance<=$step)array_shift($p['path']);}else{$p['walking']=false;if(!$p['bot']&&$t-($p['reroute']??0)>.25){$p['reroute']=$t;[$tx,$ty]=$p['path'][count($p['path'])-1];$p['path']=$this->movementPath($map,$r,(string)$id,$tx,$ty,$t);}}
                }
                if(!$p['path']&&$p['making']===0&&$p['ammo']<5)$this->beginPickup($r,$p,$t,true);
            }unset($p);
            foreach($r['balls'] as $index=>&$ball) {
                $f=min(1,max(0,($t-$ball['start'])/($ball['end']-$ball['start'])));
                $ball['x']=$ball['sx']+($ball['tx']-$ball['sx'])*$f;$ball['y']=$ball['sy']+($ball['ty']-$ball['sy'])*$f;
                $ball['z']=($ball['lob']===2?6:($ball['lob']?4:0.6))*sin(M_PI*$f);
                $bx=(int)round($ball['x']);$by=(int)round($ball['y']);
                $blocked=$map['blocked']["$bx,$by"]??0;
                if($f>0.12 && $blocked>0 && $ball['z']<$blocked) {$key="$bx,$by";$r['objectHits'][$key]=['at'=>$t,'count'=>min(3,($r['objectHits'][$key]['count']??0)+1)];$r['splashes'][]=['id'=>$ball['id'],'x'=>$ball['x'],'y'=>$ball['y'],'z'=>$ball['z'],'at'=>$t];unset($r['balls'][$index]);continue;}
                foreach($r['players'] as $id=>&$p) {
                    if($p['team']===$ball['team']||$p['stun']>$t||$p['immune']>$t||$ball['z']>1.6)continue;
                    if(hypot($p['x']-$ball['x'],$p['y']-$ball['y'])<0.65) {
                        $p['hp']--;$p['lastHit']=$t;$points=1+($p['hp']<=0?5:0);$r['score'][$ball['team']]+=$points;
                        $incoming=$this->direction($ball['sx']-$p['x'],$ball['sy']-$p['y']);$difference=abs($incoming-$p['direction']);$p['fallBack']=min($difference,8-$difference)>2;
                        $r['splashes'][]=['id'=>$ball['id'],'x'=>$p['x'],'y'=>$p['y'],'z'=>1,'at'=>$t];
                        if(isset($r['players'][$ball['owner']])) {$owner=&$r['players'][$ball['owner']];$owner['score']+=$points;$owner['hits']++;if($p['hp']<=0)$owner['knockdowns']++;unset($owner);}
                        if($p['hp']<=0) {$p['stun']=$t+5;$p['path']=[];$p['making']=0;} else $p['immune']=$t+0.2;
                        unset($r['balls'][$index]);break;
                    }
                }unset($p);
                if($f>=1&&isset($r['balls'][$index])){$r['splashes'][]=['id'=>$ball['id'],'x'=>$ball['x'],'y'=>$ball['y'],'z'=>0,'at'=>$t];unset($r['balls'][$index]);}
            }unset($ball);$r['balls']=array_values($r['balls']);
        }
        if($now>=$r['ends']) {$r['status']='ended';$r['balls']=[];}
    }
}
