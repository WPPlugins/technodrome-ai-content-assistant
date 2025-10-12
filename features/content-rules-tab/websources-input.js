/**
 * TAICS Web Sources Input Module
 * Manages web sources list with URL validation and traffic light indicators
 * Part of Content Rules Tab (PREMIUM feature)
 */
(function($) {
    'use strict';

    window.TAICS_Websources_Input = {
        $container: null,
        $list: null,
        $addButton: null,
        $counter: null,
        maxSources: 5,

        /**
         * Initialize the web sources input
         */
        init: function() {
            this.$container = $('#taics-web-sources-list');
            this.$addButton = $('#taics-add-source');
            this.$counter = $('#taics-sources-counter');

            if (!this.$container.length) {
                return;
            }

            this.$list = this.$container;

            // Load empty slots if list is empty
            if (this.$list.children().length === 0) {
                this.setValue(['', '', '', '', '']);
            }

            this.bindEvents();
            this.updateCounter();
            this.updateAllStatusLights();
        },

        /**
         * Bind event listeners
         */
        bindEvents: function() {
            // Add source button
            this.$addButton.on('click.taicsSources', this.handleAddSource.bind(this));

            // Remove source buttons
            $(document).on('click.taicsSources', '.taics-remove-source', this.handleRemoveSource.bind(this));

            // Input change to validate and update counter
            $(document).on('input.taicsSources', '.taics-web-source-input', this.handleInputChange.bind(this));

            // Enter key to add new source
            $(document).on('keypress.taicsSources', '.taics-web-source-input', this.handleKeyPress.bind(this));
        },

        /**
         * Handle add source button click
         */
        handleAddSource: function(e) {
            e.preventDefault();

            const currentCount = this.getSourcesCount();

            if (currentCount >= this.maxSources) {
                if (window.TAICS_Notifications) {
                    window.TAICS_Notifications.show('Maximum ' + this.maxSources + ' sources allowed', 'warning');
                }
                return;
            }

            const newSource = this.createSourceElement('');
            this.$list.append(newSource);
            this.updateCounter();

            // Focus on new input
            newSource.find('.taics-web-source-input').focus();
        },

        /**
         * Handle remove source button click
         */
        handleRemoveSource: function(e) {
            e.preventDefault();

            const $item = $(e.currentTarget).closest('.taics-web-source-item');

            // Allow removing all sources (they're optional)
            $item.fadeOut(200, function() {
                $(this).remove();
                this.updateCounter();
            }.bind(this));
        },

        /**
         * Handle input change
         */
        handleInputChange: function(e) {
            const $input = $(e.currentTarget);
            const $item = $input.closest('.taics-web-source-item');
            const url = $input.val().trim();

            this.updateStatusLight($item, url);
            this.updateCounter();
        },

        /**
         * Handle Enter key press
         */
        handleKeyPress: function(e) {
            if (e.which === 13) { // Enter key
                e.preventDefault();
                this.handleAddSource(e);
            }
        },

        /**
         * Create a new source element with traffic light
         */
        createSourceElement: function(value) {
            const $element = $('<div class="taics-web-source-item">' +
                '<span class="taics-url-status-light status-empty"></span>' +
                '<span class="taics-url-protocol">https://</span>' +
                '<input type="text" class="taics-web-source-input" ' +
                       'value="' + this.escapeHtml(value) + '" ' +
                       'placeholder="Enter domain...">' +
                '<button class="taics-remove-source" type="button" title="Remove source">✕</button>' +
                '</div>');

            // Update status light based on initial value
            setTimeout(() => {
                this.updateStatusLight($element, value);
            }, 0);

            return $element;
        },

        /**
         * Update status light for a source item
         */
        updateStatusLight: function($item, url) {
            const $light = $item.find('.taics-url-status-light');

            if (!url || url.length === 0) {
                // Empty - red light
                $light.removeClass('status-typing status-valid').addClass('status-empty');
            } else if (this.isValidDomain(url)) {
                // Valid - green light
                $light.removeClass('status-empty status-typing').addClass('status-valid');
            } else {
                // Typing/Invalid - yellow light
                $light.removeClass('status-empty status-valid').addClass('status-typing');
            }
        },

        /**
         * Update all status lights
         */
        updateAllStatusLights: function() {
            if (!this.$list || !this.$list.length) {
                return;
            }

            this.$list.find('.taics-web-source-item').each(function() {
                const $item = $(this);
                const $input = $item.find('.taics-web-source-input');

                if ($input.length) {
                    const url = ($input.val() || '').trim();
                    this.updateStatusLight($item, url);
                }
            }.bind(this));
        },

        /**
         * Get count of non-empty sources
         */
        getSourcesCount: function() {
            return this.$list.find('.taics-web-source-item').length;
        },

        /**
         * Get count of filled sources
         */
        getFilledSourcesCount: function() {
            let count = 0;

            if (!this.$list || !this.$list.length) {
                return count;
            }

            this.$list.find('.taics-web-source-input').each(function() {
                const val = $(this).val();
                if (val && val.trim()) {
                    count++;
                }
            });

            return count;
        },

        /**
         * Update sources counter in preview
         */
        updateCounter: function() {
            if (!this.$counter || !this.$counter.length) {
                return;
            }

            const count = this.getFilledSourcesCount();
            this.$counter.text(count);

            // Update counter message
            const $sourcesNotice = $('.taics-sources-notice');
            if (count === 0) {
                $sourcesNotice.text('No sources added yet');
            } else if (count === this.maxSources) {
                $sourcesNotice.text('Maximum sources reached - AI will research these websites');
            } else {
                $sourcesNotice.text('AI will research these ' + count + ' website' + (count !== 1 ? 's' : '') + ' for content');
            }
        },

        /**
         * Validate domain format
         */
        isValidDomain: function(domain) {
            if (!domain) {
                return false; // Empty is not valid for green light
            }

            // Remove protocol if present
            domain = domain.replace(/^https?:\/\//i, '');
            domain = domain.replace(/\/.*$/, ''); // Remove path

            // Basic domain validation
            const domainPattern = /^([a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,}$/;
            return domainPattern.test(domain);
        },

        /**
         * Validate URL format
         */
        isValidUrl: function(url) {
            if (!url) {
                return true; // Empty is valid
            }

            // Add https:// if not present
            if (!url.match(/^https?:\/\//i)) {
                url = 'https://' + url;
            }

            try {
                const urlObj = new URL(url);
                return urlObj.protocol === 'http:' || urlObj.protocol === 'https:';
            } catch (e) {
                return false;
            }
        },

        /**
         * Get current sources as array
         */
        getValue: function() {
            const sources = [];

            // Self-healing: find container if not initialized
            if (!this.$list || !this.$list.length) {
                this.$list = $('#taics-web-sources-list');
            }

            if (!this.$list.length) {
                return sources;
            }

            this.$list.find('.taics-web-source-input').each(function() {
                const val = $(this).val();
                if (val) {
                    const value = val.trim();
                    if (value) {
                        // Add https:// prefix if not present
                        let url = value;
                        if (!url.match(/^https?:\/\//i)) {
                            url = 'https://' + url;
                        }
                        sources.push(url);
                    }
                }
            });

            return sources;
        },

        /**
         * Set sources from array
         */
        setValue: function(sources) {
            // Self-healing: find container if not initialized
            if (!this.$list || !this.$list.length) {
                this.$list = $('#taics-web-sources-list');
                this.$addButton = $('#taics-add-source');
                this.$counter = $('#taics-sources-counter');
            }

            if (!this.$list.length) {
                return;
            }

            // Clear existing
            this.$list.empty();

            // Handle both array and string formats
            let sourcesArray = [];

            if (Array.isArray(sources)) {
                sourcesArray = sources;
            } else if (typeof sources === 'string' && sources.trim()) {
                // Try to parse as JSON array
                try {
                    sourcesArray = JSON.parse(sources);
                } catch (e) {
                    // If not JSON, split by newlines or commas
                    sourcesArray = sources.split(/[\n,]+/).map(s => s.trim()).filter(s => s);
                }
            }

            // If no sources provided, add empty slots
            if (sourcesArray.length === 0) {
                sourcesArray = ['', '', '', '', ''];
            }

            // Ensure we have exactly 5 slots
            while (sourcesArray.length < this.maxSources) {
                sourcesArray.push('');
            }

            // Limit to maxSources
            sourcesArray = sourcesArray.slice(0, this.maxSources);

            // Add each source
            sourcesArray.forEach(function(source) {
                // Remove https:// prefix for display
                let displayValue = source.replace(/^https?:\/\//i, '');
                const newSource = this.createSourceElement(displayValue);
                this.$list.append(newSource);
            }.bind(this));

            this.updateCounter();
            this.updateAllStatusLights();
        },

        /**
         * Escape HTML for safe output
         */
        escapeHtml: function(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
        },

        /**
         * Validate all sources
         */
        validate: function() {
            const sources = this.getValue();
            const invalidSources = [];

            sources.forEach(function(source, index) {
                if (!this.isValidUrl(source)) {
                    invalidSources.push((index + 1) + ': ' + source);
                }
            }.bind(this));

            if (invalidSources.length > 0) {
                return {
                    valid: false,
                    message: 'Invalid URLs: ' + invalidSources.join(', ')
                };
            }

            return {
                valid: true,
                message: ''
            };
        },

        /**
         * Clear all sources
         */
        clear: function() {
            if (this.$list && this.$list.length) {
                this.$list.empty();
                // Add 5 empty slots
                for (let i = 0; i < this.maxSources; i++) {
                    this.$list.append(this.createSourceElement(''));
                }
                this.updateCounter();
                this.updateAllStatusLights();
            }
        },

        /**
         * Cleanup
         */
        cleanup: function() {
            // Remove event listeners
            if (this.$addButton) {
                this.$addButton.off('click.taicsSources');
            }

            $(document).off('click.taicsSources', '.taics-remove-source');
            $(document).off('input.taicsSources', '.taics-web-source-input');
            $(document).off('keypress.taicsSources', '.taics-web-source-input');

            // Don't clear data, just remove listeners
        }
    };

})(jQuery);
