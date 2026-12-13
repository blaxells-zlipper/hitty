<?php
declare(strict_types=1);
/** Shared finite geography for generation, API, wardrobe and atlas. */
final class WorldGeometry {
    public static function plazaBounds():array {[$x,$y]=self::center();$r=(int)self::rules()['plaza']['radius'];return [$x-$r,$y-$r,$x+$r,$y+$r];}
    public static function safePlaza(int $x,int $y):bool {[$cx,$cy]=self::center();$r=(int)(self::rules()['plaza']['radius']??18);return $x>=$cx-$r&&$x<$cx+$r&&$y>=$cy-$r&&$y<$cy+$r;}
    public static function rules():array {static $r=null;return $r??=json_decode(file_get_contents(__DIR__.'/rules.json'),true,512,JSON_THROW_ON_ERROR);}
    public static function width(?array $r=null):int {$r??=self::rules();return (int)($r['width']??$r['size']);}
    public static function height(?array $r=null):int {$r??=self::rules();return (int)($r['height']??$r['size']);}
    public static function center(?array $r=null):array {$r??=self::rules();return [(int)($r['plaza']['center']??intdiv(self::width($r),2)),(int)($r['plaza']['centerY']??intdiv(self::height($r),2))];}
    public static function habitat(int $x,int $y,?array $r=null):string {$r??=self::rules();$b=self::biome($x,$y,$r);return $r['biomes'][$b]['habitat']??$b;}
    public static function biome(int $x,int $y,?array $r=null):string {
        $r??=self::rules();
        foreach($r['regions']??[] as $region)if($x>=$region['x']&&$y>=$region['y']&&$x<$region['x']+$region['width']&&$y<$region['y']+$region['height'])return $region['biome'];
        $w=(int)($r['legacy']['width']??self::width($r));$h=(int)($r['legacy']['height']??self::height($r));
        if($y<$h/5)return 'snow';if($x>=$w*4/5)return 'desert';if($x<$w/5)return 'woodland';
        if($x>=$w*3/5&&$y<$h/2)return 'ruins';if($x>=$w*2/5&&$x<$w*3/5&&$y>=$h*2/5&&$y<$h*3/5)return 'park';
        if($x<$w/2&&$y<$h/2)return 'forest';return 'meadow';
    }
    public static function portals(?array $r=null):array {
        $r??=self::rules();return $r['portals'];
    }
}
