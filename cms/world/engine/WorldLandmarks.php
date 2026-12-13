<?php
declare(strict_types=1);

/** Native catalog assemblies; interiors are closed, courtyards and gates remain traversable. */
final class WorldLandmarks {
    public static function active(array $rules,array $plots=[]):array {
        return array_values(array_filter($rules['landmarks']??[],function($s)use($plots){
            foreach($plots as $p)if($p['x']-1<$s['x']+$s['width']&&$p['x']+($p['width']??5)+1>$s['x']&&$p['y']-1<$s['y']+$s['height']&&$p['y']+($p['length']??5)+1>$s['y'])return false;
            return true;
        }));
    }
    public static function at(int $x,int $y,array $sites):?array {
        foreach($sites as $s)if($x>=$s['x']&&$x<$s['x']+$s['width']&&$y>=$s['y']&&$y<$s['y']+$s['height'])return $s;return null;
    }
    public static function plan(array $base,array $sites):array {
        $out=[];
        foreach($sites as $s){
            $add=function(string $name,int $x,int $y,float $z=0,int $rot=0,string $role='prop',string $state='0')use(&$out,$base,$s):void {
                $d=$base[$name]??throw new RuntimeException("Falta pieza de regiÃ³n: $name");
                if($rot===0&&in_array($name,['country_sack','country_well','hween_c15_grave1'],true))$rot=2;
                $w=(int)$d['width'];$l=(int)$d['length'];if(in_array($rot,[2,6],true))[$w,$l]=[$l,$w];
                if($x<0||$y<0||$x+$w>$s['width']||$y+$l>$s['height'])throw new RuntimeException("Pieza fuera de {$s['id']}: $name $x,$y");
                $out[]=['baseId'=>(int)$d['id'],'classname'=>$name,'x'=>$s['x']+$x,'y'=>$s['y']+$y,'z'=>$z,'rot'=>$rot,'extradata'=>$state,'width'=>$w,'length'=>$l,'height'=>(float)$d['stack_height'],'layer'=>'decor','category'=>'landmark','assembly'=>$s['id'],'role'=>$role];
            };
            $wall=function(int $x,int $y,int $levels=3,string $material='bc_stone_14',bool $merlon=false)use($add):void {
                for($z=0;$z<$levels;$z++)$add($material,$x,$y,(float)$z,0,'masonry');
                if($merlon)$add($material,$x,$y,(float)$levels,0,'battlement');
            };
            // Every facade opening is cut out of the masonry before glazing is placed.
            // The roof has two continuous slopes, rising one native z per tile to a ridge.
            $house=function(int $x,int $y,int $w,int $h,string $material='bc_block_1_42',int $levels=4,bool $fort=false,string $roof='6',string $frame='bc_block_1_17',float $raised=0)use($add):void {
                $levels=max(4,$levels);$door=intdiv($w,2)-1;
                $windows=array_values(array_filter($w>=10?[1,$w-3]:[1],fn($wx)=>$wx+2<=$door||$wx>=$door+2));
                $floors=$levels>=7?[1,4]:[1];
                for($yy=0;$yy<$h;$yy++)for($xx=0;$xx<$w;$xx++){
                    $add('invisible_tile',$x+$xx,$y+$yy,0,0,'collision','1');
                    $edge=$xx===0||$yy===0||$xx===$w-1||$yy===$h-1;
                    if($raised>0&&$edge&&$xx%3===0&&$yy%2===0)for($z=0;$z<$raised;$z++)$add($frame,$x+$xx,$y+$yy,$z,0,'stilt');
                    if($edge)for($z=0;$z<$levels;$z++){
                        $opening=$yy===$h-1&&$xx>=$door&&$xx<$door+2&&$z<3;
                        foreach($floors as $floor){
                            foreach($windows as $wx)if($yy===$h-1&&$xx>=$wx&&$xx<$wx+2&&$z>=$floor&&$z<$floor+2)$opening=true;
                            if($xx===$w-1&&$yy>=2&&$yy<4&&$z>=$floor&&$z<$floor+2)$opening=true;
                        }
                        if(!$opening){
                            $beam=$z===0||$z===$levels-1||($levels>=7&&$z===3)||(($xx===0||$xx===$w-1)&&($yy===0||$yy===$h-1));
                            $add($beam?$frame:$material,$x+$xx,$y+$yy,$raised+$z,0,'masonry');
                        }
                    }
                    $rise=min($yy,$h-1-$yy);
                    if(($xx===0||$xx===$w-1)&&$rise>0)for($z=0;$z<$rise;$z++)$add($frame,$x+$xx,$y+$yy,$raised+$levels+$z,0,'gable');
                    // State 1 is the one-z slope. State 0 is taller and cuts into the next row.
                    $add('bc_wedge_'.$roof,$x+$xx,$y+$yy,$raised+$levels+.2+$rise,$yy<$h/2?0:4,'roof','1');
                }
                foreach($floors as $floor){
                    foreach($windows as $wx)$add('bc_glasspanel_12',$x+$wx,$y+$h-1,$raised+$floor,0,'window');
                    $add('bc_glasspanel_12',$x+$w-1,$y+2,$raised+$floor,6,'window');
                }
                $add('habbox_fantasy_c22_arch_door',$x+$door,$y+$h-1,$raised+.01,4,'door');
                // Chimney, offset from the ridge, with its own cap above the roof.
                if(!$fort)for($z=$levels;$z<$levels+intdiv($h,2)+2;$z++)$add($frame,$x+$w-2,$y+1,$raised+$z,0,'chimney');
            };
            // Four sloping faces and diagonal corner wedges make a pointed turret,
            // rather than giving every tower the same long house roof.
            $tower=function(int $x,int $y,int $size,int $levels,string $stone='bc_stone_14',string $roof='46')use($add):void {
                for($yy=0;$yy<$size;$yy++)for($xx=0;$xx<$size;$xx++){
                    $add('invisible_tile',$x+$xx,$y+$yy,0,0,'collision','1');
                    if($xx===0||$yy===0||$xx===$size-1||$yy===$size-1){
                        for($z=0;$z<$levels;$z++){
                            $window=(($yy===$size-1&&$xx>=2&&$xx<4)||($xx===$size-1&&$yy>=2&&$yy<4))&&$z>=$levels-6&&$z<$levels-1;
                            if(!$window)$add($z%5===0?'bc_block_redbrick_14':$stone,$x+$xx,$y+$yy,$z,0,'masonry');
                        }
                        // Roofed towers have a clear eave; merlons belong to the enclosure.
                    }
                    $rx=min($xx,$size-1-$xx);$ry=min($yy,$size-1-$yy);$rise=min($rx,$ry);
                    $corner=$rx===$ry;
                    // Corner tips point inward. Their triangular footprint needs a matching
                    // zero-height roof plate, otherwise stone shows through each diagonal seam.
                    $rot=$corner?($yy<$size/2?($xx<$size/2?6:2):($xx<$size/2?4:0)):($ry<$rx?($yy<$size/2?0:4):($xx<$size/2?6:2));
                    if($corner)$add('bc_block_1_'.$roof,$x+$xx,$y+$yy,$levels+.2+$rise,0,'roof-underlay','4');
                    if($size%2===1&&$xx===intdiv($size,2)&&$yy===intdiv($size,2))
                        $add('bc_pyramidtip_'.$roof,$x+$xx,$y+$yy,$levels+.2+$rise,0,'roof','1');
                    else $add(($corner?'bc_wedgecrnr*':'bc_wedge_').$roof,$x+$xx,$y+$yy,$levels+.2+$rise,$rot,'roof','1');
                }
                $add('hween_c22_gothicwindow',$x+2,$y+$size-1,$levels-6,2,'window');
                $add('hween_c22_gothicwindow',$x+$size-1,$y+2,$levels-6,0,'window');
                // Front facade: the 2x1 direction spans x and sits one tile outside its wall.
                $add('fantasy_c22_hangingflags',$x,$y+$size,$levels-6,2,'banner');
            };
            $balcony=function(int $x,int $y,int $w,float $z,string $wood='bc_wood_2')use($add):void {
                for($dx=0;$dx<$w;$dx++)for($dy=0;$dy<2;$dy++)$add($wood,$x+$dx,$y+$dy,$z,0,'balcony-floor');
                for($dx=0;$dx<$w;$dx+=2)$add('country_fnc1',$x+$dx,$y+1,$z+1,0,'balcony-rail');
                foreach([0,$w-1] as $dx)for($zz=0;$zz<$z;$zz++)$add($wood,$x+$dx,$y+1,$zz,0,'porch-post');
                foreach([0,$w-2] as $dx)$add('paris_c15_flowerpot',$x+$dx,$y+1,$z+1,0,'flowers');
            };
            $garden=function(int $x,int $y,int $w,int $h)use($add):void {
                foreach([0,$w-1] as $dx)for($dy=0;$dy<$h;$dy++)$add('garden_flowerbed',$x+$dx,$y+$dy,0,0,'flowers');
                for($dx=0;$dx<$w;$dx+=2)if(abs($dx-intdiv($w,2))>2)$add('country_fnc1',$x+$dx,$y+$h,0,0,'garden-fence');
                foreach([0,$w-2] as $dx){$add('plant_weedbush1',$x+$dx,$y+1);$add('paris_c15_flowerpot',$x+$dx,$y+2);}
            };
            $enclosure=function(int $w,int $h,int $levels=2)use($wall):void {
                $mid=intdiv($w,2);
                for($x=1;$x<$w-1;$x++){$wall($x,1,$levels,'bc_stone_14',$x%2===0);if(abs($x-$mid)>2)$wall($x,$h-2,$levels,'bc_stone_14',$x%2===0);}
                for($y=2;$y<$h-2;$y++){$wall(1,$y,$levels,'bc_stone_14',$y%2===0);$wall($w-2,$y,$levels,'bc_stone_14',$y%2===0);}
            };
            switch($s['kind']){
                case 'castle':
                    $enclosure(80,64,3);
                    foreach([[2,2,14],[70,2,17],[2,54,12],[70,54,15]] as [$x,$y,$height])$tower($x,$y,8,$height);
                    // The original dungeon door stays at local 39,18, with a clear approach.
                    $house(30,7,20,12,'bc_stone_14',10,true,'46','bc_block_redbrick_14');
                    $tower(35,0,9,24);$tower(21,7,8,17);$tower(51,6,8,20);
                    $tower(25,19,6,14);$tower(49,19,6,16);
                    $house(7,17,12,8,'bc_block_redbrick_1',4,false,'6');$house(61,17,12,8,'bc_block_1_1',4,false,'6');
                    // Twin gatehouses flank a five-tile opening; nothing spans the walking corridor.
                    $tower(27,52,8,12);$tower(45,52,8,14);
                    foreach([34,45] as $x)$add('fantasy_c22_archway',$x,22,0,0,'arch');
                    foreach([33,45] as $x){$add('gothiccandelabra',$x,22,0,0,'light','1');$add('fantasy_c22_hangingflags',$x,19,5,2,'banner');}
                    foreach([12,65] as $x){$add('fantasy_c22_hangingflags',$x,2,.5,2,'banner');$add('country_well',$x,31);}
                    foreach([12,18,60,66] as $x){$add('fantasy_c22_trainingdummy',$x,43);$add('fantasy_c22_trainingtarget',$x,48);}
                    foreach([9,63] as $x){$add('fantasy_c22_marketstall',$x,34);$add('fantasy_c22_marketgoods',$x+3,35);$add('fantasy_c22_barrel',$x+5,34);}
                    foreach([32,46] as $x){$add('gothic_c15_tower',$x,57);$add('fantasy_c22_hangingflags',$x,63,.5,2,'banner');}
                    $add('fantasy_c22_adventureboard',36,29);$add('fantasy_c22_arrows',43,54);
                    foreach([[23,35],[50,35]] as [$x,$y]){
                        $add('easter_c17_tree',$x+2,$y+2);
                        for($i=0;$i<7;$i++){$add('garden_flowerbed',$x+$i,$y);$add('garden_flowerbed',$x+$i,$y+6);}
                        foreach([0,6] as $dx)for($i=1;$i<6;$i++)$add('garden_flowerbed',$x+$dx,$y+$i);
                    }
                    break;
                case 'farm':
                    $house(4,4,12,8,'bc_wood_2',8,false,'17','bc_block_1_17');$house(44,4,16,10,'bc_block_1_46',6,false,'17','bc_wood_2');
                    $balcony(4,12,12,3);$house(17,6,6,6,'bc_wood_1',4,true,'17','bc_block_1_17');
                    $garden(4,15,12,5);
                    foreach([5,11,47,55] as $x){$add('fantasy_c22_barrel',$x,19);$add('country_sack',$x+1,20);}
                    foreach([[4,23],[4,38],[43,25],[43,40]] as [$fx,$fy]){
                        for($yy=0;$yy<10;$yy+=3)for($xx=0;$xx<15;$xx+=3)$add('country_wheat',$fx+$xx,$fy+$yy);
                        $add('country_scarecrow',$fx+7,$fy-2);
                    }
                    $add('country_well',27,18);$add('country_sack',20,7);$add('country_sack',22,8);$add('country_log',48,19);
                    for($x=2;$x<62;$x+=2)if(abs($x-32)>4)$add('country_fnc1',$x,53);
                    $add('fantasy_c22_marketstall',34,15);$add('fantasy_c22_marketgoods',37,15);
                    break;
                case 'cemetery':
                    $enclosure(64,64,1);$house(25,5,14,10,'bc_block_redbrick_13',6,true,'13','bc_stone_13');
                    $tower(41,5,6,16,'bc_stone_13','13');
                    foreach([24,38] as $x)$add('fantasy_c22_archway',$x,16,0,0,'arch');
                    foreach([[5,6],[49,6]] as [$x,$y])$house($x,$y,8,6,'bc_stone_13',4,true,'13','bc_stone_13');
                    foreach([8,15,22,39,46,53] as $x)foreach([23,31,39,47] as $y){$add('hween_c15_grave1',$x,$y);$add('gothic_candles',$x+2,$y);}
                    foreach([[5,19],[54,19],[5,53],[54,53]] as [$x,$y])$add('hween_c15_tree',$x,$y);
                    $add('gothic_c15_tower',27,58);$add('gothic_c15_tower',36,58);
                    break;
                case 'village':
                    foreach([[4,4],[43,4],[4,29],[43,29]] as $i=>[$x,$y]){
                        $w=$i%2?10:12;$h=$i%2?10:8;
                        $house($x,$y,$w,$h,$i%2?'bc_block_redbrick_1':'bc_block_1_43',$i<2?8:6,false,$i%2?'46':'17','bc_block_1_17');
                        if($i<2)$balcony($x,$y+$h,$w,3);
                        else $house($x+$w,$y+2,5,6,'bc_wood_2',4,true,'17','bc_block_1_17');
                        $garden($x,$y+$h+3,$w,3);
                        foreach([0,$w-2] as $dx)$add('paris_c15_flowerpot',$x+$dx,$y+$h-1,1,0,'window-box');
                    }
                    $add('country_well',26,21);$add('fantasy_c22_marketstall',37,19);$add('fantasy_c22_marketgoods',40,20);
                    foreach([[20,7],[20,34],[56,18],[7,19]] as [$x,$y])$add('autumn_c20_tree1',$x,$y);
                    $add('fantasy_c22_adventureboard',35,40);break;
                case 'watchtower':
                    $enclosure(48,48,3);$tower(7,7,8,18,'bc_stone_14','18');$tower(33,7,8,14,'bc_stone_14','18');
                    $house(5,26,12,8,'bc_stone_14',4,true,'18','bc_stone_13');$add('fantasy_c22_trainingdummy',34,29);$add('fantasy_c22_trainingtarget',37,33);$add('fantasy_c22_hangingflags',20,2,.5,2,'banner');break;
                case 'forge':
                    $house(5,6,16,10,'bc_block_redbrick_13',8,false,'46','bc_stone_13');$house(31,7,10,8,'bc_stone_13',5,false,'47','bc_block_redbrick_13');
                    $house(5,16,8,6,'bc_block_redbrick_13',4,true,'47','bc_stone_13');
                    foreach([5,19] as $x)for($z=0;$z<14;$z++)$add('bc_stone_13',$x,6,$z,0,'chimney');
                    foreach([[7,24],[14,27],[34,25],[38,34]] as [$x,$y]){$add('bc_lavarock_14',$x,$y);$add('fantasy_c22_metal',$x+2,$y);}
                    $add('fantasy_c22_craftsman',28,20);$add('fantasy_c22_barrel',8,19);$add('fantasy_c22_wood',12,20);break;
                case 'camp':
                    $house(5,5,10,8,'bc_wood_6',7,false,'16','bc_block_1_17',3);$house(31,6,10,6,'bc_wood_2',5,false,'60','bc_block_1_47',2);
                    $balcony(5,13,10,3,'bc_wood_6');$balcony(31,12,10,2);
                    foreach([[3,4],[17,8],[29,4],[42,10]] as [$x,$y])$add('easter_c17_tree',$x,$y);
                    // Raised huts have landings and descending steps rather than buried doorways.
                    foreach([[9,15,3],[35,14,2]] as [$sx,$sy,$height])for($step=0;$step<$height;$step++)for($xx=0;$xx<2;$xx++)$add('bc_wood_2',$sx+$xx,$sy+$step,$height-1-$step,0,'step');
                    foreach([[5,26],[35,27],[7,38],[35,39]] as [$x,$y])$add('hween_c15_tree',$x,$y);
                    $add('country_well',20,19);$add('fantasy_c22_herbs',29,24);$add('country_log',13,24);$add('fantasy_c22_barrel',18,32);break;
                case 'port':
                    $house(5,5,12,6,'bc_block_sand_1',7,false,'46','bc_block_1_43');$house(45,5,12,8,'bc_wood_2',8,false,'17','bc_block_1_17');
                    $house(17,5,6,6,'bc_block_1_43',4,true,'46','bc_block_sand_1');$balcony(45,13,12,3);
                    foreach([[4,16],[20,13],[44,17],[58,17]] as [$x,$y])$add('paris_c15_flowerpot',$x,$y);
                    // Sandstone customs house and timber warehouse, with a shaded quay arcade.
                    for($xx=5;$xx<17;$xx++){ $add('bc_wedge_46',$xx,12,4,4,'awning','1');if(($xx-5)%5===0)for($z=0;$z<4;$z++)$add('bc_block_1_17',$xx,12,$z,0,'porch-post'); }
                    foreach([7,15,45,53] as $x){$add('fantasy_c22_barrel',$x,23);$add('country_sack',$x+2,24);$add('fantasy_c22_marketgoods',$x,29);}
                    $add('fantasy_c22_marketstall',25,9);$add('fantasy_c22_hangingflags',8,11,3,2,'banner');$add('country_well',38,19);
                    for($x=3;$x<61;$x+=2)if(abs($x-32)>4)$add('country_fnc1',$x,42);break;
            }
        }
        return $out;
    }
}
