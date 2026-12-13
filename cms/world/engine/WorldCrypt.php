<?php
declare(strict_types=1);

/** Open battle nave, high rear apse and recessed funerary chapels. */
final class WorldCrypt {
    public static function plan():array {
        $pieces=[];
        $add=function(string $name,int $x,int $y,float $z=0,int $rot=0,string $state='0')use(&$pieces):void{if($name==='xmas11_stonefloor')$rot=2;$pieces[]=[$name,$x,$y,$z,$rot,$state];};
        // Walkable native floor; contrasting stone frames the nave without raised obstacles.
        for($y=8;$y<70;$y+=2)for($x=8;$x<72;$x+=2){
            $nave=$x>=24&&$x<=54&&$y>=18&&$y<=64;
            $border=$nave&&($x===24||$x===54||$y===18||$y===64);
            $add($border||!$nave?'hween_c22_marblefloor':'xmas11_stonefloor',$x,$y);
        }
        for($y=70;$y<76;$y+=2)for($x=36;$x<44;$x+=2)$add('xmas11_stonefloor',$x,$y);
        for($x=8;$x<72;$x++)foreach([8,69] as $y){
            if($y===69&&$x>=36&&$x<=43)continue;
            for($z=0;$z<($y===8?7:1);$z++)$add($z===5?'bc_block_redbrick_13':'bc_stone_13',$x,$y,$z);
            if($y===8&&$x%3===0)$add('bc_stone_14',$x,$y,7);
        }
        for($y=9;$y<69;$y++)foreach([8,71] as $x)for($z=0;$z<4;$z++)$add($z===3?'bc_block_redbrick_13':'bc_stone_13',$x,$y,$z);
        // Tall, layered pillars articulate side aisles; all are outside the fight corridor.
        foreach([19,58] as $x)foreach([18,34,50,64] as $y){
            for($dx=0;$dx<2;$dx++)for($dy=0;$dy<2;$dy++){
                $add('bc_stone_14',$x+$dx,$y+$dy,0);
                for($z=1;$z<8;$z++)$add($z===5?'bc_block_redbrick_13':'bc_stone_13',$x+$dx,$y+$dy,$z);
                $add('bc_stone_14',$x+$dx,$y+$dy,8);
            }
            $add('gothiccandelabra',$x,$y,9,0,'1');
            $add('fantasy_c22_hangingflags',$x,$y+2,5,2);
        }
        foreach([10,63] as $x)foreach([13,29,45,59] as $y){
            // Recessed crypt walls, corner buttresses and a small pitched canopy.
            for($dx=0;$dx<6;$dx++){
                for($z=0;$z<5;$z++)$add('bc_stone_13',$x+$dx,$y,$z);
                $add('bc_wedge_13',$x+$dx,$y,5.2,0,'1');
                $add('bc_wedge_13',$x+$dx,$y+1,5.2,4,'1');
            }
            foreach([0,5] as $dx)for($dy=1;$dy<5;$dy++)for($z=0;$z<2;$z++)$add('bc_stone_14',$x+$dx,$y+$dy,$z);
            $add('hween12_coffin',$x+2,$y+2,0,2);
            $add('skullcandle',$x+1,$y+4,0,0,'1');$add('gothic_candles',$x+4,$y+4,0,0,'1');
        }
        // Rear apse: a stepped stone retable with candles, banners and guardian statues.
        foreach([29,48] as $x){
            for($z=0;$z<10;$z++)$add('bc_stone_14',$x,11,$z);
            $add('hween_c22_gothicstatue',$x,12,1);$add('invisible_tile',$x,12,0,0,'1');
            $add('gothiccandelabra',$x+1,13,0,0,'1');
        }
        for($y=10;$y<=14;$y++)for($x=35;$x<=44;$x++)$add('bc_stone_13',$x,$y,$y<12?2:1);
        foreach([35,39,43] as $x)$add('gothiccandelabra',$x,11,3,0,'1');
        $add('gothic_chair*4',39,12,2,4);
        for($y=20;$y<68;$y+=4)$add('gothic_carpet',39,$y,.01);
        // Entrance posts frame the return passage while leaving 39/40,72 accessible.
        foreach([34,45] as $x){
            for($z=0;$z<7;$z++)$add('bc_stone_14',$x,68,$z);
            $add('gothiccandelabra',$x,68,7,0,'1');$add('fantasy_c22_archway',$x,67);
        }
        return $pieces;
    }
}
