/**
 * TAICS Web Sources Input Module
 * Manages web sources list with simple URL validation and traffic light indicators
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
         * Initialize web sources input
         */
        init: function(forceInit = false) {
            console.log('🚀 TAICS_Websources_Input: Initializing...');

            console.log('🔍 Step 1: Locating DOM elements...');

            this.$container = $('#taics-web-sources-list');
            this.$addButton = $('#taics-add-source');
            this.$counter = $('#taics-sources-counter');

            // ENHANCED: Detailed DOM element logging
            console.log('📦 DOM Elements Check:');
            console.log('   - Container (#taics-web-sources-list):', this.$container.length > 0 ? 'FOUND' : 'MISSING');
            console.log('   - Add Button (#taics-add-source):', this.$addButton.length > 0 ? 'FOUND' : 'MISSING');
            console.log('   - Counter (#taics-sources-counter):', this.$counter.length > 0 ? 'FOUND' : 'MISSING');

            if (!this.$container.length) {
                console.log('❌ TAICS_Websources_Input: Container not found, aborting');
                return;
            }

            this.$list = this.$container;

            console.log('🔍 Step 3: Setting up initial data...');

            // Load empty slots if list is empty
            if (this.$list.children().length === 0) {
                console.log('📝 TAICS_Websources_Input: Loading empty slots...');
                this.setValue(['', '', '', '', '']);
            }

            console.log('🔍 Step 4: Binding events...');
            this.bindEvents();

            console.log('🔍 Step 5: Updating UI...');
            this.updateCounter();
            this.updateAllStatusLights();

            console.log('✅ TAICS_Websources_Input: Initialized successfully');

            // Log final state for debugging
            setTimeout(() => {
                this.logFinalState();
            }, 100);
        },

        /**
         * Log final state for debugging
         */
        logFinalState: function() {
            const itemCount = this.$list ? this.$list.find('.taics-web-source-item').length : 0;
            console.log('📊 Final State:');
            console.log('   - Total source items:', itemCount);
            console.log('   - Container exists:', !!this.$container);
            console.log('   - Add button exists:', !!this.$addButton);
            console.log('   - Counter exists:', !!this.$counter);

            // Log each source item
            if (this.$list && this.$list.children().length > 0) {
                this.$list.find('.taics-web-source-item').each((index, element) => {
                    const $item = $(element);
                    const $input = $item.find('.taics-web-source-input');
                    const $light = $item.find('.taics-url-status-light');
                    console.log(`   Item ${index + 1}:`, {
                        value: $input.val(),
                        status: $light.attr('class'),
                        disabled: $input.prop('disabled')
                    });
                });
            }
        },

        /**
         * Bind event listeners
         */
        bindEvents: function() {
            console.log('TAICS_Websources_Input: Binding events...');

            // Add source button
            if (this.$addButton.length) {
                this.$addButton.on('click.taicsSources', this.handleAddSource.bind(this));
                console.log('TAICS_Websources_Input: Add source button event bound');
            }

            // Check sources button
            if ($('#taics-check-sources').length) {
                $('#taics-check-sources').on('click.taicsSources', this.handleCheckAllSources.bind(this));
                console.log('TAICS_Websources_Input: Check sources button event bound');
            }

            // Remove source buttons
            $(document).on('click.taicsSources', '.taics-remove-source', this.handleRemoveSource.bind(this));
            console.log('TAICS_Websources_Input: Remove source events bound');

            // Input change - update counter AND real-time validation feedback
            $(document).on('input.taicsSources', '.taics-web-source-input', function(e) {
                const $input = $(e.currentTarget);
                const $item = $input.closest('.taics-web-source-item');
                const $light = $item.find('.taics-url-status-light');
                const value = $input.val().trim();

                // Update counter
                this.updateCounter();

                // Real-time validation feedback - always yellow while typing
                if (!value) {
                    // Empty input - yellow light
                    $light.removeClass('status-empty status-valid').addClass('status-typing');
                } else {
                    // User is typing - always yellow light until manual check
                    $light.removeClass('status-empty status-valid').addClass('status-typing');
                }

                // v3.4.2: Trigger AutoSave on input change - sources are being edited
                $(document).trigger('taics_websources_changed.autosave');
            }.bind(this));
            console.log('TAICS_Websources_Input: Input events bound');

            // Enter key to add new source
            $(document).on('keypress.taicsSources', '.taics-web-source-input', this.handleKeyPress.bind(this));
            console.log('TAICS_Websources_Input: Keypress events bound');
        },

        /**
         * Handle add source button click
         */
        handleAddSource: function(e) {
            e.preventDefault();
            console.log('TAICS_Websources_Input: Add source clicked');

            const currentCount = this.getSourcesCount();

            if (currentCount >= this.maxSources) {
                console.log('TAICS_Websources_Input: Maximum sources reached');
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

            // v3.4.0: Trigger AutoSave event when source is added
            $(document).trigger('taics_websources_changed.autosave');
        },

        /**
         * Handle remove source button click
         */
        handleRemoveSource: function(e) {
            e.preventDefault();

            const $item = $(e.currentTarget).closest('.taics-web-source-item');
            const $input = $item.find('.taics-web-source-input');
            const sourceValue = $input.val().trim();

            // Allow removing all sources (they're optional)
            $item.fadeOut(200, () => {
                $item.remove();
                this.updateCounter();

                // v3.4.2: CRITICAL FIX - Trigger AutoSave AFTER element is removed
                // This ensures getValue() gets the updated list without the deleted item
                $(document).trigger('taics_websources_changed.autosave');

                // Show confirmation notification if source had value
                if (sourceValue && window.TAICS_Notifications) {
                    window.TAICS_Notifications.show('Source removed and auto-saved', 'info', 2000);
                }
            });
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
         * Handle check all sources button click
         */
        handleCheckAllSources: function(e) {
            e.preventDefault();
            console.log('🔍 TAICS_Websources_Input: Check sources clicked');

            if (!this.$list || !this.$list.length) {
                console.log('❌ TAICS_Websources_Input: No sources list found');
                this.showNotificationWithFallback('No sources found to check', 'warning');
                return;
            }

            const $sources = this.$list.find('.taics-web-source-item');
            let validCount = 0;
            let checkedCount = 0;

            // Proceed with URL validation

            // Disable check button during processing
            const $checkButton = $('#taics-check-sources');
            $checkButton.prop('disabled', true).text('🔄 CHECKING...');

            // Check each source - using for loop instead of jQuery each
            for (let i = 0; i < $sources.length; i++) {
                const $item = $($sources[i]);
                const $input = $item.find('.taics-web-source-input');
                const url = $input.val().trim();

                if (url) {
                    checkedCount++;
                    console.log(`🔍 TAICS_Websources_Input: Checking URL ${i + 1}/${$sources.length}:`, url);
                    const isValid = this.performSimpleCheck(url);
                    const $light = $item.find('.taics-url-status-light');

                    if (isValid) {
                        $light.removeClass('status-typing status-empty').addClass('status-valid');
                        validCount++;
                        console.log(`✅ TAICS_Websources_Input: Valid URL ${i + 1} found`);
                    } else {
                        $light.removeClass('status-typing status-valid').addClass('status-empty');
                        console.log(`❌ TAICS_Websources_Input: Invalid URL ${i + 1} found`);
                    }
                }
            }

            // Re-enable check button and show notification - IMMEDIATELY
            try {
                $checkButton.prop('disabled', false).text('🔍 Check the entered websources');
                console.log('✅ TAICS_Websources_Input: Check completed. Valid domains:', validCount, 'out of', checkedCount, 'checked');

                // Enhanced feedback - log the check process
                console.log(`📊 Check Results Summary:`);
                console.log(`   - Total sources found: ${$sources.length}`);
                console.log(`   - Sources checked: ${checkedCount}`);
                console.log(`   - Valid domains: ${validCount}`);
                console.log(`   - Invalid domains: ${checkedCount - validCount}`);

                if (checkedCount === 0) {
                    console.log('🔍 No URLs entered - showing notification');
                    this.showNotificationWithFallback('No URLs entered to check', 'warning');
                } else if (validCount > 0) {
                    console.log('✅ Valid domains found - showing success notification');
                    this.showSaveNotificationSummaryWithFallback(validCount, $sources.length);
                } else {
                    console.log('❌ No valid domains - showing error with suggestions');
                    this.showNotificationWithFallback(`No valid domains found. Try: wikipedia.org, google.com, bbc.com`, 'warning');
                }

            } catch (error) {
                // Make sure button gets re-enabled even on error
                $checkButton.prop('disabled', false).text('🔍 Check the entered websources');
                // v3.4.0: Trigger AutoSave when Check is done
                $(document).trigger('taics_websources_changed.autosave');
            }
        },

        /**
         * Show save notification summary
         */
        showSaveNotificationSummary: function(validCount, totalCount) {
            if (window.TAICS_Notifications) {
                window.TAICS_Notifications.show(
                    `✅ ${validCount}/${totalCount} VALID DOMAINS FOUND! Auto-saved to Profile 1-6`,
                    'success'
                );
            } else {
                alert(`✅ ${validCount}/${totalCount} VALID DOMAINS FOUND!\n\nAuto-saved to Profile 1-6`);
            }
        },

        /**
         * Show save notification summary with fallback
         */
        showSaveNotificationSummaryWithFallback: function(validCount, totalCount) {
            this.showNotificationWithFallback(
                `✅ ${validCount}/${totalCount} VALID DOMAINS FOUND! Auto-saved to Profile 1-6`,
                'success'
            );
        },

        /**
         * Create a new source element - simple version without individual check buttons
         */
        createSourceElement: function(value) {
            const $element = $('<div class="taics-web-source-item">' +
                '<span class="taics-url-status-light status-typing"></span>' +
                '<span class="taics-url-protocol">https://</span>' +
                '<input type="text" class="taics-web-source-input" ' +
                       'value="' + this.escapeHtml(value) + '" ' +
                       'placeholder="Enter domain...">' +
                '<button class="taics-remove-source" type="button" title="Remove source">✕</button>' +
                '</div>');

            // Update status light - always yellow
            setTimeout(() => {
                this.updateStatusLight($element);
            }, 0);

            return $element;
        },

        /**
         * Update status light - always yellow while waiting for check
         */
        updateStatusLight: function($item) {
            const $light = $item.find('.taics-url-status-light');
            // Always show yellow while waiting for manual check
            $light.removeClass('status-empty status-valid').addClass('status-typing');
        },

        /**
         * Improved check function - real domain validation
         */
        performSimpleCheck: function(url) {
            console.log('🔍 Checking domain:', url);

            // Clean URL (remove http://, https://, www.)
            let cleanDomain = url.replace(/^(https?:\/\/)?(www\.)?/, '').replace(/\/.*$/, '');

            // Basic format validation - must match domain.tld pattern
            if (!cleanDomain.match(/^[a-z0-9.-]+\.[a-z]{2,}$/i)) {
                console.log('❌ Invalid domain format:', cleanDomain);
                return false;
            }

            // Enhanced validation checks
            const parts = cleanDomain.split('.');
            if (parts.length < 2) {
                console.log('❌ Domain too short:', cleanDomain);
                return false;
            }

            // Check each part is valid
            for (let part of parts) {
                if (part.length === 0 || part.length > 63) {
                    console.log('❌ Invalid part length:', part);
                    return false;
                }
                if (part.startsWith('-') || part.endsWith('-')) {
                    console.log('❌ Invalid domain part (dash):', part);
                    return false;
                }
                if (!/^[a-z0-9-]+$/i.test(part)) {
                    console.log('❌ Invalid characters in:', part);
                    return false;
                }
            }

            // TLD must be at least 2 characters
            const tld = parts[parts.length - 1];
            if (tld.length < 2) {
                console.log('❌ TLD too short:', tld);
                return false;
            }

            console.log('✅ Valid domain:', cleanDomain);
            return true;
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
         * Basic domain format validation (simple version)
         */
        isValidBasicFormat: function(domain) {
            if (!domain || typeof domain !== 'string') {
                return false;
            }

            // Clean domain
            let cleanDomain = domain.trim().toLowerCase();

            // Remove common prefixes
            cleanDomain = cleanDomain.replace(/^(https?:\/\/)?(www\.)?/, '');
            cleanDomain = cleanDomain.replace(/\/.*$/, '');

            if (cleanDomain.length === 0) {
                return false;
            }

            // Basic pattern: letters, numbers, dots, hyphens
            const basicPattern = /^[a-z0-9.-]+$/;
            if (!basicPattern.test(cleanDomain)) {
                return false;
            }

            // Must have at least one dot
            if (!cleanDomain.includes('.')) {
                return false;
            }

            // Check domain parts
            const parts = cleanDomain.split('.');
            if (parts.length < 2) {
                return false;
            }

            // Check each part
            for (let i = 0; i < parts.length; i++) {
                const part = parts[i];
                if (part.length === 0 || part.length > 63) {
                    return false;
                }
                if (part.startsWith('-') || part.endsWith('-')) {
                    return false;
                }
            }

            // TLD must be at least 2 characters
            const tld = parts[parts.length - 1];
            if (tld.length < 2) {
                return false;
            }

            return true;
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

            // v3.4.2: Debug logging for profile-save verification
            if (window.console && window.console.log && window.taicsData && window.taicsData.debug_enabled) {
                console.log('TAICS Web Sources getValue():', sources);
            }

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
            // v3.4.2: Create empty slots for user to fill in
            if (sourcesArray.length === 0) {
                sourcesArray = ['', '', '', '', ''];
            } else if (sourcesArray.every(s => !s || !s.trim())) {
                // If all sources are empty/whitespace, create 5 empty slots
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
         * Show notification to user
         */
        showNotification: function(message, type = 'info') {
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.show === 'function') {
                window.TAICS_Notifications.show(message, type);
            } else if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
                // Fallback: simple alert
                alert(`${type.toUpperCase()}: ${message}`);
            }
        },

        /**
         * Simple notification with fallback
         */
        showNotificationWithFallback: function(message, type = 'info') {
            console.log(`🔔 Notification (${type}): ${message}`);

            // Try to use notifications system if available
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.show === 'function') {
                try {
                    window.TAICS_Notifications.show(message, type);
                    return;
                } catch (e) {
                    console.log('❌ TAICS_Notifications failed:', e);
                }
            }

            // Try dashboard notifications if available
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                try {
                    window.TAICS_Dashboard.showNotification(message, type);
                    return;
                } catch (e) {
                    console.log('❌ Dashboard notification failed:', e);
                }
            }

            // Fallback to browser console
            console.log(`%cTAICS: ${message}`, `color: ${type === 'success' ? 'green' : type === 'error' ? 'red' : 'blue'}; font-weight: bold;`);

            // Last resort - simple alert
            try {
                alert(message);
            } catch (e) {
                console.log('❌ All notification methods failed');
            }
        },

        /**
         * Escape HTML for safe output
         */
        escapeHtml: function(text) {
            const map = {
                '&': '&',
                '<': '<',
                '>': '>',
                '"': '"',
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

    // Initialize module when DOM is ready
    $(document).ready(function() {
        if (window.TAICS_Websources_Input) {
            window.TAICS_Websources_Input.init();
        }
    });

})(jQuery);
