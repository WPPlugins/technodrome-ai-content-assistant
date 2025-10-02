/**
 * TAICS Photo Positions Functionality (Refactored for Independence)
 * Handles image selection, upload, and removal for the three photo positions.
 * This module is now independent of the template selector for image selection.
 *
 * @package TAICS_Content_Assistant
 * @version 2.2.0
 */
(function($) {
    'use strict';

    const TAICS_Photo_Positions = {
        $container: null,
        mediaUploader: null,
        activePosition: null, 
        selectedPhotos: {}, // Stores selected photos keyed by position: {1: {id, url, alt}, 2: {...}}

        init: function() {
            this.$container = $('#tab-layout'); 
            if (this.$container.length === 0) return;

            this.bindEvents();
            this.loadPhotosFromUserMeta(); // LOAD na startu
            // Listen for template changes to update the "required" status, but not to lock/unlock slots
            $(document).on('taics_template_changed.photo-positions-status', this.updateStatus.bind(this));
            this.updateStatus(); // Initial status check
            console.log('TAICS Photo Positions module initialized');
        },

        bindEvents: function() {
            // Bind to both media and upload buttons, as they perform the same action
            this.$container.on('click.taics-photo-positions', '.taics-btn-media, .taics-btn-upload', this.handleMediaSelect.bind(this));
            this.$container.on('click.taics-photo-positions', '.taics-btn-remove', this.handleRemoveImage.bind(this));
        },

        handleMediaSelect: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            this.activePosition = parseInt($button.data('position'));

            if (this.mediaUploader) {
                this.mediaUploader.open();
                return;
            }
            
            const self = this;
            this.mediaUploader = wp.media.frames.file_frame = wp.media({
                title: 'Select Image for Position ' + this.activePosition,
                button: { text: 'Select Image' },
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
            this.removeImage(position);
            this.showNotification('Image removed from position ' + position, 'info');
        },

        setImage: function(position, attachmentId, imageUrl, imageAlt = '') {
            this.selectedPhotos[position] = { id: attachmentId, url: imageUrl, alt: imageAlt };
            this.updateImagePreview(position, imageUrl, imageAlt);
            this.updateStatus();
            this.savePhotosToUserMeta(); // AUTO-SAVE
            $(document).trigger('taics_photos_changed', [this.selectedPhotos]);
        },

        removeImage: function(position) {
            delete this.selectedPhotos[position];
            this.clearImagePreview(position);
            this.updateStatus();
            this.savePhotosToUserMeta(); // AUTO-SAVE
            $(document).trigger('taics_photos_changed', [this.selectedPhotos]);
        },

        updateImagePreview: function(position, imageUrl, imageAlt) {
            const $card = this.$container.find(`.taics-position-card[data-position="${position}"]`);
            const $previewDiv = $card.find('.taics-image-preview');
            const $removeBtn = $card.find('.taics-btn-remove');
            
            $previewDiv.html(`<img src="${imageUrl}" alt="${imageAlt}" class="taics-selected-image">`);
            $removeBtn.show();
        },

        clearImagePreview: function(position) {
            const $card = this.$container.find(`.taics-position-card[data-position="${position}"]`);
            const $previewDiv = $card.find('.taics-image-preview');
            const $removeBtn = $card.find('.taics-btn-remove');

            $previewDiv.html('<div class="taics-empty-preview">🖼️ <span>Click to select image</span></div>');
            $removeBtn.hide();
        },
        
        updateStatus: function() {
            const selectedCount = Object.keys(this.selectedPhotos).length;
            const $templateCard = $('#taics-template-selector-grid .taics-template-card.selected');
            const requiredCount = $templateCard.length > 0 ? parseInt($templateCard.data('photos'), 10) : 0;

            $('#taics-images-selected').text(selectedCount);
            $('#taics-images-required').text(requiredCount);

            const $templateStatus = $('#taics-template-status');
            if (selectedCount >= requiredCount) {
                $templateStatus.text('Ready').removeClass('taics-status-warning').addClass('taics-status-ready');
            } else {
                $templateStatus.text('Needs Images').removeClass('taics-status-ready').addClass('taics-status-warning');
            }
        },

        showNotification: function(message, type) {
            if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type);
            } else {
                console.warn(`[${type.toUpperCase()}] ${message}`);
            }
        },

        getValue: function() {
            return Object.keys(this.selectedPhotos).map(key => ({
                slot: parseInt(key), // Keep 'slot' for backend consistency
                id: this.selectedPhotos[key].id,
                url: this.selectedPhotos[key].url,
                alt: this.selectedPhotos[key].alt
            })).sort((a, b) => a.slot - b.slot);
        },

        setValue: function(photosData) {
            this.selectedPhotos = {};
        
            // Očisti sve preview-e
            for (let i = 1; i <= 3; i++) {
                this.clearImagePreview(i);
            }
        
            // Proveri da li su podaci niz ili objekat
            if (Array.isArray(photosData)) {
                // Format iz generate-button.js: [{slot:1, id:..., url:..., alt:...}]
                photosData.forEach(photo => {
                    if (photo && photo.id && photo.url && photo.slot) {
                        const position = parseInt(photo.slot, 10);
                        this.selectedPhotos[position] = photo;
                        this.updateImagePreview(position, photo.url, photo.alt || '');
                    }
                });
            } else if (typeof photosData === 'object' && photosData !== null) {
                // Format iz user_meta: {1: {slot:1, id:..., url:..., alt:...}, 2: {...}}
                for (const key in photosData) {
                    const photo = photosData[key];
                    const position = parseInt(key, 10);
                    if (position > 0 && position <= 3 && photo && photo.id && photo.url) {
                        this.selectedPhotos[position] = photo;
                        this.updateImagePreview(position, photo.url, photo.alt || '');
                    }
                }
            }
        
            this.updateStatus();
        },

        cleanup: function() {
            if (this.$container) {
                this.$container.off('.taics-photo-positions');
            }
            $(document).off('.photo-positions-status');
            this.mediaUploader = null;
            this.activePosition = null;
            // this.selectedPhotos = {}; // DO NOT CLEAR - photos should persist across tab switches
            console.log('TAICS Photo Positions module cleaned up, but photos preserved.');
        }
    };

    // Expose to global scope
    window.TAICS_Photo_Positions = TAICS_Photo_Positions;

    // Storage functions for photos in user_meta
    TAICS_Photo_Positions.savePhotosToUserMeta = function() {
        const photos = this.getValue();
        $.ajax({
            url: taics_generate.ajax_url,
            type: 'POST',
            data: {
                action: 'taics_save_photos',
                nonce: taics_generate.nonce,
                photos: photos
            },
            success: (response) => {
                if (!response.success) {
                    console.error('Failed to save photos:', response.data);
                }
            }
        });
    };

    TAICS_Photo_Positions.loadPhotosFromUserMeta = function() {
        $.ajax({
            url: taics_generate.ajax_url,
            type: 'POST',
            data: {
                action: 'taics_load_photos',
                nonce: taics_generate.nonce
            },
            success: (response) => {
                if (response.success && response.data.photos) {
                    this.setValue(response.data.photos);
                }
            }
        });
    };

})(jQuery);
