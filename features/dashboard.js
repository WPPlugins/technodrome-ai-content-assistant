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
                        // CRITICAL FIX: Update the global state so all modules have the correct plan.
                        if (window.taicsData && window.taicsData.user) {
                            window.taicsData.user.plan = response.data.plan;
                        }
                        callback(response.data);
                        // CRITICAL FIX: Announce that the license data has been updated for all modules.
                        $(document).trigger('taics_license_updated', [response.data]);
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
                generation_modes_locked: {
                    ai_with_rules: false,  // Allow AI with rules for free users
                    rules_only: false      // Allow rules only for free users
                },
                features_locked: {
                    content_rules: true,
                    web_sources: false,   // UNLOCK web sources for all users (FREE access)
                    schedule_publishing: true,
                    bulk_generation: true,
                    advanced_themes: true
                }
            };
        },

        applyRestrictions: function(restrictions) {
            console.log('Applying license restrictions:', restrictions);

            // Log web sources status specifically
            console.log('TAICS: Web sources locked status:', restrictions.features_locked.web_sources);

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
                $('.taics-web-source-input, .taics-add-source-btn').prop('disabled', true).addClass('taics-field-locked');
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
            $(document).trigger('taics_tab_switched', [tabId]);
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
                    console.log('🔀 TAICS: Switching to content-rules tab, initializing modules...');

                    // ENHANCED: Apply license restrictions first, then initialize modules
                    if (this.licenseRestrictions) {
                        this.applyRestrictions(this.licenseRestrictions);
                    }

                    this.initModule('TAICS_Headings_Editor');
                    this.initModule('TAICS_Guidelines_Editor');

                    // ENHANCED: Web sources initialization with delay to ensure DOM is ready
                    setTimeout(() => {
                        console.log('🔄 TAICS: Web sources delayed initialization...');
                        this.initModule('TAICS_Websources_Input');
                    }, 200);
                    break;
                    
                case 'tab-layout-templates':
                    this.initModule('TAICS_Template_Selector');
                    this.initModule('TAICS_Photo_Positions');
                    this.initModule('TAICS_Advanced_Template');
                    // TAICS_Video_Manager is handled by PHP backend, no JS wrapper needed
                    break;
                    
                case 'tab-extras':
                    this.initModule('TAICS_Schedule_Picker');
                    this.initModule('TAICS_Bulk_Generator');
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
                console.log(`🔧 TAICS: Attempting to initialize ${moduleName}`);
                console.log(`🔧 TAICS: Module found:`, !!window[moduleName]);
                console.log(`🔧 TAICS: Init method found:`, window[moduleName] && typeof window[moduleName].init === 'function');

                if (window[moduleName] && typeof window[moduleName].init === 'function') {
                    // ENHANCED: Always cleanup first to ensure clean initialization
                    if (typeof window[moduleName].cleanup === 'function') {
                        console.log(`🧹 TAICS: Cleaning up ${moduleName} before initialization`);
                        window[moduleName].cleanup();
                    }

                    window[moduleName].init();
                    this.activeModules[moduleName] = true;
                    console.log(`✅ TAICS: Initialized ${moduleName}`);
                } else {
                    console.warn(`❌ TAICS: Module ${moduleName} not found or missing init method`);
                    console.warn(`📋 TAICS: Available modules:`, Object.keys(window).filter(key => key.startsWith('TAICS_')));
                }
            } catch (error) {
                console.error(`💥 TAICS: Error initializing ${moduleName}:`, error);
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
                'tab-layout-templates': [
                    'TAICS_Template_Selector',
                    'TAICS_Photo_Positions',
                    'TAICS_Advanced_Template'
                    // TAICS_Video_Manager is handled by PHP backend, no JS wrapper needed
                ],
                'tab-extras': [
                    'TAICS_Schedule_Picker',
                    'TAICS_Bulk_Generator'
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
                const tabs = ['tab-generate', 'tab-content-rules', 'tab-layout-templates', 'tab-extras', 'tab-history'];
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


    // Initialize when document is ready
    $(document).ready(function() {
        // A single entry point for initialization
        setTimeout(function() {
            TAICS_Dashboard.init();

            // Force initialization of web sources after dashboard is ready
            setTimeout(function() {
                if (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.init === 'function') {
                    console.log('TAICS: Forcing web sources initialization...');
                    window.TAICS_Websources_Input.init();
                } else {
                    console.log('TAICS: Web sources module not available for forced initialization');
                }
            }, 500);
        }, 100);
    });

    window.TAICS_Dashboard = TAICS_Dashboard;
})(jQuery);