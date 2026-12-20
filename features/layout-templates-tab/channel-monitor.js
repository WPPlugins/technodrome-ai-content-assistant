/**
 * Channel Monitor UI - Slot 2 controls for Mode 5
 * Handles Start/Stop monitoring, status polling, and UI updates.
 *
 * @package TAICS_Content_Assistant
 * @version 4.1.0
 */

(function($) {
    'use strict';

    const TAICS_Channel_Monitor = {

        pollInterval: null,
        POLL_MS: 30000, // Poll status every 30 seconds

        init: function() {
            this.bindEvents();
            // If monitor is already active on page load, show status and start polling
            this.checkInitialStatus();
        },

        bindEvents: function() {
            $(document).on('click', '#taics-monitor-start-btn', this.handleStart.bind(this));
            $(document).on('click', '#taics-monitor-stop-btn',  this.handleStop.bind(this));
        },

        // ----------------------------------------------------------------
        // Check status on page load (monitor may already be running)
        // ----------------------------------------------------------------
        checkInitialStatus: function() {
            const self = this;
            $.ajax({
                url: window.taicsData ? window.taicsData.ajax_url : (window.taics_generate ? window.taics_generate.ajax_url : ''),
                type: 'POST',
                data: {
                    action: 'taics_get_monitor_status',
                    nonce:  self.getNonce()
                },
                success: function(response) {
                    if (response.success && response.data && response.data.active) {
                        self.showActiveState(response.data);
                        self.startPolling();
                    }
                }
            });
        },

        // ----------------------------------------------------------------
        // Start monitoring
        // ----------------------------------------------------------------
        handleStart: function(e) {
            e.preventDefault();
            const self = this;

            const $btn        = $('#taics-monitor-start-btn');
            const profileId   = self.getActiveProfileId();
            const channelUrl  = $('#video-url-2').val() || '';
            const frequency   = $('#taics-monitor-frequency').val() || 'taics_1hour';
            const maxPosts    = $('#taics-monitor-max-posts').val() || '0';
            const publish     = $('#taics-publish-toggle').attr('aria-checked') === 'true';

            if (!channelUrl || channelUrl.trim().length < 10) {
                self.showNotification('Please enter a channel URL in Slot 2 first.', 'error');
                return;
            }

            if (!profileId) {
                self.showNotification('No active profile selected.', 'error');
                return;
            }

            if (publish && !window.confirm('Publish articles automatically for new videos on this channel?')) return;
            $btn.prop('disabled', true).text('Starting...');

            $.ajax({
                url: window.taicsData ? window.taicsData.ajax_url : (window.taics_generate ? window.taics_generate.ajax_url : ''),
                type: 'POST',
                data: {
                    action:      'taics_activate_monitor',
                    nonce:       self.getNonce(),
                    profile_id:  profileId,
                    channel_url: channelUrl.trim(),
                    frequency:   frequency,
                    max_posts:   maxPosts,
                    publish:     publish ? 'true' : 'false'
                },
                success: function(response) {
                    if (response.success) {
                        const baseline = response.data.baseline_title || '';
                        self.showNotification(
                            '✅ Monitor started! Baseline: "' + (baseline || 'unknown') + '"',
                            'success',
                            6000
                        );
                        window.TAICS_Publish_Toggle?.setPublishState(false);
                        self.showActiveState(response.data.status);
                        self.startPolling();
                    } else {
                        const msg = response.data || 'Failed to start monitor.';
                        self.showNotification('Error: ' + msg, 'error');
                        $btn.prop('disabled', false).text('▶ Start Monitoring');
                    }
                },
                error: function() {
                    self.showNotification('Network error. Please try again.', 'error');
                    $btn.prop('disabled', false).text('▶ Start Monitoring');
                }
            });
        },

        // ----------------------------------------------------------------
        // Stop monitoring
        // ----------------------------------------------------------------
        handleStop: function(e) {
            e.preventDefault();
            const self = this;

            $('#taics-monitor-stop-btn').prop('disabled', true).text('Stopping...');

            $.ajax({
                url: window.taicsData ? window.taicsData.ajax_url : (window.taics_generate ? window.taics_generate.ajax_url : ''),
                type: 'POST',
                data: {
                    action: 'taics_deactivate_monitor',
                    nonce:  self.getNonce()
                },
                success: function(response) {
                    if (response.success) {
                        self.showNotification('⏹ Channel monitoring stopped.', 'info', 4000);
                        self.showInactiveState();
                        self.stopPolling();
                    } else {
                        self.showNotification('Error stopping monitor.', 'error');
                        $('#taics-monitor-stop-btn').prop('disabled', false).text('⏹ Stop Monitoring');
                    }
                }
            });
        },

        // ----------------------------------------------------------------
        // Status polling (every 30 seconds while active)
        // ----------------------------------------------------------------
        startPolling: function() {
            const self = this;
            if (this.pollInterval) return; // already running

            this.pollInterval = setInterval(function() {
                $.ajax({
                    url: window.taicsData ? window.taicsData.ajax_url : (window.taics_generate ? window.taics_generate.ajax_url : ''),
                    type: 'POST',
                    data: {
                        action: 'taics_get_monitor_status',
                        nonce:  self.getNonce()
                    },
                    success: function(response) {
                        if (response.success && response.data) {
                            if (response.data.active) {
                                self.updateStatusPanel(response.data);
                            } else {
                                // Monitor was stopped externally
                                self.showInactiveState();
                                self.stopPolling();
                            }
                        }
                    }
                });
            }, self.POLL_MS);
        },

        stopPolling: function() {
            if (this.pollInterval) {
                clearInterval(this.pollInterval);
                this.pollInterval = null;
            }
        },

        // ----------------------------------------------------------------
        // UI state: Active
        // ----------------------------------------------------------------
        showActiveState: function(status) {
            // Hide start controls, show status panel + stop button
            $('#taics-monitor-start-controls').hide();
            $('#taics-monitor-status-panel').show();
            $('#taics-monitor-stop-btn').prop('disabled', false).show();

            // Slot 2 card — add active indicator
            const $slot2 = $('#taics-video-slot-2, .taics-video-slot-card[data-slot="2"]');
            $slot2.addClass('taics-monitor-active-slot');

            this.updateStatusPanel(status || {});
        },

        // ----------------------------------------------------------------
        // UI state: Inactive
        // ----------------------------------------------------------------
        showInactiveState: function() {
            $('#taics-monitor-start-controls').show();
            $('#taics-monitor-status-panel').hide();
            $('#taics-monitor-stop-btn').hide();
            $('#taics-monitor-start-btn').prop('disabled', false).text('▶ Start Monitoring');

            const $slot2 = $('#taics-video-slot-2, .taics-video-slot-card[data-slot="2"]');
            $slot2.removeClass('taics-monitor-active-slot');
        },

        // ----------------------------------------------------------------
        // Update status panel text
        // ----------------------------------------------------------------
        updateStatusPanel: function(status) {
            $('#taics-monitor-last-check').text((status.last_check_label || 'never') + (status.publish ? ' · Auto-publish ON' : ' · Drafts only'));
            $('#taics-monitor-last-video').text(status.last_video_title || '—');
            $('#taics-monitor-total').text(status.articles_total || '0');

            const lastArticle = status.last_article_at || '';
            if (lastArticle) {
                // Show just date+time portion
                $('#taics-monitor-last-article').text(lastArticle.substring(0, 16));
            } else {
                $('#taics-monitor-last-article').text('—');
            }
        },

        // ----------------------------------------------------------------
        // Helpers
        // ----------------------------------------------------------------
        getActiveProfileId: function() {
            if (window.TAICS_Profile_Buttons && window.TAICS_Profile_Buttons.activeProfile) {
                return window.TAICS_Profile_Buttons.activeProfile;
            }
            // Fallback: read from active button
            const $active = $('.taics-profile-btn.active');
            return $active.length ? ($active.data('profile') || null) : null;
        },

        getNonce: function() {
            if (window.taicsData && window.taicsData.nonce) return window.taicsData.nonce;
            if (window.taics_generate && window.taics_generate.nonce) return window.taics_generate.nonce;
            return '';
        },

        showNotification: function(message, type, duration) {
            duration = duration || 4000;
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showNotification === 'function') {
                window.TAICS_Notifications.showNotification(message, type, duration);
            } else if (window.TAICS_Generate_Button && typeof window.TAICS_Generate_Button.showNotification === 'function') {
                window.TAICS_Generate_Button.showNotification(message, type, duration);
            }
        }
    };

    $(document).ready(function() {
        TAICS_Channel_Monitor.init();
    });

    window.TAICS_Channel_Monitor = TAICS_Channel_Monitor;

})(jQuery);
