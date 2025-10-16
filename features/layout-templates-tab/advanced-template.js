/**
 * TAICS Advanced Template Builder Functionality
 * Handles drag-and-drop custom layout building for Template 6 (PREMIUM)
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */
(function($) {
    'use strict';

    const TAICS_Advanced_Template = {
        $container: null,
        $canvas: null,
        $builderSection: null,
        canvasData: [],
        elementCounter: 0,

        init: function() {
            console.log('TAICS_Advanced_Template.init() called');

            this.$container = $('#tab-layout');
            this.$builderSection = $('#taics-element-palette-section');
            this.$canvas = $('#taics-builder-canvas-t6');

            if (this.$container.length === 0) {
                console.error('Advanced Builder container NOT FOUND!');
                return;
            }

            // Canvas is inside Template 6 card, Palette is separate section below
            if (this.$canvas.length === 0) {
                console.error('Canvas (Template 6) NOT FOUND!');
                return;
            }

            this.bindEvents();
            this.listenForTemplateChanges();

            // CRITICAL FIX for Login Issue: Always check if we have canvas data and Template 6 is selected
            // This handles the case when user logs in and Template 6 is already active with saved canvas
            setTimeout(() => {
                this.handlePreloadedCanvasData();
            }, 300);

            console.log('TAICS Advanced Template Builder initialized');
        },

        handlePreloadedCanvasData: function() {
            console.log('🔄 Checking for preloaded canvas data after init...');

            // Check if we have canvas data from profile (set by profile-buttons.js)
            if (this.canvasData && this.canvasData.length > 0) {
                console.log('✅ Canvas data found in object:', this.canvasData.length, 'elements');

                // Check if Template 6 is currently selected
                const currentTemplate = $('input[name="layout_template"]:checked').val();
                console.log('📋 Current template selected:', currentTemplate);

                if (parseInt(currentTemplate) === 6) {
                    console.log('🎨 Template 6 is active AND has canvas data - loading immediately');
                    this.setValue(this.canvasData);
                } else {
                    console.log('⏳ Template 6 not active - will auto-load when user switches to T6');

                    // Even if not active, ensure data is preserved
                    if (!this.canvasData || this.canvasData.length === 0) {
                        this.canvasData = [];
                    }
                }
            } else {
                console.log('ℹ️ No canvas data found (normal for new/empty profiles)');
            }
        },

        bindEvents: function() {
            const self = this;

            // Drag & Drop Events for Palette Items
            this.$container.on('dragstart.taics-advanced-builder', '.taics-palette-item', function(e) {
                const elementType = $(this).data('element-type');
                e.originalEvent.dataTransfer.setData('elementType', elementType);
                $(this).addClass('taics-dragging');
                console.log('Drag started:', elementType);
            });

            this.$container.on('dragend.taics-advanced-builder', '.taics-palette-item', function() {
                $(this).removeClass('taics-dragging');
            });

            // Canvas Drop Zone Events
            this.$canvas.on('dragover.taics-advanced-builder', function(e) {
                e.preventDefault();
                $(this).addClass('taics-drag-over');
            });

            this.$canvas.on('dragleave.taics-advanced-builder', function() {
                $(this).removeClass('taics-drag-over');
            });

            this.$canvas.on('drop.taics-advanced-builder', function(e) {
                e.preventDefault();
                $(this).removeClass('taics-drag-over');
                const elementType = e.originalEvent.dataTransfer.getData('elementType');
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

            console.log('Advanced Builder events bound');
        },

        listenForTemplateChanges: function() {
            const self = this;

            $(document).on('taics_template_changed.advanced-builder', function(_, templateId) {
                console.log('🔄 Template changed to:', templateId);

                if (parseInt(templateId) === 6) {
                    // Show Element Palette for Template 6
                    if (self.$builderSection.length > 0) {
                        self.$builderSection.slideDown(300);
                    }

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

                    console.log('✅ Element Palette shown for Template 6');
                } else {
                    // Hide Element Palette for other templates
                    if (self.$builderSection.length > 0) {
                        self.$builderSection.slideUp(300);
                    }
                    console.log('📋 Element Palette hidden');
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

            // Check initial state ALWAYS - even if Template 6 is not selected yet
            // This ensures canvas data is available when user switches to Template 6 later
            const initialTemplate = $('input[name="layout_template"]:checked').val();
            console.log('📋 Initial template on page load:', initialTemplate);

            if (parseInt(initialTemplate) === 6 && this.$builderSection.length > 0) {
                this.$builderSection.show();
                console.log('🎨 Template 6 is initially selected, showing palette');

                // Load saved canvas data on initial load if Template 6 is selected
                if (this.canvasData && this.canvasData.length > 0) {
                    console.log('📦 Loading saved canvas data on initial Template 6 load');
                    setTimeout(function() {
                        self.setValue(self.canvasData);
                    }, 100);
                }
            } else {
                // Even if Template 6 is NOT selected, ensure canvas data is preserved
                // so it will load when Template 6 becomes visible later
                if (this.canvasData && this.canvasData.length > 0) {
                    console.log('📋 Template 6 not initially selected, but canvas data will auto-load when switched to T6');
                }
            }
        },

        addElementToCanvas: function(elementType) {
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

            this.$canvas.append(elementHTML);
            this.saveCanvasData();
            this.showNotification('Element added to canvas', 'success');

            console.log('Element added:', elementType, elementId);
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
                '<strong>Video Embed</strong>' +
                '<input type="url" class="taics-element-input" placeholder="Enter YouTube or Vimeo URL" data-config="video-url">' +
                '<small>Paste a YouTube or Vimeo link</small>' +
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
                console.log('🔄 Saving latest canvas data before profile save');
                this.saveCanvasData(); // Ensure latest data
            } else {
                console.log('⚠️ Canvas not initialized, returning existing canvasData from memory');
            }
            return this.canvasData || [];
        },

        setValue: function(data) {
            // Called when profile is being loaded
            console.log('🎨 Advanced Template setValue called with:', data);

            // Validate input data
            if (!data || !Array.isArray(data)) {
                console.log('❌ Invalid advanced template data format');
                this.canvasData = []; // Clear canvas data
                return;
            }

            if (data.length === 0) {
                console.log('ℹ️ No advanced template data to load (empty array)');
                this.canvasData = []; // Clear canvas data
                this.clearCanvasDisplay();
                return;
            }

            // ALWAYS store data first
            this.canvasData = data;
            console.log('📦 Stored', data.length, 'canvas elements in memory');

            // Check if canvas is initialized
            if (!this.$canvas || this.$canvas.length === 0) {
                console.log('⚠️ Canvas not initialized yet, data stored for later auto-load');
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
                        console.log('⚠️ Skipping invalid element at index', index);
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
                            console.log('⚠️ Unknown element type:', elementData.type);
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
                    console.error('❌ Error loading element', index, ':', error);
                }
            });

            if (loadedElements === data.length) {
                console.log('✅ Advanced Template loaded successfully - ' + loadedElements + ' elements rendered');
            } else {
                console.log('⚠️ Partial load: ' + loadedElements + '/' + data.length + ' elements loaded');
            }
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
            console.log('Advanced Template Builder cleaned up (data preserved)');
        }
    };

    // Expose to global scope
    window.TAICS_Advanced_Template = TAICS_Advanced_Template;

})(jQuery);
