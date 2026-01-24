(function($) {
    'use strict';

    const TAICS_Profile_Buttons = {
        activeProfile: 1,
        profiles: {},
        isInitialized: false,
        currentProvider: 'google',
        apiKeys: {},
        isInitializing: false,
        isFirstProfileLoad: true, // Track if this is the first profile load (on page init)
        isLoadingProfileData: false, // FIX: Flag for profile-name-sync.js compatibility

        // AutoSave Revolution v3.4.0 - Properties
        autoSaveTimeout: null,
        autoSaveInProgress: false,
        lastChangedField: null,  // Za specifičnu notifikaciju

        // v4.0.5 KRITIČNO FIX: Flag da sprečimo AutoSave pri promeni profila
        // Bez ovoga, AutoSave može biti triggeran sa starim podacima pre nego što se novi profil učita
        isProfileSwitching: false,

        /**
         * v4.0.4 KRITIČNO: Deep copy profila za sprečavanje dijeljenja referenci između profila
         * Bez ovoga, izmjena u jedan profil može utjecati na drugi profil
         */
        deepCopyProfile: function(profile) {
            if (!profile || typeof profile !== 'object') {
                return profile;
            }
            return JSON.parse(JSON.stringify(profile));
        },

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

            // AUTOSAVE REVOLUCIJA: Save dugme je uklonjeno - AutoSave sistem je aktivan
            // Komentarišem event listener jer više nije potreban
            // Sve izmene se automatski čuvaju u profil kroz AutoSave sistem
            /*
            $('#taics-save-profile-btn').off('click.taics-save-profile');
            $('#taics-save-profile-btn').on('click.taics-save-profile', this.handleSaveProfileClick.bind(this));
            */

            // AutoSave Revolution v3.4.0 - Event listeners na svim poljima
            $('#taics-ai-provider').on('change.autosave', () => this.autoSaveField('ai_settings.ai_provider'));
            $('#taics-ai-model').on('change.autosave', () => this.autoSaveField('ai_settings.ai_model'));
            $('#taics-api-key').on('input.autosave blur.autosave', () => this.autoSaveField('ai_settings.api_key'));
            $('#taics-content-type').on('change.autosave', () => this.autoSaveField('content_type'));
            $('#taics-content-length').on('change.autosave', () => this.autoSaveField('content_length'));
            $('#taics-language').on('change.autosave', () => this.autoSaveField('language'));
            $('#taics-category').on('change.autosave', () => this.autoSaveField('category'));
            $('#taics-generation-mode').on('change.autosave', () => this.autoSaveField('generation_mode'));
            $('#taics-default-tone').on('change.autosave', () => this.autoSaveField('default_tone'));
            $('input[name="layout_template"]').on('change.autosave', () => this.autoSaveField('layout_template.template_id'));
            $('#taics-ai-image-toggle').on('change.autosave', () => this.autoSaveField('ai_image.enabled'));

            // Event listeners za photos, videos i druge elemente (od drugih komponenti)
            $(document).on('taics_photo_added.autosave taics_photo_removed.autosave taics_photo_link_changed.autosave', () => this.autoSaveField('layout_template.photos'));
            $(document).on('taics_video_added.autosave taics_video_removed.autosave taics_video_changed.autosave', () => this.autoSaveField('layout_template.videos'));
            $(document).on('taics_ai_image_toggled.autosave', () => this.autoSaveField('ai_image.enabled'));
            $(document).on('taics_headings_changed.autosave', () => this.autoSaveField('content_rules.headings'));

            // v3.4.0: Content Rules fields - Structure Name with 3s debounce
            let structureNameTimeout;
            $('#taics-structure-name').on('input.autosave', () => {
                clearTimeout(structureNameTimeout);
                structureNameTimeout = setTimeout(() => {
                    this.autoSaveField('content_rules.structure_name');
                }, 3000);
            });
            $(document).on('taics_guidelines_changed.autosave', () => this.autoSaveField('content_rules.guidelines'));
            $(document).on('taics_websources_changed.autosave', () => this.autoSaveField('content_rules.web_sources'));
            $(document).on('taics_canvas_changed.autosave', () => this.autoSaveField('layout_template.advanced_template_canvas'));
        },

        setDefaultActiveProfile: function() {
            const activeBtn = $('.taics-profile-btn-wide.active');
            if (activeBtn.length === 0) {
                $('.taics-profile-btn-wide').first().addClass('active');
            }
            const profileNum = $('.taics-profile-btn-wide.active').data('profile') || 1;
            this.activeProfile = profileNum;
            this.updateProfileStatus();
            // NOTE: We don't update button label here because profiles aren't loaded yet
            // The label will be updated after profiles load in loadProfiles() AJAX callback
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
                        // v4.0.4 KRITIČNO FIX: Napravi deep copy svakog profila iz odgovora servera
                        const rawProfiles = response.data || {};
                        this.profiles = {};
                        for (const profileNum in rawProfiles) {
                            if (rawProfiles.hasOwnProperty(profileNum)) {
                                this.profiles[profileNum] = this.deepCopyProfile(rawProfiles[profileNum]);
                            }
                        }
                        this.updateProfileButtonsStatus();

                        if (this.isFirstProfileLoad) {
                            this.loadCompleteProfileData(this.activeProfile);
                            this.isFirstProfileLoad = false;

                            setTimeout(() => {
                                $(document).trigger('taics_profile_loaded', [this.activeProfile]);
                            }, 100);
                        }

                        this.showNotification(
                            `Profiles loaded - ${Object.keys(this.profiles).length} saved profiles found`,
                            'info'
                        );
                        
                        $(document).trigger('taics_all_profiles_loaded', [this.profiles]);
                    } else {
                        console.error('Failed to load profiles:', response.data);
                        this.showNotification('Failed to load profiles', 'error');
                    }
                },
                error: (_xhr, _status, _error) => {
                    console.error('Failed to load profiles:', _error);
                    this.showNotification('Error loading profiles from database', 'error');
                }
            });
        },

        handleProfilesLoaded: function(response) {
            if (response.success) {
                // v4.0.4 KRITIČNO FIX: Napravi deep copy svakog profila iz odgovora servera
                const rawProfiles = response.data || {};
                this.profiles = {};
                for (const profileNum in rawProfiles) {
                    if (rawProfiles.hasOwnProperty(profileNum)) {
                        this.profiles[profileNum] = this.deepCopyProfile(rawProfiles[profileNum]);
                    }
                }
                this.updateProfileButtonsStatus();
                this.loadCompleteProfileData(this.activeProfile);
            }
        },

        handleLoadError: function(_xhr, _status, _error) {
            console.error('Failed to load profiles:', _error);
        },

        updateProfileButtonsStatus: function() {
            $('.taics-profile-btn-wide').each((_index, button) => {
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
            
            // KRITIČNO: Spreči brzu promenu profila ako je prethodna promena još uvek u toku
            if (this.isProfileSwitching) {
                console.log('TAICS: Profile switch ignored - switching already in progress');
                return;
            }
            
            if (profileNumber === this.activeProfile) {
                return;
            }
            this.switchProfile(profileNumber);
        },

        switchProfile: function(profileNumber) {
            if (this.autoSaveTimeout) {
                clearTimeout(this.autoSaveTimeout);
                this.autoSaveTimeout = null;
            }

            this.isProfileSwitching = true;
            this.isLoadingProfileData = true;
            
            $('.taics-profile-btn-wide').removeClass('active');
            $(`.taics-profile-btn-wide[data-profile="${profileNumber}"]`).addClass('active');
            this.activeProfile = profileNumber;

            const profileData = this.deepCopyProfile(this.profiles[profileNumber]);

            if (profileData && Object.keys(profileData).length > 0) {
                this.loadCompleteProfileDataFromObject(profileData);

                setTimeout(() => {
                    this.showProfileLoadedNotification(profileNumber, profileData);
                    this.updateProfileStatus();
                    $(document).trigger('taics_profile_changed', [profileNumber]);

                    this.isProfileSwitching = false;
                    this.isLoadingProfileData = false;
                }, 500);
            } else {
                this.loadCompleteProfileData(profileNumber);

                this.showNotification(
                    `Profile ${profileNumber} loaded (empty profile)`,
                    'info'
                );

                setTimeout(() => {
                    this.updateProfileStatus();
                    $(document).trigger('taics_profile_changed', [profileNumber]);

                    this.isProfileSwitching = false;
                    this.isLoadingProfileData = false;
                }, 500);
            }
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

            // FIX: Also sync Default Tone module with profile data
            if (window.TAICS_Default_Tone && typeof window.TAICS_Default_Tone.setValue === 'function') {
                window.TAICS_Default_Tone.setValue(profileData.default_tone || 'article-specific');
            }
        },

        loadCompleteProfileData: function(profileNumber) {
            const profileData = this.deepCopyProfile(this.profiles[profileNumber]) || {};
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
            
            // DVT v4.0.5.2: DIRECT DOM UPDATE - Update Profile 1 button label directly
            // This is a fallback that bypasses TAICS_Profile_Name_Sync to ensure it works on first load
            if (profileNumber === 1 && profileData.content_rules && profileData.content_rules.structure_name) {
                const structureName = profileData.content_rules.structure_name;
                const displayLabel = structureName.substring(0, 7).toUpperCase() || 'PROFILE';
                const $profileBtn = $('.taics-profile-btn-wide[data-profile="1"]');
                const $profileLabel = $profileBtn.find('.taics-profile-text');
                if ($profileLabel.length > 0) {
                    $profileLabel.text(displayLabel);
                    $profileLabel[0].textContent = displayLabel; // Native DOM update
                    $profileBtn.attr('title', 'Profile 1 (' + displayLabel + ')');
                    $profileBtn[0].title = 'Profile 1 (' + displayLabel + ')'; // Native DOM update
                }
            }
        },

        updateProfileButtonLabel: function(profileNumber, structureName) {
            if (!window.TAICS_Profile_Name_Sync) {
                return;
            }
            window.TAICS_Profile_Name_Sync.updateButtonLabelForProfile(profileNumber, structureName);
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

            // AUTOSAVE REVOLUCIJA: Load AI Image settings from profile
            if (profileData.ai_image && window.TAICS_AI_Image_Toggle && typeof window.TAICS_AI_Image_Toggle.loadFromProfile === 'function') {
                window.TAICS_AI_Image_Toggle.loadFromProfile(profileData);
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
            const templateId = layoutTemplate.template_id || '1';

            // Pozovi modul da setuje template
            if (window.TAICS_Template_Selector && typeof window.TAICS_Template_Selector.setValue === 'function') {
                window.TAICS_Template_Selector.setValue(templateId);
            } else {
                // Fallback
                $(`input[name="layout_template"][value="${templateId}"]`).prop('checked', true);
                $(document).trigger('taics_template_changed', [templateId]);
            }

            // AUTOSAVE REVOLUCIJA: Load photos from profile
            if (layoutTemplate.photos && Array.isArray(layoutTemplate.photos)) {
                if (window.TAICS_Photo_Positions && typeof window.TAICS_Photo_Positions.setValue === 'function') {
                    window.TAICS_Photo_Positions.setValue(layoutTemplate.photos);
                }
            }

            // AUTOSAVE REVOLUCIJA: Load videos from profile
            if (layoutTemplate.videos && Array.isArray(layoutTemplate.videos)) {
                if (window.TaicsVideoManager && typeof window.TaicsVideoManager.setValue === 'function') {
                    window.TaicsVideoManager.setValue(layoutTemplate.videos);
                }
            }

            // CRITICAL FIX (v3.1.1): Always set canvasData in TAICS_Advanced_Template object
            // This ensures canvas data is available when Layout Tab is opened later
            if (layoutTemplate.advanced_template_canvas && layoutTemplate.advanced_template_canvas.length > 0) {
                // Create placeholder object if it doesn't exist yet
                if (!window.TAICS_Advanced_Template) {
                    window.TAICS_Advanced_Template = { canvasData: null };
                }

                // Set canvasData directly in the object, even if init() hasn't been called yet
                window.TAICS_Advanced_Template.canvasData = layoutTemplate.advanced_template_canvas;

                // If Template 6 is CURRENTLY selected, also trigger setValue() to render elements
                if (parseInt(templateId) === 6) {
                    // Wait for Advanced Template to initialize before loading canvas data
                    const loadCanvasData = () => {
                        if (window.TAICS_Advanced_Template && typeof window.TAICS_Advanced_Template.setValue === 'function') {
                            window.TAICS_Advanced_Template.setValue(layoutTemplate.advanced_template_canvas);
                        } else {
                            setTimeout(loadCanvasData, 100);
                        }
                    };

                    // Small delay to allow Template 6 to become visible and initialize
                    setTimeout(loadCanvasData, 150);
                }
            }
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

            // Reset AI settings from profile - don't use localStorage
            if (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.updateProviderAndModel === 'function') {
                // Note: Profile data should be loaded already, this just resets UI to defaults
                // v4.0.4 FIX: Koristi deep copy za sigurnost
                const profileData = this.deepCopyProfile(this.profiles[this.activeProfile]);
                if (profileData && profileData.ai_settings) {
                    window.TAICS_AI_Provider_Select.updateProviderAndModel(
                        profileData.ai_settings.ai_provider || 'google',
                        profileData.ai_settings.ai_model || '',
                        profileData.ai_settings.api_key || ''
                    );
                }
            } else {
                // Fallback: just clear the fields if modules not available
                $('#taics-ai-provider').val('google');
                $('#taics-ai-model').val('');
                $('#taics-api-key').val('');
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
                name: '', // Profile name is set automatically by backend as "Profile X"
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
                ai_image: (window.TAICS_AI_Image_Toggle && typeof window.TAICS_AI_Image_Toggle.getValue === 'function') ?
                          window.TAICS_AI_Image_Toggle.getValue() : { enabled: false, count: 1, style: 'realistic' },
                default_tone: (window.TAICS_Default_Tone && typeof window.TAICS_Default_Tone.getValue === 'function') ?
                              window.TAICS_Default_Tone.getValue() : 'article-specific',
                content_rules: {
                    // v4.0.4 KRITIČNO: Dodaj structure_name u prikupljanje podataka
                    structure_name: $('#taics-structure-name').val() || '',
                    headings: (window.TAICS_Headings_Editor && typeof window.TAICS_Headings_Editor.getValue === 'function') ?
                              window.TAICS_Headings_Editor.getValue() : $('#taics-headings-editor').val() || '',
                    guidelines: (window.TAICS_Guidelines_Editor && typeof window.TAICS_Guidelines_Editor.getValue === 'function') ?
                                window.TAICS_Guidelines_Editor.getValue() : $('#taics-guidelines-editor').val() || '',
                    // v3.4.2: Always ensure web_sources is array, even if empty
                    web_sources: (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.getValue === 'function') ?
                                 window.TAICS_Websources_Input.getValue() : (this.collectWebSources() || [])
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

                        // v4.0.4 KRITIČNO FIX: Koristi deep copy za cache update
                        this.profiles[profileNumber] = this.deepCopyProfile(profileData);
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
                error: (_xhr, _status, _error) => {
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

            // AUTOSAVE REVOLUCIJA: Photos ARE now saved in profile (not dynamic anymore)
            // Get photos from TAICS_Photo_Positions module
            const photos = window.TAICS_Photo_Positions && typeof window.TAICS_Photo_Positions.getValue === 'function'
                ? window.TAICS_Photo_Positions.getValue()
                : [];

            // AUTOSAVE REVOLUCIJA: Videos ARE now saved in profile
            // Get videos from TaicsVideoManager module
            const videos = window.TaicsVideoManager && typeof window.TaicsVideoManager.getValue === 'function'
                ? window.TaicsVideoManager.getValue()
                : [];

            // Get Advanced Template canvas data if Template 6 is selected
            let advancedTemplateData = [];
            if (parseInt(templateId) === 6 && window.TAICS_Advanced_Template && typeof window.TAICS_Advanced_Template.getValue === 'function') {
                advancedTemplateData = window.TAICS_Advanced_Template.getValue();
            }

            return {
                template_id: parseInt(templateId),
                photos: photos,
                videos: videos,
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

        /**
         * Collect all profile data from UI for AutoSave
         * This is the definitive method that mirrors handleSaveProfileClick logic
         */
        collectCompleteProfileData: function() {
            const languageCode = (window.TAICS_Language_Select && typeof window.TAICS_Language_Select.getValue === 'function') ?
                                  window.TAICS_Language_Select.getValue() : $('#taics-language').val() || 'en-US';

            let currentAiProvider = (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.getCurrentProvider === 'function') ?
                                     window.TAICS_AI_Provider_Select.getCurrentProvider() : $('#taics-ai-provider').val();
            let currentAiModel = (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.getCurrentModel === 'function') ?
                                  window.TAICS_AI_Provider_Select.getCurrentModel() : $('#taics-ai-model').val();
            let currentApiKey = (window.TAICS_AI_Provider_Select && typeof window.TAICS_AI_Provider_Select.getApiKey === 'function') ?
                                 window.TAICS_AI_Provider_Select.getApiKey() : $('#taics-api-key').val();

            // Prevent resetting AI provider/model to demo if not explicitly set
            if (currentAiProvider === 'demo' && currentAiModel !== 'enhanced-demo-v2') {
                currentAiModel = $('#taics-ai-model').val();
            }

            return {
                name: '', // Profile name is set automatically by backend as "Profile X"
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
                ai_image: (window.TAICS_AI_Image_Toggle && typeof window.TAICS_AI_Image_Toggle.getValue === 'function') ?
                          window.TAICS_AI_Image_Toggle.getValue() : { enabled: false, count: 1, style: 'realistic' },
                default_tone: (window.TAICS_Default_Tone && typeof window.TAICS_Default_Tone.getValue === 'function') ?
                              window.TAICS_Default_Tone.getValue() : 'article-specific',
                content_rules: {
                    // v4.0.4 KRITIČNO: Dodaj structure_name u prikupljanje podataka
                    structure_name: $('#taics-structure-name').val() || '',
                    headings: (window.TAICS_Headings_Editor && typeof window.TAICS_Headings_Editor.getValue === 'function') ?
                              window.TAICS_Headings_Editor.getValue() : $('#taics-headings-editor').val() || '',
                    guidelines: (window.TAICS_Guidelines_Editor && typeof window.TAICS_Guidelines_Editor.getValue === 'function') ?
                                window.TAICS_Guidelines_Editor.getValue() : $('#taics-guidelines-editor').val() || '',
                    // v3.4.2: Always ensure web_sources is array, even if empty
                    web_sources: (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.getValue === 'function') ?
                                 window.TAICS_Websources_Input.getValue() : (this.collectWebSources() || [])
                },
                layout_template: this.collectLayoutTemplateDataWithCanvas(),
                extras: this.collectExtrasData()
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

        // ========================
        // AutoSave Revolution v3.4.0
        // ========================

        autoSaveField: function(fieldPath) {
            // DVT v4.0.5.1: EXTRA SAFETY - Double check profile switching flag
            // Even if isProfileSwitching is somehow not set, this provides additional protection
            if (this.isProfileSwitching) {
                console.log('TAICS: AutoSave BLOCKED - profile switching in progress (' + fieldPath + ')');
                return;
            }
            
            // v4.0.5 KRITIČNO FIX: Preskoči AutoSave ako se trenutno menja profil
            // Bez ovoga, AutoSave će biti triggeran sa starim podacima pre nego što se novi profil učita
            if (this.isProfileSwitching) {
                console.log('TAICS: AutoSave skipped - profile switching in progress');
                return;
            }

            // Sačuvaj koje polje je izmenjeno (za specifičnu notifikaciju)
            this.lastChangedField = fieldPath;

            // Debouncing - čeka 500ms posle poslednje izmene
            clearTimeout(this.autoSaveTimeout);

            this.autoSaveTimeout = setTimeout(() => {
                this.performAutoSave();
            }, 500); // 500ms delay (brzo, ali bezbedno)
        },

        performAutoSave: function() {
            if (this.autoSaveInProgress) {
                console.log('TAICS: AutoSave already in progress, skipping...');
                return;
            }

            this.autoSaveInProgress = true;

            // Prikupi sve podatke iz UI
            const profileData = this.collectCompleteProfileData();

            // Zapamti koje polje je izmenjeno
            const changedField = this.lastChangedField;

            // Koristi FormData za sigurnu transmisiju - izbegava .htaccess probleme
            const formData = new FormData();
            formData.append('action', 'taics_autosave_profile');
            formData.append('nonce', this.getNonce());
            formData.append('profile_number', this.activeProfile);
            formData.append('profile_data', JSON.stringify(profileData));
            formData.append('changed_field', changedField);

            console.log('TAICS AutoSave - Nonce value:', this.getNonce());
            console.log('TAICS AutoSave - Profile number:', this.activeProfile);
            console.log('TAICS AutoSave - Field changed:', changedField);

            $.ajax({
                url: this.getAjaxUrl(),
                method: 'POST',
                dataType: 'json',
                data: formData,
                processData: false,
                contentType: false,
                success: (response) => {
                    this.autoSaveInProgress = false;
                    if (response.success) {
                        // Prikaži specifičnu toast notifikaciju
                        // v3.4.0: Show template number in notification
                        let message;
                        if (changedField === 'layout_template.template_id') {
                            message = `Layout Template ${profileData.layout_template.template_id} saved to Profile ${this.activeProfile}`;
                        } else {
                            const fieldName = this.getFieldDisplayName(changedField);
                            message = `${fieldName} saved to Profile ${this.activeProfile}`;
                        }

                        // Show success toast notification
                        this.showNotification(message, 'success');

                        // v4.0.4 KRITIČNO FIX: Ažuriraj lokalni cache sa deep copy profila
                        // Bez ovoga, lokalni cache može biti kontaminiran jer dijeli iste reference
                        this.profiles[this.activeProfile] = this.deepCopyProfile(profileData);
                        this.updateProfileButtonsStatus();
                    } else {
                        console.warn('TAICS: AutoSave failed:', response.data);
                        const message = response.data?.message || 'AutoSave failed';
                        this.showNotification(message, 'error');

                        // Log full error for debugging
                        if (response.data?.debug) {
                            console.error('Debug info:', response.data.debug);
                        }
                    }
                },
                error: (xhr, status, error) => {
                    this.autoSaveInProgress = false;
                    console.error('TAICS: AutoSave AJAX error:', error);
                    console.error('Response status:', xhr.status, 'Response text:', xhr.responseText);
                    this.showNotification('AutoSave failed - Server error. Check console for details.', 'error');
                }
            });
        },

        getFieldDisplayName: function(fieldPath) {
            const displayNames = {
                'ai_settings.ai_provider': 'AI Provider',
                'ai_settings.ai_model': 'AI Model',
                'ai_settings.api_key': 'API Key',
                'content_type': 'Content Type',
                'content_length': 'Content Length',
                'language': 'Language',
                'category': 'Category',
                'generation_mode': 'Generation Mode',
                'default_tone': 'Default Tone',
                'layout_template.template_id': 'Layout Template',
                'layout_template.photos': 'Photos',
                'layout_template.videos': 'Videos',
                'layout_template.advanced_template_canvas': 'Advanced Template',
                'ai_image.enabled': 'AI Image Generation',
                'ai_image.count': 'AI Image Count',
                'ai_image.style': 'AI Image Style',
                'content_rules.structure_name': 'Structure Name',
                'content_rules.headings': 'Headings',
                'content_rules.guidelines': 'Guidelines',
                'content_rules.web_sources': 'Web Sources',
                'extras.schedule_publishing': 'Schedule Publishing',
                'extras.advanced_options': 'Advanced Options',
                'extras.bulk_settings': 'Bulk Settings'
            };

            return displayNames[fieldPath] || 'Settings';
        },


        // ========================
        // End AutoSave Revolution
        // ========================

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