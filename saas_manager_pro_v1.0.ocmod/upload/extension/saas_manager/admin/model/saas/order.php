<?php
namespace Opencart\Admin\Model\Extension\SaasManager\Saas;
class Order extends \Opencart\System\Engine\Model {
    private function sid(): int { $this->load->library('saas_helper'); return (new \Opencart\System\Library\SaasHelper($this->registry))->getStoreId(); }
    public function getOrders(array $f=[]): array {
        $sid=$this->sid();
        $sql="SELECT o.order_id,o.firstname,o.lastname,o.email,o.telephone,o.total,o.date_added,o.order_status_id,os.name as status_name,COUNT(op.order_product_id) as total_products FROM `".DB_PREFIX."order` o LEFT JOIN `".DB_PREFIX."order_status` os ON os.order_status_id=o.order_status_id AND os.language_id=2 LEFT JOIN `".DB_PREFIX."order_product` op ON op.order_id=o.order_id WHERE o.store_id=".$sid;
        if(!empty($f['search']))$sql.=" AND (o.firstname LIKE '%".$this->db->escape($f['search'])."%' OR o.lastname LIKE '%".$this->db->escape($f['search'])."%' OR o.email LIKE '%".$this->db->escape($f['search'])."%' OR o.order_id='".(int)$f['search']."')";
        if(!empty($f['status_id']))$sql.=" AND o.order_status_id=".(int)$f['status_id'];
        if(!empty($f['date_from']))$sql.=" AND DATE(o.date_added)>='".$this->db->escape($f['date_from'])."'";
        if(!empty($f['date_to']))$sql.=" AND DATE(o.date_added)<='".$this->db->escape($f['date_to'])."'";
        $sql.=" GROUP BY o.order_id ORDER BY o.date_added DESC LIMIT ".(int)($f['limit']??20)." OFFSET ".(int)($f['start']??0);
        return $this->db->query($sql)->rows;
    }
    public function getTotalOrders(array $f=[]): int {
        $sid=$this->sid();
        $sql="SELECT COUNT(*) as total FROM `".DB_PREFIX."order` o WHERE o.store_id=".$sid;
        if(!empty($f['search']))$sql.=" AND (o.firstname LIKE '%".$this->db->escape($f['search'])."%' OR o.order_id='".(int)$f['search']."')";
        if(!empty($f['status_id']))$sql.=" AND o.order_status_id=".(int)$f['status_id'];
        return (int)$this->db->query($sql)->row['total'];
    }
    public function getOrder(int $oid): array {
        $sid=$this->sid();
        $q=$this->db->query("SELECT o.*,os.name as status_name FROM `".DB_PREFIX."order` o LEFT JOIN `".DB_PREFIX."order_status` os ON os.order_status_id=o.order_status_id AND os.language_id=2 WHERE o.order_id=".$oid." AND o.store_id=".$sid);
        return $q->num_rows?$q->row:[];
    }
    public function getOrderProducts(int $oid): array { return $this->db->query("SELECT * FROM `".DB_PREFIX."order_product` WHERE order_id=".$oid)->rows; }
    public function getOrderHistory(int $oid): array { return $this->db->query("SELECT oh.*,os.name as status_name FROM `".DB_PREFIX."order_history` oh LEFT JOIN `".DB_PREFIX."order_status` os ON os.order_status_id=oh.order_status_id AND os.language_id=2 WHERE oh.order_id=".$oid." ORDER BY oh.date_added DESC")->rows; }
    public function updateOrderStatus(int $oid, int $sid, string $comment='', bool $notify=false): bool {
        if(empty($this->getOrder($oid)))return false;
        $this->db->query("UPDATE `".DB_PREFIX."order` SET order_status_id=".$sid.",date_modified=NOW() WHERE order_id=".$oid);
        $this->db->query("INSERT INTO `".DB_PREFIX."order_history` SET order_id=".$oid.",order_status_id=".$sid.",notify='".(int)$notify."',comment='".$this->db->escape($comment)."',date_added=NOW()");
        return true;
    }
    public function getOrderStatuses(): array { return $this->db->query("SELECT order_status_id,name FROM `".DB_PREFIX."order_status` WHERE language_id=2 ORDER BY name ASC")->rows; }
    public function exportCSV(): string {
        $rows=$this->getOrders(['limit'=>1000,'start'=>0]);
        $csv="Pedido,Cliente,Email,Total,Estado,Fecha
";
        foreach($rows as $r)$csv.='#'.$r['order_id'].',"'.$r['firstname'].' '.$r['lastname'].'","'.$r['email'].'",'.$r['total'].',"'.($r['status_name']??'').'",'.date('d/m/Y H:i',strtotime($r['date_added']))."
";
        return $csv;
    }
}
