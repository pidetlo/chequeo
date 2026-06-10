<?php
namespace Opencart\Admin\Model\Extension\SaasManager\Saas;
class Customer extends \Opencart\System\Engine\Model {
    private function sid(): int { $this->load->library('saas_helper'); return (new \Opencart\System\Library\SaasHelper($this->registry))->getStoreId(); }
    public function getCustomers(array $f=[]): array {
        $sid=$this->sid();
        $sql="SELECT c.customer_id,c.firstname,c.lastname,c.email,c.telephone,c.status,c.date_added,COUNT(DISTINCT o.order_id) as total_orders,COALESCE(SUM(o.total),0) as total_spent FROM `".DB_PREFIX."customer` c LEFT JOIN `".DB_PREFIX."order` o ON o.email=c.email AND o.store_id=".$sid." AND o.order_status_id>0 WHERE c.store_id=".$sid;
        if(!empty($f['search']))$sql.=" AND (c.firstname LIKE '%".$this->db->escape($f['search'])."%' OR c.lastname LIKE '%".$this->db->escape($f['search'])."%' OR c.email LIKE '%".$this->db->escape($f['search'])."%')";
        $sql.=" GROUP BY c.customer_id ORDER BY c.date_added DESC LIMIT ".(int)($f['limit']??20)." OFFSET ".(int)($f['start']??0);
        return $this->db->query($sql)->rows;
    }
    public function getTotalCustomers(array $f=[]): int {
        $sid=$this->sid();
        $sql="SELECT COUNT(*) as total FROM `".DB_PREFIX."customer` c WHERE c.store_id=".$sid;
        if(!empty($f['search']))$sql.=" AND (c.firstname LIKE '%".$this->db->escape($f['search'])."%' OR c.email LIKE '%".$this->db->escape($f['search'])."%')";
        return (int)$this->db->query($sql)->row['total'];
    }
    public function getCustomer(int $cid): array {
        $sid=$this->sid();
        $q=$this->db->query("SELECT c.*,COUNT(DISTINCT o.order_id) as total_orders,COALESCE(SUM(o.total),0) as total_spent FROM `".DB_PREFIX."customer` c LEFT JOIN `".DB_PREFIX."order` o ON o.email=c.email AND o.store_id=".$sid." AND o.order_status_id>0 WHERE c.customer_id=".$cid." AND c.store_id=".$sid." GROUP BY c.customer_id");
        return $q->num_rows?$q->row:[];
    }
    public function getCustomerOrders(int $cid): array {
        $sid=$this->sid();$c=$this->getCustomer($cid);if(empty($c))return[];
        return $this->db->query("SELECT o.order_id,o.total,o.date_added,os.name as status_name FROM `".DB_PREFIX."order` o LEFT JOIN `".DB_PREFIX."order_status` os ON os.order_status_id=o.order_status_id AND os.language_id=2 WHERE o.email='".$this->db->escape($c['email'])."' AND o.store_id=".$sid." ORDER BY o.date_added DESC LIMIT 10")->rows;
    }
    public function toggleStatus(int $cid): bool {
        $sid=$this->sid();$q=$this->db->query("SELECT customer_id FROM `".DB_PREFIX."customer` WHERE customer_id=".$cid." AND store_id=".$sid);
        if(!$q->num_rows)return false;
        $this->db->query("UPDATE `".DB_PREFIX."customer` SET status=IF(status=1,0,1) WHERE customer_id=".$cid);return true;
    }
    public function exportCSV(): string {
        $rows=$this->getCustomers(['limit'=>1000,'start'=>0]);
        $csv="ID,Nombre,Apellido,Email,Teléfono,Pedidos,Total,Fecha
";
        foreach($rows as $r)$csv.=$r['customer_id'].',"'.$r['firstname'].'","'.$r['lastname'].'","'.$r['email'].'","'.$r['telephone'].'",'.$r['total_orders'].','.number_format((float)$r['total_spent'],2).','.date('d/m/Y',strtotime($r['date_added']))."
";
        return $csv;
    }
}
