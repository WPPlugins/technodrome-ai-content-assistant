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
            console.log('TAICS Bulk Generator initializing...');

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
                console.log('Batch size changed to:', this.batchSize);
            });

            $('#taics-bulk-delay').on('change', (e) => {
                this.delayBetweenBatches = parseInt($(e.target).val()) * 1000;
                console.log('Delay changed to:', this.delayBetweenBatches, 'ms');
            });
        },

        /**
         * Update topic counter as user types
         */
        updateTopicCounter: function() {
            const text = $('#taics-bulk-topics').val().trim();
            const topics = text ? text.split('\n').filter(line => line.trim() !== '') : [];
            $('#taics-topic-count').text(topics.length);
        },

        /**
         * Handle Start Bulk Generation
         */
        handleStart: function() {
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
            this.initializeQueue(topics, activeProfileId);

            // Update UI
            this.toggleButtons('processing');
            this.renderQueue();
            this.updateStats();

            // Start processing
            console.log('🚀 Starting bulk generation with', topics.length, 'topics');
            this.stats.startTime = Date.now();
            this.processBatch();
        },

        /**
         * Get topics from textarea
         */
        getTopics: function() {
            const text = $('#taics-bulk-topics').val().trim();
            if (!text) return [];

            return text.split('\n')
                .map(line => line.trim())
                .filter(line => line !== '');
        },

        /**
         * Get active profile ID from footer
         */
                getActiveProfileId: function() {
            return this.activeProfileId;
        },

        /**
         * Initialize queue with topics
         */
        initializeQueue: function(topics, profileId) {
            this.queue = topics.map((topic, index) => ({
                id: Date.now() + index,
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
        processBatch: function() {
            if (this.isPaused) {
                console.log('⏸️ Processing paused');
                return;
            }

            if (!this.isProcessing) {
                console.log('⛔ Processing stopped');
                return;
            }

            // Get next batch of pending items
            const pendingItems = this.queue.filter(item => item.status === 'pending');

            if (pendingItems.length === 0) {
                // All done!
                this.handleCompletion();
                return;
            }

            // Take batch items
            this.currentBatch = pendingItems.slice(0, this.batchSize);
            console.log('📦 Processing batch of', this.currentBatch.length, 'items');

            // Process each item in parallel
            const promises = this.currentBatch.map(item => this.processItem(item));

            Promise.all(promises).then(() => {
                console.log('✅ Batch completed');

                // Update stats
                this.stats.processing = 0;
                this.updateStats();
                this.renderQueue();

                // Delay before next batch
                if (this.delayBetweenBatches > 0) {
                    console.log('⏳ Waiting', this.delayBetweenBatches / 1000, 'seconds before next batch...');
                    setTimeout(() => {
                        this.processBatch();
                    }, this.delayBetweenBatches);
                } else {
                    this.processBatch();
                }
            }).catch(error => {
                console.error('❌ Batch processing error:', error);
                this.processBatch(); // Continue anyway
            });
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

                console.log('🔄 Processing:', item.topic);

                // Make AJAX request
                $.ajax({
                    url: window.taicsData.ajax_url,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'taics_generate_content',
                        nonce: window.taicsData.nonce,
                        topic: item.topic,
                        active_profile_id: item.profileId,
                        publish: true // Always publish bulk articles
                    },
                    success: (response) => {
                        item.endTime = Date.now();
                        const duration = item.endTime - item.startTime;

                        if (response.success) {
                            item.status = 'completed';
                            item.postId = response.data.post_id;
                            this.stats.completed++;
                            this.stats.completionTimes.push(duration);
                            console.log('✅ Completed:', item.topic, '(' + (duration / 1000).toFixed(1) + 's)');
                        } else {
                            item.status = 'failed';
                            item.error = response.data || 'Unknown error';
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
                        item.error = error || 'AJAX request failed';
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
            console.log('🎉 Bulk generation completed!');
            this.isProcessing = false;
            this.toggleButtons('idle');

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
            console.log('⏸️ Pausing queue...');
            this.isPaused = true;
            this.toggleButtons('paused');
            window.TAICS_Notifications.show('Queue paused', 'info');
        },

        /**
         * Handle Resume
         */
        handleResume: function() {
            console.log('▶️ Resuming queue...');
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

            console.log('⛔ Cancelling queue...');
            this.isProcessing = false;
            this.isPaused = false;

            // Mark all pending items as cancelled
            this.queue.forEach(item => {
                if (item.status === 'pending') {
                    item.status = 'cancelled';
                }
            });

            this.toggleButtons('idle');
            this.renderQueue();
            this.updateStats();
            window.TAICS_Notifications.show('Bulk generation cancelled', 'warning');
        },

        /**
         * Handle Clear
         */
        handleClear: function() {
            if (this.isProcessing) {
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
