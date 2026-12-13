<?php
declare(strict_types=1);
final class Wardrobe {
    private array $index=[],$colors=[],$profiles=[],$outfits=[];
    public function __construct(){
        $data=json_decode(file_get_contents(__DIR__.'/wardrobe-library.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($data['entries'] as $e)if($e['available'])$this->index[$e['type']][$e['id']]=$e;
        foreach($data['palettes'] as $p)$this->colors[$p['id']]=array_column($p['colors'],null,'id');
        $profiles=json_decode(file_get_contents(__DIR__.'/wardrobe-biomes.json'),true,512,JSON_THROW_ON_ERROR);$this->profiles=$profiles['biomes'];$this->outfits=$profiles['outfits']??[];
    }
    public function figure(string $biome,int $seed,bool $guide=false):array {
        $gender=$seed%2?'F':'M';$figure=[];
        $profile=$this->profiles[$biome]??throw new RuntimeException('Bioma de ropa desconocido');
        $role=$guide?'guide':$profile['outfits'][intdiv($seed,2)%count($profile['outfits'])];$outfit=$this->outfits[$role];
        $choices=['hd'=>[180,190,195,200,205,207],'hr'=>[3011,3260,3568,3665,3733,20160]]+$outfit['parts'];
        foreach($outfit['optional']??[] as $type=>$ids)if(($seed+crc32($type.'optional'))%3===0)$choices[$type]=$ids;
        if($gender==='M'&&isset($outfit['beards'])&&$seed%3!==0)$choices['fa']=$outfit['beards'];
        if($biome==='woodland'&&$seed%5===0)$choices['he']=[3081];
        foreach($choices as $type=>$ids){
            if(in_array(0,$ids,true)&&($seed+crc32($type))%count($ids)===array_search(0,$ids,true))continue;
            $valid=array_values(array_filter($ids,fn($id)=>isset($this->index[$type][$id])&&in_array($this->index[$type][$id]['gender'],[$gender,'U'])));
            if(!$valid)throw new RuntimeException("Sin ropa válida: $type");
            $id=$valid[($seed+crc32($type))%count($valid)];$e=$this->index[$type][$id];
            $palette=$this->colors[$e['paletteId']];$targets=$profile['colors'];
            if($guide)$targets=['4c607b','7b6b4d'];if($type==='hr'||($type==='fa'&&isset($outfit['beards'])))$targets=['34271f','665038','a59c86','272522'];
            elseif($type==='sh'||$type==='wa')$targets=['423b32','524936'];
            elseif($type==='lg')$targets=['4c5146','625e4f','505e6c'];
            elseif(in_array($id,[13303,3448,3449,3607,3611,3238],true))$targets=['8a8d86','686e6e','a7a593'];
            elseif($type==='ca')$targets=['a08a54','8e9594'];
            if($type==='hd')$targets=['e3ae7d','c99263','ae7748','945c2f','6e482c'];
            $rgb=sscanf($targets[($seed+crc32($type.'color'))%count($targets)],'%02x%02x%02x');$nearest=PHP_INT_MAX;$color=null;
            foreach($palette as $c){$v=sscanf($c['hexCode'],'%02x%02x%02x');$distance=0;for($i=0;$i<3;$i++)$distance+=($v[$i]-$rgb[$i])**2;if($distance<$nearest){$nearest=$distance;$color=$c['id'];}}
            $piece="$type-$id";if($e['colorable'])$piece.='-'.$color;
            // Multi-color pieces need one color for each color index.
            $max=0;foreach($e['parts'] as $p)if($p['colorable'])$max=max($max,(int)$p['colorindex']);
            for($i=1;$i<$max;$i++){
                $accent=$color;if($type!=='hd'&&$type!=='hr'){$target=sscanf($profile['colors'][($seed+$i)%count($profile['colors'])],'%02x%02x%02x');$best=PHP_INT_MAX;foreach($palette as $c){$v=sscanf($c['hexCode'],'%02x%02x%02x');$distance=0;for($j=0;$j<3;$j++)$distance+=($v[$j]-$target[$j])**2;if($distance<$best){$best=$distance;$accent=$c['id'];}}}
                $piece.='-'.$accent;
            }
            $figure[]=$piece;
        }
        return ['figure'=>implode('.',$figure),'gender'=>$gender,'roleLabel'=>$outfit['label'],'outfit'=>$role];
    }
}
