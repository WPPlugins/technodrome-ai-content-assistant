/**
 * TAICS Video Manager - Simplified & Robust Version
 *
 * Handles global video slot management. This script is self-contained and uses event delegation.
 *
 * @package TAICS_Content_Assistant
 * @since 3.3.1
 */

(function($) {
    'use strict';

    // Main Video Manager Object
    const TaicsVideoManager = {
        videoData: {
            'video-url-1': '',
            'video-title-1': '',
            'video-url-2': '',
            'video-title-2': ''
        },

        /**
         * Initialize the Video Manager
         */
        init: function() {
            console.log('[VIDEO MANAGER] Initializing simplified version...');
            this.bindEvents();
            this.loadVideoData();
            console.log('[VIDEO MANAGER] Initialized.');
        },

        /**
         * Bind all events using delegation for dynamic content compatibility
         */
        bindEvents: function() {
            const self = this;

            // Use delegation on the document to handle dynamically loaded content
            $(document).on('input', '.taics-video-url-input', function(e) {
                const $input = $(e.target);
                const slot = $input.data('slot');
                const url = $input.val();
                console.log(`[VIDEO MANAGER] URL input changed for slot ${slot}:`, url);
                self.videoData[`video-url-${slot}`] = url;
            });

            $(document).on('input', '.taics-video-title-input', function(e) {
                const $input = $(e.target);
                const slot = $input.data('slot');
                const title = $input.val();
                console.log(`[VIDEO MANAGER] Title input changed for slot ${slot}:`, title);
                self.videoData[`video-title-${slot}`] = title;
            });

            // Auto-save on blur for both URL and title inputs
            $(document).on('blur', '.taics-video-url-input, .taics-video-title-input', function(e) {
                const $input = $(e.target);
                const slot = $input.data('slot');
                console.log(`[VIDEO MANAGER] Blur detected on slot ${slot}. Triggering autosave.`);
                // AUTOSAVE REVOLUCIJA: Triggeruj autosave event umesto direktnog čuvanja
                $(document).trigger('taics_video_changed.autosave', [slot, self.getValue()]);
            });

            // Handle remove button clicks
            $(document).on('click', '.taics-btn-remove', function(e) {
                const $btn = $(e.target);
                const slot = $btn.data('slot');
                console.log(`[VIDEO MANAGER] Remove clicked for slot ${slot}.`);
                self.removeVideo(slot);
            });

            console.log('[VIDEO MANAGER] Events bound.');
        },

        /**
         * Load video data from profile (v3.4.0 - AutoSave REVOLUCIJA)
         * Videos are now loaded through profile system, not separate AJAX
         */
        loadVideoData: function() {
            console.log('[VIDEO MANAGER] v3.4.0: Videos are loaded from profile via AutoSave system');
            // Initialize with empty data - profile will be loaded separately
            this.videoData = {
                'video-url-1': '',
                'video-title-1': '',
                'video-url-2': '',
                'video-title-2': ''
            };
            this.updateUI();
        },

        /**
         * Save video data (v3.4.0 - AutoSave REVOLUCIJA)
         * Videos are now saved through AutoSave system, not separate AJAX
         */
        saveVideoData: function() {
            console.log('[VIDEO MANAGER] v3.4.0: Videos saved through AutoSave system');
            // Saving is now handled by AutoSave, this method is kept for compatibility
        },
        
        /**
         * Update the UI to reflect the current videoData
         */
        updateUI: function() {
            const self = this;
            console.log('[VIDEO MANAGER] Updating UI with data:', self.videoData);

            for (let i = 1; i <= 2; i++) {
                const url = self.videoData[`video-url-${i}`] || '';
                const title = self.videoData[`video-title-${i}`] || '';
                const $card = $(`.taics-video-slot-card[data-slot="${i}"]`);
                
                if ($card.length > 0) {
                    const $urlInput = $card.find('.taics-video-url-input');
                    const $titleInput = $card.find('.taics-video-title-input');
                    
                    $urlInput.val(url);
                    $titleInput.val(title);
                    
                    // Update preview
                    const $preview = $card.find('.taics-video-preview');
                    if (url && self.isValidVideoUrl(url)) {
                        $preview.html(self.generateVideoEmbed(url));
                    } else {
                        $preview.html(`
                            <div class="taics-empty-video-preview">
                                🎥
                                <span>Click to select video</span>
                            </div>
                        `);
                    }
                }
            }
        },

        /**
         * Simple URL validation
         */
        isValidVideoUrl: function(url) {
            if (!url || typeof url !== 'string') return false;
            const lowerUrl = url.toLowerCase();
            const allowedDomains = ['youtube.com', 'youtu.be', 'vimeo.com', 'tiktok.com', 'twitter.com', 'x.com', 'instagram.com'];
            return allowedDomains.some(domain => lowerUrl.includes(domain));
        },

        /**
         * Generate a simple preview embed
         */
        generateVideoEmbed: function(url) {
            const platform = this.getVideoPlatform(url);
            let embedHtml = '';
            if (platform === 'youtube') {
                const id = this.extractYouTubeId(url);
                if(id) embedHtml = `<iframe width="100%" height="200" src="https://www.youtube.com/embed/${id}" frameborder="0" allowfullscreen></iframe>`;
            } else if (platform === 'vimeo') {
                const id = this.extractVimeoId(url);
                if(id) embedHtml = `<iframe src="https://player.vimeo.com/video/${id}" width="100%" height="200" frameborder="0" allowfullscreen></iframe>`;
            }
            return embedHtml || `<div class="taics-video-placeholder"><i class="fas fa-play-circle"></i> Video from ${platform}</div>`;
        },

        getVideoPlatform: function(url) {
            const lowerUrl = url.toLowerCase();
            if (lowerUrl.includes('youtube.com') || lowerUrl.includes('youtu.be')) return 'youtube';
            if (lowerUrl.includes('vimeo.com')) return 'vimeo';
            if (lowerUrl.includes('tiktok.com')) return 'tiktok';
            if (lowerUrl.includes('twitter.com') || lowerUrl.includes('x.com')) return 'twitter';
            if (lowerUrl.includes('instagram.com')) return 'instagram';
            return 'unknown';
        },

        extractYouTubeId: function(url) {
            const match = url.match(/(?:youtube\.com\/watch\?v=|youtube\.com\/embed\/|youtu\.be\/)([^&\n?#]+)/);
            return (match && match[1]) ? match[1] : null;
        },

        extractVimeoId: function(url) {
            const match = url.match(/vimeo\.com\/(\d+)/);
            return (match && match[1]) ? match[1] : null;
        },

        /**
         * Remove video from a specific slot
         */
        removeVideo: function(slot) {
            console.log(`[VIDEO MANAGER] Removing video from slot ${slot}.`);
            this.videoData[`video-url-${slot}`] = '';
            this.videoData[`video-title-${slot}`] = '';
            this.updateUI();
            // AUTOSAVE REVOLUCIJA: Triggeruj autosave event umesto direktnog čuvanja
            $(document).trigger('taics_video_removed.autosave', [slot, this.getValue()]);
        },

        /**
         * Get video data in the format expected by profile system
         */
        getValue: function() {
            const videos = [];
            for (let i = 1; i <= 2; i++) {
                const url = this.videoData[`video-url-${i}`] || '';
                const title = this.videoData[`video-title-${i}`] || '';

                if (url && this.isValidVideoUrl(url)) {
                    videos.push({
                        slot: i,
                        platform: this.getVideoPlatform(url),
                        url: url,
                        title: title || ''
                    });
                }
            }
            return videos;
        },

        /**
         * Load video data from profile system
         */
        setValue: function(videosData) {
            if (!Array.isArray(videosData)) {
                return;
            }

            // Reset all video data first
            this.videoData = {
                'video-url-1': '',
                'video-title-1': '',
                'video-url-2': '',
                'video-title-2': ''
            };

            // Load from array
            videosData.forEach(video => {
                if (video && video.slot && video.url) {
                    const slot = parseInt(video.slot, 10);
                    if (slot >= 1 && slot <= 2) {
                        this.videoData[`video-url-${slot}`] = video.url;
                        this.videoData[`video-title-${slot}`] = video.title || '';
                    }
                }
            });

            this.updateUI();
        },

        /**
         * Show a temporary "Saved" indicator
         */
        showSaveIndicator: function() {
            // Find all active input fields and show indicator
            $('.taics-video-url-input, .taics-video-title-input').each(function() {
                const $input = $(this);
                const $card = $input.closest('.taics-video-slot-card');
                let $indicator = $card.find('.taics-save-indicator');
                if ($indicator.length === 0) {
                    $indicator = $('<div class="taics-save-indicator" style="position: absolute; top: 5px; right: 5px; background: #28a745; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; z-index: 10;">Saved ✓</div>');
                    $card.append($indicator);
                }
                
                // Fade out and remove indicator after 2 seconds
                setTimeout(() => {
                    $indicator.fadeOut(300, function() {
                        $(this).remove();
                    });
                }, 2000);
            });
        }
    };

    // Initialize when the document is ready
    $(document).ready(function() {
        // Ensure taicsData is available before starting
        if (window.taicsData) {
            TaicsVideoManager.init();
        } else {
            console.error('[VIDEO MANAGER] window.taicsData not available. Cannot initialize.');
        }
    });

    // Expose to global scope for other scripts
    window.TaicsVideoManager = TaicsVideoManager;

})(jQuery);
            console.log('[VIDEO MANAGER] CRITICAL: Adding high-priority card click handler.');