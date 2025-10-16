<?php
/**
 * Plugin Name: Jeel Pay for WooCommerce
 * Plugin URI: https://jeel.co
 * Description: Accept installment payments through Jeel Pay - Study Now Pay Later platform for educational institutions
 * Version: 1.0.0
 * Author: Jeel Pay
 * Author URI: https://jeel.co
 * Text Domain: jeel-pay-woocommerce
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 *
 * @package Jeel_Pay_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('JEEL_PAY_VERSION', '1.0.0');
define('JEEL_PAY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JEEL_PAY_PLUGIN_URL', plugin_dir_url(__FILE__));
define('JEEL_PAY_PLUGIN_FILE', __FILE__);

/**
 * Check if WooCommerce is active
 */
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

/**
 * Declare compatibility with WooCommerce features
 */
add_action('before_woocommerce_init', 'jeel_pay_declare_compatibility');

function jeel_pay_declare_compatibility() {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
}

/**
 * Initialize the gateway
 */
add_action('plugins_loaded', 'jeel_pay_init_gateway');

function jeel_pay_init_gateway() {
    
    if (!class_exists('WC_Payment_Gateway')) {
        return;
    }

    // Include required files
    require_once JEEL_PAY_PLUGIN_DIR . 'includes/class-jeel-pay-api.php';
    require_once JEEL_PAY_PLUGIN_DIR . 'includes/class-jeel-pay-gateway.php';
    require_once JEEL_PAY_PLUGIN_DIR . 'includes/class-jeel-pay-webhook.php';

    // Add the gateway to WooCommerce
    add_filter('woocommerce_payment_gateways', 'jeel_pay_add_gateway');
}

function jeel_pay_add_gateway($gateways) {
    $gateways[] = 'WC_Jeel_Pay_Gateway';
    return $gateways;
}

/**
 * Add custom action links
 */
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'jeel_pay_action_links');

function jeel_pay_action_links($links) {
    $plugin_links = array(
        '<a href="' . admin_url('admin.php?page=wc-settings&tab=checkout&section=jeel_pay') . '">' . __('Settings', 'jeel-pay-woocommerce') . '</a>',
    );
    return array_merge($plugin_links, $links);
}

/**
 * Register webhook endpoint
 */
add_action('init', 'jeel_pay_register_webhook_endpoint');

function jeel_pay_register_webhook_endpoint() {
    add_rewrite_rule('^jeel-pay-webhook/?$', 'index.php?jeel_pay_webhook=1', 'top');
}

add_filter('query_vars', 'jeel_pay_query_vars');

function jeel_pay_query_vars($vars) {
    $vars[] = 'jeel_pay_webhook';
    return $vars;
}

add_action('template_redirect', 'jeel_pay_webhook_handler');

function jeel_pay_webhook_handler() {
    if (get_query_var('jeel_pay_webhook')) {
        $webhook = new WC_Jeel_Pay_Webhook();
        $webhook->handle();
        exit;
    }
}

/**
 * Flush rewrite rules on activation
 */
register_activation_hook(__FILE__, 'jeel_pay_activate');

function jeel_pay_activate() {
    jeel_pay_register_webhook_endpoint();
    flush_rewrite_rules();
}

/**
 * Flush rewrite rules on deactivation
 */
register_deactivation_hook(__FILE__, 'jeel_pay_deactivate');

function jeel_pay_deactivate() {
    flush_rewrite_rules();
}

/**
 * Enqueue frontend scripts and styles
 */
add_action('wp_enqueue_scripts', 'jeel_pay_enqueue_scripts');

function jeel_pay_enqueue_scripts() {
    if (is_checkout() || is_cart()) {
        wp_enqueue_style(
            'jeel-pay-frontend',
            JEEL_PAY_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            JEEL_PAY_VERSION
        );
        
        wp_enqueue_script(
            'jeel-pay-frontend',
            JEEL_PAY_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            JEEL_PAY_VERSION,
            true
        );
    }
    
    // Register modal assets (will be enqueued when needed)
    wp_register_style(
        'jeel-pay-modal',
        JEEL_PAY_PLUGIN_URL . 'assets/css/modal.css',
        array(),
        JEEL_PAY_VERSION
    );
    
    wp_register_script(
        'jeel-pay-modal',
        JEEL_PAY_PLUGIN_URL . 'assets/js/modal.js',
        array('jquery'),
        JEEL_PAY_VERSION,
        true
    );
}

/**
 * Enqueue admin scripts and styles
 */
add_action('admin_enqueue_scripts', 'jeel_pay_enqueue_admin_scripts');

function jeel_pay_enqueue_admin_scripts($hook) {
    // Only load on WooCommerce settings page
    if ('woocommerce_page_wc-settings' !== $hook) {
        return;
    }
    
    // Check if we're on the Jeel Pay settings page
    if (!isset($_GET['section']) || $_GET['section'] !== 'jeel_pay') {
        return;
    }
    
    wp_enqueue_style(
        'jeel-pay-admin',
        JEEL_PAY_PLUGIN_URL . 'assets/css/admin.css',
        array(),
        JEEL_PAY_VERSION
    );
    
    wp_enqueue_script(
        'jeel-pay-admin',
        JEEL_PAY_PLUGIN_URL . 'assets/js/admin.js',
        array('jquery'),
        JEEL_PAY_VERSION,
        true
    );
    
    // Add nonce for AJAX
    wp_localize_script('jeel-pay-admin', 'jeelPayAdmin', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('jeel_admin_nonce')
    ));
}

/**
 * AJAX handler for testing connection
 */
add_action('wp_ajax_jeel_test_connection', 'jeel_ajax_test_connection');

function jeel_ajax_test_connection() {
    try {
        check_ajax_referer('jeel_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => 'Unauthorized access'));
            return;
        }
        
        $mode = isset($_POST['mode']) ? sanitize_text_field($_POST['mode']) : 'sandbox';
        $client_id = isset($_POST['client_id']) ? sanitize_text_field($_POST['client_id']) : '';
        $client_secret = isset($_POST['client_secret']) ? sanitize_text_field($_POST['client_secret']) : '';
        $entity_id = isset($_POST['entity_id']) ? sanitize_text_field($_POST['entity_id']) : '';
        
        // Validate credentials
        $missing = array();
        if (empty($client_id)) $missing[] = 'Client ID';
        if (empty($client_secret)) $missing[] = 'Client Secret';
        if (empty($entity_id)) $missing[] = 'Entity ID';
        
        if (!empty($missing)) {
            wp_send_json_error(array('message' => 'Missing: ' . implode(', ', $missing)));
            return;
        }
        
        require_once JEEL_PAY_PLUGIN_DIR . 'includes/class-jeel-pay-api.php';
        
        $api = new WC_Jeel_Pay_API($client_id, $client_secret, $entity_id, $mode === 'sandbox');
        
        if ($api->authenticate()) {
            wp_send_json_success(array('message' => 'Connection successful'));
        } else {
            wp_send_json_error(array('message' => 'Authentication failed. Check your credentials.'));
        }
    } catch (Exception $e) {
        wp_send_json_error(array('message' => 'Error: ' . $e->getMessage()));
    }
}
