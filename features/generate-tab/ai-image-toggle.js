/**
 * AI Image Toggle Module
 * Handles the AI Image Generation toggle button in Generate tab
 *
 * @package TAICS_Content_Assistant
 * @version 3.3.0
 */

(function($) {
    'use strict';

    window.TAICS_AI_Image_Toggle = {
        /**
         * Internal state
         */
        isImageEnabled: false,

        /**
         * Initialize the AI Image toggle module
         */
        init: function() {
            this.bindEvents();
            // DO NOT loadInitialState() here - it causes race condition with profile loading
            // Toggle state will be set by syncWithProfileData() after profile loads
        },

        /**
         * Bind event listeners
         */
        bindEvents: function() {
            const self = this;

            // Toggle button click
            $('#taics-ai-image-toggle').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                // Don't toggle if disabled
                if ($(this).prop('disabled')) {
                    return;
                }

                self.toggleImage(e);
            });

            // Accessibility: Space/Enter key support
            $('#taics-ai-image-toggle').on('keydown', function(e) {
                if (e.key === ' ' || e.key === 'Enter') {
                    e.preventDefault();
                    if (!$(this).prop('disabled')) {
                        self.toggleImage(e);
                    }
                }
            });
        },

        /**
         * Toggle AI Image state
         */
        toggleImage: function(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }

            // Toggle state
            this.isImageEnabled = !this.isImageEnabled;

            // Update UI
            this.updateToggleUI();

            // AUTOSAVE REVOLUCIJA: Triggeruj autosave event umesto localStorage
            $(document).trigger('taics_ai_image_toggled.autosave', [this.isImageEnabled]);

            // Trigger custom event for other modules to listen
            $(document).trigger('taics:ai-image-toggled', [this.isImageEnabled]);
        },

        /**
         * Update toggle button UI
         */
        updateToggleUI: function() {
            const $toggle = $('#taics-ai-image-toggle');
            const $statusText = $toggle.siblings('.taics-toggle-status');

            if (this.isImageEnabled) {
                // ON state
                $toggle
                    .removeClass('taics-toggle-off')
                    .addClass('taics-toggle-on')
                    .attr('data-state', 'on')
                    .attr('aria-checked', 'true');

                $statusText.text('YES').css('color', '#28a745');
            } else {
                // OFF state
                $toggle
                    .removeClass('taics-toggle-on')
                    .addClass('taics-toggle-off')
                    .attr('data-state', 'off')
                    .attr('aria-checked', 'false');

                $statusText.text('NO').css('color', '#6c757d');
            }
        },

        /**
         * Load AI Image state from profile (AUTOSAVE REVOLUCIJA)
         * Called by profile-buttons.js when loading profile data
         */
        loadFromProfile: function(profileData) {
            if (!profileData || !profileData.ai_image) {
                // Default to OFF if no profile data
                this.isImageEnabled = false;
                this.updateToggleUI();
                console.log('TAICS AI Image: Loaded from profile (default OFF)');
                return;
            }

            const aiImageEnabled = profileData.ai_image.enabled || false;
            this.isImageEnabled = aiImageEnabled;
            this.updateToggleUI();

            console.log('TAICS AI Image: Loaded from profile:', aiImageEnabled);
        },

        /**
         * Get AI Image state (used by profile-buttons.js)
         */
        getValue: function() {
            return {
                enabled: this.isImageEnabled,
                count: 1,  // Default to 1 image
                style: 'realistic'  // Default style
            };
        },

        /**
         * Set AI Image state from profile data (used by profile-buttons.js)
         */
        setValue: function(aiImageData) {
            if (!aiImageData || typeof aiImageData !== 'object') {
                return;
            }

            // Extract enabled state from the object
            const enabled = aiImageData.enabled === true;

            if (this.isImageEnabled !== enabled) {
                this.isImageEnabled = enabled;
                this.updateToggleUI();
            }
        },

        /**
         * Reset toggle state when profile loads
         * DEPRECATED: Use loadFromProfile() instead
         * Kept for backward compatibility
         */
        resetOnProfileLoad: function() {
            // No longer needed - loadFromProfile() replaces this
            // But keep for backward compatibility if called from legacy code
            this.isImageEnabled = false;
            this.updateToggleUI();
            console.log('TAICS AI Image: Reset on profile load (legacy)');
        },

        /**
         * Check if AI image is enabled
         * @returns {boolean}
         */
        isImageOn: function() {
            return this.isImageEnabled;
        },

        /**
         * Set AI image state programmatically
         * @param {boolean} enabled
         */
        setImageState: function(enabled) {
            if (this.isImageEnabled !== enabled) {
                this.isImageEnabled = enabled;
                this.updateToggleUI();
            }
        },

        /**
         * Enable the toggle button (when AI model supports images)
         */
        enableToggle: function() {
            $('#taics-ai-image-toggle').prop('disabled', false);
        },

        /**
         * Disable the toggle button (when AI model doesn't support images)
         */
        disableToggle: function() {
            $('#taics-ai-image-toggle').prop('disabled', true);

            // Reset to OFF when disabled
            if (this.isImageEnabled) {
                this.isImageEnabled = false;
                this.updateToggleUI();
            }
        },

        /**
         * Cleanup and destroy
         */
        cleanup: function() {
            $('#taics-ai-image-toggle').off('click keydown');
        }
    };

    // Auto-initialize when DOM is ready
    $(document).ready(function() {
        if ($('#taics-ai-image-toggle').length) {
            TAICS_AI_Image_Toggle.init();
        }
    });

})(jQuery);
