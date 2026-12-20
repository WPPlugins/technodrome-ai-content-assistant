/**
 * Bulk Article Generator Module
 * Handles bulk content generation with queue management and batch processing
 *
 * @since 3.2.0
 */
(function($) {
    'use strict';

    const TAICS_Bulk_Generator = {
        // Queue state
        queue: [],
        currentBatch: [],
        isProcessing: false,
        isPaused: false,
        stats: {
            total: 0,
            completed: 0,
            processing: 0,
            failed: 0,
            startTime: null,
            completionTimes: []
        },

        // Settings
        batchSize: 3,
        delayBetweenBatches: 10000, // 10 seconds default

                activeProfileId: null,

        init: function() {

            if (this.initialized || !$('#taics-bulk-topics').length) return;
            this.initialized = true;
            this.batchSize = Number($('#taics-bulk-batch-size').val()) || 1;
            this.delayBetweenBatches = Number($('#taics-bulk-delay').val()) * 1000;
            this.activeProfileId = window.TAICS_Profile_Buttons?.activeProfile || null;

            $(document).on('taics_profile_changed', (e, profileId) => {
                this.activeProfileId = profileId;
            });

            this.bindEvents();
            this.updateTopicCounter();
        },

        bindEvents: function() {
            // Topic counter
            $('#taics-bulk-topics').on('input', this.updateTopicCounter.bind(this));

            // Buttons
            $('#taics-bulk-start').on('click', this.handleStart.bind(this));
            $('#taics-bulk-pause').on('click', this.handlePause.bind(this));
            $('#taics-bulk-resume').on('click', this.handleResume.bind(this));
            $('#taics-bulk-cancel').on('click', this.handleCancel.bind(this));
            $('#taics-bulk-clear').on('click', this.handleClear.bind(this));

            // Settings changes
            $('#taics-bulk-batch-size').on('change', (e) => {
                this.batchSize = parseInt($(e.target).val());
            });

            $('#taics-bulk-delay').on('change', (e) => {
                this.delayBetweenBatches = parseInt($(e.target).val()) * 1000;
            });
        },

        /**
         * Update topic counter as user types
         */
        updateTopicCounter: function() {
            $('#taics-topic-count').text(this.getTopics().length);
        },

        /**
         * Handle Start Bulk Generation
         */
        handleStart: async function() {
            if (this.isProcessing || this.running || this.starting) return;
            const topics = this.getTopics();

            if (topics.length === 0) {
                window.TAICS_Notifications.show('Please enter at least one topic', 'error');
                return;
            }

            // Get active profile ID
            const activeProfileId = this.getActiveProfileId();
            if (!activeProfileId) {
                window.TAICS_Notifications.show('No active profile selected', 'error');
                return;
            }

            // Initialize queue
            const publish = $('#taics-publish-toggle').attr('aria-checked') === 'true';
            const model = $('#taics-ai-model').val(), provider = $('#taics-ai-provider').val();
            if (!model || !provider) return window.TAICS_Notifications.show('Select an article model first.', 'error');
            const summary = (publish ? 'Publish immediately' : 'Save as drafts') + ' · ' + topics.length +
                ' unique topics · Profile ' + activeProfileId + ' · ' + model + ' · AI images OFF';
            if (!window.confirm(summary + '\nStart bulk generation?')) return;
            this.starting = true;
            const saved = await window.TAICS_Profile_Buttons.flushSettings();
            this.starting = false;
            if (!saved || activeProfileId !== this.getActiveProfileId()) {
                window.TAICS_Notifications.show('Check and save the active profile before starting.', 'error');
                return;
            }
            this.settings = {publish, model, provider,
                layout_template: window.TAICS_Profile_Buttons?.collectLayoutTemplateDataWithCanvas?.()};
            this.locked = $('#taics-publish-toggle, #taics-generate-content-btn, #taics-ai-image-toggle, #taics-ai-model, #taics-ai-provider, .taics-profile-btn-wide').filter(':enabled').prop('disabled', true);
            $('#taics-bulk-summary').text(summary);
            this.initializeQueue(topics, activeProfileId);

            // Update UI
            this.toggleButtons('processing');
            this.renderQueue();
            this.updateStats();

            // Start processing
            this.stats.startTime = Date.now();
            this.processBatch();
        },

        /**
         * Get topics from textarea
         */
        getTopics: function() {
            const text = $('#taics-bulk-topics').val().trim();
            if (!text) return [];

            const unique = new Map();
            text.split('\n').forEach(line => {
                const title = line.trim().replace(/\s+/g, ' ');
                if (title && !unique.has(title.toLowerCase())) unique.set(title.toLowerCase(), title);
            });
            return Array.from(unique.values());
        },

        /**
         * Get active profile ID from footer
         */
                getActiveProfileId: function() {
            return window.TAICS_Profile_Buttons?.activeProfile || this.activeProfileId;
        },

        /**
         * Initialize queue with topics
         */
        initializeQueue: function(topics, profileId) {
            this.queue = topics.map((topic, index) => ({
                id: Date.now() + index,
                requestId: window.TAICS_Generate_Button.requestId(),
                topic: topic,
                profileId: profileId,
                status: 'pending', // pending, processing, completed, failed
                error: null,
                postId: null,
                startTime: null,
                endTime: null
            }));

            this.isProcessing = true;
            this.isPaused = false;

            this.stats = {
                total: this.queue.length,
                completed: 0,
                processing: 0,
                failed: 0,
                startTime: Date.now(),
                completionTimes: []
            };
        },

        /**
         * Process next batch of articles
         */
        unlock: function() {
            window.TAICS_AI_Image_Toggle?.resetOnProfileLoad();
            this.locked?.prop('disabled', false);
            window.TAICS_Publish_Toggle?.setPublishState(false);
            this.toggleButtons('idle');
        },

        processBatch: async function() {
            if (this.running || !this.isProcessing || this.isPaused) return;
            clearTimeout(this.nextBatch);
            this.currentBatch = this.queue.filter(item => item.status === 'pending').slice(0, this.batchSize);
            if (!this.currentBatch.length) return this.handleCompletion();
            this.running = true;
            try {
                await Promise.all(this.currentBatch.map(item => this.processItem(item)));
            } finally {
                this.running = false;
                if (!this.isProcessing) this.unlock();
                else if (!this.queue.some(item => item.status === 'pending')) this.handleCompletion();
                else if (!this.isPaused) this.nextBatch = setTimeout(() => this.processBatch(), this.delayBetweenBatches);
            }
        },

        /**
         * Process single item
         */
        processItem: function(item) {
            return new Promise((resolve) => {
                // Update item status
                item.status = 'processing';
                item.startTime = Date.now();
                this.stats.processing++;

                this.updateStats();
                this.renderQueue();


                // Make AJAX request
                $.ajax({
                    url: window.taicsData.ajax_url,
                    type: 'POST',
                    dataType: 'json', timeout: 420000,
                    data: {
                        action: 'taics_generate_content',
                        nonce: window.taicsData.nonce,
                        topic: item.topic,
                        active_profile_id: item.profileId,
                        ...this.settings,
                        request_id: item.requestId, bulk: '1', generate_ai_image: '0'
                    },
                    success: (response) => {
                        item.endTime = Date.now();
                        const duration = item.endTime - item.startTime;

                        if (response.success && response.data?.post_id) {
                            item.status = 'completed';
                            item.postId = response.data.post_id;
                            item.postStatus = response.data.status || 'unknown';
                            this.stats.completed++;
                            this.stats.completionTimes.push(duration);
                        } else {
                            item.status = 'failed';
                        item.error = response.data?.message || (typeof response.data === 'string' ? response.data : 'No article ID returned');
                            this.stats.failed++;
                            console.error('❌ Failed:', item.topic, item.error);
                        }

                        this.stats.processing--;
                        this.updateStats();
                        this.renderQueue();
                        resolve();
                    },
                    error: (xhr, status, error) => {
                        item.endTime = Date.now();
                        item.status = 'failed';
                        item.error = 'Unconfirmed request. Check History before retrying.';
                        this.stats.failed++;
                        this.stats.processing--;
                        console.error('❌ AJAX Error:', item.topic, error);
                        this.updateStats();
                        this.renderQueue();
                        resolve();
                    }
                });
            });
        },

        /**
         * Handle bulk generation completion
         */
        handleCompletion: function() {
            this.isProcessing = false;
            this.unlock();
            $(document).trigger('taics_content_generated');

            const duration = Date.now() - this.stats.startTime;
            const minutes = Math.floor(duration / 60000);
            const seconds = Math.floor((duration % 60000) / 1000);

            window.TAICS_Notifications.show(
                `Bulk generation completed! ${this.stats.completed} successful, ${this.stats.failed} failed. Total time: ${minutes}m ${seconds}s`,
                this.stats.failed === 0 ? 'success' : 'warning'
            );
        },

        /**
         * Handle Pause
         */
        handlePause: function() {
            if (!this.isProcessing) return;
            clearTimeout(this.nextBatch);
            this.isPaused = true;
            this.toggleButtons('paused');
            window.TAICS_Notifications.show('Queue paused', 'info');
        },

        /**
         * Handle Resume
         */
        handleResume: function() {
            if (!this.isProcessing || !this.isPaused) return;
            this.isPaused = false;
            this.toggleButtons('processing');
            window.TAICS_Notifications.show('Queue resumed', 'info');
            this.processBatch();
        },

        /**
         * Handle Cancel
         */
        handleCancel: function() {
            if (!confirm('Are you sure you want to cancel the bulk generation? Items currently processing will complete, but no new items will be started.')) {
                return;
            }

            this.isProcessing = false;
            this.isPaused = false;

            // Mark all pending items as cancelled
            this.queue.forEach(item => {
                if (item.status === 'pending') {
                    item.status = 'cancelled';
                }
            });

            clearTimeout(this.nextBatch);
            if (!this.running) this.unlock();
            else this.toggleButtons('finishing');
            this.renderQueue();
            this.updateStats();
            window.TAICS_Notifications.show('Bulk generation cancelled', 'warning');
        },

        /**
         * Handle Clear
         */
        handleClear: function() {
            if (this.isProcessing || this.running) {
                window.TAICS_Notifications.show('Cannot clear while processing', 'error');
                return;
            }

            $('#taics-bulk-topics').val('');
            this.updateTopicCounter();
            this.resetQueue();
            window.TAICS_Notifications.show('Topics cleared', 'info');
        },

        /**
         * Reset queue and UI
         */
        resetQueue: function() {
            this.queue = [];
            this.currentBatch = [];
            this.stats = {
                total: 0,
                completed: 0,
                processing: 0,
                failed: 0,
                startTime: null,
                completionTimes: []
            };

            this.renderQueue();
            this.updateStats();
        },

        /**
         * Toggle button visibility based on state
         */
        toggleButtons: function(state) {
            $('#taics-bulk-start').hide();
            $('#taics-bulk-pause').hide();
            $('#taics-bulk-resume').hide();
            $('#taics-bulk-cancel').hide();

            switch (state) {
                case 'idle':
                    $('#taics-bulk-start').show();
                    break;
                case 'processing':
                    $('#taics-bulk-pause').show();
                    $('#taics-bulk-cancel').show();
                    break;
                case 'paused':
                    $('#taics-bulk-resume').show();
                    $('#taics-bulk-cancel').show();
                    break;
            }
        },

        /**
         * Render queue list
         */
        renderQueue: function() {
            const $queueList = $('#taics-queue-list');

            if (this.queue.length === 0) {
                $queueList.html(`
                    <div class="taics-empty-queue">
                        <div class="taics-empty-icon">📋</div>
                        <h4>Queue is Empty</h4>
                        <p>Add topics to start bulk generation.</p>
                    </div>
                `);
                return;
            }

            let html = '';
            this.queue.forEach((item, index) => {
                const statusIcon = this.getStatusIcon(item.status);
                const statusClass = `taics-queue-item-${item.status}`;
                const duration = item.endTime && item.startTime
                    ? ((item.endTime - item.startTime) / 1000).toFixed(1) + 's'
                    : '';

                html += `
                    <div class="taics-queue-item ${statusClass}">
                        <div class="taics-queue-item-number">${index + 1}</div>
                        <div class="taics-queue-item-content">
                            <div class="taics-queue-item-topic">${this.escapeHtml(item.topic)}</div>
                            ${item.postId ? '<small>#' + Number(item.postId) + ' · ' + this.escapeHtml(item.postStatus) + '</small>' : ''}
                                                        ${item.error ? `<div class="taics-queue-item-error">${this.escapeHtml(item.error)}</div>` : ''}
                        </div>
                        <div class="taics-queue-item-status">
                            <span class="taics-status-icon">${statusIcon}</span>
                            ${duration ? `<span class="taics-duration">${duration}</span>` : ''}
                        </div>
                    </div>
                `;
            });

            $queueList.html(html);
        },

        /**
         * Get status icon emoji
         */
        getStatusIcon: function(status) {
            const icons = {
                'pending': '⏳',
                'processing': '🔄',
                'completed': '✅',
                'failed': '❌',
                'cancelled': '⛔'
            };
            return icons[status] || '❓';
        },

        /**
         * Update statistics display
         */
        updateStats: function() {
            // Update numbers
            $('#taics-stat-total').text(this.stats.total);
            $('#taics-stat-completed').text(this.stats.completed);
            $('#taics-stat-processing').text(this.stats.processing);
            $('#taics-stat-failed').text(this.stats.failed);

            // Update progress bar
            const progress = this.stats.total > 0
                ? ((this.stats.completed + this.stats.failed) / this.stats.total) * 100
                : 0;
            $('.taics-progress-fill').css('width', progress + '%');
            $('#taics-queue-completed').text(this.stats.completed + this.stats.failed);
            $('#taics-queue-total').text(this.stats.total);

            // Calculate average time
            if (this.stats.completionTimes.length > 0) {
                const avgTime = this.stats.completionTimes.reduce((a, b) => a + b, 0) / this.stats.completionTimes.length;
                const avgSeconds = (avgTime / 1000).toFixed(1);
                $('#taics-avg-time').text(avgSeconds + 's');

                // Estimate remaining time
                const remaining = this.stats.total - this.stats.completed - this.stats.failed;
                if (remaining > 0) {
                    const estTotal = remaining * avgTime;
                    const estMinutes = Math.floor(estTotal / 60000);
                    const estSeconds = Math.floor((estTotal % 60000) / 1000);
                    $('#taics-est-time').text(`${estMinutes}m ${estSeconds}s`);
                } else {
                    $('#taics-est-time').text('-');
                }
            } else {
                $('#taics-avg-time').text('-');
                $('#taics-est-time').text('-');
            }
        },

        /**
         * Escape HTML to prevent XSS
         */
        escapeHtml: function(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        TAICS_Bulk_Generator.init();
    });

    // Expose to global scope
    window.TAICS_Bulk_Generator = TAICS_Bulk_Generator;

})(jQuery);
