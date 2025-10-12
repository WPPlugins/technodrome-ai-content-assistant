(function($) {
    'use strict';

    const TAICS_Profile_Buttons = {
        activeProfile: 1,
        profiles: {},
        isInitialized: false,
        currentProvider: 'google',
        apiKeys: {},
        isInitializing: false,
        
        init: function() {
            if (this.isInitialized) {
                return;
            }
            this.isInitialized = true;
            this.bindEvents();
            this.loadSavedSettings();
            this.loadProfiles();
            this.setDefaultActiveProfile();
            console.log('TAICS Profile Buttons initialized successfully');
        },
        
        bindEvents: function() {
            $('.taics-profile-btn-wide').off('click.taics-profile');
            $('.taics-profile-btn-wide').on('click.taics-profile', this.handleProfileClick.bind(this));
            
            $('#taics-save-profile-btn').off('click.taics-save-profile');
            $('#taics-save-profile-btn').on('click.taics-save-profile', this.handleSaveProfileClick.bind(this));
        },
        
        setDefaultActiveProfile: function() {
            const activeBtn = $('.taics-profile-btn-wide.active');
            if (activeBtn.length === 0) {
                $('.taics-profile-btn-wide').first().addClass('active');
            }
            const profileNum = $('.taics-profile-btn-wide.active').data('profile') || 1;
            this.activeProfile = profileNum;
            this.updateProfileStatus();
        },
        
        loadSavedSettings: function() {
            // Delegirano na TAICS_AI_Provider_Select
        },

        updateModelOptions: function(model) {
            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.updateModelOptions === 'function') {
                window.TAICS_AI_Provider_Select.updateModelOptions(model);
            } else {
                const firstModel = $('#taics-ai-model option').first().val() || '';
                $('#taics-ai-model').val(firstModel);
            }
        },

        updateProviderDisplay: function() {
            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.updateProviderDisplay === 'function') {
                window.TAICS_AI_Provider_Select.updateProviderDisplay();
            } else {
                const provider = this.currentProvider;
                if (provider === 'google') {
                $('#taics-api-key-container').show();
                } else if (provider === 'demo') {
                    $('#taics-api-key-container').hide();
                } else {
                    $('#taics-api-key-container').show();
                }
            }
        },
        
        getNonce: function() {
            return (window.taicsData && window.taicsData.nonce) ? window.taicsData.nonce : '';
        },
        
        getAjaxUrl: function() {
            return (window.taicsData && window.taicsData.ajax_url) ? window.taicsData.ajax_url : ajaxurl || '/wp-admin/admin-ajax.php';
        },
        
        loadProfiles: function() {
            const nonce = this.getNonce();
            $.ajax({
                url: this.getAjaxUrl(),
                method: 'POST',
                data: {
                    action: 'taics_load_profiles',
                    nonce: nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.profiles = response.data || {};
                        this.updateProfileButtonsStatus();
                        this.loadCompleteProfileData(this.activeProfile);
                        
                        // Show notification about profiles loaded
                        this.showNotification(
                            `Profiles loaded - ${Object.keys(this.profiles).length} saved profiles found`,
                            'info'
                        );
                    } else {
                        console.error('Failed to load profiles:', response.data);
                        this.showNotification('Failed to load profiles', 'error');
                    }
                },
                error: (xhr, status, error) => {
                    console.error('Failed to load profiles:', error);
                    this.showNotification('Error loading profiles from database', 'error');
                }
            });
        },
        
        handleProfilesLoaded: function(response) {
            if (response.success) {
                this.profiles = response.data || {};
                this.updateProfileButtonsStatus();
                this.loadCompleteProfileData(this.activeProfile);
            }
        },
        
        handleLoadError: function(xhr, status, error) {
            console.error('Failed to load profiles:', error);
        },
        
        updateProfileButtonsStatus: function() {
            $('.taics-profile-btn-wide').each((index, button) => {
                const $button = $(button);
                const profileNumber = $button.data('profile');
                const hasProfileData = this.profiles[profileNumber] && 
                    Object.keys(this.profiles[profileNumber]).length > 0;
                $button.toggleClass('taics-profile-has-data', hasProfileData);
            });
        },
        
        handleProfileClick: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            const profileNumber = parseInt($button.data('profile'));
            if (profileNumber === this.activeProfile) {
                return;
            }
            this.switchProfile(profileNumber);
            $(document).trigger('taics_profile_loaded', [profileNumber]);
        },
        
        switchProfile: function(profileNumber) {
            console.log('🔄 SWITCHING to profile:', profileNumber);
            $('.taics-profile-btn-wide').removeClass('active');
            $(`.taics-profile-btn-wide[data-profile="${profileNumber}"]`).addClass('active');
            this.activeProfile = profileNumber;

            const profileData = this.profiles[profileNumber];
            console.log('🔄 Profile data:', profileData);

            if (profileData && Object.keys(profileData).length > 0) {
                console.log('🔄 Loading profile data from object...');
                this.loadCompleteProfileDataFromObject(profileData);
                
                // Show detailed profile loaded notification
                this.showProfileLoadedNotification(profileNumber, profileData);
            } else {
                this.loadCompleteProfileData(profileNumber);
                
                // Show empty profile notification
                this.showNotification(
                    `Profile ${profileNumber} loaded (empty profile)`,
                    'info'
                );
            }

            this.updateProfileStatus();
            $(document).trigger('taics_profile_changed', [profileNumber]);
        },

        showProfileLoadedNotification: function(profileNumber, profileData) {
            // Get key information for notification
            const aiProvider = profileData.ai_settings?.ai_provider || 'not set';
            const contentLength = profileData.content_length || 'medium';
            const language = profileData.language || 'en-US';
            const templateId = profileData.layout_template?.template_id || '1';
            
            // Show main notification
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showProfileLoaded === 'function') {
                window.TAICS_Notifications.showProfileLoaded(profileNumber);
            }
            
            // Show detailed settings in a batch notification (slight delay for better UX)
            setTimeout(() => {
                const details = [
                    `AI: ${aiProvider}`,
                    `Length: ${contentLength}`,
                    `Language: ${language}`,
                    `Template: ${templateId}`
                ];
                
                if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showBatchNotification === 'function') {
                    window.TAICS_Notifications.showBatchNotification(details, 'info', 4000);
                }
            }, 1000);
        },

        loadCompleteProfileDataFromObject: function(profileData) {
            this.loadGenerateTabData(profileData);
            this.loadContentRulesData(profileData.content_rules || {});
            this.loadLayoutTemplateData(profileData.layout_template || {});
            this.loadExtrasData(profileData.extras || {});

            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.syncWithProfileData === 'function') {
                window.TAICS_AI_Provider_Select.syncWithProfileData(profileData);
            }
        },
        
        loadCompleteProfileData: function(profileNumber) {
            const profileData = this.profiles[profileNumber] || {};
            if (Object.keys(profileData).length === 0) {
                this.resetAllFields();
                return;
            }
            this.loadGenerateTabData(profileData);
            this.loadContentRulesData(profileData.content_rules || {});
            this.loadLayoutTemplateData(profileData.layout_template || {});
            this.loadExtrasData(profileData.extras || {});

            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.syncWithProfileData === 'function') {
                window.TAICS_AI_Provider_Select.syncWithProfileData(profileData);
            }
        },
        
        loadGenerateTabData: function(profileData) {
            const aiSettings = profileData.ai_settings || {};

            let savedProvider = aiSettings.ai_provider || 'google';
            let savedModel = aiSettings.ai_model || '';
            let savedApiKey = aiSettings.api_key || '';

            $('#taics-topic').val(profileData.topic || '');

            var loadedLanguage = profileData.language || 'en-US';
            $('#taics-language').data('selected-code', loadedLanguage);
            if (window.TAICS_Language_Select && typeof window.TAICS_Language_Select.setValue === 'function') {
                window.TAICS_Language_Select.setValue(loadedLanguage);
            } else {
                $('#taics-language').val(loadedLanguage);
            }

            $('#taics-content-type').val(profileData.content_type || 'news');
            $('#taics-content-length').val(profileData.content_length || 'medium');
            $('#taics-category').val(profileData.category || '1');
            $('#taics-generation-mode').val(profileData.generation_mode || 'ai_with_rules');

            if (window.TAICS_Default_Tone && typeof window.TAICS_Default_Tone.setValue === 'function') {
                window.TAICS_Default_Tone.setValue(profileData.default_tone || 'article-specific');
            }

            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.updateProviderAndModel === 'function') {
                window.TAICS_AI_Provider_Select.updateProviderAndModel(savedProvider, savedModel, savedApiKey);
            } else {
                $('#taics-ai-provider').val(savedProvider).trigger('change');
                $('#taics-ai-model').val(savedModel).trigger('change');
                $('#taics-api-key').val(savedApiKey);
            }
        },
        
        loadContentRulesData: function(contentRules) {
            // Load Structure Name
            $('#taics-structure-name').val(contentRules.structure_name || '');

            if (window.TAICS_Headings_Editor && typeof window.TAICS_Headings_Editor.setValue === 'function') {
                window.TAICS_Headings_Editor.setValue(contentRules.headings || '');
            } else {
                $('#taics-headings-editor').val(contentRules.headings || '');
            }

            if (window.TAICS_Guidelines_Editor && typeof window.TAICS_Guidelines_Editor.setValue === 'function') {
                window.TAICS_Guidelines_Editor.setValue(contentRules.guidelines || '');
            } else {
                $('#taics-guidelines-editor').val(contentRules.guidelines || '');
            }

            if (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.setValue === 'function') {
                window.TAICS_Websources_Input.setValue(contentRules.web_sources || []);
            } else if (contentRules.web_sources && Array.isArray(contentRules.web_sources)) {
                $('.taics-websource-input, .taics-web-source-input').each((index, input) => {
                    $(input).val(contentRules.web_sources[index] || '');
                });
            }
        },

                loadLayoutTemplateData: function(layoutTemplate) {
            console.log('🎨 loadLayoutTemplateData called with:', layoutTemplate);
            const templateId = layoutTemplate.template_id || '1';

            // Pozovi modul da setuje template
            if (window.TAICS_Template_Selector && typeof window.TAICS_Template_Selector.setValue === 'function') {
                window.TAICS_Template_Selector.setValue(templateId);
            } else {
                // Fallback
                $(`input[name="layout_template"][value="${templateId}"]`).prop('checked', true);
                $(document).trigger('taics_template_changed', [templateId]);
            }

            // CRITICAL FIX (v3.1.1): Always set canvasData in TAICS_Advanced_Template object
            // This ensures canvas data is available when Layout Tab is opened later
            if (layoutTemplate.advanced_template_canvas && layoutTemplate.advanced_template_canvas.length > 0) {
                console.log('📦 Setting canvas data in TAICS_Advanced_Template object:', layoutTemplate.advanced_template_canvas);

                // Create placeholder object if it doesn't exist yet
                if (!window.TAICS_Advanced_Template) {
                    console.log('⚠️ TAICS_Advanced_Template not loaded yet - creating placeholder');
                    window.TAICS_Advanced_Template = { canvasData: null };
                }

                // Set canvasData directly in the object, even if init() hasn't been called yet
                window.TAICS_Advanced_Template.canvasData = layoutTemplate.advanced_template_canvas;
                console.log('✅ canvasData set successfully in object');

                // If Template 6 is CURRENTLY selected, also trigger setValue() to render elements
                if (parseInt(templateId) === 6) {
                    console.log('🎨 Template 6 is active, rendering canvas immediately');

                    // Wait for Advanced Template to initialize before loading canvas data
                    const loadCanvasData = () => {
                        if (window.TAICS_Advanced_Template && typeof window.TAICS_Advanced_Template.setValue === 'function') {
                            window.TAICS_Advanced_Template.setValue(layoutTemplate.advanced_template_canvas);
                            console.log('✅ Canvas rendered successfully');
                        } else {
                            console.log('⏳ Advanced Template not ready yet, waiting...');
                            setTimeout(loadCanvasData, 100);
                        }
                    };

                    // Small delay to allow Template 6 to become visible and initialize
                    setTimeout(loadCanvasData, 150);
                }
            }

            // Photos se NE diraju - ostaju u user_meta
            // Korisnik ih vidi uvek, nezavisno od profila
            console.log('🎨 Photos NOT loaded from profile (they stay in user_meta)');
        },

        loadExtrasData: function(extras) {
            if (extras.schedule_publishing) {
                $('#taics-schedule-picker').val(extras.schedule_publishing);
            }
            if (extras.advanced_options) {
                $('#taics-custom-template').val(extras.advanced_options.custom_template || '');
                $('#taics-advanced-settings').val(extras.advanced_options.advanced_settings || '');
            }
            if (extras.bulk_settings) {
                $('#taics-bulk-count').val(extras.bulk_settings.bulk_count || 1);
                $('#taics-bulk-interval').val(extras.bulk_settings.bulk_interval || 60);
            }
        },
        
        resetAllFields: function() {
            const lastProvider = localStorage.getItem('taics_provider') || 'google';
            const lastModel = localStorage.getItem('taics_model') || '';
            const lastApiKey = localStorage.getItem('taics_api_key') || '';

            $('#taics-topic').val('');
            $('#taics-structure-name').val('');

            if (window.TAICS_Language_Select && typeof window.TAICS_Language_Select.setValue === 'function') {
                window.TAICS_Language_Select.setValue('en-US');
            } else {
                $('#taics-language').val('en-US').data('selected-code', 'en-US');
            }

            if (window.TAICS_Content_Type && typeof window.TAICS_Content_Type.setValue === 'function') {
                window.TAICS_Content_Type.setValue('news');
            } else {
                $('#taics-content-type').val('news');
            }

            if (window.TAICS_Content_Length && typeof window.TAICS_Content_Length.setValue === 'function') {
                window.TAICS_Content_Length.setValue('medium');
            } else {
                $('#taics-content-length').val('medium');
            }

            if (window.TAICS_Category_Article && typeof window.TAICS_Category_Article.setValue === 'function') {
                window.TAICS_Category_Article.setValue('1');
            } else {
                $('#taics-category').val('1');
            }

            $('#taics-generation-mode').val('ai_with_rules');

            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.updateProviderAndModel === 'function') {
                window.TAICS_AI_Provider_Select.updateProviderAndModel(lastProvider, lastModel, lastApiKey);
            } else {
                $('#taics-ai-provider').val(lastProvider);
                $('#taics-ai-model').val(lastModel);
                $('#taics-api-key').val(lastApiKey);
            }

            if (window.TAICS_Headings_Editor && typeof window.TAICS_Headings_Editor.setValue === 'function') {
                window.TAICS_Headings_Editor.setValue('');
            } else {
                $('#taics-headings-editor').val('');
            }

            if (window.TAICS_Guidelines_Editor && typeof window.TAICS_Guidelines_Editor.setValue === 'function') {
                window.TAICS_Guidelines_Editor.setValue('');
            } else {
                $('#taics-guidelines-editor').val('');
            }

            if (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.setValue === 'function') {
                window.TAICS_Websources_Input.setValue([]);
            } else {
                $('.taics-websource-input, .taics-web-source-input').val('');
            }

            if (window.TAICS_Template_Selector && typeof window.TAICS_Template_Selector.setValue === 'function') {
                window.TAICS_Template_Selector.setValue('1');
            } else {
                $('.taics-template-selector, input[name="taics-template"').prop('checked', false);
                $('.taics-template-selector, input[name="taics-template"]').first().prop('checked', true);
            }

            // IMPORTANT: Do NOT reset photos - they are global and persist across profiles
            // Photos and their links should remain until manually removed

            $('#taics-schedule-picker').val('');
            $('#taics-custom-template').val('');
            $('#taics-advanced-settings').val('');
            $('#taics-bulk-count').val('1');
            $('#taics-bulk-interval').val('60');

            console.log('TAICS: Reset fields - Provider set to:', lastProvider);
        },

        handleSaveProfileClick: function() {
            const profileNumber = this.activeProfile;
            const languageCode = (window.TAICS_Language_Select && typeof window.TAICS_Language_Select.getValue === 'function') ?
                                  window.TAICS_Language_Select.getValue() : $('#taics-language').val() || 'en-US';

            // Popravljena logika za dobijanje AI provajdera i modela da ne vraca "demo" ako ne treba
            let currentAiProvider = (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.getCurrentProvider === 'function') ?
                                     window.TAICS_AI_Provider_Select.getCurrentProvider() : $('#taics-ai-provider').val();
            let currentAiModel = (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.getCurrentModel === 'function') ?
                                  window.TAICS_AI_Provider_Select.getCurrentModel() : $('#taics-ai-model').val();
            let currentApiKey = (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.getApiKey === 'function') ?
                                 window.TAICS_AI_Provider_Select.getApiKey() : $('#taics-api-key').val();

            // Spreciti resetovanje AI provajdera/modela na demo ako nisu jasno navedeni u UI
            if (currentAiProvider === 'demo' && currentAiModel !== 'enhanced-demo-v2') {
                currentAiModel = $('#taics-ai-model').val(); // Ostaviti trenutno izabrani model
            }

                        const profileData = {
                topic: '', // Topic is dynamic and should not be saved in the profile
                language: languageCode,
                content_type: (window.TAICS_Content_Type && typeof window.TAICS_Content_Type.getValue === 'function') ?
                              window.TAICS_Content_Type.getValue() : $('#taics-content-type').val() || 'news',
                content_length: (window.TAICS_Content_Length && typeof window.TAICS_Content_Length.getValue === 'function') ?
                                window.TAICS_Content_Length.getValue() : $('#taics-content-length').val() || 'medium',
                category: (window.TAICS_Category_Article && typeof window.TAICS_Category_Article.getValue === 'function') ?
                          window.TAICS_Category_Article.getValue() : $('#taics-category').val() || '1',
                generation_mode: $('#taics-generation-mode').val(),
                ai_settings: {
                    ai_provider: currentAiProvider,
                    ai_model: currentAiModel,
                    api_key: currentApiKey
                },
                default_tone: (window.TAICS_Default_Tone && typeof window.TAICS_Default_Tone.getValue === 'function') ? 
                              window.TAICS_Default_Tone.getValue() : 'article-specific',
                content_rules: {
                    headings: (window.TAICS_Headings_Editor && typeof window.TAICS_Headings_Editor.getValue === 'function') ?
                              window.TAICS_Headings_Editor.getValue() : $('#taics-headings-editor').val() || '',
                    guidelines: (window.TAICS_Guidelines_Editor && typeof window.TAICS_Guidelines_Editor.getValue === 'function') ?
                                window.TAICS_Guidelines_Editor.getValue() : $('#taics-guidelines-editor').val() || '',
                    web_sources: (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.getValue === 'function') ?
                                 window.TAICS_Websources_Input.getValue() : this.collectWebSources()
                },
                layout_template: this.collectLayoutTemplateDataWithCanvas(),
                extras: this.collectExtrasData()
            };

            $.ajax({
                url: this.getAjaxUrl(),
                method: 'POST',
                data: {
                    action: 'taics_save_profile',
                    nonce: this.getNonce(),
                    profile_number: profileNumber,
                    profile_data: profileData
                },
                success: (response) => {
                    if (response.success) {
                        // Use enhanced notification system
                        if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showProfileSaved === 'function') {
                            window.TAICS_Notifications.showProfileSaved(profileNumber);
                        } else {
                            this.showNotification('Profile saved successfully', 'success');
                        }
                        
                        this.profiles[profileNumber] = profileData;
                        this.updateProfileButtonsStatus();
                        this.updateProfileStatus();
                        $(document).trigger('taics_profile_saved', [profileNumber, profileData]);
                        
                        // Show additional details about what was saved
                        setTimeout(() => {
                            const savedDetails = [
                                `AI: ${profileData.ai_settings.ai_provider}`,
                                `Type: ${profileData.content_type}`,
                                `Length: ${profileData.content_length}`,
                                `Mode: ${profileData.generation_mode}`
                            ];
                            
                            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showBatchNotification === 'function') {
                                window.TAICS_Notifications.showBatchNotification(savedDetails, 'info', 3000);
                            }
                        }, 1000);
                    } else {
                        this.showNotification('Failed to save profile: ' + (response.data || 'Unknown error'), 'error');
                    }
                },
                error: (xhr, status, error) => {
                    this.showNotification('Error saving profile to database', 'error');
                }
            });
        },

        updateProfileStatus: function() {
            const activeProfile = this.activeProfile;
            const profileData = this.profiles[activeProfile];
            if (!profileData) {
                $('#taics-active-profile-display').hide();
                return;
            }

            $('#taics-active-profile-name').text(`Profile ${activeProfile}`);
            $('#taics-profile-ai').text(profileData.ai_settings?.ai_provider || '-');
            $('#taics-profile-length').text(profileData.content_length || '-');

            $('#taics-active-profile-display').show();
        },

        collectWebSources: function() {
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

            // Get photos from TAICS_Photo_Positions module
            const photos = window.TAICS_Photo_Positions && typeof window.TAICS_Photo_Positions.getValue === 'function'
                ? window.TAICS_Photo_Positions.getValue()
                : [];

            console.log('Layout template data collected (profile-buttons):', { template_id: parseInt(templateId), photos: photos });

            return {
                template_id: parseInt(templateId),
                photos: photos
            };
        },

        collectLayoutTemplateDataWithCanvas: function() {
            // Get template ID from TAICS_Template_Selector module
            const templateId = window.TAICS_Template_Selector && typeof window.TAICS_Template_Selector.getValue === 'function'
                ? window.TAICS_Template_Selector.getValue()
                : ($('input[name="layout_template"]:checked').val() || '1');

            // Get Advanced Template canvas data if Template 6 is selected
            let advancedTemplateData = [];
            if (parseInt(templateId) === 6 && window.TAICS_Advanced_Template && typeof window.TAICS_Advanced_Template.getValue === 'function') {
                advancedTemplateData = window.TAICS_Advanced_Template.getValue();
                console.log('Advanced Template canvas data collected (profile-buttons):', advancedTemplateData);
            }

            // IMPORTANT: Photos are NOT saved in profile - they are global and persist in user_meta
            console.log('Layout template data with canvas collected (profile-buttons):', {
                template_id: parseInt(templateId),
                advanced_template_canvas: advancedTemplateData
            });

            return {
                template_id: parseInt(templateId),
                photos: [], // Photos are dynamic content, not saved in profile
                advanced_template_canvas: advancedTemplateData
            };
        },

        collectLayoutTemplateDataDirectly: function() {
            const templateId = $('input[name="taics-template"]:checked').val() || '1';
            const photos = [];
            
            $('.taics-photo-upload-slot.has-photo').each(function() {
                const $slot = $(this);
                const slotData = {
                    slot: parseInt($slot.data('slot'), 10),
                    id: parseInt($slot.data('id'), 10) || 0,
                    url: $slot.find('img').attr('src') || '',
                    alt: $slot.find('img').attr('alt') || ''
                };
                if (slotData.url) {
                    photos.push(slotData);
                }
            });

            return {
                template_id: parseInt(templateId, 10),
                photos: photos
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

        updateProviderAndModel: function(provider, model, apiKey = '') {
            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.updateProviderAndModel === 'function') {
                window.TAICS_AI_Provider_Select.updateProviderAndModel(provider, model, apiKey);
            }
        },
        
        saveCurrentSettings: function() {
            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.saveCurrentSettings === 'function') {
                window.TAICS_AI_Provider_Select.saveCurrentSettings();
            }
        },

        showNotification: function(message, type) {
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showNotification === 'function') {
                window.TAICS_Notifications.showNotification(message, type);
            } else if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
                console.log(`${type.toUpperCase()}: ${message}`);
            }
        },
        
        cleanup: function() {
            $('.taics-profile-btn-wide').off('click.taics-profile');
            $('#taics-save-profile-btn').off('click.taics-save-profile');
            this.isInitialized = false;
        }
    };

    $(document).ready(function() {
        setTimeout(function() {
            if (!window.TAICS_Profile_Buttons || !window.TAICS_Profile_Buttons.isInitialized) {
                TAICS_Profile_Buttons.init();
                window.TAICS_Profile_Buttons = TAICS_Profile_Buttons;
            }
        }, 200);
    });
    
    window.TAICS_Profile_Buttons = TAICS_Profile_Buttons;

})(jQuery);