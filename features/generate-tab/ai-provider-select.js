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
        
        currentProvider: '',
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
            if (this.currentProvider && $('#taics-ai-provider').length) {
                // Update model options with newly loaded models
                this.updateModelOptions();
                this.bindEvents(); // Just rebind events on tab switch
                this.isInitializing = false;
                return;
            }

            // Initial state follows the current DOM selection until Profile 1 loads.
            this.currentProvider = $('#taics-ai-provider').val() || 'google';
            this.updateModelOptions();
            this.updateProviderDisplay(); // Update API key section visibility
            this.bindEvents();
            this.isInitializing = false;
        },
        
        /**
         * v5.0.0: Reload the model list for the currently selected provider,
         * keeping the user's current choice when it still exists.
         */
        handleRefreshModels: function(e) {
            if (e) {
                e.preventDefault();
            }

            const $button = $('#taics-refresh-models');
            const previousModel = $('#taics-ai-model').val();

            $button.addClass('is-spinning').prop('disabled', true);

            this.loadModels();
            this.updateModelOptions();

            if (previousModel && $('#taics-ai-model option[value="' + previousModel + '"]').length) {
                $('#taics-ai-model').val(previousModel);
            }

            this.updateAIImageCapability($('#taics-ai-model').val());

            setTimeout(function() {
                $button.removeClass('is-spinning').prop('disabled', false);
            }, 400);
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

            // v5.0.0: refresh the model list for the current provider
            $('#taics-refresh-models').off('click.taics-refresh');
            $('#taics-refresh-models').on('click.taics-refresh', this.handleRefreshModels.bind(this));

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

        normalizeLegacySelection: function(provider, model) {
            const normalized = {
                provider: provider || $('#taics-ai-provider').val() || 'google',
                model: model || ''
            };
            const legacyProviderMap = {};

            if (legacyProviderMap[normalized.provider]) {
                normalized.provider = legacyProviderMap[normalized.provider];
            }

            const legacyModelMap = {
                openai: {
                    // v5.0.0: the key was repeated 12 times - in JavaScript only the
                    // last one survived, so 11 of them never did anything. One entry
                    // each is all that was ever needed.
                    'legacy-openai': 'gpt-5.6-luna',
                    'legacy-openai-reasoning': 'gpt-5.6-luna',
                    'legacy-glm': 'glm-5.1',
                    // v5.0.0: Sol and Terra are no longer offered - Luna is the
                    // cheapest GPT-5.6 and uses low reasoning effort. Move any saved
                    // profile still holding them so the dropdown is not left blank.
                    'gpt-5.6-sol': 'gpt-5.6-luna',
                    'gpt-5.6-terra': 'gpt-5.6-luna'
                },
                anthropic: {
                    'legacy-claude': 'claude-sonnet-5',
                    'legacy-claude': 'claude-sonnet-5',
                    'legacy-claude': 'claude-sonnet-5',
                    'claude-3-5-haiku-20241022': 'claude-haiku-4-5-20251001',
                    'legacy-claude': 'claude-sonnet-5',
                    'legacy-claude': 'claude-sonnet-5',
                    'claude-3-haiku-20240307': 'claude-haiku-4-5-20251001'
                },
                google: {
                    'gemini-3.1-pro-preview': 'gemini-3.5-flash',
                    'gemini-3.1-flash-lite': 'gemini-3.1-flash-lite',
                    'gemini-3-flash': 'gemini-3.5-flash',
                    'gemini-3-pro': 'gemini-3.5-flash',
                    'gemini-3-flash-lite': 'gemini-3.1-flash-lite',
                    'gemini-2.0-pro': 'gemini-2.5-pro',
                    'gemini-2.0-flash': 'gemini-3.5-flash',
                    'gemini-2.0-flash-lite': 'gemini-3.1-flash-lite',
                    'gemini-1.5-pro': 'gemini-2.5-pro',
                    'gemini-1.5-flash': 'gemini-3.5-flash'
                },
                deepseek: {
                    'deepseek-v4-pro': 'deepseek-chat',
                    'deepseek-v4-flash': 'deepseek-chat',
                    'deepseek-v3.2': 'deepseek-chat',
                    'deepseek-v3': 'deepseek-chat',
                    'deepseek-r1': 'deepseek-chat',
                    'deepseek-reasoner': 'deepseek-chat'
                },
                cohere: {
                    'command-r-plus-08-2024': 'command-r-plus',
                    'command-r-08-2024': 'command-r',
                    'command-light': 'command-a-03-2025',
                    'command-nightly': 'command-a-03-2025'
                },
                together: {
                    'meta-llama/Llama-4-Maverick-17B-Instruct': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'meta-llama/Llama-4-Scout-17B-Instruct': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'nvidia/Llama-3.1-Nemotron-70B-Instruct': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'deepseek-ai/DeepSeek-V3': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'Qwen/Qwen3-72B-Instruct': 'Qwen/Qwen3.7-Max',
                    'Qwen/Qwen2.5-7B-Instruct': 'Qwen/Qwen3.7-Max',
                    'mistralai/Mixtral-8x22B-Instruct-v0.1': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'mistralai/Mistral-7B-Instruct-v0.3': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'databricks/dbrx-instruct': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'meta-llama/llama-4-scout-17b-16e-instruct': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'meta-llama/llama-4-maverick-17b-128e-instruct': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'llama-3.3-70b-versatile': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'llama-3.3-70b-specdec': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'llama-3.1-8b-instant': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'gemma2-9b-it': 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
                    'qwen-2.5-72b': 'Qwen/Qwen3.7-Max',
                    'mixtral-8x7b-32768': 'meta-llama/Llama-3.3-70B-Instruct-Turbo'
                },
                mistral: {
                    'mistral-large-2411': 'mistral-large-2512',
                    'ministral-8b-2512': 'ministral-14b-2512',
                    'ministral-3b-2512': 'ministral-14b-2512',
                    'codestral-2501': 'mistral-small-latest',
                    'ministral-8b-latest': 'ministral-14b-2512',
                    'ministral-3b-latest': 'ministral-14b-2512',
                    'open-mistral-nemo': 'mistral-small-latest'
                }
            };

            const providerModels = this.models[normalized.provider] || [];
            const providerHasModel = providerModels.some(entry => entry.id === normalized.model);

            if (!providerHasModel) {
                const mappedModel = legacyModelMap[normalized.provider] && legacyModelMap[normalized.provider][normalized.model];
                normalized.model = mappedModel || '';
            }

            return normalized;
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
                together: {
                    name: 'Together AI',
                    link: 'https://www.together.ai/settings/keys'
                },
                mistral: {
                    name: 'Mistral AI',
                    link: 'https://console.mistral.ai/keys'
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
                together: (key) => /^[a-f0-9]{32,}$/i.test(key) || /^[a-zA-Z0-9]{50,}$/.test(key),
                mistral: /^[a-zA-Z0-9]{32,}$/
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
                (window.taicsDebugLog || function(){} )('TAICS: syncWithProfileData - no profile data provided');
                return;
            }

            // Reset AI Image toggle when profile loads (prevent race condition)
            if (window.TAICS_AI_Image_Toggle && typeof window.TAICS_AI_Image_Toggle.resetOnProfileLoad === 'function') {
                window.TAICS_AI_Image_Toggle.resetOnProfileLoad();
            }

            const aiSettings = profileData.ai_settings || {};
            const originalProvider = aiSettings.ai_provider || $('#taics-ai-provider').val() || 'google';
            const normalized = this.normalizeLegacySelection(originalProvider, aiSettings.ai_model || '');
            const provider = normalized.provider;
            const model = normalized.model;
            const apiKey = originalProvider !== provider ? '' : (aiSettings.api_key || '');
            
            // DVT v4.0.5.2: Log API key loading for debugging
            (window.taicsDebugLog || function(){} )('TAICS: syncWithProfileData - API Key from profile: ' + (apiKey ? apiKey.substring(0, 10) + '...' : 'EMPTY'));
            
            this.updateProviderAndModel(provider, model, apiKey);

            // v4.2.0: Removed API model fetching - using hardcoded lists only
        },

        /**
         * Update AI Image capability based on the selected provider (v5.0.0)
         *
         * Image support is now decided per PROVIDER, not per model: OpenAI draws
         * via the Responses API image_generation tool and Gemini via native image
         * output, so any model from those providers can produce an image in Auto
         * mode. The old per-model whitelist went stale every time a model shipped.
         */
        updateAIImageCapability: function(selectedModel) {
            // Check if AI Image toggle exists (it lives in the Content Rules tab)
            if (!$('#taics-ai-image-toggle').length) {
                return;
            }

            const imageCapabilities = {
                openai: {
                    capable: true,
                    message: 'OpenAI can draw the image with the same model that writes the article, or with a dedicated GPT Image model'
                },
                anthropic: {
                    capable: false,
                    message: 'Anthropic Claude currently does not support image generation'
                },
                google: {
                    capable: true,
                    message: 'Gemini returns images natively — use Auto mode'
                },
                deepseek: {
                    capable: false,
                    message: 'DeepSeek models do not support image generation'
                },
                cohere: {
                    capable: false,
                    message: 'Cohere models do not support image generation'
                },
                together: {
                    capable: false,
                    message: 'Together AI models are kept here only for text article generation'
                },
                mistral: {
                    capable: false,
                    message: 'Mistral models do not support image generation'
                }
            };

            const providerCapabilities = imageCapabilities[this.currentProvider] || { capable: false, message: 'Image generation not supported' };
            const supportsImages = providerCapabilities.capable === true;

            // Keep the option fields in step with the provider (quality field,
            // Gemini's Auto-only model list)
            if (window.TAICS_AI_Image_Toggle && typeof window.TAICS_AI_Image_Toggle.syncQualityVisibility === 'function') {
                window.TAICS_AI_Image_Toggle.syncQualityVisibility();
            }

            // Get UI elements
            const $toggle = $('#taics-ai-image-toggle');
            const $capability = $('#taics-ai-image-capability');
            const $icon = $capability.find('.taics-capability-icon');
            const $text = $capability.find('.taics-capability-text');

            const $caption = $toggle.closest('.taics-model-image-line').find('.taics-ai-image-caption');

            if (supportsImages) {
                // Enable toggle
                $toggle.prop('disabled', false);

                // v5.0.0: green ring = this provider CAN make images. The ring is
                // independent of the on/off state, so the user sees availability
                // even while the switch is still off.
                $toggle.addClass('taics-image-available').removeClass('taics-image-unavailable');
                $caption.addClass('is-available').removeClass('is-unavailable');

                // Update capability message - supported
                $capability
                    .removeClass('not-supported')
                    .addClass('supported')
                    .prop('title', providerCapabilities.message); // v3.5.0: Add tooltip

                $icon.text('✅');
                $text.text('This provider can generate images alongside the article');
                $toggle.prop('title', 'Enable AI-generated images for this article'); // v3.5.0: Tooltip on toggle


                // Enable toggle in AI Image module if exists
                if (window.TAICS_AI_Image_Toggle) {
                    window.TAICS_AI_Image_Toggle.enableToggle();
                }

            } else {
                // Disable toggle
                $toggle.prop('disabled', true);

                // v5.0.0: red ring + grey track = locked, nothing to switch on
                $toggle.addClass('taics-image-unavailable').removeClass('taics-image-available');
                $caption.addClass('is-unavailable').removeClass('is-available');

                // Update capability message - not supported
                $capability
                    .removeClass('supported')
                    .addClass('not-supported')
                    .prop('title', providerCapabilities.message); // v3.5.0: Add tooltip explaining why

                $icon.text('❌');
                $text.text('This provider does NOT support AI image generation');
                $toggle.prop('title', 'Image generation not available for this provider'); // v3.5.0: Tooltip on toggle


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




