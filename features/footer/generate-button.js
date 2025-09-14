/**
 * Generate Button Functionality - Fixed with Auto History Refresh
 * TAICS v2.0.0 - Auto-refresh and switch to History tab after generation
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
                this.showNotification(taics_footer.messages.enter_topic, 'error'); // Use localized string
                $('#taics-topic').focus();
                return;
            }

            if (!profileData || Object.keys(profileData).length === 0) {
                this.showNotification(taics_footer.messages.load_create_profile, 'warning'); // Use localized string
                return;
            }

            // Validate profile data before generation
            if (!this.validateProfileForGeneration(profileData)) {
                return; // Validation failed, notification already shown
            }

            const generationData = this.prepareGenerationData(profileData, topic);
            // --- END MODIFICATION ---

            // Show generating state
            this.setGeneratingState($button, true);
            
            // Send AJAX request
            this.sendGenerateRequest(generationData, $button);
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
            // Add more essential fields as needed

            if (missingFields.length > 0) {
                this.showNotification(`${taics_footer.messages.profile_incomplete}: ${missingFields.join(', ')}.`, 'warning');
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

        // Removed the old collectFormData as it's replaced by profile-based approach
        collectFormData: function() {
            // This function is now deprecated and will not be used by handleGenerateClick
            // Keeping a minimal version for compatibility if other modules might call it,
            // but it should ideally be removed or refactored.
            console.warn('TAICS_Generate_Button.collectFormData is deprecated. Use profile-based data collection.');
            const selectedProvider = $('#taics-ai-provider').val() || 'google';
            const selectedModel = $('#taics-ai-model').val() || 'gemini-1.5-flash';
            return {
                topic: $('#taics-topic').val() || '',
                content_type: $('#taics-content-type').val() || 'article',
                content_length: $('#taics-content-length').val() || 'medium',
                language: $('#taics-language').val() || 'en-US',
                default_tone: $('#taics-default-tone').val() || 'professional',
                category: $('#taics-category-select').val() || '',
                generation_mode: $('#taics-generation-mode').val() || 'ai_only',
                ai_provider: selectedProvider,
                ai_model: selectedModel,
                api_key: $('#taics-api-key').val() || '',
                headings: $('#taics-headings-editor').val() || '',
                guidelines: $('#taics-guidelines-editor').val() || '',
                websources: $('#taics-websources-input').val() || '',
                template_id: $('#taics-template-selector').val() || '1',
                auto_publish: $('#taics-publish-toggle').hasClass('taics-toggle-on') ? '1' : '0'
            };
        },

        validateFormData: function(data) { // This function is also deprecated for profile-based generation
            console.warn('TAICS_Generate_Button.validateFormData is deprecated for profile-based generation.');
            if (!data.topic || data.topic.trim().length < 3) {
                this.showNotification('Please enter a content title (minimum 3 characters)', 'error');
                return false;
            }
            if (!data.ai_model || data.ai_model.trim().length === 0) {
                this.showNotification('Please select an AI model', 'error');
                return false;
            }
            return true;
        },

        sendGenerateRequest: function(generationData, $button) { // Renamed formData to generationData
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
                this.showNotification('Content generated successfully!', 'success');
                this.refreshHistoryAndSwitch();
            } else {
                const errorMessage = response.data || 'Failed to generate content. Please try again.';
                this.showNotification(errorMessage, 'error');
            }
        },

        handleGenerateError: function(xhr, status, error, $button) {
            console.error('TAICS Generate Error:', {
                status: status,
                error: error,
                response: xhr.responseText
            });
            
            let errorMessage = 'Error generating content. Please try again.';
            
            if (status === 'timeout') {
                errorMessage = 'Request timed out. The content may still be generating.';
            } else if (xhr.status === 500) {
                errorMessage = 'Server error occurred. Please check your settings and try again.';
            }
            
            this.showNotification(errorMessage, 'error');
        },

        setGeneratingState: function($button, isGenerating) {
            const $icon = $button.find('.taics-generate-icon');
            const $statusText = $button.find('#taics-generate-status');
            
            if (isGenerating) {
                $button.prop('disabled', true);
                $icon.text('🔄'); // Use Unicode spinner (or a suitable alternative)
                $icon.addClass('taics-spin'); // Add a CSS class for rotation animation
                $statusText.text(taics_footer.messages.generating); // Use localized string
                $button.addClass('taics-generating');
            } else {
                $button.prop('disabled', false);
                $icon.text('✨'); // Use Unicode magic icon
                $icon.removeClass('taics-spin');
                $statusText.text(taics_footer.messages.create_article); // Use localized string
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

        showNotification: function(message, type) {
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.show === 'function') {
                window.TAICS_Notifications.show(message, type);
            } else {
                alert(message);
            }
        }
    };

    $(document).ready(function() {
        TAICS_Generate_Button.init();
    });

    window.TAICS_Generate_Button = TAICS_Generate_Button;

})(jQuery);