<?php
declare(strict_types=1);

/** Catalog furniture assemblies shared by generation, collision and inspection. */
final class WorldPlaza {
    public static function garden(int $x,int $y):bool {
        return (($x>=6&&$x<12)||($x>=-12&&$x<-6))&&(($y>=6&&$y<12)||($y>=-12&&$y<-6));
    }
    public static function plan(array $base,array $rules,array $plots=[]):array {
        [$cx,$cy]=WorldGeometry::center($rules);$groups=[];
        $add=function(string $group,string $name,int $x,int $y,float $z=0,int $rot=0,string $state='0',string $role='prop')use(&$groups,$base,$cx,$cy):void {
            $d=$base[$name]??throw new RuntimeException("Falta pieza de plaza: $name");
            $w=(int)$d['width'];$l=(int)$d['length'];if(in_array($rot,[2,6],true))[$w,$l]=[$l,$w];
            $groups[$group][]=['baseId'=>(int)$d['id'],'classname'=>$name,'x'=>$cx+$x,'y'=>$cy+$y,'z'=>$z,'rot'=>$rot,'extradata'=>$state,
                'width'=>$w,'length'=>$l,'height'=>(float)$d['stack_height'],'layer'=>'decor','category'=>'plaza','assembly'=>$group,'role'=>$role];
        };
        $house=function(string $group,int $x,int $y,string $wall)use($add):void {
            $w=8;$h=6;
            for($yy=0;$yy<$h;$yy++)for($xx=0;$xx<$w;$xx++){
                // Closed building interiors exclude all native units and wild spawns.
                $add($group,'invisible_tile',$x+$xx,$y+$yy,0,0,'1','collision');
                if($xx===0||$xx===$w-1||$yy===0||$yy===$h-1){
                    $door=$yy===$h-1&&in_array($xx,[3,4],true);
                    $window=($yy===$h-1&&in_array($xx,[1,2,5,6],true))||($xx===$w-1&&in_array($yy,[1,2],true));
                    $corner=($xx===0||$xx===$w-1)&&($yy===0||$yy===$h-1);
                    if(!$door)for($z=0;$z<3;$z++)if(!$window||$z===0)$add($group,$z===0||$corner?'bc_stone_14':$wall,$x+$xx,$y+$yy,(float)$z,0,'0','masonry');
                }
                // A mansard roof: French sloped eaves, with an inset flat cap.
                if($xx>0&&$xx<$w-1&&$yy>0&&$yy<$h-1)$add($group,'bc_block_1_69',$x+$xx,$y+$yy,3.4,0,'0','roof');
                else{
                    $rot=$yy===$h-1?0:($xx===$w-1?2:($yy===0?4:6));
                    if($xx===0&&$yy===0)$rot=7;
                    elseif($xx===$w-1&&$yy===0)$rot=1;
                    elseif($xx===$w-1&&$yy===$h-1)$rot=3;
                    elseif($xx===0&&$yy===$h-1)$rot=5;
                    $add($group,'paris_c15_roof',$x+$xx,$y+$yy,3,$rot,'0','roof');
                }
            }
            foreach([1,5] as $xx)$add($group,'bc_glasspanel_12',$x+$xx,$y+$h-1,1,0,'0','window');
            $add($group,'bc_glasspanel_12',$x+$w-1,$y+1,1,6,'0','window');
            $add($group,'habbox_fantasy_c22_arch_door',$x+3,$y+$h-1,0,4,'0','door');
            foreach([0,3,5,7] as $xx)$add($group,'bc_stick*6',$x+$xx,$y+$h-1,0,0,'0','timber');
            foreach([1,5] as $xx)$add($group,'paris_c15_flowerpot',$x+$xx,$y+$h,0,0,'0','flowers');
            $add($group,'paris_c15_menu',$x+4,$y+$h+1,0,2);
        };
        $house('casa-consistorial',-19,-20,'bc_block_1_1');
        $house('posada',12,-20,'bc_block_1_42');
        $house('taller',-19,13,'bc_block_1_42');
        $house('boticario',12,13,'bc_block_1_1');

        $add('fuente','paris15_ltdfountain',-1,-1);
        foreach([-1,1] as $sx)foreach([-1,1] as $sy){
            $gx=$sx<0?-12:6;$gy=$sy<0?-12:6;$group="jardin-$sx-$sy";
            $add($group,'easter_c17_tree',$gx+2,$gy+2);
            // Grass beneath the entire bed, flowers around its perimeter.
            for($y=0;$y<6;$y++)for($x=0;$x<6;$x++)if($x===0||$x===5||$y===0||$y===5)$add($group,'garden_flowerbed',$gx+$x,$gy+$y);
            foreach([[1,1],[4,1],[1,4],[4,4]] as [$x,$y])$add($group,'plant_weedbush1',$gx+$x,$gy+$y);
            $add("banco-x-$sx-$sy",'archi_23_concrete_bench_01',$sx*8,$sy*4,0,$sx<0?2:6);
            $add("banco-y-$sx-$sy",'archi_23_concrete_bench_01',$sx*4,$sy*8,0,$sy<0?4:0);
            foreach([[5,13],[13,5],[22,10],[10,22]] as [$x,$y])$add("farol-$sx-$sy-$x-$y",'modrn_lamp',$sx*$x,$sy*$y);
            foreach([[24,20],[20,24],[25,14]] as [$x,$y])$add("arbol-$sx-$sy-$x-$y",'easter_c17_tree',$sx*$x,$sy*$y);
        }
        foreach([[-8,-15,0,'paris_c15_breadstall'],[6,-15,0,'paris_c15_flowerstl'],[-16,-7,2,'paris_c15_flowerstl'],[-16,6,2,'paris_c15_breadstall'],[15,-7,6,'paris_c15_breadstall'],[15,6,6,'paris_c15_flowerstl'],[-7,15,4,'paris_c15_breadstall'],[6,15,4,'paris_c15_flowerstl']] as $i=>[$x,$y,$r,$name]){
            $r=$name==='paris_c15_breadstall'?(in_array($r,[2,6],true)?6:0):(in_array($r,[4,6],true)?4:2);
            $g="mercado-$i";$add($g,$name,$x,$y,0,$r);
            foreach(['paris_c15_vegstall1','paris_c15_vegstall2','paris_c15_vegstall3'] as $j=>$crate)$add($g,$crate,$x+2+($j%2),$y+intdiv($j,2),0,2);
        }
        foreach([[-6,-20],[6,-20],[-6,21],[6,21]] as $i=>[$x,$y]){
            $g="terraza-$i";$add($g,'paris_c15_table',$x,$y);
            $add($g,'paris_c15_chair',$x-1,$y,0,2);$add($g,'paris_c15_chair',$x+1,$y,0,6);
            $add($g,'paris_c15_parasol',$x,$y,1.05,0,'0','tabletop');
        }
        // Skip an entire assembly if it intersects a protected player plot.
        $protected=ProceduralWorld::footprint($plots,1);$pieces=[];
        foreach($groups as $group){$clear=true;
            foreach($group as $p)for($y=$p['y'];$y<$p['y']+$p['length'];$y++)for($x=$p['x'];$x<$p['x']+$p['width'];$x++)if(isset($protected["$x,$y"]))$clear=false;
            if($clear)array_push($pieces,...$group);
        }
        return $pieces;
    }
}
