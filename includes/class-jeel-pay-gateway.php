<?php
/**
 * Jeel Pay Gateway Class
 * 
 * Main WooCommerce payment gateway integration
 *
 * @package Jeel_Pay_WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

class WC_Jeel_Pay_Gateway extends WC_Payment_Gateway {
    
    /**
     * Sandbox mode flag
     * @var bool
     */
    public $sandbox_mode;
    
    /**
     * Client ID
     * @var string
     */
    public $client_id;
    
    /**
     * Client Secret
     * @var string
     */
    public $client_secret;
    
    /**
     * Entity ID
     * @var string
     */
    public $entity_id;
    
    /**
     * Show cost breakdown flag
     * @var bool
     */
    public $show_cost_breakdown;
    
    /**
     * Debug mode flag
     * @var bool
     */
    public $debug_mode;
    
    /**
     * Modal checkout flag
     * @var bool
     */
    public $modal_checkout;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->id = 'jeel_pay';
        $this->icon = '';
        $this->has_fields = true;
        $this->method_title = __('Jeel Pay', 'jeel-pay-woocommerce');
        $this->method_description = __('Accept installment payments through Jeel Pay - Study Now Pay Later platform', 'jeel-pay-woocommerce');
        
        // Load settings
        $this->init_form_fields();
        $this->init_settings();
        
        // Define settings
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->enabled = $this->get_option('enabled');
        $this->sandbox_mode = 'yes' === $this->get_option('sandbox_mode');
        $this->client_id = $this->sandbox_mode ? $this->get_option('sandbox_client_id') : $this->get_option('production_client_id');
        $this->client_secret = $this->sandbox_mode ? $this->get_option('sandbox_client_secret') : $this->get_option('production_client_secret');
        $this->entity_id = $this->sandbox_mode ? $this->get_option('sandbox_entity_id') : $this->get_option('production_entity_id');
        $this->show_cost_breakdown = 'yes' === $this->get_option('show_cost_breakdown');
        $this->debug_mode = 'yes' === $this->get_option('debug_mode');
        $this->modal_checkout = 'yes' === $this->get_option('modal_checkout', 'yes');
        
        // Actions
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('woocommerce_receipt_' . $this->id, array($this, 'receipt_page'));
        add_action('woocommerce_api_wc_jeel_pay_gateway', array($this, 'check_response'));
        add_action('admin_notices', array($this, 'admin_notices'));
        
        // Add custom fields on checkout
        if ($this->show_cost_breakdown) {
            add_action('woocommerce_after_order_notes', array($this, 'display_cost_breakdown'));
        }
    }
    
    /**
     * Initialize form fields
     */
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title' => __('Enable/Disable', 'jeel-pay-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Enable Jeel Pay', 'jeel-pay-woocommerce'),
                'default' => 'no'
            ),
            'title' => array(
                'title' => __('Title', 'jeel-pay-woocommerce'),
                'type' => 'text',
                'description' => __('Payment method title that customers see during checkout', 'jeel-pay-woocommerce'),
                'default' => __('Pay in Installments with Jeel', 'jeel-pay-woocommerce'),
                'desc_tip' => true,
            ),
            'description' => array(
                'title' => __('Description', 'jeel-pay-woocommerce'),
                'type' => 'textarea',
                'description' => __('Payment method description that customers see during checkout', 'jeel-pay-woocommerce'),
                'default' => __('Study Now, Pay Later. Split your payment into 4 easy installments with no interest.', 'jeel-pay-woocommerce'),
                'desc_tip' => true,
            ),
            'sandbox_mode' => array(
                'title' => __('Sandbox Mode', 'jeel-pay-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Enable Sandbox Mode', 'jeel-pay-woocommerce'),
                'default' => 'yes',
                'description' => __('Use sandbox environment for testing', 'jeel-pay-woocommerce'),
            ),
            'sandbox_client_id' => array(
                'title' => __('Sandbox Client ID', 'jeel-pay-woocommerce'),
                'type' => 'text',
                'description' => __('Get your credentials from Jeel Pay dashboard', 'jeel-pay-woocommerce'),
                'default' => '',
            ),
            'sandbox_client_secret' => array(
                'title' => __('Sandbox Client Secret', 'jeel-pay-woocommerce'),
                'type' => 'password',
                'description' => __('Get your credentials from Jeel Pay dashboard', 'jeel-pay-woocommerce'),
                'default' => '',
            ),
            'sandbox_entity_id' => array(
                'title' => __('Sandbox Entity ID', 'jeel-pay-woocommerce'),
                'type' => 'text',
                'description' => __('Your Entity ID from Jeel Pay dashboard', 'jeel-pay-woocommerce'),
                'default' => '',
            ),
            'production_client_id' => array(
                'title' => __('Production Client ID', 'jeel-pay-woocommerce'),
                'type' => 'text',
                'description' => __('Get your credentials from Jeel Pay dashboard', 'jeel-pay-woocommerce'),
                'default' => '',
            ),
            'production_client_secret' => array(
                'title' => __('Production Client Secret', 'jeel-pay-woocommerce'),
                'type' => 'password',
                'description' => __('Get your credentials from Jeel Pay dashboard', 'jeel-pay-woocommerce'),
                'default' => '',
            ),
            'production_entity_id' => array(
                'title' => __('Production Entity ID', 'jeel-pay-woocommerce'),
                'type' => 'text',
                'description' => __('Your Entity ID from Jeel Pay dashboard', 'jeel-pay-woocommerce'),
                'default' => '',
            ),
            'show_cost_breakdown' => array(
                'title' => __('Show Cost Breakdown', 'jeel-pay-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Display installment cost breakdown on checkout page', 'jeel-pay-woocommerce'),
                'default' => 'yes',
            ),
            'modal_checkout' => array(
                'title' => __('Modal Checkout', 'jeel-pay-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Open Jeel Pay checkout in modal (recommended)', 'jeel-pay-woocommerce'),
                'default' => 'yes',
                'description' => __('Display checkout in a modal window instead of redirecting to external page', 'jeel-pay-woocommerce'),
            ),
            'debug_mode' => array(
                'title' => __('Debug Mode', 'jeel-pay-woocommerce'),
                'type' => 'checkbox',
                'label' => __('Enable logging', 'jeel-pay-woocommerce'),
                'default' => 'no',
                'description' => __('Log events for debugging purposes', 'jeel-pay-woocommerce'),
            ),
            'webhook_url' => array(
                'title' => __('Webhook URL', 'jeel-pay-woocommerce'),
                'type' => 'text',
                'description' => __('Configure this URL in your Jeel Pay dashboard', 'jeel-pay-woocommerce'),
                'default' => home_url('/jeel-pay-webhook'),
                'custom_attributes' => array('readonly' => 'readonly'),
                'class' => 'jeel-webhook-url',
            ),
            'api_test' => array(
                'title' => __('API Connection', 'jeel-pay-woocommerce'),
                'type' => 'title',
                'description' => $this->get_api_test_html(),
            ),
        );
    }
    
    /**
     * Get API connection test HTML
     */
    private function get_api_test_html() {
        if (empty($this->client_id) || empty($this->client_secret) || empty($this->entity_id)) {
            return '<p style="color: #dc3232;">' . __('⚠️ Please configure your credentials above before testing the connection.', 'jeel-pay-woocommerce') . '</p>';
        }
        
        $test_url = wp_nonce_url(
            admin_url('admin.php?page=wc-settings&tab=checkout&section=jeel_pay&test_api=1'),
            'jeel_test_api'
        );
        
        $html = '<p>' . __('Test your API credentials to ensure they are working correctly.', 'jeel-pay-woocommerce') . '</p>';
        $html .= '<p><a href="' . esc_url($test_url) . '" class="button button-secondary">' . __('Test API Connection', 'jeel-pay-woocommerce') . '</a></p>';
        
        // Show test result if available
        if (isset($_GET['test_api']) && wp_verify_nonce($_GET['_wpnonce'], 'jeel_test_api')) {
            $result = $this->test_api_connection();
            
            if ($result['success']) {
                $html .= '<div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 10px; margin-top: 10px; border-radius: 4px;">';
                $html .= '<strong>✓ ' . __('Success!', 'jeel-pay-woocommerce') . '</strong> ';
                $html .= esc_html($result['message']);
                $html .= '</div>';
            } else {
                $html .= '<div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 10px; margin-top: 10px; border-radius: 4px;">';
                $html .= '<strong>✗ ' . __('Failed!', 'jeel-pay-woocommerce') . '</strong> ';
                $html .= esc_html($result['message']);
                if (!empty($result['details'])) {
                    $html .= '<br><small>' . esc_html($result['details']) . '</small>';
                }
                $html .= '</div>';
            }
        }
        
        return $html;
    }
    
    /**
     * Test API connection
     */
    private function test_api_connection() {
        try {
            $api = new WC_Jeel_Pay_API($this->client_id, $this->client_secret, $this->entity_id, $this->sandbox_mode);
            
            // Try to authenticate
            $auth_result = $api->authenticate();
            
            if (!$auth_result) {
                return array(
                    'success' => false,
                    'message' => __('Authentication failed. Please check your Client ID and Client Secret.', 'jeel-pay-woocommerce'),
                    'details' => sprintf(__('Mode: %s', 'jeel-pay-woocommerce'), $this->sandbox_mode ? 'Sandbox' : 'Production')
                );
            }
            
            // Try to get cost breakdown as a simple API test
            $response = $api->get_cost_breakdown(1000);
            
            if ($response['success']) {
                return array(
                    'success' => true,
                    'message' => __('API connection successful! Your credentials are working correctly.', 'jeel-pay-woocommerce')
                );
            } else {
                $error_details = isset($response['error']) ? $response['error'] : 'Unknown error';
                if (isset($response['code'])) {
                    $error_details .= ' (HTTP ' . $response['code'] . ')';
                }
                
                return array(
                    'success' => false,
                    'message' => __('API request failed after authentication.', 'jeel-pay-woocommerce'),
                    'details' => $error_details
                );
            }
        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => __('Connection error occurred.', 'jeel-pay-woocommerce'),
                'details' => $e->getMessage()
            );
        }
    }
    
    /**
     * Payment fields on checkout
     */
    public function payment_fields() {
        if ($this->description) {
            echo esc_html($this->description);
        }
        
        // Add mobile number field for eligibility check
        echo '<div class="jeel-pay-fields">';
        echo '<p class="form-row form-row-wide">';
        echo '<label for="jeel_mobile_number">' . esc_html__('Mobile Number', 'jeel-pay-woocommerce') . ' <span class="required">*</span></label>';
        echo '<input type="tel" class="input-text" name="jeel_mobile_number" id="jeel_mobile_number" placeholder="05XXXXXXXX" />';
        echo '</p>';
        echo '</div>';
    }
    
    /**
     * Validate payment fields
     */
    public function validate_fields() {
        if (empty($_POST['jeel_mobile_number'])) {
            wc_add_notice(__('Mobile number is required for Jeel Pay', 'jeel-pay-woocommerce'), 'error');
            return false;
        }
        
        // Basic validation for mobile number
        $mobile = sanitize_text_field($_POST['jeel_mobile_number']);
        if (!preg_match('/^05[0-9]{8}$/', $mobile)) {
            wc_add_notice(__('Please enter a valid mobile number (05XXXXXXXX)', 'jeel-pay-woocommerce'), 'error');
            return false;
        }
        
        return true;
    }
    
    /**
     * Process payment
     */
    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        $mobile_number = sanitize_text_field($_POST['jeel_mobile_number']);
        
        // Validate credentials are configured
        if (empty($this->client_id) || empty($this->client_secret) || empty($this->entity_id)) {
            $mode = $this->sandbox_mode ? 'Sandbox' : 'Production';
            $error_msg = sprintf(
                __('Jeel Pay is not properly configured. Please check your %s credentials in WooCommerce > Settings > Payments > Jeel Pay.', 'jeel-pay-woocommerce'),
                $mode
            );
            $this->log('Payment failed: Missing credentials (' . $mode . ')', 'error');
            wc_add_notice($error_msg, 'error');
            return array(
                'result' => 'failure',
                'messages' => $error_msg
            );
        }
        
        // Store mobile number
        $order->update_meta_data('_jeel_mobile_number', $mobile_number);
        $order->save();
        
        // Initialize API
        $api = new WC_Jeel_Pay_API($this->client_id, $this->client_secret, $this->entity_id, $this->sandbox_mode);
        
        // Create installment request
        $installment_data = array(
            'entityId' => $this->entity_id,
            'amount' => (float) $order->get_total(),
            'currency' => $order->get_currency(),
            'mobileNumber' => $mobile_number,
            'customerName' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
            'customerEmail' => $order->get_billing_email(),
            'merchantReference' => (string) $order->get_id(),
            'successUrl' => $this->get_return_url($order),
            'cancelUrl' => wc_get_checkout_url(),
            'webhookUrl' => home_url('/jeel-pay-webhook'),
            'items' => array()
        );
        
        // Add order items
        foreach ($order->get_items() as $item) {
            $installment_data['items'][] = array(
                'name' => $item->get_name(),
                'quantity' => $item->get_quantity(),
                'unitPrice' => (float) ($item->get_total() / $item->get_quantity()),
            );
        }
        
        $this->log('Creating installment request for order #' . $order_id . ' | Data: ' . json_encode($installment_data));
        $response = $api->create_installment_request($installment_data);
        $this->log('API Response: ' . json_encode($response));
        
        if (!$response['success']) {
            // Extract detailed error message with multiple fallbacks
            $error_msg = null;
            
            // Try to get the most specific error message
            if (isset($response['error']) && !empty($response['error'])) {
                $error_msg = $response['error'];
            } elseif (isset($response['data'])) {
                if (isset($response['data']['message']) && !empty($response['data']['message'])) {
                    $error_msg = $response['data']['message'];
                } elseif (isset($response['data']['error'])) {
                    if (is_string($response['data']['error'])) {
                        $error_msg = $response['data']['error'];
                    } elseif (is_array($response['data']['error']) && isset($response['data']['error']['message'])) {
                        $error_msg = $response['data']['error']['message'];
                    }
                } elseif (isset($response['data']['errors'])) {
                    // Handle validation errors array
                    if (is_array($response['data']['errors'])) {
                        $errors = array();
                        foreach ($response['data']['errors'] as $field => $error) {
                            $errors[] = is_array($error) ? implode(', ', $error) : $error;
                        }
                        $error_msg = implode('; ', $errors);
                    }
                }
            }
            
            // Fallback to generic message if no specific error found
            if (empty($error_msg)) {
                $error_msg = 'Unable to process payment. Please check your credentials and try again.';
                
                // Add HTTP status code context
                if (isset($response['code'])) {
                    if ($response['code'] === 401 || $response['code'] === 403) {
                        $error_msg = 'Authentication failed. Please verify your API credentials.';
                    } elseif ($response['code'] === 400) {
                        $error_msg = 'Invalid payment request. Please contact support.';
                    } elseif ($response['code'] === 405) {
                        $error_msg = 'API endpoint configuration error. The installment request endpoint may have changed. Please contact Jeel Pay support or check API documentation.';
                    } elseif ($response['code'] === 404) {
                        $error_msg = 'API endpoint not found. Please verify your Jeel Pay integration settings.';
                    } elseif ($response['code'] >= 500) {
                        $error_msg = 'Jeel Pay service temporarily unavailable. Please try again later.';
                    }
                }
            }
            
            // Add HTTP status code if available and in debug mode
            if ($this->debug_mode && isset($response['code'])) {
                $error_msg .= ' (HTTP ' . $response['code'] . ')';
            }
            
            $this->log('Failed to create installment request: ' . $error_msg . ' | Full Response: ' . json_encode($response), 'error');
            wc_add_notice(__('Payment error: ', 'jeel-pay-woocommerce') . $error_msg, 'error');
            return array(
                'result' => 'failure',
                'messages' => $error_msg
            );
        }
        
        $installment_request = $response['data'];
        
        // Store installment request ID
        $order->update_meta_data('_jeel_installment_request_id', $installment_request['id']);
        $order->update_meta_data('_jeel_checkout_url', $installment_request['checkoutUrl']);
        $order->save();
        
        $this->log('Installment request created: ' . $installment_request['id']);
        
        // Check if modal checkout is enabled
        if ($this->modal_checkout) {
            // Redirect to receipt page which will show modal
            return array(
                'result' => 'success',
                'redirect' => $order->get_checkout_payment_url(true)
            );
        } else {
            // Direct redirect to Jeel checkout
            return array(
                'result' => 'success',
                'redirect' => $installment_request['checkoutUrl']
            );
        }
    }
    
    /**
     * Receipt page with modal checkout
     */
    public function receipt_page($order_id) {
        $order = wc_get_order($order_id);
        $checkout_url = $order->get_meta('_jeel_checkout_url');
        
        if (!$checkout_url) {
            echo '<p>' . esc_html__('Error: Checkout URL not found', 'jeel-pay-woocommerce') . '</p>';
            return;
        }
        
        // Enqueue modal scripts and styles
        wp_enqueue_script('jeel-pay-modal');
        wp_enqueue_style('jeel-pay-modal');
        
        ?>
        <div id="jeel-pay-modal-container">
            <div class="jeel-pay-loading">
                <div class="jeel-pay-spinner"></div>
                <p><?php esc_html_e('Loading Jeel Pay checkout...', 'jeel-pay-woocommerce'); ?></p>
            </div>
            
            <div id="jeel-pay-modal-overlay" class="jeel-modal-overlay">
                <div class="jeel-modal-container">
                    <div class="jeel-modal-header">
                        <div class="jeel-modal-logo">
                            <svg width="120" height="32" viewBox="0 0 120 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <text x="10" y="24" font-family="Arial, sans-serif" font-size="20" font-weight="bold" fill="white">Jeel Pay</text>
                            </svg>
                        </div>
                        <button type="button" class="jeel-modal-close" id="jeel-close-modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="jeel-modal-body">
                        <iframe 
                            id="jeel-pay-iframe" 
                            src="<?php echo esc_url($checkout_url); ?>"
                            frameborder="0"
                            allowpaymentrequest="true"
                            allowfullscreen="true">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
        
        <script type="text/javascript">
        jQuery(function($) {
            var jeelModal = {
                successUrl: '<?php echo esc_js($this->get_return_url($order)); ?>',
                cancelUrl: '<?php echo esc_js(wc_get_checkout_url()); ?>',
                orderId: <?php echo (int) $order_id; ?>,
                
                init: function() {
                    this.showModal();
                    this.bindEvents();
                    this.setupMessageListener();
                },
                
                showModal: function() {
                    setTimeout(function() {
                        $('.jeel-pay-loading').fadeOut(300, function() {
                            $('#jeel-pay-modal-overlay').fadeIn(300);
                        });
                    }, 500);
                },
                
                bindEvents: function() {
                    var self = this;
                    
                    $('#jeel-close-modal').on('click', function() {
                        if (confirm('<?php echo esc_js(__('Are you sure you want to cancel the payment?', 'jeel-pay-woocommerce')); ?>')) {
                            self.closeModal(false);
                        }
                    });
                    
                    $(document).on('keydown', function(e) {
                        if (e.key === 'Escape') {
                            $('#jeel-close-modal').trigger('click');
                        }
                    });
                },
                
                setupMessageListener: function() {
                    var self = this;
                    
                    window.addEventListener('message', function(event) {
                        // Verify origin if needed
                        var allowedOrigins = [
                            'https://checkout.jeel.co',
                            'https://checkout.sandbox.jeel.co'
                        ];
                        
                        if (!allowedOrigins.some(origin => event.origin.includes(origin.split('//')[1]))) {
                            return;
                        }
                        
                        if (event.data && event.data.type) {
                            switch(event.data.type) {
                                case 'PAYMENT_SUCCESS':
                                case 'PAYMENT_COMPLETED':
                                    self.handleSuccess(event.data);
                                    break;
                                    
                                case 'PAYMENT_CANCELLED':
                                case 'PAYMENT_FAILED':
                                    self.handleCancel(event.data);
                                    break;
                            }
                        }
                    });
                    
                    // Also check for URL changes in iframe (fallback)
                    var iframe = document.getElementById('jeel-pay-iframe');
                    if (iframe) {
                        $(iframe).on('load', function() {
                            try {
                                var iframeUrl = iframe.contentWindow.location.href;
                                
                                if (iframeUrl.includes('success') || iframeUrl.includes('return')) {
                                    self.handleSuccess();
                                } else if (iframeUrl.includes('cancel') || iframeUrl.includes('failed')) {
                                    self.handleCancel();
                                }
                            } catch(e) {
                                // Cross-origin - expected behavior
                            }
                        });
                    }
                },
                
                handleSuccess: function(data) {
                    window.location.href = this.successUrl;
                },
                
                handleCancel: function(data) {
                    this.closeModal(true);
                },
                
                closeModal: function(redirect) {
                    $('#jeel-pay-modal-overlay').fadeOut(300);
                    if (redirect) {
                        setTimeout(function() {
                            window.location.href = jeelModal.cancelUrl;
                        }, 300);
                    }
                }
            };
            
            jeelModal.init();
        });
        </script>
        <?php
    }
    
    /**
     * Display cost breakdown (AJAX)
     */
    public function display_cost_breakdown($checkout) {
        if (!is_checkout() || is_order_received_page()) {
            return;
        }
        
        ?>
        <div id="jeel-cost-breakdown" style="display:none; margin: 20px 0; padding: 15px; background: #f7f7f7; border-radius: 5px;">
            <h3><?php esc_html_e('Installment Plan', 'jeel-pay-woocommerce'); ?></h3>
            <div id="jeel-breakdown-content"></div>
        </div>
        
        <script type="text/javascript">
        jQuery(function($) {
            var jeelTimer;
            
            function updateCostBreakdown() {
                var total = parseFloat($('.order-total .amount').text().replace(/[^0-9.-]+/g, ''));
                
                if (total > 0 && $('#payment_method_jeel_pay').is(':checked')) {
                    $.ajax({
                        url: '<?php echo admin_url('admin-ajax.php'); ?>',
                        type: 'POST',
                        data: {
                            action: 'jeel_get_cost_breakdown',
                            amount: total,
                            nonce: '<?php echo wp_create_nonce('jeel_cost_breakdown'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                $('#jeel-breakdown-content').html(response.data.html);
                                $('#jeel-cost-breakdown').slideDown();
                            }
                        }
                    });
                } else {
                    $('#jeel-cost-breakdown').slideUp();
                }
            }
            
            $('body').on('change', 'input[name="payment_method"]', function() {
                updateCostBreakdown();
            });
            
            $('body').on('updated_checkout', function() {
                clearTimeout(jeelTimer);
                jeelTimer = setTimeout(updateCostBreakdown, 500);
            });
        });
        </script>
        <?php
    }
    
    /**
     * Display admin notices
     */
    public function admin_notices() {
        if ('yes' !== $this->enabled) {
            return;
        }
        
        // Check if we're on a relevant admin page
        $screen = get_current_screen();
        if (!$screen || !in_array($screen->id, array('shop_order', 'woocommerce_page_wc-settings', 'edit-shop_order'))) {
            return;
        }
        
        // Check if credentials are configured
        if (empty($this->client_id) || empty($this->client_secret) || empty($this->entity_id)) {
            $mode = $this->sandbox_mode ? 'Sandbox' : 'Production';
            $settings_url = admin_url('admin.php?page=wc-settings&tab=checkout&section=jeel_pay');
            
            echo '<div class="notice notice-error">';
            echo '<p><strong>' . esc_html__('Jeel Pay Gateway:', 'jeel-pay-woocommerce') . '</strong> ';
            echo sprintf(
                esc_html__('The gateway is enabled but %s credentials are not configured. ', 'jeel-pay-woocommerce'),
                esc_html($mode)
            );
            echo '<a href="' . esc_url($settings_url) . '">' . esc_html__('Configure now', 'jeel-pay-woocommerce') . '</a>';
            echo '</p>';
            echo '</div>';
        }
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
        
        // Always log errors, warnings, and critical messages regardless of debug mode
        $always_log_levels = array('error', 'critical', 'alert', 'emergency', 'warning');
        
        if ($this->debug_mode || in_array($level, $always_log_levels)) {
            $logger->log($level, $message, array('source' => 'jeel-pay'));
        }
    }
}

