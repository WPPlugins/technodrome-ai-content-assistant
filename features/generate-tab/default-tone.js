/**
 * Default Tone Field Handler - TAICS Generate Tab
 * Handles default tone selection and profile integration
 *
 * v3.4.0: Uses AutoSave REVOLUCIJA - no localStorage, profile-based storage
 *
 * @package TAICS_Content_Assistant
 * @version 3.4.0
 */

(function($) {
    'use strict';

    const TAICS_Default_Tone = {

        // Configuration
        config: {
            fieldId: '#taics-default-tone',
            defaultValue: 'article-specific',
            profileKey: 'default_tone'
        },

        // State management - simplified, always unlocked for AutoSave
        state: {
            initialized: false,
            currentValue: 'article-specific'
        },

        /**
         * Initialize the default tone functionality
         */
        init: function() {
            if (this.state.initialized) {
                return;
            }
            this.bindEvents();
            this.state.initialized = true;
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            const self = this;

            // Handle tone selection change - uses .autosave namespace so profile-buttons.js detects it
            $(this.config.fieldId).on('change.autosave', function() {
                const selectedValue = $(this).val();
                self.handleToneChange(selectedValue);
            });

            // Listen for profile loaded events
            $(document).on('taics_profile_loaded.default-tone', function(e, profileNumber, profileData) {
                self.handleProfileLoaded(profileData);
            });
        },

        /**
         * Handle tone selection change
         * Triggers AutoSave to save the change to profile
         */
        handleToneChange: function(selectedValue) {
            this.state.currentValue = selectedValue;
            // Event is already triggered by the dropdown change - no need to trigger again!
            // profile-buttons.js will catch the change.autosave event automatically
        },

        /**
         * Handle profile loaded event
         * Set field value from loaded profile data
         */
        handleProfileLoaded: function(data) {
            if (data && data.default_tone) {
                this.setValue(data.default_tone);
            } else {
                this.setValue(this.config.defaultValue);
            }
        },

        /**
         * Set field value
         */
        setValue: function(value) {
            const $field = $(this.config.fieldId);
            if ($field.length) {
                $field.val(value);
                this.state.currentValue = value;
            }
        },

        /**
         * Get current field value - FIX: Added for AutoSave compatibility
         */
        getValue: function() {
            return this.state.currentValue || this.config.defaultValue;
        },

        /**
         * Cleanup function
         */
        cleanup: function() {
            $(this.config.fieldId).off('.taics-default-tone');
            $(document).off('.default-tone');
            this.state.initialized = false;
        }
    };

    // Export immediately to global scope
    window.TAICS_Default_Tone = TAICS_Default_Tone;

    // Initialize when document is ready
    $(document).ready(function() {
        TAICS_Default_Tone.init();
    });

})(jQuery);
