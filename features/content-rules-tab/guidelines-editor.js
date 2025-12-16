/**
 * TAICS Guidelines Editor Module
 * Manages writing guidelines textarea with character count
 * Part of Content Rules Tab
 */
(function($) {
    'use strict';

    window.TAICS_Guidelines_Editor = {
        $textarea: null,
        $charCounter: null,
        maxChars: 2000,
        minChars: 10,
        guidelinesTimeout: null,

        /**
         * Initialize the guidelines editor
         */
        init: function() {
            this.$textarea = $('#taics-writing-guidelines');

            if (!this.$textarea.length) {
                return;
            }

            this.setupCharCounter();
            this.bindEvents();
            this.updateCharCount();
        },

        /**
         * Setup character counter display
         */
        setupCharCounter: function() {
            const $helpText = this.$textarea.closest('.taics-form-group').find('.taics-field-help');

            if ($helpText.length) {
                // Add character counter after help text
                $helpText.append(' <span class="taics-char-counter"></span>');
                this.$charCounter = $helpText.find('.taics-char-counter');
            }
        },

        /**
         * Bind event listeners
         */
        bindEvents: function() {
            // Update character count on input
            this.$textarea.on('input.taicsGuidelines', this.handleInput.bind(this));

            // Handle Ctrl+Enter to save profile (optional enhancement)
            this.$textarea.on('keydown.taicsGuidelines', this.handleKeydown.bind(this));
        },

        /**
         * Handle textarea input
         */
        /**
         * Handle textarea input - Dynamic debounce 3s initially, 5s if typing continues
         */
        handleInput: function() {
            this.updateCharCount();
            
            // v3.4.0: Dynamic debounce - 3s initial, 5s if user continues typing
            clearTimeout(this.guidelinesTimeout);
            const initialDelay = 3000;  // 3 seconds initial
            const continuationDelay = 5000;  // 5 seconds if typing continues
            
            this.guidelinesTimeout = setTimeout(() => {
                // Trigger AutoSave after initial delay
                $(document).trigger('taics_guidelines_changed.autosave');
            }, initialDelay);
        },

        /**
         * Handle keydown events
         */
        handleKeydown: function(e) {
            // Ctrl/Cmd + Enter to save profile (if save button exists)
            if ((e.ctrlKey || e.metaKey) && e.keyCode === 13) {
                const $saveButton = $('.taics-save-profile-btn');
                if ($saveButton.length && !$saveButton.prop('disabled')) {
                    $saveButton.trigger('click');
                }
            }
        },

        /**
         * Update character count display
         */
        updateCharCount: function() {
            if (!this.$charCounter || !this.$charCounter.length) {
                return;
            }

            const currentLength = this.$textarea.val().length;
            const remaining = this.maxChars - currentLength;

            let counterText = currentLength + ' / ' + this.maxChars + ' characters';
            let counterClass = '';

            if (remaining < 100) {
                counterClass = 'taics-char-warning';
                counterText = remaining + ' characters remaining';
            }

            if (remaining < 0) {
                counterClass = 'taics-char-error';
                counterText = 'Exceeded by ' + Math.abs(remaining) + ' characters!';
            }

            this.$charCounter
                .text(counterText)
                .removeClass('taics-char-warning taics-char-error')
                .addClass(counterClass);
        },

        /**
         * Get current guidelines text
         */
        getValue: function() {
            // Self-healing: find textarea if not initialized
            if (!this.$textarea || !this.$textarea.length) {
                this.$textarea = $('#taics-writing-guidelines');
            }

            if (!this.$textarea.length) {
                return '';
            }

            return this.$textarea.val().trim();
        },

        /**
         * Set guidelines text
         */
        setValue: function(guidelines) {
            // Self-healing: find textarea if not initialized
            if (!this.$textarea || !this.$textarea.length) {
                this.$textarea = $('#taics-writing-guidelines');
            }

            if (!this.$textarea.length) {
                return;
            }

            // Handle both string and object formats
            let text = '';

            if (typeof guidelines === 'string') {
                text = guidelines;
            } else if (typeof guidelines === 'object' && guidelines !== null) {
                // If guidelines is an object, try to extract text property
                text = guidelines.text || guidelines.content || guidelines.value || '';
            }

            this.$textarea.val(text);
            this.updateCharCount();

            // Trigger change event for other listeners
            this.$textarea.trigger('change');
        },

        /**
         * Validate guidelines
         */
        validate: function() {
            const text = this.getValue();

            if (!text) {
                return {
                    valid: true,
                    message: ''
                };
            }

            if (text.length < this.minChars) {
                return {
                    valid: false,
                    message: 'Guidelines should be at least ' + this.minChars + ' characters'
                };
            }

            if (text.length > this.maxChars) {
                return {
                    valid: false,
                    message: 'Guidelines exceed maximum length of ' + this.maxChars + ' characters'
                };
            }

            return {
                valid: true,
                message: ''
            };
        },

        /**
         * Clear guidelines
         */
        clear: function() {
            if (this.$textarea && this.$textarea.length) {
                this.$textarea.val('');
                this.updateCharCount();
            }
        },

        /**
         * Cleanup
         */
        cleanup: function() {
            // Remove event listeners
            if (this.$textarea) {
                this.$textarea.off('input.taicsGuidelines');
                this.$textarea.off('keydown.taicsGuidelines');
            }

            // Don't clear data, just remove listeners
        }
    };

})(jQuery);
