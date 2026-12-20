(function($) {
    'use strict';

    const TAICS_Publish_Toggle = {
        isPublishEnabled: false,
        
        init: function() {
            if (this.initialized) return;
            this.initialized = true;
            $(window).on('pageshow.taicsPublish', () => this.loadInitialState());
            $(document).on('taics_profile_loaded.taicsPublish taics_profile_changed.taicsPublish', () => this.loadInitialState());
            this.loadInitialState();
            this.bindEvents();
        },
        
        loadInitialState: function() {
            this.isPublishEnabled = false;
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

            
            // Trigger custom event for other modules
            $(document).trigger('taics_publish_toggle_changed', [this.isPublishEnabled]);
            
        },
        
        updateToggleUI: function() {
            const on = this.isPublishEnabled;
            $('#taics-publish-toggle').toggleClass('taics-toggle-on', on).toggleClass('taics-toggle-off', !on)
                .attr('aria-checked', String(on)).attr('data-state', on ? 'on' : 'off')
                .siblings('.taics-toggle-status').text(on ? 'ON' : 'OFF');
            $('#taics-generate-content-btn').attr('title', on ? 'Generate and publish now' : 'Generate a draft');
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

            }
        },
        
        cleanup: function() {
            this.initialized = false;
            $(window).off('.taicsPublish');
            $(document).off('.taicsPublish');
            $('#taics-publish-toggle').off('click.taics-publish');
        }
    };

    $(document).ready(function() {
        TAICS_Publish_Toggle.init();
        window.TAICS_Publish_Toggle = TAICS_Publish_Toggle;
    });

})(jQuery);