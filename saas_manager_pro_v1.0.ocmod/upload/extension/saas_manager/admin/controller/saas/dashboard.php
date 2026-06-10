<?php
namespace Opencart\Admin\Controller\Extension\SaasManager\Saas;
class Dashboard extends \Opencart\System\Engine\Controller {
    public function index():void{
        $this->load->library('saas_helper');
        $s=new \Opencart\System\Library\SaasHelper($this->registry);
        if(!$s->isStoreOwner()){$this->response->redirect($this->url->link('common/dashboard','user_token='.$this->session->data['user_token']));return;}
        $this->document->setTitle('Mi Panel');
        $t=$this->session->data['user_token'];$stats=$s->getDashboardStats();
        $cl=[];$cs=[];$co=[];
        foreach($stats['chart'] as $r){$cl[]=date('d/m',strtotime($r['fecha']));$cs[]=round((float)$r['ventas'],2);$co[]=(int)$r['pedidos'];}
        $data=['user_token'=>$t,'store'=>$s->getCurrentStore(),'today_sales'=>$s->formatCurrency($stats['today_sales']),'month_sales'=>$s->formatCurrency($stats['month_sales']),'today_orders'=>$stats['today_orders'],'month_orders'=>$stats['month_orders'],'total_products'=>$stats['total_products'],'total_customers'=>$stats['total_customers'],'pending_orders'=>$stats['pending_orders'],'out_of_stock'=>$stats['out_of_stock'],'last_orders'=>$stats['last_orders'],'top_products'=>$stats['top_products'],'chart_labels'=>json_encode($cl),'chart_sales'=>json_encode($cs),'chart_orders'=>json_encode($co),'link_dashboard'=>$this->url->link('extension/saas_manager/saas/dashboard','user_token='.$t),'link_products'=>$this->url->link('extension/saas_manager/saas/product','user_token='.$t),'link_categories'=>$this->url->link('extension/saas_manager/saas/category','user_token='.$t),'link_orders'=>$this->url->link('extension/saas_manager/saas/order','user_token='.$t),'link_customers'=>$this->url->link('extension/saas_manager/saas/customer','user_token='.$t),'link_report'=>$this->url->link('extension/saas_manager/saas/report','user_token='.$t),'link_profile'=>$this->url->link('extension/saas_manager/saas/profile','user_token='.$t),'link_design'=>$this->url->link('extension/saas_manager/saas/design','user_token='.$t),'link_store'=>$s->getCurrentStore()['url']??'#','link_logout'=>$this->url->link('common/logout','user_token='.$t)];
        $this->response->setOutput($this->load->view('extension/saas_manager/saas/dashboard',$data));
    }
}
