(function($) {
    'use strict';

    const TAICS_Generation_Mode = {

        init: function() {
            this.bindEvents();
            // Profile data will be loaded by profile system, no localStorage
        },

        bindEvents: function() {
            const self = this;

            // Handle generation mode change
            $('#taics-generation-mode').on('change', function() {
                self.handleChange();
            });

            // Listen for profile loaded events
            $(document).on('taics_profile_loaded.generation-mode', function(e, profileNumber) {
                // v4.0.4 KRITIČNO FIX: Trigger mode change sa razlicitim delay vrijednostima
                // Prvo triggeruj odmah, zatim ponovi nakon 150ms za sigurnost
                const currentMode = $('#taics-generation-mode').val();

                // Immediate trigger
                $(document).trigger('taics_generation_mode_changed', [currentMode]);

                // Secondary trigger after delay to ensure video-context-mode.js processes it
                setTimeout(function() {
                    $(document).trigger('taics_generation_mode_changed', [currentMode]);
                }, 150);
            });
        },

        handleChange: function() {
            const mode = $('#taics-generation-mode').val();

            // Trigger AutoSave event
            $(document).trigger('taics_field_changed.autosave', ['generation_mode', mode]);

            // Trigger video context mode change to update title field lock/unlock
            $(document).trigger('taics_generation_mode_changed', [mode]);

            // Check plan restrictions
            this.handlePlanRestrictions(mode);
        },

        triggerChange: function(mode) {
            $(document).trigger('taics_generation_mode_changed', mode);
            this.handlePlanRestrictions(mode);
        },

        handlePlanRestrictions: function(mode) {
            // Check user plan for restrictions
            const userPlan = window.taicsData ? window.taicsData.user.plan : 'free';

            if (mode === 'rules_only' && userPlan !== 'premium') {
                alert('Only Premium users can use "Rules Only" generation mode.');
                // Revert to default mode
                $('#taics-generation-mode').val('ai_with_rules');
                // Trigger AutoSave to save the reverted mode
                $(document).trigger('taics_field_changed.autosave', ['generation_mode', 'ai_with_rules']);
                $(document).trigger('taics_generation_mode_changed', 'ai_with_rules');
            }
        },

        getValue: function() {
            return $('#taics-generation-mode').val() || 'ai_with_rules';
        },

        setValue: function(value) {
            $('#taics-generation-mode').val(value);
        }
    };

    $(document).ready(function() {
        TAICS_Generation_Mode.init();
    });

    window.TAICS_Generation_Mode = TAICS_Generation_Mode;

})(jQuery);
