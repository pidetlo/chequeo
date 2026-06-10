<?php
namespace Opencart\Admin\Model\Extension\SaasManager\Saas;
class Report extends \Opencart\System\Engine\Model {
    private function sid(): int { $this->load->library('saas_helper'); return (new \Opencart\System\Library\SaasHelper($this->registry))->getStoreId(); }
    public function getSummary(string $df, string $dt): array {
        $sid=$this->sid();
        $q=$this->db->query("SELECT COUNT(*) as total_orders,COALESCE(SUM(total),0) as total_revenue,COALESCE(AVG(total),0) as avg_order,COUNT(DISTINCT email) as unique_customers FROM `".DB_PREFIX."order` WHERE store_id=".$sid." AND order_status_id>0 AND DATE(date_added)>='".$this->db->escape($df)."' AND DATE(date_added)<='".$this->db->escape($dt)."'");
        $s=$q->row;
        $days=(strtotime($dt)-strtotime($df))/86400+1;$pf=date('Y-m-d',strtotime($df)-($days*86400));$pt=date('Y-m-d',strtotime($df)-86400);
        $p=$this->db->query("SELECT COALESCE(SUM(total),0) as tr,COUNT(*) as to2 FROM `".DB_PREFIX."order` WHERE store_id=".$sid." AND order_status_id>0 AND DATE(date_added)>='".$pf."' AND DATE(date_added)<='".$pt."'")->row;
        $s['revenue_change']=$p['tr']>0?round((($s['total_revenue']-$p['tr'])/$p['tr'])*100,1):0;
        $s['orders_change']=$p['to2']>0?round((($s['total_orders']-$p['to2'])/$p['to2'])*100,1):0;
        return $s;
    }
    public function getSalesByDay(string $df, string $dt): array { $sid=$this->sid(); return $this->db->query("SELECT DATE(date_added) as fecha,COUNT(*) as pedidos,COALESCE(SUM(total),0) as ventas FROM `".DB_PREFIX."order` WHERE store_id=".$sid." AND order_status_id>0 AND DATE(date_added)>='".$this->db->escape($df)."' AND DATE(date_added)<='".$this->db->escape($dt)."' GROUP BY DATE(date_added) ORDER BY fecha ASC")->rows; }
    public function getSalesByMonth(int $year): array { $sid=$this->sid(); return $this->db->query("SELECT MONTH(date_added) as mes,COALESCE(SUM(total),0) as ventas,COUNT(*) as pedidos FROM `".DB_PREFIX."order` WHERE store_id=".$sid." AND order_status_id>0 AND YEAR(date_added)=".(int)$year." GROUP BY MONTH(date_added) ORDER BY mes ASC")->rows; }
    public function getTopProducts(string $df, string $dt, int $limit=10): array { $sid=$this->sid(); return $this->db->query("SELECT op.product_id,pd.name as product_name,SUM(op.quantity) as total_vendidos,SUM(op.total) as total_ingresos,COUNT(DISTINCT op.order_id) as total_pedidos FROM `".DB_PREFIX."order_product` op LEFT JOIN `".DB_PREFIX."order` o ON o.order_id=op.order_id LEFT JOIN `".DB_PREFIX."product_description` pd ON pd.product_id=op.product_id AND pd.language_id=2 WHERE o.store_id=".$sid." AND o.order_status_id>0 AND DATE(o.date_added)>='".$this->db->escape($df)."' AND DATE(o.date_added)<='".$this->db->escape($dt)."' GROUP BY op.product_id ORDER BY total_vendidos DESC LIMIT ".$limit)->rows; }
    public function getTopCategories(string $df, string $dt): array { $sid=$this->sid(); return $this->db->query("SELECT cd.name as category_name,SUM(op.quantity) as total_vendidos,COALESCE(SUM(op.total),0) as total_ingresos FROM `".DB_PREFIX."order_product` op LEFT JOIN `".DB_PREFIX."order` o ON o.order_id=op.order_id LEFT JOIN `".DB_PREFIX."product_to_category` p2c ON p2c.product_id=op.product_id LEFT JOIN `".DB_PREFIX."category_description` cd ON cd.category_id=p2c.category_id AND cd.language_id=2 LEFT JOIN `".DB_PREFIX."category_to_store` c2s ON c2s.category_id=p2c.category_id WHERE o.store_id=".$sid." AND o.order_status_id>0 AND c2s.store_id=".$sid." AND DATE(o.date_added)>='".$this->db->escape($df)."' AND DATE(o.date_added)<='".$this->db->escape($dt)."' GROUP BY p2c.category_id ORDER BY total_ingresos DESC LIMIT 8")->rows; }
    public function getTopCustomers(string $df, string $dt, int $limit=10): array { $sid=$this->sid(); return $this->db->query("SELECT o.firstname,o.lastname,o.email,COUNT(*) as total_pedidos,COALESCE(SUM(o.total),0) as total_gastado FROM `".DB_PREFIX."order` o WHERE o.store_id=".$sid." AND o.order_status_id>0 AND DATE(o.date_added)>='".$this->db->escape($df)."' AND DATE(o.date_added)<='".$this->db->escape($dt)."' GROUP BY o.email ORDER BY total_gastado DESC LIMIT ".$limit)->rows; }
    public function getOrdersByStatus(string $df, string $dt): array { $sid=$this->sid(); return $this->db->query("SELECT os.name as estado,COUNT(*) as total,COALESCE(SUM(o.total),0) as monto FROM `".DB_PREFIX."order` o LEFT JOIN `".DB_PREFIX."order_status` os ON os.order_status_id=o.order_status_id AND os.language_id=2 WHERE o.store_id=".$sid." AND DATE(o.date_added)>='".$this->db->escape($df)."' AND DATE(o.date_added)<='".$this->db->escape($dt)."' GROUP BY o.order_status_id ORDER BY total DESC")->rows; }
    public function exportSalesCSV(string $df, string $dt): string {
        $rows=$this->getTopProducts($df,$dt,1000);$csv="Producto,Unidades,Ingresos,Pedidos
";
        foreach($rows as $r)$csv.='"'.str_replace('"','""',$r['product_name']).'",'.$r['total_vendidos'].','.number_format((float)$r['total_ingresos'],2).','.$r['total_pedidos']."
";
        return $csv;
    }
}
