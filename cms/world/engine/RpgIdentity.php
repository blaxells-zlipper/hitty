<?php
declare(strict_types=1);
final class RpgIdentity {
    public static function install(PDO $db):void {
        $db->exec("CREATE TABLE IF NOT EXISTS world_rpg_identity(user_id INT PRIMARY KEY,character_class ENUM('warrior','mage') NULL,horse_name VARCHAR(15) NULL,horse_pet_id INT NULL UNIQUE,mount_requested TINYINT NOT NULL DEFAULT 0,mounted TINYINT NOT NULL DEFAULT 0,mount_message VARCHAR(180) NOT NULL DEFAULT '',updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
        foreach(['mounted_room'=>'INT NOT NULL DEFAULT 0','mounted_unit'=>'INT NOT NULL DEFAULT -1','mounted_pet_unit'=>'INT NOT NULL DEFAULT -1'] as $column=>$type){if(!$db->query("SHOW COLUMNS FROM world_rpg_identity LIKE '$column'")->fetch())$db->exec("ALTER TABLE world_rpg_identity ADD $column $type");}
        foreach(['power_order'=>'VARCHAR(32) NULL','power_order_revision'=>'INT UNSIGNED NOT NULL DEFAULT 0'] as $column=>$type){if(!$db->query("SHOW COLUMNS FROM world_rpg_identity LIKE '$column'")->fetch())$db->exec("ALTER TABLE world_rpg_identity ADD $column $type");}
        // Only migration assigns existing accounts. Registration inserts a pending choice.
        $db->exec("INSERT IGNORE INTO world_rpg_identity(user_id,character_class) SELECT id,'warrior' FROM users");
    }
    public static function pending(PDO $db,int $user):void {
        $db->prepare('INSERT INTO world_rpg_identity(user_id,character_class) VALUES(?,NULL)')->execute([$user]);
    }
    public static function get(PDO $db,int $user):array {
        $db->prepare("INSERT IGNORE INTO world_rpg_identity(user_id,character_class) VALUES(?,'warrior')")->execute([$user]);
        $q=$db->prepare('SELECT character_class,horse_name,horse_pet_id,mount_requested,mounted,mount_message,power_order,power_order_revision FROM world_rpg_identity WHERE user_id=?');$q->execute([$user]);$p=$q->fetch(PDO::FETCH_ASSOC);
        return ['userId'=>$user,'powerOrder'=>$p['power_order']?json_decode($p['power_order'],true):null,'powerOrderRevision'=>(int)$p['power_order_revision'],'class'=>$p['character_class'],'effect'=>$p['character_class']==='mage'?26:27,'horse'=>['name'=>$p['horse_name'],'petId'=>$p['horse_pet_id']?(int)$p['horse_pet_id']:null,'requested'=>(bool)$p['mount_requested'],'mounted'=>(bool)$p['mounted'],'message'=>$p['mount_message'],'speedMultiplier'=>1.3]];
    }
    public static function savePowerOrder(PDO $db,int $user,mixed $order):void {
        if(!is_array($order)||!array_is_list($order)||count($order)!==9||count(array_unique($order,SORT_REGULAR))!==9||count(array_filter($order,fn($key)=>is_int($key)&&$key>=1&&$key<=9))!==9)throw new InvalidArgumentException('Orden de poderes no válido.');
        $db->prepare("INSERT IGNORE INTO world_rpg_identity(user_id,character_class) VALUES(?,'warrior')")->execute([$user]);
        $db->prepare('UPDATE world_rpg_identity SET power_order=?,power_order_revision=power_order_revision+1 WHERE user_id=?')->execute([json_encode($order),$user]);
    }
    public static function choose(PDO $db,int $user,string $class):void {
        if(!in_array($class,['warrior','mage'],true))throw new InvalidArgumentException('Elige guerrero o mago.');
        $db->prepare('UPDATE world_rpg_identity SET character_class=? WHERE user_id=? AND character_class IS NULL')->execute([$class,$user]);
        require_once __DIR__.'/Equipment.php';(new Equipment($db))->seed($user);
    }
    public static function nameHorse(PDO $db,int $user,string $name):void {
        $name=trim($name);
        if(!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} \-]{1,14}$/u',$name))throw new InvalidArgumentException('Usa entre 2 y 15 letras, números, espacios o guiones.');
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT horse_pet_id,character_class FROM world_rpg_identity WHERE user_id=? FOR UPDATE');$q->execute([$user]);$p=$q->fetch(PDO::FETCH_ASSOC);
            if(!$p||!$p['character_class'])throw new InvalidArgumentException('Elige tu clase primero.');
            if(!$p['horse_pet_id']) {
                $db->prepare("INSERT INTO users_pets(user_id,room_id,name,race,type,color,created,saddle,ride) VALUES(?,0,?,0,15,'b88a54',?,'1','0')")->execute([$user,$name,time()]);$pet=(int)$db->lastInsertId();
                $db->prepare("UPDATE world_rpg_identity SET horse_name=?,horse_pet_id=?,mount_requested=1,mount_message='' WHERE user_id=?")->execute([$name,$pet,$user]);
            }
            $db->commit();
        } catch(Throwable $e){$db->rollBack();throw $e;}
    }
    public static function mount(PDO $db,int $user,bool $mounted):void {
        $q=$db->prepare("UPDATE world_rpg_identity SET mount_requested=?,mount_message='' WHERE user_id=? AND horse_pet_id IS NOT NULL AND character_class IS NOT NULL");$q->execute([$mounted?1:0,$user]);
    }
}
