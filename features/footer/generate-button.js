/**
 * Generate Button Functionality - Enhanced with Progress Notifications
 * TAICS v2.0.0 - Step-by-step generation progress with error handling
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

            // --- START MODIFICATION: PROFILE-BASED GENERATION ---
            const activeProfileNumber = window.TAICS_Profile_Buttons ? window.TAICS_Profile_Buttons.activeProfile : null;
            const profileData = window.TAICS_Profile_Buttons ? window.TAICS_Profile_Buttons.profiles[activeProfileNumber] : {};
            const topic = $('#taics-topic').val() || ''; // Topic is always read from UI

            if (!topic.trim()) {
                this.showNotification('Please enter a content title (minimum 3 characters)', 'error');
                $('#taics-topic').focus();
                return;
            }

            if (!profileData || Object.keys(profileData).length === 0) {
                this.showNotification('Please load or create a profile before generating content', 'warning');
                return;
            }

            // Validate profile data before generation
            if (!this.validateProfileForGeneration(profileData)) {
                return; // Validation failed, notification already shown
            }

            const generationData = this.prepareGenerationData(profileData, topic);
            // --- END MODIFICATION ---

            // Show generating state and start progress
            this.setGeneratingState($button, true);
            this.startGenerationProgress();
            
            // Send AJAX request
            this.sendGenerateRequest(generationData, $button);
        },

        startGenerationProgress: function() {
            // Step 1: Generation started
            this.showNotification('Content generation started...', 'info', 3000);
            
            // Step 2: Connecting to AI provider (after 500ms)
            setTimeout(() => {
                this.showNotification('Connecting to AI provider...', 'info', 3000);
            }, 500);
            
            // Step 3: Processing request (after 1500ms)
            setTimeout(() => {
                this.showNotification('Processing your request...', 'info', 3000);
            }, 1500);
        },

        // --- START MODIFICATION: NEW HELPER FUNCTIONS ---
        validateProfileForGeneration: function(profileData) {
            const missingFields = [];

            // Basic checks for essential fields
            if (!profileData.ai_settings || !profileData.ai_settings.ai_provider) {
                missingFields.push('AI Provider');
            }
            if (!profileData.ai_settings || !profileData.ai_settings.ai_model) {
                missingFields.push('AI Model');
            }
            if (!profileData.language) {
                missingFields.push('Language');
            }
            if (!profileData.content_type) {
                missingFields.push('Content Type');
            }
            if (!profileData.content_length) {
                missingFields.push('Content Length');
            }

            if (missingFields.length > 0) {
                this.showNotification(`Profile incomplete: ${missingFields.join(', ')}`, 'error');
                return false;
            }
            return true;
        },

        prepareGenerationData: function(profileData, topic) {
            const aiSettings = profileData.ai_settings || {};
            const contentRules = profileData.content_rules || {};
            const layoutTemplate = profileData.layout_template || {};
            const extras = profileData.extras || {};

            // Fallback for AI provider/model if not set in profile (e.g., for demo mode)
            let finalAiProvider = aiSettings.ai_provider || 'google';
            let finalAiModel = aiSettings.ai_model || 'gemini-1.5-flash';
            let finalApiKey = aiSettings.api_key || '';

            // If selected provider is 'demo', ensure model is also a demo model
            if (finalAiProvider === 'demo') {
                finalAiModel = 'enhanced-demo-v2';
                finalApiKey = ''; // Demo mode doesn't need an API key
            }

            return {
                topic: topic, // From UI
                // All other settings from the active profile
                content_type: profileData.content_type || 'article',
                content_length: profileData.content_length || 'medium',
                language: profileData.language || 'en-US',
                default_tone: profileData.default_tone || 'professional',
                category: profileData.category || '',
                generation_mode: profileData.generation_mode || 'ai_only',

                // AI settings
                ai_provider: finalAiProvider,
                ai_model: finalAiModel,
                api_key: finalApiKey,

                // Content rules
                headings: contentRules.headings || '',
                guidelines: contentRules.guidelines || '',
                websources: contentRules.web_sources || [], // Ensure it's an array

                // Layout template
                template_id: layoutTemplate.template_id || '1',
                photos: layoutTemplate.photos || [], // Ensure it's an array

                // Footer settings (e.g., auto_publish)
                auto_publish: $('#taics-publish-toggle').hasClass('taics-toggle-on') ? '1' : '0',
                schedule_publishing: extras.schedule_publishing || '',
                bulk_settings: extras.bulk_settings || {}, // Pass bulk settings if available
            };
        },
        // --- END MODIFICATION: NEW HELPER FUNCTIONS ---

        sendGenerateRequest: function(generationData, $button) {
            const ajaxData = {
                action: 'taics_generate_content',
                nonce: taics_generate.nonce,
                content_data: generationData // Now sending profile-based data
            };

            console.log('TAICS Generate: Sending AJAX with data from profile:', generationData);

            $.ajax({
                url: taics_generate.ajax_url,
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
                
                this.refreshHistoryAndSwitch();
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

        refreshHistoryAndSwitch: function() {
            this.switchToHistoryTab();
            
            setTimeout(() => {
                this.refreshHistoryContent();
            }, 500);
        },

        switchToHistoryTab: function() {
            $('.taics-tab-button').removeClass('active');
            $('.taics-tab-panel').removeClass('active');
            
            $('.taics-tab-button[data-tab="tab-history"]').addClass('active');
            $('#tab-history').addClass('active');
            
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.switchTab === 'function') {
                window.TAICS_Dashboard.switchTab('tab-history');
            }
        },

        refreshHistoryContent: function() {
            $.ajax({
                url: taics_generate.ajax_url,
                type: 'POST',
                data: {
                    action: 'taics_refresh_history',
                    nonce: taics_generate.nonce
                },
                success: (response) => {
                    if (response.success && response.data.html) {
                        $('#tab-history .taics-history-list').html(response.data.html);
                    } else {
                        window.location.reload();
                    }
                },
                error: () => {
                    console.log('History refresh failed, reloading page...');
                    window.location.reload();
                }
            });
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