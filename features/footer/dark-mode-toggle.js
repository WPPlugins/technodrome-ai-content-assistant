/**
 * TAICS Dark Mode Toggle Handler - Fixed Animation
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

(function($) {
    'use strict';

    const TAICS_Dark_Mode_Toggle = {
        isDarkModeEnabled: false,
        
        init: function() {
            console.log('Initializing dark mode toggle module');
            this.loadInitialState();
            this.bindEvents();
        },
        
        loadInitialState: function() {
            const $toggle = $('#taics-dark-mode-toggle');
            const initialState = $toggle.data('state');
            
            this.isDarkModeEnabled = (initialState === 'on');
            this.updateToggleUI();
            this.applyDarkMode();
        },
        
        bindEvents: function() {
            $('#taics-dark-mode-toggle').off('click.taics-dark-mode');
            $('#taics-dark-mode-toggle').on('click.taics-dark-mode', this.toggleDarkMode.bind(this));
        },

        toggleDarkMode: function(e) {
            e.preventDefault();
            e.stopPropagation();

            this.isDarkModeEnabled = !this.isDarkModeEnabled;
            this.updateToggleUI();
            this.applyDarkMode();
            this.saveDarkModePreference();
            
            console.log('Dark mode toggled:', this.isDarkModeEnabled ? 'ON' : 'OFF');
        },

        updateToggleUI: function() {
            const $toggle = $('#taics-dark-mode-toggle');
            const $statusText = $toggle.siblings('.taics-toggle-container').find('.taics-toggle-status');

            // Remove existing classes
            $toggle.removeClass('taics-toggle-on taics-toggle-off');

            if (this.isDarkModeEnabled) {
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

        applyDarkMode: function() {
            if (this.isDarkModeEnabled) {
                $('body').addClass('taics-dark-mode');
            } else {
                $('body').removeClass('taics-dark-mode');
            }

            // Trigger custom event for other modules
            $(document).trigger('taics_dark_mode_changed', [this.isDarkModeEnabled]);
        },

        saveDarkModePreference: function() {
            $.ajax({
                url: window.taicsData?.ajax_url || '/wp-admin/admin-ajax.php',
                method: 'POST',
                data: {
                    action: 'taics_save_dark_mode',
                    nonce: taics_ajax?.nonce || '',
                    dark_mode: this.isDarkModeEnabled ? '1' : '0'
                },
                success: (response) => {
                    if (response.success) {
                        console.log('Dark mode preference saved successfully');
                    } else {
                        console.warn('Failed to save dark mode preference:', response.data);
                    }
                },
                error: (xhr, status, error) => {
                    console.warn('AJAX error saving dark mode preference:', error);
                }
            });
        },
        
        // Public method to get current state
        isDarkMode: function() {
            return this.isDarkModeEnabled;
        },
        
        // Method to programmatically set dark mode
        setDarkMode: function(enabled) {
            if (this.isDarkModeEnabled !== enabled) {
                this.isDarkModeEnabled = enabled;
                this.updateToggleUI();
                this.applyDarkMode();
                this.saveDarkModePreference();
            }
        },
        
        cleanup: function() {
            $('#taics-dark-mode-toggle').off('click.taics-dark-mode');
        }
    };

    $(document).ready(function() {
        TAICS_Dark_Mode_Toggle.init();
        window.TAICS_Dark_Mode_Toggle = TAICS_Dark_Mode_Toggle;
    });

})(jQuery);