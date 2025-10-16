<?php
/**
 * Jeel Pay API Client
 * 
 * Handles OAuth 2.1 authentication and API communication with Jeel Pay
 *
 * @package Jeel_Pay_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

class WC_Jeel_Pay_API {
    
    /**
     * API endpoints
     */
    const SANDBOX_AUTH_URL = 'https://auth.sandbox.jeel.co';
    const PRODUCTION_AUTH_URL = 'https://auth.jeel.co';
    const SANDBOX_API_URL = 'https://api.sandbox.jeel.co';
    const PRODUCTION_API_URL = 'https://api.jeel.co';
    
    /**
     * Settings
     */
    private $client_id;
    private $client_secret;
    private $entity_id;
    private $sandbox_mode;
    private $access_token;
    private $token_expiry;
    
    /**
     * Constructor
     */
    public function __construct($client_id, $client_secret, $entity_id, $sandbox_mode = true) {
        $this->client_id = $client_id;
        $this->client_secret = $client_secret;
        $this->entity_id = $entity_id;
        $this->sandbox_mode = $sandbox_mode;
        
        // Try to get cached token
        $this->load_cached_token();
    }
    
    /**
     * Get base auth URL
     */
    private function get_auth_url() {
        return $this->sandbox_mode ? self::SANDBOX_AUTH_URL : self::PRODUCTION_AUTH_URL;
    }
    
    /**
     * Get base API URL
     */
    private function get_api_url() {
        return $this->sandbox_mode ? self::SANDBOX_API_URL : self::PRODUCTION_API_URL;
    }
    
    /**
     * Load cached access token
     */
    private function load_cached_token() {
        $cache_key = 'jeel_pay_token_' . md5($this->client_id);
        $cached = get_transient($cache_key);
        
        if ($cached && isset($cached['token']) && isset($cached['expiry'])) {
            if (time() < $cached['expiry']) {
                $this->access_token = $cached['token'];
                $this->token_expiry = $cached['expiry'];
            }
        }
    }
    
    /**
     * Cache access token
     */
    private function cache_token($token, $expires_in) {
        $cache_key = 'jeel_pay_token_' . md5($this->client_id);
        $expiry = time() + ($expires_in - 60); // Subtract 60 seconds as buffer
        
        $this->access_token = $token;
        $this->token_expiry = $expiry;
        
        set_transient($cache_key, array(
            'token' => $token,
            'expiry' => $expiry
        ), $expires_in - 60);
    }
    
    /**
     * Authenticate using OAuth 2.1 Client Credentials flow
     */
    public function authenticate() {
        // Check if we have a valid cached token
        if ($this->access_token && time() < $this->token_expiry) {
            return true;
        }
        
        $url = $this->get_auth_url() . '/oauth2/token';
        
        $response = wp_remote_post($url, array(
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded',
            ),
            'body' => array(
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'grant_type' => 'client_credentials',
            ),
            'timeout' => 30,
        ));
        
        if (is_wp_error($response)) {
            $this->log('Authentication failed: ' . $response->get_error_message());
            return false;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $code = wp_remote_retrieve_response_code($response);
        
        if ($code !== 200 || !isset($body['access_token'])) {
            $this->log('Authentication failed with code: ' . $code);
            return false;
        }
        
        // Cache the token
        $this->cache_token($body['access_token'], $body['expires_in']);
        
        $this->log('Authentication successful');
        return true;
    }
    
    /**
     * Make an authenticated API request
     */
    private function request($method, $endpoint, $data = null) {
        // Ensure we're authenticated
        if (!$this->authenticate()) {
            return array(
                'success' => false,
                'error' => 'Authentication failed'
            );
        }
        
        $url = $this->get_api_url() . $endpoint;
        
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->access_token,
                'Content-Type' => 'application/json',
            ),
            'timeout' => 30,
        );
        
        if ($data && in_array($method, array('POST', 'PUT', 'PATCH'))) {
            $args['body'] = json_encode($data);
        }
        
        // Log request details for debugging
        $this->log('API Request: ' . $method . ' ' . $url);
        if ($data) {
            $this->log('Request Body: ' . json_encode($data));
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            $this->log('API request failed: ' . $response->get_error_message());
            return array(
                'success' => false,
                'error' => $response->get_error_message()
            );
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $code = wp_remote_retrieve_response_code($response);
        
        $is_success = $code >= 200 && $code < 300;
        
        // Extract error message from response body if request failed
        $error_message = null;
        if (!$is_success && $body) {
            // Try common error message fields
            if (isset($body['message'])) {
                $error_message = $body['message'];
            } elseif (isset($body['error'])) {
                $error_message = is_array($body['error']) ? ($body['error']['message'] ?? json_encode($body['error'])) : $body['error'];
            } elseif (isset($body['error_description'])) {
                $error_message = $body['error_description'];
            } elseif (isset($body['errors'])) {
                // Handle validation errors
                $error_message = is_array($body['errors']) ? implode(', ', array_map(function($err) {
                    return is_array($err) ? implode(': ', $err) : $err;
                }, $body['errors'])) : $body['errors'];
            }
        }
        
        $result = array(
            'success' => $is_success,
            'code' => $code,
            'data' => $body
        );
        
        if ($error_message) {
            $result['error'] = $error_message;
            $this->log('API error (HTTP ' . $code . '): ' . $error_message);
        }
        
        return $result;
    }
    
    /**
     * Check customer eligibility
     */
    public function check_eligibility($mobile_number, $amount) {
        return $this->request('POST', '/v1/eligibility/check', array(
            'mobileNumber' => $mobile_number,
            'amount' => $amount
        ));
    }
    
    /**
     * Get cost breakdown
     */
    public function get_cost_breakdown($amount, $down_payment = null) {
        $data = array('amount' => $amount);
        
        if ($down_payment !== null) {
            $data['downPayment'] = $down_payment;
        }
        
        return $this->request('POST', '/v1/installment/cost-breakdown', $data);
    }
    
    /**
     * Create installment request (checkout)
     */
    public function create_installment_request($order_data) {
        // Primary endpoint
        $response = $this->request('POST', '/v1/installment-requests', $order_data);
        
        // If we get HTTP 405 (Method Not Allowed) or 404 (Not Found), try alternative endpoints
        if (!$response['success'] && isset($response['code']) && in_array($response['code'], array(404, 405))) {
            $this->log('Primary endpoint failed with HTTP ' . $response['code'] . ', trying alternative endpoints...', 'warning');
            
            // Try alternative endpoints
            $alternative_endpoints = array(
                '/v1/checkout',
                '/v1/installments/requests',
                '/v1/transactions',
                '/api/v1/installment-requests',
            );
            
            foreach ($alternative_endpoints as $alt_endpoint) {
                $this->log('Trying alternative endpoint: ' . $alt_endpoint);
                $alt_response = $this->request('POST', $alt_endpoint, $order_data);
                
                // If we get any response other than 404/405, use it (even if it's a 400 validation error)
                if ($alt_response['success'] || (isset($alt_response['code']) && !in_array($alt_response['code'], array(404, 405)))) {
                    $this->log('Alternative endpoint worked: ' . $alt_endpoint . ' (HTTP ' . ($alt_response['code'] ?? 'success') . ')', 'info');
                    return $alt_response;
                }
            }
            
            // If all alternatives failed, return original response
            $this->log('All alternative endpoints failed, using original response', 'error');
        }
        
        return $response;
    }
    
    /**
     * Get installment request by ID
     */
    public function get_installment_request($request_id) {
        return $this->request('GET', '/v1/installment-requests/' . $request_id);
    }
    
    /**
     * Verify webhook signature
     */
    public function verify_webhook_signature($payload, $signature) {
        $calculated_signature = base64_encode(hash_hmac('sha256', $payload, $this->client_secret, true));
        return hash_equals($calculated_signature, $signature);
    }
    
    /**
     * Log messages
     * 
     * @param string $message The message to log
     * @param string $level Log level (debug, info, notice, warning, error, critical, alert, emergency)
     */
    private function log($message, $level = 'info') {
        if (!function_exists('wc_get_logger')) {
            return;
        }
        
        $logger = wc_get_logger();
        
        // Always log errors, warnings, and critical messages
        $always_log_levels = array('error', 'critical', 'alert', 'emergency', 'warning');
        
        // Check if debug mode is enabled (you can add a property for this)
        // For now, always log to help diagnose issues
        $logger->log($level, $message, array('source' => 'jeel-pay'));
    }
}
