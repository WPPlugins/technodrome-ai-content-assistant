/**
 * TAICS AI Provider Select Handler - ENHANCED Profile Sync
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

(function($) {
    'use strict';

    const TAICS_AI_Provider_Select = {
        
        currentProvider: 'google',
        models: {},
        apiKeys: {},
        isInitializing: false,
        
        init: function() {
            // v3.4.2: Prevent re-initialization when switching tabs - preserve user selection
            if (this.isInitializing) {
                console.log('TAICS AI Provider Select: Already initializing, skipping...');
                return;
            }

            // Check if already initialized - don't reset provider on tab switch
            if (this.currentProvider && this.currentProvider !== 'google' && $('#taics-ai-provider').length) {
                console.log('TAICS AI Provider Select: Already initialized with provider:', this.currentProvider, '- skipping re-init');
                this.bindEvents(); // Just rebind events on tab switch
                return;
            }

            console.log('Initializing TAICS AI Provider Select - ENHANCED VERSION');
            this.isInitializing = true;
            this.loadModels();

            // --- START MODIFICATION ---
            // Removed loadSavedSettings() - now relies on profile data from TAICS_Profile_Buttons
            // Set default provider and update UI accordingly
            this.currentProvider = 'google'; // Default provider
            $('#taics-ai-provider').val(this.currentProvider); // Ensure UI reflects default
            this.updateModelOptions(); // Update models for the default provider
            this.updateProviderDisplay(); // Update API key section visibility
            // --- END MODIFICATION ---
            this.bindEvents();
            this.isInitializing = false;
        },
        
        loadModels: function() {
            this.models = {
                demo: [
                    {id: "enhanced-demo-v2", name: "Enhanced Demo v2.0", description: "Smart template system with topic analysis"}
                ],
                openai: [
                    {id: "gpt-4.1", name: "GPT-4.1 (Latest 2025)", description: "Most advanced reasoning & coding"},
                    {id: "gpt-4.1-mini", name: "GPT-4.1 Mini", description: "Fast & cost-effective"},
                    {id: "gpt-4o", name: "GPT-4o", description: "Multimodal flagship"},
                    {id: "gpt-4-turbo", name: "GPT-4 Turbo", description: "Legacy high-performance"},
                    {id: "gpt-3.5-turbo", name: "GPT-3.5 Turbo", description: "Fast & affordable"}
                ],
                anthropic: [
                    {id: "claude-4-opus-20250514", name: "Claude 4 Opus (Latest)", description: "Most powerful reasoning"},
                    {id: "claude-4-sonnet-20250514", name: "Claude 4 Sonnet", description: "Best balance speed/quality"},
                    {id: "claude-3-5-sonnet-20241022", name: "Claude 3.5 Sonnet", description: "Previous generation"},
                    {id: "claude-3-5-haiku-20241022", name: "Claude 3.5 Haiku", description: "Lightning fast responses"}
                ],
                google: [
                    {id: "gemini-2.5-pro", name: "Gemini 2.5 Pro (Latest)", description: "Advanced reasoning & multimodal"},
                    {id: "gemini-2.0-flash", name: "Gemini 2.0 Flash", description: "Fast multimodal processing"},
                    {id: "gemini-1.5-pro", name: "Gemini 1.5 Pro", description: "Large context window"},
                    {id: "gemini-1.5-flash", name: "Gemini 1.5 Flash", description: "Fast & efficient"},
                    {id: "gemini-1.0-pro", name: "Gemini 1.0 Pro", description: "Stable & reliable"}
                ],
                deepseek: [
                    {id: "deepseek-r1", name: "DeepSeek R1 (Latest)", description: "Advanced reasoning at low cost"},
                    {id: "deepseek-v3", name: "DeepSeek V3", description: "General purpose model"},
                    {id: "deepseek-coder", name: "DeepSeek Coder", description: "Coding specialist"},
                    {id: "deepseek-chat", name: "DeepSeek Chat", description: "Conversational AI"}
                ],
                cohere: [
                    {id: "command-r-plus", name: "Command R+ (Latest)", description: "Enhanced capabilities"},
                    {id: "command-r", name: "Command R", description: "General conversation"},
                    {id: "command-light", name: "Command Light", description: "Fast & lightweight"},
                    {id: "command-nightly", name: "Command Nightly", description: "Experimental features"}
                ]
            };
        },
        
        bindEvents: function() {
            // Provider selection
            $('#taics-ai-provider').off('change.taics-provider');
            $('#taics-ai-provider').on('change.taics-provider', this.handleProviderChange.bind(this));
            
            // Model selection
            $('#taics-ai-model').off('change.taics-model');
            $('#taics-ai-model').on('change.taics-model', this.handleModelChange.bind(this));
            
            // API key input
            $('#taics-api-key').off('input.taics-api blur.taics-api');
            $('#taics-api-key').on('input.taics-api', this.handleApiKeyInput.bind(this));
            $('#taics-api-key').on('blur.taics-api', this.validateApiKey.bind(this));
            
            // Toggle password visibility
            $('#taics-toggle-api-key').off('click.taics-toggle');
            $('#taics-toggle-api-key').on('click.taics-toggle', this.togglePasswordVisibility.bind(this));

            // --- START MODIFICATION ---
            // Listen for profile load events to sync AI settings
            $(document).on('taics_profile_loaded.ai-provider', (e, profileNumber) => {
                // Use setTimeout to ensure TAICS_Profile_Buttons.profiles is fully updated
                setTimeout(() => {
                    const profileData = window.TAICS_Profile_Buttons.profiles[profileNumber];
                    if (profileData) {
                        this.syncWithProfileData(profileData);
                    }
                }, 50);
            });
            // --- END MODIFICATION ---
        },
        
        // --- START MODIFICATION ---
        // Removed loadSavedSettings() - no longer needed as settings come from profile
        loadSavedSettings: function() {
            console.log('TAICS AI Provider Select: loadSavedSettings is deprecated. Using profile data.');
            // This function is no longer active. All settings should come from profile data.
        },
        // --- END MODIFICATION ---
        
        handleProviderChange: function(e) {
            this.currentProvider = $(e.target).val();

            const apiKeyForNewProvider = this.apiKeys[this.currentProvider] || '';
            $('#taics-api-key').val(apiKeyForNewProvider);

            this.updateModelOptions();
            this.updateProviderDisplay();

            // If provider has an API key, fetch models dynamically
            if (apiKeyForNewProvider && this.currentProvider !== 'demo') {
                this.fetchModelsFromAPI(this.currentProvider, apiKeyForNewProvider);
            }

            // Update AI Image capability when provider changes (v3.3.0)
            const selectedModel = $('#taics-ai-model').val();
            this.updateAIImageCapability(selectedModel);

            if (!this.isInitializing) {
                // saveCurrentSettings is now only for local state, not localStorage
                // Profile saving handles persistence to DB
                // this.saveCurrentSettings();
            }

            $(document).trigger('taics_provider_changed', [this.currentProvider]);
            $(document).trigger('taics_api_status_check');
        },
        
        handleModelChange: function(e) {
            const selectedModel = $(e.target).val();
            this.updateModelDescription(selectedModel);

            // Update AI Image capability detection (v3.3.0)
            this.updateAIImageCapability(selectedModel);

            if (!this.isInitializing) {
                // saveCurrentSettings is now only for local state, not localStorage
                // Profile saving handles persistence to DB
                // this.saveCurrentSettings();
            }

            $(document).trigger('taics_model_changed', [selectedModel]);
            $(document).trigger('taics_api_status_check');
        },
        
        handleApiKeyInput: function(e) {
            const apiKey = $(e.target).val().trim();

            if (this.currentProvider === 'demo') {
                return;
            }

            this.apiKeys[this.currentProvider] = apiKey;
            clearTimeout(this.saveTimeout);
            this.saveTimeout = setTimeout(() => {
                // If API key is provided, fetch models dynamically from API
                if (apiKey.length > 0) {
                    this.fetchModelsFromAPI(this.currentProvider, apiKey);
                }
                // saveCurrentSettings is now only for local state, not localStorage
                // Profile saving handles persistence to DB
                // this.saveCurrentSettings();
                $(document).trigger('taics_api_status_check');
            }, 1000);
        },

        updateProviderDisplay: function() {
            if (this.currentProvider === 'demo') {
                this.showDemoMode();
            } else {
                this.showApiMode();
            }
            
            this.updateProviderInfo();
        },
        
        showDemoMode: function() {
            // Sakrij polja vezana za API ključ
            $('.taics-api-field').hide();
            $('#taics-api-key-section').hide();
            $('#taics-get-api-section').hide();
            
            // Prikaži demo info ako postoji
            $('.taics-demo-info').show();
            
            // Ažuriraj info provajdera za demo
            this.updateProviderInfo();
            
            console.log('Demo mode activated - API fields hidden');
        },
        
        showApiMode: function() {
            // Prikaži polja vezana za API ključ
            $('.taics-api-field').show();
            $('#taics-api-key-section').show();
            $('#taics-get-api-section').show();
            
            // Sakrij demo info
            $('.taics-demo-info').hide();
            
            console.log('API mode activated - API fields shown');
        },
        
        updateModelOptions: function(selectedModelId = null) {
            const modelSelect = $('#taics-ai-model');
            modelSelect.empty();

            const modelsForProvider = this.models[this.currentProvider];

            if (modelsForProvider && modelsForProvider.length > 0) {
                modelsForProvider.forEach(model => {
                    const option = $(`<option value="${model.id}" title="${model.description}">${model.name}</option>`);
                    modelSelect.append(option);
                });

                if (selectedModelId && modelSelect.find(`option[value="${selectedModelId}"]`).length) {
                    modelSelect.val(selectedModelId);
                } else {
                    modelSelect.prop('selectedIndex', 0);
                }
                this.updateModelDescription(modelSelect.val());
            } else {
                modelSelect.append($('<option value="">No models available</option>'));
                modelSelect.val('');
                this.updateModelDescription('');
            }
        },
        
        updateModelDescription: function(modelId) {
            const model = this.findModel(modelId);
                const descElement = $('#taics-model-description');
            if (model && descElement.length) {
                    descElement.text(model.description);
            } else if (descElement.length) {
                descElement.text('No description available.');
                }
        },
        findModel: function(modelId) {
            if (this.models[this.currentProvider]) {
                return this.models[this.currentProvider].find(m => m.id === modelId) || null;
            }
            return null;
        },
        
        updateProviderInfo: function() {
            const providerInfo = {
                demo: {
                    name: 'Enhanced Demo Mode',
                    link: '#'
                },
                openai: {
                    name: 'OpenAI',
                    link: 'https://platform.openai.com/api-keys'
                },
                anthropic: {
                    name: 'Anthropic',
                    link: 'https://console.anthropic.com/keys'
                },
                google: {
                    name: 'Google Gemini',
                    link: 'https://ai.google.dev'
                },
                deepseek: {
                    name: 'DeepSeek',
                    link: 'https://platform.deepseek.com'
                },
                cohere: {
                    name: 'Cohere',
                    link: 'https://dashboard.cohere.ai'
                }
            };

            const info = providerInfo[this.currentProvider];
            if (info) {
                // Update compact provider name display
                $('#taics-provider-display-name').text(info.name);

                // Update API key link
                const apiKeyLink = $('#taics-get-api-key');
                if (info.link !== '#') {
                    apiKeyLink.attr('href', info.link);
                    apiKeyLink.show();
                } else {
                    apiKeyLink.hide();
                }
            }
        },
        
        togglePasswordVisibility: function(e) {
            e.preventDefault();
            const input = $('#taics-api-key');
            const button = $(e.currentTarget);

            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                button.text('🚫');
                button.attr('title', '<?php esc_attr_e(\'Hide API Key\', \'technodrome-ai-content-assistant\'); ?>');
            } else {
                input.attr('type', 'password');
                button.text('👁️');
                button.attr('title', '<?php esc_attr_e(\'Show API Key\', \'technodrome-ai-content-assistant\'); ?>');
            }
        },
        
        validateApiKey: function() {
            if (this.currentProvider === 'demo') {
                console.log('TAICS: Demo mode, API key not required for validation.');
                return true;
            }

            const apiKey = this.getApiKey();
            if (!apiKey) {
                console.log('TAICS: No API key provided for validation.');
                return false;
            }

            const isValid = this.isValidApiKeyFormat(apiKey);
            console.log('TAICS: API key validation result:', isValid ? 'Valid' : 'Invalid format');
            return isValid;
        },

        /**
         * Fetch available models dynamically from API
         * Replaces hardcoded model lists with real API responses
         */
        fetchModelsFromAPI: function(provider, apiKey) {
            if (!provider || !apiKey || provider === 'demo') {
                console.log('TAICS: fetchModelsFromAPI skipped - provider:', provider, 'has_key:', !!apiKey);
                return;
            }

            const self = this;
            // Get nonce from global taics_license object (set by header.php)
            const nonce = (window.taics_license && window.taics_license.nonce) ? window.taics_license.nonce : '';

            console.log('TAICS: Starting fetchModelsFromAPI for provider:', provider);
            console.log('TAICS: Nonce available:', !!nonce);

            if (!nonce) {
                console.warn('TAICS: Nonce not available, cannot fetch models');
                console.warn('TAICS: window.taics_license:', window.taics_license);
                self.showNotification('Security token missing, using default models', 'warning');
                return;
            }

            $.ajax({
                url: ajaxurl || '/wp-admin/admin-ajax.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'taics_get_available_models',
                    nonce: nonce,
                    provider: provider,
                    api_key: apiKey
                },
                success: function(response) {
                    console.log('TAICS: AJAX success response:', response);
                    if (response.success && response.data && response.data.models) {
                        console.log('TAICS: Models loaded from API for provider:', provider, 'Count:', response.data.models.length);
                        // Update models object with API response
                        self.models[provider] = response.data.models;
                        // Refresh model dropdown with new models
                        self.updateModelOptions();
                        // Show success notification
                        self.showNotification('Models loaded successfully from ' + provider, 'success');
                    } else {
                        console.warn('TAICS: Failed to load models from API:', response.data?.message || 'Unknown error');
                        self.showNotification('Failed to load models: ' + (response.data?.message || 'Unknown error'), 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('TAICS: AJAX error while fetching models - status:', status, 'error:', error);
                    console.error('TAICS: Response text:', xhr.responseText);
                    // Fallback to hardcoded models - will keep existing models in memory
                    console.log('TAICS: Using fallback hardcoded models for provider:', provider);
                    self.showNotification('Could not verify API key, using default models', 'warning');
                }
            });
        },
        
        isValidApiKeyFormat: function(apiKey) {
            const formats = {
                openai: /^sk-[a-zA-Z0-9]{48,}$/,
                anthropic: /^sk-ant-[a-zA-Z0-9_-]{95,}$/,
                google: /^[A-Za-z0-9_-]{20,}$/, // --- MODIFICATION: Adjusted regex for more flexibility ---
                deepseek: /^sk-[a-zA-Z0-9]{48,}$/,
                cohere: /^[A-Za-z0-9]{40}$/
            };
            
            return formats[this.currentProvider] ? formats[this.currentProvider].test(apiKey) : true;
        },
        
        // --- START MODIFICATION ---
        // saveCurrentSettings now only updates internal state and triggers events, no localStorage
        saveCurrentSettings: function() {
            // Update internal state based on current UI selection
            this.currentProvider = $('#taics-ai-provider').val();
            const currentApiKey = $('#taics-api-key').val().trim();
            let currentModelFromDOM = $('#taics-ai-model').val();

            if (!currentModelFromDOM) {
                const modelsForProvider = this.models[this.currentProvider];
                if (modelsForProvider && modelsForProvider.length > 0) {
                    currentModelFromDOM = modelsForProvider[0].id;
                } else if (this.currentProvider === 'demo') {
                    currentModelFromDOM = 'enhanced-demo-v2';
                }
            }

            if (this.currentProvider !== 'demo' && currentApiKey) {
                this.apiKeys[this.currentProvider] = currentApiKey;
            } else {
                delete this.apiKeys[this.currentProvider];
            }

            // Trigger event for other modules (like TAICS_Profile_Buttons) to pick up the changes
            $(document).trigger('taics_ai_settings_updated', {
                provider: this.currentProvider,
                model: currentModelFromDOM || '',
                apiKey: currentApiKey
            });

            console.log('TAICS AI Provider Select: Internal settings updated.', {provider: this.currentProvider, model: currentModelFromDOM});
        },
        // --- END MODIFICATION ---
        
        showNotification: function(message, type) {
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
                console.log(`${type.toUpperCase()}: ${message}`);
            }
        },

        getCurrentProvider: function() {
            return this.currentProvider;
        },
        
        getCurrentModel: function() {
            return $('#taics-ai-model').val();
        },
        
        getApiKey: function() {
            if (this.currentProvider === 'demo') {
                return '';
            }
            // --- MODIFICATION: Prioritize this.apiKeys for the current provider ---
            return this.apiKeys[this.currentProvider] || $('#taics-api-key').val().trim();
        },
        
        setProvider: function(provider) {
            $('#taics-ai-provider').val(provider).trigger('change');
        },
        
        setModel: function(model) {
            $('#taics-ai-model').val(model).trigger('change');
        },
        
        setApiKey: function(apiKey) {
            if (this.currentProvider !== 'demo') {
                $('#taics-api-key').val(apiKey);
                this.apiKeys[this.currentProvider] = apiKey;
                // Removed saveCurrentSettings() call here. Profile save will handle DB persistence.
            }
        },
        
        isDemoMode: function() {
            return this.currentProvider === 'demo';
        },
        
        isApiKeyRequired: function() {
            return this.currentProvider !== 'demo';
        },
        
        getConnectionStatus: function() {
            if (this.currentProvider === 'demo') {
                return 'demo';
            }

            const apiKey = this.getApiKey();
            if (!apiKey) {
                return 'disconnected';
            }
            
            return this.isValidApiKeyFormat(apiKey) ? 'connected' : 'error';
        },

        updateProviderAndModel: function(provider, model, apiKey = '') {
            this.isInitializing = true;

            this.currentProvider = provider;
            if (provider !== 'demo' && apiKey) {
                this.apiKeys[provider] = apiKey;
            } else {
                delete this.apiKeys[provider];
            }

            $('#taics-ai-provider').val(provider);
            $('#taics-api-key').val(apiKey);

            this.updateModelOptions(model);
            this.updateProviderDisplay();

            this.isInitializing = false;

            // --- START MODIFICATION ---
            // saveCurrentSettings() is now for internal state update and event triggering, not localStorage
            // We don't need to call it directly here after syncing with profile as profile is the source
            // this.saveCurrentSettings();
            $(document).trigger('taics_ai_settings_updated', {
                provider: this.currentProvider,
                model: model || '',
                apiKey: apiKey
            });
            $(document).trigger('taics_api_status_check');
            // --- END MODIFICATION ---
        },

        syncWithProfileData: function(profileData) {
            if (!profileData) {
                return;
            }

            // Reset AI Image toggle when profile loads (prevent race condition)
            if (window.TAICS_AI_Image_Toggle && typeof window.TAICS_AI_Image_Toggle.resetOnProfileLoad === 'function') {
                window.TAICS_AI_Image_Toggle.resetOnProfileLoad();
            }

            const aiSettings = profileData.ai_settings || {};
            const provider = aiSettings.ai_provider || 'google'; // Default to google if not set
            const model = aiSettings.ai_model || '';
            const apiKey = aiSettings.api_key || '';

            this.updateProviderAndModel(provider, model, apiKey);

            // Fetch models from API if API key is available (dynamic model loading)
            if (apiKey && provider !== 'demo') {
                setTimeout(() => {
                    this.fetchModelsFromAPI(provider, apiKey);
                }, 100); // Small delay to ensure UI is updated first
            }
        },

        /**
         * Update AI Image capability based on selected provider and model (v3.3.0)
         * Only OpenAI models support AI image generation via DALL-E 3
         */
        updateAIImageCapability: function(selectedModel) {
            // Check if AI Image toggle exists
            if (!$('#taics-ai-image-toggle').length) {
                return;
            }

            // OpenAI models that support AI image generation
            // All OpenAI models can use the same API key for DALL-E 3
            const imageCapableModels = [
                'gpt-4.1',        // GPT-4.1 (Latest 2025)
                'gpt-4.1-mini',   // GPT-4.1 Mini
                'gpt-4o',         // GPT-4o multimodal
                'gpt-4-turbo',    // GPT-4 Turbo
                'gpt-3.5-turbo'   // GPT-3.5 Turbo
            ];

            // Check if current provider is OpenAI
            const isOpenAI = this.currentProvider === 'openai';
            const supportsImages = isOpenAI && imageCapableModels.includes(selectedModel);

            // Get UI elements
            const $toggle = $('#taics-ai-image-toggle');
            const $capability = $('#taics-ai-image-capability');
            const $icon = $capability.find('.taics-capability-icon');
            const $text = $capability.find('.taics-capability-text');

            if (supportsImages) {
                // Enable toggle
                $toggle.prop('disabled', false);

                // Update capability message - supported
                $capability
                    .removeClass('not-supported')
                    .addClass('supported');

                $icon.text('✅');
                $text.text('This model supports AI image generation');

                // Enable toggle in AI Image module if exists
                if (window.TAICS_AI_Image_Toggle) {
                    window.TAICS_AI_Image_Toggle.enableToggle();
                }
            } else {
                // Disable toggle
                $toggle.prop('disabled', true);

                // Update capability message - not supported
                $capability
                    .removeClass('supported')
                    .addClass('not-supported');

                $icon.text('❌');
                $text.text('This model does NOT support AI image generation');

                // Disable toggle in AI Image module if exists
                if (window.TAICS_AI_Image_Toggle) {
                    window.TAICS_AI_Image_Toggle.disableToggle();
                }
            }
        },

        cleanup: function() {
            $('#taics-ai-provider').off('.taics-provider');
            $('#taics-ai-model').off('.taics-model');
            $('#taics-api-key').off('.taics-api');
            $('#taics-toggle-api-key').off('.taics-toggle');
            
            clearTimeout(this.saveTimeout);

            // --- START MODIFICATION ---
            // Remove listener for profile load events
            $(document).off('taics_profile_loaded.ai-provider');
            // --- END MODIFICATION ---
        }
    };

    $(document).ready(function() {
        TAICS_AI_Provider_Select.init();
    });
    window.TAICS_AI_Provider_Select = TAICS_AI_Provider_Select;

})(jQuery);