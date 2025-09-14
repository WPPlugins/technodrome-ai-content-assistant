(function($) {
    'use strict';

    const TAICS_Language_Select = {
        init: function() {
            this.$languageSelect = $('#taics-language');
            if (this.$languageSelect.length === 0) return; // No element

            this.bindEvents();
            console.log('TAICS Language Select module initialized');
        },

        bindEvents: function() {
            // On change, handle the selection
            this.$languageSelect.on('change.taics-language-select', this.handleChange.bind(this));
        },

        // Renamed from handleInput to handleChange for clarity and correctness
        handleChange: function() {
            const selectedLanguage = this.$languageSelect.val();
            // Trigger custom event for other modules
            $(document).trigger('taics_language_changed', [selectedLanguage]);
            console.log('Language changed to:', selectedLanguage);
        },

        // Public method to get current value
        getValue: function() {
            return this.$languageSelect.val();
        },

        // Public method to set value programmatically
        setValue: function(languageCode) {
            this.$languageSelect.val(languageCode);
            // Trigger change event to ensure other modules react
            $(document).trigger('taics_language_changed', [languageCode]);
            console.log('Language set to:', languageCode);
        },

        cleanup: function() {
            if(this.$languageSelect) {
                this.$languageSelect.off('.taics-language-select');
            }
            console.log('TAICS Language Select module cleaned up');
        }
    };

    $(document).ready(function() {
        TAICS_Language_Select.init();
    });

    window.TAICS_Language_Select = TAICS_Language_Select;
})(jQuery);

