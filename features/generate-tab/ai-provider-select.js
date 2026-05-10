/**
 * TAICS AI Provider Select Handler - Hardcoded Models Only
 * 
 * @package TAICS_Content_Assistant
 * @version 4.2.0
 * 
 * v4.2.0: Removed online API model fetching - uses hardcoded lists only
 * Models updated to February 2026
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
                    return;
            }

            this.isInitializing = true;

            // v4.2.0: Load hardcoded models (no API calls)
            this.loadModels();

            // Check if already initialized - don't reset provider on tab switch
            if (this.currentProvider && this.currentProvider !== 'google' && $('#taics-ai-provider').length) {
                // Update model options with newly loaded models
                this.updateModelOptions();
                this.bindEvents(); // Just rebind events on tab switch
                this.isInitializing = false;
                return;
            }

            // Set default provider and update UI accordingly
            this.currentProvider = 'google'; // Default provider
            $('#taics-ai-provider').val(this.currentProvider); // Ensure UI reflects default
            this.updateModelOptions(); // Update models for the default provider
            this.updateProviderDisplay(); // Update API key section visibility
            this.bindEvents();
            this.isInitializing = false;
        },
        
        loadModels: function() {
            // v4.2.0: Single source of truth — modeli dolaze iz TAICS_Model_Manager
            // preko wp_localize_script (videti technodrome-ai-content-assistant.php).
            // Eliminisana je hardcoded duplikacija od ~110 linija.
            if (typeof TAICS_MODELS !== 'undefined' && TAICS_MODELS) {
                this.models = TAICS_MODELS;
            } else {
                // Fallback: ako TAICS_MODELS nije lokalizovan, prazno
                console.warn('TAICS: TAICS_MODELS nije dostupan. Proveriti wp_localize_script u glavnom plugin fajlu.');
                this.models = {};
            }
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

            // Listen for profile load events to sync AI settings
            $(document).on('taics_profile_loaded.ai-provider', (_, profileNumber) => {
                // Use setTimeout to ensure TAICS_Profile_Buttons.profiles is fully updated
                setTimeout(() => {
                    const profileData = window.TAICS_Profile_Buttons.profiles[profileNumber];
                    if (profileData) {
                        this.syncWithProfileData(profileData);
                    }
                }, 50);
            });

            // v4.2.0: Removed clear model cache button - no longer needed
        },
        
        // Removed loadSavedSettings() - no longer needed as settings come from profile
        loadSavedSettings: function() {
            // This function is no longer active. All settings should come from profile data.
        },
        
        handleProviderChange: function(e) {
            this.currentProvider = $(e.target).val();

            const apiKeyForNewProvider = this.apiKeys[this.currentProvider] || '';
            $('#taics-api-key').val(apiKeyForNewProvider);

            this.updateModelOptions();
            this.updateProviderDisplay();

            // v4.2.0: Removed API model fetching - using hardcoded lists only

            // Update AI Image capability when provider changes (v3.3.0)
            const selectedModel = $('#taics-ai-model').val();
            this.updateAIImageCapability(selectedModel);

            $(document).trigger('taics_provider_changed', [this.currentProvider]);
            $(document).trigger('taics_api_status_check');
        },
        
        handleModelChange: function(e) {
            const selectedModel = $(e.target).val();
            this.updateModelDescription(selectedModel);

            // Update AI Image capability detection (v3.3.0)
            this.updateAIImageCapability(selectedModel);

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
                // v4.2.0: Removed API model fetching - using hardcoded lists only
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
            // Hide API key related fields
            $('.taics-api-field').hide();
            $('#taics-api-key-section').hide();
            $('#taics-get-api-section').hide();
            
            // Show demo info if exists
            $('.taics-demo-info').show();
            
            // Update provider info for demo
            this.updateProviderInfo();
            
        },
        
        showApiMode: function() {
            // Show API key related fields
            $('.taics-api-field').show();
            $('#taics-api-key-section').show();
            $('#taics-get-api-section').show();
            
            // Hide demo info
            $('.taics-demo-info').hide();
            
        },
        
        updateModelOptions: function(selectedModelId = null) {
            const modelSelect = $('#taics-ai-model');
            const currentModel = modelSelect.val(); // Get current model before clearing
            
            modelSelect.empty();

            const modelsForProvider = this.models[this.currentProvider];

            if (modelsForProvider && modelsForProvider.length > 0) {
                modelsForProvider.forEach(model => {
                    const desc = model.description || model.name || '';
                    const option = $(`<option value="${model.id}" title="${desc}">${model.name}</option>`);
                    modelSelect.append(option);
                });

                // CRITICAL FIX: When called without a specific model (e.g., from init() on tab switch),
                // preserve the CURRENT model instead of resetting to first
                if (selectedModelId && typeof selectedModelId === 'string' && modelSelect.find(`option[value="${selectedModelId}"]`).length) {
                    modelSelect.val(selectedModelId);
                } else if (!selectedModelId && currentModel && modelSelect.find(`option[value="${currentModel}"]`).length) {
                    // Preserve current model when no specific model requested
                    modelSelect.val(currentModel);
                } else if (selectedModelId) {
                    // Fallback to first model only if explicitly requested model not found
                    modelSelect.prop('selectedIndex', 0);
                } else {
                    // No model specified and no current model - use first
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
                    descElement.text(model.description || model.name || '');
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
                },
                groq: {
                    name: 'Groq',
                    link: 'https://console.groq.com/keys'
                },
                together: {
                    name: 'Together AI',
                    link: 'https://www.together.ai/settings/keys'
                },
                mistral: {
                    name: 'Mistral AI',
                    link: 'https://console.mistral.ai/keys'
                },
                glm: {
                    name: 'GLM (Zhipu AI)',
                    link: 'https://open.bigmodel.cn'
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
                return true;
            }

            const apiKey = this.getApiKey();
            if (!apiKey) {
                return false;
            }

            const isValid = this.isValidApiKeyFormat(apiKey);
            return isValid;
        },

        isValidApiKeyFormat: function(apiKey) {
            // v3.5.0 FIXED: More flexible regex patterns for various key formats
            const anthropicCheck = function(key) {
                // Support both old and new Anthropic key formats
                return /^sk-ant-[a-zA-Z0-9_\-]{30,}$/.test(key) || /^sk-ant-[a-zA-Z0-9]+$/.test(key);
            };

            const deepseekCheck = function(key) {
                // Support both standard and variant DeepSeek formats
                return /^sk-[a-zA-Z0-9]{48,}$/.test(key) || /^sk-[a-zA-Z0-9_\-]{40,}$/.test(key);
            };

            const formats = {
                openai: /^sk-[a-zA-Z0-9]{48,}$/,
                anthropic: anthropicCheck,
                google: /^[A-Za-z0-9_\-]{20,}$/,
                deepseek: deepseekCheck,
                cohere: /^[a-zA-Z0-9\-_]{30,}$/,
                groq: /^[a-zA-Z0-9_\-]{20,}$/,
                together: (key) => /^[a-f0-9]{32,}$/i.test(key) || /^[a-zA-Z0-9]{50,}$/.test(key),
                mistral: /^[a-zA-Z0-9]{32,}$/,
                glm: /^[a-zA-Z0-9_\-]{30,}$/
            };

            const format = formats[this.currentProvider];
            if (!format) return true; // Unknown provider, allow anything

            // Handle both function and regex formats
            if (typeof format === 'function') {
                return format(apiKey);
            }
            return format.test(apiKey);
        },
        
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

        },
        
        showNotification: function(message, type) {
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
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
            // Prioritize this.apiKeys for the current provider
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
            $('#taics-ai-model').val(model || '');
            $('#taics-api-key').val(apiKey);

            // CRITICAL FIX: Load models FIRST before updating options with saved model
            this.loadModels();
            this.updateModelOptions(model);
            this.updateProviderDisplay();

            this.isInitializing = false;

            $(document).trigger('taics_ai_settings_updated', {
                provider: this.currentProvider,
                model: model || '',
                apiKey: apiKey
            });
            $(document).trigger('taics_api_status_check');
        },

        syncWithProfileData: function(profileData) {
            if (!profileData) {
                console.log('TAICS: syncWithProfileData - no profile data provided');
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
            
            // DVT v4.0.5.2: Log API key loading for debugging
            console.log('TAICS: syncWithProfileData - API Key from profile: ' + (apiKey ? apiKey.substring(0, 10) + '...' : 'EMPTY'));
            
            this.updateProviderAndModel(provider, model, apiKey);

            // v4.2.0: Removed API model fetching - using hardcoded lists only
        },

        /**
         * Update AI Image capability based on selected provider and model (v3.3.0)
         * Only OpenAI models support AI image generation via DALL-E 3
         */
        updateAIImageCapability: function(selectedModel) {
            // v3.5.0: Enhanced image support detection for all providers
            // Check if AI Image toggle exists
            if (!$('#taics-ai-image-toggle').length) {
                return;
            }

            // Define image-capable models per provider
            // v3.5.0: Expanded support beyond OpenAI
            const imageCapabilities = {
                openai: {
                    capable: ['gpt-5.2', 'gpt-5.2-pro', 'gpt-5.2-mini', 'gpt-5.1', 'gpt-5.1-pro', 'gpt-5.1-mini', 'gpt-4o-mini'],
                    message: 'OpenAI GPT models can generate images with DALL-E 3'
                },
                anthropic: {
                    capable: [], // Claude does not generate images yet
                    message: 'Anthropic Claude currently does not support image generation'
                },
                google: {
                    capable: ['gemini-3-pro', 'gemini-3-flash', 'gemini-2.5-pro', 'gemini-2.5-flash'], // Gemini 2.x/3.x supports images
                    message: 'Gemini 2.x/3.x models support multimodal image generation'
                },
                deepseek: {
                    capable: [], // DeepSeek does not support image generation
                    message: 'DeepSeek models do not support image generation'
                },
                cohere: {
                    capable: [], // Cohere does not support image generation
                    message: 'Cohere models do not support image generation'
                },
                groq: {
                    capable: [], // Groq focuses on inference speed, not image generation
                    message: 'Groq models do not support image generation'
                },
                together: {
                    capable: ['meta-llama/Llama-4-Maverick-17B-Instruct'], // Limited image support through Together
                    message: 'This model may support image generation through Together AI'
                },
                mistral: {
                    capable: [], // Mistral does not support image generation
                    message: 'Mistral models do not support image generation'
                },
                glm: {
                    capable: [], // GLM does not support image generation yet
                    message: 'GLM models do not support image generation'
                }
            };

            // Get provider capabilities
            const providerCapabilities = imageCapabilities[this.currentProvider] || { capable: [], message: 'Image generation not supported' };
            const supportsImages = providerCapabilities.capable.includes(selectedModel);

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
                    .addClass('supported')
                    .prop('title', providerCapabilities.message); // v3.5.0: Add tooltip

                $icon.text('✅');
                $text.text('This model supports AI image generation');
                $toggle.prop('title', 'Enable AI-generated images for this article'); // v3.5.0: Tooltip on toggle

                // Show visual indicator
                $toggle.css('opacity', '1');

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
                    .addClass('not-supported')
                    .prop('title', providerCapabilities.message); // v3.5.0: Add tooltip explaining why

                $icon.text('❌');
                $text.text('This model does NOT support AI image generation');
                $toggle.prop('title', 'Image generation not available for this model'); // v3.5.0: Tooltip on toggle

                // Show visual indicator of disabled state
                $toggle.css('opacity', '0.5');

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

            // Remove listener for profile load events
            $(document).off('taics_profile_loaded.ai-provider');
        }
    };

    $(document).ready(function() {
        TAICS_AI_Provider_Select.init();
    });
    window.TAICS_AI_Provider_Select = TAICS_AI_Provider_Select;

})(jQuery);
