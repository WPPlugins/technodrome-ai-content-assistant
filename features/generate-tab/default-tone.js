/**
 * Default Tone Field Handler - TAICS Generate Tab
 * Handles default tone selection and profile integration
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.0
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
            
            console.log('Initializing TAICS Default Tone v2.0.0');
            
            // Bind events
            this.bindEvents();
            
            // Load saved value from localStorage or profile
            this.loadSavedValue();
            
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
            
            // Handle tone selection change
            $(this.config.fieldId).on('change.taics-default-tone', function() {
                const selectedValue = $(this).val();
                self.handleToneChange(selectedValue);
            });
            
            // Listen for profile switches
            $(document).on('taics_profile_switched.default-tone', function(e, profileId) {
                self.handleProfileSwitch(profileId);
            });
            
            // Listen for profile save/load events
            $(document).on('taics_profile_saved.default-tone', function(e, data) {
                self.handleProfileSaved(data);
            });
            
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
         */
        handleToneChange: function(selectedValue) {
            if (this.state.isLocked) {
                console.log('Default tone field is locked, change ignored');
                return;
            }
            
            this.state.currentValue = selectedValue;
            
            // Save to localStorage for current session
            this.saveToStorage(selectedValue);
            
            // Trigger change event for other modules
            $(document).trigger('taics_default_tone_changed', [selectedValue]);
            
            console.log('Default tone changed to:', selectedValue);
        },
        
        /**
         * Handle profile switch
         */
        handleProfileSwitch: function(profileId) {
            console.log('Profile switched to:', profileId);
            this.loadProfileData(profileId);
        },
        
        /**
         * Handle profile saved event
         */
        handleProfileSaved: function(data) {
            console.log('Profile saved, current tone:', this.state.currentValue);
            // Data is already saved by save-edit-button.js
        },
        
        /**
         * Handle profile loaded event
         */
        handleProfileLoaded: function(data) {
            if (data && data.default_tone) {
                this.setValue(data.default_tone);
                console.log('Default tone loaded from profile:', data.default_tone);
            }
        },
        
        /**
         * Load saved value from storage or profile
         */
        loadSavedValue: function() {
            // Try to load from current active profile
            const activeProfile = this.getActiveProfile();
            const savedValue = this.loadFromStorage(activeProfile);
            
            if (savedValue) {
                this.setValue(savedValue);
            } else {
                this.setValue(this.config.defaultValue);
            }
        },
        
        /**
         * Load profile-specific data
         */
        loadProfileData: function(profileId) {
            const profileData = this.loadFromStorage(profileId);
            if (profileData) {
                this.setValue(profileData);
            } else {
                this.setValue(this.config.defaultValue);
            }
        },
        
        /**
         * Save to localStorage with profile key
         */
        saveToStorage: function(value, profileId = null) {
            try {
                const profile = profileId || this.getActiveProfile();
                const storageKey = `taics_profile_${profile}_default_tone`;
                localStorage.setItem(storageKey, value);
                
                // Also save to general profile data
                const generalKey = `taics_profile_${profile}`;
                const existingData = JSON.parse(localStorage.getItem(generalKey) || '{}');
                existingData.default_tone = value;
                localStorage.setItem(generalKey, JSON.stringify(existingData));
                
            } catch (error) {
                console.error('Error saving default tone to storage:', error);
            }
        },
        
        /**
         * Load from localStorage
         */
        loadFromStorage: function(profileId = null) {
            try {
                const profile = profileId || this.getActiveProfile();
                
                // Try specific key first
                const storageKey = `taics_profile_${profile}_default_tone`;
                let value = localStorage.getItem(storageKey);
                
                // If not found, try general profile data
                if (!value) {
                    const generalKey = `taics_profile_${profile}`;
                    const profileData = JSON.parse(localStorage.getItem(generalKey) || '{}');
                    value = profileData.default_tone;
                }
                
                return value || this.config.defaultValue;
                
            } catch (error) {
                console.error('Error loading default tone from storage:', error);
                return this.config.defaultValue;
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
         */
        getValue: function() {
            const $field = $(this.config.fieldId);
            return $field.length ? $field.val() : this.config.defaultValue;
        },
        
        /**
         * Get active profile number
         */
        getActiveProfile: function() {
            const activeBtn = $('.taics-profile-btn-wide.active, .taics-profile-btn-medium.active');
            return activeBtn.length ? activeBtn.data('profile') : 1;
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
         * Get current data for profile saving
         */
        getCurrentData: function() {
            return {
                default_tone: this.getValue()
            };
        },
        
        /**
         * Load data from profile
         */
        loadProfileData: function(data) {
            if (data && data.default_tone) {
                this.setValue(data.default_tone);
            }
        },
        
        /**
         * Show notification
         */
        showNotification: function(message, type) {
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
                console.log(`${type.toUpperCase()}: ${message}`);
            }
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