/**
 * TAICS Photo Positions Functionality
 * Handles image selection, upload, and removal for template photo slots.
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

(function($) {
    'use strict';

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
                    this.selectedPhotos[photo.slot] = {id: photo.id, url: photo.url, alt: photo.alt || ''};
                    this.updateImagePreview(photo.slot, photo.url, photo.alt || '');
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
            // Re-enable/disable the 'Select from Media Library' and 'Upload New Image' buttons based on plan for Photo Positions Section
            // This is handled by PHP in layout-templates.php (disabled attribute), but JS can reinforce it.
            // However, the focus of this module is on individual slots, not the section-level buttons.
            // Rely on the $mediaBtn and $uploadBtn specific to each card for plan checks.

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
            $(`<div class="taics-empty-preview">🖼️ <span><?php esc_html_e('Click to select image', 'technodrome-ai-content-assistant'); ?></span></div>`).appendTo($previewDiv);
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

    const self = TAICS_Photo_Positions; // Reference for media uploader callback

    $(document).ready(function() {
        // Small delay to ensure TAICS_Dashboard and TAICS_Template_Selector are initialized
        setTimeout(function() {
            TAICS_Photo_Positions.init();
        }, 200);
    });

    // Expose to global scope
    window.TAICS_Photo_Positions = TAICS_Photo_Positions;

})(jQuery);
