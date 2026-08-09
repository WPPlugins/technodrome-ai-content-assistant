/**
 * Generate Button Functionality - Fixed photos and videos integration
 * TAICS v2.0.0 - Photos and videos working correctly
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

(function($) {
    'use strict';

    const TAICS_Generate_Button = {
        
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            $(document).on('click', '#taics-generate-content-btn', this.handleGenerateClick.bind(this));
        },

        handleGenerateClick: function(e) {
            e.preventDefault();
            
            const $button = $(e.currentTarget);
            
            if ($button.prop('disabled')) {
                return;
            }

            const activeProfileId = window.TAICS_Profile_Buttons ? window.TAICS_Profile_Buttons.activeProfile : null;
            const topic = $('#taics-topic').val().trim();
            const publish = $('#taics-publish-toggle').hasClass('taics-toggle-on');
            const generateAIImage = $('#taics-ai-image-toggle').hasClass('taics-toggle-on') ? '1' : '0'; // AI Image Generation flag (v3.3.0)
            const generationMode = $('#taics-generation-mode').val();
            
            // v4.0.0: Check if we're in video context mode (URL or Channel)
            const isVideoContextMode = (generationMode === 'ai_with_video_url_context' || generationMode === 'ai_with_video_channel_context');
            
            // v4.0.0: Skip topic validation for video context mode
            if (!isVideoContextMode && topic.length < 3) {
                this.showNotification('Please enter a content title (minimum 3 characters).', 'error');
                $('#taics-topic').focus();
                return;
            }

            // v4.0.7: Validate video slot is populated for video context modes
            // v4.1.2 FIX: Use correct field ID (#video-url-N, not #taics-video-url-N)
            if (isVideoContextMode) {
                const requiredSlot = (generationMode === 'ai_with_video_channel_context') ? 2 : 1;
                const slotUrl = $(`#video-url-${requiredSlot}`).val() || '';
                if (slotUrl.trim().length < 5) {
                    const slotName = requiredSlot === 2 ? 'Channel URL in Slot 2' : 'Video URL in Slot 1';
                    this.showNotification(`Please add a ${slotName} in Layout Templates tab.`, 'error');
                    return;
                }
            }

            let photos = [];
            if (window.TAICS_Photo_Positions && typeof window.TAICS_Photo_Positions.getValue === 'function') {
                photos = window.TAICS_Photo_Positions.getValue();
            }

            // AUTOSAVE REVOLUCIJA: Collect videos from profile
            let videos = [];
            if (window.TaicsVideoManager && typeof window.TaicsVideoManager.getValue === 'function') {
                videos = window.TaicsVideoManager.getValue();
            }

            const webSources = (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.getValue === 'function')
                                ? window.TAICS_Websources_Input.getValue()
                                : [];

            // Collect current layout template data (ID and canvas)
            let layoutTemplate = {};
            if (window.TAICS_Profile_Buttons && typeof window.TAICS_Profile_Buttons.collectLayoutTemplateDataWithCanvas === 'function') {
                layoutTemplate = window.TAICS_Profile_Buttons.collectLayoutTemplateDataWithCanvas();
            } else {
                // Fallback if Profile Buttons not available
                const templateId = $('input[name="layout_template"]:checked').val() || '1';
                layoutTemplate = { template_id: parseInt(templateId) };
            }

            // AUTOSAVE REVOLUCIJA: Add videos to layout template
            if (videos && videos.length > 0) {
                layoutTemplate.videos = videos;
            }

            if (!activeProfileId) {
                this.showNotification('No active profile selected. Please select or create a profile.', 'warning');
                return;
            }

            // v4.0.0: Get video context mode from video slot transformation
            let videoContextMode = 'video_url';
            const $videoSection = $('.taics-video-section');
            if ($videoSection.length > 0 && $videoSection.data('video_context_mode')) {
                videoContextMode = $videoSection.data('video_context_mode');
            }

            const generationData = {
                topic: topic,
                active_profile_id: activeProfileId,
                publish: publish,
                generate_ai_image: generateAIImage, // AI Image Generation flag (v3.3.0)
                // v5.0.0: send the current image model/resolution/quality/style/description
                // so a dropdown change applies to THIS article even before autosave
                // has written it into the profile
                ai_image_options: (window.TAICS_AI_Image_Toggle && typeof window.TAICS_AI_Image_Toggle.getOptions === 'function')
                    ? JSON.stringify(window.TAICS_AI_Image_Toggle.getOptions())
                    : '',
                generation_mode: generationMode,
                video_context_mode: videoContextMode, // v4.0.0: Video URL or Channel context
                photos: photos, // Add collected photos
                web_sources: webSources, // Add collected web sources
                layout_template: layoutTemplate // Add collected layout settings
            };
            
            this.setGeneratingState($button, true);
            this.startGenerationProgress();
            this.sendGenerateRequest(generationData, $button);
        },

        startGenerationProgress: function() {
            // Step 1: Generation started
            this.showNotification('Content generation started...', 'info', 3000);

            // Step 2: Loading profile settings (after 300ms)
            setTimeout(() => {
                this.showNotification('Loading profile settings...', 'info', 3000);
            }, 300);

            // Step 3: Connecting to AI provider (after 800ms)
            setTimeout(() => {
                this.showNotification('Connecting to AI provider...', 'info', 3000);
            }, 800);

            // Step 4: Building content prompt (after 1500ms)
            setTimeout(() => {
                this.showNotification('Building content prompt...', 'info', 3000);
            }, 1500);

            // Step 5: Generating AI content (after 2500ms)
            setTimeout(() => {
                this.showNotification('Generating AI content (this may take 30-90 seconds)...', 'info', 4000);
            }, 2500);

            // Step 6: Processing layout template (after 8000ms - estimated mid-generation)
            setTimeout(() => {
                this.showNotification('Processing layout template and images...', 'info', 3000);
            }, 8000);

            // Step 7: Finalizing article (after 15000ms - near completion)
            setTimeout(() => {
                this.showNotification('Finalizing article and saving...', 'info', 3000);
            }, 15000);
        },

        sendGenerateRequest: function(generationData, $button) {
            const ajaxData = {
                action: 'taics_generate_content',
                nonce: window.taicsData.nonce,
                topic: generationData.topic,
                active_profile_id: generationData.active_profile_id,
                publish: generationData.publish,
                generate_ai_image: generationData.generate_ai_image, // AI Image Generation flag (v3.3.0)
                ai_image_options: generationData.ai_image_options, // v5.0.0: per-article image settings
                generation_mode: generationData.generation_mode, // v4.0.0: Include generation mode
                video_context_mode: generationData.video_context_mode, // v4.0.0: Video URL or Channel context
                photos: generationData.photos, // Pass photos to backend
                web_sources: generationData.web_sources, // Pass web sources to backend
                layout_template: generationData.layout_template // Pass layout template to backend
            };


            $.ajax({
                url: window.taicsData.ajax_url,
                type: 'POST',
                data: ajaxData,
                timeout: 120000, // 2 minutes timeout
                success: (response) => this.handleGenerateSuccess(response, $button),
                error: (xhr, status, error) => this.handleGenerateError(xhr, status, error, $button),
                complete: () => this.setGeneratingState($button, false)
            });
        },

        handleGenerateSuccess: function(response, $button) {
            if (response.success) {
                // Step 4: Success notification
                const articleTitle = response.data?.title || 'Article';
                const truncatedTitle = articleTitle.length > 40 ? articleTitle.substring(0, 37) + '...' : articleTitle;
                this.showNotification(`Article "${truncatedTitle}" generated successfully!`, 'success', 5000);

                // Show AI image generation status if applicable
                // v3.5.0 FIXED: Better error message detection for image generation
                if (response.data?.ai_image_message) {
                    let imageType = 'info'; // Default
                    const msg = response.data.ai_image_message.toLowerCase();

                    // Determine notification type based on message content
                    if (response.data.ai_image_generated) {
                        imageType = 'success'; // Successfully generated and saved
                    } else if (msg.includes('failed') || msg.includes('error')) {
                        imageType = 'error'; // Generation failed
                    } else if (msg.includes('does not support') || msg.includes('skipping')) {
                        imageType = 'warning'; // Provider doesn't support, but not critical
                    }

                    this.showNotification(response.data.ai_image_message, imageType, 5000);
                }

                // Emit event to notify history tab to refresh
                $(document).trigger('taics_content_generated');

                // Switch to history tab
                if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.switchTab === 'function') {
                    window.TAICS_Dashboard.switchTab('tab-history');
                }
            } else {
                // Step 4: Error notification with specific reason
                const errorMessage = response.data || 'Failed to generate content. Please try again.';
                this.showNotification(`Generation failed: ${errorMessage}`, 'error', 6000);
            }
        },

        handleGenerateError: function(xhr, status, error, $button) {
            console.error('TAICS Generate Error:', {
                status: status,
                error: error,
                response: xhr.responseText
            });
            
            let errorMessage = 'Generation failed: ';
            let specificReason = 'Unknown error occurred';
            
            if (status === 'timeout') {
                specificReason = 'Request timed out - try again';
            } else if (xhr.status === 500) {
                specificReason = 'Server error - check your settings';
            } else if (xhr.status === 403) {
                specificReason = 'Permission denied - check API key';
            } else if (xhr.status === 400) {
                specificReason = 'Invalid request data';
            } else if (xhr.status === 429) {
                specificReason = 'Rate limit exceeded - wait a moment';
            } else if (!navigator.onLine) {
                specificReason = 'No internet connection';
            }
            
            this.showNotification(errorMessage + specificReason, 'error', 6000);
        },

        setGeneratingState: function($button, isGenerating) {
            const $icon = $button.find('.taics-generate-icon');
            const $statusText = $button.find('#taics-generate-status');
            
            if (isGenerating) {
                $button.prop('disabled', true);
                $icon.text('🔄'); // Use Unicode spinner
                $icon.addClass('taics-spin'); // Add a CSS class for rotation animation
                $statusText.text('Generating...');
                $button.addClass('taics-generating');
            } else {
                $button.prop('disabled', false);
                $icon.text('✨'); // Use Unicode magic icon
                $icon.removeClass('taics-spin');
                $statusText.text('Create Article');
                $button.removeClass('taics-generating');
            }
        },

        showNotification: function(message, type, duration = 4000) {
            // Use the correct method name from the enhanced notifications system
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showNotification === 'function') {
                window.TAICS_Notifications.showNotification(message, type, duration);
            } else if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type, duration);
            } else {
                // Fallback: create simple toast notification
                this.createFallbackNotification(message, type, duration);
            }
        },

        createFallbackNotification: function(message, type, duration) {
            // Create container if it doesn't exist
            let container = $('#taics-toast-container');
            if (container.length === 0) {
                container = $('<div id="taics-toast-container"></div>').appendTo('body');
            }

            // Create toast
            const toast = $(`<div class="taics-toast taics-toast-${type}">${message}</div>`);
            container.append(toast);

            // Show toast
            setTimeout(() => {
                toast.addClass('taics-toast-show');
            }, 50);

            // Hide toast after duration
            setTimeout(() => {
                toast.removeClass('taics-toast-show');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, duration);
        }
    };

    $(document).ready(function() {
        TAICS_Generate_Button.init();
    });

    window.TAICS_Generate_Button = TAICS_Generate_Button;

})(jQuery);