(function($) {
    'use strict';

    const TAICS_Generation_Mode = {

        init: function() {
            this.bindEvents();
            this.loadSavedMode();
        },

        bindEvents: function() {
            $('#taics-generation-mode').on('change', this.handleChange.bind(this));
        },

        loadSavedMode: function() {
            const savedMode = localStorage.getItem('taics_generation_mode');
            if (savedMode) {
                $('#taics-generation-mode').val(savedMode);
                this.triggerChange(savedMode);
            }
        },

        handleChange: function() {
            const mode = $('#taics-generation-mode').val();
            localStorage.setItem('taics_generation_mode', mode);
            this.triggerChange(mode);
        },

        triggerChange: function(mode) {
            $(document).trigger('taics_generation_mode_changed', mode);
            this.handlePlanRestrictions(mode);
        },

        handlePlanRestrictions: function(mode) {
            // Example: disable "rules_only" mode if user plan is not premium.
            // Changed to use window.taicsData consistent global object
            const userPlan = window.taicsData ? window.taicsData.user.plan : 'free';

            if (mode === 'rules_only' && userPlan !== 'premium') {
                alert('Only Premium users can use "Rules Only" generation mode.');
                // revert to default mode
                $('#taics-generation-mode').val('ai_with_rules');
                localStorage.setItem('taics_generation_mode', 'ai_with_rules');
                $(document).trigger('taics_generation_mode_changed', 'ai_with_rules');
            }
        }
    };

    $(document).ready(function() {
        TAICS_Generation_Mode.init();
    });

    window.TAICS_Generation_Mode = TAICS_Generation_Mode;

})(jQuery);

