<?php
namespace Opencart\System\Library;
class SaasHelper {
    private $registry,$db,$session;
    private static $cache=[];
    public function __construct($r){$this->registry=$r;$this->db=$r->get('db');$this->session=$r->get('session');}
    public function getCurrentUser():array{
        if(!isset($this->session->data['user_id']))return[];
        $uid=(int)$this->session->data['user_id'];
        if(isset(self::$cache[$uid]))return self::$cache[$uid];
        $q=$this->db->query("SELECT user_id,user_group_id,store_id,username,firstname,lastname,email FROM `".DB_PREFIX."user` WHERE user_id=".$uid);
        if(!$q->num_rows)return[];
        self::$cache[$uid]=$q->row;return $q->row;
    }
    public function isStoreOwner():bool{$u=$this->getCurrentUser();return!empty($u)&&(int)$u['user_group_id']===11;}
    public function isSuperAdmin():bool{$u=$this->getCurrentUser();return!empty($u)&&(int)$u['user_group_id']===1;}
    public function getStoreId():int{if($this->isSuperAdmin())return(int)($this->session->data['store_id']??0);$u=$this->getCurrentUser();return(int)($u['store_id']??0);}
    public function getCurrentStore():array{
        $sid=$this->getStoreId();
        $q=$this->db->query("SELECT s.store_id,s.name,s.url,MAX(CASE WHEN st.`key`='config_owner' THEN st.value END) as owner,MAX(CASE WHEN st.`key`='config_email' THEN st.value END) as email,MAX(CASE WHEN st.`key`='config_telephone' THEN st.value END) as telephone,MAX(CASE WHEN st.`key`='config_logo' THEN st.value END) as logo,MAX(CASE WHEN st.`key`='config_theme' THEN st.value END) as theme,MAX(CASE WHEN st.`key`='saas_color_primary' THEN st.value END) as color_primary,MAX(CASE WHEN st.`key`='saas_color_secondary' THEN st.value END) as color_secondary,MAX(CASE WHEN st.`key`='saas_whatsapp' THEN st.value END) as whatsapp,MAX(CASE WHEN st.`key`='saas_plan' THEN st.value END) as plan FROM `".DB_PREFIX."store` s LEFT JOIN `".DB_PREFIX."setting` st ON st.store_id=s.store_id WHERE s.store_id=".$sid." GROUP BY s.store_id");
        return $q->num_rows?$q->row:[];
    }
    public function isRouteAllowed(string $route):bool{
        $allowed=['common/dashboard','common/login','common/logout','common/profile','extension/saas_manager/saas/dashboard','extension/saas_manager/saas/product','extension/saas_manager/saas/category','extension/saas_manager/saas/order','extension/saas_manager/saas/customer','extension/saas_manager/saas/report','extension/saas_manager/saas/profile','extension/saas_manager/saas/design','error/not_found','error/permission'];
        foreach($allowed as $a){if(strpos($route,$a)===0)return true;}return false;
    }
    public function saveSetting(string $key,string $value):void{
        $sid=$this->getStoreId();
        $c=$this->db->query("SELECT setting_id FROM `".DB_PREFIX."setting` WHERE store_id=".$sid." AND `key`='".$this->db->escape($key)."'");
        if($c->num_rows)$this->db->query("UPDATE `".DB_PREFIX."setting` SET value='".$this->db->escape($value)."' WHERE store_id=".$sid." AND `key`='".$this->db->escape($key)."'");
        else $this->db->query("INSERT INTO `".DB_PREFIX."setting`(store_id,code,`key`,value,serialized)VALUES(".$sid.",'config','".$this->db->escape($key)."','".$this->db->escape($value)."',0)");
    }
    public function getSetting(string $key,string $default=''):string{$sid=$this->getStoreId();$q=$this->db->query("SELECT value FROM `".DB_PREFIX."setting` WHERE store_id=".$sid." AND `key`='".$this->db->escape($key)."'");return $q->num_rows?$q->row['value']:$default;}
    public function formatCurrency(float $amount):string{return $this->getSetting('config_currency','USD').' '.number_format($amount,2,',','.');}
    public function getDashboardStats():array{
        $sid=$this->getStoreId();$s=[];
        $t=$this->db->query("SELECT COUNT(*) as o,COALESCE(SUM(total),0) as sv FROM `".DB_PREFIX."order` WHERE store_id=".$sid." AND DATE(date_added)=CURDATE() AND order_status_id>0");$s['today_orders']=(int)$t->row['o'];$s['today_sales']=(float)$t->row['sv'];
        $m=$this->db->query("SELECT COUNT(*) as o,COALESCE(SUM(total),0) as sv FROM `".DB_PREFIX."order` WHERE store_id=".$sid." AND MONTH(date_added)=MONTH(CURDATE()) AND YEAR(date_added)=YEAR(CURDATE()) AND order_status_id>0");$s['month_orders']=(int)$m->row['o'];$s['month_sales']=(float)$m->row['sv'];
        $p=$this->db->query("SELECT COUNT(DISTINCT p.product_id) as t FROM `".DB_PREFIX."product` p LEFT JOIN `".DB_PREFIX."product_to_store` p2s ON p2s.product_id=p.product_id WHERE p2s.store_id=".$sid);$s['total_products']=(int)$p->row['t'];
        $c=$this->db->query("SELECT COUNT(*) as t FROM `".DB_PREFIX."customer` WHERE store_id=".$sid);$s['total_customers']=(int)$c->row['t'];
        $pe=$this->db->query("SELECT COUNT(*) as t FROM `".DB_PREFIX."order` WHERE store_id=".$sid." AND order_status_id=1");$s['pending_orders']=(int)$pe->row['t'];
        $ns=$this->db->query("SELECT COUNT(DISTINCT p.product_id) as t FROM `".DB_PREFIX."product` p LEFT JOIN `".DB_PREFIX."product_to_store` p2s ON p2s.product_id=p.product_id WHERE p2s.store_id=".$sid." AND p.quantity<=0");$s['out_of_stock']=(int)$ns->row['t'];
        $ch=$this->db->query("SELECT DATE(date_added) as fecha,COUNT(*) as pedidos,COALESCE(SUM(total),0) as ventas FROM `".DB_PREFIX."order` WHERE store_id=".$sid." AND date_added>=DATE_SUB(CURDATE(),INTERVAL 30 DAY) AND order_status_id>0 GROUP BY DATE(date_added) ORDER BY fecha ASC");$s['chart']=$ch->rows;
        $lo=$this->db->query("SELECT o.order_id,o.firstname,o.lastname,o.total,o.date_added,os.name as status FROM `".DB_PREFIX."order` o LEFT JOIN `".DB_PREFIX."order_status` os ON os.order_status_id=o.order_status_id AND os.language_id=2 WHERE o.store_id=".$sid." AND o.order_status_id>0 ORDER BY o.date_added DESC LIMIT 5");$s['last_orders']=$lo->rows;
        $tp=$this->db->query("SELECT pd.name,SUM(op.quantity) as vendidos,SUM(op.total) as ingresos FROM `".DB_PREFIX."order_product` op LEFT JOIN `".DB_PREFIX."order` o ON o.order_id=op.order_id LEFT JOIN `".DB_PREFIX."product_description` pd ON pd.product_id=op.product_id AND pd.language_id=2 WHERE o.store_id=".$sid." AND o.order_status_id>0 AND o.date_added>=DATE_SUB(CURDATE(),INTERVAL 30 DAY) GROUP BY op.product_id ORDER BY vendidos DESC LIMIT 5");$s['top_products']=$tp->rows;
        return $s;
    }
}