/**
 * AJAX handler for cost breakdown
 */
add_action('wp_ajax_jeel_get_cost_breakdown', 'jeel_ajax_get_cost_breakdown');
add_action('wp_ajax_nopriv_jeel_get_cost_breakdown', 'jeel_ajax_get_cost_breakdown');

function jeel_ajax_get_cost_breakdown() {
    check_ajax_referer('jeel_cost_breakdown', 'nonce');
    
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    
    if ($amount <= 0) {
        wp_send_json_error();
        return;
    }
    
    // Get gateway settings
    $gateway = new WC_Jeel_Pay_Gateway();
    $api = new WC_Jeel_Pay_API($gateway->client_id, $gateway->client_secret, $gateway->entity_id, $gateway->sandbox_mode);
    
    $response = $api->get_cost_breakdown($amount);
    
    if (!$response['success']) {
        $error_msg = isset($response['error']) ? $response['error'] : 'Unable to calculate cost breakdown';
        wp_send_json_error(array('message' => $error_msg));
        return;
    }
    
    $breakdown = $response['data'];
    
    $html = '<table class="shop_table">';
    $html .= '<tr><td>' . __('Down Payment', 'jeel-pay-woocommerce') . '</td><td>' . wc_price($breakdown['downPayment']) . '</td></tr>';
    $html .= '<tr><td>' . __('Number of Installments', 'jeel-pay-woocommerce') . '</td><td>' . $breakdown['numberOfInstallments'] . '</td></tr>';
    $html .= '<tr><td>' . __('Installment Amount', 'jeel-pay-woocommerce') . '</td><td>' . wc_price($breakdown['installmentAmount']) . '</td></tr>';
    $html .= '<tr><td><strong>' . __('Total Amount', 'jeel-pay-woocommerce') . '</strong></td><td><strong>' . wc_price($breakdown['totalAmount']) . '</strong></td></tr>';
    $html .= '</table>';
    
    wp_send_json_success(array('html' => $html));
}
