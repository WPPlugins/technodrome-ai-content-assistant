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

        // State management
        state: {
            initialized: false,
            currentValue: 'article-specific',
            isLocked: true
        },

        /**
         * Initialize the default tone functionality
         */
        init: function() {
            if (this.state.initialized) {
                return;
            }

            // Bind events
            this.bindEvents();

            // Set initial field state based on save/edit button
            this.updateFieldState();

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

            // Listen for profile switches
            $(document).on('taics_profile_switched.default-tone', function(e, profileId) {
                self.handleProfileSwitch(profileId);
            });

            // Listen for profile loaded events
            // v4.0.3 FIX: Event now passes (profileNumber, profileData) as parameters
            $(document).on('taics_profile_loaded.default-tone', function(e, profileNumber, profileData) {
                self.handleProfileLoaded(profileData);
            });

            // Listen for field lock/unlock events
            $(document).on('taics_fields_locked.default-tone', function() {
                self.lockField();
            });

            $(document).on('taics_fields_unlocked.default-tone', function() {
                self.unlockField();
            });
        },

        /**
         * Handle tone selection change
         * Triggers AutoSave to save the change to profile
         */
        handleToneChange: function(selectedValue) {
            if (this.state.isLocked) {
                return;
            }

            this.state.currentValue = selectedValue;

            // Event is already triggered by the dropdown change - no need to trigger again!
            // profile-buttons.js will catch the change.autosave event automatically
        },

        /**
         * Handle profile switch
         */
        handleProfileSwitch: function() {
            // Profile data will be loaded via profile_loaded event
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
         * Get current field value
         * Used by AutoSave to collect profile data
         */
        getValue: function() {
            const $field = $(this.config.fieldId);
            return $field.length ? $field.val() : this.config.defaultValue;
        },

        /**
         * Update field state based on save/edit button
         */
        updateFieldState: function() {
            if (window.TAICS_Save_Edit_Button && typeof window.TAICS_Save_Edit_Button.isInEditMode === 'function') {
                const isEditMode = window.TAICS_Save_Edit_Button.isInEditMode();
                if (isEditMode) {
                    this.unlockField();
                } else {
                    this.lockField();
                }
            } else {
                // Default to locked if save/edit button not available
                this.lockField();
            }
        },

        /**
         * Lock the field
         */
        lockField: function() {
            const $field = $(this.config.fieldId);
            $field.prop('disabled', true).addClass('taics-field-locked');
            this.state.isLocked = true;
        },

        /**
         * Unlock the field
         */
        unlockField: function() {
            const $field = $(this.config.fieldId);
            $field.prop('disabled', false).removeClass('taics-field-locked');
            this.state.isLocked = false;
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
        // Small delay to ensure other modules are loaded
        setTimeout(function() {
            if (!TAICS_Default_Tone.state.initialized) {
                TAICS_Default_Tone.init();
            }
        }, 150);
    });

})(jQuery);
