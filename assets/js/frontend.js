/**
 * Jeel Pay Frontend JavaScript
 *
 * @package Jeel_Pay_WooCommerce
 */

(function($) {
    'use strict';

    var JeelPay = {
        
        /**
         * Initialize
         */
        init: function() {
            this.setupEventListeners();
            this.validateMobileNumber();
        },
        
        /**
         * Setup event listeners
         */
        setupEventListeners: function() {
            var self = this;
            
            // Update cost breakdown when payment method changes
            $(document.body).on('change', 'input[name="payment_method"]', function() {
                if ($(this).val() === 'jeel_pay') {
                    self.showCostBreakdown();
                } else {
                    self.hideCostBreakdown();
                }
            });
            
            // Update cost breakdown on checkout update
            $(document.body).on('updated_checkout', function() {
                if ($('#payment_method_jeel_pay').is(':checked')) {
                    self.showCostBreakdown();
                }
            });
            
            // Mobile number validation
            $('#jeel_mobile_number').on('input', function() {
                self.validateMobileInput($(this));
            });
        },
        
        /**
         * Show cost breakdown
         */
        showCostBreakdown: function() {
            var $breakdown = $('#jeel-cost-breakdown');
            if ($breakdown.length) {
                $breakdown.slideDown(300);
            }
        },
        
        /**
         * Hide cost breakdown
         */
        hideCostBreakdown: function() {
            var $breakdown = $('#jeel-cost-breakdown');
            if ($breakdown.length) {
                $breakdown.slideUp(300);
            }
        },
        
        /**
         * Validate mobile number input
         */
        validateMobileInput: function($input) {
            var value = $input.val().replace(/\D/g, '');
            
            // Format the number
            if (value.length > 0 && value[0] !== '0') {
                value = '0' + value;
            }
            
            // Limit to 10 digits
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            
            $input.val(value);
            
            // Visual feedback
            if (value.length === 10 && /^05[0-9]{8}$/.test(value)) {
                $input.removeClass('jeel-invalid').addClass('jeel-valid');
            } else if (value.length > 0) {
                $input.removeClass('jeel-valid').addClass('jeel-invalid');
            } else {
                $input.removeClass('jeel-valid jeel-invalid');
            }
        },
        
        /**
         * Validate mobile number
         */
        validateMobileNumber: function() {
            $(document.body).on('checkout_error', function() {
                var $mobileField = $('#jeel_mobile_number');
                if ($mobileField.length && $('#payment_method_jeel_pay').is(':checked')) {
                    var value = $mobileField.val();
                    if (!value || !/^05[0-9]{8}$/.test(value)) {
                        $mobileField.addClass('jeel-invalid');
                        $mobileField.focus();
                    }
                }
            });
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        JeelPay.init();
    });
    
})(jQuery);
