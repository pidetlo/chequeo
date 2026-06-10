<?php
namespace Opencart\Admin\Model\Extension\SaasManager\Saas;
class Product extends \Opencart\System\Engine\Model {
    private function sid(): int { $this->load->library('saas_helper'); return (new \Opencart\System\Library\SaasHelper($this->registry))->getStoreId(); }
    public function getProducts(array $f=[]): array {
        $sid=$this->sid();
        $sql="SELECT p.product_id,pd.name,p.model,p.sku,p.price,p.quantity,p.status,p.image,GROUP_CONCAT(DISTINCT cd.name SEPARATOR ', ') as categories FROM `".DB_PREFIX."product` p LEFT JOIN `".DB_PREFIX."product_description` pd ON pd.product_id=p.product_id AND pd.language_id=2 LEFT JOIN `".DB_PREFIX."product_to_store` p2s ON p2s.product_id=p.product_id LEFT JOIN `".DB_PREFIX."product_to_category` p2c ON p2c.product_id=p.product_id LEFT JOIN `".DB_PREFIX."category_description` cd ON cd.category_id=p2c.category_id AND cd.language_id=2 WHERE p2s.store_id=".$sid;
        if(!empty($f['search']))$sql.=" AND (pd.name LIKE '%".$this->db->escape($f['search'])."%' OR p.model LIKE '%".$this->db->escape($f['search'])."%')";
        if(isset($f['status'])&&$f['status']!=='')$sql.=" AND p.status=".(int)$f['status'];
        if(!empty($f['category_id']))$sql.=" AND p2c.category_id=".(int)$f['category_id'];
        $sql.=" GROUP BY p.product_id ORDER BY pd.name ASC LIMIT ".(int)($f['limit']??20)." OFFSET ".(int)($f['start']??0);
        return $this->db->query($sql)->rows;
    }
    public function getTotalProducts(array $f=[]): int {
        $sid=$this->sid();
        $sql="SELECT COUNT(DISTINCT p.product_id) as total FROM `".DB_PREFIX."product` p LEFT JOIN `".DB_PREFIX."product_description` pd ON pd.product_id=p.product_id AND pd.language_id=2 LEFT JOIN `".DB_PREFIX."product_to_store` p2s ON p2s.product_id=p.product_id WHERE p2s.store_id=".$sid;
        if(!empty($f['search']))$sql.=" AND pd.name LIKE '%".$this->db->escape($f['search'])."%'";
        if(isset($f['status'])&&$f['status']!=='')$sql.=" AND p.status=".(int)$f['status'];
        return (int)$this->db->query($sql)->row['total'];
    }
    public function getProduct(int $pid): array {
        $sid=$this->sid();
        $q=$this->db->query("SELECT p.*,pd.name,pd.description,pd.meta_title,pd.meta_description,pd.meta_keyword FROM `".DB_PREFIX."product` p LEFT JOIN `".DB_PREFIX."product_description` pd ON pd.product_id=p.product_id AND pd.language_id=2 LEFT JOIN `".DB_PREFIX."product_to_store` p2s ON p2s.product_id=p.product_id WHERE p.product_id=".$pid." AND p2s.store_id=".$sid);
        return $q->num_rows?$q->row:[];
    }
    public function getProductCategories(int $pid): array { return array_column($this->db->query("SELECT category_id FROM `".DB_PREFIX."product_to_category` WHERE product_id=".$pid)->rows,'category_id'); }
    public function getProductImages(int $pid): array { return $this->db->query("SELECT * FROM `".DB_PREFIX."product_image` WHERE product_id=".$pid." ORDER BY sort_order ASC")->rows; }
    public function addProduct(array $d): int {
        $sid=$this->sid();
        $this->db->query("INSERT INTO `".DB_PREFIX."product` SET model='".$this->db->escape($d['model']??'')."',sku='".$this->db->escape($d['sku']??'')."',price='".(float)($d['price']??0)."',quantity='".(int)($d['quantity']??0)."',minimum='".(int)($d['minimum']??1)."',status='".(int)($d['status']??1)."',image='".$this->db->escape($d['image']??'')."',tax_class_id='0',weight='0',date_available=NOW(),date_added=NOW(),date_modified=NOW()");
        $pid=$this->db->getLastId();
        $this->db->query("INSERT INTO `".DB_PREFIX."product_description` SET product_id=".$pid.",language_id=2,name='".$this->db->escape($d['name'])."',description='".$this->db->escape($d['description']??'')."',meta_title='".$this->db->escape($d['meta_title']??$d['name'])."',meta_description='".$this->db->escape($d['meta_description']??'')."',meta_keyword='".$this->db->escape($d['meta_keyword']??'')."',tag=''");
        $this->db->query("INSERT INTO `".DB_PREFIX."product_to_store` SET product_id=".$pid.",store_id=".$sid);
        if(!empty($d['categories']))foreach($d['categories'] as $cid)$this->db->query("INSERT INTO `".DB_PREFIX."product_to_category` SET product_id=".$pid.",category_id=".(int)$cid);
        if(!empty($d['seo_url']))$this->db->query("INSERT IGNORE INTO `".DB_PREFIX."seo_url` SET store_id=".$sid.",language_id=2,`key`='product_id',value='".$pid."',keyword='".$this->db->escape($d['seo_url'])."'");
        return $pid;
    }
    public function editProduct(int $pid, array $d): bool {
        if(empty($this->getProduct($pid)))return false;
        $this->db->query("UPDATE `".DB_PREFIX."product` SET model='".$this->db->escape($d['model']??'')."',sku='".$this->db->escape($d['sku']??'')."',price='".(float)($d['price']??0)."',quantity='".(int)($d['quantity']??0)."',status='".(int)($d['status']??1)."',image='".$this->db->escape($d['image']??'')."',date_modified=NOW() WHERE product_id=".$pid);
        $this->db->query("UPDATE `".DB_PREFIX."product_description` SET name='".$this->db->escape($d['name'])."',description='".$this->db->escape($d['description']??'')."',meta_title='".$this->db->escape($d['meta_title']??$d['name'])."',meta_description='".$this->db->escape($d['meta_description']??'')."' WHERE product_id=".$pid." AND language_id=2");
        $this->db->query("DELETE FROM `".DB_PREFIX."product_to_category` WHERE product_id=".$pid);
        if(!empty($d['categories']))foreach($d['categories'] as $cid)$this->db->query("INSERT INTO `".DB_PREFIX."product_to_category` SET product_id=".$pid.",category_id=".(int)$cid);
        return true;
    }
    public function deleteProduct(int $pid): bool {
        if(empty($this->getProduct($pid)))return false;
        foreach(['product','product_description','product_to_store','product_to_category','product_image'] as $t)$this->db->query("DELETE FROM `".DB_PREFIX.$t."` WHERE product_id=".$pid);
        return true;
    }
    public function toggleStatus(int $pid): bool {
        if(empty($this->getProduct($pid)))return false;
        $this->db->query("UPDATE `".DB_PREFIX."product` SET status=IF(status=1,0,1) WHERE product_id=".$pid);
        return true;
    }
}
