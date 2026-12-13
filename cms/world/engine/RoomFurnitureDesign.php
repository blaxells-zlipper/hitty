<?php
declare(strict_types=1);
/** Native wf_maze frames: straight, corner, crossing and three-way junction. */
final class RoomFurnitureDesign {
    public static function orientMaze(array &$items,array $catalog):void {
        $walls=[];$controlled=[];foreach($items as$i){if(($catalog[$i['baseId']]['asset']??'')==='wf_maze')$walls[$i['x'].':'.$i['y']]=true;foreach($i['wired']['selected']??[]as$ref)if(is_string($ref))$controlled[$ref]=true;}
        foreach($items as&$i){if(($catalog[$i['baseId']]['asset']??'')!=='wf_maze'||isset($controlled[$i['ref']]))continue;$x=$i['x'];$y=$i['y'];$e=isset($walls[($x+1).':'.$y]);$s=isset($walls[$x.':'.($y+1)]);$w=isset($walls[($x-1).':'.$y]);$n=isset($walls[$x.':'.($y-1)]);$count=(int)$e+(int)$s+(int)$w+(int)$n;
            if($count===4){$i['state']='2';$i['rotation']=0;}
            elseif($count===3){$i['state']='3';$i['rotation']=!$e?0:(!$s?2:(!$w?4:6));}
            elseif($count===2&&!($e&&$w)&&!($n&&$s)){$i['state']='1';$i['rotation']=$w?($s?0:2):($n?4:6);}
            elseif($count>0){$i['state']='0';$i['rotation']=($e||$w)?2:0;}
        }unset($i);
    }
    public static function describe(array $f):array {
        $file=dirname(__DIR__,3).'/cdm.habboworld.be/assets/furniture/'.explode('*',$f['asset'])[0].'.nitro';
        if(!is_file($file))return ['furniture'=>$f,'error'=>'Asset nativo no disponible; elige un mueble con geometría verificable.'];
        $bytes=file_get_contents($file);$offset=2;$data=[];
        for($n=0,$count=unpack('n',substr($bytes,0,2))[1];$n<$count;$n++){$size=unpack('n',substr($bytes,$offset,2))[1];$offset+=2;$name=substr($bytes,$offset,$size);$offset+=$size;$length=unpack('N',substr($bytes,$offset,4))[1];$offset+=4;if(str_ends_with($name,'.json')){$data=json_decode(gzuncompress(substr($bytes,$offset,$length)),true,512,JSON_THROW_ON_ERROR);break;}$offset+=$length;}
        $states=[];foreach($data['visualizations']??[]as$v)foreach(array_keys($v['animations']??[])as$state)$states[(string)$state]=true;
        $result=['furniture'=>$f,'rotations'=>array_map(static fn($d)=>(int)($d/45),$data['logic']['model']['directions']??[0]),'animationStates'=>array_keys($states)];
        if($f['asset']==='wf_maze'){$result['shapes']=['0'=>'tramo recto','1'=>'esquina','2'=>'cruce','3'=>'unión en T'];$result['orientationRules']=['straight'=>['0'=>'eje Y','2'=>'eje X'],'corners'=>['0'=>['-X','+Y'],'2'=>['-X','-Y'],'4'=>['+X','-Y'],'6'=>['+X','+Y']],'missingBranchOfT'=>['0'=>'+X','2'=>'+Y','4'=>'-X','6'=>'-Y'],'automaticStaticConnections'=>true];}
        return $result;
    }
}
