<?php
declare(strict_types=1);

/** Planned finite geography, global paths, then deterministic ecological scenes. */
require_once __DIR__.'/WorldGeometry.php';
require_once __DIR__.'/WorldPlaza.php';
require_once __DIR__.'/WorldLandmarks.php';
final class ProceduralWorld {
    public array $rules;
    private array $base=[],$walk=[],$scenes=[],$reserved=[];
    private ?string $layoutKey=null;
    private ?array $plazaPlan=null;
    private ?self $legacyEngine=null;
    private array $sites=[],$sitePieces=[];
    public function __construct(array $definitions,?array $rules=null){
        $this->rules=$rules??json_decode(file_get_contents(__DIR__.'/rules.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($definitions as $d)$this->base[$d['item_name']]=$d;
        if(isset($this->rules['legacy'])){
            $old=json_decode(file_get_contents(__DIR__.'/'.$this->rules['legacy']['rules']),true,512,JSON_THROW_ON_ERROR);$old['seed']=$this->rules['seed'];
            $this->legacyEngine=new self($definitions,$old);
        }
        foreach($this->rules['terrain'] as $name){
            $d=$this->base[$name]??throw new RuntimeException("Falta piso $name");
            if($d['type']!=='s'||$d['allow_walk']!=='1'||(float)$d['stack_height']>.01||(int)$d['width']!==2||(int)$d['length']!==2)throw new RuntimeException("Piso incompatible: $name");
        }
    }
    public function random(int $x,int $y,int $salt):int{return crc32($this->rules['seed'].":$x:$y:$salt")&0x7fffffff;}
    public function biome(int $x,int $y):string{return WorldGeometry::biome($x,$y,$this->rules);}
    public static function biomeAt(int $x,int $y):string{return WorldGeometry::biome($x,$y);}
    public function width():int{return WorldGeometry::width($this->rules);}
    public function height():int{return WorldGeometry::height($this->rules);}
    private function portalPoints():array{return array_map(fn($p)=>[$p['x'],$p['y']],WorldGeometry::portals($this->rules));}
    public function plan(array $plots=[]):array{$this->layout($plots);return ['version'=>$this->rules['version'],'width'=>$this->width(),'height'=>$this->height(),'chunkSize'=>$this->rules['chunkSize'],'seed'=>$this->rules['seed'],'paths'=>array_values(array_map(fn($p)=>array_map('intval',explode(',',$p)),array_filter(array_keys($this->walk),fn($p)=>array_reduce(explode(',',$p),fn($ok,$n)=>$ok&&((int)$n%2===0),true)))),'scenes'=>array_values($this->scenes),'regions'=>$this->rules['biomes'],'regionBounds'=>$this->rules['regions']??[],'legacy'=>$this->rules['legacy']??null,'landmarks'=>$this->sites,'plaza'=>WorldGeometry::center($this->rules)];}
    private function primaryRoad(int $x,int $y):bool{
        $p=$this->rules['plaza'];$c=$p['center'];$cy=$p['centerY']??$c;$w=$p['roadHalfWidth'];$r=$p['radius'];
        return ($x>=$c-$w&&$x<$c+$w)||($y>=$cy-$w&&$y<$cy+$w)||($x>=$c-$r&&$x<$c+$r&&$y>=$cy-$r&&$y<$cy+$r);
    }
    public function road(int $x,int $y):bool{
        if($this->legacyEngine&&$x<$this->rules['legacy']['width']&&$y<$this->rules['legacy']['height'])return $this->legacyEngine->road($x,$y);
        return $this->primaryRoad($x,$y)||isset($this->walk["$x,$y"]);
    }
    public function paths(array $plots=[]):array{$this->layout($plots);return array_keys($this->walk);}
    /** Smooth value field: nearby trees share density instead of independent white noise. */
    private function field(int $x,int $y,int $salt,int $scale=12):float{
        $gx=intdiv($x,$scale);$gy=intdiv($y,$scale);$u=($x%$scale)/$scale;$v=($y%$scale)/$scale;
        $u=$u*$u*(3-2*$u);$v=$v*$v*(3-2*$v);$n=fn($a,$b)=>($this->random($a,$b,$salt)%10000)/10000;
        return (1-$v)*((1-$u)*$n($gx,$gy)+$u*$n($gx+1,$gy))+$v*((1-$u)*$n($gx,$gy+1)+$u*$n($gx+1,$gy+1));
    }
    public static function footprint(array $plots,int $margin=0):array{
        $out=[];foreach($plots as $p)for($y=(int)$p['y']-$margin;$y<(int)$p['y']+(int)($p['length']??5)+$margin;$y++)for($x=(int)$p['x']-$margin;$x<(int)$p['x']+(int)($p['width']??5)+$margin;$x++)$out["$x,$y"]=true;return $out;
    }
    private function markPath(int $x,int $y):void{
        $x=intdiv($x,2)*2;$y=intdiv($y,2)*2;
        for($yy=$y;$yy<$y+2;$yy++)for($xx=$x;$xx<$x+2;$xx++)if($xx>=0&&$yy>=0&&$xx<$this->width()&&$yy<$this->height())$this->walk["$xx,$yy"]=true;
    }
    private function pathCellFree(int $x,int $y,array $blocked):bool{
        if($x<0||$y<0||$x>=$this->width()||$y>=$this->height())return false;
        for($yy=$y;$yy<$y+2;$yy++)for($xx=$x;$xx<$x+2;$xx++)if(isset($blocked["$xx,$yy"]))return false;return true;
    }
    private function freeAnchor(array $point,array $blocked):array{
        [$x,$y]=$point;for($r=0;$r<=16;$r+=2)for($dy=-$r;$dy<=$r;$dy+=2)for($dx=-$r;$dx<=$r;$dx+=2)if(abs($dx)+abs($dy)===$r&&$this->pathCellFree($x+$dx,$y+$dy,$blocked))return [$x+$dx,$y+$dy];
        throw new RuntimeException('No hay espacio para el acceso del sendero');
    }
    /** A* is only needed where a new planned trail encounters protected furniture. */
    private function detour(array $start,array $target,array $blocked):array{
        $key=fn($p)=>$p[0].','.$p[1];$first=$key($start);$last=$key($target);$queue=new SplPriorityQueue();$queue->setExtractFlags(SplPriorityQueue::EXTR_DATA);$queue->insert($start,0);$cost=[$first=>0];$parent=[$first=>null];
        while(!$queue->isEmpty()){$point=$queue->extract();[$x,$y]=$point;$k=$key($point);if($k===$last){$path=[];for($p=$last;$p!==null;$p=$parent[$p])$path[]=array_map('intval',explode(',',$p));return array_reverse($path);}
            foreach([[2,0],[0,2],[-2,0],[0,-2]] as [$dx,$dy]){$nx=$x+$dx;$ny=$y+$dy;$nk="$nx,$ny";if(!$this->pathCellFree($nx,$ny,$blocked))continue;$g=$cost[$k]+2;if(isset($cost[$nk])&&$cost[$nk]<=$g)continue;$cost[$nk]=$g;$parent[$nk]=$k;$queue->insert([$nx,$ny],-($g+abs($nx-$target[0])+abs($ny-$target[1])));}
        }
        throw new RuntimeException('Una parcela impide conectar el sendero');
    }
    /** Plan the whole finite continent once, so borders never depend on chunk order. */
    private function layout(array $plots):void{
        $key=hash('sha256','expansion-layout-v3'.hash_file('sha256',__DIR__.'/WorldLandmarks.php').serialize([$plots,$this->rules]));if($key===$this->layoutKey)return;
        $this->sites=WorldLandmarks::active($this->rules,$plots);$this->sitePieces=WorldLandmarks::plan($this->base,$this->sites);
        $cache=dirname(__DIR__,4).'/.local-hotel/cache';if(!is_dir($cache))mkdir($cache,0777,true);$file=$cache.'/world-layout-'.$key.'.bin';
        if(is_file($file)){$data=unserialize(file_get_contents($file),['allowed_classes'=>false]);if(is_array($data)&&count($data)===3){[$this->walk,$this->scenes,$this->reserved]=$data;$this->layoutKey=$key;return;}}
        $this->buildLayout($plots,$key);
        $temp=$file.'.'.getmypid().'.tmp';file_put_contents($temp,serialize([$this->walk,$this->scenes,$this->reserved]),LOCK_EX);rename($temp,$file);
    }
    private function buildLayout(array $plots,string $key):void{
        $this->layoutKey=$key;$this->plazaPlan=null;$this->walk=[];$this->scenes=[];$this->reserved=[];$width=$this->width();$height=$this->height();$cs=$this->rules['chunkSize'];
        $oldW=$this->rules['legacy']['width']??0;$oldH=$this->rules['legacy']['height']??0;
        if($this->legacyEngine){$this->legacyEngine->layout($plots);$this->walk=$this->legacyEngine->walk;$this->scenes=$this->legacyEngine->scenes;$this->reserved=$this->legacyEngine->reserved;}
        for($y=0;$y<$height;$y+=2)for($x=0;$x<$width;$x+=2)if(($x>=$oldW||$y>=$oldH)&&$this->primaryRoad($x,$y))$this->markPath($x,$y);
        $protected=self::footprint($plots,1);
        foreach($this->rules['paths'] as $route){$points=array_map(fn($p)=>$this->freeAnchor($p,$protected),$route['points']);for($i=1;$i<count($points);$i++){
            [$x,$y]=$points[$i-1];[$tx,$ty]=$points[$i];
            $line=[[$x,$y]];$clear=$x===$tx||$y===$ty;
            while($x!==$tx||$y!==$ty){if($x!==$tx)$x+=($tx<=>$x)*2;else $y+=($ty<=>$y)*2;$line[]=[$x,$y];if(!$this->pathCellFree($x,$y,$protected))$clear=false;}
            if(!$clear)$line=$this->detour($points[$i-1],$points[$i],$protected);
            foreach($line as [$x,$y])$this->markPath($x,$y);
        }}
        foreach($this->portalPoints() as [$x,$y])for($yy=$y-3;$yy<=$y+3;$yy++)for($xx=$x-3;$xx<=$x+3;$xx++)$protected["$xx,$yy"]=true;
        foreach($this->sites as $s)for($y=$s['y']-2;$y<$s['y']+$s['height']+2;$y++)for($x=$s['x']-2;$x<$s['x']+$s['width']+2;$x++)$protected["$x,$y"]=true;
        // A small composed scene creates an intentional clearing per chunk.
        for($cy=0;$cy<$height/$cs;$cy++)for($cx=0;$cx<$width/$cs;$cx++){
            if($cx*$cs<$oldW&&$cy*$cs<$oldH)continue;
            $seed=$this->random($cx,$cy,201);$centers=[[12,12],[22,10],[10,22],[22,22]];
            for($attempt=0;$attempt<count($centers);$attempt++){
                [$dx,$dy]=$centers[($seed+$attempt)%count($centers)];$x=$cx*$cs+$dx;$y=$cy*$cs+$dy;$biome=$this->biome($x,$y);$b=$this->rules['biomes'][$biome];$ok=true;
                for($yy=$y-4;$yy<$y+4;$yy++)for($xx=$x-4;$xx<$x+4;$xx++)if(isset($protected["$xx,$yy"])||$this->road($xx,$yy)||$this->biome($xx,$yy)!==$biome)$ok=false;
                if(!$ok)continue;
                $type=$seed%100<$b['buildingChance']?'settlement':match($b['feature']){
                    'woodland'=>['grove','pond','camp'][$seed%3],'meadow'=>['grove','camp','pond'][$seed%3],
                    'garden'=>'garden','ruins'=>'ruins','oasis'=>$seed%3===0?'oasis':($seed%3===1?'camp':'rocks'),'mountain'=>$seed%3===0?'camp':'rocks'
                };
                $this->scenes["$cx,$cy"]=['x'=>$x,'y'=>$y,'biome'=>$biome,'type'=>$type,'seed'=>$seed];
                for($yy=$y-4;$yy<$y+4;$yy++)for($xx=$x-4;$xx<$x+4;$xx++)$this->reserved["$xx,$yy"]=true;
                break;
            }
        }
        // Multi-target BFS finds a connected access while avoiding player plots and other scenes.
        $blocked=$protected+$this->reserved;
        foreach($this->scenes as $scene){if($scene['x']<$oldW&&$scene['y']<$oldH)continue;$x=$scene['x'];$y=$scene['y']+4;$start="$x,$y";$queue=[[$x,$y]];$parent=[$start=>null];$target=null;
            for($head=0;$head<count($queue)&&$head<25600;$head++){
                [$xx,$yy]=$queue[$head];$k="$xx,$yy";if($this->road($xx,$yy)){$target=$k;break;}
                $directions=$scene['seed']%2?[[0,2],[2,0],[0,-2],[-2,0]]:[[2,0],[0,2],[-2,0],[0,-2]];
                foreach($directions as [$dx,$dy]){$nx=$xx+$dx;$ny=$yy+$dy;$nk="$nx,$ny";if($nx<0||$ny<0||$nx>=$width||$ny>=$height||array_key_exists($nk,$parent))continue;
                    $free=true;for($py=$ny;$py<$ny+2;$py++)for($px=$nx;$px<$nx+2;$px++)if(isset($blocked["$px,$py"])&&!$this->road($px,$py))$free=false;
                    if(!$free)continue;$parent[$nk]=$k;$queue[]=[$nx,$ny];
                }
            }
            if($target===null){unset($this->scenes[intdiv($scene['x'],$cs).','.intdiv($scene['y'],$cs)]);continue;}
            for($k=$target;$k!==null;$k=$parent[$k]){[$xx,$yy]=array_map('intval',explode(',',$k));$this->markPath($xx,$yy);}
        }
    }
    public function chunk(int $cx,int $cy,array $plots=[]):array{
        $width=$this->width();$height=$this->height();$cs=$this->rules['chunkSize'];if($cx<0||$cy<0||($cx+1)*$cs>$width||($cy+1)*$cs>$height)throw new InvalidArgumentException('Chunk fuera del mundo');
        if($this->legacyEngine&&($cx+1)*$cs<=$this->rules['legacy']['width']&&($cy+1)*$cs<=$this->rules['legacy']['height'])return $this->legacyEngine->chunk($cx,$cy,$plots);
        $this->layout($plots);$x0=$cx*$cs;$y0=$cy*$cs;$items=[];$used=self::footprint($plots,1);$trees=[];$decorCount=0;$biome=$this->biome($x0+16,$y0+16);$budget=$this->rules['biomes'][$biome]['maxDecor'];
        $scene=$this->scenes["$cx,$cy"]??null;
        foreach($this->portalPoints() as [$px,$py])for($yy=$py-2;$yy<=$py+2;$yy++)for($xx=$px-2;$xx<=$px+2;$xx++)$used["$xx,$yy"]=true;
        $place=function(string $name,int $x,int $y,string $category,int $gap=1,bool $inScene=false)use(&$used,&$items,&$decorCount,&$trees,$budget,$x0,$y0,$cs):bool{
            $d=$this->base[$name]??null;if(!$d||$decorCount>=$budget)return false;$w=(int)$d['width'];$l=(int)$d['length'];
            if($x<$x0+1||$y<$y0+1||$x+$w>$x0+$cs-1||$y+$l>$y0+$cs-1)return false;$b=$this->biome($x,$y);
            for($yy=$y-$gap;$yy<$y+$l+$gap;$yy++)for($xx=$x-$gap;$xx<$x+$w+$gap;$xx++)if(WorldLandmarks::at($xx,$yy,$this->sites))return false;
            for($yy=$y-$gap;$yy<$y+$l+$gap;$yy++)for($xx=$x-$gap;$xx<$x+$w+$gap;$xx++)if(isset($used["$xx,$yy"])||$this->road($xx,$yy)||$this->biome($xx,$yy)!==$b||(!$inScene&&isset($this->reserved["$xx,$yy"])))return false;
            for($yy=$y;$yy<$y+$l;$yy++)for($xx=$x;$xx<$x+$w;$xx++)$used["$xx,$yy"]=true;
            $items[]=$this->piece($name,$x,$y,'decor',$category);$decorCount++;if($category==='trees')$trees[]=[$x,$y];return true;
        };
        $pick=function(array $b,string $k,int $x,int $y,int $salt=2):?string{$pool=$b[$k]??[];return $pool?$pool[$this->random($x,$y,$salt)%count($pool)]:null;};
        // Compose a clearing: architecture/water first; props have a reason and a context.
        if($scene){$x=$scene['x'];$y=$scene['y'];$b=$this->rules['biomes'][$scene['biome']];$type=$scene['type'];
            $category=match($type){'settlement'=>'buildings','pond','oasis'=>'water','camp'=>'camp','ruins','garden','grove'=>'landmarks',default=>'rocks'};
            $name=$type==='camp'&&in_array('tent_beige',$b['camp'],true)?'tent_beige':$pick($b,$category,$x,$y,83);
            if($name){$d=$this->base[$name];$place($name,$x-intdiv((int)$d['width'],2),$y-intdiv((int)$d['length'],2),$category,$category==='landmarks'?3:1,true);}
            $props=match($type){'settlement'=>'settlement','camp'=>'camp','pond','oasis'=>'waterside','ruins'=>'details','garden'=>'plants',default=>'details'};
            $scenePool=$b[$props];if($type==='camp')$scenePool=array_values(array_filter($scenePool,fn($n)=>!str_contains($n,'tent')));
            $anchors=$type==='oasis'?[[-3,-3],[3,-3]]:[[-3,-3],[2,-3],[-3,2],[2,2]];
            foreach(array_slice($anchors,0,min(count($anchors),count($scenePool))) as $slot=>[$dx,$dy]){
                $name=$scenePool?$scenePool[($scene['seed']+$slot)%count($scenePool)]:null;
                if($name)$place($name,$x+$dx,$y+$dy,$props,0,true);
            }
            if(in_array($type,['pond','oasis']))foreach([[-3,0],[3,0],[0,-3]] as [$dx,$dy])if($name=$pick($b,'rocks',$x+$dx,$y+$dy,85))$place($name,$x+$dx,$y+$dy,'rocks',0,true);
        }
        // Global-coordinate strata avoid a repeated local grid at chunk seams.
        for($gy=intdiv($y0,3)*3;$gy<$y0+$cs;$gy+=3)for($gx=intdiv($x0,3)*3;$gx<$x0+$cs;$gx+=3){
            $r=$this->random($gx,$gy,11);$x=$gx+($r>>5)%2;$y=$gy+($r>>7)%2;if($x<$x0||$y<$y0||$x>=$x0+$cs||$y>=$y0+$cs)continue;$b=$this->rules['biomes'][$this->biome($x,$y)];
            $field=$this->field($x,$y,31);$chance=$b['treeChance']*($field<.26?.32:($field>.58?1.18:.82));
            if($b['treeGrid']>3&&(int)($gx/3+$gy/3)%2===0)$chance*=.35;
            if($r%100>=$chance)continue;if($name=$pick($b,'trees',$x,$y,12))$place($name,$x,$y,'trees',1);
        }
        // Understory and forest litter attach to actual tree groups, not arbitrary floor cells.
        foreach($trees as [$x,$y]){
            $b=$this->rules['biomes'][$this->biome($x,$y)];if($this->random($x,$y,14)%100>=$b['secondaryChance'])continue;
            $kind=$this->random($x,$y,15)%100<58?'plants':'details';
            foreach([[2,1],[-2,1],[1,2],[-1,-2]] as [$dx,$dy])if(($name=$pick($b,$kind,$x+$dx,$y+$dy,16))&&$place($name,$x+$dx,$y+$dy,$kind,0))break;
        }
        // Ground cover and outcrops form a few local clusters, never raised grass mats.
        for($slot=0;$slot<4;$slot++){
            $x=$x0+5+$this->random($cx,$cy,60+$slot)%20;$y=$y0+5+$this->random($cx,$cy,70+$slot)%20;$b=$this->rules['biomes'][$this->biome($x,$y)];
            $kind=in_array($this->biome($x,$y),['snow','ruins'])?'rocks':($slot%2?'plants':'rocks');
            foreach([[0,0],[2,1],[-2,2]] as [$dx,$dy])if($name=$pick($b,$kind,$x+$dx,$y+$dy,75))$place($name,$x+$dx,$y+$dy,$kind,0);
            if($kind==='rocks'&&$this->biome($x,$y)==='desert')if($name=$pick($b,'details',$x,$y,76))$place($name,$x+1,$y-2,'details',0);
        }
        // One occasional woodland animal near cover; live wildlife is seeded separately.
        if($trees&&$this->random($cx,$cy,91)%3===0){[$x,$y]=$trees[$this->random($cx,$cy,92)%count($trees)];$b=$this->rules['biomes'][$this->biome($x,$y)];if($name=$pick($b,'animals',$x,$y,93))$place($name,$x+2,$y-1,'animals',0);}
        // Roadside furnishings are intentionally adjacent to the route, never on it.
        if($scene&&$this->random($cx,$cy,94)%2===0){$x=$scene['x']-3;$y=$scene['y']+5;$b=$this->rules['biomes'][$this->biome($x,$y)];if($name=$pick($b,'roadside',$x,$y,95))$place($name,$x,$y,'roadside',0);}
        // A single complete native floor per 2x2 block. Dirt is a path, never a loose overlay.
        $terrain=[];$walkTiles=[];
        for($y=$y0;$y<$y0+$cs;$y+=2)for($x=$x0;$x<$x0+$cs;$x+=2){$b=$this->rules['biomes'][$this->biome($x,$y)];$path=$this->road($x,$y);$material=$path?$b['trail']:$b['ground'];
            $pc=$this->rules['plaza'];$px=$pc['center'];$py=$pc['centerY']??$px;$pr=$pc['radius'];
            if($x>=$px-$pr&&$x<$px+$pr&&$y>=$py-$pr&&$y<$py+$pr){
                $material=WorldPlaza::garden($x-$px,$y-$py)?'grass':'stone';
            }
            if($site=WorldLandmarks::at($x,$y,$this->sites))$material=$path?'stone':$site['ground'];
            $terrain[]=$this->piece($this->rules['terrain'][$material],$x,$y,'terrain',$material);
            if($path)for($yy=$y;$yy<$y+2;$yy++)for($xx=$x;$xx<$x+2;$xx++)if(!isset($used["$xx,$yy"]))$walkTiles[]=[$xx,$yy];
        }
        // Assemble across chunk boundaries using global anchors and native z.
        $this->plazaPlan??=WorldPlaza::plan($this->base,$this->rules,$plots);
        foreach($this->plazaPlan as $p){
            if($p['x']<$x0||$p['x']>=$x0+$cs||$p['y']<$y0||$p['y']>=$y0+$cs)continue;
            $items[]=$p;
            for($yy=$p['y'];$yy<$p['y']+$p['length'];$yy++)for($xx=$p['x'];$xx<$p['x']+$p['width'];$xx++)$used["$xx,$yy"]=true;
        }
        foreach($this->sitePieces as $p){
            if($p['x']+$p['width']<=$x0||$p['x']>=$x0+$cs||$p['y']+$p['length']<=$y0||$p['y']>=$y0+$cs)continue;
            if($p['x']>=$x0&&$p['y']>=$y0)$items[]=$p;
            for($yy=$p['y'];$yy<$p['y']+$p['length'];$yy++)for($xx=$p['x'];$xx<$p['x']+$p['width'];$xx++)$used["$xx,$yy"]=true;
        }
        $walkTiles=array_values(array_filter($walkTiles,fn($p)=>!isset($used[$p[0].','.$p[1]])));
        return ['cx'=>$cx,'cy'=>$cy,'biome'=>$biome,'items'=>array_merge($terrain,$items),'coveredTiles'=>$cs*$cs,'scene'=>$scene,'walkTiles'=>$walkTiles];
    }
    private function piece(string $name,int $x,int $y,string $layer,string $category):array{
        $d=$this->base[$name];return ['baseId'=>(int)$d['id'],'classname'=>$name,'x'=>$x,'y'=>$y,'width'=>(int)$d['width'],'length'=>(int)$d['length'],'layer'=>$layer,'category'=>$category];
    }
}
