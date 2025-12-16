/**
 * TAICS Headings Editor Module
 * Manages article headings list with add/remove functionality
 * Part of Content Rules Tab
 */
(function($) {
    'use strict';

    window.TAICS_Headings_Editor = {
        $container: null,
        $list: null,
        $addButton: null,
        maxHeadings: 10,

        /**
         * Initialize the headings editor
         */
        init: function() {
            this.$container = $('#taics-headings-list');
            this.$addButton = $('#taics-add-heading');

            if (!this.$container.length) {
                return;
            }

            this.$list = this.$container;

            // Load default headings if list is empty
            if (this.$list.children().length === 0) {
                this.setValue(['Introduction', 'Main Content', 'Conclusion']);
            }

            this.bindEvents();
            this.updatePreview();
        },

        /**
         * Bind event listeners
         */
        bindEvents: function() {
            // Add heading button
            this.$addButton.on('click.taicsHeadings', this.handleAddHeading.bind(this));

            // Remove heading buttons
            $(document).on('click.taicsHeadings', '.taics-remove-heading', this.handleRemoveHeading.bind(this));

            // Input change to update preview
            $(document).on('input.taicsHeadings', '.taics-heading-input', this.handleInputChange.bind(this));

            // Enter key to add new heading
            $(document).on('keypress.taicsHeadings', '.taics-heading-input', this.handleKeyPress.bind(this));
        },

        /**
         * Handle add heading button click
         */
        handleAddHeading: function(e) {
            e.preventDefault();

            const currentCount = this.$list.find('.taics-heading-item').length;

            if (currentCount >= this.maxHeadings) {
                if (window.TAICS_Notifications) {
                    window.TAICS_Notifications.show('Maximum ' + this.maxHeadings + ' headings allowed', 'warning');
                }
                return;
            }

            const newOrder = currentCount + 1;
            const newHeading = this.createHeadingElement(newOrder, '');

            this.$list.append(newHeading);
            this.updateNumbers();
            this.updatePreview();

            // Focus on new input
            newHeading.find('.taics-heading-input').focus();

            // Show add notification
            if (window.TAICS_Notifications) {
                window.TAICS_Notifications.show('Heading added to profile', 'success', 2500);
            }

            // v3.4.0: Trigger AutoSave event when heading is added
            $(document).trigger('taics_headings_changed.autosave');
        },

        /**
         * Handle remove heading button click
         */
        handleRemoveHeading: function(e) {
            e.preventDefault();

            const $item = $(e.currentTarget).closest('.taics-heading-item');
            const currentCount = this.$list.find('.taics-heading-item').length;

            // Don't allow removing if only one heading left
            if (currentCount <= 1) {
                if (window.TAICS_Notifications) {
                    window.TAICS_Notifications.show('At least one heading is required', 'warning');
                }
                return;
            }

            $item.fadeOut(200, () => {
                $item.remove();
                this.updateNumbers();
                this.updatePreview();

                // Show removal notification
                if (window.TAICS_Notifications) {
                    window.TAICS_Notifications.show('Heading removed from profile', 'info', 2500);
                }

                // v3.4.0: Trigger AutoSave event when heading is removed
                $(document).trigger('taics_headings_changed.autosave');
            });
        },

        /**
         * Handle input change
         */
        handleInputChange: function() {
            this.updatePreview();

            // v3.4.2: Trigger AutoSave when heading input changes
            $(document).trigger('taics_headings_changed.autosave');
        },

        /**
         * Handle Enter key press
         */
        handleKeyPress: function(e) {
            if (e.which === 13) { // Enter key
                e.preventDefault();
                this.handleAddHeading(e);
            }
        },

        /**
         * Create a new heading element
         */
        createHeadingElement: function(order, value) {
            return $('<div class="taics-heading-item" data-order="' + order + '">' +
                '<span class="taics-heading-number">' + order + '.</span>' +
                '<input type="text" class="taics-heading-input" ' +
                       'value="' + this.escapeHtml(value) + '" ' +
                       'placeholder="Heading title">' +
                '<button class="taics-remove-heading" type="button" title="Remove heading">✕</button>' +
                '</div>');
        },

        /**
         * Update heading numbers
         */
        updateNumbers: function() {
            this.$list.find('.taics-heading-item').each(function(index) {
                const order = index + 1;
                $(this).attr('data-order', order);
                $(this).find('.taics-heading-number').text(order + '.');
            });
        },

        /**
         * Update structure preview
         */
        updatePreview: function() {
            const $preview = $('.taics-preview-content');

            if (!$preview.length) {
                return;
            }

            $preview.empty();

            this.$list.find('.taics-heading-item').each(function(index) {
                const order = index + 1;
                const text = $(this).find('.taics-heading-input').val() || 'Untitled';

                $preview.append(
                    '<div class="taics-preview-item">' +
                    '<span class="taics-preview-number">' + order + '.</span>' +
                    '<span class="taics-preview-text">' + text + '</span>' +
                    '</div>'
                );
            });
        },

        /**
         * Get current headings as array
         */
        getValue: function() {
            const headings = [];

            // Self-healing: find container if not initialized
            if (!this.$list || !this.$list.length) {
                this.$list = $('#taics-headings-list');
            }

            if (!this.$list.length) {
                return headings;
            }

            this.$list.find('.taics-heading-item').each(function() {
                const value = $(this).find('.taics-heading-input').val().trim();
                if (value) {
                    headings.push(value);
                }
            });

            return headings;
        },

        /**
         * Set headings from array
         */
        setValue: function(headings) {
            // Self-healing: find container if not initialized
            if (!this.$list || !this.$list.length) {
                this.$list = $('#taics-headings-list');
                this.$addButton = $('#taics-add-heading');
            }

            if (!this.$list.length) {
                return;
            }

            // Clear existing
            this.$list.empty();

            // Handle both array and string formats
            let headingsArray = [];

            if (Array.isArray(headings)) {
                headingsArray = headings;
            } else if (typeof headings === 'string' && headings.trim()) {
                // Try to parse as JSON array
                try {
                    headingsArray = JSON.parse(headings);
                } catch (e) {
                    // If not JSON, split by newlines or commas
                    headingsArray = headings.split(/[\n,]+/).map(h => h.trim()).filter(h => h);
                }
            }

            // If no headings provided, set defaults
            if (headingsArray.length === 0) {
                headingsArray = ['Introduction', 'Main Content', 'Conclusion'];
            }

            // Add each heading
            headingsArray.forEach(function(heading, index) {
                const order = index + 1;
                const newHeading = this.createHeadingElement(order, heading);
                this.$list.append(newHeading);
            }.bind(this));

            this.updateNumbers();
            this.updatePreview();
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
         * Cleanup
         */
        cleanup: function() {
            // Remove event listeners
            if (this.$addButton) {
                this.$addButton.off('click.taicsHeadings');
            }

            $(document).off('click.taicsHeadings', '.taics-remove-heading');
            $(document).off('input.taicsHeadings', '.taics-heading-input');
            $(document).off('keypress.taicsHeadings', '.taics-heading-input');

            // Don't clear data, just remove listeners
        }
    };

})(jQuery);
