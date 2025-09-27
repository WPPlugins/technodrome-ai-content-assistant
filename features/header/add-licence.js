/**
 * TAICS License Validation Handler
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.1
 */

(function($) {
    'use strict';

    const TAICS_License_Handler = {
        init: function() {
            this.bindEvents();
            console.log('TAICS License Handler initialized');
        },

        bindEvents: function() {
            // Header license validation button
            $(document).on('click', '#taics-validate-license-btn', this.handleLicenseValidation.bind(this));
            
            // Optional: validate on Enter key in license input
            $(document).on('keypress', '#taics-license-key', function(e) {
                if (e.which === 13) { // Enter key
                    e.preventDefault();
                    TAICS_License_Handler.handleLicenseValidation();
                }
            });
        },

        handleLicenseValidation: function(e) {
            if (e) {
                e.preventDefault();
            }

            const $licenseInput = $('#taics-license-key');
            const $siteInput = $('#taics-site-url');
            const $validateBtn = $('#taics-validate-license-btn');
            
            const licenseKey = $licenseInput.val().trim();
            const siteUrl = $siteInput.val().trim();

            // Validation
            if (!licenseKey) {
                this.showNotification(window.taics_license.messages.empty_key, 'error');
                $licenseInput.focus();
                return;
            }

            if (!siteUrl) {
                this.showNotification('Please enter site URL', 'error');
                $siteInput.focus();
                return;
            }

            // Show loading state
            this.setLoadingState($validateBtn, true);
            this.showNotification(window.taics_license.messages.validating, 'info');

            // AJAX request
            $.ajax({
                url: window.taics_license.ajax_url,
                type: 'POST',
                data: {
                    action: 'taics_validate_license',
                    license_key: licenseKey,
                    site_url: siteUrl,
                    nonce: window.taics_license.nonce
                },
                timeout: 15000,
                success: this.handleValidationSuccess.bind(this),
                error: this.handleValidationError.bind(this),
                complete: function() {
                    TAICS_License_Handler.setLoadingState($validateBtn, false);
                }
            });
        },

        handleValidationSuccess: function(response) {
            if (response.success) {
                this.showNotification(window.taics_license.messages.valid, 'success');
                
                // Update UI with license data if available
                if (response.data) {
                    this.updateLicenseUI(response.data);
                }

                // Refresh license restrictions in dashboard
                if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.refreshLicenseRestrictions === 'function') {
                    setTimeout(() => {
                        window.TAICS_Dashboard.refreshLicenseRestrictions();
                    }, 500);
                }

                // Optionally reload page after short delay
                setTimeout(() => {
                    if (confirm('License validated successfully! Reload page to apply changes?')) {
                        window.location.reload();
                    }
                }, 1500);
                
            } else {
                const errorMessage = response.data || window.taics_license.messages.invalid;
                this.showNotification(errorMessage, 'error');
            }
        },

        handleValidationError: function(xhr, status, error) {
            console.error('License validation AJAX error:', {xhr, status, error});
            
            let errorMessage = window.taics_license.messages.error;
            
            if (status === 'timeout') {
                errorMessage = 'Validation timeout. Please check your connection.';
            } else if (xhr.status === 0) {
                errorMessage = 'Connection failed. Please check your internet connection.';
            } else if (xhr.status >= 500) {
                errorMessage = 'Server error. Please try again later.';
            }
            
            this.showNotification(errorMessage, 'error');
        },

        updateLicenseUI: function(licenseData) {
            // Update plan badge if available
            if (licenseData.plan) {
                const $planBadge = $('.taics-header-version');
                if ($planBadge.length) {
                    // Remove old plan classes
                    $planBadge.removeClass('taics-plan-free taics-plan-pro taics-plan-premium');
                    // Add new plan class
                    $planBadge.addClass('taics-plan-' + licenseData.plan.toLowerCase());
                    // Update text
                    $planBadge.text(licenseData.plan.toUpperCase());
                }
            }

            // Mask license key in input
            const $licenseInput = $('#taics-license-key');
            const fullKey = $licenseInput.val();
            if (fullKey.length > 8) {
                const maskedKey = fullKey.substring(0, 8) + '...' + fullKey.substring(fullKey.length - 4);
                $licenseInput.val(maskedKey);
            }
        },

        setLoadingState: function($button, isLoading) {
            if (isLoading) {
                $button.prop('disabled', true);
                $button.html('⏳'); // Loading spinner
                $button.attr('title', 'Validating...');
            } else {
                $button.prop('disabled', false);
                $button.html('🔑'); // Original key icon
                $button.attr('title', 'Validate License');
            }
        },

        showNotification: function(message, type) {
            // Use TAICS Dashboard notification system if available
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } 
            // Fallback to TAICS_Notifications if available
            else if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showNotification === 'function') {
                window.TAICS_Notifications.showNotification(message, type);
            }
            // Final fallback to alert
            else {
                const prefix = type.toUpperCase() + ': ';
                alert(prefix + message);
            }
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        // Small delay to ensure all other scripts are loaded
        setTimeout(function() {
            TAICS_License_Handler.init();
        }, 100);
    });

    // Expose to global scope for testing/debugging
    window.TAICS_License_Handler = TAICS_License_Handler;

})(jQuery);