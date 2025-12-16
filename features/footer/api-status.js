(function($) {
    'use strict';

    const TAICS_API_Status = {
        isInitialized: false,
        statusElement: null,
        statusDot: null,
        checkInterval: null,
        lastCheckedApiKey: '',
        lastValidStatus: '',
        isValidating: false,

        init: function() {
            if (this.isInitialized) {
                console.log('TAICS API Status already initialized, skipping...');
                return;
            }
            
            console.log('Initializing API Status module');
            
            // Cache DOM elements
            this.statusElement = $('#taics-status-text');
            this.statusDot = $('#taics-status-dot');
            
            // Bind events
            this.bindEvents();
            
            // Start monitoring provider changes
            this.startMonitoring();
            
            this.isInitialized = true;
            console.log('API Status module initialized successfully');
        },

        bindEvents: function() {
            const self = this;
            
            // Manual refresh button
            const btn = document.getElementById('taics-api-status-btn');
            if (btn) {
                btn.removeEventListener('click', this.refresh.bind(this));
                btn.addEventListener('click', this.refresh.bind(this));
            }
            
            // Listen for AI provider changes
            $(document).on('change', '#taics-ai-provider', function() {
                setTimeout(() => self.checkCurrentProvider(), 200);
            });
            
            $(document).on('change', '#taics-ai-model', function() {
                setTimeout(() => self.checkCurrentProvider(), 200);
            });
            
            $(document).on('input blur', '#taics-api-key', function() {
                setTimeout(() => self.checkCurrentProvider(), 300);
            });
            
            // Listen for provider module events if available
            $(document).on('taics_provider_changed.api-status', () => {
                setTimeout(() => self.checkCurrentProvider(), 100);
            });

            $(document).on('taics_model_changed.api-status', () => {
                setTimeout(() => self.checkCurrentProvider(), 100);
            });
        },

        startMonitoring: function() {
            const self = this;
            
            // Initial check
            setTimeout(() => {
                self.checkCurrentProvider();
            }, 500);
            
            // Periodic check every 3 seconds
            this.checkInterval = setInterval(() => {
                self.checkCurrentProvider();
            }, 3000);
        },

        checkCurrentProvider: function() {
            // Get current values directly from DOM
            const provider = $('#taics-ai-provider').val() || 'demo';
            const apiKey = $('#taics-api-key').val() || '';

            let status = 'disconnected';
            let displayText = 'Disconnected';

            if (provider === 'demo') {
                status = 'demo';
                displayText = 'Demo Mode';
                this.lastCheckedApiKey = ''; // Reset for demo mode
                this.setStatus(status, displayText);
            } else if (apiKey && apiKey.trim().length > 10) {
                // Only validate if API key has changed OR we haven't validated yet
                const keyChanged = apiKey !== this.lastCheckedApiKey;

                // First check basic format validation
                if (this.validateApiKeyFormat(provider, apiKey)) {
                    // Format is valid
                    if (keyChanged && !this.isValidating) {
                        // Only call API validation if key changed and we're not already validating
                        console.log('TAICS API Status: Key changed, performing API validation');
                        this.lastCheckedApiKey = apiKey;
                        this.validateApiKeyWithAPI(provider, apiKey);
                        return; // Will update status via AJAX callback
                    } else if (!keyChanged && this.lastValidStatus === 'connected') {
                        // Key hasn't changed and was previously valid, skip re-validation
                        status = 'connected';
                        displayText = this.getProviderDisplayName(provider) + ' Ready';
                        this.setStatus(status, displayText);
                    } else if (this.isValidating) {
                        // Still validating, don't update
                        return;
                    } else {
                        // First check, need to validate
                        this.validateApiKeyWithAPI(provider, apiKey);
                        return;
                    }
                } else {
                    status = 'error';
                    displayText = 'Invalid API Key Format';
                    this.setStatus(status, displayText);
                }
            } else {
                status = 'disconnected';
                displayText = 'No API Key';
                this.lastCheckedApiKey = ''; // Reset when no key
                this.setStatus(status, displayText);
            }
        },

        /**
         * Validate API key by attempting to fetch models from the API
         * Real validation is better than just format checking
         */
        validateApiKeyWithAPI: function(provider, apiKey) {
            const self = this;
            // Get nonce from global taics_license object (set by header.php)
            const nonce = (window.taics_license && window.taics_license.nonce) ? window.taics_license.nonce : '';

            console.log('TAICS API Status: validateApiKeyWithAPI called for provider:', provider);
            console.log('TAICS API Status: Nonce available:', !!nonce);

            if (!nonce) {
                console.warn('TAICS API Status: Nonce not available, using format validation only');
                // Fall back to format validation
                if (this.validateApiKeyFormat(provider, apiKey)) {
                    this.lastValidStatus = 'connected';
                    this.setStatus('connected', this.getProviderDisplayName(provider) + ' Ready');
                } else {
                    this.lastValidStatus = 'error';
                    this.setStatus('error', 'Invalid API Key Format');
                }
                return;
            }

            // Mark that we're validating
            this.isValidating = true;

            // Show checking status while validating
            this.setStatus('checking', 'Validating...');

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
                    console.log('TAICS API Status: AJAX success response:', response);
                    self.isValidating = false; // Mark validation complete

                    if (response.success && response.data && response.data.models) {
                        // API call successful, key is valid
                        self.lastValidStatus = 'connected';
                        self.setStatus('connected', self.getProviderDisplayName(provider) + ' Ready');
                    } else {
                        // API returned error
                        console.warn('TAICS API Status: API returned error or empty models:', response);
                        self.lastValidStatus = 'error';
                        self.setStatus('error', 'Invalid API Key');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('TAICS API Status: AJAX error - status:', status, 'error:', error);
                    self.isValidating = false; // Mark validation complete
                    // AJAX error - fall back to format validation result
                    self.lastValidStatus = 'error';
                    self.setStatus('error', 'Could not verify API key');
                }
            });
        },

        validateApiKeyFormat: function(provider, apiKey) {
            const formats = {
                // OpenAI: sk- prefix, allows alphanumeric, hyphen, underscore (48+ chars after prefix)
                openai: /^sk-[a-zA-Z0-9_-]{48,}$/,
                // Anthropic: sk-ant- prefix, allows alphanumeric, hyphen, underscore (95+ chars total)
                anthropic: /^sk-ant-[a-zA-Z0-9_-]{95,}$/,
                // Google: Alphanumeric, hyphen, underscore (20+ chars)
                google: /^[A-Za-z0-9_-]{20,}$/,
                // DeepSeek: sk- prefix, allows alphanumeric, hyphen, underscore (48+ chars after prefix)
                deepseek: /^sk-[a-zA-Z0-9_-]{48,}$/,
                // Cohere: Alphanumeric only (30+ chars)
                cohere: /^[A-Za-z0-9]{30,}$/
            };

            if (!formats[provider]) {
                return apiKey.length > 10; // Basic length check for unknown providers
            }

            return formats[provider].test(apiKey);
        },

        getProviderDisplayName: function(provider) {
            const names = {
                demo: 'Demo',
                openai: 'OpenAI',
                anthropic: 'Claude',
                google: 'Gemini',
                deepseek: 'DeepSeek',
                cohere: 'Cohere'
            };
            
            return names[provider] || provider.charAt(0).toUpperCase() + provider.slice(1);
        },

        refresh: function() {
            console.log('API Status refresh clicked');
            this.setStatus('checking', 'Checking...');
            
            // Add visual feedback
            const refreshIcon = $('#taics-status-refresh');
            refreshIcon.addClass('fa-spin');
            
            setTimeout(() => {
                this.checkCurrentProvider();
                refreshIcon.removeClass('fa-spin');
            }, 1000);
        },

        setStatus: function(status, customText = null) {
            const statusTextMap = {
                demo: 'Demo Mode',
                ready: 'Ready',
                checking: 'Checking...',
                connected: 'Connected', 
                disconnected: 'No API Key',
                error: 'Invalid Key'
            };
            
            const statusClassMap = {
                demo: 'taics-api-status-yellow',
                ready: 'taics-api-status-green',
                checking: 'taics-api-status-yellow',
                connected: 'taics-api-status-green',
                disconnected: 'taics-api-status-red',
                error: 'taics-api-status-red'
            };
            
            // Use custom text if provided, otherwise use default
            const displayText = customText || statusTextMap[status] || 'Unknown';
            
            if (this.statusElement && this.statusElement.length) {
                this.statusElement.text(displayText);
            }
            
            // Update dot color
            if (this.statusDot && this.statusDot.length) {
                this.statusDot.removeClass('taics-status-dot-green taics-status-dot-yellow taics-status-dot-red');
                const dotClass = statusClassMap[status] ? statusClassMap[status].replace('taics-api-status-', 'taics-status-dot-') : 'taics-status-dot-red';
                this.statusDot.addClass(dotClass);
            }
            
            // Update button background
            const $btn = $('#taics-api-status-btn');
            if ($btn.length) {
                $btn.removeClass('taics-api-status-green taics-api-status-yellow taics-api-status-red');
                $btn.addClass(statusClassMap[status] || 'taics-api-status-red');
            }
        },

        cleanup: function() {
            const btn = document.getElementById('taics-api-status-btn');
            if (btn) {
                btn.removeEventListener('click', this.refresh.bind(this));
            }
            
            $(document).off('.api-status');
            $(document).off('change', '#taics-ai-provider');
            $(document).off('change', '#taics-ai-model');
            $(document).off('input blur', '#taics-api-key');
            
            if (this.checkInterval) {
                clearInterval(this.checkInterval);
                this.checkInterval = null;
            }
            
            this.isInitialized = false;
            console.log('API Status module cleaned up');
        }
    };

    // Export immediately to global scope
    window.TAICS_API_Status = TAICS_API_Status;

    // Initialize when document is ready
    $(document).ready(function() {
        setTimeout(function() {
            if (!TAICS_API_Status.isInitialized) {
                TAICS_API_Status.init();
            }
        }, 300);
    });

})(jQuery);