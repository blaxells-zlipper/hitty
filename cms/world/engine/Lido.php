<?php
declare(strict_types=1);

/** Shared Lido adaptation. Paths, queue, input cadence, dive and ratings belong to the server. */
final class Lido {
    public const TICK=.1, WALK=.3;
    private string $file;
    public function __construct(string $directory){
        if(!is_dir($directory)&&!mkdir($directory,0700,true)&&!is_dir($directory))throw new RuntimeException('Lido no disponible.');
        $this->file=$directory.'/state.json';
    }
    public static function map(string $area):array{
        if(!in_array($area,['pool','diving'],true))throw new InvalidArgumentException('Zona no válida.');
        static $maps=[];return $maps[$area]??=json_decode(file_get_contents(__DIR__.'/../lido/'.$area.'.json'),true,512,JSON_THROW_ON_ERROR);
    }
    public static function height(string $area,int $x,int $y):?int{
        $c=self::map($area)['heights'][$y][$x]??'x';return ctype_digit($c)?(int)$c:null;
    }
    public static function walkable(string $area,int $x,int $y):bool{
        if($x<0||$y<0||self::height($area,$x,$y)===null)return false;
        foreach(self::map($area)['furniture'] as $item){
            if($item['x']===$x&&$item['y']===$y&&!in_array($item['sprite'],['poolEnter','poolExit','poolBooth','poolLift','queue_tile2'],true))return false;
        }
        return true;
    }
    public static function path(string $area,int $x,int $y,int $tx,int $ty,bool $swimsuit):array{
        if(!self::walkable($area,$tx,$ty))return [];
        if(!$swimsuit&&(self::height($area,$tx,$ty)??7)<7)return [];
        $queue=[[$x,$y]];$came=["$x,$y"=>null];$end="$tx,$ty";
        for($i=0;$i<count($queue)&&$i<2400;$i++){
            [$ax,$ay]=$queue[$i];if("$ax,$ay"===$end)break;
            foreach([[0,-1],[1,0],[0,1],[-1,0],[1,-1],[1,1],[-1,1],[-1,-1]] as [$dx,$dy]){
                $nx=$ax+$dx;$ny=$ay+$dy;$key="$nx,$ny";
                if(array_key_exists($key,$came)||!self::walkable($area,$nx,$ny))continue;
                $a=self::height($area,$ax,$ay);$b=self::height($area,$nx,$ny);
                if(!$swimsuit&&$b<7)continue;
                // Water and deck connect only through the preserved ladder cells.
                if(abs($a-$b)>1){$ladder=false;foreach(self::map($area)['furniture'] as $item)if(in_array($item['sprite'],['poolEnter','poolExit'],true)&&($item['x']===$ax&&$item['y']===$ay||$item['x']===$nx&&$item['y']===$ny))$ladder=true;if(!$ladder)continue;}
                if($dx&&$dy&&(!self::walkable($area,$ax+$dx,$ay)||!self::walkable($area,$ax,$ay+$dy)))continue;
                $came[$key]="$ax,$ay";$queue[]=[$nx,$ny];
            }
        }
        if(!array_key_exists($end,$came))return [];
        $result=[];for($key=$end;$key!=="$x,$y";$key=$came[$key])$result[]=array_map('intval',explode(',',$key));
        return array_reverse($result);
    }
    public function request(array $user,array $input,?float $time=null):array{
        $now=$time??microtime(true);$action=$input['action']??'state';$id=(string)(int)($user['id']??0);
        if((int)$id<1||!in_array($action,['state','join','leave','move','area','swimsuit','queue','cancel','key','rate','run'],true))throw new InvalidArgumentException('Acción no válida.');
        $lock=fopen($this->file.'.lock','c+b');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Lido ocupado.');
        try{
            $s=is_file($this->file)?json_decode(file_get_contents($this->file),true,512,JSON_THROW_ON_ERROR):['players'=>[],'queue'=>[],'dive'=>null,'lastDive'=>null,'chat'=>[],'tick'=>$now,'serial'=>0];
            foreach($s['players'] as $uid=>$p)if($now-$p['seen']>12)unset($s['players'][$uid]);
            $s['queue']=array_values(array_filter($s['queue'],fn($uid)=>isset($s['players'][$uid])));
            if($s['dive']&&!isset($s['players'][$s['dive']['user']]))$s['dive']=null;
            if($action==='state'&&isset($input['running'])&&is_bool($input['running'])&&($s['dive']['user']??null)===$id){
                $revision=max(0,(int)($input['revision']??0));
                if($revision>=($s['dive']['runRevision']??0)){$s['dive']['runRevision']=$revision;$s['dive']['runUntil']=$input['running']?$now+1.2:0;}
            }
            $this->advance($s,$now);
            if($action==='leave'){
                unset($s['players'][$id]);$s['queue']=array_values(array_diff($s['queue'],[$id]));if(($s['dive']['user']??null)===$id)$s['dive']=null;
            }else{
                if(!isset($s['players'][$id])){
                    if(count($s['players'])>=50)throw new InvalidArgumentException('La piscina está llena.');
                    $s['players'][$id]=['id'=>(int)$id,'name'=>mb_substr((string)$user['name'],0,25),'figure'=>(string)$user['figure'],'area'=>'diving','x'=>9,'y'=>21,'from'=>[9,21],'stepAt'=>$now,'path'=>[],'direction'=>2,'swimsuit'=>false,'suit'=>'#de3d35','seen'=>$now,'seq'=>0];
                }
                $p=&$s['players'][$id];$p['seen']=$now;$p['figure']=(string)$user['figure'];
                $seq=filter_var($input['seq']??0,FILTER_VALIDATE_INT);if($seq===false||$seq<0)throw new InvalidArgumentException('Secuencia no válida.');
                $fresh=$action==='state'||$action==='join'||$seq>$p['seq'];
                if($fresh&&!in_array($action,['state','join'],true)){
                    $p['seq']=$seq;$inDive=($s['dive']['user']??null)===$id;
                    if($action==='move'&&!$inDive){
                        $tx=filter_var($input['x']??null,FILTER_VALIDATE_INT);$ty=filter_var($input['y']??null,FILTER_VALIDATE_INT);
                        if($tx===false||$ty===false||$tx<0||$ty<0||$tx>48||$ty>48)throw new InvalidArgumentException('Casilla no válida.');
                        // Finish the current step before turning; receiving a click never rewinds it.
                        $next=$p['path'][0]??null;$start=$next??[$p['x'],$p['y']];
                        $rest=self::path($p['area'],$start[0],$start[1],$tx,$ty,$p['swimsuit']);
                        if($rest||$start===[$tx,$ty]){
                            $p['path']=$next?[$next,...$rest]:$rest;
                            if(!$next){$p['from']=[$p['x'],$p['y']];$p['stepAt']=$now;}
                        }
                        $s['queue']=array_values(array_diff($s['queue'],[$id]));$p['joinQueue']=false;
                    }elseif($action==='area'&&!$inDive){
                        $area=$input['area']??'';self::map($area);$p['area']=$area;[$p['x'],$p['y']]=self::map($area)['spawn'];$p['path']=[];$p['from']=[$p['x'],$p['y']];$s['queue']=array_values(array_diff($s['queue'],[$id]));$p['joinQueue']=false;
                    }elseif($action==='swimsuit'&&!$inDive){
                        if(self::height($p['area'],$p['x'],$p['y'])<7&&!empty($input['remove']))throw new InvalidArgumentException('Sal del agua para cambiarte.');
                        $suit=$input['suit']??'#de3d35';if(!in_array($suit,['#de3d35','#48a9df','#e8cd36','#5cab49','#9c5ec4'],true))throw new InvalidArgumentException('Bañador no válido.');
                        $p['swimsuit']=empty($input['remove']);$p['suit']=$suit;
                        unset($p['suitPrompt']);
                        if($p['swimsuit']&&$p['area']==='diving'&&[$p['x'],$p['y']] === [26,4])$this->arrive($s,$p,$id,$now);
                    }elseif($action==='queue'&&!$inDive){
                        if(!$p['swimsuit']||$p['area']!=='diving')throw new InvalidArgumentException('Ponte un bañador antes de entrar al trampolín.');
                        if(count($s['queue'])>=10)throw new InvalidArgumentException('La cola del trampolín está llena.');
                        if(!in_array($id,$s['queue'],true)){
                            $p['path']=self::path('diving',$p['x'],$p['y'],21,9,true);$p['from']=[$p['x'],$p['y']];$p['stepAt']=$now;$p['joinQueue']=true;
                            if(!$p['path']&&[$p['x'],$p['y']]!==[21,9])throw new InvalidArgumentException('Acércate a la cola del trampolín desde la terraza.');
                        }
                    }elseif($action==='cancel'){
                        $p['path']=[];$p['joinQueue']=false;$s['queue']=array_values(array_diff($s['queue'],[$id]));
                        if($inDive){$s['dive']=null;$p['x']=20;$p['y']=7;$p['from']=[20,7];}
                    }elseif($action==='run'&&$inDive){
                        if(!is_bool($input['pressed']??null))throw new InvalidArgumentException('Control no válido.');
                        $revision=max(0,(int)($input['revision']??0));
                        if($revision>=($s['dive']['runRevision']??0)){$s['dive']['runRevision']=$revision;$s['dive']['runUntil']=$input['pressed']?$now+1.2:0;}
                    }elseif($action==='key'&&$inDive){
                        $key=strtolower((string)($input['key']??''));if(!in_array($key,['a','d','w','e','s','z','x','space'],true))throw new InvalidArgumentException('Tecla no válida.');
                        $d=&$s['dive'];
                        if($now-($d['keyAt']??0)>=.075||$key!==($d['controlKey']??'')){$d['keyAt']=$now;$d['controlKey']=$key;
                            if($d['phase']==='run'){
                                if(in_array($key,['a','d'],true)){$d['runUntil']=$now+.25;$d['lastKey']=$key;}
                                if($key==='space'){$d['phase']='air';$d['velocity']=5+max(0,(523-$d['x'])/22)*$d['speed'];$d['action']='jmp';$d['phaseAt']=$now;}
                            }elseif($d['phase']==='air'&&$key!=='space'){
                                if($key==='s'&&$now-($d['flipAt']??0)>.5){$d['up']=!$d['up'];$d['flipAt']=$now;}
                                $d['action']='j'.($d['up']?'u':'d').$key;$d['poseAt']=$now;$d['poses'][$key]=true;
                            }
                        }unset($d);
                    }elseif($action==='rate'){
                        $vote=filter_var($input['value']??null,FILTER_VALIDATE_INT);$d=&$s['lastDive'];
                        if(!$d||($input['diveId']??null)!==$d['id']||$d['user']===$id||$now>$d['until']||$vote===false||$vote<1||$vote>10||$p['area']!=='diving')throw new InvalidArgumentException('Votación no disponible.');
                        $d['votes'][$id]=$vote;unset($d);

                    }
                }unset($p);
            }
            $this->startNext($s,$now);
            file_put_contents($this->file,json_encode($s,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX);
            $players=array_values(array_map(static function($p){unset($p['seen'],$p['chatAt']);return $p;},$s['players']));
            return ['now'=>$now,'me'=>(int)$id,'players'=>$players,'queue'=>array_map('intval',$s['queue']),'dive'=>$s['dive'],'lastDive'=>$s['lastDive'],'tick'=>$s['tick'],'chat'=>array_values(array_filter($s['chat'],fn($c)=>$now-$c['at']<20))];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    private function arrive(array &$s,array &$p,string $id,float $at):bool{
        $area=$p['area'];
        $other=$area==='diving'&&$p['x']-$p['y']<=-13&&self::height($area,$p['x'],$p['y'])>=7?'pool':
            ($area==='pool'&&$p['x']===25&&in_array($p['y'],[9,10],true)?'diving':null);
        if($other){
            $p['area']=$other;[$p['x'],$p['y']]=$other==='pool'?[24,9]:[9,21];$p['direction']=$other==='pool'?6:2;$p['from']=[$p['x'],$p['y']];$p['path']=[];$p['stepAt']=$at;$p['joinQueue']=false;
            $s['queue']=array_values(array_diff($s['queue'],[$id]));return true;
        }
        foreach(self::map($area)['furniture'] as $f){
            if($f['x']!==$p['x']||$f['y']!==$p['y'])continue;
            if($f['sprite']==='poolBooth'&&!$p['path']){$p['suitPrompt']=++$s['serial'];return true;}
            if($area!=='diving'||$f['sprite']!=='poolLift')continue;
            if(!$p['swimsuit']){$p['path']=[];$p['joinQueue']=false;$p['suitPrompt']=++$s['serial'];return true;}
            if(!in_array($id,$s['queue'],true)&&count($s['queue'])<10){$s['queue'][]=$id;$p['path']=[];$p['joinQueue']=false;return true;}
        }
        return false;
    }
    public static function landing(float $sx,float $sy):array{
        $room=self::map('diving');$g=$room['geometry'];$best=null;$distance=INF;
        foreach($room['heights'] as $y=>$row)for($x=0;$x<strlen($row);$x++){
            $z=self::height('diving',$x,$y);if($z===null||$z>=7||!self::walkable('diving',$x,$y))continue;
            $px=$g['offsetx']+16+($x-$y)*16;$py=$g['offsety']-2+($x+$y)*8-$z*8;
            $d=abs(($sx-$px)/16)+abs(($sy-$py)/8);if($d<$distance){$distance=$d;$best=[$x,$y];}
        }
        return $best??[23,19];
    }
    private function advance(array &$s,float $now):void{
        foreach($s['players'] as $id=>&$p){
            while($p['path']&&$now-$p['stepAt']>=self::WALK){
                $p['from']=[$p['x'],$p['y']];[$p['x'],$p['y']]=array_shift($p['path']);$p['stepAt']+=self::WALK;
                $dx=$p['x']-$p['from'][0];$dy=$p['y']-$p['from'][1];$p['direction']=$dx>0?($dy<0?1:($dy>0?3:2)):($dx<0?($dy<0?7:($dy>0?5:6)):($dy>0?4:0));
                if($this->arrive($s,$p,(string)$id,$p['stepAt']))break;
            }
            if(!$p['path']&&!empty($p['joinQueue'])){$p['joinQueue']=false;if(!in_array((string)$id,$s['queue'],true))$s['queue'][]=(string)$id;}
        }unset($p);
        $steps=min(1200,(int)floor(($now-$s['tick'])/self::TICK+1e-5));
        for($i=0;$i<$steps;$i++){
            $s['tick']+=self::TICK;$at=$s['tick'];if(!$s['dive'])continue;$d=&$s['dive'];
            if($d['phase']==='lift'&&$at-$d['phaseAt']>=1.5){$d['phase']='run';$d['phaseAt']=$at;}
            elseif($d['phase']==='run'){
                $held=$at<=($d['runUntil']??0);$d['speed']=$held?min(3.2,$d['speed']+.5):max(0,$d['speed']-.5);
                $v=$d['speed'];$d['x']-=2*$v;$d['y']+=$v;$d['action']=$v>.01?'run':'std';
                if($d['x']<=396){$d['phase']='air';$d['velocity']=1;$d['phaseAt']=$at;$d['action']='jmp';}
                if($at-$d['phaseAt']>15){$d['phase']='air';$d['x']=393;$d['y']=175;$d['velocity']=1;$d['action']='jmp';}
            }elseif($d['phase']==='air'){
                $v=$d['speed'];$d['x']-=2*$v;$d['y']+=$v-$d['velocity'];$d['velocity']=max(-12,$d['velocity']-1.5);$d['speed']=max(0,$d['speed']-.08);
                if($d['view']==='tower'&&$d['x']>393&&$d['y']>=99+(545-$d['x'])/2){$d['y']=99+(545-$d['x'])/2;$d['phase']='run';$d['action']='std';$d['velocity']=0;}
                if($d['view']==='tower'&&$d['y']>511){$d['view']='diving';$d['y']=-20;}
                if($d['view']==='diving'&&$d['y']>=310+(429-$d['x'])/2){
                    $d['y']=310+(429-$d['x'])/2;$d['phase']='splash';$d['phaseAt']=$at;
                    if(isset($s['players'][$d['user']])){$p=&$s['players'][$d['user']];[$p['x'],$p['y']]=self::landing($d['x'],$d['y']+26);$p['from']=[$p['x'],$p['y']];$p['path']=[];$p['direction']=4;$p['stepAt']=$at;unset($p);}
                    $s['lastDive']=['id'=>$d['id'],'user'=>$d['user'],'name'=>$s['players'][$d['user']]['name'],'poses'=>count($d['poses']),'votes'=>[],'until'=>$at+12];
                }
            }elseif($d['phase']==='splash'&&$at-$d['phaseAt']>1.5){
                // Keep the swimmer at the impact point; never route through a ladder after a dive.
                $s['dive']=null;
            }unset($d);
        }
        if($steps>=1200)$s['tick']=$now;
    }
    private function startNext(array &$s,float $now):void{
        if(!$s['queue'])return;
        $spots=[[26,4],[26,5],[26,6],[26,7],[25,7],[24,7],[23,7],[22,7],[21,7],[21,8],[21,9]];
        foreach($s['queue'] as $i=>$uid){
            if(!isset($s['players'][$uid]))continue;$p=&$s['players'][$uid];[$x,$y]=$spots[min(10,$i+($s['dive']?1:0))];
            if(!$p['path']&&[$p['x'],$p['y']]!==[$x,$y]){$p['path']=self::path('diving',$p['x'],$p['y'],$x,$y,true);$p['stepAt']=$now;}
            unset($p);
        }
        if($s['dive'])return;
        $id=(string)$s['queue'][0];if(!isset($s['players'][$id])||[$s['players'][$id]['x'],$s['players'][$id]['y']]!==[26,4])return;
        array_shift($s['queue']);
        $s['players'][$id]['path']=[];
        $s['dive']=['id'=>++$s['serial'],'user'=>$id,'phase'=>'lift','phaseAt'=>$now,'view'=>'tower','x'=>545.0,'y'=>99.0,'speed'=>0.0,'velocity'=>0.0,'up'=>true,'action'=>'std','poses'=>[],'lastKey'=>'','poseAt'=>$now,'keyAt'=>0,'runUntil'=>0,'runRevision'=>0];
    }
}
