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
                console.log('TAICS Default Tone already initialized');
                return;
            }

            console.log('Initializing TAICS Default Tone v3.4.0 (AutoSave REVOLUCIJA)');

            // Bind events
            this.bindEvents();

            // Set initial field state based on save/edit button
            this.updateFieldState();

            this.state.initialized = true;
            console.log('TAICS Default Tone initialized successfully');
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            const self = this;

            // Handle tone selection change - trigger AutoSave
            $(this.config.fieldId).on('change.taics-default-tone', function() {
                const selectedValue = $(this).val();
                self.handleToneChange(selectedValue);
            });

            // Listen for profile switches
            $(document).on('taics_profile_switched.default-tone', function(e, profileId) {
                self.handleProfileSwitch(profileId);
            });

            // Listen for profile loaded events
            $(document).on('taics_profile_loaded.default-tone', function(e, data) {
                self.handleProfileLoaded(data);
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
                console.log('Default tone field is locked, change ignored');
                return;
            }

            this.state.currentValue = selectedValue;

            // Trigger AutoSave event - profile-buttons.js will save to profile
            $(document).trigger('taics_field_changed.autosave', ['default_tone', selectedValue]);

            console.log('Default tone changed to:', selectedValue);
        },

        /**
         * Handle profile switch
         */
        handleProfileSwitch: function(profileId) {
            console.log('Profile switched to:', profileId);
            // Profile data will be loaded via profile_loaded event
        },

        /**
         * Handle profile loaded event
         * Set field value from loaded profile data
         */
        handleProfileLoaded: function(data) {
            if (data && data.default_tone) {
                this.setValue(data.default_tone);
                console.log('Default tone loaded from profile:', data.default_tone);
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
            console.log('Default tone field locked');
        },

        /**
         * Unlock the field
         */
        unlockField: function() {
            const $field = $(this.config.fieldId);
            $field.prop('disabled', false).removeClass('taics-field-locked');
            this.state.isLocked = false;
            console.log('Default tone field unlocked');
        },

        /**
         * Cleanup function
         */
        cleanup: function() {
            $(this.config.fieldId).off('.taics-default-tone');
            $(document).off('.default-tone');
            this.state.initialized = false;
            console.log('TAICS Default Tone cleaned up');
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
