/**
 * Video Slot Transformation Script - Joomla Style Implementation
 * 
 * Transforms video slots based on Generation Mode:
 * - Video URL Context Mode: Only Slot 1 active, Slot 2 locked with info
 * - Video Channel Context Mode: Only Slot 2 active, Slot 1 locked with info
 * - Other modes: Both slots work normally
 * 
 * Auto-initializes on page load and when profile changes
 *
 * @package TAICS_Content_Assistant
 * @version 4.0.0
 */

(function($) {
    'use strict';

    // Video context mode values
    var VIDEO_URL_CONTEXT_MODE = 'ai_with_video_url_context';
    var VIDEO_CHANNEL_CONTEXT_MODE = 'ai_with_video_channel_context';

    $(document).ready(function() {

        var $generationMode = $('#taics-generation-mode');
        
        // Video slot elements
        var $slot1 = $('.taics-video-slot-card[data-slot="1"]');
        var $slot2 = $('.taics-video-slot-card[data-slot="2"]');
        var $slot1Button = $('.taics-btn-video[data-slot="1"]');
        var $slot2Button = $('.taics-btn-video[data-slot="2"]');
        var $slot1UrlField = $('#video-url-1').closest('.taics-video-url-field');
        var $slot2UrlField = $('#video-url-2').closest('.taics-video-url-field');
        var $slot1TitleField = $('#video-title-1').closest('.taics-video-title-field');
        var $slot2TitleField = $('#video-title-2').closest('.taics-video-title-field');

        /**
         * Check if current mode is a video context mode
         */
        function isVideoContextMode(mode) {
            return mode === VIDEO_URL_CONTEXT_MODE || mode === VIDEO_CHANNEL_CONTEXT_MODE;
        }

        /**
         * Transform slots for Video URL Context mode (Slot 1 active, Slot 2 locked)
         */
        function transformForVideoUrlContext() {

            // Slot 1 - ACTIVE with new name
            $slot1.removeClass('disabled locked');
            $slot1.find('.taics-video-slot-header h4').html('🎬 GENERATE AI CONTENT FROM VIDEO URL');
            $slot1Button.prop('disabled', false).html('🎬 Add Video URL');
            $slot1UrlField.show();
            $slot1TitleField.show();

            // Remove any existing overlay from Slot 1
            $slot1.find('.taics-under-construction-overlay').remove();
            $slot1.removeClass('taics-under-construction');

            // Slot 2 - LOCKED with info (channel mode not available yet)
            $slot2.addClass('disabled locked');
            $slot2.find('.taics-video-slot-header h4').html('📺 GENERATE AI CONTENT FROM VIDEO CHANNEL');
            $slot2Button.prop('disabled', true).html('📺 Channel mode coming soon');
            $slot2UrlField.hide();
            $slot2TitleField.hide();

            // Add UNDER CONSTRUCTION overlay to Slot 2
            if (!$slot2.find('.taics-under-construction-overlay').length) {
                $slot2.append(
                    '<div class="taics-under-construction-overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(255, 255, 255, 0.85); display: flex; align-items: center; justify-content: center; z-index: 10; border-radius: 10px;">' +
                    '<div class="taics-uc-content" style="display: flex; flex-direction: column; align-items: center; gap: 8px; background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); padding: 20px 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(255, 152, 0, 0.4);">' +
                    '<span class="taics-uc-icon" style="font-size: 32px;">🚧</span>' +
                    '<span class="taics-uc-text" style="font-size: 14px; font-weight: 700; color: #212529; text-transform: uppercase; letter-spacing: 2px;">UNDER CONSTRUCTION</span>' +
                    '</div>' +
                    '</div>'
                );
                $slot2.addClass('taics-under-construction');
            }

            // Add visual indicator below Slot 2
            $slot2.find('.taics-locked-info').remove();
            $slot2.find('.taics-video-preview').after(
                '<div class="taics-locked-info" style="background: #fef3cd; color: #856404; padding: 8px 12px; border-radius: 4px; font-size: 12px; margin-top: 8px;">' +
                'ℹ️ Video Channel mode is <strong>under construction</strong>. Please use Video URL Context mode (Slot 1).' +
                '</div>'
            );

        }

        /**
         * Transform slots for Video Channel Context mode (Slot 2 active, Slot 1 locked)
         */
        function transformForVideoChannelContext() {

            // Slot 1 - LOCKED with info
            $slot1.addClass('disabled locked');
            $slot1.find('.taics-video-slot-header h4').html('🎬 GENERATE AI CONTENT FROM VIDEO URL');
            $slot1Button.prop('disabled', true).html('🔒 Locked');
            $slot1UrlField.hide();
            $slot1TitleField.hide();

            // Add visual indicator to Slot 1
            $slot1.find('.taics-locked-info').remove();
            $slot1.find('.taics-video-preview').after(
                '<div class="taics-locked-info" style="background: #fef3cd; color: #856404; padding: 8px 12px; border-radius: 4px; font-size: 12px; margin-top: 8px;">' +
                'ℹ️ In Video Channel Context mode, use <strong>Slot 2</strong> for channel URL. ' +
                'Slot 1 is for single video URL mode only.' +
                '</div>'
            );

            // Slot 2 - ACTIVE with new name
            $slot2.removeClass('disabled locked taics-under-construction');
            $slot2.find('.taics-under-construction-overlay').remove();
            $slot2.find('.taics-video-slot-header h4').html('📺 GENERATE AI CONTENT FROM VIDEO CHANNEL');
            $slot2Button.prop('disabled', false).html('📺 Add Channel URL');

            // Show URL field but relabel it as "Channel URL" (not "Video URL")
            $slot2UrlField.show();
            $slot2UrlField.find('label').text('Channel URL:');
            $slot2UrlField.find('input').attr('placeholder', 'https://www.youtube.com/@channelname  or  /channel/UC...');

            // Hide "Video Title" field - not needed for channel monitoring
            $slot2TitleField.hide();

            // Inject monitor controls panel (once)
            if (!$slot2.find('.taics-monitor-panel').length) {
                $slot2.append(
                    '<div class="taics-monitor-panel">' +

                        // --- Start controls ---
                        '<div id="taics-monitor-start-controls">' +
                            '<div class="taics-monitor-settings-row">' +
                                '<label class="taics-monitor-label">Check every</label>' +
                                '<select id="taics-monitor-frequency" class="taics-monitor-select">' +
                                    '<option value="taics_30min">30 minutes</option>' +
                                    '<option value="taics_1hour" selected>1 hour</option>' +
                                    '<option value="taics_12hours">12 hours</option>' +
                                    '<option value="daily">Once per day</option>' +
                                '</select>' +
                                '<label class="taics-monitor-label">Max posts/day</label>' +
                                '<select id="taics-monitor-max-posts" class="taics-monitor-select">' +
                                    '<option value="1">1 post</option>' +
                                    '<option value="5">5 posts</option>' +
                                    '<option value="10">10 posts</option>' +
                                    '<option value="0" selected>Unlimited</option>' +
                                '</select>' +
                            '</div>' +
                            '<button id="taics-monitor-start-btn" class="taics-monitor-btn-start">▶ Start Monitoring</button>' +
                        '</div>' +

                        // --- Active status panel (hidden until monitor starts) ---
                        '<div id="taics-monitor-status-panel" style="display:none">' +
                            '<div class="taics-monitor-status-badge">🟢 MONITORING ACTIVE</div>' +
                            '<div class="taics-monitor-status-grid">' +
                                '<div class="taics-monitor-stat"><span class="taics-monitor-stat-label">Last check</span><span id="taics-monitor-last-check" class="taics-monitor-stat-value">—</span></div>' +
                                '<div class="taics-monitor-stat"><span class="taics-monitor-stat-label">Latest video</span><span id="taics-monitor-last-video" class="taics-monitor-stat-value">—</span></div>' +
                                '<div class="taics-monitor-stat"><span class="taics-monitor-stat-label">Articles created</span><span id="taics-monitor-total" class="taics-monitor-stat-value">0</span></div>' +
                                '<div class="taics-monitor-stat"><span class="taics-monitor-stat-label">Last article</span><span id="taics-monitor-last-article" class="taics-monitor-stat-value">—</span></div>' +
                            '</div>' +
                        '</div>' +

                        // Stop button (always available when active)
                        '<button id="taics-monitor-stop-btn" class="taics-monitor-btn-stop" style="display:none">⏹ Stop Monitoring</button>' +

                    '</div>'
                );
            }

        }

        /**
         * Reset slots to normal mode (both active)
         */
        function resetSlotsToNormal() {

            // Remove any UNDER CONSTRUCTION overlays
            $slot1.find('.taics-under-construction-overlay').remove();
            $slot1.removeClass('taics-under-construction');
            $slot2.find('.taics-under-construction-overlay').remove();
            $slot2.removeClass('taics-under-construction');

            // Slot 1 - Normal
            $slot1.removeClass('disabled locked');
            $slot1.find('.taics-video-slot-header h4').text('Video Slot 1');
            $slot1Button.prop('disabled', false).text('🎬 Select Video URL');
            $slot1UrlField.hide();
            $slot1TitleField.hide();
            $slot1.find('.taics-locked-info').remove();

            // Slot 2 - Normal
            $slot2.removeClass('disabled locked taics-monitor-active-slot');
            $slot2.find('.taics-video-slot-header h4').text('Video Slot 2');
            $slot2Button.prop('disabled', false).text('🎬 Select Video URL');
            $slot2UrlField.hide();
            $slot2UrlField.find('label').text('Video URL:');
            $slot2UrlField.find('input').attr('placeholder', 'https://youtube.com/watch?v=...');
            $slot2TitleField.hide();
            $slot2.find('.taics-locked-info').remove();
            $slot2.find('.taics-monitor-panel').remove();

        }

        /**
         * Apply transformation based on current generation mode
         */
        function applyTransformation() {
            var currentMode = $generationMode.val();

            if (currentMode === VIDEO_URL_CONTEXT_MODE) {
                transformForVideoUrlContext();
            } else if (currentMode === VIDEO_CHANNEL_CONTEXT_MODE) {
                transformForVideoChannelContext();
            } else {
                resetSlotsToNormal();
            }

            // Update window function for inline script compatibility
            window.taicsIsVideoContextActive = function() {
                return isVideoContextMode(currentMode);
            };
        }

        /**
         * Initialize transformation on page load
         */
        function initializeTransformation() {
            applyTransformation();
        }

        // Bind change event to generation mode dropdown
        $generationMode.on('change', function() {
            applyTransformation();
        });

        // Listen for profile loaded/changed events
        $(document).on('taics_profile_loaded taics_profile_changed', function(e, profileNumber) {
            // Small delay to ensure generation mode is set from profile
            setTimeout(function() {
                applyTransformation();
            }, 100);
        });

        // Listen for video context mode changed events from video-context-mode.js
        $(document).on('taics:videoContextModeChanged taics_videoContextModeChanged', function(e, mode) {
            if (mode) {
                // Mode was set, apply transformation
                if (mode === VIDEO_URL_CONTEXT_MODE) {
                    transformForVideoUrlContext();
                } else if (mode === VIDEO_CHANNEL_CONTEXT_MODE) {
                    transformForVideoChannelContext();
                }
            } else {
                // Mode was cleared
                resetSlotsToNormal();
            }
        });

        // Initial transformation
        initializeTransformation();

        // Additional attempts to ensure transformation applies
        setTimeout(function() {
            initializeTransformation();
        }, 500);

        setTimeout(function() {
            initializeTransformation();
        }, 1500);

        setTimeout(function() {
            initializeTransformation();
        }, 3000);

        // Handle window load event
        $(window).on('load', function() {
            applyTransformation();
        });

        // Expose function to manually trigger transformation
        window.taicsApplyVideoSlotTransformation = function() {
            applyTransformation();
        };

    });

})(jQuery);
