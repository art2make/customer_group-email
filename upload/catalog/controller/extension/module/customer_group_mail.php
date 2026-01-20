<?php
class ControllerExtensionModuleCustomerGroupMail extends Controller {
    public function sendOrderEmail(&$route, &$args, &$output) {
        // Проверяем, включен ли модуль
        if (!$this->config->get('module_customer_group_mail_status')) {
            return;
        }

        $order_id = $output; // ID созданного заказа

        // Загружаем информацию о заказе
        $this->load->model('checkout/order');
        $order_info = $this->model_checkout_order->getOrder($order_id);

        if (!$order_info) {
            return;
        }

        // Определяем email для группы покупателя
        $customer_group_id = $order_info['customer_group_id'];
        $target_email = $this->config->get('module_customer_group_mail_group_' . $customer_group_id);

        // Если email для группы не указан, используем стандартный email магазина
        if (empty($target_email)) {
            $target_email = $this->config->get('config_email');
        }

        // Отправляем email
        $this->sendOrderNotification($order_info, $target_email);
    }

    private function sendOrderNotification($order_info, $to_email) {
        $subject = 'Заказ #' . $order_info['order_id'];

        // Формируем текст письма
        $message  = "Поступил новый заказ:\n\n";
        $message .= "Номер заказа: #" . $order_info['order_id'] . "\n";
        $message .= "Дата: " . $order_info['date_added'] . "\n";
        $message .= "Имя: " . $order_info['firstname'] . " " . $order_info['lastname'] . "\n";
        $message .= "Email: " . $order_info['email'] . "\n";
        $message .= "Телефон: " . $order_info['telephone'] . "\n";
        $message .= "Сумма: " . $this->currency->format($order_info['total'], $order_info['currency_code'], $order_info['currency_value']) . "\n\n";

        // Добавляем информацию о товарах
        $this->load->model('checkout/order');
        $products = $this->model_checkout_order->getOrderProducts($order_info['order_id']);
        
        $message .= "Товары:\n";
        foreach ($products as $product) {
            $message .= "- " . $product['name'] . " x " . $product['quantity'] . " = " . $this->currency->format($product['total'], $order_info['currency_code'], $order_info['currency_value']) . "\n";
        }

        // Отправка email
        $mail = new Mail($this->config->get('config_mail_engine'));
        $mail->parameter = $this->config->get('config_mail_parameter');
        $mail->smtp_hostname = $this->config->get('config_mail_smtp_hostname');
        $mail->smtp_username = $this->config->get('config_mail_smtp_username');
        $mail->smtp_password = html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8');
        $mail->smtp_port = $this->config->get('config_mail_smtp_port');
        $mail->smtp_timeout = $this->config->get('config_mail_smtp_timeout');

        $mail->setTo($to_email);
        $mail->setFrom($this->config->get('config_email'));
        $mail->setSender(html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'));
        $mail->setSubject(html_entity_decode($subject, ENT_QUOTES, 'UTF-8'));
        $mail->setText(html_entity_decode($message, ENT_QUOTES, 'UTF-8'));
        $mail->send();
    }
}