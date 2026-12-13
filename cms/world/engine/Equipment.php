<?php
declare(strict_types=1);
/** Owned equipment, immutable character base, transactional purchases and native figures. */
final class Equipment {
    private array $catalog,$index,$sets,$appearance;
    public function __construct(private PDO $db) {
        $this->catalog=json_decode(file_get_contents(__DIR__.'/equipment-catalog.json'),true,512,JSON_THROW_ON_ERROR);
        $this->index=array_column($this->catalog['products'],null,'key');
        $data=json_decode(file_get_contents(__DIR__.'/wardrobe-library.json'),true,512,JSON_THROW_ON_ERROR);
        $this->appearance=json_decode(file_get_contents(__DIR__.'/appearance-catalog.json'),true,512,JSON_THROW_ON_ERROR);
        $this->sets=[];foreach($data['entries'] as $e)$this->sets[$e['type'].'-'.$e['id']]=$e;
    }
    public static function install(PDO $db):void {
        $db->exec("CREATE TABLE IF NOT EXISTS world_equipment_colors(id INT AUTO_INCREMENT PRIMARY KEY,palette_id INT NOT NULL,hex CHAR(6) NOT NULL,UNIQUE(palette_id,hex)) AUTO_INCREMENT=1800000000");
        $db->exec("CREATE TABLE IF NOT EXISTS world_equipment_state(user_id INT PRIMARY KEY,base_figure VARCHAR(2048) NOT NULL,figure VARCHAR(2048) NOT NULL,revision INT NOT NULL DEFAULT 1)");
        if(!$db->query("SHOW COLUMNS FROM world_equipment_state LIKE 'starter_version'")->fetch())$db->exec("ALTER TABLE world_equipment_state ADD starter_version INT NOT NULL DEFAULT 1");
        $db->exec("CREATE TABLE IF NOT EXISTS world_equipment_owned(id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,product_key VARCHAR(80) NOT NULL,name VARCHAR(240) NOT NULL,slot VARCHAR(16) NOT NULL,category VARCHAR(16) NOT NULL,figure VARCHAR(2048) NOT NULL,equipped TINYINT NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(user_id))");
        if(!$db->query("SHOW COLUMNS FROM world_equipment_owned LIKE 'display_stats'")->fetch())$db->exec('ALTER TABLE world_equipment_owned ADD display_stats TEXT NULL');
        $db->exec("CREATE TABLE IF NOT EXISTS world_equipment_products(product_key VARCHAR(80) PRIMARY KEY,price INT NOT NULL,name VARCHAR(240) NOT NULL,slot VARCHAR(16) NOT NULL,category VARCHAR(16) NOT NULL,gender CHAR(1) NOT NULL)");
        $db->exec("CREATE TABLE IF NOT EXISTS world_equipment_purchases(id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,product_key VARCHAR(80) NOT NULL,figure VARCHAR(2048) NOT NULL,request_key VARCHAR(80) NOT NULL,status VARCHAR(16) NOT NULL DEFAULT 'pending',message VARCHAR(200) NOT NULL DEFAULT '',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE(user_id,request_key),INDEX(status))");
        $db->exec("CREATE TABLE IF NOT EXISTS world_equipment_composites(id INT AUTO_INCREMENT PRIMARY KEY,type VARCHAR(8) NOT NULL,signature CHAR(64) UNIQUE NOT NULL,definition TEXT NOT NULL) AUTO_INCREMENT=1900000000");
    }
    public function import():void {
        $q=$this->db->prepare('INSERT INTO world_equipment_products VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE price=VALUES(price),name=VALUES(name),slot=VALUES(slot),category=VALUES(category),gender=VALUES(gender)');
        foreach($this->index as $p)$q->execute([$p['key'],$p['price'],mb_substr($p['name'],0,240),$p['slot'],$p['category'],$p['gender']]);
    }
    private function user(int $uid,bool $lock=false):array {
        $q=$this->db->prepare('SELECT id,look,gender,credits FROM users WHERE id=?'.($lock?' FOR UPDATE':''));$q->execute([$uid]);
        return $q->fetch(PDO::FETCH_ASSOC)?:throw new DomainException('Personaje no encontrado.');
    }
    public function seed(int $uid):void {
        $this->db->beginTransaction();try{
            $u=$this->user($uid,true);$q=$this->db->prepare('SELECT 1 FROM world_equipment_state WHERE user_id=?');$q->execute([$uid]);
            if(!$q->fetchColumn()){
                $groups=[];$base=[];
                foreach(explode('.',$u['look']) as $part){$s=explode('-',$part);$p=$this->index[$s[0].'-'.($s[1]??'')]??null;
                    if($s[0]==='hr')$base[]=$part;
                    if($p)$groups[$p['slot']][]=$part;else $base[]=$part;
                }
                $this->db->prepare('INSERT INTO world_equipment_state(user_id,base_figure,figure) VALUES(?,?,?)')->execute([$uid,implode('.',$base),$u['look']]);
                $q=$this->db->prepare("INSERT INTO world_equipment_owned(user_id,product_key,name,slot,category,figure,equipped) VALUES(?,'starter',?,?, 'casual',?,1)");
                foreach($groups as $slot=>$parts)$q->execute([$uid,'Equipo inicial · '.$this->catalog['slots'][$slot],$slot,implode('.',$parts)]);
            }else{
                $q=$this->db->prepare('SELECT base_figure FROM world_equipment_state WHERE user_id=?');$q->execute([$uid]);$base=$q->fetchColumn();
                if(!preg_match('/(^|\.)hr-/',$base)){
                    $q=$this->db->prepare("SELECT figure FROM world_equipment_owned WHERE user_id=? AND product_key='starter' AND slot='head' LIMIT 1");$q->execute([$uid]);$starter=(string)$q->fetchColumn();
                    if(preg_match('/(^|\.)(hr-[^\.]+)/',$starter,$m))$this->db->prepare('UPDATE world_equipment_state SET base_figure=? WHERE user_id=?')->execute([trim($base.'.'.$m[2],'.'),$uid]);
                }
            }$this->upgradeStarter($uid);$this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
    }
    public static function starterOutfit(string $class):array {
        return $class==='mage'
            ? ['chest'=>['Túnica gastada de aprendiz','ch-1958-89-91'],'pants'=>['Pantalones de aprendiz','lg-270-91'],'boots'=>['Zapatos usados','sh-290-91']]
            : ['chest'=>['Camisa gastada de recluta','ch-210-90'],'pants'=>['Pantalones de recluta','lg-280-91'],'boots'=>['Botas usadas','sh-290-91']];
    }
    private function upgradeStarter(int $uid):void {
        $q=$this->db->prepare('SELECT starter_version,figure FROM world_equipment_state WHERE user_id=?');$q->execute([$uid]);$state=$q->fetch(PDO::FETCH_ASSOC);
        if((int)$state['starter_version']>=2)return;
        $q=$this->db->prepare('SELECT character_class FROM world_rpg_identity WHERE user_id=?');$q->execute([$uid]);$class=$q->fetchColumn();if(!$class)return;
        $base=implode('.',array_filter(explode('.',$state['figure']),fn($p)=>in_array(explode('-',$p)[0],['hr','hd'],true)));
        $q=$this->db->prepare('SELECT id,product_key,figure FROM world_equipment_owned WHERE user_id=?');$q->execute([$uid]);
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $item){
            $figure=implode('.',array_filter(explode('.',$item['figure']),fn($p)=>!in_array(explode('-',$p)[0],['hr','hd'],true)));
            $starter=$item['product_key']==='starter';
            $this->db->prepare("UPDATE world_equipment_owned SET figure=?,product_key=IF(product_key='starter','legacy-starter',product_key),equipped=IF(? OR ?='',0,equipped) WHERE id=? AND user_id=?")->execute([$figure,$starter?1:0,$figure,$item['id'],$uid]);
        }
        $q=$this->db->prepare("INSERT INTO world_equipment_owned(user_id,product_key,name,slot,category,figure,equipped) SELECT ?,'starter',?,?,'casual',?,IF(EXISTS(SELECT 1 FROM world_equipment_owned old WHERE old.user_id=? AND old.slot=? AND old.equipped=1),0,1)");
        foreach(self::starterOutfit($class) as $slot=>[$name,$figure])$q->execute([$uid,$name,$slot,$figure,$uid,$slot]);
        $this->db->prepare('UPDATE world_equipment_state SET base_figure=?,starter_version=2 WHERE user_id=?')->execute([$base,$uid]);$this->saveFigure($uid,$base);
    }
    private function saveFigure(int $uid,string $base):void {
        $q=$this->db->prepare('SELECT figure FROM world_equipment_owned WHERE user_id=? AND equipped=1 ORDER BY id');$q->execute([$uid]);
        $figure=$this->compose(array_merge([$base],$q->fetchAll(PDO::FETCH_COLUMN)));
        $types=array_column(array_map(fn($s)=>explode('-',$s),explode('.',$figure)),0);
        if(!in_array('ch',$types))$figure.='.ch-210-90';if(!in_array('lg',$types))$figure.='.lg-270-91';
        $this->db->prepare('UPDATE world_equipment_state SET figure=?,revision=revision+1 WHERE user_id=?')->execute([$figure,$uid]);
    }
    public function appearanceOptions(int $uid):array {
        $u=$this->user($uid);$entries=[];$source=$this->appearance['entries'];
        $q=$this->db->prepare('SELECT figure FROM world_equipment_state WHERE user_id=?');$q->execute([$uid]);$current=(string)($q->fetchColumn()?:$u['look']);
        foreach(explode('.',$current) as $token){$bits=explode('-',$token);$entry=$this->sets[$bits[0].'-'.($bits[1]??'')]??null;if($entry&&in_array($bits[0],['hr','hd'],true)&&!array_filter($source,fn($e)=>$e['type']===$entry['type']&&$e['id']===$entry['id'])){$entry['available']=true;array_unshift($source,$entry);}}
        foreach($source as $entry)if(in_array($entry['gender'],['U',$u['gender']],true)){
            $entry['figure']=$this->token($entry,null);$entry['name']=($entry['type']==='hr'?'Cabello':'Rostro').' · '.(count(array_filter($entries,fn($e)=>$e['type']===$entry['type']))+1);
            unset($entry['parts'],$entry['libraries'],$entry['hiddenLayers']);$entries[]=$entry;
        }
        return ['entries'=>$entries,'palettes'=>$this->appearance['palettes']];
    }
    public function appearance(int $uid,array $input):array {
        foreach(array_keys($input) as $key)if(!in_array($key,['hair','hairColor','face','skinColor'],true))throw new DomainException('Solo puedes cambiar cabello, rostro y piel.');
        $this->seed($uid);$u=$this->user($uid);$base=[];$q=$this->db->prepare('SELECT figure FROM world_equipment_state WHERE user_id=?');$q->execute([$uid]);$current=explode('.',(string)$q->fetchColumn());
        foreach(['hr'=>['hair','hairColor'],'hd'=>['face','skinColor']] as $type=>[$idKey,$colorKey]){
            $entry=$this->sets[$type.'-'.(int)($input[$idKey]??0)]??null;
            if(!$entry||(!$entry['available']&&!array_filter($current,fn($t)=>str_starts_with($t,$type.'-'.$entry['id'].'-')||$t===$type.'-'.$entry['id']))||!in_array($entry['gender'],['U',$u['gender']],true))throw new DomainException('Rasgo no disponible.');
            $base[]=$this->token($entry,isset($input[$colorKey])?(int)$input[$colorKey]:null);
        }
        $this->db->beginTransaction();try{
            $this->user($uid,true);$this->db->prepare('UPDATE world_equipment_state SET base_figure=? WHERE user_id=?')->execute([implode('.',$base),$uid]);
            $this->saveFigure($uid,implode('.',$base));$this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}return $this->state($uid);
    }
    public function state(int $uid):array {
        $this->seed($uid);$u=$this->user($uid);
        $q=$this->db->prepare("SELECT id,product_key,name,slot,category,figure,equipped,display_stats FROM world_equipment_owned WHERE user_id=? AND (figure<>'' OR slot='ring') ORDER BY id");$q->execute([$uid]);$items=$q->fetchAll(PDO::FETCH_ASSOC);
        foreach($items as &$i){$i['id']=(int)$i['id'];$i['equipped']=(bool)$i['equipped'];$i['displayStats']=$this->displayStats($uid,$i);unset($i['display_stats']);}
        $q=$this->db->prepare('SELECT figure,base_figure,revision FROM world_equipment_state WHERE user_id=?');$q->execute([$uid]);$s=$q->fetch(PDO::FETCH_ASSOC);
        return ['items'=>$items,'slots'=>$this->catalog['slots'],'figure'=>$s['figure'],'baseFigure'=>$s['base_figure'],'gender'=>$u['gender'],'credits'=>(int)$u['credits'],'revision'=>(int)$s['revision']];
    }
    public function catalog(int $uid,array $filter):array {
        $u=$this->user($uid);$search=mb_strtolower(mb_substr((string)($filter['q']??''),0,80));
        $all=array_values(array_filter($this->catalog['products'],fn($p)=>in_array($p['gender'],['U',$u['gender']],true)&&(!$search||str_contains(mb_strtolower($p['name']),$search))&&(!($filter['slot']??'')||$p['slot']===$filter['slot'])&&(!($filter['category']??'')||$p['category']===$filter['category'])));
        $complete=($filter['all']??'')==='1';$page=$complete?0:max(0,min(500,(int)($filter['page']??0)));$products=$complete?$all:array_slice($all,$page*24,24);
        foreach($products as &$p){$p['colors']=[];if(!$complete&&$p['colorable'])foreach($this->catalog['palettes'] as $palette)if($palette['id']===$p['paletteId'])$p['colors']=array_map(fn($c)=>['id'=>$c['id'],'hex'=>$c['hexCode']],$palette['colors']);$p['figure']=$this->token($p,null);unset($p['parts'],$p['libraries']);}
        return ['products'=>$products,'palettes'=>$complete?$this->catalog['palettes']:[],'total'=>count($all),'page'=>$page,'pages'=>(int)ceil(count($all)/24),'slots'=>$this->catalog['slots'],'credits'=>(int)$u['credits'],'gender'=>$u['gender']];
    }
    private function token(array $p,?int $color):string {
        if(!$p['type'])return '';$token=$p['type'].'-'.$p['id'];if(!$p['colorable'])return $token;
        $colors=[];foreach($this->catalog['palettes'] as $palette)if($palette['id']===$p['paletteId'])$colors=array_column($palette['colors'],'id');
        $color??=$colors[0]??null;
        if(!in_array($color,$colors,true)){
            $q=$this->db->prepare('SELECT 1 FROM world_equipment_colors WHERE id=? AND palette_id=?');
            $q->execute([$color,$p['paletteId']]);
            if(!$q->fetchColumn())throw new DomainException('Color no válido.');
        }
        $max=1;foreach($p['parts'] as $part)if($part['colorable'])$max=max($max,(int)$part['colorindex']);return $token.str_repeat('-'.$color,$max);
    }
    private function displayStats(int $uid,array $item):array {
        $json=$item['display_stats'];
        if(!$json){
            $quality=$item['product_key']==='starter'||$item['product_key']==='legacy-starter'?'common':['common','uncommon','rare','epic'][random_int(0,3)];
            $names=['Fuerza','Agilidad','Aguante','Intelecto','Espíritu'];shuffle($names);
            $stats=['quality'=>$quality,'armor'=>random_int(24,96),'stats'=>array_map(fn($name)=>['name'=>$name,'value'=>random_int(4,24)],array_slice($names,0,3)),
                'durability'=>random_int(30,90),'flavour'=>'Una pequeña pieza de tu próxima aventura.','cosmetic'=>true];
            $json=json_encode($stats,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $this->db->prepare('UPDATE world_equipment_owned SET display_stats=? WHERE id=? AND user_id=? AND display_stats IS NULL')->execute([$json,$item['id'],$uid]);
            $q=$this->db->prepare('SELECT display_stats FROM world_equipment_owned WHERE id=? AND user_id=?');$q->execute([$item['id'],$uid]);$json=$q->fetchColumn();
        }
        return json_decode($json,true,512,JSON_THROW_ON_ERROR);
    }
    public function buy(int $uid,string $key,?int $color,string $request,?string $hex=null):array {
        $this->seed($uid);$p=$this->index[$key]??throw new DomainException('Prenda no disponible.');$u=$this->user($uid);
        if(!in_array($p['gender'],['U',$u['gender']],true))throw new DomainException('Esta prenda no es compatible con tu personaje.');
        if(!preg_match('/^[a-zA-Z0-9-]{16,80}$/',$request))throw new DomainException('Solicitud de compra inválida.');
        $q=$this->db->prepare("SELECT COUNT(*) FROM world_equipment_purchases WHERE user_id=? AND status='pending'");$q->execute([$uid]);if($q->fetchColumn()>3)throw new DomainException('Espera a que termine la compra anterior.');
        if($hex!==null&&$p['colorable']){$hex=strtoupper(ltrim($hex,'#'));if(!preg_match('/^[0-9A-F]{6}$/',$hex))throw new DomainException('Color no válido.');$q=$this->db->prepare('INSERT IGNORE INTO world_equipment_colors(palette_id,hex) VALUES(?,?)');$q->execute([$p['paletteId'],$hex]);$q=$this->db->prepare('SELECT id FROM world_equipment_colors WHERE palette_id=? AND hex=?');$q->execute([$p['paletteId'],$hex]);$color=(int)$q->fetchColumn();}
        $q=$this->db->prepare('INSERT IGNORE INTO world_equipment_purchases(user_id,product_key,figure,request_key) VALUES(?,?,?,?)');$q->execute([$uid,$key,$this->token($p,$color),$request]);
        // Native worker owns live currency; never overwrite its balance from PHP.
        $q=$this->db->prepare('SELECT status,message FROM world_equipment_purchases WHERE user_id=? AND request_key=?');
        for($i=0;$i<30;$i++){$q->execute([$uid,$request]);$r=$q->fetch(PDO::FETCH_ASSOC);if($r['status']!=='pending'){if($r['status']!=='done')throw new DomainException($r['message']);return $this->state($uid);}usleep(100000);}
        return ['pending'=>true,'request'=>$request];
    }
    public function equip(int $uid,int $id,string $slot,bool $remove):array {
        if(!isset($this->catalog['slots'][$slot]))throw new DomainException('Recuadro no válido.');$this->seed($uid);
        $this->db->beginTransaction();try{
            $this->user($uid,true);$q=$this->db->prepare('SELECT * FROM world_equipment_owned WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$id,$uid]);$item=$q->fetch(PDO::FETCH_ASSOC);
            if(!$item||$item['slot']!==$slot||($item['figure']===''&&$slot!=='ring'))throw new DomainException('Ese objeto no te pertenece o no corresponde a este recuadro.');
            $this->db->prepare('UPDATE world_equipment_owned SET equipped=0 WHERE user_id=? AND slot=?')->execute([$uid,$slot]);
            if(!$remove)$this->db->prepare('UPDATE world_equipment_owned SET equipped=1 WHERE id=? AND user_id=?')->execute([$id,$uid]);
            $q=$this->db->prepare('SELECT base_figure FROM world_equipment_state WHERE user_id=?');$q->execute([$uid]);$base=$q->fetchColumn();
            $this->saveFigure($uid,$base);$this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}return $this->state($uid);
    }
    private function compose(array $figures):string {
        $groups=[];foreach($figures as $f)foreach(explode('.',$f) as $token)if($token!=='')$groups[explode('-',$token)[0]][]=$token;
        $out=[];foreach($groups as $type=>$tokens){$tokens=array_values(array_unique($tokens));if($type==='hr'||$type==='hd')$tokens=[end($tokens)];if(count($tokens)===1){$out[]=$tokens[0];continue;}
            $parts=[];$colors=[];$hidden=[];$indices=[];
            foreach($tokens as $token){$bits=explode('-',$token);$set=$this->sets[$type.'-'.$bits[1]]??throw new DomainException('No se puede combinar esta prenda.');$offset=count($colors);$colors=array_merge($colors,array_slice($bits,2));
                foreach($set['parts'] as $p){$p['index']=$indices[$p['type']]??0;$indices[$p['type']]=$p['index']+1;if($p['colorable'])$p['colorindex']+=$offset;$parts[]=$p;}$hidden=array_merge($hidden,$set['hiddenLayers']);}
            $definition=['gender'=>'U','club'=>0,'colorable'=>count($colors)>0,'selectable'=>false,'preselectable'=>false,'sellable'=>false,'parts'=>$parts,'hiddenLayers'=>array_values(array_unique($hidden))];$json=json_encode($definition,JSON_THROW_ON_ERROR);$signature=hash('sha256',$type.$json);
            $q=$this->db->prepare('INSERT IGNORE INTO world_equipment_composites(type,signature,definition) VALUES(?,?,?)');$q->execute([$type,$signature,$json]);$q=$this->db->prepare('SELECT id FROM world_equipment_composites WHERE signature=?');$q->execute([$signature]);$id=$q->fetchColumn();$out[]=$type.'-'.$id.($colors?'-'.implode('-',$colors):'');
        }return implode('.',$out);
    }
    public function definitions():array {
        $types=[];foreach($this->db->query('SELECT id,type,definition FROM world_equipment_composites ORDER BY id') as $row){$definition=json_decode($row['definition'],true);$definition['id']=(int)$row['id'];$types[$row['type']][]=$definition;}
        $palettes=[];foreach($this->db->query('SELECT id,palette_id,hex FROM world_equipment_colors') as $c)$palettes[(int)$c['palette_id']][]=['id'=>(int)$c['id'],'index'=>(int)$c['id'],'club'=>0,'selectable'=>true,'hexCode'=>$c['hex']];
        return ['palettes'=>array_map(fn($id,$colors)=>['id'=>$id,'colors'=>$colors],array_keys($palettes),array_values($palettes)),'setTypes'=>array_map(fn($type,$sets)=>['type'=>$type,'sets'=>$sets],array_keys($types),array_values($types))];
    }
    public function figureData():array {
        $base=json_decode(file_get_contents(dirname(__DIR__,3).'/cdm.habboworld.be/assets/gamedata/FigureData.json'),true,512,JSON_THROW_ON_ERROR);
        $definitions=$this->definitions();foreach($definitions['palettes'] as $palette)foreach($base['palettes'] as &$target)if($target['id']===$palette['id'])$target['colors']=array_merge($target['colors'],$palette['colors']);unset($target);
        foreach($definitions['setTypes'] as $type)foreach($base['setTypes'] as &$target)if($target['type']===$type['type'])$target['sets']=array_merge($target['sets'],$type['sets']);
        return $base;
    }
}
