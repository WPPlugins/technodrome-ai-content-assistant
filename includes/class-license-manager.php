<?php
/**
 * License Manager with Field Restrictions
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.1
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_License_Manager {
    private $option_key = 'taics_license_data';
    private $cache_expiry = 7 * DAY_IN_SECONDS; // 7 days cache
    private static $instance = null;

    public function __construct() {
        $this->init_hooks();
    }

    /**
     * Singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function init_hooks() {
        // AJAX actions - FIXED: Register all required actions
        add_action('wp_ajax_taics_validate_license', array($this, 'ajax_validate_license'));
        add_action('wp_ajax_taics_get_license_restrictions', array($this, 'ajax_get_license_restrictions'));
        add_action('wp_ajax_taics_check_feature_access', array($this, 'ajax_check_feature_access'));
        add_action('wp_ajax_taics_activate_license', array($this, 'ajax_activate_license'));
        add_action('wp_ajax_taics_validate_license_with_site', array($this, 'ajax_validate_license_with_site'));
        add_action('wp_ajax_taics_deactivate_license', array($this, 'ajax_deactivate_license'));
        
        // Admin init hook to check for expired licenses (v2.5.2)
        add_action('admin_init', array($this, 'check_and_reset_expired'));
        
        // For non-logged users if needed
    }

    public function get_license_data() {
        return get_option($this->option_key, array());
    }

    public function is_valid() {
        $data = $this->get_license_data();
        
        // Check if license is cached and valid
        if (isset($data['cached_until']) && current_time('timestamp') < $data['cached_until']) {
            // Check if license is expired before returning valid status
            if (isset($data['expires']) && strtotime($data['expires']) < current_time('timestamp')) {
                // License expired - reset settings and return false
                $this->reset_to_free_settings();
                return false;
            }
            return isset($data['status']) && $data['status'] === 'active';
        }
        
        // If cache expired, validate remotely
        if (isset($data['license_key'])) {
            return $this->validate_remote_license($data['license_key']);
        }
        
        return false;
    }

    public function get_expiry_date() {
        $data = $this->get_license_data();
        return $data['expires'] ?? null;
    }

    /**
     * Validate license with remote server (centralni API)
     */
    public function validate_remote_license($license_key) {
        if (empty($license_key)) {
            return false;
        }

        // Normalize license key: replace spaces with dashes
        $license_key = str_replace(' ', '-', trim($license_key));

        $domain = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : get_site_url(); 
        
        // The license server records one usage entry per validation and reads
        // these exact keys (validate-license.php). This call used to send only
        // key/domain/product/version, so every AI Content Assistant entry had
        // an empty site name and cms "unknown" - the licence screen could show
        // which DOMAINS used a key but never which site. The version was also
        // hardcoded to 2.5.0 and had gone stale. Note the server reads
        // 'extension_version', not 'version'.
        $data = array(
            'license_key' => sanitize_text_field($license_key),
            'domain' => sanitize_text_field($domain),
            'product' => 'ai-content-assistant',
            'version' => defined('TAICS_VERSION') ? TAICS_VERSION : '',
            'extension_version' => defined('TAICS_VERSION') ? TAICS_VERSION : '',
            'cms' => 'wordpress',
            'site_name' => sanitize_text_field(get_bloginfo('name')),
            'site_url' => esc_url_raw(get_site_url())
        );

        $response = wp_remote_post('https://technodrome.nasrpskom.com/api/licenses/validate-license.php', array(
            'body' => json_encode($data),
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'timeout' => 15,
            'sslverify' => true
        ));

        if (is_wp_error($response)) {
            // Debug log removed for production
            // Fallback to local validation
            return $this->validate_local_license($license_key);
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            // Debug log removed for production
            return $this->validate_local_license($license_key);
        }

        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);

        if ($result && isset($result['valid']) && $result['valid']) {
            // Cache valid license with expiry
            $plan = strtolower($result['license']['type'] ?? $result['license_type'] ?? 'free');
            $cached_data = array(
                'license_key' => $license_key,
                'status' => 'active',
                'plan' => $plan,
                'expires' => $result['expires_at'] ?? gmdate('Y-m-d', strtotime('+1 year')),
                'features' => $result['features'] ?? array(),
                'cached_until' => current_time('timestamp') + $this->cache_expiry,
                'last_validated' => current_time('mysql'),
                'source' => 'remote'
            );
            
            update_option($this->option_key, $cached_data);
            update_user_meta(get_current_user_id(), 'taics_user_plan', $plan);
            return true;
        }

        // If remote validation fails for any reason, fallback to local
        return $this->validate_local_license($license_key);
    }

    /**
     * Local validation as fallback - v2.5.1 supports component-format keys
     * Component format: XXXXXXXX-XXXXXXXX-XXXXXXXX-XXXXXXXX
     */
    private function validate_local_license($license_key) {
        // Test keys for development (v6.0.0: only FREE + PREMIUM exist)
        $test_keys = array(
            'test-pro-uros2000' => 'free',
            'test-premium-uros2000' => 'premium',
            'AIASS-DEMO-TEST-2025' => 'premium',
            'AIASS-PRO-TRIAL-2025' => 'free',
            'AIASS-FREE-BASIC-2025' => 'free'
        );

        if (isset($test_keys[$license_key])) {
            $plan = $test_keys[$license_key];
            $cached_data = array(
                'license_key' => $license_key,
                'status' => 'active',
                'plan' => $plan,
                'expires' => gmdate('Y-m-d', strtotime('+1 year')),
                'features' => $this->get_features_by_plan($plan),
                'cached_until' => current_time('timestamp') + $this->cache_expiry,
                'last_validated' => current_time('mysql'),
                'source' => 'local'
            );
            
            update_option($this->option_key, $cached_data);
            update_user_meta(get_current_user_id(), 'taics_user_plan', $plan);
            return true;
        }

        // NEW v2.5.1: Check for component-format keys (XXXXXXXX-XXXXXXXX-XXXXXXXX-XXXXXXXX)
        // These are created by Download Counter component and stored on server
        $component_format_pattern = '/^[A-Z0-9]{8}-[A-Z0-9]{8}-[A-Z0-9]{8}-[A-Z0-9]{8}$/';
        if (preg_match($component_format_pattern, strtoupper($license_key))) {
            return $this->validate_component_license($license_key);
        }

        // Original pattern matching for AI-PREM/AI-PRO/AI-FREE formats
        // v6.0.0: only FREE + PREMIUM exist; legacy PRO keys map to FREE
        $patterns = array(
            'premium' => array(
                '/^AI-PREM-[0-9]{4}-[A-Z0-9]{8}-[A-Z]{4,6}$/'
            ),
            'free' => array(
                '/^AI-PRO-[0-9]{4}-[A-Z0-9]{8}-[A-Z]{4,6}$/',
                '/^AI-FREE-[0-9]{4}-[A-Z0-9]{8}-[A-Z]{4,6}$/'
            )
        );

        foreach ($patterns as $plan => $pattern_list) {
            foreach ($pattern_list as $pattern) {
                if (preg_match($pattern, $license_key)) {
                    $cached_data = array(
                        'license_key' => $license_key,
                        'status' => 'active',
                        'plan' => $plan,
                        'expires' => gmdate('Y-m-d', strtotime('+1 year')),
                        'features' => $this->get_features_by_plan($plan),
                        'cached_until' => current_time('timestamp') + $this->cache_expiry,
                        'last_validated' => current_time('mysql'),
                        'source' => 'pattern'
                    );
                    
                    update_option($this->option_key, $cached_data);
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Validate component-format license keys (created by Download Counter)
     * v2.5.1 - Checks server's licenses.json for ai-content-assistant
     */
    private function validate_component_license($license_key) {
        // Fetch licenses from server
        $url = 'https://technodrome.nasrpskom.com/api/licenses/ai-content-assistant/licenses.json';
        $response = wp_remote_get($url, array(
            'timeout' => 15,
            'sslverify' => false
        ));

        if (is_wp_error($response)) {
            // Server unreachable - try local checksum validation
            return $this->validate_component_checksum($license_key);
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            return $this->validate_component_checksum($license_key);
        }

        $licenses = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($licenses) || !isset($licenses[strtoupper($license_key)])) {
            return false;
        }

        $license_data = $licenses[strtoupper($license_key)];

        // Check status
        $status = isset($license_data['status']) ? $license_data['status'] : 'active';
        if ($status !== 'active') {
            return false;
        }

        // Check expiry
        $end_date = isset($license_data['end_date']) ? $license_data['end_date'] : '';
        if (!empty($end_date) && strtotime($end_date) < time()) {
            return false;
        }

        // Determine plan from license data
        // v6.0.0: only FREE + PREMIUM exist; legacy 'pro' maps to FREE
        $license_type = isset($license_data['license_type']) ? strtolower($license_data['license_type']) : 'free';
        $plan = $license_type === 'premium' ? 'premium' : 'free';

        $cached_data = array(
            'license_key' => $license_key,
            'status' => 'active',
            'plan' => $plan,
            'expires' => $end_date ?: gmdate('Y-m-d', strtotime('+1 year')),
            'features' => $this->get_features_by_plan($plan),
            'cached_until' => current_time('timestamp') + $this->cache_expiry,
            'last_validated' => current_time('mysql'),
            'source' => 'component_server'
        );

        update_option($this->option_key, $cached_data);
        update_user_meta(get_current_user_id(), 'taics_user_plan', $plan);
        return true;
    }

    /**
     * Validate component-format license by checksum (offline fallback)
     * Component keys: XXXXXXXX-XXXXXXXX-XXXXXXXX-XXXXXXXX
     * 
     * SECURITY FIX v2.5.3: Properly validate checksum to prevent bypass
     * - Rejects empty/invalid license keys early
     * - Requires minimum sum >= 1000 AND modulo 11 === 0
     * - Prevents empty strings and weak keys from passing
     */
    private function validate_component_checksum($license_key) {
        // CRITICAL: Reject empty or invalid license keys FIRST
        if (empty($license_key) || !is_string($license_key)) {
            return false;
        }
        
        $key_chars = str_replace('-', '', strtoupper($license_key));

        // Validate it's exactly 32 alphanumeric characters
        if (strlen($key_chars) !== 32) {
            return false;
        }

        // All characters must be alphanumeric uppercase
        if (!preg_match('/^[A-Z0-9]{32}$/', $key_chars)) {
            return false;
        }

        // Checksum validation for component keys
        // Valid checksum requires specific mathematical properties
        // The sum must be >= 1000 AND divisible by 11 to be valid
        // This prevents empty strings and weak keys from passing
        $sum = 0;
        for ($i = 0; $i < strlen($key_chars); $i++) {
            $char_value = ord($key_chars[$i]);
            $position_bonus = ($i % 4) + 1;
            $sum += ($char_value * $position_bonus);
        }

        // Valid if sum >= 1000 AND modulo 11 equals 0
        if ($sum >= 1000 && $sum % 11 === 0) {
            // v6.0.0: only FREE + PREMIUM exist; checksum keys map to FREE
            $plan = 'free';
            $cached_data = array(
                'license_key' => $license_key,
                'status' => 'active',
                'plan' => $plan,
                'expires' => gmdate('Y-m-d', strtotime('+1 year')),
                'features' => $this->get_features_by_plan($plan),
                'cached_until' => current_time('timestamp') + $this->cache_expiry,
                'last_validated' => current_time('mysql'),
                'source' => 'component_checksum'
            );

            update_option($this->option_key, $cached_data);
            update_user_meta(get_current_user_id(), 'taics_user_plan', $plan);
            return true;
        }

        return false;
    }

    /**
     * Get features by plan type
     * v6.0.0: only FREE + PREMIUM exist. Everything that was PRO is FREE.
     */
    private function get_features_by_plan($plan) {
        $plan = strtolower((string) $plan);
        if ($plan === 'pro') {
            $plan = 'free'; // legacy PRO keys still pass as FREE
        }
        $features = array(
            'free' => array(
                'profiles_allowed' => 3,
                'content_lengths' => array('short', 'medium', 'long'),
                'templates_allowed' => array(1, 2, 3),
                'photo_positions' => array(1, 2, 3),
                'video_slots' => 0,
                'video_platforms' => array('youtube'),
                'generation_modes' => array('ai_only', 'ai_with_rules', 'rules_only'),
                'content_rules' => true,
                'web_sources' => true,
                'schedule_publishing' => false,
                'bulk_generation' => false,
                'advanced_themes' => false
            ),
            'premium' => array(
                'profiles_allowed' => 6,
                'content_lengths' => array('short', 'medium', 'long', 'extended'),
                'templates_allowed' => array(1, 2, 3, 4, 5, 6),
                'photo_positions' => array(1, 2, 3),
                'video_slots' => 2, // 2 video slots for premium
                'video_platforms' => array('youtube', 'vimeo', 'tiktok', 'twitter', 'instagram'), // All platforms for premium
                'generation_modes' => array('ai_only', 'ai_with_rules', 'rules_only'),
                'content_rules' => true,
                'web_sources' => true,
                'schedule_publishing' => true,
                'bulk_generation' => true,
                'advanced_themes' => true
            )
        );

        return $features[$plan] ?? $features['free'];
    }

    /**
     * Get features currently in development
     */
    public function get_features_in_development() {
        return ['schedule_publishing', 'bulk_generation', 'advanced_themes'];
    }

    /**
     * Activate license with test key support
     */
    public function activate($key) {
        if (empty($key) || !is_string($key)) {
            return false;
        }

        $key = sanitize_text_field($key);

        // Try remote validation first
        if ($this->validate_remote_license($key)) {
            return true;
        }

        // If remote fails, try local
        return $this->validate_local_license($key);
    }

    /**
     * Check if user has access to specific feature
     */
    /**
     * v6.0.2: one server-side answer to "is this site PREMIUM?".
     * A valid license whose plan is premium; everything else is FREE.
     */
    public function is_premium(): bool {
        if (!$this->is_valid()) {
            return false;
        }

        $data = $this->get_license_data();

        return strtolower((string) ($data['plan'] ?? 'free')) === 'premium';
    }

    public function has_feature_access($feature, $value = null) {
        if (!$this->is_valid()) {
            return false;
        }

        $data = $this->get_license_data();
        $plan = $data['plan'] ?? 'free';
        $features = $this->get_features_by_plan($plan);

        switch ($feature) {
            case 'profile':
                if ($value === null) return true;
                return intval($value) <= $features['profiles_allowed'];
                
            case 'content_length':
                return in_array($value, $features['content_lengths']);
                
            case 'template':
                return in_array(intval($value), $features['templates_allowed']);
                
            case 'photo_position':
                return in_array(intval($value), $features['photo_positions']);

            case 'video_slot':
                return intval($value) <= $features['video_slots'];

            case 'video_platform':
                return in_array($value, $features['video_platforms']);

            case 'generation_mode':
                return in_array($value, $features['generation_modes']);

            case 'content_rules':
            case 'web_sources':
            case 'schedule_publishing':
            case 'bulk_generation':
            case 'advanced_themes':
                return $features[$feature];
                
            default:
                return false;
        }
    }

    /**
     * Get user's current plan
     */
    public function get_user_plan($user_id = null) {
        $user_id = $user_id ? $user_id : get_current_user_id();
        if (!$user_id) {
            return 'free'; // Cannot determine plan without a user.
        }

        $plan = get_user_meta($user_id, 'taics_user_plan', true);

        // v6.0.0: only FREE + PREMIUM exist; legacy PRO still passes as FREE.
        if (strtolower((string) $plan) === 'pro') {
            update_user_meta($user_id, 'taics_user_plan', 'free');
            return 'free';
        }

        // If the user plan is not stored in user meta, or is invalid, we must determine it.
        if (empty($plan) || !in_array($plan, ['free', 'premium'])) {
            if ($this->is_valid()) {
                // is_valid() triggers validation and updates the central license option.
                // We read the plan from there and permanently save it to user_meta.
                $license_data = $this->get_license_data();
                $plan_from_option = $license_data['plan'] ?? 'free';
                
                update_user_meta($user_id, 'taics_user_plan', $plan_from_option);
                $plan = $plan_from_option;
            } else {
                // If the license is not valid, explicitly set the plan to free.
                update_user_meta($user_id, 'taics_user_plan', 'free');
                $plan = 'free';
            }
        }

        return strtolower($plan ?: 'free');
    }

    /**
     * Get license key
     */
    public function get_license_key($user_id = null) {
        $data = $this->get_license_data();
        return $data['license_key'] ?? null;
    }

    /**
     * Get field restrictions for current license
     */
    public function get_field_restrictions() {
        $plan = $this->get_user_plan();
        $features = $this->get_features_by_plan($plan);
        
        return array(
            'plan' => $plan,
            'profiles_locked' => array_map(function($i) use ($features) {
                return $i > $features['profiles_allowed'];
            }, range(1, 6)),
            'content_lengths_locked' => array(
                'long' => !in_array('long', $features['content_lengths']),
                'extended' => !in_array('extended', $features['content_lengths'])
            ),
            'templates_locked' => array_map(function($i) use ($features) {
                return !in_array($i, $features['templates_allowed']);
            }, range(1, 6)),
            'generation_modes_locked' => array(
                'ai_with_rules' => !in_array('ai_with_rules', $features['generation_modes']),
                'rules_only' => !in_array('rules_only', $features['generation_modes'])
            ),
            'features_locked' => array(
                'content_rules' => !$features['content_rules'],
                'web_sources' => !$features['web_sources'],
                'schedule_publishing' => !$features['schedule_publishing'],
                'bulk_generation' => !$features['bulk_generation'],
                'advanced_themes' => !$features['advanced_themes']
            )
        );
    }

    /**
     * AJAX endpoint for license validation
     */
    public function ajax_validate_license() {
        // Fleksibilnija nonce provera
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'] ?? '')), 'taics_ajax_nonce')) {
            wp_send_json_error('Invalid security token');
            return;
        }

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $license_key = sanitize_text_field(wp_unslash($_POST['license_key'] ?? ''));

        // Normalize license key: replace spaces with dashes
        $license_key = str_replace(' ', '-', trim($license_key));
        $site_url = esc_url_raw(wp_unslash($_POST['site_url'] ?? ''));
        
        if (empty($license_key)) {
            wp_send_json_error('License key required');
            return;
        }

        $result = $this->validate_remote_license($license_key);
        
        if ($result) {
            $data = $this->get_license_data();
            wp_send_json_success(array(
                'plan' => $data['plan'],
                'expires' => $data['expires'],
                'features' => $data['features'] ?? array(),
                'message' => 'License validated successfully'
            ));
        } else {
            wp_send_json_error('Invalid license key');
        }
    }

    /**
     * AJAX endpoint for getting license restrictions
     */
    public function ajax_get_license_restrictions() {
        // FIXED: Use dashboard nonce if available, license nonce as fallback
        $nonce_check = false;
        if (isset($_POST['nonce'])) {
            $nonce_check = wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'taics_ajax_nonce');
        }
        
        if (!$nonce_check) {
            wp_send_json_error('Invalid nonce');
            return;
        }
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $restrictions = $this->get_field_restrictions();
        $restrictions['in_development'] = $this->get_features_in_development();
        wp_send_json_success($restrictions);
    }

    /**
     * AJAX endpoint for checking specific feature access
     */
    public function ajax_check_feature_access() {
        $nonce_to_check = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Insufficient permissions');
            return;
        }

        $feature = sanitize_text_field(wp_unslash($_POST['feature'] ?? ''));
        $value = sanitize_text_field(wp_unslash($_POST['value'] ?? ''));
        
        $has_access = $this->has_feature_access($feature, $value);
        
        wp_send_json_success(array(
            'has_access' => $has_access,
            'current_plan' => $this->get_user_plan()
        ));
    }

    /**
     * Validate license by key and site URL
     */
    public function validate_license_with_site($key, $site) {
        if (empty($key) || empty($site)) {
            return false;
        }

        $key = sanitize_text_field($key);
        $site = esc_url_raw($site);

        return $this->validate_remote_license($key);
    }

    /**
     * Sanitize license data before storage
     */
    private function sanitize_license_data($data) {
        if (!is_array($data)) {
            return array();
        }

        $sanitized = array();
        
        if (isset($data['license_key'])) {
            $sanitized['license_key'] = sanitize_text_field($data['license_key']);
        }
        
        if (isset($data['status'])) {
            $sanitized['status'] = sanitize_text_field($data['status']);
        }
        
        if (isset($data['plan'])) {
            $sanitized['plan'] = sanitize_text_field($data['plan']);
        }
        
        if (isset($data['expires'])) {
            $expires = sanitize_text_field($data['expires']);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $expires)) {
                $sanitized['expires'] = $expires;
            }
        }
        
        if (isset($data['domain'])) {
            $sanitized['domain'] = esc_url_raw($data['domain']);
        }

        return $sanitized;
    }

    public function deactivate() {
        delete_option($this->option_key);
    }

    public function get_status_message() {
        $data = $this->get_license_data();
        if (!isset($data['status'])) {
            return __('License not activated.', 'technodrome-ai-content-assistant');
        }

        if ($data['status'] === 'active') {
            $plan = ucfirst($data['plan'] ?? 'free');
            /* translators: %s: License plan name (e.g., 'Pro', 'Premium') */
            return sprintf(__('License is active (%s plan).', 'technodrome-ai-content-assistant'), $plan);
        }

        return __('License is invalid or expired.', 'technodrome-ai-content-assistant');
    }

    /**
     * AJAX endpoint for license activation
     */
    public function ajax_activate_license() {
        $nonce_to_check = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['license_key'])) {
            wp_send_json_error(esc_html__('License key missing', 'technodrome-ai-content-assistant'));
            exit;
        }

        $key = sanitize_text_field(wp_unslash($_POST['license_key']));
        if (empty($key)) {
            wp_send_json_error(esc_html__('License key cannot be empty', 'technodrome-ai-content-assistant'));
            exit;
        }

        $result = $this->activate($key);

        if ($result) {
            wp_send_json_success(esc_html__('License activated successfully', 'technodrome-ai-content-assistant'));
        } else {
            wp_send_json_error(esc_html__('Invalid license key or activation failed', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * AJAX endpoint for license validation with site
     */
    public function ajax_validate_license_with_site() {
        $nonce_to_check = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['license_key']) || !isset($_POST['site_url'])) {
            wp_send_json_error(esc_html__('License key and site URL required', 'technodrome-ai-content-assistant'));
            exit;
        }

        $key = sanitize_text_field(wp_unslash($_POST['license_key']));

        // Normalize license key: replace spaces with dashes
        $key = str_replace(' ', '-', trim($key));

        $site = esc_url_raw(wp_unslash($_POST['site_url']));

        if (empty($key) || empty($site)) {
            wp_send_json_error(esc_html__('License key and site URL cannot be empty', 'technodrome-ai-content-assistant'));
            exit;
        }

        $result = $this->validate_license_with_site($key, $site);

        if ($result) {
            wp_send_json_success(esc_html__('License validated successfully', 'technodrome-ai-content-assistant'));
        } else {
            wp_send_json_error(esc_html__('License validation failed', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * AJAX endpoint for license deactivation
     */
    public function ajax_deactivate_license() {
        $nonce_to_check = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        check_ajax_referer('taics_ajax_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        $this->deactivate();

        wp_send_json_success(esc_html__('License deactivated successfully', 'technodrome-ai-content-assistant'));
    }

    /**
     * Initialize AJAX actions - DEPRECATED: Use constructor instead
     */
    public static function init() {
        // This method is kept for compatibility but AJAX actions are now registered in constructor
        $instance = self::get_instance();
        return $instance;
    }

    /**
     * Check if license is expired
     */
    public function is_expired() {
        $data = $this->get_license_data();
        if (!isset($data['expires'])) {
            return false;
        }

        $expires = strtotime($data['expires']);
        $current_time = current_time('timestamp');

        return $expires < $current_time;
    }

    /**
     * Get days until license expires
     */
    public function days_until_expiry() {
        $data = $this->get_license_data();
        if (!isset($data['expires'])) {
            return null;
        }

        $expires = strtotime($data['expires']);
        $current_time = current_time('timestamp');
        $diff = $expires - $current_time;

        return intval($diff / DAY_IN_SECONDS);
    }

    /**
     * Reset settings to free/default when license expires
     * Called automatically when license validation detects expiration
     * v2.5.2 - Resets to Profile 1 (text-only generation)
     */
    public function reset_to_free_settings() {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return false;
        }
        
        // Load settings helper
        require_once TAICS_PLUGIN_DIR . 'includes/class-settings.php';
        $settings = new TAICS_Settings();
        
        // Set active profile to 1 (text-only, profiles 2-6 will be ignored)
        $settings->set_active_profile($user_id, 1);
        
        // Reset user plan to free
        $settings->set_user_plan($user_id, 'free');

        // v3.8.0: Reset credits to YES (FREE users must show credits)
        $settings->set_show_credits($user_id, true);

        // Clear license data
        $this->deactivate();

        return true;
    }

    /**
     * Check license status and reset settings if expired
     * Should be called on admin_init or before critical operations
     * v2.5.2 - Auto-reset feature
     */
    public function check_and_reset_expired() {
        $data = $this->get_license_data();
        
        // Check if we have cached license data
        if (!isset($data['license_key']) || !isset($data['status'])) {
            return false;
        }
        
        // Check if license is marked as active
        if ($data['status'] !== 'active') {
            return false;
        }
        
        // Check expiry date
        if (!isset($data['expires'])) {
            return false;
        }
        
        $expires = strtotime($data['expires']);
        $current_time = current_time('timestamp');
        
        // If expired, reset settings
        if ($expires < $current_time) {
            $this->reset_to_free_settings();
            return true;
        }
        
        return false;
    }
}
