<?php
/**
 * Jeel Pay Webhook Handler
 * 
 * Handles webhook notifications from Jeel Pay
 *
 * @package Jeel_Pay_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

class WC_Jeel_Pay_Webhook {
    
    /**
     * Handle incoming webhook
     */
    public function handle() {
        $raw_body = file_get_contents('php://input');
        $signature = isset($_SERVER['HTTP_X_JEEL_SIGNATURE']) ? $_SERVER['HTTP_X_JEEL_SIGNATURE'] : '';
        
        $this->log('Webhook received');
        
        // Get gateway settings
        $gateway_settings = get_option('woocommerce_jeel_pay_settings', array());
        $sandbox_mode = isset($gateway_settings['sandbox_mode']) && $gateway_settings['sandbox_mode'] === 'yes';
        
        $client_id = $sandbox_mode 
            ? (isset($gateway_settings['sandbox_client_id']) ? $gateway_settings['sandbox_client_id'] : '')
            : (isset($gateway_settings['production_client_id']) ? $gateway_settings['production_client_id'] : '');
            
        $client_secret = $sandbox_mode 
            ? (isset($gateway_settings['sandbox_client_secret']) ? $gateway_settings['sandbox_client_secret'] : '')
            : (isset($gateway_settings['production_client_secret']) ? $gateway_settings['production_client_secret'] : '');
        
        $entity_id = $sandbox_mode 
            ? (isset($gateway_settings['sandbox_entity_id']) ? $gateway_settings['sandbox_entity_id'] : '')
            : (isset($gateway_settings['production_entity_id']) ? $gateway_settings['production_entity_id'] : '');
        
        if (empty($client_secret)) {
            $this->log('Error: Client secret not configured');
            status_header(400);
            exit('Client secret not configured');
        }
        
        // Verify signature
        $api = new WC_Jeel_Pay_API($client_id, $client_secret, $entity_id, $sandbox_mode);
        
        if (!$api->verify_webhook_signature($raw_body, $signature)) {
            $this->log('Error: Invalid webhook signature');
            status_header(401);
            exit('Invalid signature');
        }
        
        $payload = json_decode($raw_body, true);
        
        if (!$payload) {
            $this->log('Error: Invalid JSON payload');
            status_header(400);
            exit('Invalid payload');
        }
        
        $this->log('Webhook payload: ' . print_r($payload, true));
        
        // Process webhook
        $this->process_webhook($payload);
        
        // Send success response
        status_header(200);
        echo json_encode(array('status' => 'success'));
        exit;
    }
    
    /**
     * Process webhook payload
     */
    private function process_webhook($payload) {
        // Extract data from payload
        $installment_request_id = isset($payload['id']) ? $payload['id'] : '';
        $status = isset($payload['status']) ? $payload['status'] : '';
        $merchant_reference = isset($payload['merchantReference']) ? $payload['merchantReference'] : '';
        $checkout_type = isset($payload['checkoutType']) ? $payload['checkoutType'] : '';
        
        if (empty($merchant_reference)) {
            $this->log('Error: No merchant reference in webhook');
            return;
        }
        
        // Find order by ID
        $order = wc_get_order($merchant_reference);
        
        if (!$order) {
            $this->log('Error: Order not found: ' . $merchant_reference);
            return;
        }
        
        // Store webhook data
        $order->update_meta_data('_jeel_webhook_status', $status);
        $order->update_meta_data('_jeel_checkout_type', $checkout_type);
        $order->update_meta_data('_jeel_last_webhook', current_time('mysql'));
        
        // Process based on status
        switch ($status) {
            case 'SUCCEEDED':
                $this->process_success($order, $payload);
                break;
                
            case 'CUSTOMER_APPROVED':
                $this->process_customer_approved($order, $payload);
                break;
                
            case 'CUSTOMER_REJECTED':
            case 'CUSTOMER_CANCELLED':
            case 'EXPIRED':
                $this->process_failure($order, $payload, $status);
                break;
                
            default:
                $this->log('Unknown status: ' . $status);
        }
        
        $order->save();
    }
    
    /**
     * Process successful payment
     */
    private function process_success($order, $payload) {
        if ($order->has_status(array('processing', 'completed'))) {
            $this->log('Order #' . $order->get_id() . ' already processed');
            return;
        }
        
        $installment_plan_id = isset($payload['installmentPlanId']) ? $payload['installmentPlanId'] : '';
        
        // Store installment plan details
        $order->update_meta_data('_jeel_installment_plan_id', $installment_plan_id);
        $order->update_meta_data('_jeel_payment_status', 'SUCCEEDED');
        
        if (isset($payload['downPayment'])) {
            $order->update_meta_data('_jeel_down_payment', $payload['downPayment']);
        }
        
        if (isset($payload['numberOfInstallments'])) {
            $order->update_meta_data('_jeel_number_of_installments', $payload['numberOfInstallments']);
        }
        
        // Mark order as processing
        $order->payment_complete();
        $order->add_order_note(
            sprintf(
                __('Jeel Pay payment completed. Installment Plan ID: %s', 'jeel-pay-woocommerce'),
                $installment_plan_id
            )
        );
        
        $this->log('Order #' . $order->get_id() . ' marked as completed');
    }
    
    /**
     * Process customer approved status
     */
    private function process_customer_approved($order, $payload) {
        $order->update_meta_data('_jeel_payment_status', 'CUSTOMER_APPROVED');
        $order->add_order_note(__('Customer approved Jeel Pay agreement. Awaiting down payment.', 'jeel-pay-woocommerce'));
        $this->log('Order #' . $order->get_id() . ' - Customer approved');
    }
    
    /**
     * Process payment failure
     */
    private function process_failure($order, $payload, $status) {
        if ($order->has_status(array('processing', 'completed'))) {
            $this->log('Order #' . $order->get_id() . ' already processed, ignoring failure status');
            return;
        }
        
        $order->update_meta_data('_jeel_payment_status', $status);
        
        $status_messages = array(
            'CUSTOMER_REJECTED' => __('Customer rejected Jeel Pay agreement', 'jeel-pay-woocommerce'),
            'CUSTOMER_CANCELLED' => __('Customer cancelled Jeel Pay checkout', 'jeel-pay-woocommerce'),
            'EXPIRED' => __('Jeel Pay installment request expired', 'jeel-pay-woocommerce'),
        );
        
        $message = isset($status_messages[$status]) ? $status_messages[$status] : __('Jeel Pay payment failed', 'jeel-pay-woocommerce');
        
        $order->update_status('failed', $message);
        $this->log('Order #' . $order->get_id() . ' - ' . $message);
    }
    
    /**
     * Log messages
     */
    private function log($message) {
        if (function_exists('wc_get_logger')) {
            $logger = wc_get_logger();
            $logger->info($message, array('source' => 'jeel-pay-webhook'));
        }
    }
}
