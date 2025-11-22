/**
 * TAICS Advanced Template Builder Functionality
 * Handles CLICK-based custom layout building for Template 6 (PREMIUM)
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */
(function($) {
    'use strict';
    
    // Add CSS for click feedback
    const clickStyles = `
        <style>
        .taics-palette-item.taics-clickable {
            cursor: pointer;
            transition: all 0.2s ease;
            user-select: none;
        }
        
        .taics-palette-item.taics-clickable:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            background: #f0f8ff !important;
            border-color: #007cba !important;
        }
        
        .taics-palette-item.taics-clicked {
            transform: scale(0.95);
            background: #e3f2fd !important;
            border-color: #0056b3 !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2) inset;
        }
        
        .taics-canvas-element {
            border: 2px solid #007cba !important;
            background: #f8f9fa !important;
            margin-bottom: 12px !important;
            padding: 10px !important;
            border-radius: 4px !important;
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            position: relative !important;
            width: 100% !important;
            float: none !important;
            clear: both !important;
        }
        
        .taics-builder-canvas {
            min-height: 600px !important;
            border: 2px dashed #ccc !important;
            background: #fafafa !important;
            padding: 15px !important;
            border-radius: 8px !important;
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
            position: relative !important;
            overflow: visible !important;
        }
        
        .taics-canvas-placeholder {
            text-align: center !important;
            color: #666 !important;
            font-style: italic !important;
            padding: 50px 20px !important;
            border: 2px dashed #ddd !important;
            border-radius: 8px !important;
            background: #f9f9f9 !important;
            display: block !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
        </style>
    `;
    
    // Inject CSS into head
    $(document).ready(function() {
        $('head').append(clickStyles);
    });

    const TAICS_Advanced_Template = {
        $container: null,
        $canvas: null,
        $builderSection: null,
        canvasData: [],
        elementCounter: 0,

        init: function() {
            // Fixed selector to match dashboard.php
            this.$container = $('#tab-layout-templates');
            this.$builderSection = $('#taics-element-palette-section');

            // CRITICAL FIX: Consolidate canvas selectors to avoid conflicts
            let $canvas = $('#taics-builder-canvas-t6');
            if ($canvas.length === 0) {
                $canvas = $('.taics-builder-canvas-preview');
            }
            if ($canvas.length === 0) {
                $canvas = $('.taics-builder-canvas');
            }
            
            // CRITICAL FIX: If still not found, try to find canvas inside Template 6 card
            if ($canvas.length === 0) {
                $canvas = $('.taics-template-builder[data-template="6"]').find('.taics-builder-canvas-preview');
            }
            
            // FINAL ATTEMPT: Try any canvas inside Template 6
            if ($canvas.length === 0) {
                $canvas = $('.taics-template-builder[data-template="6"]').find('.taics-builder-canvas-preview, .taics-builder-canvas, #taics-builder-canvas-t6');
            }

            // CRITICAL FIX: If still not found, try to find canvas inside Template 6 label (the actual structure)
            if ($canvas.length === 0) {
                $canvas = $('label.taics-template-builder[data-template="6"]').find('.taics-builder-canvas-preview, .taics-builder-canvas, #taics-builder-canvas-t6');
            }

            // LAST RESORT: Try any canvas with any selector
            if ($canvas.length === 0) {
                $canvas = $('.taics-builder-canvas-preview, .taics-builder-canvas, #taics-builder-canvas-t6');
            }

            this.$canvas = $canvas;

            if (this.$container.length === 0) {
                console.error('Advanced Builder container NOT FOUND!');
                return;
            }

            if (this.$canvas.length === 0) {
                console.error('Canvas (Template 6) NOT FOUND! Cannot initialize advanced builder.');
                return;
            }

            // Ensure canvas has proper visibility and dimensions
            this.$canvas.css({
                'display': 'flex',
                'visibility': 'visible',
                'opacity': '1',
                'position': 'relative',
                'overflow-y': 'auto',
                'min-height': '600px'
            });

            // Force canvas container to be visible
            const canvasParent = this.$canvas.parent();
            if (canvasParent.length > 0) {
                canvasParent.css({
                    'display': 'block',
                    'visibility': 'visible'
                });
            }

            this.bindEvents();
            this.listenForTemplateChanges();

            // CRITICAL FIX for Login Issue: Always check if we have canvas data and Template 6 is selected
            // This handles the case when user logs in and Template 6 is already active with saved canvas
            setTimeout(() => {
                this.handlePreloadedCanvasData();
            }, 300);

            // Periodic visibility check to prevent visibility issues
            setInterval(() => {
                if (this.$canvas && this.$canvas.length > 0) {
                    this.verifyCanvasVisibility();
                }
            }, 5000);
        },

        /**
         * Force element visibility - simplified to avoid CSS conflicts
         */
        forceElementVisibility: function($element) {
            if ($element.length === 0) {
                return;
            }

            // Apply minimal CSS overrides
            $element.css({
                'display': 'block',
                'visibility': 'visible',
                'opacity': '1'
            });

            // Remove any conflicting classes
            $element.removeClass('taics-hidden hidden d-none');
        },

        /**
         * Verify all canvas elements are visible
         */
        verifyCanvasVisibility: function() {
            const $elements = this.$canvas.find('.taics-canvas-element');

            let visibleCount = 0;
            $elements.each((index, element) => {
                const $el = $(element);
                const isVisible = $el.is(':visible');

                if (!isVisible) {
                    // CRITICAL FIX: Apply forced visibility with stronger CSS
                    $el.css({
                        'display': 'block !important',
                        'visibility': 'visible !important',
                        'opacity': '1 !important',
                        'position': 'relative !important',
                        'z-index': '10 !important',
                        'width': '100% !important',
                        'margin-bottom': '12px !important',
                        'float': 'none !important',
                        'clear': 'both !important'
                    });
                    
                    // Remove any hidden classes
                    $el.removeClass('taics-hidden hidden d-none invisible');
                    
                    visibleCount++;
                }
            });

            // CRITICAL FIX: Also force canvas visibility
            this.$canvas.css({
                'display': 'block !important',
                'visibility': 'visible !important',
                'opacity': '1 !important',
                'position': 'relative !important',
                'overflow': 'visible !important',
                'min-height': '600px !important'
            });

            return visibleCount;
        },

        handlePreloadedCanvasData: function() {
            // Check if we have canvas data from profile (set by profile-buttons.js)
            if (this.canvasData && this.canvasData.length > 0) {
                // Check if Template 6 is currently selected
                const currentTemplate = $('input[name="layout_template"]:checked').val();

                if (parseInt(currentTemplate) === 6) {
                    this.setValue(this.canvasData);
                } else {
                    // Even if not active, ensure data is preserved
                    if (!this.canvasData || this.canvasData.length === 0) {
                        this.canvasData = [];
                    }
                }
            }
        },

        bindEvents: function() {
            const self = this;

            // CLICK Events for Palette Items (REPLACING Drag & Drop)
            this.$container.on('click.taics-advanced-builder', '.taics-palette-item', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const $item = $(this);
                const elementType = $item.data('element-type');

                // Check if the item is clickable
                if (!$item.hasClass('taics-clickable')) {
                    return;
                }
                
                // Add visual feedback
                $item.addClass('taics-clicked');
                setTimeout(() => {
                    $item.removeClass('taics-clicked');
                }, 200);
                
                if (elementType) {
                    self.addElementToCanvas(elementType);
                }
            });

            // Action Buttons
            this.$container.on('click.taics-advanced-builder', '#taics-clear-canvas', function() {
                self.clearCanvas();
            });

            this.$container.on('click.taics-advanced-builder', '#taics-preview-builder', function() {
                self.previewLayout();
            });

            // Canvas element events (delegated)
            this.$canvas.on('click.taics-advanced-builder', '.taics-element-remove', function() {
                const $element = $(this).closest('.taics-canvas-element');
                self.removeElement($element);
            });

            this.$canvas.on('click.taics-advanced-builder', '.taics-element-move-up', function() {
                const $element = $(this).closest('.taics-canvas-element');
                self.moveElementUp($element);
            });

            this.$canvas.on('click.taics-advanced-builder', '.taics-element-move-down', function() {
                const $element = $(this).closest('.taics-canvas-element');
                self.moveElementDown($element);
            });

            // Input change events for video/iframe/custom text
            this.$canvas.on('change.taics-advanced-builder input.taics-advanced-builder', '.taics-element-input, .taics-element-textarea', function() {
                self.saveCanvasData();
            });
        },

        listenForTemplateChanges: function() {
            const self = this;

            $(document).on('taics_template_changed.advanced-builder', function(_, templateId) {
                console.log('🔄 Template changed to:', templateId);

                // Always show builder buttons (MAJOR FIX: Always visible in Layout Tab)
                if (self.$builderSection.length > 0) {
                    self.$builderSection.show();

                    // Enable/disable functionality based on template
                    if (parseInt(templateId) === 6) {
                        // Enable Template 6 functionality
                        self.$builderSection.find('.taics-palette-item, .taics-canvas, .taics-builder-actions button').removeClass('taics-disabled');
                        self.$builderSection.find('.taics-palette-item, .taics-canvas, .taics-builder-actions button').attr('disabled', false);

                        // CRITICAL: Load saved canvas data if it exists and canvas is empty
                        if (self.canvasData && self.canvasData.length > 0) {
                            const currentElements = self.$canvas.find('.taics-canvas-element').length;
                            if (currentElements === 0) {
                                console.log('📦 Loading saved canvas data when Template 6 becomes visible');
                                setTimeout(function() {
                                    self.setValue(self.canvasData);
                                }, 350); // Wait for animation to complete
                            } else {
                                console.log('📋 Canvas already has elements, not overwriting with saved data');
                            }
                        } else {
                            console.log('ℹ️ No canvas data to load for Template 6');
                        }

                        console.log('✅ Element Palette enabled for Template 6');
                    } else {
                        // Disable functionality for other templates
                        self.$builderSection.find('.taics-palette-item, .taics-canvas, .taics-builder-actions button').addClass('taics-disabled');
                        self.$builderSection.find('.taics-palette-item, .taics-canvas, .taics-builder-actions button').attr('disabled', true);

                        // Show helpful message
                        if (self.$builderSection.find('.taics-builder-hint').length === 0) {
                            self.$builderSection.append('<p class="taics-builder-hint" style="text-align: center; color: #666; font-style: italic; padding: 10px; border: 1px dashed #ccc; border-radius: 4px;">Switch to Template 6 to use the Custom Layout Builder</p>');
                        }

                        console.log('📋 Element Palette visible but disabled for template:', templateId);
                    }
                }
            });

            // CRITICAL FIX (v3.2.0+): Listen for profile changes and reload canvas if Template 6 is active
            $(document).on('taics_profile_changed.advanced-builder', function(_, profileNumber) {
                console.log('🔄 Profile changed to:', profileNumber, '- checking if canvas needs reload');

                const currentTemplate = $('input[name="layout_template"]:checked').val();
                if (parseInt(currentTemplate) === 6) {
                    // Give profile-buttons.js time to set canvasData in our object
                    setTimeout(function() {
                        if (self.canvasData && self.canvasData.length > 0) {
                            console.log('✅ Reloading Template 6 canvas from profile data:', self.canvasData.length, 'elements');
                            self.setValue(self.canvasData);
                        } else {
                            console.log('ℹ️ Profile has no canvas data - showing placeholder');
                            self.$canvas.empty();
                            self.$canvas.html('<p class="taics-canvas-placeholder">Drag elements here to build your custom layout</p>');
                        }
                    }, 200);
                } else {
                    console.log('⏭️ Template 6 not active, canvas will auto-load when switched');
                }
            });

            // CRITICAL FIX: Also listen for profile LOADED (initial load)
            $(document).on('taics_profile_loaded.advanced-builder', function(_, profileNumber) {
                console.log('🔄 Profile LOADED:', profileNumber, '- syncing canvas data');
                
                // Use a delay to ensure profile-buttons.js has processed the data
                setTimeout(function() {
                    // Check if we have new data in window.TAICS_Advanced_Template.canvasData
                    // which might have been set by profile-buttons.js loadLayoutTemplateData
                    if (window.TAICS_Advanced_Template && window.TAICS_Advanced_Template.canvasData) {
                        self.canvasData = window.TAICS_Advanced_Template.canvasData;
                        console.log('✅ Synced canvasData from global object:', self.canvasData.length);
                        
                        const currentTemplate = $('input[name="layout_template"]:checked').val();
                        if (parseInt(currentTemplate) === 6) {
                            self.setValue(self.canvasData);
                        }
                    }
                }, 200);
            });

            // Check initial state ALWAYS - show builder section regardless of template
            // This ensures builder buttons are always visible in Layout Tab
            const initialTemplate = $('input[name="layout_template"]:checked').val();
            console.log('📋 Initial template on page load:', initialTemplate);

            // Always show builder section on initial load
            if (this.$builderSection.length > 0) {
                this.$builderSection.show();

                // Apply initial state (enabled/disabled based on template)
                if (parseInt(initialTemplate) === 6) {
                    this.$builderSection.find('.taics-palette-item, .taics-canvas, .taics-builder-actions button').removeClass('taics-disabled');
                    this.$builderSection.find('.taics-palette-item, .taics-canvas, .taics-builder-actions button').attr('disabled', false);
                    console.log('🎨 Template 6 is initially selected, palette enabled');

                    // Load saved canvas data on initial load if Template 6 is selected
                    if (this.canvasData && this.canvasData.length > 0) {
                        console.log('📦 Loading saved canvas data on initial Template 6 load');
                        setTimeout(function() {
                            self.setValue(self.canvasData);
                        }, 100);
                    }
                } else {
                    this.$builderSection.find('.taics-palette-item, .taics-canvas, .taics-builder-actions button').addClass('taics-disabled');
                    this.$builderSection.find('.taics-palette-item, .taics-canvas, .taics-builder-actions button').attr('disabled', true);

                    // Show helpful message
                    if (this.$builderSection.find('.taics-builder-hint').length === 0) {
                        this.$builderSection.append('<p class="taics-builder-hint" style="text-align: center; color: #666; font-style: italic; padding: 10px; border: 1px dashed #ccc; border-radius: 4px;">Switch to Template 6 to use the Custom Layout Builder</p>');
                    }

                    console.log('📋 Builder palette visible but disabled for template:', initialTemplate);
                }
            }

            // Preserve canvas data for when Template 6 becomes active later
            if (this.canvasData && this.canvasData.length > 0) {
                console.log('📋 Canvas data preserved for when Template 6 is activated');
            }
        },

        addElementToCanvas: function(elementType) {
            // Check if canvas is initialized
            if (!this.$canvas || this.$canvas.length === 0) {
                this.showNotification('Canvas not found. Please select Template 6 first.', 'error');
                return;
            }

            // Check 8 element limit
            const currentElementCount = this.$canvas.find('.taics-canvas-element').length;
            if (currentElementCount >= 8) {
                this.showNotification('Maximum 8 elements allowed in Custom Builder', 'warning');
                return;
            }

            this.elementCounter++;
            const elementId = 'element-' + this.elementCounter + '-' + Date.now();

            // Remove placeholder if exists
            this.$canvas.find('.taics-canvas-placeholder').remove();

            let elementHTML = '';

            switch(elementType) {
                case 'ai-text':
                    elementHTML = this.createAITextElement(elementId);
                    break;
                case 'photo-1':
                case 'photo-2':
                case 'photo-3':
                    elementHTML = this.createPhotoElement(elementId, elementType);
                    break;
                case 'video-embed':
                    elementHTML = this.createVideoElement(elementId);
                    break;
                case 'iframe-embed':
                    elementHTML = this.createIFrameElement(elementId);
                    break;
                case 'custom-text':
                    elementHTML = this.createCustomTextElement(elementId);
                    break;
            }

            if (elementHTML) {
                // Try to append and check for errors
                try {
                    this.$canvas.append(elementHTML);
                } catch (appendError) {
                    this.showNotification('Error adding element to canvas', 'error');
                    return;
                }

                // CRITICAL FIX: Force immediate visibility for new element
                const $newElement = this.$canvas.find('[data-element-id="' + elementId + '"]');
                if ($newElement.length > 0) {
                    // Apply forced visibility immediately
                    $newElement.css({
                        'display': 'block !important',
                        'visibility': 'visible !important',
                        'opacity': '1 !important',
                        'position': 'relative !important',
                        'z-index': '10 !important',
                        'width': '100% !important',
                        'margin-bottom': '12px !important',
                        'float': 'none !important',
                        'clear': 'both !important',
                        'border': '2px solid #007cba !important',
                        'background': '#f8f9fa !important'
                    });
                    
                    // Remove any hidden classes
                    $newElement.removeClass('taics-hidden hidden d-none invisible');
                }

                // Scroll to new element
                if ($newElement.length > 0) {
                    $newElement[0].scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }

                this.saveCanvasData();
                this.showNotification('Element added to canvas', 'success');

                // Verify visibility again after a short delay
                setTimeout(() => {
                    // Force visibility verification for all canvas elements
                    this.verifyCanvasVisibility();
                }, 100);
            } else {
                this.showNotification('Error generating element', 'error');
            }
        },

        createAITextElement: function(id) {
            return '<div class="taics-canvas-element" data-element-id="' + id + '" data-type="ai-text">' +
                '<div class="taics-element-toolbar">' +
                '<button type="button" class="taics-btn-icon taics-element-remove" title="Remove">Remove</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-up" title="Move Up">Up</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-down" title="Move Down">Down</button>' +
                '</div>' +
                '<div class="taics-element-content">' +
                '<strong>AI Generated Text</strong>' +
                '<p>This section will be filled with AI-generated content based on your settings.</p>' +
                '</div>' +
                '</div>';
        },

        createPhotoElement: function(id, photoSlot) {
            const photoNum = photoSlot.split('-')[1];
            const colorClass = photoNum === '1' ? 'green' : photoNum === '2' ? 'blue' : 'orange';

            return '<div class="taics-canvas-element" data-element-id="' + id + '" data-type="' + photoSlot + '">' +
                '<div class="taics-element-toolbar">' +
                '<button type="button" class="taics-btn-icon taics-element-remove" title="Remove">Remove</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-up" title="Move Up">Up</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-down" title="Move Down">Down</button>' +
                '</div>' +
                '<div class="taics-element-content taics-photo-element taics-' + colorClass + '">' +
                '<strong>Photo ' + photoNum + ' (' + colorClass.toUpperCase() + ')</strong>' +
                '<p>Image from Position ' + photoNum + ' will be inserted here.</p>' +
                '<small>Select photo in section (a) above</small>' +
                '</div>' +
                '</div>';
        },

        createVideoElement: function(id) {
            return '<div class="taics-canvas-element" data-element-id="' + id + '" data-type="video-embed">' +
                '<div class="taics-element-toolbar">' +
                '<button type="button" class="taics-btn-icon taics-element-remove" title="Remove">Remove</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-up" title="Move Up">Up</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-down" title="Move Down">Down</button>' +
                '</div>' +
                '<div class="taics-element-content">' +
                '<strong>Video Embed Slot</strong>' +
                '<select class="taics-element-input" data-config="video-slot">' +
                '<option value="1">Video Slot 1</option>' +
                '<option value="2">Video Slot 2</option>' +
                '</select>' +
                '<small>Select which global video slot to display here</small>' +
                '</div>' +
                '</div>';
        },

        createIFrameElement: function(id) {
            return '<div class="taics-canvas-element" data-element-id="' + id + '" data-type="iframe-embed">' +
                '<div class="taics-element-toolbar">' +
                '<button type="button" class="taics-btn-icon taics-element-remove" title="Remove">Remove</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-up" title="Move Up">Up</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-down" title="Move Down">Down</button>' +
                '</div>' +
                '<div class="taics-element-content">' +
                '<strong>iFrame Embed</strong>' +
                '<input type="url" class="taics-element-input" placeholder="Enter iFrame URL" data-config="iframe-url">' +
                '<small>Embed maps, forms, or other external content</small>' +
                '</div>' +
                '</div>';
        },

        createCustomTextElement: function(id) {
            return '<div class="taics-canvas-element" data-element-id="' + id + '" data-type="custom-text">' +
                '<div class="taics-element-toolbar">' +
                '<button type="button" class="taics-btn-icon taics-element-remove" title="Remove">Remove</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-up" title="Move Up">Up</button>' +
                '<button type="button" class="taics-btn-icon taics-element-move-down" title="Move Down">Down</button>' +
                '</div>' +
                '<div class="taics-element-content">' +
                '<strong>Custom Text Block</strong>' +
                '<textarea class="taics-element-textarea" rows="4" placeholder="Enter your custom text or HTML code" data-config="custom-content"></textarea>' +
                '<small>Write your own text or paste HTML code here</small>' +
                '</div>' +
                '</div>';
        },

        removeElement: function($element) {
            const elementType = $element.data('type');
            const self = this;

            $element.fadeOut(200, function() {
                $(this).remove();
                self.saveCanvasData();

                // Show placeholder if canvas is empty
                if (self.$canvas.find('.taics-canvas-element').length === 0) {
                    self.$canvas.html('<p class="taics-canvas-placeholder">Drag elements here to build your custom layout</p>');
                }
            });

            this.showNotification('Element removed', 'info');
            console.log('Element removed:', elementType);
        },

        moveElementUp: function($element) {
            const $prev = $element.prev('.taics-canvas-element');
            if ($prev.length > 0) {
                $element.insertBefore($prev);
                this.saveCanvasData();
                this.showNotification('Element moved up', 'success');
            }
        },

        moveElementDown: function($element) {
            const $next = $element.next('.taics-canvas-element');
            if ($next.length > 0) {
                $element.insertAfter($next);
                this.saveCanvasData();
                this.showNotification('Element moved down', 'success');
            }
        },

        clearCanvas: function() {
            if (this.$canvas.find('.taics-canvas-element').length === 0) {
                this.showNotification('Canvas is already empty', 'info');
                return;
            }

            if (confirm('Are you sure you want to clear the entire canvas?')) {
                this.$canvas.empty();
                this.$canvas.html('<p class="taics-canvas-placeholder">Drag elements here to build your custom layout</p>');
                this.canvasData = [];
                this.showNotification('Canvas cleared', 'success');
                console.log('Canvas cleared');
            }
        },

        saveCanvasData: function() {
            // Check if canvas is initialized
            if (!this.$canvas || this.$canvas.length === 0) {
                console.log('⚠️ Canvas not initialized, returning existing canvasData');
                return;
            }

            const canvasData = [];
            const $elements = this.$canvas.find('.taics-canvas-element');

            if ($elements.length === 0) {
                console.log('ℹ️ No elements in canvas to save');
                this.canvasData = [];
                $(document).trigger('taics_advanced_template_changed', []);
                return;
            }

            $elements.each(function(index) {
                const $element = $(this);
                const elementData = {
                    id: $element.data('element-id'),
                    type: $element.data('type'),
                    config: {}
                };

                // Validate required fields
                if (!elementData.id || !elementData.type) {
                    console.log('⚠️ Skipping invalid element at index', index);
                    return;
                }

                // Extract configuration from inputs safely
                $element.find('[data-config]').each(function() {
                    const $input = $(this);
                    const configKey = $input.data('config');
                    if (configKey && $input.length > 0) {
                        elementData.config[configKey] = $input.val();
                    }
                });

                canvasData.push(elementData);
            });

            this.canvasData = canvasData;

            // Emit event for profile saving
            $(document).trigger('taics_advanced_template_changed', [canvasData]);

            console.log('✅ Canvas data saved:', canvasData.length, 'elements');
        },

        getValue: function() {
            // Called when profile is being saved
            // Only try to save canvas data if canvas is initialized
            if (this.$canvas && this.$canvas.length > 0) {
                this.saveCanvasData(); // Ensure latest data
            }
            return this.canvasData || [];
        },

        setValue: function(data) {
            // Called when profile is being loaded
            // Validate input data
            if (!data || !Array.isArray(data)) {
                this.canvasData = []; // Clear canvas data
                return;
            }

            if (data.length === 0) {
                this.canvasData = []; // Clear canvas data
                this.clearCanvasDisplay();
                return;
            }

            // ALWAYS store data first
            this.canvasData = data;

            // Check if canvas is initialized
            if (!this.$canvas || this.$canvas.length === 0) {
                return;
            }

            // Clear current canvas safely
            this.clearCanvasDisplay();

            // Rebuild canvas from saved data
            const self = this;
            let loadedElements = 0;

            data.forEach(function(elementData, index) {
                try {
                    self.elementCounter++;
                    const elementId = elementData.id || ('element-' + self.elementCounter + '-' + Date.now());
                    let elementHTML = '';

                    // Validate element data
                    if (!elementData || !elementData.type) {
                        return;
                    }

                    switch(elementData.type) {
                        case 'ai-text':
                            elementHTML = self.createAITextElement(elementId);
                            break;
                        case 'photo-1':
                        case 'photo-2':
                        case 'photo-3':
                            elementHTML = self.createPhotoElement(elementId, elementData.type);
                            break;
                        case 'video-embed':
                            elementHTML = self.createVideoElement(elementId);
                            break;
                        case 'iframe-embed':
                            elementHTML = self.createIFrameElement(elementId);
                            break;
                        case 'custom-text':
                            elementHTML = self.createCustomTextElement(elementId);
                            break;
                        default:
                            return;
                    }

                    if (elementHTML) {
                        self.$canvas.append(elementHTML);

                        // Restore config values safely
                        const $element = self.$canvas.find('[data-element-id="' + elementId + '"]');
                        if ($element.length > 0 && elementData.config) {
                            for (const key in elementData.config) {
                                const $configInput = $element.find('[data-config="' + key + '"]');
                                if ($configInput.length > 0) {
                                    $configInput.val(elementData.config[key]);
                                }
                            }
                        }
                        loadedElements++;
                    }
                } catch (error) {
                    console.error('Error loading element', index, ':', error);
                }
            });
        },

        clearCanvasDisplay: function() {
            // Clear canvas display but preserve data
            if (this.$canvas && this.$canvas.length > 0) {
                this.$canvas.empty();
                this.$canvas.html('<p class="taics-canvas-placeholder">Drag elements here to build your custom layout</p>');
            }
        },

        previewLayout: function() {
            if (this.canvasData.length === 0) {
                this.showNotification('Canvas is empty. Add elements first.', 'warning');
                return;
            }

            // Generate preview HTML
            let previewHTML = '<div class="taics-builder-preview-modal"><div class="taics-preview-content">';
            previewHTML += '<h3>Layout Preview</h3><div class="taics-preview-body">';

            this.canvasData.forEach(function(element) {
                switch(element.type) {
                    case 'ai-text':
                        previewHTML += '<div class="preview-block preview-ai-text"><p><strong>AI Generated Content</strong><br>Your AI-generated text will appear here.</p></div>';
                        break;
                    case 'photo-1':
                        previewHTML += '<div class="preview-block preview-photo green"><strong>Photo 1 (GREEN)</strong></div>';
                        break;
                    case 'photo-2':
                        previewHTML += '<div class="preview-block preview-photo blue"><strong>Photo 2 (BLUE)</strong></div>';
                        break;
                    case 'photo-3':
                        previewHTML += '<div class="preview-block preview-photo orange"><strong>Photo 3 (ORANGE)</strong></div>';
                        break;
                    case 'video-embed':
                        const videoUrl = element.config['video-url'] || 'No URL provided';
                        previewHTML += '<div class="preview-block preview-video"><strong>Video</strong><br><small>' + videoUrl + '</small></div>';
                        break;
                    case 'iframe-embed':
                        const iframeUrl = element.config['iframe-url'] || 'No URL provided';
                        previewHTML += '<div class="preview-block preview-iframe"><strong>iFrame</strong><br><small>' + iframeUrl + '</small></div>';
                        break;
                    case 'custom-text':
                        const customText = element.config['custom-content'] || 'No content provided';
                        const truncated = customText.substring(0, 100) + (customText.length > 100 ? '...' : '');
                        previewHTML += '<div class="preview-block preview-custom"><strong>Custom Text</strong><br><p>' + truncated + '</p></div>';
                        break;
                }
            });

            previewHTML += '</div><button type="button" class="taics-btn taics-btn-primary taics-close-preview">Close Preview</button></div></div>';

            // Show modal
            $('body').append(previewHTML);

            // Close button
            $('.taics-close-preview').on('click', function() {
                $('.taics-builder-preview-modal').fadeOut(200, function() {
                    $(this).remove();
                });
            });

            // Close on background click
            $('.taics-builder-preview-modal').on('click', function(e) {
                if ($(e.target).hasClass('taics-builder-preview-modal')) {
                    $(this).fadeOut(200, function() {
                        $(this).remove();
                    });
                }
            });

            console.log('Preview shown');
        },

        showNotification: function(message, type) {
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
                console.log('[' + type.toUpperCase() + '] ' + message);
            }
        },

        cleanup: function() {
            if (this.$container) {
                this.$container.off('.taics-advanced-builder');
            }
            if (this.$canvas) {
                this.$canvas.off('.taics-advanced-builder');
            }
            $(document).off('.advanced-builder');

            // DO NOT clear canvasData - it needs to persist
        }
    };

    // Expose to global scope
    window.TAICS_Advanced_Template = TAICS_Advanced_Template;

})(jQuery);
