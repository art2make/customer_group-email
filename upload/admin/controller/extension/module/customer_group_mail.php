<?php
class ControllerExtensionModuleCustomerGroupMail extends Controller {
    private $error = array();

    public function install() {
        // Добавляем событие для отправки email при создании заказа
        $this->load->model('setting/event');
        $this->model_setting_event->addEvent('customer_group_mail', 'catalog/model/checkout/order/addOrder/after', 'extension/module/customer_group_mail/sendOrderEmail');
    }

    public function uninstall() {
        // Удаляем событие при удалении модуля
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('customer_group_mail');
    }

    public function index() {
        $this->load->language('extension/module/customer_group_mail');

        $this->document->setTitle($this->language->get('heading_title'));

        $this->load->model('setting/setting');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            $this->model_setting_setting->editSetting('module_customer_group_mail', $this->request->post);
            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
        }

        if (isset($this->error['warning'])) {
            $data['error_warning'] = $this->error['warning'];
        } else {
            $data['error_warning'] = '';
        }

        $data['breadcrumbs'] = array();

        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
        );

        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
        );

        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/module/customer_group_mail', 'user_token=' . $this->session->data['user_token'], true)
        );

        $data['action'] = $this->url->link('extension/module/customer_group_mail', 'user_token=' . $this->session->data['user_token'], true);
        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

        // Загрузка настроек
        if (isset($this->request->post['module_customer_group_mail_status'])) {
            $data['module_customer_group_mail_status'] = $this->request->post['module_customer_group_mail_status'];
        } else {
            $data['module_customer_group_mail_status'] = $this->config->get('module_customer_group_mail_status');
        }

        // Загрузка email для групп
        $this->load->model('customer/customer_group');
        $customer_groups = $this->model_customer_customer_group->getCustomerGroups();

        $data['customer_groups'] = array();

        foreach ($customer_groups as $customer_group) {
            $email_key = 'module_customer_group_mail_group_' . $customer_group['customer_group_id'];
            
            if (isset($this->request->post[$email_key])) {
                $email = $this->request->post[$email_key];
            } else {
                $email = $this->config->get($email_key);
            }

            $data['customer_groups'][] = array(
                'customer_group_id' => $customer_group['customer_group_id'],
                'name'              => $customer_group['name'],
                'email'             => $email
            );
        }

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/module/customer_group_mail', $data));
    }

    protected function validate() {
        if (!$this->user->hasPermission('modify', 'extension/module/customer_group_mail')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }

        return !$this->error;
    }
}