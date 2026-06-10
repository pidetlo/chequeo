<?php
namespace Opencart\Admin\Controller\Extension\SaasManager\Module;
class SaasManager extends \Opencart\System\Engine\Controller {
    public function index():void{
        $this->load->language('extension/saas_manager/module/saas_manager');
        $this->document->setTitle('SaaS Manager Pro');
        $this->load->model('setting/setting');
        if($this->request->server['REQUEST_METHOD']==='POST'){
            $this->model_setting_setting->editSetting('module_saas_manager',$this->request->post);
            $this->session->data['success']='Configuración guardada.';
            $this->response->redirect($this->url->link('marketplace/extension','user_token='.$this->session->data['user_token'].'&type=module'));
        }
        $data['action']=$this->url->link('extension/saas_manager/module/saas_manager','user_token='.$this->session->data['user_token']);
        $data['cancel']=$this->url->link('marketplace/extension','user_token='.$this->session->data['user_token'].'&type=module');
        $data['user_token']=$this->session->data['user_token'];
        $data['module_saas_manager_status']=$this->config->get('module_saas_manager_status');
        $this->response->setOutput($this->load->view('extension/saas_manager/module/saas_manager',$data));
    }
    public function install():void{
        $this->load->model('setting/event');
        $this->load->model('setting/setting');
        $this->load->model('user/user_group');
        $this->model_setting_event->addEvent(['code'=>'saas_manager_after_login','description'=>'SaaS: redirige Store Owner','trigger'=>'admin/controller/common/login/after','action'=>'extension/saas_manager/event/saas_login.after','status'=>1,'sort_order'=>1]);
        $this->model_setting_event->addEvent(['code'=>'saas_manager_before_route','description'=>'SaaS: restringe rutas','trigger'=>'admin/*/before','action'=>'extension/saas_manager/event/saas_login.before','status'=>1,'sort_order'=>1]);
        $this->model_setting_setting->editSetting('module_saas_manager',['module_saas_manager_status'=>1]);
        $routes=['extension/saas_manager/module/saas_manager','extension/saas_manager/saas/dashboard','extension/saas_manager/saas/product','extension/saas_manager/saas/category','extension/saas_manager/saas/order','extension/saas_manager/saas/customer','extension/saas_manager/saas/report','extension/saas_manager/saas/profile','extension/saas_manager/saas/design'];
        foreach($routes as $r){$this->model_user_user_group->addPermission(1,'access',$r);$this->model_user_user_group->addPermission(1,'modify',$r);}
        $chk=$this->db->query("SHOW COLUMNS FROM `".DB_PREFIX."user` LIKE 'store_id'");
        if(!$chk->num_rows)$this->db->query("ALTER TABLE `".DB_PREFIX."user` ADD COLUMN `store_id` INT DEFAULT 0 AFTER `user_group_id`");
        $cg=$this->db->query("SELECT user_group_id FROM `".DB_PREFIX."user_group` WHERE user_group_id=11");
        if(!$cg->num_rows){
            $p=json_encode(['access'=>['extension/saas_manager/saas/dashboard','extension/saas_manager/saas/product','extension/saas_manager/saas/category','extension/saas_manager/saas/order','extension/saas_manager/saas/customer','extension/saas_manager/saas/report','extension/saas_manager/saas/profile','extension/saas_manager/saas/design','common/dashboard','common/login','common/logout'],'modify'=>['extension/saas_manager/saas/dashboard','extension/saas_manager/saas/product','extension/saas_manager/saas/category','extension/saas_manager/saas/order','extension/saas_manager/saas/customer','extension/saas_manager/saas/report','extension/saas_manager/saas/profile','extension/saas_manager/saas/design']]);
            $this->db->query("INSERT INTO `".DB_PREFIX."user_group`(user_group_id,name,permission) VALUES(11,'Store Owner','".$this->db->escape($p)."') ON DUPLICATE KEY UPDATE permission=VALUES(permission)");
        }
    }
    public function uninstall():void{
        $this->load->model('setting/event');
        $this->load->model('setting/setting');
        $this->model_setting_event->deleteEventByCode('saas_manager_after_login');
        $this->model_setting_event->deleteEventByCode('saas_manager_before_route');
        $this->model_setting_setting->deleteSetting('module_saas_manager');
    }
}
