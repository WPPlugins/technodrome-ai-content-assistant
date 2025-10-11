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
        photoLinks: {}, // Stores optional photo links keyed by position: {1: "url", 2: "url", 3: "url"}

        init: function() {
            console.log('🔧 TAICS_Photo_Positions.init() called');
            this.$container = $('#tab-layout');
            console.log('📦 Container found:', this.$container.length);

            if (this.$container.length === 0) {
                console.error('❌ Container #tab-layout NOT FOUND!');
                return;
            }

            this.bindEvents();
            console.log('✅ Events bound');

            this.loadPhotosFromUserMeta(); // LOAD na startu
            // Listen for template changes to update the "required" status, but not to lock/unlock slots
            $(document).on('taics_template_changed.photo-positions-status', this.updateStatus.bind(this));
            this.updateStatus(); // Initial status check
            console.log('✅ TAICS Photo Positions module initialized successfully');
        },

        bindEvents: function() {
            console.log('🔗 Binding events...');
            // Bind to both media and upload buttons, as they perform the same action
            this.$container.on('click.taics-photo-positions', '.taics-btn-media, .taics-btn-upload', this.handleMediaSelect.bind(this));
            this.$container.on('click.taics-photo-positions', '.taics-btn-remove', this.handleRemoveImage.bind(this));
            // Bind link input change events
            this.$container.on('input.taics-photo-positions change.taics-photo-positions', '.taics-photo-link-input', this.handleLinkChange.bind(this));
            console.log('🔗 Link input events bound to selector: .taics-photo-link-input');

            // Check if link inputs exist at bind time
            const linkInputsFound = this.$container.find('.taics-photo-link-input').length;
            console.log('🔗 Link inputs found at bind time:', linkInputsFound);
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

        handleLinkChange: function(e) {
            console.log('🔥🔥🔥 handleLinkChange FIRED! Event type:', e.type);

            const $input = $(e.currentTarget);
            console.log('🔥 Input element:', $input.length, 'Class:', $input.attr('class'), 'ID:', $input.attr('id'));

            const position = parseInt($input.data('position'));
            const linkValue = $input.val().trim();

            console.log('🔗 handleLinkChange - Position:', position, 'Value:', linkValue);
            console.log('🔗 photoLinks BEFORE modification:', JSON.parse(JSON.stringify(this.photoLinks)));

            if (linkValue === '') {
                // Remove link if empty
                delete this.photoLinks[position];
                console.log('🗑️ Link removed for position', position);
                console.log('🗑️ photoLinks AFTER removal:', JSON.parse(JSON.stringify(this.photoLinks)));
                this.savePhotosToUserMeta(); // AUTO-SAVE when link removed
            } else {
                // Auto-fix URL if missing protocol
                let finalUrl = linkValue;
                if (!linkValue.startsWith('http://') && !linkValue.startsWith('https://')) {
                    finalUrl = 'https://' + linkValue;
                    $input.val(finalUrl); // Update input to show corrected URL
                    console.log('🔧 Auto-fixed URL from:', linkValue, 'to:', finalUrl);
                }

                console.log('🔍 Validating URL:', finalUrl);
                const isValid = this.isValidUrl(finalUrl);
                console.log('🔍 URL validation result:', isValid);

                if (isValid) {
                    // Store valid URL
                    this.photoLinks[position] = finalUrl;
                    console.log('✅ Photo link saved to photoLinks[' + position + ']:', finalUrl);
                    console.log('✅ photoLinks AFTER save:', JSON.parse(JSON.stringify(this.photoLinks)));
                    this.savePhotosToUserMeta(); // AUTO-SAVE when link added
                } else {
                    console.warn('⚠️ Invalid URL format:', finalUrl);
                    console.warn('⚠️ photoLinks unchanged:', JSON.parse(JSON.stringify(this.photoLinks)));
                }
            }
        },

        isValidUrl: function(string) {
            try {
                const url = new URL(string);
                return url.protocol === "http:" || url.protocol === "https:";
            } catch (_) {
                return false;
            }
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
            console.log('🎯 updateImagePreview called for position:', position);
            const $card = this.$container.find(`.taics-position-card[data-position="${position}"]`);
            const $previewDiv = $card.find('.taics-image-preview');
            const $removeBtn = $card.find('.taics-btn-remove');
            const $linkField = $card.find('.taics-photo-link-field');

            console.log('📊 Found link field:', $linkField.length, 'elements');

            $previewDiv.html(`<img src="${imageUrl}" alt="${imageAlt}" class="taics-selected-image">`);
            $removeBtn.show();
            $linkField.show(); // Show link input when image is selected

            console.log('✅ Link field should now be visible');
        },

        clearImagePreview: function(position) {
            const $card = this.$container.find(`.taics-position-card[data-position="${position}"]`);
            const $previewDiv = $card.find('.taics-image-preview');
            const $removeBtn = $card.find('.taics-btn-remove');
            const $linkField = $card.find('.taics-photo-link-field');
            const $linkInput = $card.find('.taics-photo-link-input');

            $previewDiv.html('<div class="taics-empty-preview">🖼️ <span>Click to select image</span></div>');
            $removeBtn.hide();
            $linkField.hide(); // Hide link input when no image
            $linkInput.val(''); // Clear link value
            delete this.photoLinks[position]; // Remove from storage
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
            console.log('🎁 getValue called - selectedPhotos:', JSON.parse(JSON.stringify(this.selectedPhotos)));
            console.log('🎁 getValue called - photoLinks:', JSON.parse(JSON.stringify(this.photoLinks)));

            const result = Object.keys(this.selectedPhotos).map(key => ({
                slot: parseInt(key), // Keep 'slot' for backend consistency
                id: this.selectedPhotos[key].id,
                url: this.selectedPhotos[key].url,
                alt: this.selectedPhotos[key].alt,
                link: this.photoLinks[key] || '' // Add link if exists
            })).sort((a, b) => a.slot - b.slot);

            console.log('🎁 getValue returning:', JSON.parse(JSON.stringify(result)));
            return result;
        },

        setValue: function(photosData) {
            console.log('🔍 PHOTO setValue called with:', photosData);
            console.log('🔍 Current photoLinks before setValue:', JSON.parse(JSON.stringify(this.photoLinks)));

            this.selectedPhotos = {};
            this.photoLinks = {};

            // Očisti sve preview-e
            for (let i = 1; i <= 3; i++) {
                this.clearImagePreview(i);
            }

            // Proveri da li su podaci niz ili objekat
            if (Array.isArray(photosData)) {
                // Format iz generate-button.js: [{slot:1, id:..., url:..., alt:..., link:...}]
                photosData.forEach(photo => {
                    if (photo && photo.id && photo.url && photo.slot) {
                        const position = parseInt(photo.slot, 10);
                        this.selectedPhotos[position] = {
                            id: photo.id,
                            url: photo.url,
                            alt: photo.alt || ''
                        };
                        this.updateImagePreview(position, photo.url, photo.alt || '');

                        // Restore link if exists
                        if (photo.link) {
                            this.photoLinks[position] = photo.link;
                            const $card = this.$container.find(`.taics-position-card[data-position="${position}"]`);
                            $card.find('.taics-photo-link-input').val(photo.link);
                        }
                    }
                });
            } else if (typeof photosData === 'object' && photosData !== null) {
                // Format iz user_meta: {1: {slot:1, id:..., url:..., alt:..., link:...}, 2: {...}}
                for (const key in photosData) {
                    const photo = photosData[key];
                    const position = parseInt(key, 10);
                    if (position > 0 && position <= 3 && photo && photo.id && photo.url) {
                        this.selectedPhotos[position] = {
                            id: photo.id,
                            url: photo.url,
                            alt: photo.alt || ''
                        };
                        this.updateImagePreview(position, photo.url, photo.alt || '');

                        // Restore link if exists
                        if (photo.link) {
                            this.photoLinks[position] = photo.link;
                            const $card = this.$container.find(`.taics-position-card[data-position="${position}"]`);
                            $card.find('.taics-photo-link-input').val(photo.link);
                        }
                    }
                }
            }

            console.log('🔍 PHOTO setValue finished. New photoLinks:', JSON.parse(JSON.stringify(this.photoLinks)));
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
        console.log('💾 savePhotosToUserMeta called');
        console.log('💾 Current selectedPhotos:', JSON.parse(JSON.stringify(this.selectedPhotos)));
        console.log('💾 Current photoLinks:', JSON.parse(JSON.stringify(this.photoLinks)));

        const photos = this.getValue();
        console.log('💾 Photos array to save:', JSON.parse(JSON.stringify(photos)));

        $.ajax({
            url: taics_generate.ajax_url,
            type: 'POST',
            data: {
                action: 'taics_save_photos',
                nonce: taics_generate.nonce,
                photos: photos
            },
            success: (response) => {
                console.log('💾 Save response:', response);
                if (!response.success) {
                    console.error('❌ Failed to save photos:', response.data);
                } else {
                    console.log('✅ Photos saved successfully to user_meta');
                }
            },
            error: (xhr, status, error) => {
                console.error('❌ AJAX error saving photos:', status, error);
            }
        });
    };

    TAICS_Photo_Positions.loadPhotosFromUserMeta = function() {
        console.log('📥 LOADING photos from user_meta...');
        $.ajax({
            url: taics_generate.ajax_url,
            type: 'POST',
            data: {
                action: 'taics_load_photos',
                nonce: taics_generate.nonce
            },
            success: (response) => {
                console.log('📥 Received from user_meta:', response);
                if (response.success && response.data.photos) {
                    console.log('📥 Calling setValue with:', response.data.photos);
                    this.setValue(response.data.photos);
                } else {
                    console.log('📥 No photos found in user_meta');
                }
            },
            error: (xhr, status, error) => {
                console.error('📥 Error loading photos from user_meta:', error);
            }
        });
    };

})(jQuery);
