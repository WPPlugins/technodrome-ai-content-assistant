/**
 * TAICS Save Button Handler - FIXED VERSION
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

(function($) {
    'use strict';

    const TAICS_Save_Button = {
        isProcessing: false,
        
        init: function() {
            this.bindEvents();
            console.log('TAICS Save Button initialized - no edit mode');
        },
        
        bindEvents: function() {
            $('#taics-save-edit-profile-btn').off('click.taics-save-edit');
            $('#taics-save-edit-profile-btn').on('click.taics-save-edit', this.handleClick.bind(this));
        },

        handleClick: function(e) {
            e.preventDefault();

            if (this.isProcessing) {
                console.log('TAICS: Save processing in progress, ignoring click');
                return;
            }
            
            this.isProcessing = true;
            console.log('TAICS: Save clicked');

            // CRITICAL FIX: Save video data explicitly if Video Manager exists
            if (window.taicsVideoManager && typeof window.taicsVideoManager.saveVideoData === 'function') {
                console.log('TAICS: Triggering explicit video data save');
                window.taicsVideoManager.saveVideoData();
            }

            this.saveProfile()
                .then((response) => {
                    console.log('TAICS: Save promise resolved:', response);
                    if (response && response.success) {
                        this.showNotification('Profile saved successfully', 'success');
                        if (window.TAICS_Profile_Buttons && typeof window.TAICS_Profile_Buttons.loadProfiles === 'function') {
                            window.TAICS_Profile_Buttons.loadProfiles();
                        }
                    } else {
                        const msg = response.data || 'Unknown error while saving profile';
                        this.showNotification(msg, 'error');
                    }
                })
                .catch((error) => {
                    console.error('TAICS: Save failed:', error);
                    this.showNotification('Error saving profile: ' + error, 'error');
                })
                .finally(() => {
                    this.isProcessing = false;
                });
        },

        saveProfile: function() {
            return new Promise((resolve, reject) => {
                const profileData = this.collectProfileData();
                const activeProfile = this.getActiveProfile();
                console.log('TAICS Save: Preparing to send profile data:', profileData, 'for profile:', activeProfile);
                
                if (!window.taicsData || !window.taicsData.ajax_url || !window.taicsData.nonce) {
                    console.error('TAICS: Missing AJAX config');
                    reject('Missing AJAX config');
                    return;
                }

                profileData['content_type'] = jQuery('#taics-content-type').val() || 'news';

                jQuery.ajax({
                    url: window.taicsData.ajax_url,
                    method: 'POST',
                    data: {
                        action: 'taics_save_profile',
                        nonce: window.taicsData.nonce,
                        profile_number: activeProfile,
                        profile_data: profileData
                    },
                    success: (response) => {
                        console.log('TAICS Save: AJAX response:', response);
                        if (response.success) {
                            console.log('TAICS: Profile saved, refreshing profiles cache');
                            if (window.TAICS_Profile_Buttons) {
                                window.TAICS_Profile_Buttons.loadProfiles();
                            }
                            resolve(response);
                        } else {
                            reject(response.data || 'Unknown error');
                        }
                    },
                    error: (xhr, status, error) => {
                        console.error('TAICS: Save profile AJAX error:', status, error);
                        reject(error);
                    }
                });
            });
        },
        
        collectProfileData: function() {
            const languageCode = this.getSelectedLanguage();

            return {
                topic: $('#taics-topic').val() || '',
                content_type: $('#taics-content-type').val() || 'news',
                content_length: $('#taics-content-length').val() || 'medium',
                category: $('#taics-category').val() || '1',
                language: languageCode,
                generation_mode: $('#taics-generation-mode').val() || 'ai_with_rules',
                default_tone: $('#taics-default-tone').val() || 'professional',
                ai_settings: {
                    ai_provider: $('#taics-ai-provider').val() || 'demo',
                    ai_model: $('#taics-ai-model').val() || '',
                    api_key: $('#taics-api-key').val() || ''
                },
                content_rules: {
                    structure_name: $('#taics-structure-name').val() || '',
                    headings: this.collectHeadings(),
                    guidelines: this.collectGuidelines(),
                    web_sources: this.collectWebSources()
                },
                layout_template: this.collectLayoutTemplateData(),
                extras: this.collectExtrasData()
            };
        },
        
        getSelectedLanguage: function() {
            if (window.TAICS_Language_Select && typeof window.TAICS_Language_Select.getSelectedLanguage === 'function') {
                return window.TAICS_Language_Select.getSelectedLanguage();
            }
            const langSelect = $('#taics-language');
            if (langSelect.length) {
                return langSelect.val() || langSelect.data('selected-code') || 'en-US';
            }
            const hiddenLangCode = $('#taics-language-code');
            if (hiddenLangCode.length) {
                return hiddenLangCode.val() || 'en-US';
            }
            return 'en-US';
        },
        
        collectHeadings: function() {
            // Use module getValue() if available
            if (window.TAICS_Headings_Editor && typeof window.TAICS_Headings_Editor.getValue === 'function') {
                return window.TAICS_Headings_Editor.getValue();
            }
            // Fallback to direct DOM access
            const headings = [];
            $('.taics-heading-input').each(function() {
                const value = $(this).val().trim();
                if (value) {
                    headings.push(value);
                }
            });
            return headings;
        },

        collectGuidelines: function() {
            // Use module getValue() if available
            if (window.TAICS_Guidelines_Editor && typeof window.TAICS_Guidelines_Editor.getValue === 'function') {
                return window.TAICS_Guidelines_Editor.getValue();
            }
            // Fallback to direct DOM access
            return $('#taics-writing-guidelines').val() || '';
        },

        collectWebSources: function() {
            // Use module getValue() if available
            if (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.getValue === 'function') {
                return window.TAICS_Websources_Input.getValue();
            }
            // Fallback to direct DOM access
            const sources = [];
            $('.taics-websource-input, .taics-web-source-input').each(function() {
                const value = $(this).val().trim();
                if (value) {
                    sources.push(value);
                }
            });
            return sources;
        },
        
        collectLayoutTemplateData: function() {
            // Get template ID from TAICS_Template_Selector module
            const templateId = window.TAICS_Template_Selector && typeof window.TAICS_Template_Selector.getValue === 'function'
                ? window.TAICS_Template_Selector.getValue()
                : ($('input[name="layout_template"]:checked').val() || '1');

            // Get Advanced Template canvas data if Template 6 is selected
            let advancedTemplateData = [];
            if (parseInt(templateId) === 6 && window.TAICS_Advanced_Template && typeof window.TAICS_Advanced_Template.getValue === 'function') {
                advancedTemplateData = window.TAICS_Advanced_Template.getValue();
                console.log('Advanced Template canvas data:', advancedTemplateData);
            }

            // IMPORTANT: Photos are NOT saved in profile - they are global and persist in user_meta
            // Photos and their links remain visible across all profiles until manually removed

            console.log('Layout template data collected (save-button):', {
                template_id: parseInt(templateId),
                advanced_template_canvas: advancedTemplateData
            });

            return {
                template_id: parseInt(templateId),
                photos: [], // Photos are dynamic content, not saved in profile
                advanced_template_canvas: advancedTemplateData // Canvas structure for Template 6
            };
        },
        
        collectExtrasData: function() {
            return {
                schedule_publishing: $('#taics-schedule-picker').val() || '',
                advanced_options: {
                    custom_template: $('#taics-custom-template').val() || '',
                    advanced_settings: $('#taics-advanced-settings').val() || ''
                },
                bulk_settings: {
                    bulk_count: $('#taics-bulk-count').val() || 1,
                    bulk_interval: $('#taics-bulk-interval').val() || 60
                }
            };
        },
        
        getActiveProfile: function() {
            const activeBtn = $('.taics-profile-btn-wide.active').first();
            if (activeBtn.length) {
                return parseInt(activeBtn.data('profile')) || 1;
            }
            const activeMediumBtn = $('.taics-profile-btn-medium.active').first();
            if (activeMediumBtn.length) {
                return parseInt(activeMediumBtn.data('profile')) || 1;
            }
            return 1;
        },

        showNotification: function(message, type) {
            console.log('TAICS: Attempting to show notification:', message, type);
            
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showNotification === 'function') {
                console.log('TAICS: Using TAICS_Notifications');
                window.TAICS_Notifications.showNotification(message, type);
            } else if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                console.log('TAICS: Using TAICS_Dashboard notifications');
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
                console.log('TAICS: No notification system found, using console');
                console.log(`${type.toUpperCase()}: ${message}`);
                
                // Fallback: show alert for critical messages
                if (type === 'success') {
                    alert('✅ ' + message);
                } else if (type === 'error') {
                    alert('❌ ' + message);
                }
            }
        },
        
        cleanup: function() {
            $('#taics-save-edit-profile-btn').off('click.taics-save-edit');
        }
    };

    $(document).ready(function() {
        TAICS_Save_Button.init();
        window.TAICS_Save_Button = TAICS_Save_Button;
    });

})(jQuery);