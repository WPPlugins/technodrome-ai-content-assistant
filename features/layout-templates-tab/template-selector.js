/**
 * TAICS Template Selector Functionality
 * Handles the selection of layout templates.
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */
(function($) {
    'use strict';

        const TAICS_Template_Selector = {
        $container: null,

        init: function() {
            this.$container = $('#taics-template-selector-grid');
            if (this.$container.length === 0) return;

            this.bindEvents();
            this.loadInitialState();
            console.log('TAICS Template Selector module initialized');
        },

        bindEvents: function() {
            this.$container.on('change.taics-template-selector', 'input[name="layout_template"]', this.handleTemplateChange.bind(this));
        },

        loadInitialState: function() {
            // On load, check if a template is already selected and trigger change
            const initialTemplateId = this.$container.find('input[name="layout_template"]:checked').val();
            if (initialTemplateId) {
                this.triggerTemplateChange(initialTemplateId);
            }
        },

        handleTemplateChange: function(e) {
            const selectedTemplateId = $(e.currentTarget).val();
            this.triggerTemplateChange(selectedTemplateId);
        },

                triggerTemplateChange: function(templateId) {
            // Update visual state
            this.$container.find('.taics-template-card').removeClass('selected');
            const $selectedCard = this.$container.find(`[data-template="${templateId}"]`);
            $selectedCard.addClass('selected');

            console.log(`Template changed to: ${templateId}`);
            $(document).trigger('taics_template_changed', [templateId]);

            // Update usage guide
            this.updateUsageGuide(templateId);
        },

                getValue: function() {
            // Self-healing: Ensure $container is defined before use, making this function independent of init().
            if (!this.$container || this.$container.length === 0) {
                this.$container = $('#taics-template-selector-grid');
            }
            // If still no container, fallback gracefully.
            if (this.$container.length === 0) {
                return '1'; 
            }
            return this.$container.find('input[name="layout_template"]:checked').val() || '1';
        },

                        setValue: function(templateId) {
            // Ensure $container is always valid, even if called before init
            const $container = $('#taics-template-selector-grid');
            if ($container.length === 0) return; // Exit if the container doesn't exist

            const $input = $container.find(`input[name="layout_template"][value="${templateId}"]`);
            if ($input.length > 0) {
                $input.prop('checked', true);
                
                // Manually update visual state since triggerTemplateChange might rely on this.$container
                $container.find('.taics-template-card').removeClass('selected');
                const $selectedCard = $container.find(`[data-template="${templateId}"]`);
                $selectedCard.addClass('selected');

                // Broadcast the change
                $(document).trigger('taics_template_changed', [templateId]);
            }
        },

        /**
         * Update usage guide based on selected template
         */
        updateUsageGuide: function(templateId) {
            const guideElement = $('#taics-template-guide');
            if (!guideElement.length) return;

            let guideText = '';

            switch(parseInt(templateId)) {
                case 1:
                    guideText = 'Configure photos and videos in Template 1 layout.';
                    break;
                case 2:
                    guideText = 'Select photos for Template 2\'s grid layout.';
                    break;
                case 3:
                    guideText = 'Configure media for Template 3\'s mixed layout.';
                    break;
                case 4:
                    guideText = 'Arrange photos and videos in Template 4\'s creative layout.';
                    break;
                case 5:
                    guideText = 'Configure Template 5\'s multimedia layout with custom positioning.';
                    break;
                case 6:
                    guideText = 'Use the Custom Layout Builder to drag and drop elements. Add photos, videos, text, and custom content.';
                    break;
                default:
                    guideText = 'Select a template and configure photos/videos to generate content.';
            }

            guideElement.text(guideText);
        },

        cleanup: function() {
            if (this.$container) {
                this.$container.off('.taics-template-selector');
            }
            console.log('TAICS Template Selector module cleaned up');
        }
    };

    // Expose to global scope
    window.TAICS_Template_Selector = TAICS_Template_Selector;

})(jQuery);
