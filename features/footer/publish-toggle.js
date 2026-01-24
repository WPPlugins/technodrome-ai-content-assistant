(function($) {
    'use strict';

    const TAICS_Publish_Toggle = {
        isPublishEnabled: false,
        
        init: function() {
            this.loadInitialState();
            this.bindEvents();
        },
        
        loadInitialState: function() {
            const $toggle = $('#taics-publish-toggle');
            const initialState = $toggle.data('state');
            
            this.isPublishEnabled = (initialState === 'on');
            this.updateToggleUI();
        },
        
        bindEvents: function() {
            $('#taics-publish-toggle').off('click.taics-publish');
            $('#taics-publish-toggle').on('click.taics-publish', this.togglePublish.bind(this));
        },
        
        togglePublish: function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            this.isPublishEnabled = !this.isPublishEnabled;
            this.updateToggleUI();
            this.savePublishPreference();
            
            // Trigger custom event for other modules
            $(document).trigger('taics_publish_toggle_changed', [this.isPublishEnabled]);
            
        },
        
        updateToggleUI: function() {
            const $toggle = $('#taics-publish-toggle');
            const $statusText = $toggle.siblings('.taics-toggle-container').find('.taics-toggle-status');

            // Remove existing classes
            $toggle.removeClass('taics-toggle-on taics-toggle-off');

            if (this.isPublishEnabled) {
                // Set to ON state
                $toggle.addClass('taics-toggle-on');
                $toggle.data('state', 'on');
                $statusText.text('YES');
                
                // Force animation via CSS
                $toggle.find('.taics-toggle-slider').css({
                    'transform': 'translateX(24px)',
                    'transition': 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)'
                });
                
            } else {
                // Set to OFF state
                $toggle.addClass('taics-toggle-off');
                $toggle.data('state', 'off');
                $statusText.text('NO');
                
                // Force animation via CSS
                $toggle.find('.taics-toggle-slider').css({
                    'transform': 'translateX(0px)',
                    'transition': 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)'
                });
            }

            // Trigger a reflow to ensure animation
            $toggle[0].offsetHeight;
        },
        
        savePublishPreference: function() {
            $.ajax({
                url: window.taicsData?.ajax_url || '/wp-admin/admin-ajax.php',
                method: 'POST',
                data: {
                    action: 'taics_save_auto_publish',
                    nonce: taics_ajax?.nonce || '',
                    auto_publish: this.isPublishEnabled ? '1' : '0'
                },
                success: (response) => {
                    if (response.success) {
                    } else {
                    }
                },
                error: (xhr, status, error) => {
                }
            });
        },
        
        // Public method to get current state
        isPublishOn: function() {
            return this.isPublishEnabled;
        },
        
        // Method to programmatically set publish state
        setPublishState: function(enabled) {
            if (this.isPublishEnabled !== enabled) {
                this.isPublishEnabled = enabled;
                this.updateToggleUI();
                this.savePublishPreference();
            }
        },
        
        cleanup: function() {
            $('#taics-publish-toggle').off('click.taics-publish');
        }
    };

    $(document).ready(function() {
        TAICS_Publish_Toggle.init();
        window.TAICS_Publish_Toggle = TAICS_Publish_Toggle;
    });

})(jQuery);