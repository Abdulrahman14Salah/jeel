/**
 * Jeel Pay Modal Handler
 * Manages the checkout modal and iframe communication
 */

(function($) {
    'use strict';
    
    window.JeelPayModal = {
        
        /**
         * Initialize modal
         */
        init: function(config) {
            this.config = $.extend({
                successUrl: '',
                cancelUrl: '',
                orderId: 0,
                autoOpen: true,
                debug: false
            }, config);
            
            if (this.config.autoOpen) {
                this.show();
            }
            
            this.bindEvents();
            this.setupMessageListener();
            this.setupIframeMonitor();
        },
        
        /**
         * Show modal
         */
        show: function() {
            var self = this;
            
            setTimeout(function() {
                $('.jeel-pay-loading').fadeOut(300, function() {
                    $('#jeel-pay-modal-overlay').fadeIn(300);
                    self.trackIframeLoad();
                });
            }, 500);
        },
        
        /**
         * Hide modal
         */
        hide: function(callback) {
            $('#jeel-pay-modal-overlay').fadeOut(300, callback);
        },
        
        /**
         * Bind UI events
         */
        bindEvents: function() {
            var self = this;
            
            // Close button
            $('#jeel-close-modal').on('click', function(e) {
                e.preventDefault();
                self.confirmClose();
            });
            
            // Overlay click (optional)
            $('#jeel-pay-modal-overlay').on('click', function(e) {
                if ($(e.target).is('#jeel-pay-modal-overlay')) {
                    self.confirmClose();
                }
            });
            
            // Escape key
            $(document).on('keydown.jeelModal', function(e) {
                if (e.key === 'Escape') {
                    self.confirmClose();
                }
            });
            
            // Prevent body scroll when modal is open
            $('body').css('overflow', 'hidden');
        },
        
        /**
         * Setup postMessage listener for iframe communication
         */
        setupMessageListener: function() {
            var self = this;
            
            window.addEventListener('message', function(event) {
                self.handleMessage(event);
            }, false);
        },
        
        /**
         * Handle messages from iframe
         */
        handleMessage: function(event) {
            // Verify origin
            var allowedOrigins = [
                'checkout.jeel.co',
                'checkout.sandbox.jeel.co'
            ];
            
            var isAllowed = allowedOrigins.some(function(origin) {
                return event.origin.indexOf(origin) !== -1;
            });
            
            if (!isAllowed && !this.config.debug) {
                return;
            }
            
            this.log('Message received:', event.data);
            
            if (!event.data || typeof event.data !== 'object') {
                return;
            }
            
            // Handle different message types
            switch(event.data.type) {
                case 'PAYMENT_SUCCESS':
                case 'PAYMENT_COMPLETED':
                case 'CHECKOUT_COMPLETED':
                    this.handleSuccess(event.data);
                    break;
                    
                case 'PAYMENT_CANCELLED':
                case 'PAYMENT_FAILED':
                case 'CHECKOUT_CANCELLED':
                    this.handleCancel(event.data);
                    break;
                    
                case 'CHECKOUT_LOADED':
                    this.handleLoaded();
                    break;
                    
                case 'CHECKOUT_ERROR':
                    this.handleError(event.data);
                    break;
            }
        },
        
        /**
         * Setup iframe load monitoring
         */
        setupIframeMonitor: function() {
            var self = this;
            var iframe = document.getElementById('jeel-pay-iframe');
            
            if (!iframe) {
                return;
            }
            
            $(iframe).on('load', function() {
                self.log('Iframe loaded');
                $(iframe).addClass('loaded');
                
                // Try to detect URL changes (will fail due to cross-origin)
                try {
                    var iframeUrl = iframe.contentWindow.location.href;
                    self.checkUrlForCompletion(iframeUrl);
                } catch(e) {
                    // Expected - cross-origin restriction
                    self.log('Cross-origin restriction (normal behavior)');
                }
            });
        },
        
        /**
         * Track iframe load time
         */
        trackIframeLoad: function() {
            var self = this;
            var iframe = document.getElementById('jeel-pay-iframe');
            
            if (!iframe) {
                return;
            }
            
            var startTime = Date.now();
            
            $(iframe).on('load', function() {
                var loadTime = Date.now() - startTime;
                self.log('Iframe load time: ' + loadTime + 'ms');
            });
        },
        
        /**
         * Check URL for completion indicators
         */
        checkUrlForCompletion: function(url) {
            if (!url) {
                return;
            }
            
            var urlLower = url.toLowerCase();
            
            if (urlLower.includes('success') || 
                urlLower.includes('return') || 
                urlLower.includes('complete')) {
                this.handleSuccess();
            } else if (urlLower.includes('cancel') || 
                       urlLower.includes('failed') || 
                       urlLower.includes('error')) {
                this.handleCancel();
            }
        },
        
        /**
         * Handle successful payment
         */
        handleSuccess: function(data) {
            this.log('Payment successful', data);
            
            // Show success message
            this.showMessage('success', 'Payment completed successfully!');
            
            // Redirect after short delay
            var self = this;
            setTimeout(function() {
                window.location.href = self.config.successUrl;
            }, 1000);
        },
        
        /**
         * Handle cancelled/failed payment
         */
        handleCancel: function(data) {
            this.log('Payment cancelled or failed', data);
            
            // Show message
            this.showMessage('error', 'Payment was cancelled or failed');
            
            // Close and redirect
            var self = this;
            this.hide(function() {
                setTimeout(function() {
                    window.location.href = self.config.cancelUrl;
                }, 300);
            });
        },
        
        /**
         * Handle iframe loaded
         */
        handleLoaded: function() {
            this.log('Checkout loaded in iframe');
            $('#jeel-pay-iframe').addClass('loaded');
        },
        
        /**
         * Handle error
         */
        handleError: function(data) {
            this.log('Checkout error', data);
            
            var message = data.message || 'An error occurred during checkout';
            this.showMessage('error', message);
        },
        
        /**
         * Confirm close
         */
        confirmClose: function() {
            if (confirm('Are you sure you want to cancel the payment?')) {
                this.close();
            }
        },
        
        /**
         * Close modal
         */
        close: function() {
            var self = this;
            
            this.hide(function() {
                // Restore body scroll
                $('body').css('overflow', '');
                
                // Unbind events
                $(document).off('keydown.jeelModal');
                
                // Redirect to cancel URL
                if (self.config.cancelUrl) {
                    window.location.href = self.config.cancelUrl;
                }
            });
        },
        
        /**
         * Show message
         */
        showMessage: function(type, message) {
            var $message = $('<div class="jeel-modal-message jeel-modal-message-' + type + '">')
                .text(message)
                .appendTo('.jeel-modal-container');
            
            setTimeout(function() {
                $message.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        },
        
        /**
         * Log (if debug enabled)
         */
        log: function() {
            if (this.config.debug || window.jeelPayDebug) {
                console.log('[Jeel Pay Modal]', ...arguments);
            }
        },
        
        /**
         * Destroy modal
         */
        destroy: function() {
            $(document).off('keydown.jeelModal');
            $('body').css('overflow', '');
            $('#jeel-pay-modal-overlay').remove();
            $('#jeel-pay-modal-container').remove();
        }
    };
    
    // Auto-initialize if data attributes present
    $(function() {
        var $container = $('#jeel-pay-modal-container');
        
        if ($container.length) {
            var config = {
                successUrl: $container.data('success-url'),
                cancelUrl: $container.data('cancel-url'),
                orderId: $container.data('order-id'),
                debug: $container.data('debug') === true
            };
            
            window.JeelPayModal.init(config);
        }
    });
    
})(jQuery);
