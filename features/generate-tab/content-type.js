/**
 * TAICS Content Type Handler
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

(function($) {
    'use strict';

    const TAICS_Content_Type = {
        
        init: function() {
            console.log('TAICS Content Type initialized');
            this.bindEvents();
            this.updateDisplay();
        },
        
        bindEvents: function() {
            $('#taics-content-type').off('change.taics-content-type');
            $('#taics-content-type').on('change.taics-content-type', this.handleContentTypeChange.bind(this));
        },
        
        handleContentTypeChange: function(e) {
            const selectedType = $(e.target).val();
            console.log('TAICS: Content type changed to:', selectedType);
            
            // Update UI based on content type
            this.updateContentTypeDisplay(selectedType);
            
            // Trigger event for other modules
            $(document).trigger('taics_content_type_changed', [selectedType]);
        },
        
        updateContentTypeDisplay: function(contentType) {
            // Update any UI elements that depend on content type
            const typeDisplay = $('.taics-content-type-display');
            if (typeDisplay.length) {
                typeDisplay.text(this.getContentTypeLabel(contentType));
            }
        },
        
        getContentTypeLabel: function(contentType) {
            const labels = {
                'blog': 'Blog Post',
                'news': 'News Article', 
                'review': 'Product Review',
                'guide': 'How-to Guide',
                'listicle': 'List Article',
                'opinion': 'Opinion Piece',
                'interview': 'Interview',
                'case_study': 'Case Study'
            };
            
            return labels[contentType] || 'Blog Post';
        },
        
        getValue: function() {
            return $('#taics-content-type').val() || 'blog';
        },
        
        setValue: function(value) {
            $('#taics-content-type').val(value);
            this.updateContentTypeDisplay(value);
        },
        
        updateDisplay: function() {
            const currentType = this.getValue();
            this.updateContentTypeDisplay(currentType);
        },
        
        cleanup: function() {
            $('#taics-content-type').off('.taics-content-type');
            console.log('TAICS Content Type cleaned up');
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        // Allow some delay for DOM to be fully ready
        setTimeout(function() {
            if (window.TAICS_Content_Type && !window.TAICS_Content_Type.initialized) {
                window.TAICS_Content_Type.init();
                window.TAICS_Content_Type.initialized = true;
            }
        }, 100);
    });

    // Expose to global scope
    window.TAICS_Content_Type = TAICS_Content_Type;

})(jQuery);