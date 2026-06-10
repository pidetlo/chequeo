<?php
namespace Opencart\Admin\Controller\Extension\SaasManager\Event;
class SaasLogin extends \Opencart\System\Engine\Controller {
    public function after(&$route,&$args,&$output):void{
        $this->load->library('saas_helper');
        $s=new \Opencart\System\Library\SaasHelper($this->registry);
        if(!$s->isStoreOwner())return;
        $this->session->data['saas_store_id']=$s->getStoreId();
        $this->response->redirect($this->url->link('extension/saas_manager/saas/dashboard','user_token='.$this->session->data['user_token']));
    }
    public function before(&$route,&$args,&$output):void{
        if(empty($this->session->data['user_id']))return;
        $this->load->library('saas_helper');
        $s=new \Opencart\System\Library\SaasHelper($this->registry);
        if(!$s->isStoreOwner())return;
        $r=$this->request->get['route']??'';
        if(!$s->isRouteAllowed($r))$this->response->redirect($this->url->link('extension/saas_manager/saas/dashboard','user_token='.$this->session->data['user_token']));
    }
}
