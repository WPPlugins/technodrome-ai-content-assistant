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

            // Normalize license key: replace spaces with dashes
            let licenseKey = $licenseInput.val().trim().replace(/\s+/g, '-');

            // Update the input field to show normalized key
            $licenseInput.val(licenseKey);

            const siteUrl = $siteInput.val().trim();

            // Validation - Empty key resets to FREE
            if (!licenseKey) {
                this.resetToFree();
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

            // Reset to FREE on validation error (invalid key)
            this.resetToFree();
        },

        resetToFree: function() {
            // v3.5.4: Auto-reset to FREE when license key is empty or invalid

            const $licenseInput = $('#taics-license-key');
            const $validateBtn = $('#taics-validate-license-btn');

            // Show loading state
            this.setLoadingState($validateBtn, true);
            this.showNotification('Resetting to FREE tier...', 'info');

            // AJAX request to reset license (v3.5.4) - Use taicsData for correct nonce
            $.ajax({
                url: window.taicsData?.ajax_url || window.taics_license.ajax_url,
                type: 'POST',
                data: {
                    action: 'taics_reset_license_to_free',
                    nonce: window.taicsData?.nonce || window.taics_license.nonce
                },
                timeout: 10000,
                success: (response) => {
                    if (response.success) {
                        // Clear license input field
                        $licenseInput.val('');

                        this.showNotification('Successfully reset to FREE tier. Please reload page.', 'success');

                        // Update UI
                        const $planBadge = $('.taics-header-version');
                        if ($planBadge.length) {
                            $planBadge.removeClass('taics-plan-free taics-plan-pro taics-plan-premium');
                            $planBadge.addClass('taics-plan-free');
                            $planBadge.text('FREE');
                        }

                        // Refresh dashboard restrictions
                        if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.refreshLicenseRestrictions === 'function') {
                            setTimeout(() => {
                                window.TAICS_Dashboard.refreshLicenseRestrictions();
                            }, 500);
                        }

                        // Optional reload after delay
                        setTimeout(() => {
                            if (confirm('Reset to FREE successful! Reload page to apply changes?')) {
                                window.location.reload();
                            }
                        }, 1500);
                    } else {
                        this.showNotification(response.data || 'Failed to reset license', 'error');
                    }
                },
                error: (xhr, status, error) => {
                    console.error('Reset license AJAX error:', {xhr, status, error});
                    this.showNotification('Failed to reset license. Please try again.', 'error');
                },
                complete: () => {
                    this.setLoadingState($validateBtn, false);
                }
            });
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