<?php
namespace Opencart\Admin\Model\Extension\SaasManager\Saas;
class Profile extends \Opencart\System\Engine\Model {
    private function saas(): \Opencart\System\Library\SaasHelper { $this->load->library('saas_helper'); return new \Opencart\System\Library\SaasHelper($this->registry); }
    public function saveProfile(array $d): void {
        $saas=$this->saas();$sid=$saas->getStoreId();
        foreach(['config_name'=>$d['store_name']??'','config_owner'=>$d['store_owner']??'','config_address'=>$d['store_address']??'','config_email'=>$d['store_email']??'','config_telephone'=>$d['store_telephone']??'','config_meta_title'=>$d['meta_title']??'','config_meta_description'=>$d['meta_description']??'','saas_whatsapp'=>$d['whatsapp']??'','saas_instagram'=>$d['instagram']??'','saas_facebook'=>$d['facebook']??'','saas_tiktok'=>$d['tiktok']??'','saas_google_analytics'=>$d['google_analytics']??'','saas_facebook_pixel'=>$d['facebook_pixel']??'','saas_schedule'=>$d['schedule']??'','saas_whatsapp_message'=>$d['whatsapp_message']??''] as $k=>$v)$saas->saveSetting($k,$v);
        $this->db->query("UPDATE `".DB_PREFIX."store` SET name='".$this->db->escape($d['store_name']??'')."' WHERE store_id=".$sid);
    }
    public function saveDesign(array $d): void {
        $saas=$this->saas();$sid=$saas->getStoreId();
        foreach(['config_logo'=>$d['logo']??'','config_image'=>$d['banner']??'','config_theme'=>$d['theme']??'basic','saas_color_primary'=>$d['color_primary']??'#F97316','saas_color_secondary'=>$d['color_secondary']??'#1E3A5F','saas_color_bg'=>$d['color_bg']??'#FFFFFF','saas_font'=>$d['font']??'Inter','saas_custom_css'=>$d['custom_css']??''] as $k=>$v)$saas->saveSetting($k,$v);
        $this->db->query("UPDATE `".DB_PREFIX."setting` SET value='".$this->db->escape($d['theme']??'basic')."' WHERE store_id=".$sid." AND `key`='config_theme'");
    }
    public function getThemes(): array { return [['code'=>'basic','name'=>'Básico','icon'=>'🏪','desc'=>'Tema general'],['code'=>'repuestos','name'=>'Repuestos Auto','icon'=>'🔧','desc'=>'Para repuestos'],['code'=>'restaurant','name'=>'Restaurant','icon'=>'🍽','desc'=>'Para comida'],['code'=>'belleza','name'=>'Belleza','icon'=>'💄','desc'=>'Para belleza']]; }
    public function getFonts(): array { return ['Inter'=>'Inter (Moderna)','Roboto'=>'Roboto (Limpia)','Playfair+Display'=>'Playfair (Elegante)','Montserrat'=>'Montserrat (Bold)','Lato'=>'Lato (Legible)','Poppins'=>'Poppins (Amigable)']; }
}
