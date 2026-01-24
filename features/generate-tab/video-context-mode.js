/**
 * Video Context Mode Handler - Joomla Style Implementation
 * 
 * Handles the "AI + Video URL Context" and "AI + Video Channel Context" generation modes:
 * - Locks "Add Content Title" field (disabled, transparent)
 * - Shows notification INSIDE the title field as placeholder
 * - Video URL/Channel should be entered in Layout Template → Video Slots
 * - Only ONE video slot is active based on generation mode selection
 * - Auto-initializes when profile is loaded
 *
 * @package TAICS_Content_Assistant
 * @version 4.0.0
 */

(function($) {
    'use strict';

    // Wait for DOM to be ready
    $(document).ready(function() {
        
        // Generation mode dropdown
        var $generationMode = $('#taics-generation-mode');
        // Video URL input container (REMOVED in v4.0.1 - video URL now in Layout Template → Video Slots)
        var $videoUrlContainer = $('#taics-video-url-group');
        // Title input field
        var $topicInput = $('#taics-topic');
        
        // Video context mode values
        var VIDEO_URL_CONTEXT_MODE = 'ai_with_video_url_context';
        var VIDEO_CHANNEL_CONTEXT_MODE = 'ai_with_video_channel_context';
        
        // Store default placeholder
        var defaultPlaceholder = $topicInput.attr('placeholder');
        
        /**
         * Check if current mode is a video context mode
         */
        function isVideoContextMode(mode) {
            return mode === VIDEO_URL_CONTEXT_MODE || mode === VIDEO_CHANNEL_CONTEXT_MODE;
        }
        
        /**
         * Get placeholder text based on mode
         */
        function getPlaceholder(mode) {
            if (mode === VIDEO_URL_CONTEXT_MODE) {
                return '🎬 Video URL Context Active - Enter video URL in Layout Template → Slot 1';
            } else if (mode === VIDEO_CHANNEL_CONTEXT_MODE) {
                return '📡 Video Channel Context Active - Enter channel URL in Layout Template → Slot 2';
            }
            return defaultPlaceholder;
        }
        
        /**
         * Activate video context mode - shows placeholder inside title field
         */
        function activateVideoContextMode(mode) {

            // Lock the input
            $topicInput.prop('disabled', true);

            // Style the input to indicate it's locked - BIGGER FONT FOR VISIBILITY
            $topicInput.css({
                'background-color': 'rgba(102, 126, 234, 0.15)',
                'color': '#667eea',
                'opacity': '1',
                'font-weight': '600',
                'font-size': '18px'
            });
            
            // Add dynamic CSS for placeholder styling
            var topicId = $topicInput.attr('id');
            var placeholderStyleId = 'taics-video-context-style-' + topicId;
            if (!$('#' + placeholderStyleId).length) {
                $('<style id="' + placeholderStyleId + '">' +
                    '#' + topicId + '::placeholder { color: #667eea !important; font-weight: 600 !important; font-size: 18px !important; opacity: 1 !important; }' +
                    '#' + topicId + '::-webkit-input-placeholder { color: #667eea !important; font-weight: 600 !important; font-size: 18px !important; opacity: 1 !important; }' +
                    '#' + topicId + '::-moz-placeholder { color: #667eea !important; font-weight: 600 !important; font-size: 18px !important; opacity: 1 !important; }' +
                    '#' + topicId + ':-ms-input-placeholder { color: #667eea !important; font-weight: 600 !important; font-size: 18px !important; opacity: 1 !important; }' +
                    '</style>').appendTo('head');
            }
            
            // Set placeholder text inside the field
            $topicInput.attr('placeholder', getPlaceholder(mode));
            
            // v4.0.1: Hide video URL input in Generate tab (video goes to Layout Template)
            // Container may not exist anymore, so check first
            if ($videoUrlContainer.length) {
                $videoUrlContainer.hide();
            }
            
            // Trigger event for video slot transformation
            $(document).trigger('taics:videoContextModeChanged', [mode]);
            
            // Also trigger taics:videoContextModeChanged for backward compatibility
            $(document).trigger('taics_videoContextModeChanged', [mode]);
        }
        
        /**
         * Deactivate video context mode - restore normal behavior
         */
        function deactivateVideoContextMode() {

            // Unlock the input
            $topicInput.prop('disabled', false);

            // Restore normal styling - important to clear ALL inline styles
            $topicInput.removeAttr('style');

            // Remove dynamic placeholder styles
            var topicId = $topicInput.attr('id');
            var placeholderStyleId = 'taics-video-context-style-' + topicId;
            var styleElement = $('#' + placeholderStyleId);
            if (styleElement.length) {
                styleElement.remove();
            }

            // Restore default placeholder
            $topicInput.attr('placeholder', defaultPlaceholder);

            // v4.0.1: Show video URL input for other modes (container may not exist)
            if ($videoUrlContainer.length) {
                $videoUrlContainer.show();
            }

            // Trigger event to reset video slots
            $(document).trigger('taics:videoContextModeChanged', [null]);
            $(document).trigger('taics_videoContextModeChanged', [null]);
        }

        /**
         * Handle generation mode change
         */
        function handleGenerationModeChange() {
            var selectedMode = $generationMode.val();

            if (isVideoContextMode(selectedMode)) {
                activateVideoContextMode(selectedMode);
            } else {
                deactivateVideoContextMode();
            }
        }
        
        /**
         * Initialize video context mode based on current generation mode
         */
        function initializeVideoContextMode() {
            var currentMode = $generationMode.val();

            if (isVideoContextMode(currentMode)) {
                activateVideoContextMode(currentMode);
            } else {
                deactivateVideoContextMode();
            }
        }
        
        // Bind change event to generation mode dropdown
        $generationMode.on('change', handleGenerationModeChange);

        // v4.0.4 FIX: Also listen for programmatic mode changes via custom event
        // This ensures title field unlock/lock works when mode is changed programmatically
        $(document).on('taics_generation_mode_changed', function(e, mode) {
            // v4.0.4 KRITIČNO: Proveri mode ODMAH, zatim sa delay za sigurnost
            var currentMode = $generationMode.val();

            // Immediate check (mode je možda već ažuriran)
            if (isVideoContextMode(currentMode)) {
                activateVideoContextMode(currentMode);
            } else {
                deactivateVideoContextMode();
            }

            // Secondary check after small delay to ensure value is fully updated
            setTimeout(function() {
                var updatedMode = $generationMode.val();
                if (isVideoContextMode(updatedMode)) {
                    activateVideoContextMode(updatedMode);
                } else {
                    deactivateVideoContextMode();
                }
            }, 50);
        });
        
        // Listen for profile loaded event to re-initialize video context mode
        $(document).on('taics_profile_loaded taics_profile_changed', function(e, profileNumber) {

            // v4.0.4 FIX: Trebam izvršiti sa razlicitim delay vrijednostima za sigurnost
            // Prvo nakon 50ms
            setTimeout(function() {
                initializeVideoContextMode();
            }, 50);

            // Ponovi nakon 150ms (kada se generation-mode.js triggeruje event)
            setTimeout(function() {
                initializeVideoContextMode();
            }, 150);

            // Finalno nakon 250ms za sigurnost
            setTimeout(function() {
                initializeVideoContextMode();
            }, 250);
        });
        
        // Also listen for autosave events that might change generation mode
        $(document).on('taics_autosave_complete', function(e, data) {
            if (data && data.profile_data && data.profile_data.generation_mode) {
                var savedMode = data.profile_data.generation_mode;
                // Only re-initialize if mode actually changed
                if ($generationMode.val() !== savedMode) {
                    $generationMode.val(savedMode);
                }
                initializeVideoContextMode();
            }
        });
        
        // Initialize on page load
        initializeVideoContextMode();
        
        // Also handle on load after a small delay to ensure DOM is ready
        setTimeout(function() {
            initializeVideoContextMode();
        }, 200);
        
        /**
         * Expose function to get current video context mode
         */
        window.taicsGetVideoContextMode = function() {
            var currentMode = $generationMode.val();
            if (isVideoContextMode(currentMode)) {
                return currentMode;
            }
            return null;
        };
        
        /**
         * Expose function to check if video context mode is active
         */
        window.taicsIsVideoContextActive = function() {
            return isVideoContextMode($generationMode.val());
        };
        
    });

})(jQuery);
