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
                    return;
            }

            console.log('TAICS AI Provider Select: INITIALIZING v3.5.1');
            this.isInitializing = true;

            // v3.5.1 FIX: Always load hardcoded models first
            // These are the latest models updated to Dec 2025
            this.loadModels();

            // Check if already initialized - don't reset provider on tab switch
            if (this.currentProvider && this.currentProvider !== 'google' && $('#taics-ai-provider').length) {
                console.log('TAICS AI Provider Select: Already initialized with provider:', this.currentProvider);
                // v3.5.1: Update model options with newly loaded models
                this.updateModelOptions();
                this.bindEvents(); // Just rebind events on tab switch
                this.isInitializing = false;
                return;
            }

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
                    {id: "gpt-5.2", name: "GPT-5.2 (Latest)", description: "Flagship model with advanced reasoning & coding (Dec 2025)"},
                    {id: "gpt-5.1", name: "GPT-5.1", description: "Advanced reasoning and coding"},
                    {id: "gpt-4.1-mini", name: "GPT-4.1 Mini (Affordable)", description: "Cost-effective model for general tasks - still widely used"},
                    {id: "gpt-4.1", name: "GPT-4.1", description: "Latest generation of GPT-4"},
                    {id: "gpt-4o", name: "GPT-4o (Latest)", description: "Multimodal flagship model with images & vision"},
                    {id: "gpt-4-turbo", name: "GPT-4 Turbo", description: "High-performance with extended context"},
                    {id: "gpt-4", name: "GPT-4", description: "Previous generation stable model"},
                    {id: "gpt-3.5-turbo", name: "GPT-3.5 Turbo", description: "Fast & affordable classic model"},
                    {id: "o3", name: "O3 (Advanced Reasoning)", description: "Latest advanced reasoning model"},
                    {id: "o1", name: "O1", description: "Advanced reasoning for complex problems"},
                    {id: "dall-e-3", name: "DALL-E 3 (Images)", description: "Generate high-quality images from text"}
                ],
                anthropic: [
                    {id: "claude-opus-4-5-20251101", name: "Claude Opus 4.5 (Latest)", description: "Most powerful reasoning & complex tasks (Dec 2025)"},
                    {id: "claude-sonnet-4-5-20250929", name: "Claude Sonnet 4.5", description: "Best balance of speed, intelligence & cost"},
                    {id: "claude-haiku-4-5-20251001", name: "Claude Haiku 4.5", description: "Fastest & most compact model"},
                    {id: "claude-3-5-sonnet-20241022", name: "Claude 3.5 Sonnet (Previous)", description: "Previous generation stable model"},
                    {id: "claude-3-5-haiku-20241022", name: "Claude 3.5 Haiku (Previous)", description: "Previous generation fast model"}
                ],
                google: [
                    {id: "gemini-3-pro", name: "Gemini 3 Pro (Latest)", description: "Latest generation with advanced reasoning (Dec 2025)"},
                    {id: "gemini-2.5-pro", name: "Gemini 2.5 Pro", description: "Advanced reasoning & multimodal processing"},
                    {id: "gemini-2.5-flash", name: "Gemini 2.5 Flash", description: "Ultra-fast multimodal with extended context"},
                    {id: "gemini-2.5-flash-lite", name: "Gemini 2.5 Flash Lite", description: "Lightweight fast model for simple tasks"},
                    {id: "gemini-2.0-flash", name: "Gemini 2.0 Flash (Previous)", description: "Fast multimodal processing"},
                    {id: "gemini-2.0-flash-lite", name: "Gemini 2.0 Flash Lite (Previous)", description: "Lightweight previous generation"},
                    {id: "gemini-1.5-pro", name: "Gemini 1.5 Pro", description: "Large context window model (older)"},
                    {id: "gemini-1.5-flash", name: "Gemini 1.5 Flash", description: "Fast variant (older)"}
                ],
                deepseek: [
                    {id: "deepseek-v3.5", name: "DeepSeek V3.5 (Latest)", description: "Latest general purpose model"},
                    {id: "deepseek-v3.2", name: "DeepSeek V3.2", description: "Improved general purpose model"},
                    {id: "deepseek-v3", name: "DeepSeek V3", description: "Flagship general purpose model"},
                    {id: "deepseek-r1", name: "DeepSeek R1", description: "Advanced reasoning at low cost"},
                    {id: "deepseek-r1-distill", name: "DeepSeek R1 Distill", description: "Distilled reasoning model"}
                ],
                cohere: [
                    {id: "command-a-03-2025", name: "Command A 03 (Latest)", description: "Latest advanced reasoning model"},
                    {id: "command-r-plus", name: "Command R+ (Previous)", description: "Previous generation high capability"},
                    {id: "command-r", name: "Command R", description: "General conversation model"},
                    {id: "command-light", name: "Command Light", description: "Fast & lightweight option"},
                    {id: "command-nightly", name: "Command Nightly", description: "Experimental features"}
                ],
                groq: [
                    {id: "llama-3.3-70b-versatile", name: "Llama 3.3 70B Versatile", description: "Fastest ultra-high performance model"},
                    {id: "qwen-qwq-32b-preview", name: "Qwen QWQ 32B (Latest)", description: "Latest reasoning model"},
                    {id: "qwen-2.5-coder-32b", name: "Qwen 2.5 Coder 32B", description: "Code generation specialist"},
                    {id: "qwen-2.5-32b", name: "Qwen 2.5 32B", description: "General purpose model"},
                    {id: "deepseek-r1-distill-llama-70b", name: "DeepSeek R1 Distill Llama 70B", description: "Reasoning capabilities"},
                    {id: "mixtral-8x7b-32768", name: "Mixtral 8x7B", description: "Expert mixture model"}
                ],
                together: [
                    // OpenAI models via Together AI
                    {id: "openai/gpt-4-turbo", name: "GPT-4 Turbo (via Together)", description: "OpenAI model available through Together"},
                    {id: "openai/gpt-3.5-turbo", name: "GPT-3.5 Turbo (via Together)", description: "Cost-effective OpenAI model"},
                    // Google Gemini via Together AI (if available)
                    {id: "google/gemini-pro", name: "Gemini Pro (via Together)", description: "Google model through Together"},
                    // Latest efficient models
                    {id: "nvidia/nemotron-3-nano", name: "Nvidia Nemotron 3 Nano (Latest)", description: "Latest efficient model from Nvidia"},
                    // Llama models
                    {id: "meta-llama/Meta-Llama-3.1-405B-Instruct", name: "Llama 3.1 405B", description: "Largest most powerful open model"},
                    {id: "meta-llama/Meta-Llama-3.1-70B-Instruct", name: "Llama 3.1 70B", description: "High-performance balanced model"},
                    {id: "meta-llama/Meta-Llama-3.1-8B-Instruct", name: "Llama 3.1 8B", description: "Fast lightweight model"},
                    // Qwen models (Chinese - latest and most used)
                    {id: "Qwen/Qwen2.5-72B-Instruct", name: "Qwen 2.5 72B (Latest Chinese)", description: "Latest Qwen multilingual model"},
                    {id: "Qwen/Qwen2-72B-Instruct", name: "Qwen 2 72B", description: "Previous Qwen generation"},
                    // DeepSeek models (Chinese - advanced and cost-effective)
                    {id: "deepseek-ai/DeepSeek-V3", name: "DeepSeek V3 (Latest)", description: "Latest DeepSeek general purpose"},
                    {id: "deepseek-ai/DeepSeek-R1", name: "DeepSeek R1", description: "Advanced reasoning model at low cost"},
                    {id: "deepseek-ai/DeepSeek-Coder", name: "DeepSeek Coder", description: "Specialized for code generation"}
                ],
                mistral: [
                    {id: "mistral-large-latest", name: "Mistral Large (Latest)", description: "Premier high-performance model"},
                    {id: "mistral-small-latest", name: "Mistral Small (Latest)", description: "Efficient general purpose model"},
                    {id: "codestral-latest", name: "Codestral (Latest)", description: "Specialized for code generation"},
                    {id: "mistral-nemo", name: "Mistral Nemo", description: "Advanced efficient model"},
                    {id: "ministral-3b-latest", name: "Ministral 3B (Latest)", description: "Smallest ultra-fast model"},
                    {id: "ministral-8b-latest", name: "Ministral 8B (Latest)", description: "Lightweight but capable"}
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
            $(document).on('taics_profile_loaded.ai-provider', (_, profileNumber) => {
                // Use setTimeout to ensure TAICS_Profile_Buttons.profiles is fully updated
                setTimeout(() => {
                    const profileData = window.TAICS_Profile_Buttons.profiles[profileNumber];
                    if (profileData) {
                        this.syncWithProfileData(profileData);
                    }
                }, 50);
            });
            // --- END MODIFICATION ---

            // Clear model cache button (v3.5.1)
            $('#taics-clear-model-cache').off('click.taics-cache');
            $('#taics-clear-model-cache').on('click.taics-cache', this.handleClearCache.bind(this));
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
            const currentModel = modelSelect.val(); // Get current model before clearing
            
            modelSelect.empty();

            const modelsForProvider = this.models[this.currentProvider];

            if (modelsForProvider && modelsForProvider.length > 0) {
                modelsForProvider.forEach(model => {
                    const option = $(`<option value="${model.id}" title="${model.description}">${model.name}</option>`);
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
                return;
            }

            const self = this;
            // Get nonce from global taics_license object (set by header.php)
            const nonce = (window.taics_license && window.taics_license.nonce) ? window.taics_license.nonce : '';

            if (!nonce) {
                self.showNotification('Using built-in model list for ' + provider, 'info');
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
                    // v3.5.1: ALWAYS use API models when API returns valid response
                    // API models are the source of truth for what's actually available
                    // Even if fewer than hardcoded, they're what this API key can access
                    if (response.success && response.data && response.data.models && response.data.models.length > 0) {
                        self.models[provider] = response.data.models;
                        self.updateModelOptions();
                        const cacheMsg = response.data.cached ? ' (cached)' : ' (fresh)';
                        self.showNotification('Updated model list from ' + provider + cacheMsg, 'success');
                        console.log('TAICS: Using API models for ' + provider + ', count: ' + response.data.models.length);
                    } else {
                        // Keep hardcoded models only on actual API error/failure
                        console.log('TAICS: API returned no models for ' + provider + ', using built-in models');
                        self.showNotification('Using built-in model list for ' + provider, 'info');
                    }
                },
                error: function() {
                    // Fallback to hardcoded models on AJAX error only
                    console.log('TAICS: API error for ' + provider + ', using built-in models');
                    self.showNotification('Using built-in model list for ' + provider, 'info');
                }
            });
        },

        /**
         * Handle Clear Model Cache button click
         * Clears all provider model caches via AJAX
         *
         * @since 3.5.1
         */
        handleClearCache: function() {
            const self = this;
            // Get nonce from footer object (set by footer.php)
            const nonce = (window.taics_footer && window.taics_footer.nonce) ? window.taics_footer.nonce : '';

            if (!nonce) {
                self.showNotification('Security error: Missing nonce', 'error');
                return;
            }

            // Show loading state
            const $btn = $('#taics-clear-model-cache');
            if (!$btn.length) {
                return; // Button doesn't exist
            }

            const originalText = $btn.text();
            $btn.prop('disabled', true).text('CLEARING...');

            $.ajax({
                url: ajaxurl || '/wp-admin/admin-ajax.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'taics_clear_model_cache',
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        self.showNotification('Model cache cleared! Reloading models...', 'success');

                        // Reload models for current provider
                        if (self.currentProvider && self.currentProvider !== 'demo') {
                            const apiKey = $('#taics-api-key').val();
                            if (apiKey) {
                                // Force refresh from API
                                self.fetchModelsFromAPI(self.currentProvider, apiKey);
                            } else {
                                // Just reload hardcoded models
                                self.loadModels();
                                self.updateModelOptions();
                            }
                        }
                    } else {
                        const errorMsg = (response.data && response.data.message) ? response.data.message : 'Unknown error';
                        self.showNotification('Error clearing cache: ' + errorMsg, 'error');
                    }

                    // Restore button
                    $btn.prop('disabled', false).text(originalText);
                },
                error: function(_, __, error) {
                    self.showNotification('AJAX error: ' + error, 'error');
                    $btn.prop('disabled', false).text(originalText);
                }
            });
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
            $('#taics-ai-model').val(model || '');
            $('#taics-api-key').val(apiKey);

            // CRITICAL FIX: Load models FIRST before updating options with saved model
            // Previously, updateModelOptions(model) was called before loadModels(),
            // causing the model list to be empty and defaulting to first model
            this.loadModels();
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
            // v3.5.0: Enhanced image support detection for all providers
            // Check if AI Image toggle exists
            if (!$('#taics-ai-image-toggle').length) {
                return;
            }

            // Define image-capable models per provider
            // v3.5.0: Expanded support beyond OpenAI
            const imageCapabilities = {
                openai: {
                    capable: ['gpt-4.1', 'gpt-4.1-mini', 'gpt-4o', 'gpt-4-turbo', 'gpt-3.5-turbo'],
                    message: 'OpenAI GPT models can generate images with DALL-E 3'
                },
                anthropic: {
                    capable: [], // Claude does not generate images yet
                    message: 'Anthropic Claude currently does not support image generation'
                },
                google: {
                    capable: ['gemini-2.5-pro', 'gemini-2.0-flash'], // Only Gemini 2.x supports images
                    message: 'Gemini 2.x models support multimodal image generation'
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
                    capable: ['meta-llama/Meta-Llama-3.1-405B-Instruct'], // Limited image support through Together
                    message: 'This model may support image generation through Together AI'
                },
                mistral: {
                    capable: [], // Mistral does not support image generation
                    message: 'Mistral models do not support image generation'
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

                console.log('TAICS: AI Image enabled for', this.currentProvider, ':', selectedModel);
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

                console.log('TAICS: AI Image disabled for', this.currentProvider, ':', selectedModel);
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