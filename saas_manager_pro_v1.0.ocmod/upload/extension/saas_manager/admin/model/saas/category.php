<?php
namespace Opencart\Admin\Model\Extension\SaasManager\Saas;
class Category extends \Opencart\System\Engine\Model {
    private function sid(): int { $this->load->library('saas_helper'); return (new \Opencart\System\Library\SaasHelper($this->registry))->getStoreId(); }
    public function getCategories(array $f=[]): array {
        $sid=$this->sid();
        $sql="SELECT c.category_id,cd.name,c.image,c.status,c.sort_order,c.parent_id,pd.name as parent_name,(SELECT COUNT(*) FROM `".DB_PREFIX."product_to_category` p2c WHERE p2c.category_id=c.category_id) as total_products FROM `".DB_PREFIX."category` c LEFT JOIN `".DB_PREFIX."category_description` cd ON cd.category_id=c.category_id AND cd.language_id=2 LEFT JOIN `".DB_PREFIX."category_to_store` c2s ON c2s.category_id=c.category_id LEFT JOIN `".DB_PREFIX."category_description` pd ON pd.category_id=c.parent_id AND pd.language_id=2 WHERE c2s.store_id=".$sid;
        if(!empty($f['search']))$sql.=" AND cd.name LIKE '%".$this->db->escape($f['search'])."%'";
        $sql.=" ORDER BY cd.name ASC LIMIT ".(int)($f['limit']??50)." OFFSET ".(int)($f['start']??0);
        return $this->db->query($sql)->rows;
    }
    public function getTotalCategories(array $f=[]): int {
        $sid=$this->sid();
        $sql="SELECT COUNT(*) as total FROM `".DB_PREFIX."category` c LEFT JOIN `".DB_PREFIX."category_description` cd ON cd.category_id=c.category_id AND cd.language_id=2 LEFT JOIN `".DB_PREFIX."category_to_store` c2s ON c2s.category_id=c.category_id WHERE c2s.store_id=".$sid;
        if(!empty($f['search']))$sql.=" AND cd.name LIKE '%".$this->db->escape($f['search'])."%'";
        return (int)$this->db->query($sql)->row['total'];
    }
    public function getCategory(int $cid): array {
        $sid=$this->sid();
        $q=$this->db->query("SELECT c.*,cd.name,cd.description,cd.meta_title,cd.meta_description,cd.meta_keyword FROM `".DB_PREFIX."category` c LEFT JOIN `".DB_PREFIX."category_description` cd ON cd.category_id=c.category_id AND cd.language_id=2 LEFT JOIN `".DB_PREFIX."category_to_store` c2s ON c2s.category_id=c.category_id WHERE c.category_id=".$cid." AND c2s.store_id=".$sid);
        return $q->num_rows?$q->row:[];
    }
    public function addCategory(array $d): int {
        $sid=$this->sid();
        $this->db->query("INSERT INTO `".DB_PREFIX."category` SET parent_id='".(int)($d['parent_id']??0)."',image='".$this->db->escape($d['image']??'')."',sort_order='".(int)($d['sort_order']??0)."',status='".(int)($d['status']??1)."',date_added=NOW(),date_modified=NOW()");
        $cid=$this->db->getLastId();
        $this->db->query("INSERT INTO `".DB_PREFIX."category_description` SET category_id=".$cid.",language_id=2,name='".$this->db->escape($d['name'])."',description='".$this->db->escape($d['description']??'')."',meta_title='".$this->db->escape($d['meta_title']??$d['name'])."',meta_description='".$this->db->escape($d['meta_description']??'')."',meta_keyword='".$this->db->escape($d['meta_keyword']??'')."'");
        $this->db->query("INSERT INTO `".DB_PREFIX."category_to_store` SET category_id=".$cid.",store_id=".$sid);
        $this->db->query("INSERT INTO `".DB_PREFIX."category_path` SET category_id=".$cid.",path_id=".$cid.",level=0");
        return $cid;
    }
    public function editCategory(int $cid, array $d): bool {
        if(empty($this->getCategory($cid)))return false;
        $this->db->query("UPDATE `".DB_PREFIX."category` SET parent_id='".(int)($d['parent_id']??0)."',image='".$this->db->escape($d['image']??'')."',sort_order='".(int)($d['sort_order']??0)."',status='".(int)($d['status']??1)."',date_modified=NOW() WHERE category_id=".$cid);
        $this->db->query("UPDATE `".DB_PREFIX."category_description` SET name='".$this->db->escape($d['name'])."',description='".$this->db->escape($d['description']??'')."',meta_title='".$this->db->escape($d['meta_title']??$d['name'])."',meta_description='".$this->db->escape($d['meta_description']??'')."',meta_keyword='".$this->db->escape($d['meta_keyword']??'')."' WHERE category_id=".$cid." AND language_id=2");
        return true;
    }
    public function deleteCategory(int $cid): bool {
        if(empty($this->getCategory($cid)))return false;
        foreach(['category','category_description','category_to_store','category_path','product_to_category'] as $t)$this->db->query("DELETE FROM `".DB_PREFIX.$t."` WHERE category_id=".$cid);
        return true;
    }
    public function getCategoriesForSelect(): array {
        $sid=$this->sid();
        return $this->db->query("SELECT c.category_id,cd.name,c.parent_id FROM `".DB_PREFIX."category` c LEFT JOIN `".DB_PREFIX."category_description` cd ON cd.category_id=c.category_id AND cd.language_id=2 LEFT JOIN `".DB_PREFIX."category_to_store` c2s ON c2s.category_id=c.category_id WHERE c2s.store_id=".$sid." AND c.status=1 ORDER BY cd.name ASC")->rows;
    }
}
