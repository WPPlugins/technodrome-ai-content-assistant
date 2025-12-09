(function($) {
    'use strict';

        window.TAICS_Schedule_Picker = {
        
        schedulerInterval: null,

        init: function() {
            this.bindEvents();
            this.updateSchedulerData(); // Initial load
            this.schedulerInterval = setInterval(this.updateSchedulerData.bind(this), 20000); // Refresh every 20 seconds
            console.log('TAICS Schedule Picker Initialized');
        },
        
        bindEvents: function() {
            $('#taics-add-schedule').on('click', this.handleScheduleClick.bind(this));
            $('#taics-clear-schedule').on('click', this.handleClearForm.bind(this));
        },
        
                        handleScheduleClick: function(e) {
            e.preventDefault();
            const self = this; // Save the correct context

            const title = $('#taics-schedule-title').val();
            const date = $('#taics-publish-date').val();
            const time = $('#taics-publish-time').val();
            const status = $('#taics-publish-status').val();

            // Get active profile ID from the footer buttons
            const activeProfileId = $('.taics-profile-btn-wide.active').data('profile');

            // Debug: Log values to console
            console.log('Schedule Click Debug:', {
                title: title,
                date: date,
                time: time,
                status: status,
                activeProfileId: activeProfileId,
                profileButtonExists: $('.taics-profile-btn-wide.active').length
            });

            if (!title || !date || !time || !status || !activeProfileId) {
                window.TAICS_Dashboard.showNotification('Please fill all fields and select a profile.', 'error');
                return;
            }

            const $button = $(e.currentTarget);
            $button.prop('disabled', true).text('Scheduling...');

            $.ajax({
                url: window.taicsData.ajax_url,
                type: 'POST',
                data: {
                    action: 'taics_add_to_schedule',
                    nonce: window.taicsData.nonce,
                    title: title,
                    date: date,
                    time: time,
                    status: status,
                    profile_id: activeProfileId
                },
                success: function(response) {
                    if (response.success) {
                        window.TAICS_Dashboard.showNotification(response.data, 'success');
                        self.handleClearForm();
                        self.updateSchedulerData(); // Use self to call the method
                    } else {
                        window.TAICS_Dashboard.showNotification(response.data, 'error');
                    }
                },
                error: function() {
                    window.TAICS_Dashboard.showNotification('An unknown error occurred.', 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).html('➕ Add to Schedule');
                }
            });
        },

                        handleClearForm: function() {
            $('#taics-schedule-title').val('');
            $('#taics-publish-date').val('');
            $('#taics-publish-time').val('09:00');
            $('#taics-schedule-notes').val('');
        },

        updateSchedulerData: function() {
            $.ajax({
                url: window.taicsData.ajax_url,
                type: 'POST',
                data: {
                    action: 'taics_get_scheduler_stats',
                    nonce: window.taicsData.nonce
                },
                success: function(response) {
                    if (response.success) {
                        this.renderScheduledArticles(response.data.pending_articles);
                        this.updateStatistics(response.data.stats, response.data.pending_articles.length);
                    }
                }.bind(this),
                error: function() {
                    console.error('Failed to update scheduler data.');
                }
            });
        },

        renderScheduledArticles: function(articles) {
            const $list = $('.taics-scheduled-list');
            $list.find('.taics-scheduled-article').remove();

            if (articles.length === 0) {
                if ($list.find('.taics-empty-schedule').length === 0) {
                    const emptyHtml = `
                        <div class="taics-empty-schedule">
                            <div class="taics-empty-icon">➕</div>
                            <h4>${'No Scheduled Articles'}</h4>
                            <p>${'Add articles to the schedule to see them here.'}</p>
                        </div>`;
                    $list.append(emptyHtml);
                }
            } else {
                $list.find('.taics-empty-schedule').remove();
                articles.forEach(article => {
                    const articleHtml = `
                        <div class="taics-scheduled-article">
                            <div class="taics-article-title">${article.title}</div>
                            <div class="taics-article-meta">${article.category} | ${article.date} at ${article.time} | Status: ${article.status}</div>
                        </div>`;
                    $list.append(articleHtml);
                });
            }
        },

        updateStatistics: function(stats, scheduledCount) {
            const $stats = $('.taics-schedule-stats');
            $stats.find('.taics-stat-number').eq(0).text(scheduledCount);
            $stats.find('.taics-stat-number').eq(1).text(stats.today);
            $stats.find('.taics-stat-number').eq(2).text(stats.this_week);
            $stats.find('.taics-stat-number').eq(3).text(stats.this_month);
        },

        cleanup: function() {
            $('#taics-add-schedule').off('click');
            $('#taics-clear-schedule').off('click');
            if (this.schedulerInterval) {
                clearInterval(this.schedulerInterval);
            }
            console.log('TAICS Schedule Picker Cleaned Up');
        }
    };

})(jQuery);

