(function($) {
    'use strict';

    window.TAICS_Schedule_Picker = {
        
        init: function() {
            this.bindEvents();
            console.log('TAICS Schedule Picker Initialized');
        },
        
        bindEvents: function() {
            $('#taics-add-schedule').on('click', this.handleScheduleClick.bind(this));
            $('#taics-clear-schedule').on('click', this.handleClearForm.bind(this));
        },
        
        handleScheduleClick: function(e) {
            console.log('Add to Schedule button clicked!');
            e.preventDefault();

            const title = $('#taics-schedule-title').val();
            const categoryId = $('#taics-schedule-category').val();
            const date = $('#taics-publish-date').val();
            const time = $('#taics-publish-time').val();
            const status = $('#taics-publish-status').val();
            
            // Get active profile ID from the footer buttons
            const activeProfileId = $('.taics-profile-btn-wide.active').data('profile');

            if (!title || !categoryId || !date || !time || !status || !activeProfileId) {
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
                    category_id: categoryId,
                    date: date,
                    time: time,
                    status: status,
                    profile_id: activeProfileId
                },
                success: function(response) {
                    if (response.success) {
                        window.TAICS_Dashboard.showNotification(response.data, 'success');
                        this.handleClearForm();
                        // Here we would ideally reload the scheduled articles list
                    } else {
                        window.TAICS_Dashboard.showNotification(response.data, 'error');
                    }
                }.bind(this),
                error: function() {
                    window.TAICS_Dashboard.showNotification('An unknown error occurred.', 'error');
                },
                complete: function() {
                    $button.prop('disabled', false).html('➕ Add to Schedule');
                }
            });
        },

        handleClearForm: function() {
            console.log('Clear Form button clicked!');
            $('#taics-schedule-title').val('');
            $('#taics-publish-date').val('');
            $('#taics-publish-time').val('09:00');
            $('#taics-schedule-notes').val('');
        },

        cleanup: function() {
            $('#taics-add-schedule').off('click');
            $('#taics-clear-schedule').off('click');
            console.log('TAICS Schedule Picker Cleaned Up');
        }
    };

})(jQuery);
