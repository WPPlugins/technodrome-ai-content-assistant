/**
 * Content Title Input Functionality - FINAL FIXED VERSION
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

(function($) {
    'use strict';

    const TAICS_Add_Content_Title = {
        maxChars: 100, // FIXED: Changed from 500 to 100

        init: function() {
            this.bindEvents();
            this.updateCharCount();
            this.updateMaxLengthAttribute();
            console.log('TAICS Content Title v2.0.0 initialized (max chars: ' + this.maxChars + ')');
        },

        bindEvents: function() {
            $('#taics-topic').on('input', this.handleInput.bind(this));
            $('#taics-topic').on('paste', this.handlePaste.bind(this));
            $('#taics-topic').on('keydown', this.handleKeydown.bind(this));
        },

        updateMaxLengthAttribute: function() {
            // FIXED: Update HTML maxlength attribute to match JavaScript limit
            $('#taics-topic').attr('maxlength', this.maxChars);
        },

        handleInput: function(e) {
            const input = $(e.target);
            let value = input.val();
            
            // Enforce character limit
            if (value.length > this.maxChars) {
                value = value.substring(0, this.maxChars);
                input.val(value);
                this.showNotification('Title limited to ' + this.maxChars + ' characters', 'warning');
            }
            
            this.updateCharCount();
        },

        handlePaste: function(e) {
            // Small delay to allow paste to complete, then validate
            setTimeout(() => {
                this.handleInput(e);
            }, 10);
        },

        handleKeydown: function(e) {
            const input = $(e.target);
            const currentLength = input.val().length;
            
            // Prevent typing if at limit (except for delete/backspace/arrow keys)
            const allowedKeys = [
                'Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
                'Home', 'End', 'Tab', 'Escape', 'Enter'
            ];
            
            if (currentLength >= this.maxChars && !allowedKeys.includes(e.key) && !e.ctrlKey && !e.metaKey) {
                e.preventDefault();
                this.showNotification('Maximum ' + this.maxChars + ' characters reached', 'warning');
            }
        },

        updateCharCount: function() {
            const input = $('#taics-topic');
            if (!input.length) return;
            
            const currentLength = input.val().length;
            const counter = $('#taics-topic-count');
            
            if (counter.length) {
                counter.text(currentLength);
                
                // Update counter display to show current/max format
                const counterText = currentLength + '/' + this.maxChars;
                counter.text(counterText);
                
                // Color coding based on usage
                if (currentLength >= this.maxChars) {
                    counter.css('color', '#dc3545'); // Red when at limit
                    input.css('border-color', '#dc3545');
                } else if (currentLength >= this.maxChars * 0.9) {
                    counter.css('color', '#ffc107'); // Warning at 90%
                    input.css('border-color', '#ffc107');
                } else {
                    counter.css('color', '#6c757d'); // Normal gray
                    input.css('border-color', '');
                }
            }
            
            // Update character count display text
            const helpText = $('.taics-character-count');
            if (helpText.length) {
                helpText.html(`<span id="taics-topic-count">${currentLength}</span> / ${this.maxChars} characters`);
            }
        },

        showNotification: function(message, type) {
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type, 2000);
            } else {
                console.log(`${type.toUpperCase()}: ${message}`);
            }
        },

        // Public API methods
        getValue: function() {
            return $('#taics-topic').val() || '';
        },

        setValue: function(value) {
            const trimmedValue = value.substring(0, this.maxChars);
            $('#taics-topic').val(trimmedValue);
            this.updateCharCount();
        },

        clear: function() {
            $('#taics-topic').val('');
            this.updateCharCount();
        },

        getCharacterCount: function() {
            return $('#taics-topic').val().length;
        },

        getRemainingChars: function() {
            return this.maxChars - this.getCharacterCount();
        },

        isAtLimit: function() {
            return this.getCharacterCount() >= this.maxChars;
        },

        cleanup: function() {
            $('#taics-topic').off('input paste keydown');
            console.log('TAICS Content Title cleaned up');
        }
    };

    $(document).ready(function() {
        TAICS_Add_Content_Title.init();
    });

    // Expose to global scope
    window.TAICS_Add_Content_Title = TAICS_Add_Content_Title;

})(jQuery);