(function($) {
    'use strict';

    const TAICS_Notifications = {
        container: null,
        isInitialized: false,

        init: function() {
            if (this.isInitialized) return;
            
            this.createContainer();
            this.isInitialized = true;
            
            // Show initialization notification only after a small delay
            setTimeout(() => {
                this.showPluginInitialization();
            }, 300);
            
        },

        createContainer: function() {
            if (!this.container) {
                this.container = $('<div id="taics-toast-container"></div>').appendTo('body');
            }
        },

        showPluginInitialization: function() {
            // Get license info from global data
            const userPlan = window.taicsData?.user?.plan || 'free';
            const licenseStatus = window.taicsData?.license?.status || 'inactive';

            // Main initialization message (without version number)
            this.showNotification(
                'AI Content Assistant loaded successfully',
                'success',
                4000
            );

            // License and plan info (slight delay for better UX)
            setTimeout(() => {
                const planMessage = this.getPlanMessage(userPlan, licenseStatus);
                this.showNotification(planMessage, 'info', 5000);
            }, 1000);

            // Default profile loaded message (another slight delay)
            setTimeout(() => {
                this.showNotification(
                    'Profile 1 loaded as default profile',
                    'info',
                    3000
                );
            }, 2000);
        },

        getPlanMessage: function(plan, status) {
            const planUpper = plan.toUpperCase();
            
            if (status === 'active') {
                switch(plan.toLowerCase()) {
                    case 'free':
                        return `${planUpper} version active - Basic features unlocked`;
                    case 'pro':
                        return `${planUpper} version active - Advanced features unlocked`;
                    case 'premium':
                        return `${planUpper} version active - All features unlocked`;
                    default:
                        return `${planUpper} version active`;
                }
            } else {
                return `${planUpper} version - License verification pending`;
            }
        },

        showProfileLoaded: function(profileNumber) {
            this.showNotification(
                `Profile ${profileNumber} loaded successfully`,
                'success',
                3000
            );
        },

        showProfileSaved: function(profileNumber) {
            this.showNotification(
                `Profile ${profileNumber} saved successfully`,
                'success',
                3000
            );
        },

        showLicenseUpdate: function(status, plan) {
            if (status === 'activated') {
                this.showNotification(
                    `${plan.toUpperCase()} license activated successfully`,
                    'success',
                    4000
                );
            } else if (status === 'deactivated') {
                this.showNotification(
                    'License deactivated - Switched to FREE version',
                    'warning',
                    4000
                );
            } else if (status === 'expired') {
                this.showNotification(
                    'License expired - Please renew your subscription',
                    'error',
                    6000
                );
            } else if (status === 'invalid') {
                this.showNotification(
                    'Invalid license key - Please check and try again',
                    'error',
                    5000
                );
            }
        },

        showAPIStatusUpdate: function(provider, status) {
            if (status === 'connected') {
                this.showNotification(
                    `${provider} API connected successfully`,
                    'success',
                    3000
                );
            } else if (status === 'disconnected') {
                this.showNotification(
                    `${provider} API disconnected`,
                    'warning',
                    3000
                );
            } else if (status === 'error') {
                this.showNotification(
                    `${provider} API connection failed - Check your API key`,
                    'error',
                    5000
                );
            }
        },

        showContentGenerated: function(title) {
            const truncatedTitle = title.length > 50 ? title.substring(0, 47) + '...' : title;
            this.showNotification(
                `Article "${truncatedTitle}" generated successfully`,
                'success',
                4000
            );
        },

        showGenerationError: function(error) {
            this.showNotification(
                `Content generation failed: ${error}`,
                'error',
                6000
            );
        },

        showTemplateChanged: function(templateId) {
            this.showNotification(
                `Template ${templateId} selected`,
                'info',
                2000
            );
        },

        showPhotoUploaded: function(position) {
            this.showNotification(
                `Image uploaded to position ${position}`,
                'success',
                2000
            );
        },

        showUpgradeRequired: function(feature) {
            this.showNotification(
                `${feature} requires PRO or PREMIUM version`,
                'warning',
                4000
            );
        },

        showSystemStatus: function() {
            const userPlan = window.taicsData?.user?.plan || 'free';
            const activeProfile = window.TAICS_Profile_Buttons?.activeProfile || 1;
            const apiStatus = window.TAICS_API_Status?.getStatus?.() || 'unknown';
            
            this.showNotification(
                `System Status: ${userPlan.toUpperCase()} | Profile ${activeProfile} | API: ${apiStatus}`,
                'info',
                5000
            );
        },

        showNotification: function(message, type = 'info', duration = 5000) {
            this.createContainer();
            
            const toast = $('<div class="taics-toast"></div>')
                .addClass(`taics-toast-${type}`)
                .text(message)
                .appendTo(this.container);

            // Animate show
            setTimeout(() => {
                toast.addClass('taics-toast-show');
            }, 50);

            // Hide on click
            toast.on('click', () => {
                this.hideNotification(toast);
            });

            // Auto hide after duration
            setTimeout(() => {
                this.hideNotification(toast);
            }, duration);
        },

        hideNotification: function(toast) {
            toast.removeClass('taics-toast-show');
            setTimeout(() => {
                toast.remove();
            }, 300);
        },

        // Batch notifications for multiple actions
        showBatchNotification: function(messages, type = 'info', duration = 6000) {
            const batchMessage = messages.join(' | ');
            this.showNotification(batchMessage, type, duration);
        },

        // Clear all notifications
        clearAll: function() {
            if (this.container) {
                this.container.find('.taics-toast').each((index, toast) => {
                    this.hideNotification($(toast));
                });
            }
        },

        cleanup: function() {
            if (this.container) {
                this.container.remove();
                this.container = null;
            }
            this.isInitialized = false;
        },

        // Alias for showNotification - used by other modules
        show: function(message, type = 'info', duration = 5000) {
            return this.showNotification(message, type, duration);
        }
    };

    // Expose to global scope
    window.TAICS_Notifications = TAICS_Notifications;

})(jQuery);