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
require_once plugin_dir_path(__FILE__) . 'class-video-manager.php';

class TAICS_Ajax_Handler {
    
    private static $instance = null;
    
    public static function init() {
        add_action('wp_ajax_taics_generate_content', [__CLASS__, 'handle_generate_content']);
        add_action('wp_ajax_taics_save_profile', [__CLASS__, 'ajax_save_profile']);
        add_action('wp_ajax_taics_load_profiles', [__CLASS__, 'handle_load_profiles']);
        add_action('wp_ajax_taics_delete_profile', [__CLASS__, 'handle_delete_profile']);
        add_action('wp_ajax_taics_load_profile', [__CLASS__, 'handle_load_profile']);
        add_action('wp_ajax_taics_save_auto_publish', [__CLASS__, 'handle_save_auto_publish']);
        add_action('wp_ajax_taics_save_dark_mode', [__CLASS__, 'handle_save_dark_mode']);
        add_action('wp_ajax_taics_save_profile_simple', [__CLASS__, 'ajax_save_profile_simple']);
        add_action('wp_ajax_taics_load_profile_simple', [__CLASS__, 'ajax_load_profile_simple']);
        add_action('wp_ajax_taics_save_content_rules', [__CLASS__, 'handle_save_content_rules']);
        add_action('wp_ajax_taics_load_content_rules', [__CLASS__, 'handle_load_content_rules']);
        add_action('wp_ajax_taics_upload_photo', [__CLASS__, 'handle_upload_photo']);
        add_action('wp_ajax_taics_delete_photo', [__CLASS__, 'handle_delete_photo']);
        add_action('wp_ajax_taics_save_video_data', [__CLASS__, 'handle_save_video_data']);
        add_action('wp_ajax_taics_load_video_data', [__CLASS__, 'handle_load_video_data']);
        add_action('wp_ajax_taics_load_more_history', [self::get_instance(), 'handle_load_more_history']);
        add_action('wp_ajax_taics_save_settings', [__CLASS__, 'handle_save_settings']);
        add_action('wp_ajax_taics_load_settings', [__CLASS__, 'handle_load_settings']);

        // Photo storage actions
        add_action('wp_ajax_taics_save_photos', [__CLASS__, 'handle_save_photos']);
        add_action('wp_ajax_taics_load_photos', [__CLASS__, 'handle_load_photos']);

        add_action('wp_ajax_taics_bulk_generate', [__CLASS__, 'handle_bulk_generate']);
        add_action('wp_ajax_taics_add_to_schedule', [__CLASS__, 'handle_add_to_schedule']);
        add_action('wp_ajax_taics_get_scheduler_stats', [__CLASS__, 'handle_get_scheduler_stats']);
        add_action('wp_ajax_taics_delete_post', [__CLASS__, 'handle_delete_post']);
    }

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
        
