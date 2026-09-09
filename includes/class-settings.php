<?php
/**
 * Settings Handler Class
 *
 * @package TAICS_Content_Assistant
 * @version 2.5.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Settings {
    
    /**
     * Get user plan from user meta
     *
     * @param int $user_id
     * @return string
     */
    public function get_user_plan($user_id) {
        $plan = get_user_meta($user_id, 'taics_user_plan', true);
        return !empty($plan) ? sanitize_text_field($plan) : 'free';
    }
    
    /**
     * Set user plan
     *
     * @param int $user_id
     * @param string $plan
     * @return bool
     */
    public function set_user_plan($user_id, $plan) {
        // v6.0.0: only FREE + PREMIUM exist; legacy PRO still passes as FREE
        $plan = strtolower((string) $plan);
        if ($plan === 'pro') {
            $plan = 'free';
        }
        $valid_plans = array('free', 'premium');
        if (!in_array($plan, $valid_plans)) {
            return false;
        }
        
        return update_user_meta($user_id, 'taics_user_plan', sanitize_text_field($plan));
    }
    
    /**
     * Get plugin option with fallback
     *
     * @param string $option_name
     * @param mixed $default
     * @return mixed
     */
    public function get_option($option_name, $default = '') {
        return get_option('taics_' . $option_name, $default);
    }
    
    /**
     * Set plugin option
     *
     * @param string $option_name
     * @param mixed $value
     * @return bool
     */
    public function set_option($option_name, $value) {
        return update_option('taics_' . $option_name, $value);
    }
    
    /**
     * Get user setting
     *
     * @param int $user_id
     * @param string $setting_name
     * @param mixed $default
     * @return mixed
     */
    public function get_user_setting($user_id, $setting_name, $default = '') {
        return get_user_meta($user_id, 'taics_' . $setting_name, true) ?: $default;
    }
    
    /**
     * Set user setting
     *
     * @param int $user_id
     * @param string $setting_name
     * @param mixed $value
     * @return bool
     */
    public function set_user_setting($user_id, $setting_name, $value) {
        return update_user_meta($user_id, 'taics_' . $setting_name, $value);
    }
    
    /**
     * Get all user profiles
     *
     * @param int $user_id
     * @return array
     */
    public function get_user_profiles($user_id) {
        $profiles = array();
        
        for ($i = 1; $i <= 6; $i++) {
            $profile = get_user_meta($user_id, "taics_profile_{$i}", true);
            $profiles[$i] = !empty($profile) ? $profile : $this->get_default_profile();
        }
        
        return $profiles;
    }
    
    /**
     * Get specific user profile
     *
     * @param int $user_id
     * @param int $profile_number
     * @return array
     */
    public function get_user_profile($user_id, $profile_number) {
        if ($profile_number < 1 || $profile_number > 6) {
            return $this->get_default_profile();
        }
        
        $profile = get_user_meta($user_id, "taics_profile_{$profile_number}", true);
        return !empty($profile) ? $profile : $this->get_default_profile();
    }
    
    /**
     * Save user profile
     *
     * @param int $user_id
     * @param int $profile_number
     * @param array $profile_data
     * @return bool
     */
    public function save_user_profile($user_id, $profile_number, $profile_data) {
        if ($profile_number < 1 || $profile_number > 6) {
            return false;
        }
        
        // Sanitize profile data
        $sanitized_data = $this->sanitize_profile_data($profile_data);
        
        return update_user_meta($user_id, "taics_profile_{$profile_number}", $sanitized_data);
    }
    
    /**
     * Get default profile structure
     *
     * @return array
     */
    public function get_default_profile() {
        return array(
            'profile_name' => __('New Profile', 'technodrome-ai-content-assistant'),
            'generation_mode' => 'ai_only',
            'ai_provider' => 'demo',
            'ai_model' => '',
            'content_length' => 'medium',
            'language' => 'en',
            'content_type' => 'post',
            'category' => '',
            'tone' => 'professional',
            'content_rules' => array(
                'headings' => '',
                'guidelines' => '',
                'web_sources' => array()
            ),
            'layout_template' => array(
                'template_id' => 1,
                'photos' => array()
            ),
            'extras' => array(
                'schedule_publishing' => false,
                'auto_publish' => false
            ),
            'created' => current_time('mysql'),
            'modified' => current_time('mysql')
        );
    }
    
    /**
     * Sanitize profile data
     *
     * @param array $data
     * @return array
     */
    private function sanitize_profile_data($data) {
        $sanitized = array();
        
        // Basic settings
        $sanitized['profile_name'] = isset($data['profile_name']) ? sanitize_text_field($data['profile_name']) : '';
        $sanitized['generation_mode'] = isset($data['generation_mode']) ? sanitize_text_field($data['generation_mode']) : 'ai_only';
        $sanitized['ai_provider'] = isset($data['ai_provider']) ? sanitize_text_field($data['ai_provider']) : 'demo';
        $sanitized['ai_model'] = isset($data['ai_model']) ? sanitize_text_field($data['ai_model']) : '';
        $sanitized['content_length'] = isset($data['content_length']) ? sanitize_text_field($data['content_length']) : 'medium';
        $sanitized['language'] = isset($data['language']) ? sanitize_text_field($data['language']) : 'en';
        $sanitized['content_type'] = isset($data['content_type']) ? sanitize_text_field($data['content_type']) : 'post';
        $sanitized['category'] = isset($data['category']) ? absint($data['category']) : 0;
        $sanitized['tone'] = isset($data['tone']) ? sanitize_text_field($data['tone']) : 'professional';
        
        // Content rules
        $sanitized['content_rules'] = array(
            'headings' => isset($data['content_rules']['headings']) ? wp_kses_post($data['content_rules']['headings']) : '',
            'guidelines' => isset($data['content_rules']['guidelines']) ? wp_kses_post($data['content_rules']['guidelines']) : '',
            'web_sources' => isset($data['content_rules']['web_sources']) && is_array($data['content_rules']['web_sources']) 
                ? array_map('esc_url_raw', $data['content_rules']['web_sources']) 
                : array()
        );
        
        // Layout template
        $sanitized['layout_template'] = array(
            'template_id' => isset($data['layout_template']['template_id']) ? absint($data['layout_template']['template_id']) : 1,
            'photos' => isset($data['layout_template']['photos']) && is_array($data['layout_template']['photos']) 
                ? array_map('absint', $data['layout_template']['photos']) 
                : array()
        );
        
        // Extras
        $sanitized['extras'] = array(
            'schedule_publishing' => isset($data['extras']['schedule_publishing']) ? (bool)$data['extras']['schedule_publishing'] : false,
            'auto_publish' => isset($data['extras']['auto_publish']) ? (bool)$data['extras']['auto_publish'] : false
        );
        
        // Timestamps
        $sanitized['modified'] = current_time('mysql');
        $sanitized['created'] = isset($data['created']) ? sanitize_text_field($data['created']) : current_time('mysql');
        
        return $sanitized;
    }
    
    /**
     * Get plugin version
     *
     * @return string
     */
    public function get_plugin_version() {
        return $this->get_option('plugin_version', '2.5.0');
    }
    
    /**
     * Set plugin version
     *
     * @param string $version
     * @return bool
     */
    public function set_plugin_version($version) {
        return $this->set_option('plugin_version', sanitize_text_field($version));
    }
    
    /**
     * Get active profile for user
     *
     * @param int $user_id
     * @return int
     */
    public function get_active_profile($user_id) {
        $active_profile = get_user_meta($user_id, 'taics_active_profile', true);
        return !empty($active_profile) ? intval($active_profile) : 1;
    }
    
    /**
     * Set active profile for user
     *
     * @param int $user_id
     * @param int $profile_number
     * @return bool
     */
    public function set_active_profile($user_id, $profile_number) {
        if ($profile_number < 1 || $profile_number > 6) {
            return false;
        }
        
        return update_user_meta($user_id, 'taics_active_profile', intval($profile_number));
    }
    
    /**
     * Check if dark mode is enabled for user
     *
     * @param int $user_id
     * @return bool
     */
    public function is_dark_mode_enabled($user_id) {
        return get_user_meta($user_id, 'taics_dark_mode', true) === '1';
    }
    
    /**
     * Set dark mode for user
     *
     * @param int $user_id
     * @param bool $enabled
     * @return bool
     */
    public function set_dark_mode($user_id, $enabled) {
        return update_user_meta($user_id, 'taics_dark_mode', $enabled ? '1' : '0');
    }
    
    /**
     * Check if auto publish is enabled for user
     *
     * @param int $user_id
     * @return bool
     */
    public function is_auto_publish_enabled($user_id) {
        return get_user_meta($user_id, 'taics_auto_publish', true) === '1';
    }
    
    /**
     * Set auto publish for user
     *
     * @param int $user_id
     * @param bool $enabled
     * @return bool
     */
    public function set_auto_publish($user_id, $enabled) {
        return update_user_meta($user_id, 'taics_auto_publish', $enabled ? '1' : '0');
    }

    /**
     * Check if credits are enabled for user (v3.8.0)
     *
     * @param int $user_id
     * @return bool
     */
    public function is_show_credits_enabled($user_id) {
        $value = get_user_meta($user_id, 'taics_show_credits', true);
        // Default YES if not set
        return $value !== '0';
    }

    /**
     * Set show credits for user (v3.8.0)
     *
     * @param int $user_id
     * @param bool $enabled
     * @return bool
     */
    public function set_show_credits($user_id, $enabled) {
        return update_user_meta($user_id, 'taics_show_credits', $enabled ? '1' : '0');
    }

    /**
     * Get API connection status for user
     *
     * @param int $user_id
     * @return string
     */
    public function get_api_status($user_id) {
        $status = get_user_meta($user_id, 'taics_api_status', true);
        $valid_statuses = array('ready', 'connecting', 'connected', 'error', 'demo');
        
        return in_array($status, $valid_statuses) ? $status : 'ready';
    }
    
    /**
     * Set API connection status for user
     *
     * @param int $user_id
     * @param string $status
     * @return bool
     */
    public function set_api_status($user_id, $status) {
        $valid_statuses = array('ready', 'connecting', 'connected', 'error', 'demo');
        
        if (!in_array($status, $valid_statuses)) {
            return false;
        }
        
        return update_user_meta($user_id, 'taics_api_status', sanitize_text_field($status));
    }
    
    /**
     * Check if user has capability for specific feature
     *
     * @param int $user_id
     * @param string $feature
     * @return bool
     */
    public function user_can_use_feature($user_id, $feature) {
        $user_plan = $this->get_user_plan($user_id);
        
        $feature_requirements = array(
            'web_sources' => array('pro', 'premium'),
            'bulk_generation' => array('pro', 'premium'),
            'advanced_templates' => array('premium'),
            'multi_user' => array('premium'),
            'api_integrations' => array('premium')
        );
        
        if (!isset($feature_requirements[$feature])) {
            return true; // Feature available for all plans
        }
        
        return in_array($user_plan, $feature_requirements[$feature]);
    }
}
