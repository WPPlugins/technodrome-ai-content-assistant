<?php
/**
 * TAICS AJAX Handler Class - WordPress Security Compliant Version
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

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
        add_action('wp_ajax_taics_load_more_history', [self::get_instance(), 'handle_load_more_history']);
        add_action('wp_ajax_taics_save_settings', [__CLASS__, 'handle_save_settings']);
        add_action('wp_ajax_taics_load_settings', [__CLASS__, 'handle_load_settings']);
        add_action('wp_ajax_taics_validate_license', [__CLASS__, 'handle_validate_license']);
        add_action('wp_ajax_taics_bulk_generate', [__CLASS__, 'handle_bulk_generate']);
    }

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
        
    public static function handle_generate_content() {
        check_ajax_referer('taics_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
        
        try {
            if (!isset($_POST['content_data'])) {
                wp_send_json_error(esc_html__('Content data missing', 'technodrome-ai-content-assistant'));
                exit;
            }
            
            $raw_data = map_deep(wp_unslash($_POST['content_data']), 'sanitize_text_field');
            if (!is_array($raw_data)) {
                wp_send_json_error(esc_html__('Invalid content data format', 'technodrome-ai-content-assistant'));
                exit;
            }
            
            $data = [];
            // Explicit sanitization with proper validation
            $data['topic'] = sanitize_text_field($raw_data['topic'] ?? '');
            $data['content_type'] = sanitize_text_field($raw_data['content_type'] ?? 'blog');
            $data['content_length'] = sanitize_text_field($raw_data['content_length'] ?? 'medium');
            $data['category'] = intval($raw_data['category'] ?? 1);
            $data['language'] = sanitize_text_field($raw_data['language'] ?? 'en-US');
            $data['generation_mode'] = sanitize_text_field($raw_data['generation_mode'] ?? 'ai_only');
            $data['ai_provider'] = sanitize_text_field($raw_data['ai_provider'] ?? 'demo');
            $data['ai_model'] = sanitize_text_field($raw_data['ai_model'] ?? '');
            $data['api_key'] = sanitize_text_field($raw_data['api_key'] ?? '');
            $data['publish'] = filter_var($raw_data['auto_publish'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $data['type'] = sanitize_text_field($raw_data['type'] ?? 'post');
            $data['tone'] = sanitize_text_field($raw_data['default_tone'] ?? 'professional');
            $data['word_count'] = intval($raw_data['word_count'] ?? 500);
            
            $result = TAICS_Content_Generator::generate($data);
            wp_send_json_success($result);
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Generation failed. Please try again.', 'technodrome-ai-content-assistant'));
        }
    }
    
    public static function ajax_save_profile() {
        check_ajax_referer('taics_nonce', 'nonce');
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

        $raw_data = map_deep(wp_unslash($_POST['profile_data']), 'sanitize_text_field');
        if (!is_array($raw_data)) {
            wp_send_json_error(esc_html__('Invalid profile data format', 'technodrome-ai-content-assistant'));
            exit;
        }

        $sanitized = [];
        $sanitized['name'] = sanitize_text_field($raw_data['name'] ?? '');
        $sanitized['topic'] = sanitize_text_field($raw_data['topic'] ?? '');
        $sanitized['language'] = sanitize_text_field($raw_data['language'] ?? 'en-US');
        $sanitized['content_type'] = sanitize_text_field($raw_data['content_type'] ?? 'news');
        $sanitized['default_tone'] = sanitize_text_field($raw_data['default_tone'] ?? 'article-specific');
        $sanitized['content_length'] = sanitize_text_field($raw_data['content_length'] ?? 'medium');
        $sanitized['category'] = intval($raw_data['category'] ?? 1);
        $sanitized['generation_mode'] = sanitize_text_field($raw_data['generation_mode'] ?? 'ai_only');

        $ai_settings_raw = $raw_data['ai_settings'] ?? [];
        if (is_array($ai_settings_raw)) {
            $sanitized['ai_settings'] = [
                'ai_provider' => sanitize_text_field($ai_settings_raw['ai_provider'] ?? 'demo'),
                'ai_model' => sanitize_text_field($ai_settings_raw['ai_model'] ?? ''),
                'api_key' => sanitize_text_field($ai_settings_raw['api_key'] ?? '')
            ];
        } else {
            $sanitized['ai_settings'] = [
                'ai_provider' => 'demo',
                'ai_model' => '',
                'api_key' => ''
            ];
        }

        $content_rules_raw = $raw_data['content_rules'] ?? [];
        if (is_array($content_rules_raw)) {
            $sanitized['content_rules'] = [
                'headings' => wp_kses_post($content_rules_raw['headings'] ?? ''),
                'guidelines' => wp_kses_post($content_rules_raw['guidelines'] ?? ''),
                'web_sources' => array_filter(array_map('esc_url_raw', $content_rules_raw['web_sources'] ?? []))
            ];
        } else {
            $sanitized['content_rules'] = [
                'headings' => '',
                'guidelines' => '',
                'web_sources' => []
            ];
        }

        $layout_template_raw = $raw_data['layout_template'] ?? [];
        if (is_array($layout_template_raw)) {
            $sanitized['layout_template']['template_id'] = intval($layout_template_raw['template_id'] ?? 1);
            $sanitized['layout_template']['photos'] = [];
            if (isset($layout_template_raw['photos']) && is_array($layout_template_raw['photos'])) {
                foreach ($layout_template_raw['photos'] as $photo) {
                    if (is_array($photo)) {
                        $sanitized['layout_template']['photos'][] = [
                            'slot' => sanitize_key($photo['slot'] ?? ''),
                            'url' => esc_url_raw($photo['url'] ?? ''),
                            'alt' => sanitize_text_field($photo['alt'] ?? '')
                        ];
                    }
                }
            }
        } else {
            $sanitized['layout_template'] = [
                'template_id' => 1,
                'photos' => []
            ];
        }

        $extras_raw = $raw_data['extras'] ?? [];
        if (is_array($extras_raw)) {
            $sanitized['extras']['schedule_publishing'] = sanitize_text_field($extras_raw['schedule_publishing'] ?? '');
            $advanced_options_raw = $extras_raw['advanced_options'] ?? [];
            if (is_array($advanced_options_raw)) {
                $sanitized['extras']['advanced_options']['custom_template'] = wp_kses_post($advanced_options_raw['custom_template'] ?? '');
                $sanitized['extras']['advanced_options']['advanced_settings'] = wp_kses_post($advanced_options_raw['advanced_settings'] ?? '');
            } else {
                $sanitized['extras']['advanced_options'] = [
                    'custom_template' => '',
                    'advanced_settings' => ''
                ];
            }
            $bulk_settings_raw = $extras_raw['bulk_settings'] ?? [];
            if (is_array($bulk_settings_raw)) {
                $sanitized['extras']['bulk_settings']['bulk_count'] = intval($bulk_settings_raw['bulk_count'] ?? 1);
                $sanitized['extras']['bulk_settings']['bulk_interval'] = intval($bulk_settings_raw['bulk_interval'] ?? 60);
            } else {
                $sanitized['extras']['bulk_settings'] = [
                    'bulk_count' => 1,
                    'bulk_interval' => 60
                ];
            }
        } else {
            $sanitized['extras'] = [
                'schedule_publishing' => '',
                'advanced_options' => [
                    'custom_template' => '',
                    'advanced_settings' => ''
                ],
                'bulk_settings' => [
                    'bulk_count' => 1,
                    'bulk_interval' => 60
                ]
            ];
        }

        $profile_name = isset($_POST['profile_name']) ? sanitize_text_field(wp_unslash($_POST['profile_name'])) : '';

        $profile_manager = new TAICS_Profile_Manager();
        $result = $profile_manager->save_profile($profile_number, $sanitized, $profile_name);

        if ($result) {
            wp_send_json_success(['message' => esc_html__('Profile saved successfully', 'technodrome-ai-content-assistant')]);
        } else {
            wp_send_json_error(esc_html__('Failed to save profile', 'technodrome-ai-content-assistant'));
        }
    }

    public static function ajax_save_profile_simple() {
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_nonce', 'nonce');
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
        check_ajax_referer('taics_history_nonce', 'nonce');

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
        check_ajax_referer('taics_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
        wp_send_json_error(esc_html__('Not implemented', 'technodrome-ai-content-assistant'));
    }

    public static function handle_load_settings() {
        check_ajax_referer('taics_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
        wp_send_json_error(esc_html__('Not implemented', 'technodrome-ai-content-assistant'));
    }

    public static function handle_validate_license() {
        check_ajax_referer('taics_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
        wp_send_json_error(esc_html__('Not implemented', 'technodrome-ai-content-assistant'));
    }

    public static function handle_bulk_generate() {
        check_ajax_referer('taics_nonce', 'nonce');
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }
        wp_send_json_error(esc_html__('Not implemented', 'technodrome-ai-content-assistant'));
    }
}