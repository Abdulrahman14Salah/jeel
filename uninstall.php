<?php
/**
 * Uninstall Jeel Pay for WooCommerce
 *
 * @package Jeel_Pay_WooCommerce
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('woocommerce_jeel_pay_settings');

// Delete transients
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_jeel_pay_token_%'");
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_jeel_pay_token_%'");

// Optional: Clean up order meta data (commented out by default to preserve order history)
// Uncomment the following lines if you want to remove all Jeel Pay data from orders
/*
$wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_jeel_%'");
*/

// Clear any cached data
wp_cache_flush();
