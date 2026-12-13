<?php
declare(strict_types=1);

/** Deterministic camps, bounded wandering and rotating melee/flank positions. */
final class WorldEnemyPacks {
    public const CELL=64, WANDER=2, LEASH=28;
    public static function camp(int $cx,int $cy,callable $free):?array {
        $hash=hash('sha256',WorldGeometry::rules()['seed'].":camp:$cx:$cy");
        $baseX=$cx*32+32+hexdec(substr($hash,0,2))%9-4;
        $baseY=$cy*32+32+hexdec(substr($hash,2,2))%9-4;
        $count=3+hexdec(substr($hash,4,2))%2;$turn=hexdec(substr($hash,6,2))%4;
        foreach([[0,0],[4,0],[-4,0],[0,4],[0,-4],[4,4],[-4,4],[4,-4],[-4,-4]] as [$ox,$oy]){
            $homes=[];
            foreach([[-5,-2],[4,-5],[5,4],[-4,5]] as [$dx,$dy]){
                for($i=0;$i<$turn;$i++)[$dx,$dy]=[-$dy,$dx];
                $x=$baseX+$ox+$dx;$y=$baseY+$oy+$dy;
                if($x<3||$y<3||$x>=WorldGeometry::width()-3||$y>=WorldGeometry::height()-3||WorldGeometry::safePlaza($x,$y)||!$free($x,$y)){continue 2;}
                $homes[]=[$x,$y];
            }
            return ['x'=>$baseX+$ox,'y'=>$baseY+$oy,'count'=>$count,'homes'=>$homes];
        }
        return null;
    }
    public static function key(array $e):?string {return $e['home_x']===null?null:$e['cx'].':'.$e['cy'];}
    public static function homeDistance(array $e,int $x,int $y):int {return max(abs($x-(int)$e['home_x']),abs($y-(int)$e['home_y']));}
    /** Two opposite melee positions; the others hold a wider ring and take turns. */
    public static function formation(array $group,array $player,float $now,array &$claimed):array {
        usort($group,fn($a,$b)=>$a['pack_slot']<=>$b['pack_slot']);$n=count($group);$rotation=(int)floor($now/3)%max(1,$n);$goals=[];
        $inner=[[1,0],[1,1],[0,1],[-1,1],[-1,0],[-1,-1],[0,-1],[1,-1]];
        $outer=array_map(fn($p)=>[$p[0]*3,$p[1]*3],$inner);
        foreach($group as $i=>$e){
            $rank=($i-$rotation+$n)%$n;$ring=$rank<2?$inner:$outer;$start=(($rank<2?$rank*4:($rank-2)*4+2)+(int)$e['cx']+(int)$e['cy'])%8;
            for($j=0;$j<8;$j++){
                [$dx,$dy]=$ring[($start+$j)%8];$x=(int)$player['x']+$dx;$y=(int)$player['y']+$dy;$key="$x:$y";
                if(isset($claimed[$key]))continue;$claimed[$key]=true;$goals[$e['id']]=[$x,$y];break;
            }
            $goals[$e['id']]??=[(int)$player['x']+(int)$e['x']%2*6-3,(int)$player['y']+3];
        }
        return $goals;
    }
}
