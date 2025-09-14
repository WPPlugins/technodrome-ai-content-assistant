/**
 * TAICS Dashboard Coordinator - SYNTAX FIXED with License-Based Access Control
 * 
 * @package TAICS_Content_Assistant
 * @version 2.0.0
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
        
        init: function() {
            if (this.isInitialized) return;
            
            console.log('TAICS Dashboard v2.0.0 initializing...');
            
            this.bindCoreEvents();
            this.loadCoreModules();
            this.initCurrentTab();
            this.isInitialized = true;
            
            console.log('TAICS Dashboard v2.0.0 initialized successfully');

            this.setupLicenseBasedAccessControl();
        },
        
        setupLicenseBasedAccessControl: function() {
            const userPlan = window.taicsData && window.taicsData.user && window.taicsData.user.plan ? window.taicsData.user.plan.toLowerCase() : 'free';

            console.log('User Plan detected:', userPlan);

            // GENERATE TAB: all free, no locking needed

            // CONTENT RULES TAB
            if (this.isModuleActive('TAICS_Guidelines_Editor')) {
                if (userPlan === 'free') {
                    this.lockContentRulesFields();
                } else {
                    this.unlockContentRulesFields(userPlan);
                }
            }

            // LAYOUT TEMPLATES TAB
            if (this.isModuleActive('TAICS_Template_Selector')) {
                if (userPlan === 'free') {
                    this.lockLayoutTemplatesFields('free');
                } else if (userPlan === 'pro') {
                    this.lockLayoutTemplatesFields('pro');
                } else {
                    this.unlockLayoutTemplatesFields();
                }
            }

            // EXTRAS TAB
            if (this.isModuleActive('TAICS_Schedule_Picker')) {
                if (userPlan === 'free') {
                    this.lockExtrasFields('free');
                } else if (userPlan === 'pro') {
                    this.lockExtrasFields('pro');
                } else {
                    this.unlockExtrasFields();
                }
            }

            // HISTORY TAB is free - no locking
        },

        lockContentRulesFields: function() {
            // Lock PRO content rules fields
            $('.taics-guidelines-editor, .taics-structure-name, .taics-structure-preview').prop('disabled', true).addClass('taics-field-locked');
            // Lock PREMIUM web sources
            $('.taics-websources-input').prop('disabled', true).addClass('taics-field-locked');
            // Add tooltip or visual indicators
            $('.taics-guidelines-editor, .taics-structure-name, .taics-structure-preview, .taics-websources-input').attr('title', window.taicsData.strings.upgrade_required);
        },

        unlockContentRulesFields: function(plan) {
            // Unlock content rules fields based on plan
            $('.taics-guidelines-editor, .taics-structure-name, .taics-structure-preview').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');

            if (plan === 'premium') {
                $('.taics-websources-input').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
            } else {
                $('.taics-websources-input').prop('disabled', true).addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);
            }
        },

        lockLayoutTemplatesFields: function(level) {
            if (level === 'free') {
                // Lock PRO and PREMIUM templates and photo positions
                $('.taics-template-selector option[value="2"], .taics-template-selector option[value="3"]').prop('disabled', true).addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);
                $('.taics-template-selector option[value="4"], .taics-template-selector option[value="5"], .taics-template-selector option[value="6"]').prop('disabled', true).addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);
                $('.taics-photo-upload-slot[data-slot="2"], .taics-photo-upload-slot[data-slot="3"]').addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);
            } else if (level === 'pro') {
                // Lock only PREMIUM templates and photo positions 2 and 3
                $('.taics-template-selector option[value="4"], .taics-template-selector option[value="5"], .taics-template-selector option[value="6"]').prop('disabled', true).addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);
                $('.taics-photo-upload-slot[data-slot="2"], .taics-photo-upload-slot[data-slot="3"]').addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);

                // Unlock PRO templates 2 and 3
                $('.taics-template-selector option[value="2"], .taics-template-selector option[value="3"]').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
            }
        },

        unlockLayoutTemplatesFields: function() {
            // Unlock all PRO and PREMIUM templates and all photo positions
            $('.taics-template-selector option').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
            $('.taics-photo-upload-slot').removeClass('taics-field-locked').removeAttr('title');
        },

        lockExtrasFields: function(level) {
            if (level === 'free') {
                // Lock PRO and PREMIUM extras
                $('#taics-schedule-picker').prop('disabled', true).addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);
                $('#taics-bulk-generator').prop('disabled', true).addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);
            } else if (level === 'pro') {
                // Lock only PREMIUM extras
                $('#taics-schedule-picker').prop('disabled', false).removeClass('taics-field-locked').removeAttr('title');
                $('#taics-bulk-generator').prop('disabled', true).addClass('taics-field-locked').attr('title', window.taicsData.strings.upgrade_required);
            }
        },

        unlockExtrasFields: function() {
            // Unlock all extras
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
            
            this.setupLicenseBasedAccessControl();

            console.log(`TAICS: Switched to tab ${tabId}`);
            
            // Trigger tab change event
            $(document).trigger('taics_tab_changed', [tabId]);
        },
        
        initCurrentTab: function() {
            // Initialize tab-specific modules based on current tab - CLEANED VERSION
            switch(this.currentTab) {
                case 'tab-generate':
                    this.initModule('TAICS_Add_Content_Title');
                    this.initModule('TAICS_Content_Type'); // NOVO
                    this.initModule('TAICS_Language_Select');
                    this.initModule('TAICS_Content_Length');
                    this.initModule('TAICS_Category_Article');
                    this.initModule('TAICS_Generation_Mode');
                    this.initModule('TAICS_Default_Tone');
                    this.initModule('TAICS_AI_Provider_Select');
                    break;
                    
                case 'tab-content-rules':
                    this.initModule('TAICS_Headings_Editor');
                    this.initModule('TAICS_Guidelines_Editor'); // NOVO
                    this.initModule('TAICS_Websources_Input'); // NOVO
                    break;
                    
                case 'tab-layout':
                    this.initModule('TAICS_Template_Selector');
                    this.initModule('TAICS_Photo_Positions');
                    break;
                    
                case 'tab-extras':
                    this.initModule('TAICS_Schedule_Picker');
                    this.initModule('TAICS_Advanced_Template');
                    this.initModule('TAICS_Bulk_Generator');
                    break;
                    
                case 'tab-history':
                    // CLEANED: Only load_more needed - view/edit/delete are now HTML redirects
                    this.initModule('TAICS_History_LoadMore');
                    // REMOVED: TAICS_Delete_Post, TAICS_History_Filter, TAICS_History_Exporter
                    break;
            }
        },
        
        loadCoreModules: function() {
            // Core modules that are always active (header & footer)
            // Add small delay to ensure proper initialization order
            setTimeout(() => {
                this.initModule('TAICS_Notifications'); // Ensure notifications are loaded early
                this.initModule('TAICS_API_Status');
                this.initModule('TAICS_Generate_Button');
                this.initModule('TAICS_Dark_Mode_Toggle');
                this.initModule('TAICS_Publish_Toggle');
                this.initModule('TAICS_Save_Button'); // Added Save Button init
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
            // CLEANED: Removed non-existent modules
            const moduleMap = {
                'tab-generate': [
                    'TAICS_Add_Content_Title',
                    'TAICS_Content_Type', // NOVO
                    'TAICS_Language_Select',
                    'TAICS_Content_Length',
                    'TAICS_Category_Article',
                    'TAICS_Generation_Mode',
                    'TAICS_Default_Tone',
                    'TAICS_AI_Provider_Select'
                ],
                'tab-content-rules': [
                    'TAICS_Headings_Editor',
                    'TAICS_Guidelines_Editor', // NOVO
                    'TAICS_Websources_Input' // NOVO
                ],
                'tab-layout': [
                    'TAICS_Template_Selector',
                    'TAICS_Photo_Positions'
                ],
                'tab-extras': [
                    'TAICS_Schedule_Picker',
                    'TAICS_Advanced_Template',
                    'TAICS_Bulk_Generator'
                ],
                'tab-history': [
                    'TAICS_History_LoadMore'
                    // REMOVED: TAICS_History_Filter, TAICS_History_Exporter, TAICS_Delete_Post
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
            this.setupLicenseBasedAccessControl();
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
            if (this.$container.length === 0) return; // No element

            this.bindEvents();
            // Ensure at least one input is present on init if none exist
            if (this.$container.find('.taics-websource-input-wrapper').length === 0) {
                this.addWebsourceInput();
            }
            console.log('TAICS Websources Input module initialized');
        },

        bindEvents: function() {
            // Add new input field
            this.$container.on('click.taics-websources', '.taics-add-websource-btn', this.addWebsourceInput.bind(this));
            // Remove input field
            this.$container.on('click.taics-websources', '.taics-remove-websource-btn', this.removeWebsourceInput.bind(this));
            // Handle input changes
            this.$container.on('input.taics-websources change.taics-websources', '.taics-websource-input', this.handleChange.bind(this));
        },

        handleChange: function() {
            const sources = this.collectWebSources();
            $(document).trigger('taics_websources_changed', [sources]);
        },

        addWebsourceInput: function() {
            const currentInputs = this.$container.find('.taics-websource-input-wrapper').length;
            const maxInputs = 5; // Define a maximum number of inputs

            if (currentInputs >= maxInputs) {
                // Optionally show a notification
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

            // Show/hide remove buttons based on count
            this.updateRemoveButtonsVisibility();
            console.log('Added new websource input');
        },

        removeWebsourceInput: function(e) {
            $(e.currentTarget).closest('.taics-websource-input-wrapper').remove();
            this.handleChange(); // Trigger change after removal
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

        // Public method to set value programmatically (expects an array of strings)
        setValue: function(sourcesArray) {
            this.$container.find('.taics-websources-list').empty(); // Clear existing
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
                this.addWebsourceInput(); // Add a blank one if none provided
            }
            this.updateRemoveButtonsVisibility();
            this.handleChange(); // Trigger change after setting values
            console.log('Web sources set programmatically');
        },

        // Public method to get current values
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
        activePosition: null, // Stores the current position being edited (1, 2, 3)
        // Store selected photos in an object, keyed by slot: {1: {id: 123, url: '...', alt: '...'}, 2: {...}}
        selectedPhotos: {},
        availableSlots: [], // Slots active for the current template (e.g., [1, 2] for a two-photo template)

        init: function() {
            this.$container = $('#tab-layout'); // The parent container for layout tab
            this.$photoPositionsGrid = this.$container.find('.taics-positions-grid');
            if (this.$container.length === 0 || this.$photoPositionsGrid.length === 0) return;

            this.bindEvents();
            this.loadInitialState();
            console.log('TAICS Photo Positions module initialized');
        },

        bindEvents: function() {
            // Media library buttons
            this.$container.on('click.taics-photo-positions', '.taics-btn-media', this.handleMediaSelect.bind(this));
            // Upload new image buttons (will use the same media uploader, but might have slightly different flow)
            this.$container.on('click.taics-photo-positions', '.taics-btn-upload', this.handleMediaSelect.bind(this));
            // Remove image buttons
            this.$container.on('click.taics-photo-positions', '.taics-btn-remove', this.handleRemoveImage.bind(this));

            // Listen for template changes to update available positions
            $(document).on('taics_template_changed.photo-positions', this.handleTemplateChanged.bind(this));
            // Listen for profile load events
            $(document).on('taics_profile_loaded.photo-positions', this.handleProfileLoaded.bind(this));
        },

        loadInitialState: function() {
            // Read initial photo data from PHP (if any)
            const initialPhotosData = window.taicsData.layout_template_photos || {}; // Placeholder for PHP localized data
            for (const pos in initialPhotosData) {
                this.selectedPhotos[pos] = initialPhotosData[pos];
                this.updateImagePreview(pos, initialPhotosData[pos].url, initialPhotosData[pos].alt);
            }

            // Get initial template from template selector if available
            if (window.TAICS_Template_Selector && typeof window.TAICS_Template_Selector.getValue === 'function') {
                const initialTemplateId = window.TAICS_Template_Selector.getValue();
                this.updateAvailableSlots(initialTemplateId);
            } else {
                // Default to Template 1 (no photos) if selector not ready
                this.updateAvailableSlots('1');
            }
            this.updateStatus();
        },

        handleProfileLoaded: function(e, profileData) {
            this.selectedPhotos = {}; // Reset photos
            if (profileData.layout_template && profileData.layout_template.photos) {
                profileData.layout_template.photos.forEach(photo => {
                    this.selectedPhotos[photo.slot] = {id: photo.id, url: photo.url, alt: photo.alt};
                    this.updateImagePreview(photo.slot, photo.url, photo.alt);
                });
            }
            // Ensure all slots that had photos but are not in new profile are cleared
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
            // This logic should match data-photos attribute in layout-templates.php
            // For FREE version, only Template 1 is truly active (0 photos)
            // For PRO/PREMIUM, other templates will have 1, 2, or 3 photos
            const $templateCard = this.$container.find(`.taics-template-card[data-template="${templateId}"]`);
            const numPhotos = $templateCard.data('photos') || 0;
            const userPlan = window.taicsData ? window.taicsData.user.plan : 'free';

            this.availableSlots = [];
            for (let i = 1; i <= numPhotos; i++) {
                // Only add slot if user plan matches required plan for position
                // Assuming Position 1 is PRO, 2 & 3 are PREMIUM based on layout-templates.php
                if (i === 1 && (userPlan === 'pro' || userPlan === 'premium')) {
                    this.availableSlots.push(i);
                } else if ((i === 2 || i === 3) && userPlan === 'premium') {
                    this.availableSlots.push(i);
                }
            }

            // Ensure UI reflects current plan and template
            this.updateUIForPlanAndTemplate();

            // Remove photos from slots that are no longer available
            for (const pos in this.selectedPhotos) {
                if (!this.availableSlots.includes(parseInt(pos))) {
                    delete this.selectedPhotos[pos];
                    this.clearImagePreview(pos);
                }
            }
        },

        updateUIForPlanAndTemplate: function() {
            const userPlan = window.taicsData ? window.taicsData.user.plan : 'free';

            this.$photoPositionsGrid.find('.taics-position-card').each((index, element) => {
                const $card = $(element);
                const position = $card.data('position'); // Assumed data-position attribute
                const $mediaBtn = $card.find('.taics-btn-media');
                const $uploadBtn = $card.find('.taics-btn-upload');
                const $removeBtn = $card.find('.taics-btn-remove');

                // Disable/enable based on plan and available slots
                let isDisabled = true;
                if (position === 1 && (userPlan === 'pro' || userPlan === 'premium')) {
                    isDisabled = false; // Position 1 is PRO, available for PRO/PREMIUM
                } else if ((position === 2 || position === 3) && userPlan === 'premium') {
                    isDisabled = false; // Position 2 & 3 are PREMIUM, available for PREMIUM
                }

                $mediaBtn.prop('disabled', isDisabled);
                $uploadBtn.prop('disabled', isDisabled);
                // Remove button is only enabled if an image is actually selected AND slot is enabled
                $removeBtn.prop('disabled', isDisabled || !this.selectedPhotos[position]);

                // Also visually indicate if the entire position card is locked
                $card.toggleClass('taics-locked-position', isDisabled);
                $card.find('.taics-plan-badge').toggleClass('taics-hidden', !isDisabled); // Hide badge if unlocked

                // If a position is locked, ensure it's cleared and status is updated
                if (isDisabled && this.selectedPhotos[position]) {
                    delete this.selectedPhotos[position];
                    this.clearImagePreview(position);
                }
            });

            this.updateStatus(); // Update status counts
        },

        handleMediaSelect: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            this.activePosition = parseInt($button.data('position'));
            const userPlan = window.taicsData ? window.taicsData.user.plan : 'free';
            const position = this.activePosition;

            // Check if position is available for current plan
            let isAllowed = false;
            if (position === 1 && (userPlan === 'pro' || userPlan === 'premium')) {
                isAllowed = true;
            } else if ((position === 2 || position === 3) && userPlan === 'premium') {
                isAllowed = true;
            }

            if (!isAllowed) {
                this.showNotification(window.taicsData.strings.upgrade_required, 'error');
                return;
            }

            // If the uploader object has already been created, reopen the dialog
            if (this.mediaUploader) {
                this.mediaUploader.open();
                return;
            }

            const self = this;

            // Extend the wp.media object
            this.mediaUploader = wp.media.frames.file_frame = wp.media({
                title: 'Choose Image for Position ' + this.activePosition,
                button: {
                    text: 'Select Image'
                },
                multiple: false // Set to true to allow multiple files to be selected
            });

            // When a file is selected, grab the URL and set it as the text field's value
            this.mediaUploader.on('select', function() {
                const attachment = self.mediaUploader.state().get('selection').first().toJSON();
                self.setImage(self.activePosition, attachment.id, attachment.url, attachment.alt);
            });

            // Open the uploader dialog
            this.mediaUploader.open();
        },

        handleRemoveImage: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            const position = parseInt($button.data('position'));
            const userPlan = window.taicsData ? window.taicsData.user.plan : 'free';

            let isAllowed = false;
            if (position === 1 && (userPlan === 'pro' || userPlan === 'premium')) {
                isAllowed = true;
            } else if ((position === 2 || position === 3) && userPlan === 'premium') {
                isAllowed = true;
            }

            if (!isAllowed) {
                this.showNotification(window.taicsData.strings.upgrade_required, 'error');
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
            const requiredCount = this.availableSlots.length; // From current template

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

        // Public method to get selected photos for profile saving
        getValue: function() {
            return Object.keys(this.selectedPhotos).map(key => ({
                slot: parseInt(key),
                id: this.selectedPhotos[key].id,
                url: this.selectedPhotos[key].url,
                alt: this.selectedPhotos[key].alt
            }));
        },

        // Public method to set photos programmatically (from profile loading)
        setValue: function(photosArray) {
            this.selectedPhotos = {}; // Clear current selections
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
            TAICS_Websources_Input.init();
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