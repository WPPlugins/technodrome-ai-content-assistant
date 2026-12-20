/**
 * Generate Button Functionality - Fixed photos and videos integration
 * TAICS v2.0.0 - Photos and videos working correctly
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

(function($) {
    'use strict';

    const TAICS_Generate_Button = {
        
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            $(document).off('click.taicsGenerate', '#taics-generate-content-btn')
                .on('click.taicsGenerate', '#taics-generate-content-btn', this.handleGenerateClick.bind(this));
        },

        handleGenerateClick: async function(e) {
            e.preventDefault();
            
            const $button = $(e.currentTarget);
            
            if ($button.prop('disabled')) {
                return;
            }

            if (window.TAICS_Profile_Buttons?.isFirstProfileLoad) {
                this.showNotification('Please wait for the active profile to load.', 'info');
                return;
            }
            const activeProfileId = window.TAICS_Profile_Buttons ? window.TAICS_Profile_Buttons.activeProfile : null;
            const topic = $('#taics-topic').val().trim();
            const publish = $('#taics-publish-toggle').attr('aria-checked') === 'true';
            const generateAIImage = $('#taics-ai-image-toggle:enabled').attr('aria-checked') === 'true'
                && window.TAICS_AI_Image_Toggle?.isImageOn() === true ? '1' : '0';
            const generationMode = $('#taics-generation-mode').val();
            
            // v4.0.0: Check if we're in video context mode (URL or Channel)
            const isVideoContextMode = (generationMode === 'ai_with_video_url_context' || generationMode === 'ai_with_video_channel_context');
            
            // v4.0.0: Skip topic validation for video context mode
            if (!isVideoContextMode && topic.length < 3) {
                this.showNotification('Please enter a content title (minimum 3 characters).', 'error');
                $('#taics-topic').focus();
                return;
            }

            // v4.0.7: Validate video slot is populated for video context modes
            // v4.1.2 FIX: Use correct field ID (#video-url-N, not #taics-video-url-N)
            if (isVideoContextMode) {
                const requiredSlot = (generationMode === 'ai_with_video_channel_context') ? 2 : 1;
                const slotUrl = $(`#video-url-${requiredSlot}`).val() || '';
                if (slotUrl.trim().length < 5) {
                    const slotName = requiredSlot === 2 ? 'Channel URL in Slot 2' : 'Video URL in Slot 1';
                    this.showNotification(`Please add a ${slotName} in Layout Templates tab.`, 'error');
                    return;
                }
            }

            let photos = [];
            if (window.TAICS_Photo_Positions && typeof window.TAICS_Photo_Positions.getValue === 'function') {
                photos = window.TAICS_Photo_Positions.getValue();
            }

            // AUTOSAVE REVOLUCIJA: Collect videos from profile
            let videos = [];
            if (window.TaicsVideoManager && typeof window.TaicsVideoManager.getValue === 'function') {
                videos = window.TaicsVideoManager.getValue();
            }

            const webSources = (window.TAICS_Websources_Input && typeof window.TAICS_Websources_Input.getValue === 'function')
                                ? window.TAICS_Websources_Input.getValue()
                                : [];

            // Collect current layout template data (ID and canvas)
            let layoutTemplate = {};
            if (window.TAICS_Profile_Buttons && typeof window.TAICS_Profile_Buttons.collectLayoutTemplateDataWithCanvas === 'function') {
                layoutTemplate = window.TAICS_Profile_Buttons.collectLayoutTemplateDataWithCanvas();
            } else {
                // Fallback if Profile Buttons not available
                const templateId = $('input[name="layout_template"]:checked').val() || '1';
                layoutTemplate = { template_id: parseInt(templateId) };
            }

            // AUTOSAVE REVOLUCIJA: Add videos to layout template
            if (videos && videos.length > 0) {
                layoutTemplate.videos = videos;
            }

            if (!activeProfileId) {
                this.showNotification('No active profile selected. Please select or create a profile.', 'warning');
                return;
            }

            // v4.0.0: Get video context mode from video slot transformation
            let videoContextMode = 'video_url';
            const $videoSection = $('.taics-video-section');
            if ($videoSection.length > 0 && $videoSection.data('video_context_mode')) {
                videoContextMode = $videoSection.data('video_context_mode');
            }

            const provider = $('#taics-ai-provider').val();
            const model = $('#taics-ai-model').val();
            if (!provider || !model) {
                this.showNotification('Select a provider and article model first.', 'error');
                return;
            }
            const generationData = {
                request_id: this.requestId(), provider, model,
                topic: topic,
                active_profile_id: activeProfileId,
                publish: publish,
                generate_ai_image: generateAIImage, // AI Image Generation flag (v3.3.0)
                // v5.0.0: send the current image model/resolution/quality/style/description
                // so a dropdown change applies to THIS article even before autosave
                // has written it into the profile
                ai_image_options: generateAIImage === '1' && window.TAICS_AI_Image_Toggle
                    ? JSON.stringify(window.TAICS_AI_Image_Toggle.getOptions())
                    : '',
                generation_mode: generationMode,
                video_context_mode: videoContextMode, // v4.0.0: Video URL or Channel context
                photos: photos, // Add collected photos
                web_sources: webSources, // Add collected web sources
                layout_template: layoutTemplate // Add collected layout settings
            };
            
            const run = this.startArticle(generationData, $button);
            const profiles = window.TAICS_Profile_Buttons;
            if (!await profiles.flushSettings() || profiles.activeProfile !== activeProfileId) {
                run.finish('error', 'Generation stopped', 'Wait for the active profile to finish saving. Check settings if this persists.');
                return;
            }
            run.update(['sent']);
            $.ajax({
                url: window.taicsData.ajax_url, type: 'POST', dataType: 'json', timeout: 420000,
                data: {...generationData, action: 'taics_generate_content', nonce: window.taicsData.nonce}
            }).done(response => {
                const data = response?.data || {};
                if (!response?.success || !data.post_id) {
                    run.finish('error', 'Generation failed', data.message || (typeof data === 'string' ? data : 'No article ID returned. Check History before retrying.'), data.steps);
                    return;
                }
                const warning = (generateAIImage === '1' && !data.ai_image_generated)
                    || data.status !== (publish ? 'publish' : 'draft') || data.steps?.includes('fallback');
                const status = data.status === 'publish' ? 'Published' : data.status === 'draft' ? 'Draft saved' : 'Status: ' + data.status;
                run.finish(warning ? 'warning' : 'success', status + ' · #' + data.post_id,
                    [data.title, data.ai_image_message].filter(Boolean).join('\n'), data.steps, data.model);
                $(document).trigger('taics_content_generated');
            }).fail((xhr, status) => {
                const reason = xhr.responseJSON?.data?.message || (xhr.responseText === '-1' ? 'Session expired. Reload the page.' :
                    'Connection interrupted (' + (xhr.status || status) + '). Check History before retrying.');
                run.finish('error', 'Generation not confirmed', reason, xhr.responseJSON?.data?.steps);
            });
        },

        requestId: function() {
            return Array.from(window.crypto.getRandomValues(new Uint8Array(16)), n => n.toString(16).padStart(2, '0')).join('');
        },

        // Generation gets its own popup. Profile/autosave notices must never replace it.
        startArticle: function(payload, button) {
            $('#taics-article-progress').remove();
            const labels = {
                start: ['Initializing', 'Preparing your request'],
                sent: ['Generating', 'Request sent · Waiting for WordPress'],
                validate: ['Validating', 'Checking profile and article settings'],
                prepare: ['Preparing', 'Preparing the instructions for the model'],
                sources: ['Reading sources', 'Reading web sources'],
                demo: ['Demo article', 'Generating the demo article'],
                text: ['Writing', 'AI is writing your article'],
                fallback: ['Trying fallback', 'Model unavailable · Trying the alternative model'],
                written: ['Text ready', 'Article text received'],
                layout: ['Formatting', 'Applying the article layout'],
                image: ['Creating image', 'Generating the AI image'],
                illustrated: ['Image ready', 'AI image received'],
                imageFailed: ['Image failed', 'Image failed · Continuing with the article'],
                save: ['Saving', 'Saving the article in WordPress']
            };
            const card = $('<section id="taics-article-progress" aria-label="Article generation"></section>')
                .attr('data-kind', 'working').prependTo('body');
            const top = $('<div class="taics-run-head"></div>').appendTo(card);
            const symbol = $('<i class="taics-run-icon" aria-hidden="true"></i>').appendTo(top);
            const title = $('<strong role="status" aria-live="polite"></strong>').appendTo(top);
            const clock = $('<time></time>').appendTo(top);
            const close = $('<button type="button" aria-label="Dismiss generation report" hidden>×</button>')
                .appendTo(top).on('click', () => card.remove());
            const context = $('<div class="taics-run-context"></div>').appendTo(card);
            function drawContext(model) {
                context.text([payload.provider.toUpperCase(), payload.provider === 'demo' ? '' : model,
                    'Image ' + (payload.generate_ai_image === '1' ? 'ON' : 'OFF'),
                    payload.publish ? 'Publish' : 'Draft'].filter(Boolean).join(' · '));
            }
            drawContext(payload.model);
            const message = $('<div class="taics-run-message"></div>').appendTo(card);
            const details = $('<details><summary>Generation log</summary><ol></ol></details>').appendTo(card);
            const log = details.find('ol');
            const seen = new Set();
            let active = true, stage = 'start', pending = false;
            const started = Date.now();
            const main = button.find('.taics-btn-text-single'), sub = button.find('.taics-run-time');
            const oldMain = main.text(), oldSub = sub.text();
            const locked = $('#publish-toggle-btn, #generate_ai_image, #ai-provider, .ai-profile-btn-medium')
                .filter(':enabled').prop('disabled', true);
            button.prop('disabled', true).attr('aria-busy', 'true').addClass('generating');
            function tick() {
                const sec = Math.floor((Date.now() - started) / 1000);
                const elapsed = Math.floor(sec / 60) + ':' + String(sec % 60).padStart(2, '0');
                clock.text(elapsed);
                sub.text('Working · ' + elapsed);
                if (sec === 0) message.text('Please keep this page open.');
                if (sec >= 10) message.text('Still working · Please keep this page open.');
            }
            function update(steps) {
                if (!active || !Array.isArray(steps)) return;
                steps.forEach(step => {
                    if (!Object.prototype.hasOwnProperty.call(labels, step) || seen.has(step)) return;
                    seen.add(step);
                    stage = step;
                    main.text(labels[stage][0]);
                    title.text(labels[stage][1]);
                    $('<li>').text(labels[stage][1]).appendTo(log);
                    card.attr('data-step', stage);
                    if (details.prop('open')) card.scrollTop(card[0].scrollHeight);
                });
            }
            tick();
            update(['start']);
            const timer = setInterval(tick, 1000);
            const poll = setInterval(() => {
                if (!active || pending || stage === 'start') return;
                pending = true;
                $.ajax({
                    url: window.taicsData.ajax_url, method: 'POST', timeout: 5000,
                    data: {action: 'taics_generation_status', nonce: window.taicsData.nonce, request_id: payload.request_id}
                }).done(res => update(res.data?.steps)).always(() => { pending = false; });
            }, 1500);
            return {
                update,
                finish(kind, heading, body, steps, model) {
                    if (!active) return;
                    update(steps);
                    active = false;
                    clearInterval(timer);
                    clearInterval(poll);
                    locked.prop('disabled', false);
                    window.TAICS_AI_Image_Toggle?.resetOnProfileLoad();
                    window.TAICS_Publish_Toggle?.setPublishState(false);
                    main.text(oldMain);
                    sub.text(oldSub);
                    button.prop('disabled', false).removeClass('generating').removeAttr('aria-busy');
                    if (model) drawContext(model);
                    card.attr('data-kind', kind).scrollTop(0);
                    symbol.text(kind === 'error' ? '×' : kind === 'warning' ? '!' : '✓');
                    title.text(heading);
                    message.text(body);
                    $('<li>').text(heading).appendTo(log);
                    close.prop('hidden', false);
                    if (kind === 'error' || kind === 'warning') {
                        details.prop('open', true);
                    } else {
                        setTimeout(() => {
                            if (!details.prop('open') && !card.is(':hover') && !card.find(':focus').length) card.remove();
                        }, 12000);
                    }
                }
            };
        },
        showNotification: function(message, type, duration = 4000) {
            // Use the correct method name from the enhanced notifications system
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.showNotification === 'function') {
                window.TAICS_Notifications.showNotification(message, type, duration);
            } else if (window.TAICS_Dashboard && typeof window.TAICS_Dashboard.showNotification === 'function') {
                window.TAICS_Dashboard.showNotification(message, type, duration);
            } else {
                // Fallback: create simple toast notification
                this.createFallbackNotification(message, type, duration);
            }
        },

        createFallbackNotification: function(message, type, duration) {
            // Create container if it doesn't exist
            let container = $('#taics-toast-container');
            if (container.length === 0) {
                container = $('<div id="taics-toast-container"></div>').appendTo('body');
            }

            // Create toast
            const toast = $(`<div class="taics-toast taics-toast-${type}">${message}</div>`);
            container.append(toast);

            // Show toast
            setTimeout(() => {
                toast.addClass('taics-toast-show');
            }, 50);

            // Hide toast after duration
            setTimeout(() => {
                toast.removeClass('taics-toast-show');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, duration);
        }
    };

    $(document).ready(function() {
        TAICS_Generate_Button.init();
    });

    window.TAICS_Generate_Button = TAICS_Generate_Button;

})(jQuery);