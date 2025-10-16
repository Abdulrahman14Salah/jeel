/**
 * Jeel Pay Admin JavaScript
 *
 * @package Jeel_Pay_WooCommerce
 */

(function($) {
    'use strict';

    var JeelPayAdmin = {
        
        /**
         * Initialize
         */
        init: function() {
            this.setupCopyWebhookUrl();
            this.setupTestConnection();
            this.handleSandboxToggle();
        },
        
        /**
         * Setup copy webhook URL functionality
         */
        setupCopyWebhookUrl: function() {
            var $webhookField = $('.jeel-webhook-url');
            
            if ($webhookField.length) {
                // Add copy button
                $webhookField.after('<button type="button" class="button jeel-copy-webhook" style="margin-left: 10px;">Copy URL</button>');
                
                $('.jeel-copy-webhook').on('click', function(e) {
                    e.preventDefault();
                    
                    $webhookField.select();
                    document.execCommand('copy');
                    
                    var $btn = $(this);
                    var originalText = $btn.text();
                    $btn.text('Copied!');
                    
                    setTimeout(function() {
                        $btn.text(originalText);
                    }, 2000);
                });
            }
        },
        
        /**
         * Setup test connection button
         */
        setupTestConnection: function() {
            var $settingsTable = $('.form-table');
            
            if ($settingsTable.length && window.location.href.indexOf('section=jeel_pay') > -1) {
                // Add test connection button after entity ID field
                var $sandboxEntityRow = $('input[name="woocommerce_jeel_pay_sandbox_entity_id"]').closest('tr');
                var $prodEntityRow = $('input[name="woocommerce_jeel_pay_production_entity_id"]').closest('tr');
                
                if ($sandboxEntityRow.length) {
                    $sandboxEntityRow.after(
                        '<tr><td></td><td>' +
                        '<button type="button" class="button jeel-test-connection" data-mode="sandbox">' +
                        'Test Sandbox Connection</button> ' +
                        '<span class="jeel-test-result"></span>' +
                        '</td></tr>'
                    );
                }
                
                if ($prodEntityRow.length) {
                    $prodEntityRow.after(
                        '<tr><td></td><td>' +
                        '<button type="button" class="button jeel-test-connection" data-mode="production">' +
                        'Test Production Connection</button> ' +
                        '<span class="jeel-test-result"></span>' +
                        '</td></tr>'
                    );
                }
                
                // Handle test connection clicks
                $(document).on('click', '.jeel-test-connection', function(e) {
                    e.preventDefault();
                    var $btn = $(this);
                    var $result = $btn.siblings('.jeel-test-result');
                    var mode = $btn.data('mode');
                    
                    $btn.prop('disabled', true).text('Testing...');
                    $result.html('');
                    
                    var clientId, clientSecret, entityId;
                    
                    if (mode === 'sandbox') {
                        clientId = $('input[name="woocommerce_jeel_pay_sandbox_client_id"]').val();
                        clientSecret = $('input[name="woocommerce_jeel_pay_sandbox_client_secret"]').val();
                        entityId = $('input[name="woocommerce_jeel_pay_sandbox_entity_id"]').val();
                    } else {
                        clientId = $('input[name="woocommerce_jeel_pay_production_client_id"]').val();
                        clientSecret = $('input[name="woocommerce_jeel_pay_production_client_secret"]').val();
                        entityId = $('input[name="woocommerce_jeel_pay_production_entity_id"]').val();
                    }
                    
                    if (!clientId || !clientSecret || !entityId) {
                        $result.html('<span style="color: #dc3545;">⚠️ Please enter Client ID, Client Secret, and Entity ID</span>');
                        $btn.prop('disabled', false).text('Test ' + (mode === 'sandbox' ? 'Sandbox' : 'Production') + ' Connection');
                        return;
                    }
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'jeel_test_connection',
                            mode: mode,
                            client_id: clientId,
                            client_secret: clientSecret,
                            entity_id: entityId,
                            nonce: jeelPayAdmin.nonce
                        },
                        success: function(response) {
                            if (response.success) {
                                $result.html('<span style="color: #28a745;">✓ Connection successful!</span>');
                            } else {
                                var message = response.data && response.data.message ? response.data.message : 'Unknown error';
                                $result.html('<span style="color: #dc3545;">✗ Connection failed: ' + message + '</span>');
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Jeel Pay Test Connection Error:', xhr.responseText);
                            $result.html('<span style="color: #dc3545;">✗ Connection test failed. Check browser console for details.</span>');
                        },
                        complete: function() {
                            $btn.prop('disabled', false).text('Test ' + (mode === 'sandbox' ? 'Sandbox' : 'Production') + ' Connection');
                        }
                    });
                });
            }
        },
        
        /**
         * Handle sandbox mode toggle
         */
        handleSandboxToggle: function() {
            var $sandboxCheckbox = $('#woocommerce_jeel_pay_sandbox_mode');
            
            if ($sandboxCheckbox.length) {
                var toggleCredentialRows = function() {
                    var isSandbox = $sandboxCheckbox.is(':checked');
                    
                    // Show/hide credential rows based on mode
                    var $sandboxRows = $('input[name^="woocommerce_jeel_pay_sandbox_"]').closest('tr');
                    var $prodRows = $('input[name^="woocommerce_jeel_pay_production_"]').closest('tr');
                    
                    if (isSandbox) {
                        $sandboxRows.show();
                        $prodRows.hide();
                    } else {
                        $sandboxRows.hide();
                        $prodRows.show();
                    }
                };
                
                // Initial state
                toggleCredentialRows();
                
                // On change
                $sandboxCheckbox.on('change', toggleCredentialRows);
            }
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        JeelPayAdmin.init();
    });
    
})(jQuery);
