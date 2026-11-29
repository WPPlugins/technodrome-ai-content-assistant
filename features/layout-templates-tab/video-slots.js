/**
 * Video slot inputs of the Layout Templates tab.
 * v6.0.2: moved out of layout-templates.php (inline <script> is not allowed by
 * the WordPress plugin guidelines); the code itself is unchanged.
 *
 * @package TechnodromeAIContentAssistant
 */
jQuery(document).ready(function($) {
    (window.taicsDebugLog || function(){} )('[VIDEO INLINE SCRIPT] Initializing direct video slot handlers...');
    
    // Check if we're in video context transformation mode
    const isVideoContextMode = window.taicsIsVideoContextActive && window.taicsIsVideoContextActive();
    if (isVideoContextMode) {
        (window.taicsDebugLog || function(){} )('[VIDEO INLINE SCRIPT] Video context mode active - transformation will handle slots, skipping inline handlers.');
        return; // Exit if transformation mode is active
    }

    // Function to toggle video input fields
    function toggleVideoInputFields(slotNum, show) {
        (window.taicsDebugLog || function(){} )(`[VIDEO INLINE SCRIPT] Toggling inputs for slot ${slotNum}, show: ${show}`);
        const urlField = $(`#video-url-${slotNum}`).closest('.taics-video-url-field');
        const titleField = $(`#video-title-${slotNum}`).closest('.taics-video-title-field');
        
        if (show) {
            urlField.show();
            titleField.show();
        } else {
            urlField.hide();
            titleField.hide();
        }
    }

    // Function to save video data via AJAX
    function saveVideoData(slotNum, url, title) {
        if (!window.taicsData || !window.taicsData.ajax_url) {
            console.error('[VIDEO INLINE SCRIPT] Missing taicsData for AJAX.');
            return;
        }

        const videoData = {
            action: 'taics_save_video_data',
            nonce: window.taicsData.nonce || window.taicsData.dashboard_nonce,
            video_data: {
                [`video-url-${slotNum}`]: url,
                [`video-title-${slotNum}`]: title
            }
        };

        (window.taicsDebugLog || function(){} )('[VIDEO INLINE SCRIPT] Saving video data:', videoData);

        $.ajax({
            url: window.taicsData.ajax_url,
            type: 'POST',
            data: videoData,
            success: function(response) {
                (window.taicsDebugLog || function(){} )('[VIDEO INLINE SCRIPT] Save response:', response);
                if (response.success) {
                    // Update preview on successful save
                    updateVideoPreview(slotNum, { url: url, title: title });
                } else {
                    console.error('[VIDEO INLINE SCRIPT] Save failed:', response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('[VIDEO INLINE SCRIPT] AJAX error:', error);
            }
        });
    }

    // Function to update the video preview
    function updateVideoPreview(slotNum, videoData) {
        const preview = $(`#preview-video-slot-${slotNum}`);
        if (videoData && videoData.url) {
            let embedHtml = '';
            const videoUrl = videoData.url;
            const videoTitle = videoData.title || 'Video';

            // Basic oEmbed detection (can be expanded)
            if (videoUrl.includes('youtube.com/watch?v=') || videoUrl.includes('youtu.be/')) {
                const videoId = videoUrl.split('v=')[1]?.split('&')[0] || videoUrl.split('/').pop();
                embedHtml = `<iframe width="100%" height="150" src="https://www.youtube.com/embed/${videoId}" frameborder="0" allowfullscreen></iframe>`;
            } else if (videoUrl.includes('vimeo.com/')) {
                const videoId = videoUrl.split('/').pop();
                embedHtml = `<iframe src="https://player.vimeo.com/video/${videoId}" width="100%" height="150" frameborder="0" allowfullscreen></iframe>`;
            } else {
                embedHtml = `<div class="taics-video-info"><strong>${videoTitle}</strong><br><a href="${videoUrl}" target="_blank">${videoUrl}</a></div>`;
            }
            preview.html(embedHtml);
        } else {
            preview.html('<div class="taics-empty-video-preview">🎥 <span>Click to select video</span></div>');
        }
    }

    // Direct click handler for video slot cards
    $('.taics-video-slot-card').on('click', function(e) {
        // Skip if slot is disabled/locked by transformation
        if ($(this).hasClass('disabled') || $(this).hasClass('locked')) {
            return;
        }
        if ($(e.target).closest('button, input').length > 0) {
            return;
        }
        (window.taicsDebugLog || function(){} )('[VIDEO INLINE SCRIPT] Video slot card clicked!');
        const slotNum = $(this).data('slot');
        const $urlInput = $(`#video-url-${slotNum}`);
        const isCurrentlyVisible = $urlInput.is(':visible');
        toggleVideoInputFields(slotNum, !isCurrentlyVisible);
        if (!isCurrentlyVisible) {
            $urlInput.focus();
        }
    });

    // Handle "Select Video URL" button clicks
    $('.taics-btn-video').on('click', function(e) {
        // Skip if button is disabled
        if ($(this).prop('disabled')) {
            return;
        }
        e.stopPropagation();
        const slotNum = $(this).data('slot');
        (window.taicsDebugLog || function(){} )(`[VIDEO INLINE SCRIPT] Select Video button clicked for slot ${slotNum}`);
        toggleVideoInputFields(slotNum, true);
        $(`#video-url-${slotNum}`).focus();
    });

    // Handle "Remove" button clicks
    $('.taics-btn-remove[data-slot]').on('click', function(e) {
        e.stopPropagation();
        const slotNum = $(this).data('slot');
        (window.taicsDebugLog || function(){} )(`[VIDEO INLINE SCRIPT] Remove button clicked for slot ${slotNum}`);
        
        $(`#video-url-${slotNum}`).val('');
        $(`#video-title-${slotNum}`).val('');
        toggleVideoInputFields(slotNum, false);
        
        // Clear data on server
        saveVideoData(slotNum, '', '');
        
        $(this).hide();
    });

    // Handle input changes to save data and update UI
    let saveTimeout;
    $('.taics-video-url-input, .taics-video-title-input').on('input', function() {
        const slotNum = $(this).data('slot');
        const url = $(`#video-url-${slotNum}`).val().trim();
        const title = $(`#video-title-${slotNum}`).val().trim();
        const hasValue = url !== '';

        $(`.taics-btn-remove[data-slot="${slotNum}"]`).toggle(hasValue);

        // Debounce save
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(() => {
            if (hasValue) {
                saveVideoData(slotNum, url, title);
            }
        }, 500);
    });
    
    // Load existing videos on page load
    if (window.taicsData && window.taicsData.videos) {
        Object.keys(window.taicsData.videos).forEach(slotNum => {
            const video = window.taicsData.videos[slotNum];
            if (video && video.url) {
                $(`#video-url-${slotNum}`).val(video.url);
                $(`#video-title-${slotNum}`).val(video.title || '');
                $(`.taics-btn-remove[data-slot="${slotNum}"]`).show();
                updateVideoPreview(slotNum, video);
            }
        });
    }

    (window.taicsDebugLog || function(){} )('[VIDEO INLINE SCRIPT] Direct video slot handlers initialized.');
});
