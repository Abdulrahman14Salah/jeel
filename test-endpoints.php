<?php
/**
 * Jeel Pay API Endpoint Tester
 * 
 * This file helps test different API endpoint configurations
 * to resolve HTTP 405 errors
 * 
 * USAGE: Run this file directly or via WP-CLI
 */

// Load WordPress
require_once('../../../wp-load.php');

if (!is_admin()) {
    die('Access denied');
}

echo '<h1>Jeel Pay API Endpoint Tester</h1>';

// Get settings
$settings = get_option('woocommerce_jeel_pay_settings', array());
$sandbox_mode = isset($settings['sandbox_mode']) && $settings['sandbox_mode'] === 'yes';

$client_id = $sandbox_mode 
    ? ($settings['sandbox_client_id'] ?? '')
    : ($settings['production_client_id'] ?? '');
    
$client_secret = $sandbox_mode 
    ? ($settings['sandbox_client_secret'] ?? '')
    : ($settings['production_client_secret'] ?? '');
    
$entity_id = $sandbox_mode 
    ? ($settings['sandbox_entity_id'] ?? '')
    : ($settings['production_entity_id'] ?? '');

if (empty($client_id) || empty($client_secret) || empty($entity_id)) {
    die('<p style="color: red;">ERROR: Credentials not configured. Please configure Jeel Pay settings first.</p>');
}

echo '<p><strong>Mode:</strong> ' . ($sandbox_mode ? 'Sandbox' : 'Production') . '</p>';
echo '<p><strong>Entity ID:</strong> ' . esc_html($entity_id) . '</p>';

// Initialize API
require_once('includes/class-jeel-pay-api.php');
$api = new WC_Jeel_Pay_API($client_id, $client_secret, $entity_id, $sandbox_mode);

// Test authentication first
echo '<h2>Step 1: Testing Authentication...</h2>';
$auth_result = $api->authenticate();

if (!$auth_result) {
    die('<p style="color: red;">❌ Authentication failed. Please check your credentials.</p>');
}

echo '<p style="color: green;">✓ Authentication successful!</p>';

// Test different endpoints
echo '<h2>Step 2: Testing API Endpoints...</h2>';

$base_url = $sandbox_mode ? 'https://api.sandbox.jeel.co' : 'https://api.jeel.co';

$endpoints_to_test = array(
    '/v1/installment-requests' => 'POST',
    '/v1/installments/requests' => 'POST',
    '/v1/installment/requests' => 'POST',
    '/api/v1/installment-requests' => 'POST',
    '/installment-requests' => 'POST',
    '/v1/checkout' => 'POST',
    '/v1/transactions' => 'POST',
);

$test_data = array(
    'entityId' => $entity_id,
    'amount' => 1000.00,
    'currency' => 'SAR',
    'mobileNumber' => '0567339795',
    'customerName' => 'Test Customer',
    'customerEmail' => 'test@example.com',
    'merchantReference' => 'TEST-' . time(),
    'successUrl' => home_url('/success'),
    'cancelUrl' => home_url('/cancel'),
    'webhookUrl' => home_url('/jeel-pay-webhook'),
    'items' => array(
        array(
            'name' => 'Test Product',
            'quantity' => 1,
            'unitPrice' => 1000.00,
        )
    )
);

echo '<table border="1" cellpadding="10" style="border-collapse: collapse; width: 100%;">';
echo '<tr><th>Endpoint</th><th>Method</th><th>Status</th><th>Response</th></tr>';

foreach ($endpoints_to_test as $endpoint => $method) {
    $url = $base_url . $endpoint;
    
    $response = wp_remote_post($url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $api->access_token,
            'Content-Type' => 'application/json',
        ),
        'body' => json_encode($test_data),
        'timeout' => 15,
    ));
    
    $code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    
    $status_color = 'black';
    if ($code >= 200 && $code < 300) {
        $status_color = 'green';
    } elseif ($code === 405 || $code === 404) {
        $status_color = 'red';
    } elseif ($code === 400) {
        $status_color = 'orange';
    }
    
    echo '<tr>';
    echo '<td><code>' . esc_html($endpoint) . '</code></td>';
    echo '<td>' . esc_html($method) . '</td>';
    echo '<td style="color: ' . $status_color . '; font-weight: bold;">HTTP ' . esc_html($code) . '</td>';
    echo '<td><pre>' . esc_html(substr($body, 0, 200)) . '</pre></td>';
    echo '</tr>';
}

echo '</table>';

echo '<h2>Step 3: Recommendations</h2>';
echo '<ul>';
echo '<li>✓ Green (200-299): Endpoint works correctly</li>';
echo '<li>⚠️ Orange (400): Endpoint exists but data validation failed</li>';
echo '<li>❌ Red (404/405): Endpoint does not exist or method not allowed</li>';
echo '</ul>';

echo '<h2>Next Steps:</h2>';
echo '<ol>';
echo '<li>Check which endpoint returned HTTP 200 or 400 (these exist)</li>';
echo '<li>Update the endpoint in <code>includes/class-jeel-pay-api.php</code> line 236</li>';
echo '<li>If all return 405/404, contact Jeel Pay support for correct endpoint</li>';
echo '</ol>';

echo '<hr>';
echo '<p><strong>Documentation Links:</strong></p>';
echo '<ul>';
echo '<li><a href="https://docs.jeel.co" target="_blank">Jeel Pay Documentation</a></li>';
echo '<li><a href="https://api.sandbox.jeel.co/docs" target="_blank">Sandbox API Docs</a></li>';
echo '<li><a href="https://dashboard.jeel.co" target="_blank">Jeel Pay Dashboard</a></li>';
echo '</ul>';
