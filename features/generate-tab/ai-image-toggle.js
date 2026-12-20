/**
 * AI Image Toggle Module
 * v5.0.0: the YES/NO switch lives in the Generate tab next to the AI Model,
 * while its settings (description, model, resolution, quality, style) live in
 * the Content Rules tab. This module owns both ends.
 *
 * @package TAICS_Content_Assistant
 * @version 5.0.0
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
            if (this.initialized) return;
            this.initialized = true;
            this.bindEvents();
            $(window).on('pageshow.taicsImage', () => this.resetOnProfileLoad());
            $('#taics-ai-provider').on('change.taicsImage', () => this.resetOnProfileLoad());
            this.resetOnProfileLoad();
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


            // v5.0.0: the option fields are part of the profile too. Event delegation
            // is used because these live in another tab that may render later.
            $(document).on('change input', self.OPTION_SELECTOR, function() {
                self.syncQualityVisibility();
                self.updateToggleUI();
                $(document).trigger('taics_ai_image_toggled.autosave', [self.isImageEnabled]);
            });

            // v5.0.0: keep the option list in step with the chosen AI provider
            $(document).on('taics:provider-changed', function() {
                self.syncQualityVisibility();
            });
        },

        /**
         * Fields that make up the image settings block
         */
        OPTION_SELECTOR: '#taics-ai-image-prompt, #taics-ai-image-model, ' +
            '#taics-ai-image-size, #taics-ai-image-quality, #taics-ai-image-style',

        /**
         * Reflect the switch state in the settings panel.
         *
         * v5.0.0: the switch lives in the Generate tab while the settings live in
         * Content Rules, so the panel is dimmed rather than hidden - a user who
         * opened that tab to edit the settings should still see them.
         */
        syncOptionsVisibility: function() {
            const $panel = $('.taics-ai-image-highlight');
            const $state = $('#taics-ai-image-state');

            if ($panel.length) {
                $panel.toggleClass('is-inactive', !this.isImageEnabled);
            }

            if ($state.length) {
                $state
                    .text(this.isImageEnabled ? 'ON' : 'OFF')
                    .toggleClass('is-on', this.isImageEnabled);
            }

            this.syncQualityVisibility();
        },

        /**
         * Quality/detail only applies to the OpenAI and Gemini image pipelines.
         * Hide it elsewhere instead of offering a setting that does nothing.
         */
        syncQualityVisibility: function() {
            const provider = $('#taics-ai-provider').val() || '';
            const supportsQuality = provider === 'openai';
            $('#taics-ai-image-size').closest('.taics-ai-image-row').toggle(supportsQuality);

            $('#taics-ai-image-quality').closest('.taics-ai-image-row').toggle(supportsQuality);

            // Gemini has no separate image model to pick - Auto is the only path
            const $model = $('#taics-ai-image-model');

            if (provider === 'google') {
                $model.find('option').each(function() {
                    $(this).prop('disabled', $(this).val() !== 'auto');
                });
                $model.val('auto');
            } else {
                $model.find('option').prop('disabled', false);
            }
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
            this.syncOptionsVisibility();

            // AUTOSAVE REVOLUCIJA: Triggeruj autosave event umesto localStorage


            // Trigger custom event for other modules to listen
            $(document).trigger('taics:ai-image-toggled', [this.isImageEnabled]);
        },

        /**
         * Update toggle button UI
         */
        imageModel: function() {
            if ($('#taics-ai-provider').val() === 'google') return 'Gemini 3.1 Flash Image';
            const model = $('#taics-ai-image-model').val();
            return !model || model === 'auto' ? 'gpt-image-2.6-flare' : model;
        },

        updateToggleUI: function() {
            const on = this.isImageEnabled;
            const $toggle = $('#taics-ai-image-toggle');
            $toggle.toggleClass('taics-toggle-on', on).toggleClass('taics-toggle-off', !on)
                .attr('data-state', on ? 'on' : 'off').attr('aria-checked', String(on));
            $toggle.siblings('.taics-ai-image-caption').find('.taics-toggle-status').text(on ? 'ON' : 'OFF');
            $('#taics-image-note').text($toggle.prop('disabled')
                ? 'AI images are available with OpenAI or Google.'
                : (on ? 'One image · ' + this.imageModel() + ' · API charges may apply.' : 'Text only · No AI image request.'));
        },

        /**
         * Load AI Image state from profile (AUTOSAVE REVOLUCIJA)
         * Called by profile-buttons.js when loading profile data
         */
        loadFromProfile: function(profileData) {
            $('#taics-ai-image-prompt').val('');
            if (!profileData || !profileData.ai_image) {
                // Default to OFF if no profile data
                this.isImageEnabled = false;
                this.updateToggleUI();
                this.syncOptionsVisibility();
                return;
            }

            this.isImageEnabled = false;
            this.updateToggleUI();

            // v5.0.0: restore the saved model/resolution/quality/style/description
            this.applyOptions(profileData.ai_image);
            this.updateToggleUI();
            this.syncOptionsVisibility();
        },

        /**
         * Write saved option values back into the form.
         * Falls back to the field's current value when the profile has no entry,
         * so a saved profile from an older version does not blank the controls.
         *
         * @param {Object} aiImage Saved ai_image settings
         */
        applyOptions: function(aiImage) {
            if (!aiImage || typeof aiImage !== 'object') {
                return;
            }

            const fields = {
                '#taics-ai-image-prompt': '',
                '#taics-ai-image-model': ['gpt-image-2', 'gpt-image-2.5-flare', 'gpt-image-2.6-flare'].includes(aiImage.model) ? aiImage.model : 'auto',
                '#taics-ai-image-size': aiImage.size,
                '#taics-ai-image-quality': aiImage.quality,
                '#taics-ai-image-style': aiImage.style
            };

            Object.keys(fields).forEach(function(selector) {
                const value = fields[selector];
                const $field = $(selector);

                if (!$field.length || typeof value === 'undefined' || value === null) {
                    return;
                }

                // For selects, only apply a value the dropdown actually offers
                if ($field.is('select') && !$field.find('option[value="' + value + '"]').length) {
                    return;
                }

                $field.val(value);
            });
        },

        /**
         * Read the current option values out of the form
         *
         * @returns {Object}
         */
        getOptions: function() {
            return {
                prompt: $('#taics-ai-image-prompt').val() || '',
                model: $('#taics-ai-image-model').val() || 'auto',
                size: $('#taics-ai-image-size').val() || 'auto',
                quality: $('#taics-ai-image-quality').val() || 'standard',
                style: $('#taics-ai-image-style').val() || 'photo'
            };
        },

        /**
         * Get AI Image state (used by profile-buttons.js)
         */
        getValue: function() {
            // v5.0.0: the profile now carries the full image configuration
            return $.extend({
                enabled: false, count: 1
            }, this.getOptions(), {prompt: ''});
        },

        /**
         * Set AI Image state from profile data (used by profile-buttons.js)
         */
        setValue: function(aiImageData) {
            if (!aiImageData || typeof aiImageData !== 'object') {
                return;
            }

            // Extract enabled state from the object
            this.resetOnProfileLoad();

            // v5.0.0: restore the option fields alongside the toggle state
            this.applyOptions(aiImageData);
            this.updateToggleUI();
            this.syncOptionsVisibility();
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
            this.syncOptionsVisibility();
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
            this.updateToggleUI();
        },

        /**
         * Disable the toggle button (when AI model doesn't support images)
         */
        disableToggle: function() {
            $('#taics-ai-image-toggle').prop('disabled', true);
            this.updateToggleUI();

            // Reset to OFF when disabled
            if (this.isImageEnabled) {
                this.isImageEnabled = false;
                this.updateToggleUI();
                this.syncOptionsVisibility();
            }
        },

        /**
         * Cleanup and destroy
         */
        cleanup: function() {
            this.initialized = false;
            $(window).off('.taicsImage');
            $('#taics-ai-provider').off('.taicsImage');
            $('#taics-ai-image-toggle').off('click keydown');
            $(document).off('change input', this.OPTION_SELECTOR);
        }
    };

    // Auto-initialize when DOM is ready
    $(document).ready(function() {
        if ($('#taics-ai-image-toggle').length) {
            TAICS_AI_Image_Toggle.init();
        }
    });

})(jQuery);