    public static function handle_generate_content() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            return;
        }
        
        try {
            if (empty($_POST['topic']) || empty($_POST['active_profile_id'])) {
                wp_send_json_error(esc_html__('Required data missing: Topic or Profile ID is empty.', 'technodrome-ai-content-assistant'));
                return;
            }

            $args = [
                'topic'             => sanitize_text_field(wp_unslash($_POST['topic'])),
                'active_profile_id' => intval(wp_unslash($_POST['active_profile_id'])),
                'publish'           => isset($_POST['publish']) && $_POST['publish'] === 'true',
                'photos'            => [], // Default to empty array
                'web_sources'       => [], // Default to empty array
                'layout_template'   => [] // Default to empty array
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

            // CRITICAL FIX: Handle photos - load from frontend or fallback to global storage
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
                // No photos sent from frontend - load from global storage (user_meta)
                $user_id = get_current_user_id();
                $global_photos = get_user_meta($user_id, 'taics_current_photos', true);
                
                if (is_array($global_photos) && !empty($global_photos)) {
                    // Convert from associative array format to simple array format
                    foreach ($global_photos as $slot => $photo_data) {
                        if (is_array($photo_data) && !empty($photo_data['url'])) {
                            $args['photos'][] = [
                                'slot' => isset($photo_data['slot']) ? intval($photo_data['slot']) : intval($slot),
                                'id'   => isset($photo_data['id']) ? intval($photo_data['id']) : 0,
                                'url'  => esc_url_raw($photo_data['url']),
                                'alt'  => isset($photo_data['alt']) ? sanitize_text_field($photo_data['alt']) : '',
                                'link' => isset($photo_data['link']) ? esc_url_raw($photo_data['link']) : ''
                            ];
                        }
                    }
                }
            }

            // Load and include video data (global storage, not profile-specific)
            $video_manager = TAICS_Video_Manager::get_instance();
            $global_videos = $video_manager->get_global_video_data(get_current_user_id());
            $args['videos'] = $global_videos;
            
            // CRITICAL FIX: Also include videos in layout_template for Template 6
            if (isset($args['layout_template']['advanced_template_canvas']) && !empty($global_videos)) {
                // Add video data to layout template for Custom Builder
                $args['layout_template']['videos'] = $global_videos;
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
            
            require_once plugin_dir_path(__FILE__) . 'class-content-generator.php';
            
            $result = TAICS_Content_Generator::generate($args);
            
            wp_send_json_success($result);

        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    public static function ajax_save_profile() {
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

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via map_deep below
        $profile_data_raw = wp_unslash($_POST['profile_data']);
        $profile_data = map_deep($profile_data_raw, function($value) {
            if (is_string($value)) {
                return sanitize_text_field($value);
            }
            return $value;
        });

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

    public static function ajax_save_profile_simple() {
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

        $raw_profile_data = map_deep(wp_unslash($_POST['profile_data']), 'sanitize_text_field');
        if (!is_array($raw_profile_data)) {
            wp_send_json_error(esc_html__('Invalid profile data format', 'technodrome-ai-content-assistant'));
            exit;
        }
            
        $sanitized_profile_data = [];
        foreach ($raw_profile_data as $key => $value) {
            if (is_array($value)) {
                $sanitized_profile_data[$key] = map_deep($value, 'sanitize_text_field');
            } else {
                $sanitized_profile_data[$key] = sanitize_text_field($value);
            }
        }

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
    
    public static function handle_load_profile() {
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
    
    public static function ajax_load_profile_simple() {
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

    public static function handle_save_auto_publish() {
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

    public static function handle_save_dark_mode() {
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

    public static function handle_load_profiles() {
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

    public static function handle_delete_profile() {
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

    public static function handle_save_content_rules() {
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

    public static function handle_load_content_rules() {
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

    public static function handle_upload_photo() {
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
            
            $uploaded_file = [
                'name' => $file_name,
                'type' => $file_type,
                'tmp_name' => $file_tmp_name,
                'error' => $file_error,
                'size' => $file_size
            ];
            
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($uploaded_file['type'], $allowed_types, true)) {
                wp_send_json_error(esc_html__('Invalid file type. Only images are allowed.', 'technodrome-ai-content-assistant'));
                exit;
            }
        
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

    public static function handle_delete_photo() {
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

        $offset = isset($_POST['offset']) ? intval(wp_unslash($_POST['offset'])) : 0;
        $posts_per_page = 5;

        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
        $args = [
            'post_type' => ['post', 'page', 'product'],
            'posts_per_page' => $posts_per_page,
            'post_status' => ['publish', 'draft', 'pending'],
            'orderby' => 'date',
            'order' => 'DESC',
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
                    'id' => esc_html($post_id),
                    'title' => esc_html(get_the_title()),
                    'date' => esc_html(get_the_date('M j, Y')),
                    'word_count' => str_word_count(wp_strip_all_tags(get_the_content())),
                    'views' => intval(get_post_meta($post_id, 'taics_views', true)) ?: wp_rand(100, 2000),
                    'status' => esc_html($status),
                    'edit_link' => esc_url(get_edit_post_link($post_id)),
                    'view_link' => esc_url(get_permalink($post_id)),
                    'excerpt' => esc_html(wp_trim_words(get_the_content(), 25)),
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

    public static function handle_save_settings() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
        wp_send_json_error(esc_html__('Not implemented', 'technodrome-ai-content-assistant'));
    }

    public static function handle_load_settings() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
        wp_send_json_error(esc_html__('Not implemented', 'technodrome-ai-content-assistant'));
    }



    public static function handle_bulk_generate() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
        wp_send_json_error(esc_html__('Not implemented', 'technodrome-ai-content-assistant'));
    }

    public static function handle_add_to_schedule() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        // License Check
        require_once plugin_dir_path(__FILE__) . 'class-license-manager.php';
        $license_manager = TAICS_License_Manager::get_instance();
        if (!$license_manager->has_feature_access('schedule_publishing')) {
            wp_send_json_error(esc_html__('This feature requires a PRO or PREMIUM license.', 'technodrome-ai-content-assistant'));
            exit;
        }

        // Sanitize and validate input
        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $date = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';
        $time = isset($_POST['time']) ? sanitize_text_field(wp_unslash($_POST['time'])) : '';
        $post_status_to_be = isset($_POST['status']) ? sanitize_key($_POST['status']) : 'publish';
        $profile_id = isset($_POST['profile_id']) ? intval($_POST['profile_id']) : 0;

        if (empty($title) || empty($date) || empty($time) || empty($profile_id)) {
            wp_send_json_error(esc_html__('All fields are required.', 'technodrome-ai-content-assistant'));
            exit;
        }

        $time_to_schedule = strtotime(get_gmt_from_date($date . ' ' . $time . ':00'));
        if ($time_to_schedule < time()) {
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

        $action_id = as_schedule_single_action($time_to_schedule, 'taics_generate_scheduled_content', array($args));

        if (is_wp_error($action_id)) {
            wp_send_json_error($action_id->get_error_message());
        } else {
            wp_send_json_success(esc_html__('Article successfully scheduled with Action Scheduler!', 'technodrome-ai-content-assistant'));
        }
    }


    public static function handle_get_scheduler_stats() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        $pending_articles = array();
        if (function_exists('as_get_scheduled_actions')) {
            $actions = as_get_scheduled_actions(array(
                'hook'     => 'taics_generate_scheduled_content',
                'status'   => 'pending',
                'per_page' => -1,
            ));

            $current_user_id = get_current_user_id();

            foreach ($actions as $action) {
                $args = $action->get_args();
                if (isset($args[0]['user_id']) && $args[0]['user_id'] == $current_user_id) {
                    $schedule = $action->get_schedule();
                    if ($schedule && method_exists($schedule, 'get_date')) {
                        $scheduled_date_utc = $schedule->get_date();
                        if ($scheduled_date_utc) {
                            // Get category from profile instead of args
                            $profile_id = isset($args[0]['profile_id']) ? intval($args[0]['profile_id']) : 0;
                            $category_name = 'N/A';
                            if ($profile_id > 0) {
                                require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
                                $profile_manager = new TAICS_Profile_Manager();
                                $profile = $profile_manager->get_profile($profile_id, $current_user_id);
                                if (!empty($profile) && isset($profile['category'])) {
                                    $category = get_term(intval($profile['category']));
                                    $category_name = is_wp_error($category) ? 'N/A' : $category->name;
                                }
                            }

                            $pending_articles[] = array(
                                'title'    => esc_html($args[0]['title']),
                                'date'     => esc_html($scheduled_date_utc->format('Y-m-d')),
                                'time'     => esc_html($scheduled_date_utc->format('H:i')),
                                'status'   => esc_html($args[0]['post_status_to_be']),
                                'category' => esc_html($category_name),
                            );
                        }
                    }
                }
            }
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
    public static function handle_delete_post() {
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

        if ($post->post_author != get_current_user_id() && !current_user_can('delete_others_posts')) {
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
     * Handles saving photos to user meta.
     * WordPress Security Compliant.
     */
    public static function handle_save_photos() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
    
        $photos_raw = [];
        if (isset($_POST['photos']) && is_array($_POST['photos'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in foreach loop below
            $photos_raw = wp_unslash($_POST['photos']);
        }
        $sanitized_photos = [];
    
        foreach ($photos_raw as $key => $photo) {
            if (is_array($photo)) {
                // Sanitize each field of the photo array
                $sanitized_photo = [
                    'slot' => isset($photo['slot']) ? intval($photo['slot']) : 0,
                    'id'   => isset($photo['id']) ? intval($photo['id']) : 0,
                    'url'  => isset($photo['url']) ? esc_url_raw($photo['url']) : '',
                    'alt'  => isset($photo['alt']) ? sanitize_text_field($photo['alt']) : '',
                    'link' => isset($photo['link']) ? esc_url_raw($photo['link']) : '' // IMPORTANT: Save photo link
                ];
                // Use the slot number as the key for easier lookup on the frontend
                if ($sanitized_photo['slot'] > 0) {
                    $sanitized_photos[$sanitized_photo['slot']] = $sanitized_photo;
                }
            }
        }
    
        $user_id = get_current_user_id();
        update_user_meta($user_id, 'taics_current_photos', $sanitized_photos);
    
        wp_send_json_success(['message' => esc_html__('Photos saved', 'technodrome-ai-content-assistant')]);
    }

    /**
     * Handles loading photos from user meta.
     * WordPress Security Compliant.
     */
    public static function handle_load_photos() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
    
        $user_id = get_current_user_id();
        $photos = get_user_meta($user_id, 'taics_current_photos', true);

        if (!is_array($photos)) {
            $photos = [];
        }

        // Ensure the data is returned as a numerically indexed array if empty, or an object with keys otherwise
        wp_send_json_success(['photos' => $photos]);
    }

    /**
     * Save video data (global storage - not profile-specific)
     */
    public static function handle_save_video_data() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        $user_id = get_current_user_id();
        $video_data = map_deep(wp_unslash($_POST['video_data'] ?? []), 'sanitize_text_field');

        // Ensure video data is properly structured
        $sanitized_video_data = [];
        foreach ($video_data as $key => $value) {
            if (strpos($key, 'video-') === 0) {
                $sanitized_video_data[$key] = sanitize_text_field($value);
            }
        }

        // Use Video Manager for global storage
        $video_manager = TAICS_Video_Manager::get_instance();
        $result = $video_manager->save_global_video_data($user_id, $sanitized_video_data);

        if ($result) {
            wp_send_json_success([
                'message' => esc_html__('Video data saved successfully', 'technodrome-ai-content-assistant')
            ]);
        } else {
            wp_send_json_error(esc_html__('Failed to save video data', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * Load video data (global storage - not profile-specific)
     */
    public static function handle_load_video_data() {
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        $user_id = get_current_user_id();

        // Use Video Manager for global storage
        $video_manager = TAICS_Video_Manager::get_instance();
        $video_data = $video_manager->get_global_video_data($user_id);

        if (!is_array($video_data)) {
            $video_data = [];
        }

        wp_send_json_success([
            'video_data' => $video_data
        ]);
    }
}