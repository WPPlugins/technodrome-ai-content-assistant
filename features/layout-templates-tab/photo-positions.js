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
        profilePhotosLoaded: false, // GUARD: Prevent user_meta loading from overwriting profile photos

        init: function() {
            // Fixed selector to match dashboard.php
            this.$container = $('#tab-layout-templates');

            if (this.$container.length === 0) {
                console.error('Container #tab-layout-templates NOT FOUND!');
                return;
            }

            this.bindEvents();

            // If profile photos were already loaded via setValue() before init(),
            // just re-render them now that $container is available. Don't call loadPhotosFromUserMeta()
            // which would overwrite profile data with user_meta.
            if (this.profilePhotosLoaded && Object.keys(this.selectedPhotos).length > 0) {
                this.renderExistingPhotos();
            } else {
                this.loadPhotosFromUserMeta();
            }

            // Listen for template changes to update the "required" status, but not to lock/unlock slots
            $(document).on('taics_template_changed.photo-positions-status', this.updateStatus.bind(this));
            this.updateStatus(); // Initial status check
        },

        bindEvents: function() {
            // Bind to both media and upload buttons, as they perform the same action
            this.$container.on('click.taics-photo-positions', '.taics-btn-media, .taics-btn-upload', this.handleMediaSelect.bind(this));
            this.$container.on('click.taics-photo-positions', '.taics-btn-remove', this.handleRemoveImage.bind(this));
            // Bind link input change events
            this.$container.on('input.taics-photo-positions change.taics-photo-positions', '.taics-photo-link-input', this.handleLinkChange.bind(this));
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
            const $input = $(e.currentTarget);
            const position = parseInt($input.data('position'));
            const linkValue = $input.val().trim();

            if (linkValue === '') {
                // Remove link if empty
                delete this.photoLinks[position];
                // AUTOSAVE REVOLUCIJA: Triggeruj autosave umesto direktnog čuvanja
                $(document).trigger('taics_photo_link_changed.autosave', [position, this.getValue()]);
            } else {
                // Auto-fix URL if missing protocol
                let finalUrl = linkValue;
                if (!linkValue.startsWith('http://') && !linkValue.startsWith('https://')) {
                    finalUrl = 'https://' + linkValue;
                    $input.val(finalUrl); // Update input to show corrected URL
                }

                const isValid = this.isValidUrl(finalUrl);

                if (isValid) {
                    // Store valid URL
                    this.photoLinks[position] = finalUrl;
                    // AUTOSAVE REVOLUCIJA: Triggeruj autosave umesto direktnog čuvanja
                    $(document).trigger('taics_photo_link_changed.autosave', [position, this.getValue()]);
                } else {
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
            // AUTOSAVE REVOLUCIJA: Triggeruj autosave event umesto direktnog čuvanja u user_meta
            $(document).trigger('taics_photo_added.autosave', [position, this.getValue()]);
            $(document).trigger('taics_photos_changed', [this.selectedPhotos]);
        },

        removeImage: function(position) {
            delete this.selectedPhotos[position];
            this.clearImagePreview(position);
            this.updateStatus();
            // AUTOSAVE REVOLUCIJA: Triggeruj autosave event umesto direktnog čuvanja u user_meta
            $(document).trigger('taics_photo_removed.autosave', [position, this.getValue()]);
            $(document).trigger('taics_photos_changed', [this.selectedPhotos]);
        },

        updateImagePreview: function(position, imageUrl, imageAlt) {
            // Guard against null container (when module not initialized)
            if (!this.$container || this.$container.length === 0) {
                return;
            }

            const $card = this.$container.find(`.taics-position-card[data-position="${position}"]`);
            const $previewDiv = $card.find('.taics-image-preview');
            const $removeBtn = $card.find('.taics-btn-remove');
            const $linkField = $card.find('.taics-photo-link-field');

            $previewDiv.html(`<img src="${imageUrl}" alt="${imageAlt}" class="taics-selected-image">`);
            $removeBtn.show();
            $linkField.show(); // Show link input when image is selected
        },

        clearImagePreview: function(position) {
            // Guard against null container (when module not initialized)
            if (!this.$container || this.$container.length === 0) {
                return;
            }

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
            // Guard: Only update UI if container is initialized
            if (!this.$container || this.$container.length === 0) {
                return;
            }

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
            }
        },

        getValue: function() {
            // Guard: If module is not initialized, return empty array
            if (!this.$container || this.$container.length === 0) {
                // Module not initialized - return existing selected photos or empty array
                const result = Object.keys(this.selectedPhotos).map(key => ({
                    slot: parseInt(key),
                    id: this.selectedPhotos[key].id,
                    url: this.selectedPhotos[key].url,
                    alt: this.selectedPhotos[key].alt,
                    link: this.photoLinks[key] || ''
                })).sort((a, b) => a.slot - b.slot);
                return result;
            }

            // CRITICAL FIX: If profile photos were loaded, don't overwrite with user_meta
            // Profile photos should persist - user must explicitly remove them
            if (this.profilePhotosLoaded) {
                const result = Object.keys(this.selectedPhotos).map(key => ({
                    slot: parseInt(key),
                    id: this.selectedPhotos[key].id,
                    url: this.selectedPhotos[key].url,
                    alt: this.selectedPhotos[key].alt,
                    link: this.photoLinks[key] || ''
                })).sort((a, b) => a.slot - b.slot);
                return result;
            }

            // If no selected photos and no profile photos loaded yet, try to load from user_meta
            if (Object.keys(this.selectedPhotos).length === 0) {
                this.loadPhotosFromUserMeta();
            }

            const result = Object.keys(this.selectedPhotos).map(key => ({
                slot: parseInt(key), // Keep 'slot' for backend consistency
                id: this.selectedPhotos[key].id,
                url: this.selectedPhotos[key].url,
                alt: this.selectedPhotos[key].alt,
                link: this.photoLinks[key] || '' // Add link if exists
            })).sort((a, b) => a.slot - b.slot);

            return result;
        },

        setValue: function(photosData) {
            // Set guard flag: profile photos are being loaded
            // This prevents getValue() from loading user_meta over profile photos
            this.profilePhotosLoaded = true;
            
            this.selectedPhotos = {};
            this.photoLinks = {};

            // Guard: Only update UI if container is initialized
            if (!this.$container || this.$container.length === 0) {
                // If not initialized, just store the data without updating UI
                if (Array.isArray(photosData)) {
                    photosData.forEach(photo => {
                        if (photo && photo.id && photo.url && photo.slot) {
                            const position = parseInt(photo.slot, 10);
                            this.selectedPhotos[position] = {
                                id: photo.id,
                                url: photo.url,
                                alt: photo.alt || ''
                            };
                            if (photo.link) {
                                this.photoLinks[position] = photo.link;
                            }
                        }
                    });
                } else if (typeof photosData === 'object' && photosData !== null) {
                    for (const key in photosData) {
                        const photo = photosData[key];
                        const position = parseInt(key, 10);
                        if (position > 0 && position <= 3 && photo && photo.id && photo.url) {
                            this.selectedPhotos[position] = {
                                id: photo.id,
                                url: photo.url,
                                alt: photo.alt || ''
                            };
                            if (photo.link) {
                                this.photoLinks[position] = photo.link;
                            }
                        }
                    }
                }
                return;
            }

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

            this.updateStatus();
        },

        renderExistingPhotos: function() {
            for (const position in this.selectedPhotos) {
                const photo = this.selectedPhotos[position];
                this.updateImagePreview(parseInt(position), photo.url, photo.alt || '');
                if (this.photoLinks[position]) {
                    const $card = this.$container.find(`.taics-position-card[data-position="${position}"]`);
                    $card.find('.taics-photo-link-input').val(this.photoLinks[position]);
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
        },

        // Storage functions for photos in user_meta
        savePhotosToUserMeta: function() {
            const photos = this.getValue();

            // Use proper AJAX config like other modules
            if (!window.taicsData || !window.taicsData.ajax_url || !window.taicsData.nonce) {
                console.error('Missing taicsData config for photos save');
                return;
            }
            const ajaxUrl = window.taicsData.ajax_url;
            const nonce = window.taicsData.nonce;

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'taics_save_photos',
                    nonce: nonce,
                    photos: photos
                },
                success: (response) => {
                    if (!response.success) {
                        console.error('Failed to save photos:', response.data);
                    }
                },
                error: (xhr, status, error) => {
                    console.error('AJAX error saving photos:', status, error);
                }
            });
        },

        loadPhotosFromUserMeta: function() {
            // Use proper AJAX config like other modules
            if (!window.taicsData || !window.taicsData.ajax_url || !window.taicsData.nonce) {
                console.error('Missing taicsData config for photos load');
                return;
            }
            const ajaxUrl = window.taicsData.ajax_url;
            const nonce = window.taicsData.nonce;

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'taics_load_photos',
                    nonce: nonce
                },
                success: (response) => {
                    if (response.success && response.data.photos) {
                        this.setValue(response.data.photos);
                    }
                },
                error: (xhr, status, error) => {
                    console.error('Error loading photos from user_meta:', error);
                }
            });
        }
    };

    // Expose to global scope
    window.TAICS_Photo_Positions = TAICS_Photo_Positions;

})(jQuery);
