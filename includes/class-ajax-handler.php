<?php
/**
 * TAICS AJAX Handler Class - WordPress Security Compliant Version
 *
 * @package TAICS_Content_Assistant
 * @version 2.5.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Include required classes
require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
require_once plugin_dir_path(__FILE__) . 'class-video-manager.php';

class TAICS_Ajax_Handler {
    
    private static $instance = null;
    
    public static function init(): void {
        add_action('wp_ajax_taics_generation_status', [__CLASS__, 'generation_status']);
        add_action('wp_ajax_taics_generate_content', [__CLASS__, 'handle_generate_content']);
        add_action('wp_ajax_taics_save_profile', [__CLASS__, 'ajax_save_profile']);
        add_action('wp_ajax_taics_autosave_profile', [__CLASS__, 'handle_autosave_profile']);  // AutoSave Revolution v3.4.0
        add_action('wp_ajax_taics_load_profiles', [__CLASS__, 'handle_load_profiles']);
        add_action('wp_ajax_taics_delete_profile', [__CLASS__, 'handle_delete_profile']);
        add_action('wp_ajax_taics_load_profile', [__CLASS__, 'handle_load_profile']);
        add_action('wp_ajax_taics_save_auto_publish', [__CLASS__, 'handle_save_auto_publish']);
        add_action('wp_ajax_taics_save_dark_mode', [__CLASS__, 'handle_save_dark_mode']);
        add_action('wp_ajax_taics_save_show_credits', [__CLASS__, 'handle_save_show_credits']);
        add_action('wp_ajax_taics_save_profile_simple', [__CLASS__, 'ajax_save_profile_simple']);
        add_action('wp_ajax_taics_load_profile_simple', [__CLASS__, 'ajax_load_profile_simple']);
        add_action('wp_ajax_taics_save_content_rules', [__CLASS__, 'handle_save_content_rules']);
        add_action('wp_ajax_taics_load_content_rules', [__CLASS__, 'handle_load_content_rules']);
        add_action('wp_ajax_taics_upload_photo', [__CLASS__, 'handle_upload_photo']);
        add_action('wp_ajax_taics_delete_photo', [__CLASS__, 'handle_delete_photo']);
        add_action('wp_ajax_taics_load_more_history', [self::get_instance(), 'handle_load_more_history']);
        add_action('wp_ajax_taics_add_to_schedule', [__CLASS__, 'handle_add_to_schedule']);
        add_action('wp_ajax_taics_get_scheduler_stats', [__CLASS__, 'handle_get_scheduler_stats']);
        add_action('wp_ajax_taics_delete_post', [__CLASS__, 'handle_delete_post']);
        add_action('wp_ajax_taics_get_available_models', [__CLASS__, 'handle_get_available_models']);
        add_action('wp_ajax_taics_clear_model_cache', [__CLASS__, 'handle_clear_model_cache']);
        add_action('wp_ajax_taics_reset_license_to_free', [__CLASS__, 'handle_reset_license_to_free']);
        add_action('wp_ajax_taics_save_profile_name', [__CLASS__, 'handle_save_profile_name']);

        // v4.0.0: Photo save/load handlers for photo-positions.js
        add_action('wp_ajax_taics_save_photos', [__CLASS__, 'handle_save_photos']);
        add_action('wp_ajax_taics_load_photos', [__CLASS__, 'handle_load_photos']);

        // v4.1.0: Video slot data persistence (layout-templates-tab inline script)
        add_action('wp_ajax_taics_save_video_data', [__CLASS__, 'handle_save_video_data']);

        // v4.1.0: Channel Monitor
        add_action('wp_ajax_taics_activate_monitor',   [__CLASS__, 'handle_activate_monitor']);
        add_action('wp_ajax_taics_deactivate_monitor', [__CLASS__, 'handle_deactivate_monitor']);
        add_action('wp_ajax_taics_get_monitor_status', [__CLASS__, 'handle_get_monitor_status']);
    }

    public static function get_instance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Sanitize profile data - handles API keys specially
     * DRY principle: Centralized sanitization to avoid code duplication
     *
     * @since 4.0.5
     * @param array<string, mixed> $profile_data_raw Raw profile data from input
     * @return array<string, mixed> Sanitized profile data
     */
    private static function sanitize_profile_data(array $profile_data_raw): array {
        $profile_data = [];
        
        foreach ($profile_data_raw as $key => $value) {
            if ($key === 'ai_settings' && is_array($value)) {
                // Handle ai_settings with special care for api_key
                $ai_settings = [];
                foreach ($value as $ai_key => $ai_value) {
                    if ($ai_key === 'api_key') {
                        // CRITICAL: Preserve API key exactly - do NOT sanitize
                        $ai_settings[$ai_key] = is_string($ai_value) ? $ai_value : '';
                    } elseif (is_string($ai_value)) {
                        $ai_settings[$ai_key] = sanitize_text_field($ai_value);
                    } else {
                        $ai_settings[$ai_key] = $ai_value;
                    }
                }
                $profile_data[$key] = $ai_settings;
            } elseif (is_string($value)) {
                $profile_data[$key] = sanitize_text_field($value);
            } elseif (is_array($value)) {
                // Handle layout_template photos/videos specially to preserve URLs
                if ($key === 'layout_template' && is_array($value)) {
                    $profile_data[$key] = [];
                    foreach ($value as $layout_key => $layout_value) {
                        if (($layout_key === 'photos' || $layout_key === 'videos') && is_array($layout_value)) {
                            // Preserve URLs and special characters in photos/videos
                            $profile_data[$key][$layout_key] = $layout_value;
                        } else {
                            $profile_data[$key][$layout_key] = is_string($layout_value) ? sanitize_text_field($layout_value) : $layout_value;
                        }
                    }
                } elseif ($key === 'content_rules' && is_array($value)) {
                    // Let the Profile Manager's sanitize_content_rules handle this
                    $profile_data[$key] = $value;
                } elseif ($key === 'ai_image' && is_array($value)) {
                    // Preserve ai_image structure
                    $profile_data[$key] = $value;
                } elseif ($key === 'extras' && is_array($value)) {
                    // Preserve extras structure
                    $profile_data[$key] = $value;
                } else {
                    $profile_data[$key] = map_deep($value, 'sanitize_text_field');
                }
            } else {
                $profile_data[$key] = $value;
            }
        }
        
        return $profile_data;
    }
        
    private static function request_id() {
        $id = sanitize_text_field(wp_unslash($_POST['request_id'] ?? ''));
        return preg_match('/^[a-zA-Z0-9_-]{12,80}$/D', $id) ? $id : '';
    }

    public static function generation_status(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        $id = self::request_id();
        if (!$id || !current_user_can('edit_posts')) {
            wp_send_json_error('Invalid request.', 403);
        }
        wp_send_json_success(['steps' => get_transient(TAICS_Generation_Progress::key($id)) ?: []]);
    }

    public static function handle_generate_content(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            return;
        }
        
        try {
            $request_id = self::request_id();
            if (empty($_POST['bulk'])) {
                TAICS_Generation_Progress::start($request_id);
            }
            // Get generation mode first to handle video context validation
            $generation_mode = isset($_POST['generation_mode']) ? sanitize_text_field(wp_unslash($_POST['generation_mode'])) : 'ai_only';
            
            // v4.0.0: For video context mode, topic is optional (will be derived from video metadata)
            $is_video_url_context_mode = ($generation_mode === 'ai_with_video_url_context');
            $is_video_channel_context_mode = ($generation_mode === 'ai_with_video_channel_context');
            $is_video_context_mode = $is_video_url_context_mode || $is_video_channel_context_mode;
            
            if (!$is_video_context_mode && (empty($_POST['topic']) || empty($_POST['active_profile_id']))) {
                throw new RuntimeException('Topic and profile are required.');
            }

            $args = [
                'topic' => sanitize_text_field(wp_unslash($_POST['topic'] ?? '')),
                'active_profile_id' => intval($_POST['active_profile_id'] ?? 0),
                'request_id' => $request_id,
                'provider' => sanitize_key(wp_unslash($_POST['provider'] ?? '')),
                'model' => sanitize_text_field(wp_unslash($_POST['model'] ?? '')),
                'publish'           => isset($_POST['publish']) && $_POST['publish'] === 'true',
                'generate_ai_image' => empty($_POST['bulk']) && ($_POST['generate_ai_image'] ?? '') === '1' ? '1' : '0', // AI Image Generation flag (v3.3.0)
                'photos'            => [], // Default to empty array
                'web_sources'       => [], // Default to empty array
                'layout_template'   => [], // Default to empty array
                'generation_mode'    => isset($_POST['generation_mode']) ? sanitize_text_field(wp_unslash($_POST['generation_mode'])) : 'ai_only', // v3.9.0: Generation mode
                'video_url'         => isset($_POST['video_url']) ? esc_url_raw(wp_unslash($_POST['video_url'])) : '' // v3.9.0: Video URL for video context mode
            ];

            // Sanitize layout template if sent
            if (isset($_POST['layout_template']) && is_array($_POST['layout_template'])) {
                // We use map_deep but allow basic HTML in canvas if needed
                $layout_raw = map_deep(wp_unslash($_POST['layout_template']), 'sanitize_text_field');
                
                $args['layout_template'] = [
                    'template_id' => isset($layout_raw['template_id']) ? intval($layout_raw['template_id']) : 1,
                    'advanced_template_canvas' => isset($layout_raw['advanced_template_canvas']) ? $layout_raw['advanced_template_canvas'] : []
                ];
                
                // We DO NOT use sanitize_text_field here for canvas because it strips HTML tags which breaks Custom Text elements.
                // Instead we rely on kses filtering on output or more specific sanitization if needed.
                /*
                if (!empty($args['layout_template']['advanced_template_canvas'])) {
                     $args['layout_template']['advanced_template_canvas'] = map_deep($args['layout_template']['advanced_template_canvas'], 'sanitize_text_field');
                }
                */
            }

            // CRITICAL FIX v3.4.2: Load profile FIRST - needed for both photos and videos
            require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
            $profile_manager = new TAICS_Profile_Manager();
            $profile = $profile_manager->get_profile($args['active_profile_id']);

            // v6.0.2: PREMIUM limits are enforced here on the server. Before, only
            // the dashboard disabled the options, so a direct request could use them.
            $license_manager = TAICS_License_Manager::get_instance();
            if (!$license_manager->is_premium()) {
                $premium_error = '';
                $template_id = isset($args['layout_template']['template_id']) ? intval($args['layout_template']['template_id'])
                    : intval($profile['layout_template']['template_id'] ?? ($profile['selected_template'] ?? 1));

                if ($is_video_context_mode) {
                    $premium_error = __('Generating articles from videos and channels requires a PREMIUM license.', 'technodrome-ai-content-assistant');
                } elseif (intval($args['active_profile_id']) > 3) {
                    $premium_error = __('Profiles 4-6 require a PREMIUM license.', 'technodrome-ai-content-assistant');
                } elseif (($profile['content_length'] ?? '') === 'extended') {
                    $premium_error = __('Extended length requires a PREMIUM license.', 'technodrome-ai-content-assistant');
                } elseif ($template_id > 3) {
                    $premium_error = __('Templates 4-6 require a PREMIUM license.', 'technodrome-ai-content-assistant');
                }

                if ($premium_error !== '') {
                    throw new RuntimeException($premium_error);
                }
            }

            // Handle photos - load from frontend or profile
            if (isset($_POST['photos']) && is_array($_POST['photos']) && !empty($_POST['photos'])) {
                // Photos sent from frontend - process them
                $photos_raw = map_deep(wp_unslash($_POST['photos']), 'sanitize_text_field');

                foreach ($photos_raw as $photo_data) {
                    if (is_array($photo_data)) {
                        $sanitized_photo = [
                            'slot' => isset($photo_data['slot']) ? intval($photo_data['slot']) : 0,
                            'id'   => isset($photo_data['id']) ? intval($photo_data['id']) : 0,
                            'url'  => isset($photo_data['url']) ? esc_url_raw($photo_data['url']) : '',
                            'alt'  => isset($photo_data['alt']) ? sanitize_text_field($photo_data['alt']) : '',
                            'link' => isset($photo_data['link']) ? esc_url_raw($photo_data['link']) : '' // IMPORTANT: Include photo link for clickable images
                        ];

                        // Only add photos with a valid URL
                        if (!empty($sanitized_photo['url'])) {
                            $args['photos'][] = $sanitized_photo;
                        }
                    }
                }
            } else {
                // No photos sent from frontend - load from profile
                // Load photos from profile
                $profile_photos = isset($profile['layout_template']['photos']) ? $profile['layout_template']['photos'] : [];

                if (!empty($profile_photos) && is_array($profile_photos)) {
                    foreach ($profile_photos as $photo_data) {
                        if (is_array($photo_data) && !empty($photo_data['url'])) {
                            $sanitized_photo = [
                                'slot' => isset($photo_data['slot']) ? intval($photo_data['slot']) : 0,
                                'id'   => isset($photo_data['id']) ? intval($photo_data['id']) : 0,
                                'url'  => esc_url_raw($photo_data['url']),
                                'alt'  => isset($photo_data['alt']) ? sanitize_text_field($photo_data['alt']) : '',
                                'link' => isset($photo_data['link']) ? esc_url_raw($photo_data['link']) : ''
                            ];

                            if (!empty($sanitized_photo['url'])) {
                                $args['photos'][] = $sanitized_photo;
                            }
                        }
                    }
                }
            }

            // AUTOSAVE REVOLUCIJA: Load videos and AI settings from profile

            // Get videos from profile layout_template
            $profile_videos = isset($profile['layout_template']['videos']) ? $profile['layout_template']['videos'] : [];

            // Get AI Image settings from profile
            $ai_image_settings = isset($profile['ai_image']) ? $profile['ai_image'] : [
                'enabled' => false,
                'count' => 1,
                'style' => 'photo',
                'model' => 'auto',
                'size' => 'auto',
                'quality' => 'standard',
                'prompt' => ''
            ];

            // v5.0.0: the dashboard may send image settings for THIS article that the
            // profile has not been autosaved with yet — those win over the stored ones.
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified at the top of this handler
            $ai_image_settings['enabled'] = $args['generate_ai_image'] === '1';
            $ai_image_settings['prompt'] = '';
            if ($ai_image_settings['enabled'] && isset($_POST['ai_image_options'])) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce already verified at the top of this handler
                $posted_image_options = json_decode(
                    sanitize_textarea_field(wp_unslash($_POST['ai_image_options'])),
                    true
                );

                if (is_array($posted_image_options)) {
                    foreach (['model', 'size', 'quality', 'style'] as $image_key) {
                        if (!empty($posted_image_options[$image_key])) {
                            $ai_image_settings[$image_key] = sanitize_text_field($posted_image_options[$image_key]);
                        }
                    }

                    if (isset($posted_image_options['prompt'])) {
                        $ai_image_settings['prompt'] = sanitize_textarea_field($posted_image_options['prompt']);
                    }
                }
            }

            $args['videos'] = $profile_videos;
            $args['ai_image'] = $ai_image_settings;

            // CRITICAL FIX: Merge layout_template data from profile into args
            // This ensures photos and videos are available to content generator
            if (isset($profile['layout_template']) && is_array($profile['layout_template'])) {
                // Merge profile's layout_template with POST layout_template
                $args['layout_template'] = array_merge(
                    $profile['layout_template'],
                    $args['layout_template']
                );

                // Ensure photos and videos are in layout_template for insert functions
                if (empty($args['layout_template']['photos']) && !empty($args['photos'])) {
                    $args['layout_template']['photos'] = $args['photos'];
                }
                if (empty($args['layout_template']['videos']) && !empty($profile_videos)) {
                    $args['layout_template']['videos'] = $profile_videos;
                }
            }

            // CRITICAL FIX: Also include videos in layout_template for Template 6
            if (isset($args['layout_template']['advanced_template_canvas']) && !empty($profile_videos)) {
                // Add video data to layout template for Custom Builder
                $args['layout_template']['videos'] = $profile_videos;
            }

            // Sanitize web sources if they are sent
            if (isset($_POST['web_sources']) && is_array($_POST['web_sources'])) {
                $web_sources_raw = map_deep(wp_unslash($_POST['web_sources']), 'sanitize_text_field');
                foreach ($web_sources_raw as $source) {
                    if (!empty($source) && filter_var($source, FILTER_VALIDATE_URL)) {
                        $args['web_sources'][] = esc_url_raw($source);
                    }
                }
            }

            // v3.9.0: Video Context Mode - Get video metadata if in video context mode
            // v4.0.0: Video URL comes from frontend POST layout_template.videos (sent as numeric array with 'slot' field)
            if ($is_video_url_context_mode || $is_video_channel_context_mode) {
                // Determine which slot to use based on mode
                $selected_slot = $is_video_channel_context_mode ? 2 : 1;
                
                // Video URL from frontend layout_template.videos
                $video_url = '';
                $video_title = ''; // Custom title for channel mode
                
                // DEBUG: Log profile_videos
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log,WordPress.PHP.DevelopmentFunctions.error_log_print_r
                    error_log('TAICS Video Context - profile_videos: ' . print_r($profile_videos, true));
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log('TAICS Video Context - selected_slot: ' . $selected_slot);
                }
                
                // Use profile_videos which is already loaded - video data has 'slot' field inside each element
                if (!empty($profile_videos) && is_array($profile_videos)) {
                    foreach ($profile_videos as $video_data) {
                        // Video data has 'slot' field to identify which slot it belongs to
                        if (is_array($video_data) && isset($video_data['slot']) && intval($video_data['slot']) === $selected_slot) {
                            if (!empty($video_data['url'])) {
                                $video_url = esc_url_raw($video_data['url']);
                                // For channel mode, also get custom title if provided
                                if ($is_video_channel_context_mode && !empty($video_data['title'])) {
                                    $video_title = sanitize_text_field($video_data['title']);
                                }
                                if (defined('WP_DEBUG') && WP_DEBUG) {
                                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                                    error_log('TAICS Video Context - FOUND video URL: ' . $video_url);
                                }
                                break;
                            }
                        }
                    }
                }
                
                if (empty($video_url)) {
                    // No video URL found - error
                    if ($is_video_channel_context_mode) {
                        throw new RuntimeException('No channel found in Video Slot 2. Please add a channel URL.');
                    } else {
                        throw new RuntimeException('No video found in Video Slot 1. Please add a video URL.');
                    }
                    return;
                }
                
                // v4.0.0: For video context mode, use video/channel metadata as topic
                TAICS_Generation_Progress::step('sources');
                $video_manager = TAICS_Video_Manager::get_instance();
                
                if ($is_video_channel_context_mode) {
                    // Video Channel Context mode
                    $channel_metadata = $video_manager->get_channel_metadata($video_url);
                    $args['video_channel_metadata'] = $channel_metadata;
                    $args['video_context_type'] = 'channel';
                    
                    // Get channel videos for content generation
                    $channel_videos = $video_manager->get_channel_videos($video_url, 5);
                    $args['channel_videos'] = $channel_videos;
                    
                    // v4.0.4: Use video title from channel as topic, fallback to channel name or URL
                    $video_title = '';
                    if (!empty($channel_videos) && is_array($channel_videos)) {
                        // Get title from first video in channel
                        foreach ($channel_videos as $video) {
                            if (!empty($video['title'])) {
                                $video_title = $video['title'];
                                break;
                            }
                        }
                    }
                    $args['topic'] = !empty($video_title) ? $video_title : (!empty($channel_metadata['channel_name']) ? $channel_metadata['channel_name'] : $video_url);
                    
                    // Store channel name for credit in article content
                    $args['channel_name'] = $channel_metadata['channel_name'] ?? '';
                    
                    // Store channel description for content generation
                    $args['channel_description'] = $channel_metadata['channel_description'] ?? '';
                } else {
                    // Video URL Context mode (single video)
                    $video_context_metadata = $video_manager->get_video_context_metadata($video_url);
                    $args['video_context_metadata'] = $video_context_metadata;
                    $args['video_context_type'] = 'url';
                    
                    // v4.0.4: Use video title from metadata as topic, fallback to URL
                    $video_title = !empty($video_context_metadata['video_title']) ? $video_context_metadata['video_title'] : $video_url;
                    $args['topic'] = $video_title;
                }
                
                $args['video_url'] = $video_url;
                $args['selected_video_slot'] = $selected_slot;
            }

            require_once plugin_dir_path(__FILE__) . 'class-content-generator.php';
            
            $result = TAICS_Content_Generator::generate($args);
            $result['steps'] = TAICS_Generation_Progress::finish();
            wp_send_json_success($result);
        } catch (Throwable $e) {
            $message = $e instanceof Exception ? $e->getMessage() : 'Generation failed. Check the WordPress error log.';
            if (!empty($profile['ai_settings']['api_key'])) {
                $message = str_replace($profile['ai_settings']['api_key'], '[redacted]', $message);
            }
            $steps = TAICS_Generation_Progress::finish();
            wp_send_json_error($steps ? ['message' => $message, 'steps' => $steps] : $message);
        }
    }
    
    public static function ajax_save_profile(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['profile_number'])) {
            wp_send_json_error(esc_html__('Profile number missing', 'technodrome-ai-content-assistant'));
            exit;
        }

        $profile_number = intval(wp_unslash($_POST['profile_number']));
        if ($profile_number < 1 || $profile_number > 6) {
            wp_send_json_error(esc_html__('Invalid profile number', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['profile_data'])) {
            wp_send_json_error(esc_html__('Profile data missing', 'technodrome-ai-content-assistant'));
            exit;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below with special handling for API keys
        $profile_data_raw = wp_unslash($_POST['profile_data']);

        // Use centralized sanitization method (v4.0.5 - DRY principle)
        $profile_data = self::sanitize_profile_data($profile_data_raw);

        $profile_name = isset($_POST['profile_name']) ? sanitize_text_field(wp_unslash($_POST['profile_name'])) : '';

        // Profile Manager će sanitizovati sve podatke koristeći svoju internu logiku
        $profile_manager = new TAICS_Profile_Manager();
        $result = $profile_manager->save_profile($profile_number, $profile_data, $profile_name);

        if ($result) {
            wp_send_json_success(['message' => esc_html__('Profile saved successfully', 'technodrome-ai-content-assistant')]);
        } else {
            wp_send_json_error(esc_html__('Failed to save profile', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * AutoSave Profile Handler (v3.4.0 - AutoSave Revolution)
     *
     * Brza verzija za čuvanje profila pri svakodnevnim izmenama.
     * Koristi se sa frontend AutoSave sistemom (debouncing, 500ms).
     */
    public static function handle_autosave_profile(): void {
        // v4.1.5 FIX: Nonce verification FIRST, before any data processing
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        // Permission check
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            return;
        }

        try {
            // FORMDATA approach - izbegava .htaccess probleme sa JSON
            $input_data = array();

            // Očekujemo FormData sa profile_data kao JSON string
            if (!empty($_POST['profile_data'])) {
                // KRITIČNO: NE koristiti sanitize_text_field jer uništava JSON!
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                $profile_data_json = wp_unslash($_POST['profile_data']);
                $decoded = json_decode($profile_data_json, true);

                if (is_array($decoded)) {
                    $input_data = $decoded;
                } else {
                    wp_send_json_error(array(
                        'message' => 'Invalid profile data format'
                    ));
                    return;
                }
            } else {
                wp_send_json_error(array('message' => 'Profile data missing'));
                return;
            }

            // Validate profile number - iz $_POST jer je FormData
            if (empty($_POST['profile_number'])) {
                wp_send_json_error(esc_html__('Profile number missing', 'technodrome-ai-content-assistant'));
                return;
            }

            $profile_number = intval(wp_unslash($_POST['profile_number']));
            if ($profile_number < 1 || $profile_number > 6) {
                wp_send_json_error(esc_html__('Invalid profile number', 'technodrome-ai-content-assistant'));
                return;
            }

            // Profile data je već parsiran iz JSON-a u $input_data
            $profile_data_raw = $input_data;

            // CRITICAL FIX v3.3.1: Do NOT sanitize API keys
            $profile_data = array();
            // Use centralized sanitization method (v4.0.5 - DRY principle)
            $profile_data = self::sanitize_profile_data($profile_data_raw);

            // LICENSE CHECK: Temporarily disabled - methods not implemented yet
            // TODO: Implement license validation methods in TAICS_License_Manager
            // - get_max_photo_positions()
            // - get_allowed_video_platforms()
            // - get_allowed_templates()

            // Save profile
            $profile_manager = new TAICS_Profile_Manager();
            $result = $profile_manager->save_profile($profile_number, $profile_data);

            if ($result) {
                wp_send_json_success(array(
                    'profile_number' => $profile_number,
                    'timestamp' => current_time('mysql')
                ));
            } else {
                wp_send_json_error(esc_html__('Failed to save profile', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            // Log the error for debugging
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS AutoSave Error: ' . $e->getMessage());
            }
            wp_send_json_error(array(
                'message' => 'AutoSave error: ' . esc_html($e->getMessage()),
                'debug' => defined('WP_DEBUG') && WP_DEBUG ? $e->getFile() . ':' . $e->getLine() : null
            ));
        }
    }

    public static function ajax_save_profile_simple(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['profile_number'])) {
            wp_send_json_error(esc_html__('Profile number missing', 'technodrome-ai-content-assistant'));
            exit;
        }

        $profile_number = intval(wp_unslash($_POST['profile_number']));
        if ($profile_number < 1 || $profile_number > 6) {
            wp_send_json_error(esc_html__('Invalid profile number', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['profile_data'])) {
            wp_send_json_error(esc_html__('Profile data missing', 'technodrome-ai-content-assistant'));
            exit;
        }

        // Use centralized sanitization method (v4.0.5 - DRY principle)
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- array is sanitized field-by-field inside sanitize_profile_data() below
        $profile_data_raw = wp_unslash($_POST['profile_data']);
        
        if (!is_array($profile_data_raw)) {
            wp_send_json_error(esc_html__('Invalid profile data format', 'technodrome-ai-content-assistant'));
            exit;
        }

        $sanitized_profile_data = self::sanitize_profile_data($profile_data_raw);

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(esc_html__('User not logged in', 'technodrome-ai-content-assistant'));
            exit;
        }

        $meta_key = 'taics_profile_' . $profile_number;
        $updated = update_user_meta($user_id, $meta_key, $sanitized_profile_data);

        if ($updated === false) {
            wp_send_json_error(esc_html__('Failed to save profile', 'technodrome-ai-content-assistant'));
        } else {
            wp_send_json_success(['message' => esc_html__('Profile saved', 'technodrome-ai-content-assistant')]);
        }
    }
    
    public static function handle_load_profile(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['profile_number'])) {
            wp_send_json_error(esc_html__('Profile number missing', 'technodrome-ai-content-assistant'));
            exit;
        }

        $profile_number = intval(wp_unslash($_POST['profile_number']));
        if ($profile_number < 1 || $profile_number > 6) {
            wp_send_json_error(esc_html__('Invalid profile number', 'technodrome-ai-content-assistant'));
            exit;
        }

        $profile_manager = new TAICS_Profile_Manager();
        $profile = $profile_manager->get_profile($profile_number);

        if ($profile === false || empty($profile)) {
            wp_send_json_error(esc_html__('Profile not found', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($profile['ai_settings'])) {
            $profile['ai_settings'] = [
                'ai_provider' => $profile['ai_provider'] ?? 'demo',
                'ai_model' => $profile['ai_model'] ?? '',
                'api_key' => $profile['api_key'] ?? '',
            ];
            unset($profile['ai_provider']);
            unset($profile['ai_model']);
            unset($profile['api_key']);
        }

        wp_send_json_success($profile);
    }
    
    public static function ajax_load_profile_simple(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['profile_number'])) {
            wp_send_json_error(esc_html__('Profile number missing', 'technodrome-ai-content-assistant'));
            exit;
        }

        $profile_number = intval(wp_unslash($_POST['profile_number']));
        if ($profile_number < 1 || $profile_number > 6) {
            wp_send_json_error(esc_html__('Invalid profile number', 'technodrome-ai-content-assistant'));
            exit;
        }

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(esc_html__('User not logged in', 'technodrome-ai-content-assistant'));
            exit;
        }

        $meta_key = 'taics_profile_' . $profile_number;
        $profile_data = get_user_meta($user_id, $meta_key, true);

        if (!$profile_data || !is_array($profile_data)) {
            $profile_data = [];
        }

        wp_send_json_success(['profile_data' => $profile_data]);
    }

    public static function handle_save_auto_publish(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            if (!isset($_POST['auto_publish'])) {
                wp_send_json_error(esc_html__('Auto publish value missing', 'technodrome-ai-content-assistant'));
                exit;
            }
            
            $auto_publish = filter_var(wp_unslash($_POST['auto_publish']), FILTER_VALIDATE_BOOLEAN);
            $settings_manager = new TAICS_Settings();
            $result = $settings_manager->set_auto_publish(get_current_user_id(), $auto_publish);
            
            if ($result) {
                wp_send_json_success([
                    'message' => esc_html__('Auto publish setting saved successfully', 'technodrome-ai-content-assistant'),
                    'auto_publish' => $auto_publish
                ]);
            } else {
                wp_send_json_error(esc_html__('Failed to save auto publish setting', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to save auto publish setting', 'technodrome-ai-content-assistant'));
        }
    }

    public static function handle_save_dark_mode(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            if (!isset($_POST['dark_mode'])) {
                wp_send_json_error(esc_html__('Dark mode value missing', 'technodrome-ai-content-assistant'));
                exit;
            }

            $dark_mode = filter_var(wp_unslash($_POST['dark_mode']), FILTER_VALIDATE_BOOLEAN);

            $settings_manager = new TAICS_Settings();
            $result = $settings_manager->set_dark_mode(get_current_user_id(), $dark_mode);

            if ($result) {
                wp_send_json_success([
                    'message' => esc_html__('Dark mode setting saved successfully', 'technodrome-ai-content-assistant'),
                    'dark_mode' => $dark_mode
                ]);
            } else {
                wp_send_json_error(esc_html__('Failed to save dark mode setting', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to save dark mode setting', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * Handle save show credits AJAX request (v3.8.0)
     */
    public static function handle_save_show_credits(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            if (!isset($_POST['show_credits'])) {
                wp_send_json_error(esc_html__('Credit value missing', 'technodrome-ai-content-assistant'));
                exit;
            }

            $show_credits = filter_var(wp_unslash($_POST['show_credits']), FILTER_VALIDATE_BOOLEAN);

            // License check: FREE users cannot disable credits
            require_once plugin_dir_path(__FILE__) . 'class-license-manager.php';
            $license_manager = TAICS_License_Manager::get_instance();
            $license_data = $license_manager->get_license_data();
            $user_plan = $license_data['plan'] ?? 'free';

            if (!$show_credits && $user_plan === 'free') {
                wp_send_json_error(esc_html__('Removing credits requires PREMIUM plan', 'technodrome-ai-content-assistant'));
                exit;
            }

            $settings_manager = new TAICS_Settings();
            $result = $settings_manager->set_show_credits(get_current_user_id(), $show_credits);

            if ($result) {
                wp_send_json_success([
                    'message' => esc_html__('Credit setting saved successfully', 'technodrome-ai-content-assistant'),
                    'show_credits' => $show_credits
                ]);
            } else {
                wp_send_json_error(esc_html__('Failed to save credit setting', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to save credit setting', 'technodrome-ai-content-assistant'));
        }
    }

    public static function handle_load_profiles(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            $profile_manager = new TAICS_Profile_Manager();
            $profiles = $profile_manager->get_all_profiles();

            wp_send_json_success($profiles);

        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to load profiles', 'technodrome-ai-content-assistant'));
        }
    }

    public static function handle_delete_profile(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            if (!isset($_POST['profile_number'])) {
                wp_send_json_error(esc_html__('Profile number missing', 'technodrome-ai-content-assistant'));
                exit;
            }

            $profile_number = intval(wp_unslash($_POST['profile_number']));
            if ($profile_number < 1 || $profile_number > 6) {
                wp_send_json_error(esc_html__('Invalid profile number', 'technodrome-ai-content-assistant'));
                exit;
            }

            $profile_manager = new TAICS_Profile_Manager();
            $result = $profile_manager->delete_profile($profile_number);

            if ($result) {
                wp_send_json_success(esc_html__('Profile deleted successfully', 'technodrome-ai-content-assistant'));
            } else {
                wp_send_json_error(esc_html__('Failed to delete profile', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to delete profile', 'technodrome-ai-content-assistant'));
        }
    }

    public static function handle_save_content_rules(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            $rules_data = map_deep(wp_unslash($_POST), 'sanitize_text_field');
            
            $content_rules = [
                'headings' => wp_kses_post($rules_data['headings'] ?? ''),
                'guidelines' => wp_kses_post($rules_data['guidelines'] ?? ''),
                'web_sources' => array_filter(array_map('esc_url_raw', $rules_data['web_sources'] ?? []))
            ];

            $user_id = get_current_user_id();
            $result = update_user_meta($user_id, 'taics_content_rules', $content_rules);

            if ($result !== false) {
                wp_send_json_success(esc_html__('Content rules saved successfully', 'technodrome-ai-content-assistant'));
            } else {
                wp_send_json_error(esc_html__('Failed to save content rules', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to save content rules', 'technodrome-ai-content-assistant'));
        }
    }

    public static function handle_load_content_rules(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            $user_id = get_current_user_id();
            $content_rules = get_user_meta($user_id, 'taics_content_rules', true);

            if (!$content_rules || !is_array($content_rules)) {
                $content_rules = [
                    'headings' => '',
                    'guidelines' => '',
                    'web_sources' => []
                ];
            }

            wp_send_json_success($content_rules);
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to load content rules', 'technodrome-ai-content-assistant'));
        }
    }

    public static function handle_upload_photo(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('upload_files')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            if (empty($_FILES) || !isset($_FILES['photo'])) {
                wp_send_json_error(esc_html__('No file uploaded', 'technodrome-ai-content-assistant'));
                exit;
            }

            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $file_name = isset($_FILES['photo']['name']) ? sanitize_file_name(wp_unslash($_FILES['photo']['name'])) : '';
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $file_type = isset($_FILES['photo']['type']) ? sanitize_mime_type(wp_unslash($_FILES['photo']['type'])) : '';
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $file_tmp_name = isset($_FILES['photo']['tmp_name']) ? wp_unslash($_FILES['photo']['tmp_name']) : '';
            $file_error = isset($_FILES['photo']['error']) ? intval($_FILES['photo']['error']) : UPLOAD_ERR_NO_FILE;
            $file_size = isset($_FILES['photo']['size']) ? intval($_FILES['photo']['size']) : 0;

            if (empty($file_name) || empty($file_tmp_name) || $file_error !== UPLOAD_ERR_OK) {
                wp_send_json_error(esc_html__('Invalid file upload details or upload error', 'technodrome-ai-content-assistant'));
                exit;
            }

            if (!is_string($file_tmp_name) || !is_uploaded_file($file_tmp_name)) {
                wp_send_json_error(esc_html__('Invalid file upload - not a valid uploaded file', 'technodrome-ai-content-assistant'));
                exit;
            }
            
            $image_info = @getimagesize($file_tmp_name);
            if (!$image_info || empty($image_info['mime'])) {
                wp_send_json_error(esc_html__('Invalid image file.', 'technodrome-ai-content-assistant'));
                exit;
            }

            $detected_type = '';
            if (class_exists('finfo')) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $detected_type = $finfo->file($file_tmp_name);
            }
            if (empty($detected_type)) {
                $detected_type = $image_info['mime'];
            }

            $allowed_types = array(
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp',
            );
            if (!isset($allowed_types[$detected_type]) || $detected_type !== $image_info['mime']) {
                wp_send_json_error(esc_html__('Invalid file type. Only images are allowed.', 'technodrome-ai-content-assistant'));
                exit;
            }

            $safe_base_name = sanitize_file_name(pathinfo($file_name, PATHINFO_FILENAME));
            if ($safe_base_name === '') {
                $safe_base_name = 'taics-image';
            }

            $uploaded_file = [
                'name' => $safe_base_name . '.' . $allowed_types[$detected_type],
                'type' => $detected_type,
                'tmp_name' => $file_tmp_name,
                'error' => $file_error,
                'size' => $file_size
            ];
        
            if ($uploaded_file['size'] > 5 * 1024 * 1024) {
                wp_send_json_error(esc_html__('File too large. Maximum size is 5MB.', 'technodrome-ai-content-assistant'));
                exit;
            }

            $photo_manager = new TAICS_Photo_Manager();
            $result = $photo_manager->handle_upload($uploaded_file);

            if ($result['success']) {
                wp_send_json_success($result['data']);
            } else {
                wp_send_json_error($result['message']);
            }
            
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to upload photo', 'technodrome-ai-content-assistant'));
        }
    }

    public static function handle_delete_photo(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('delete_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            if (!isset($_POST['photo_id'])) {
                wp_send_json_error(esc_html__('Photo ID missing', 'technodrome-ai-content-assistant'));
                exit;
            }
            
            $photo_id = intval(wp_unslash($_POST['photo_id']));
            
            $photo_manager = new TAICS_Photo_Manager();
            $result = $photo_manager->delete_photo($photo_id);

            if ($result) {
                wp_send_json_success(esc_html__('Photo deleted successfully', 'technodrome-ai-content-assistant'));
            } else {
                wp_send_json_error(esc_html__('Failed to delete photo', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to delete photo', 'technodrome-ai-content-assistant'));
        }
    }

    public function handle_load_more_history() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        $offset = absint($_POST['offset'] ?? 0);
        $posts_per_page = 10;

        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
        $args = [
            'post_type' => ['post', 'page'],
            'posts_per_page' => $posts_per_page,
            'post_status' => ['publish', 'draft', 'pending', 'private'],
            'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
            'ignore_sticky_posts' => true,
            'author' => $user_id,
            'offset' => $offset
        ];

        $query = new WP_Query($args);
        $items = [];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();
                $status = get_post_status($post_id);

                $items[] = [
                    'id' => (int) $post_id,
                    'is_ai_generated' => get_post_meta($post_id, '_taics_generated', true) === '1'
                        || get_post_meta($post_id, 'taics_generated', true) === '1',
                    'ai_provider' => esc_html(get_post_meta($post_id, '_taics_provider', true)
                        ?: get_post_meta($post_id, 'taics_ai_provider', true)),
                    'title' => esc_html(get_the_title()),
                    'date' => esc_html(get_the_date('M j, Y')),
                    'word_count' => str_word_count(wp_strip_all_tags(get_the_content())),
                    'views' => intval(get_post_meta($post_id, 'taics_views', true)) ?: 'N/A',
                    'status' => esc_html($status),
                    'edit_link' => esc_url(get_edit_post_link($post_id)),
                    'view_link' => esc_url(get_permalink($post_id)),
                    'excerpt' => esc_html(wp_trim_words(get_the_content(), 75)),
                ];
            }
            wp_reset_postdata();
        }

        $total_posts = $query->found_posts;
        $next_offset = $offset + $posts_per_page;
        $has_more = $next_offset < $total_posts;

        wp_send_json_success([
            'items' => $items,
            'total' => $total_posts,
            'next_offset' => $next_offset,
            'has_more' => $has_more
        ]);
    }






    public static function handle_add_to_schedule(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        // License Check (v6.0.0: scheduler is PREMIUM-only)
        require_once plugin_dir_path(__FILE__) . 'class-license-manager.php';
        $license_manager = TAICS_License_Manager::get_instance();
        if (!$license_manager->has_feature_access('schedule_publishing')) {
            wp_send_json_error(esc_html__('This feature requires a PREMIUM license.', 'technodrome-ai-content-assistant'));
            exit;
        }

        // Sanitize and validate input
        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $date = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';
        $time = isset($_POST['time']) ? sanitize_text_field(wp_unslash($_POST['time'])) : '';
        $post_status_to_be = sanitize_key(wp_unslash($_POST['status'] ?? 'draft'));
        if (!in_array($post_status_to_be, ['draft', 'pending', 'publish'], true)
            || ($post_status_to_be === 'publish' && !current_user_can('publish_posts'))) {
            wp_send_json_error('Invalid or unauthorized publication status.');
        }
        $profile_id = isset($_POST['profile_id']) ? intval($_POST['profile_id']) : 0;

        if (empty($title) || empty($date) || empty($time) || empty($profile_id)) {
            wp_send_json_error(esc_html__('All fields are required.', 'technodrome-ai-content-assistant'));
            exit;
        }

        $scheduled_date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, wp_timezone());
        if (!$scheduled_date || $scheduled_date->format('Y-m-d H:i') !== $date . ' ' . $time) {
            wp_send_json_error('Invalid date or time for the site timezone.');
        }
        $time_to_schedule = $scheduled_date->getTimestamp();
        if ($time_to_schedule <= time()) {
            wp_send_json_error(esc_html__('Scheduled date must be in the future.', 'technodrome-ai-content-assistant'));
            exit;
        }

        // Category will be taken from profile, not from form
        $args = array(
            'title' => $title,
            'post_status_to_be' => $post_status_to_be,
            'profile_id' => $profile_id,
            'user_id' => get_current_user_id(),
        );

        if (!get_user_meta(get_current_user_id(), TAICS_Profile_Manager::PROFILE_META_PREFIX . $profile_id, true)) {
            wp_send_json_error('Save this profile before scheduling.');
        }
        $scheduled = TAICS_Scheduler::schedule($time_to_schedule, $args);

        if (is_wp_error($scheduled)) {
            wp_send_json_error(esc_html($scheduled->get_error_message()));
        } else {
            wp_send_json_success(esc_html__('Article scheduled.', 'technodrome-ai-content-assistant'));
        }
    }


    public static function handle_get_scheduler_stats(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        // v6.0.2: Action Scheduler or WP cron (see TAICS_Scheduler::schedule)
        $pending_articles = array();
        $current_user_id = get_current_user_id();
        $timezone = wp_timezone();

        foreach (TAICS_Scheduler::get_pending_jobs($current_user_id) as $job) {
            $job_args = $job['args'];
            $local = (new DateTime('@' . $job['timestamp']))->setTimezone($timezone);
            $category_name = 'N/A';
            $profile_id = isset($job_args['profile_id']) ? intval($job_args['profile_id']) : 0;

            if ($profile_id > 0) {
                require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
                $profile_manager = new TAICS_Profile_Manager();
                $profile = $profile_manager->get_profile($profile_id, $current_user_id);
                if (!empty($profile) && isset($profile['category'])) {
                    $category = get_term(intval($profile['category']));
                    $category_name = ($category && !is_wp_error($category)) ? $category->name : 'N/A';
                }
            }

            $pending_articles[] = array(
                'title'    => esc_html($job_args['title'] ?? ''),
                'date'     => esc_html($local->format('Y-m-d')),
                'time'     => esc_html($local->format('H:i')),
                'status'   => esc_html($job_args['post_status_to_be'] ?? 'draft'),
                'category' => esc_html($category_name),
            );
        }

        $today = new DateTime('today', new DateTimeZone(wp_timezone_string()));
        $start_of_week = (new DateTime('monday this week', new DateTimeZone(wp_timezone_string())))->setTime(0, 0);
        $start_of_month = (new DateTime('first day of this month', new DateTimeZone(wp_timezone_string())))->setTime(0, 0);

        $query_args = array(
            'post_type'      => 'post',
            'post_status'    => array('publish', 'draft', 'pending'),
            'posts_per_page' => -1,
            'author'         => get_current_user_id(),
            'meta_query'     => array(
                array(
                    'key'     => '_taics_generated',
                    'value'   => '1',
                    'compare' => '=',
                ),
            ),
            'date_query' => array(
                array(
                    'after'     => $start_of_month->format('Y-m-d H:i:s'),
                    'inclusive' => true,
                ),
            ),
        );

        $query = new WP_Query($query_args);

        $stats = array(
            'today'      => 0,
            'this_week'  => 0,
            'this_month' => $query->found_posts,
        );

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_date = new DateTime(get_the_date('Y-m-d H:i:s'), new DateTimeZone(wp_timezone_string()));
                if ($post_date >= $today) {
                    $stats['today']++;
                }
                if ($post_date >= $start_of_week) {
                    $stats['this_week']++;
                }
            }
        }
        wp_reset_postdata();

        wp_send_json_success(array(
            'pending_articles' => $pending_articles,
            'stats'            => $stats,
        ));
    }

    /**
     * Handles inline post deletion from History tab
     * WordPress Security Compliant.
     */
    public static function handle_delete_post(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        
        if (!current_user_can('delete_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            return;
        }

        if (!isset($_POST['post_id'])) {
            wp_send_json_error(esc_html__('Post ID missing', 'technodrome-ai-content-assistant'));
            return;
        }

        $post_id = intval(wp_unslash($_POST['post_id']));
        
        // Verify post exists and user owns it
        $post = get_post($post_id);
        if (!$post) {
            wp_send_json_error(esc_html__('Post not found', 'technodrome-ai-content-assistant'));
            return;
        }

        if (!current_user_can('delete_post', $post_id)) {
            wp_send_json_error(esc_html__('You can only delete your own posts', 'technodrome-ai-content-assistant'));
            return;
        }

        // Move to trash (safe delete)
        $result = wp_trash_post($post_id);

        if ($result) {
            wp_send_json_success([
                'message' => esc_html__('Post moved to trash successfully', 'technodrome-ai-content-assistant'),
                'post_id' => $post_id
            ]);
        } else {
            wp_send_json_error(esc_html__('Failed to delete post', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * Get available models for a given provider
     * v4.2.0: Returns hardcoded models only (no API calls)
     *
     * @since 3.5.0
     * @return void
     */
    public static function handle_get_available_models(): void {
        // Verify nonce without dying - allow graceful error handling
        if (empty($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'taics_ajax_nonce')) {
            wp_send_json_error(esc_html__('Security verification failed. Please refresh the page.', 'technodrome-ai-content-assistant'));
            return;
        }

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            return;
        }

        $provider = isset($_POST['provider']) ? sanitize_text_field(wp_unslash($_POST['provider'])) : '';

        if (empty($provider)) {
            wp_send_json_error(esc_html__('Provider is required', 'technodrome-ai-content-assistant'));
            return;
        }

        try {
            // v4.1.5: Use Model Manager — try dynamic first, fallback to hardcoded
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';

            // Try dynamic loading if API key provided
            $api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';
            $source = ($api_key !== '' && $provider !== 'demo') ? 'dynamic' : 'hardcoded';
            $models = TAICS_Model_Manager::get_dynamic_models($provider, $api_key);
            if (empty($models)) {
                wp_send_json_error('No matching article models reported for this account.');
            }

            wp_send_json_success([
                'models' => $models,
                'provider' => $provider,
                'api_valid' => $source === 'dynamic',
                'cached' => false,
                'source' => $source // v4.1.5: 'dynamic' or 'hardcoded'
            ]);

        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * Handle clear model cache request (v3.5.1)
     * v4.2.0: No longer needed - hardcoded models only, but kept for compatibility
     *
     * @since 3.5.1
     * @return void
     */
    public static function handle_clear_model_cache(): void {
        // v4.1.5 FIX: Use taics_ajax_nonce consistently (same as all other handlers)
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Insufficient permissions'));
            return;
        }

        // Curated article catalog checks are not cached
        // Just return success for backward compatibility
        wp_send_json_success(array(
            'message' => 'Model cache cleared (hardcoded models - no cache needed)',
            'timestamp' => current_time('mysql'),
            'note' => 'v4.2.0: Models are now hardcoded only'
        ));
    }

    /**
     * Handle reset license to FREE AJAX request (v3.5.4)
     */
    public static function handle_reset_license_to_free(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            $user_id = get_current_user_id();
            if (!$user_id) {
                wp_send_json_error(esc_html__('User not found', 'technodrome-ai-content-assistant'));
                exit;
            }

            // Load license manager
            require_once plugin_dir_path(__FILE__) . 'class-license-manager.php';
            $license_manager = TAICS_License_Manager::get_instance();

            // Reset to free settings
            $result = $license_manager->reset_to_free_settings();

            if ($result) {
                wp_send_json_success([
                    'message' => esc_html__('License reset to FREE successfully', 'technodrome-ai-content-assistant'),
                    'plan' => 'free'
                ]);
            } else {
                wp_send_json_error(esc_html__('Failed to reset license', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Error resetting license: ' . esc_html($e->getMessage()));
            }

            wp_send_json_error(array(
                'message' => 'Failed to reset license: ' . esc_html($e->getMessage())
            ));
        }
    }

    /**
     * v4.0.0: Handle save photos AJAX request
     * Saves photos to user_meta for photo-positions.js
     */
    public static function handle_save_photos(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            return;
        }

        try {
            if (!isset($_POST['photos']) || !is_array($_POST['photos'])) {
                wp_send_json_error(esc_html__('Photos data missing', 'technodrome-ai-content-assistant'));
                return;
            }

            $user_id = get_current_user_id();
            if (!$user_id) {
                wp_send_json_error(esc_html__('User not logged in', 'technodrome-ai-content-assistant'));
                return;
            }

            // Sanitize photos data
            $photos_raw = map_deep(wp_unslash($_POST['photos']), 'sanitize_text_field');
            $photos = [];
            
            foreach ($photos_raw as $photo_data) {
                if (is_array($photo_data)) {
                    $photos[] = [
                        'slot' => isset($photo_data['slot']) ? intval($photo_data['slot']) : 0,
                        'id'   => isset($photo_data['id']) ? intval($photo_data['id']) : 0,
                        'url'  => isset($photo_data['url']) ? esc_url_raw($photo_data['url']) : '',
                        'alt'  => isset($photo_data['alt']) ? sanitize_text_field($photo_data['alt']) : '',
                        'link' => isset($photo_data['link']) ? esc_url_raw($photo_data['link']) : ''
                    ];
                }
            }

            $result = update_user_meta($user_id, 'taics_photos', $photos);

            if ($result !== false) {
                wp_send_json_success([
                    'message' => esc_html__('Photos saved successfully', 'technodrome-ai-content-assistant'),
                    'photos' => $photos
                ]);
            } else {
                wp_send_json_error(esc_html__('Failed to save photos', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to save photos', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * v4.0.0: Handle load photos AJAX request
     * Loads photos from user_meta for photo-positions.js
     */
    public static function handle_load_photos(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            return;
        }

        try {
            $user_id = get_current_user_id();
            if (!$user_id) {
                wp_send_json_error(esc_html__('User not logged in', 'technodrome-ai-content-assistant'));
                return;
            }

            $photos = get_user_meta($user_id, 'taics_photos', true);

            if (!$photos || !is_array($photos)) {
                $photos = [];
            }

            wp_send_json_success([
                'photos' => $photos
            ]);
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to load photos', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * v4.1.0: Handle save video data AJAX request
     * Saves video slot URLs to user_meta for layout-templates-tab inline script.
     */
    public static function handle_save_video_data(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            return;
        }

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(esc_html__('User not logged in', 'technodrome-ai-content-assistant'));
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized inside save_global_video_data()
        $video_data = isset($_POST['video_data']) ? (array) wp_unslash($_POST['video_data']) : [];

        $video_manager = TAICS_Video_Manager::get_instance();
        $result        = $video_manager->save_global_video_data($user_id, $video_data);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
            return;
        }

        wp_send_json_success(['saved' => true]);
    }

    /**
     * Handle save profile name AJAX request (v4.0.2)
     * Saves custom profile names to user_meta for profile-name-sync.js
     */
    public static function handle_save_profile_name(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        try {
            if (!isset($_POST['profile_number']) || !isset($_POST['profile_name'])) {
                wp_send_json_error(esc_html__('Profile number or name missing', 'technodrome-ai-content-assistant'));
                exit;
            }

            $profile_number = intval(wp_unslash($_POST['profile_number']));
            $profile_name = sanitize_text_field(wp_unslash($_POST['profile_name']));

            // Validate profile number (1-6)
            if ($profile_number < 1 || $profile_number > 6) {
                wp_send_json_error(esc_html__('Invalid profile number', 'technodrome-ai-content-assistant'));
                exit;
            }

            $user_id = get_current_user_id();
            $profile_manager = new TAICS_Profile_Manager();
            $profile_data = $profile_manager->get_profile($profile_number);

            // Update structure_name in content_rules
            if (!isset($profile_data['content_rules'])) {
                $profile_data['content_rules'] = array();
            }
            $profile_data['content_rules']['structure_name'] = $profile_name;

            // Save the updated profile
            $result = $profile_manager->save_profile($profile_number, $profile_data);

            if ($result) {
                wp_send_json_success([
                    'message' => esc_html__('Profile name saved successfully', 'technodrome-ai-content-assistant'),
                    'profile_number' => $profile_number,
                    'profile_name' => $profile_name
                ]);
            } else {
                wp_send_json_error(esc_html__('Failed to save profile name', 'technodrome-ai-content-assistant'));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to save profile name', 'technodrome-ai-content-assistant'));
        }
    }

    // =========================================================================
    // v4.1.0 - Channel Monitor AJAX handlers
    // =========================================================================

    /**
     * Activate channel monitoring for the active profile.
     *
     * POST params: nonce, profile_id, channel_url, frequency, max_posts, publish
     */
    public static function handle_activate_monitor(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions.');
            return;
        }

        $profile_id  = isset($_POST['profile_id'])  ? absint(wp_unslash($_POST['profile_id']))  : 0;
        $channel_url = isset($_POST['channel_url'])  ? esc_url_raw(wp_unslash($_POST['channel_url']))  : '';
        $frequency   = isset($_POST['frequency'])    ? sanitize_key(wp_unslash($_POST['frequency']))    : 'taics_1hour';
        $max_posts   = isset($_POST['max_posts'])    ? absint(wp_unslash($_POST['max_posts']))    : 0;
        $publish     = isset($_POST['publish'])      ? (sanitize_text_field(wp_unslash($_POST['publish'])) === 'true') : false;

        if ($profile_id < 1 || $profile_id > 6) {
            wp_send_json_error('Invalid profile ID.');
            return;
        }

        if (strlen($channel_url) < 10) {
            wp_send_json_error('Please enter a valid channel URL in Slot 2 first.');
            return;
        }

        if ($publish && !current_user_can('publish_posts')) {
            wp_send_json_error('Insufficient permissions to publish automatically.');
        }
        if (!get_user_meta(get_current_user_id(), TAICS_Profile_Manager::PROFILE_META_PREFIX . $profile_id, true)) {
            wp_send_json_error('Save this profile before starting channel monitoring.');
        }
        $result = TAICS_Channel_Monitor::activate(
            $profile_id,
            get_current_user_id(),
            $channel_url,
            $frequency,
            $max_posts,
            $publish
        );

        if ($result['success']) {
            wp_send_json_success([
                'message'        => $result['message'],
                'baseline_title' => $result['baseline_title'] ?? '',
                'status'         => TAICS_Channel_Monitor::get_status(),
            ]);
        } else {
            wp_send_json_error($result['message']);
        }
    }

    /**
     * Deactivate channel monitoring.
     */
    public static function handle_deactivate_monitor(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions.');
            return;
        }

        TAICS_Channel_Monitor::deactivate();

        wp_send_json_success([
            'message' => 'Channel monitoring stopped.',
            'status'  => ['active' => false],
        ]);
    }

    /**
     * Return current monitor status for the frontend polling.
     */
    public static function handle_get_monitor_status(): void {
        check_ajax_referer('taics_ajax_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions.');
            return;
        }

        wp_send_json_success(TAICS_Channel_Monitor::get_status());
    }
}
