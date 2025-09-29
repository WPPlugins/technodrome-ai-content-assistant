/**
 * TAICS Dashboard Coordinator - Enhanced with License-Based Access Control
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.1
 */

(function($) {
    'use strict';

    function showNotification(message, type = 'info', duration) {
        if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showNotification === 'function') {
            window.TAICS_Notifications.showNotification(message, type);
        } else {
            console.log(`📢 ${type.toUpperCase()}: ${message}`);
        }
    }

    const TAICS_Dashboard = {
        
        currentTab: 'tab-generate',
        isInitialized: false,
        activeModules: {},
        licenseRestrictions: null,
        
        init: function() {
            if (this.isInitialized) return;
            
            console.log('TAICS Dashboard v2.0.1 initializing...');
            
            this.bindCoreEvents();
            this.loadCoreModules();
            this.initCurrentTab();
            this.isInitialized = true;
            
            console.log('TAICS Dashboard v2.0.1 initialized successfully');

            // Inicijalizuj licencno ograničavanje
            this.setupLicenseBasedAccessControl();
        },
        
        setupLicenseBasedAccessControl: function() {
            // Pozovi server da dohvati ograničenja
            this.fetchLicenseRestrictions((restrictions) => {
                this.licenseRestrictions = restrictions;
                this.applyRestrictions(restrictions);
            });
        },

        fetchLicenseRestrictions: function(callback) {
            // Proverava da li postoje potrebni podaci za AJAX
            if (!window.taicsData || !window.taicsData.ajax_url) {
                console.warn('TAICS: Missing AJAX data, using fallback restrictions');
                callback(this.getFallbackRestrictions());
                return;
            }

            $.ajax({
                url: window.taicsData.ajax_url,
                type: 'POST',
                data: {
                    action: 'taics_get_license_restrictions',
                    nonce: window.taicsData.nonce || window.taicsData.dashboard_nonce
                },
                success: function(response) {
                    if (response.success) {
                        console.log('License restrictions fetched successfully:', response.data);
                        callback(response.data);
                    } else {
                        console.error('Failed to fetch license restrictions:', response.data);
                        callback(this.getFallbackRestrictions());
                    }
                }.bind(this),
                error: function() {
                    console.error('AJAX error fetching license restrictions');
                    callback(this.getFallbackRestrictions());
                }.bind(this)
            });
        },

        getFallbackRestrictions: function() {
            // Fallback na free ograničenja ako AJAX ne radi
            return {
                plan: 'free',
                profiles_locked: [false, true, true, true, true, true],
                content_lengths_locked: {
                    long: true,
                    extended: true
                },
                templates_locked: [false, true, true, true, true, true],
                photo_positions_locked: {
                    1: true,
                    2: true,
                    3: true
                },
                generation_modes_locked: {
                    ai_with_rules: true,
                    rules_only: true
                },
                features_locked: {
                    content_rules: true,
                    web_sources: true,
                    schedule_publishing: true,
                    bulk_generation: true,
                    advanced_themes: true
                }
            };
        },

        applyRestrictions: function(restrictions) {
            console.log('Applying license restrictions:', restrictions);

            // Ensure core fields are always enabled regardless of plan
            const alwaysEnabledFields = [
                '#taics-content-title',
                '#taics-content-type',
                '#taics-default-tone', // <--- DODATO OVO POLJE
                '#taics-category-article',
                '#taics-language-select-input'
            ];
            $(alwaysEnabledFields.join(', ')).prop('disabled', false).removeClass('taics-field-locked');


            // GENERATE TAB - ograniči content length
            if (restrictions.content_lengths_locked) {
                if (restrictions.content_lengths_locked.long) {
                    $('#taics-content-length option[value="long"]').prop('disabled', true).addClass('taics-locked-option');
                }
                if (restrictions.content_lengths_locked.extended) {
                    $('#taics-content-length option[value="extended"]').prop('disabled', true).addClass('taics-locked-option');
                }
            }

            // GENERATE TAB - ograniči generation modes
            if (restrictions.generation_modes_locked) {
                if (restrictions.generation_modes_locked.ai_with_rules) {
                    $('#taics-generation-mode option[value="ai_with_rules"]').prop('disabled', true).addClass('taics-locked-option');
                }
                if (restrictions.generation_modes_locked.rules_only) {
                    $('#taics-generation-mode option[value="rules_only"]').prop('disabled', true).addClass('taics-locked-option');
                }
            }

            // CONTENT RULES TAB
            if (restrictions.features_locked.content_rules) {
                $('.taics-guidelines-editor, .taics-headings-editor, .taics-structure-name, .taics-structure-preview').prop('disabled', true).addClass('taics-field-locked');
            }
            if (restrictions.features_locked.web_sources) {
                $('.taics-websource-input, .taics-add-websource-btn').prop('disabled', true).addClass('taics-field-locked');
            }

            // LAYOUT TAB - ograniči templates
            if (restrictions.templates_locked) {
                restrictions.templates_locked.forEach((isLocked, index) => {
                    if (isLocked) {
                        $(`.taics-template-card[data-template="${index + 1}"]`).addClass('taics-locked-template');
                        $(`.taics-template-card[data-template="${index + 1}"] input[type="radio"]`).prop('disabled', true);
                    }
                });
            }

            // LAYOUT TAB - ograniči photo positions
            if (restrictions.photo_positions_locked) {
                Object.keys(restrictions.photo_positions_locked).forEach(position => {
                    if (restrictions.photo_positions_locked[position]) {
                        $(`.taics-position-card[data-position="${position}"]`).addClass('taics-locked-position');
                        $(`.taics-position-card[data-position="${position}"] button`).prop('disabled', true);
                    }
                });
            }

            // EXTRAS TAB
            if (restrictions.features_locked.schedule_publishing) {
                $('[data-feature="schedule_publishing"]').addClass('taics-locked-license').find('.taics-field, .taics-btn').prop('disabled', true);
            } else {
                $('[data-feature="schedule_publishing"]').removeClass('taics-locked-license').find('.taics-field, .taics-btn').prop('disabled', false);
            }
            if (restrictions.features_locked.bulk_generation) {
                $('#taics-bulk-generator').prop('disabled', true).addClass('taics-field-locked');
            }

            // FOOTER - ograniči profile dugmad
            if (restrictions.profiles_locked) {
                restrictions.profiles_locked.forEach((isLocked, index) => {
                    if (isLocked) {
                        $(`.taics-profile-btn-wide[data-profile="${index + 1}"]`).addClass('taics-locked-profile').prop('disabled', true);
                    }
                });
            }

            // Dodaj upgrade tooltips
            this.addUpgradeTooltips(restrictions);
        },

        addUpgradeTooltips: function(restrictions) {
            const upgradeMessage = 'Upgrade to PRO/PREMIUM to unlock this feature';
            
            // Dodaj tooltips na zaključana polja
            $('.taics-locked-option, .taics-field-locked, .taics-locked-template, .taics-locked-position, .taics-locked-profile').attr('title', upgradeMessage);
        },

        // Stare funkcije - zadržane za kompatibilnost
        lockContentRulesFields: function() {
            $('.taics-guidelines-editor, .taics-structure-name, .taics-structure-preview').prop('disabled', true).addClass('taics-field-locked');
            $('.taics-websources-input').prop('disabled', true).addClass('taics-field-locked');
            $('.taics-guidelines-editor, .taics-structure-name, .taics-structure-preview, .taics-websources-input').attr('title', 'Upgrade required');
        },

        unlockContentRulesFields: function(plan) {
            $('.taics-guidelines-editor, .taics-structure-name, .taics-structure-preview').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');

            if (plan === 'premium') {
                $('.taics-websources-input').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
            } else {
                $('.taics-websources-input').prop('disabled', true).addClass('taics-field-locked').attr('title', 'Upgrade required');
            }
        },

        lockLayoutTemplatesFields: function(level) {
            if (level === 'free') {
                $('.taics-template-selector option[value="2"], .taics-template-selector option[value="3"]').prop('disabled', true).addClass('taics-field-locked').attr('title', 'Upgrade required');
                $('.taics-template-selector option[value="4"], .taics-template-selector option[value="5"], .taics-template-selector option[value="6"]').prop('disabled', true).addClass('taics-field-locked').attr('title', 'Upgrade required');
                $('.taics-photo-upload-slot[data-slot="2"], .taics-photo-upload-slot[data-slot="3"]').addClass('taics-field-locked').attr('title', 'Upgrade required');
            } else if (level === 'pro') {
                $('.taics-template-selector option[value="4"], .taics-template-selector option[value="5"], .taics-template-selector option[value="6"]').prop('disabled', true).addClass('taics-field-locked').attr('title', 'Upgrade required');
                $('.taics-photo-upload-slot[data-slot="2"], .taics-photo-upload-slot[data-slot="3"]').addClass('taics-field-locked').attr('title', 'Upgrade required');
                $('.taics-template-selector option[value="2"], .taics-template-selector option[value="3"]').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
            }
        },

        unlockLayoutTemplatesFields: function() {
            $('.taics-template-selector option').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
            $('.taics-photo-upload-slot').removeClass('taics-field-locked').removeAttr('title');
        },

        lockExtrasFields: function(level) {
            if (level === 'free') {
                $('#taics-schedule-picker').prop('disabled', true).addClass('taics-field-locked').attr('title', 'Upgrade required');
                $('#taics-bulk-generator').prop('disabled', true).addClass('taics-field-locked').attr('title', 'Upgrade required');
            } else if (level === 'pro') {
                $('#taics-schedule-picker').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
                $('#taics-bulk-generator').prop('disabled', true).addClass('taics-field-locked').attr('title', 'Upgrade required');
            }
        },

        unlockExtrasFields: function() {
            $('#taics-schedule-picker').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
            $('#taics-bulk-generator').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
        },

        bindCoreEvents: function() {
            // Only handle tab navigation - everything else in modules
            $('.taics-tab-button').on('click.taics-dashboard', this.handleTabClick.bind(this));
            
            // Global keyboard shortcuts for tabs
            $(document).on('keydown.taics-dashboard', this.handleKeyboard.bind(this));
        },
        
        handleTabClick: function(e) {
            e.preventDefault();
            const tabId = $(e.currentTarget).data('tab');
            if (tabId) {
                this.switchTab(tabId);
            }
        },
        
        switchTab: function(tabId) {
            if (tabId === this.currentTab) return;
            // Cleanup current tab modules
            this.cleanupCurrentTab();
            
            // Update navigation
            $('.taics-tab-button').removeClass('active');
            $(`.taics-tab-button[data-tab="${tabId}"]`).addClass('active');
            
            // Update panels
            $('.taics-tab-panel').removeClass('active');
            $(`#${tabId}`).addClass('active');
            
            this.currentTab = tabId;
            this.initCurrentTab();
            
            // Pozovi licencno ograničavanje nakon što se tab učita
            setTimeout(() => {
                if (this.licenseRestrictions) {
                    this.applyRestrictions(this.licenseRestrictions);
                } else {
                    this.setupLicenseBasedAccessControl();
                }
            }, 100);

            console.log(`TAICS: Switched to tab ${tabId}`);
            
            // Trigger tab change event
            $(document).trigger('taics_tab_changed', [tabId]);
        },
        
        initCurrentTab: function() {
            // Initialize tab-specific modules based on current tab - CLEANED VERSION
            switch(this.currentTab) {
                case 'tab-generate':
                    this.initModule('TAICS_Add_Content_Title');
                    this.initModule('TAICS_Content_Type');
                    this.initModule('TAICS_Language_Select');
                    this.initModule('TAICS_Content_Length');
                    this.initModule('TAICS_Category_Article');
                    this.initModule('TAICS_Generation_Mode');
                    this.initModule('TAICS_Default_Tone');
                    this.initModule('TAICS_AI_Provider_Select');
                    break;
                    
                case 'tab-content-rules':
                    this.initModule('TAICS_Headings_Editor');
                    this.initModule('TAICS_Guidelines_Editor');
                    this.initModule('TAICS_Websources_Input');
                    break;
                    
                case 'tab-layout':
                    this.initModule('TAICS_Template_Selector');
                    this.initModule('TAICS_Photo_Positions');
                    this.initModule('TAICS_Advanced_Template');
                    break;
                    
                case 'tab-extras':
                    this.initModule('TAICS_Schedule_Picker');
                    // this.initModule('TAICS_Bulk_Generator');
                    break;
                    
                case 'tab-history':
                    this.initModule('TAICS_History_LoadMore');
                    break;
            }
        },
        
        loadCoreModules: function() {
            // Core modules that are always active (header & footer)
            setTimeout(() => {
                this.initModule('TAICS_Notifications');
                this.initModule('TAICS_API_Status');
                this.initModule('TAICS_Generate_Button');
                this.initModule('TAICS_Dark_Mode_Toggle');
                this.initModule('TAICS_Publish_Toggle');
                this.initModule('TAICS_Save_Button');
                this.initModule('TAICS_Profile_Buttons');
            }, 50);
        },
        
        initModule: function(moduleName) {
            try {
                if (window[moduleName] && typeof window[moduleName].init === 'function') {
                    if (!this.activeModules[moduleName]) {
                        // Cleanup first if method exists
                        if (typeof window[moduleName].cleanup === 'function') {
                            window[moduleName].cleanup();
                        }
                        
                        window[moduleName].init();
                        this.activeModules[moduleName] = true;
                        console.log(`TAICS: Initialized ${moduleName}`);
                    } else {
                        console.log(`TAICS: Module ${moduleName} already active`);
                    }
                } else {
                    console.warn(`TAICS: Module ${moduleName} not found or missing init method`);
                }
            } catch (error) {
                console.error(`TAICS: Error initializing ${moduleName}:`, error);
            }
        },
        
        cleanupCurrentTab: function() {
            // Cleanup tab-specific modules if they have cleanup methods
            const tabModules = this.getTabModules(this.currentTab);
            
            tabModules.forEach(moduleName => {
                if (this.activeModules[moduleName] && window[moduleName] && 
                    typeof window[moduleName].cleanup === 'function') {
                    try {
                        window[moduleName].cleanup();
                        this.activeModules[moduleName] = false;
                        console.log(`TAICS: Cleaned up ${moduleName}`);
                    } catch (error) {
                        console.error(`TAICS: Error cleaning up ${moduleName}:`, error);
                    }
                }
            });
        },
        
        getTabModules: function(tabId) {
            const moduleMap = {
                'tab-generate': [
                    'TAICS_Add_Content_Title',
                    'TAICS_Content_Type',
                    'TAICS_Language_Select',
                    'TAICS_Content_Length',
                    'TAICS_Category_Article',
                    'TAICS_Generation_Mode',
                    'TAICS_Default_Tone',
                    'TAICS_AI_Provider_Select'
                ],
                'tab-content-rules': [
                    'TAICS_Headings_Editor',
                    'TAICS_Guidelines_Editor',
                    'TAICS_Websources_Input'
                ],
                'tab-layout': [
                    'TAICS_Template_Selector',
                    'TAICS_Photo_Positions',
                    'TAICS_Advanced_Template'
                ],
                'tab-extras': [
                    'TAICS_Schedule_Picker',
                    // 'TAICS_Bulk_Generator'
                ],
                'tab-history': [
                    'TAICS_History_LoadMore'
                ]
            };
            
            return moduleMap[tabId] || [];
        },
        
        handleKeyboard: function(e) {
            // Ctrl/Cmd + Number for quick tab switching
            if ((e.ctrlKey || e.metaKey) && e.key >= '1' && e.key <= '5') {
                e.preventDefault();
                const tabs = ['tab-generate', 'tab-content-rules', 'tab-layout', 'tab-extras', 'tab-history'];
                const tabIndex = parseInt(e.key) - 1;
                if (tabs[tabIndex]) {
                    this.switchTab(tabs[tabIndex]);
                }
            }
        },
        
        // Public API methods for modules
        getCurrentTab: function() {
            return this.currentTab;
        },
        
        isModuleActive: function(moduleName) {
            return !!this.activeModules[moduleName];
        },
        
        reloadCurrentTab: function() {
            this.cleanupCurrentTab();
            this.initCurrentTab();
            
            // Ponovo primeni ograničenja
            setTimeout(() => {
                if (this.licenseRestrictions) {
                    this.applyRestrictions(this.licenseRestrictions);
                } else {
                    this.setupLicenseBasedAccessControl();
                }
            }, 100);
        },

        // Method to refresh license restrictions (pozovi kada se license promeni)
        refreshLicenseRestrictions: function() {
            this.setupLicenseBasedAccessControl();
        },

        // Check if feature is available based on current license
        hasFeatureAccess: function(feature, value = null) {
            if (!this.licenseRestrictions) {
                return false; // Default to restricted if no license data
            }

            switch (feature) {
                case 'profile':
                    return !this.licenseRestrictions.profiles_locked[value - 1];
                case 'content_length':
                    return !this.licenseRestrictions.content_lengths_locked[value];
                case 'template':
                    return !this.licenseRestrictions.templates_locked[value - 1];
                case 'photo_position':
                    return !this.licenseRestrictions.photo_positions_locked[value];
                case 'generation_mode':
                    return !this.licenseRestrictions.generation_modes_locked[value];
                default:
                    return !this.licenseRestrictions.features_locked[feature];
            }
        },

        // Use new notification system wrapper
        showNotification: function(message, type, duration) {
            showNotification(message, type, duration);
        },
        
        cleanup: function() {
            $('.taics-tab-button').off('click.taics-dashboard');
            $(document).off('keydown.taics-dashboard');
            
            // Cleanup all active modules
            Object.keys(this.activeModules).forEach(moduleName => {
                if (this.activeModules[moduleName] && window[moduleName] && 
                    typeof window[moduleName].cleanup === 'function') {
                    try {
                        window[moduleName].cleanup();
                    } catch (error) {
                        console.error(`Error cleaning up ${moduleName}:`, error);
                    }
                }
            });
            
            this.activeModules = {};
            this.isInitialized = false;
        }
    };

    /**
     * TAICS Web Sources Input Functionality
     * Manages dynamic addition/removal of web source input fields.
     *
     * @package TAICS_Content_Assistant
     * @version 2.0.0
     */
    const TAICS_Websources_Input = {
        init: function() {
            this.$container = $('#taics-websources-container');
            if (this.$container.length === 0) return;

            this.bindEvents();
            if (this.$container.find('.taics-websource-input-wrapper').length === 0) {
                this.addWebsourceInput();
            }
            console.log('TAICS Websources Input module initialized');
        },

        bindEvents: function() {
            this.$container.on('click.taics-websources', '.taics-add-websource-btn', this.addWebsourceInput.bind(this));
            this.$container.on('click.taics-websources', '.taics-remove-websource-btn', this.removeWebsourceInput.bind(this));
            this.$container.on('input.taics-websources change.taics-websources', '.taics-websource-input', this.handleChange.bind(this));
        },

        handleChange: function() {
            const sources = this.collectWebSources();
            $(document).trigger('taics_websources_changed', [sources]);
        },

        addWebsourceInput: function() {
            // Check license permission
            if (window.TAICS_Dashboard && !window.TAICS_Dashboard.hasFeatureAccess('web_sources')) {
                window.TAICS_Dashboard.showNotification('Web sources feature requires PREMIUM license', 'warning');
                return;
            }

            const currentInputs = this.$container.find('.taics-websource-input-wrapper').length;
            const maxInputs = 5;

            if (currentInputs >= maxInputs) {
                if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                    window.TAICS_Dashboard.showNotification(`Maximum ${maxInputs} web sources allowed.`, 'warning');
                } else {
                    console.warn(`Maximum ${maxInputs} web sources allowed.`);
                }
                return;
            }

            const inputHtml = `
                <div class="taics-websource-input-wrapper">
                    <input type="url" class="taics-field taics-websource-input" placeholder="e.g., https://example.com/source-article">
                    <button type="button" class="taics-btn taics-remove-websource-btn">🗑️</button>
                </div>
            `;
            const $newInput = $(inputHtml).appendTo(this.$container.find('.taics-websources-list'));

            this.updateRemoveButtonsVisibility();
            console.log('Added new websource input');
        },

        removeWebsourceInput: function(e) {
            $(e.currentTarget).closest('.taics-websource-input-wrapper').remove();
            this.handleChange();
            this.updateRemoveButtonsVisibility();
            console.log('Removed websource input');
        },

        updateRemoveButtonsVisibility: function() {
            const numInputs = this.$container.find('.taics-websource-input-wrapper').length;
            if (numInputs <= 1) {
                this.$container.find('.taics-remove-websource-btn').hide();
            } else {
                this.$container.find('.taics-remove-websource-btn').show();
            }
        },

        collectWebSources: function() {
            const sources = [];
            this.$container.find('.taics-websource-input').each(function() {
                const value = $(this).val().trim();
                if (value) {
                    sources.push(value);
                }
            });
            return sources;
        },

        setValue: function(sourcesArray) {
            this.$container.find('.taics-websources-list').empty();
            if (Array.isArray(sourcesArray) && sourcesArray.length > 0) {
                sourcesArray.forEach(source => {
                    const inputHtml = `
                        <div class="taics-websource-input-wrapper">
                            <input type="url" class="taics-field taics-websource-input" value="${source}" placeholder="e.g., https://example.com/source-article">
                            <button type="button" class="taics-btn taics-remove-websource-btn">🗑️</button>
                        </div>
                    `;
                    this.$container.find('.taics-websources-list').append(inputHtml);
                });
            } else {
                this.addWebsourceInput();
            }
            this.updateRemoveButtonsVisibility();
            this.handleChange();
            console.log('Web sources set programmatically');
        },

        getValue: function() {
            return this.collectWebSources();
        },

        cleanup: function() {
            if (this.$container) {
                this.$container.off('.taics-websources');
            }
            console.log('TAICS Websources Input module cleaned up');
        }
    };

    /**
     * TAICS Photo Positions Functionality
     * Handles image selection, upload, and removal for template photo slots.
     *
     * @package TAICS_Content_Assistant
     * @version 2.0.0
     */
    const TAICS_Photo_Positions = {
        mediaUploader: null,
        activePosition: null,
        selectedPhotos: {},
        availableSlots: [],

        init: function() {
            this.$container = $('#tab-layout');
            this.$photoPositionsGrid = this.$container.find('.taics-positions-grid');
            if (this.$container.length === 0 || this.$photoPositionsGrid.length === 0) return;

            this.bindEvents();
            this.loadInitialState();
            console.log('TAICS Photo Positions module initialized');
        },

        bindEvents: function() {
            this.$container.on('click.taics-photo-positions', '.taics-btn-media', this.handleMediaSelect.bind(this));
            this.$container.on('click.taics-photo-positions', '.taics-btn-upload', this.handleMediaSelect.bind(this));
            this.$container.on('click.taics-photo-positions', '.taics-btn-remove', this.handleRemoveImage.bind(this));

            $(document).on('taics_template_changed.photo-positions', this.handleTemplateChanged.bind(this));
            $(document).on('taics_profile_loaded.photo-positions', this.handleProfileLoaded.bind(this));
        },

        loadInitialState: function() {
            const initialPhotosData = window.taicsData && window.taicsData.layout_template_photos ? window.taicsData.layout_template_photos : {};
            for (const pos in initialPhotosData) {
                this.selectedPhotos[pos] = initialPhotosData[pos];
                this.updateImagePreview(pos, initialPhotosData[pos].url, initialPhotosData[pos].alt);
            }

            if (window.TAICS_Template_Selector && typeof window.TAICS_Template_Selector.getValue === 'function') {
                const initialTemplateId = window.TAICS_Template_Selector.getValue();
                this.updateAvailableSlots(initialTemplateId);
            } else {
                this.updateAvailableSlots('1');
            }
            this.updateStatus();
        },

        handleProfileLoaded: function(e, profileData) {
            this.selectedPhotos = {};
            if (profileData.layout_template && profileData.layout_template.photos) {
                profileData.layout_template.photos.forEach(photo => {
                    this.selectedPhotos[photo.slot] = {id: photo.id, url: photo.url, alt: photo.alt};
                    this.updateImagePreview(photo.slot, photo.url, photo.alt);
                });
            }
            this.$photoPositionsGrid.find('.taics-position-card').each((index, element) => {
                const pos = $(element).data('position');
                if (!this.selectedPhotos[pos]) {
                    this.clearImagePreview(pos);
                }
            });
            this.updateStatus();
        },

        handleTemplateChanged: function(e, templateId) {
            this.updateAvailableSlots(templateId);
            this.updateStatus();
            console.log('Photo Positions: Reacting to template change. Available slots:', this.availableSlots);
        },

        updateAvailableSlots: function(templateId) {
            const $templateCard = this.$container.find(`.taics-template-card[data-template="${templateId}"]`);
            const numPhotos = $templateCard.data('photos') || 0;

            this.availableSlots = [];
            for (let i = 1; i <= numPhotos; i++) {
                // Check license access for each position
                if (window.TAICS_Dashboard && window.TAICS_Dashboard.hasFeatureAccess('photo_position', i)) {
                    this.availableSlots.push(i);
                }
            }

            this.updateUIForPlanAndTemplate();

            for (const pos in this.selectedPhotos) {
                if (!this.availableSlots.includes(parseInt(pos))) {
                    delete this.selectedPhotos[pos];
                    this.clearImagePreview(pos);
                }
            }
        },

        updateUIForPlanAndTemplate: function() {
            this.$photoPositionsGrid.find('.taics-position-card').each((index, element) => {
                const $card = $(element);
                const position = $card.data('position');
                const $mediaBtn = $card.find('.taics-btn-media');
                const $uploadBtn = $card.find('.taics-btn-upload');
                const $removeBtn = $card.find('.taics-btn-remove');

                // Check license access for this position
                const isDisabled = !(window.TAICS_Dashboard && window.TAICS_Dashboard.hasFeatureAccess('photo_position', position));

                $mediaBtn.prop('disabled', isDisabled);
                $uploadBtn.prop('disabled', isDisabled);
                $removeBtn.prop('disabled', isDisabled || !this.selectedPhotos[position]);

                $card.toggleClass('taics-locked-position', isDisabled);
                $card.find('.taics-plan-badge').toggleClass('taics-hidden', !isDisabled);

                if (isDisabled && this.selectedPhotos[position]) {
                    delete this.selectedPhotos[position];
                    this.clearImagePreview(position);
                }
            });

            this.updateStatus();
        },

        handleMediaSelect: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            this.activePosition = parseInt($button.data('position'));
            const position = this.activePosition;

            // Check license access
            if (window.TAICS_Dashboard && !window.TAICS_Dashboard.hasFeatureAccess('photo_position', position)) {
                window.TAICS_Dashboard.showNotification('This photo position requires PRO/PREMIUM license', 'error');
                return;
            }

            if (this.mediaUploader) {
                this.mediaUploader.open();
                return;
            }

            const self = this;

            this.mediaUploader = wp.media.frames.file_frame = wp.media({
                title: 'Choose Image for Position ' + this.activePosition,
                button: {
                    text: 'Select Image'
                },
                multiple: false
            });

            this.mediaUploader.on('select', function() {
                const attachment = self.mediaUploader.state().get('selection').first().toJSON();
                self.setImage(self.activePosition, attachment.id, attachment.url, attachment.alt);
            });

            this.mediaUploader.open();
        },

        handleRemoveImage: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            const position = parseInt($button.data('position'));

            // Check license access
            if (window.TAICS_Dashboard && !window.TAICS_Dashboard.hasFeatureAccess('photo_position', position)) {
                window.TAICS_Dashboard.showNotification('This photo position requires PRO/PREMIUM license', 'error');
                return;
            }

            this.removeImage(position);
            this.showNotification('Image removed from position ' + position, 'info');
        },

        setImage: function(position, attachmentId, imageUrl, imageAlt = '') {
            this.selectedPhotos[position] = {
                id: attachmentId,
                url: imageUrl,
                alt: imageAlt
            };
            this.updateImagePreview(position, imageUrl, imageAlt);
            this.updateStatus();
            $(document).trigger('taics_photos_changed', [this.selectedPhotos]);
            console.log(`Image set for position ${position}: ${imageUrl}`);
        },

        removeImage: function(position) {
            delete this.selectedPhotos[position];
            this.clearImagePreview(position);
            this.updateStatus();
            $(document).trigger('taics_photos_changed', [this.selectedPhotos]);
            console.log(`Image removed from position ${position}`);
        },

        updateImagePreview: function(position, imageUrl, imageAlt) {
            const $card = this.$photoPositionsGrid.find(`.taics-position-card[data-position="${position}"]`);
            const $previewDiv = $card.find('.taics-image-preview');
            $previewDiv.empty();
            $(`<img>`).attr('src', imageUrl).attr('alt', imageAlt).addClass('taics-selected-image').appendTo($previewDiv);
        },

        clearImagePreview: function(position) {
            const $card = this.$photoPositionsGrid.find(`.taics-position-card[data-position="${position}"]`);
            const $previewDiv = $card.find('.taics-image-preview');
            $previewDiv.empty();
            $(`<div class="taics-empty-preview">🖼️ <span>Click to select image</span></div>`).appendTo($previewDiv);
        },

        updateStatus: function() {
            const selectedCount = Object.keys(this.selectedPhotos).length;
            const requiredCount = this.availableSlots.length;

            $('#taics-images-selected').text(selectedCount);
            $('#taics-images-required').text(requiredCount);

            const $templateStatus = $('#taics-template-status');
            if (selectedCount >= requiredCount) {
                $templateStatus.text('Ready').removeClass('taics-status-warning taics-status-error').addClass('taics-status-ready');
            } else if (requiredCount > 0) {
                $templateStatus.text('Needs Images').removeClass('taics-status-ready taics-status-error').addClass('taics-status-warning');
            } else {
                $templateStatus.text('No Images Required').removeClass('taics-status-warning taics-status-error').addClass('taics-status-ready');
            }
        },

        showNotification: function(message, type) {
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
                console.warn(`${type.toUpperCase()}: ${message}`);
            }
        },

        getValue: function() {
            return Object.keys(this.selectedPhotos).map(key => ({
                slot: parseInt(key),
                id: this.selectedPhotos[key].id,
                url: this.selectedPhotos[key].url,
                alt: this.selectedPhotos[key].alt
            }));
        },

        setValue: function(photosArray) {
            this.selectedPhotos = {};
            this.$photoPositionsGrid.find('.taics-image-preview').each((index, element) => {
                this.clearImagePreview($(element).closest('.taics-position-card').data('position'));
            });

            if (Array.isArray(photosArray)) {
                photosArray.forEach(photo => {
                    if (photo.slot && photo.url) {
                        this.selectedPhotos[photo.slot] = {id: photo.id, url: photo.url, alt: photo.alt || ''};
                        this.updateImagePreview(photo.slot, photo.url, photo.alt || '');
                    }
                });
            }
            this.updateStatus();
            $(document).trigger('taics_photos_changed', [this.selectedPhotos]);
            console.log('Photos set programmatically from profile.');
        },

        cleanup: function() {
            if (this.$container) {
                this.$container.off('.taics-photo-positions');
            }
            $(document).off('.photo-positions');
            this.mediaUploader = null;
            this.activePosition = null;
            this.selectedPhotos = {};
            this.availableSlots = [];
            console.log('TAICS Photo Positions module cleaned up');
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        // Small delay to ensure all scripts are loaded
        setTimeout(function() {
            TAICS_Dashboard.init();
            TAICS_Websources_Input.init(); // <--- OBRIŠITE OVU LINIJU
        }, 100);

        // Small delay to ensure TAICS_Dashboard and TAICS_Template_Selector are initialized
        setTimeout(function() {
            TAICS_Photo_Positions.init();
        }, 200);
    });

    // Expose to global scope
    window.TAICS_Dashboard = TAICS_Dashboard;
    window.TAICS_Websources_Input = TAICS_Websources_Input;
    window.TAICS_Photo_Positions = TAICS_Photo_Positions;
})(jQuery);