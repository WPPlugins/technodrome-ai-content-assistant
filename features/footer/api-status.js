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
                return;
            }
            
            
            // Cache DOM elements
            this.statusElement = $('#taics-status-text');
            this.statusDot = $('#taics-status-dot');
            
            // Bind events
            this.bindEvents();
            
            // Start monitoring provider changes
            this.startMonitoring();
            $(document).on('taics_api_status_check.api-status', () => this.checkCurrentProvider());
            
            this.isInitialized = true;
        },

        bindEvents: function() {
            const self = this;
            
            // Manual refresh button
            $('#taics-api-status-btn, #taics-check-model').off('.api-status').on('click.api-status', this.refresh.bind(this));
            
            // Listen for AI provider changes
            $(document).on('change.api-status', '#taics-ai-provider', function() {
                setTimeout(() => self.checkCurrentProvider(), 200);
            });
            
            $(document).on('change.api-status', '#taics-ai-model', function() {
                setTimeout(() => self.checkCurrentProvider(), 200);
            });
            
            $(document).on('input.api-status blur.api-status', '#taics-api-key', function() {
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

        selection: function() {
            return JSON.stringify([$('#taics-ai-provider').val(), $('#taics-ai-model').val(), $('#taics-api-key').val()]);
        },

        checkCurrentProvider: function() {
            if (this.isValidating) return;
            if ($('#taics-ai-provider').val() === 'demo') {
                this.setStatus('demo');
            } else if (!$('#taics-api-key').val()?.trim()) {
                this.setStatus('disconnected');
            } else if (this.checked === this.selection()) {
                this.setStatus(this.checkedStatus, this.checkedMessage);
            } else {
                this.setStatus('checking', 'Key entered · Click to check');
            }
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
            const provider = $('#taics-ai-provider').val();
            const api_key = $('#taics-api-key').val()?.trim();
            if (!provider || provider === 'demo' || !api_key || this.isValidating) {
                this.checkCurrentProvider();
                return;
            }
            const selection = this.selection();
            this.checked = '';
            this.isValidating = true;
            this.setStatus('checking', 'Checking models…');
            $('#taics-refresh-models').prop('disabled', true).addClass('is-spinning');
            $.ajax({
                url: window.taicsData.ajax_url, method: 'POST', timeout: 25000,
                data: {action: 'taics_get_available_models', nonce: window.taicsData.nonce, provider, api_key}
            }).done(response => {
                if (this.selection() !== selection) return;
                const found = response.data?.api_valid && response.data.models?.some(m => m.id === $('#taics-ai-model').val());
                this.checked = selection;
                this.checkedStatus = found ? 'connected' : 'error';
                this.checkedMessage = found ? 'Model listed by provider' : 'Model not verified';
                const names = response.data?.models?.map(m => m.id).join(', ');
                window.TAICS_Notifications?.show(names ? 'Listed article models: ' + names : 'No models verified. Check the key and account access.', found ? 'success' : 'warning');
            }).fail(() => {
                this.checked = selection;
                this.checkedStatus = 'error';
                this.checkedMessage = 'Could not verify models';
            }).always(() => {
                this.isValidating = false;
                $('#taics-refresh-models').prop('disabled', false).removeClass('is-spinning');
                this.checkCurrentProvider();
            });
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
            $('#taics-api-status-btn, #taics-check-model').off('.api-status');
            $(document).off('.api-status');
            
            if (this.checkInterval) {
                clearInterval(this.checkInterval);
                this.checkInterval = null;
            }
            
            this.isInitialized = false;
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