<?php
/**
 * License Manager
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.1
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_License_Manager {
    private $option_key = 'taics_license_data';

    public function get_license_data() {
        return get_option($this->option_key, array());
    }

    public function is_valid() {
        $data = $this->get_license_data();
        return isset($data['status']) && $data['status'] === 'active';
    }

    public function get_expiry_date() {
        $data = $this->get_license_data();
        return $data['expires'] ?? null;
    }

    /**
     * Activate license with test key support
     *
     * @param string $key License key
     * @return bool True if activated, false otherwise
     */
    public function activate($key) {
        // Validate input
        if (empty($key) || !is_string($key)) {
            return false;
        }

        // Sanitize the key
        $key = sanitize_text_field($key);

        // Test keys for development - using gmdate() instead of date()
        if ($key === 'test-pro-uros2000') {
            $data = [
                'license_key' => $key,
                'status' => 'active',
                'plan' => 'pro',
                'expires' => gmdate('Y-m-d', strtotime('+1 year'))
            ];
            update_option($this->option_key, $data);
            return true;
        } elseif ($key === 'test-premium-uros2000') {
            $data = [
                'license_key' => $key,
                'status' => 'active',
                'plan' => 'premium',
                'expires' => gmdate('Y-m-d', strtotime('+1 year'))
            ];
            update_option($this->option_key, $data);
            return true;
        }

        // Remote server activation with proper error handling
        $response = wp_remote_post('https://license.technodrome.ai/activate', array(
            'body' => array('license_key' => $key),
            'timeout' => 30,
            'headers' => array(
                'User-Agent' => 'WordPress/' . get_bloginfo('version') . '; ' . home_url(),
            )
        ));

        // Check for WP_Error
        if (is_wp_error($response)) {
            return false;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        // Validate response data
        if (!is_array($data)) {
            return false;
        }

        if (isset($data['status']) && $data['status'] === 'active') {
            // Sanitize response data before saving
            $sanitized_data = $this->sanitize_license_data($data);
            update_option($this->option_key, $sanitized_data);
            return true;
        }

        return false;
    }

    /**
     * Validate license by key and site URL
     *
     * @param string $key License key
     * @param string $site Site URL
     * @return bool True if valid, false otherwise
     */
    public function validate_license_with_site($key, $site) {
        if (empty($key) || empty($site)) {
            return false;
        }

        // Sanitize inputs
        $key = sanitize_text_field($key);
        $site = esc_url_raw($site);

        $response = wp_remote_post('https://license.technodrome.ai/validate-with-site', array(
            'body' => array(
                'license_key' => $key, 
                'site_url' => $site
            ),
            'timeout' => 20,
            'headers' => array(
                'User-Agent' => 'WordPress/' . get_bloginfo('version') . '; ' . home_url(),
            )
        ));

        // Check for WP_Error
        if (is_wp_error($response)) {
            return false;
        }

        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        // Validate response data
        if (!is_array($data)) {
            return false;
        }

        if (isset($data['status']) && $data['status'] === 'active') {
            // Sanitize response data before saving
            $sanitized_data = $this->sanitize_license_data($data);
            update_option($this->option_key, $sanitized_data);
            return true;
        }
        
        return false;
    }

    /**
     * Sanitize license data before storage
     *
     * @param array $data Raw license data
     * @return array Sanitized license data
     */
    private function sanitize_license_data($data) {
        if (!is_array($data)) {
            return array();
        }

        $sanitized = array();
        
        // Sanitize each field appropriately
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
            // Validate date format before storing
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
            return __('License is active.', 'technodrome-ai-content-assistant');
        }

        return __('License is invalid or expired.', 'technodrome-ai-content-assistant');
    }

    /**
     * Get user's current plan based on license
     *
     * @param int $user_id User ID
     * @return string Plan type (free, pro, premium)
     */
    public function get_user_plan($user_id = null) {
        // If no user ID provided, get current user
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        // Check license data
        $data = $this->get_license_data();

        // Default to free plan
        if (!$this->is_valid()) {
            return 'free';
        }

        // Check plan from license data
        if (isset($data['plan'])) {
            return strtolower(sanitize_text_field($data['plan']));
        }

        // Fallback
        return 'free';
    }

    /**
     * Get license key for a user
     *
     * @param int $user_id User ID
     * @return string|null License key or null
     */
    public function get_license_key($user_id = null) {
        // If no user ID provided, get current user
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        $data = $this->get_license_data();
        return isset($data['license_key']) ? sanitize_text_field($data['license_key']) : null;
    }

    /**
     * AJAX endpoint for license activation
     */
    public static function ajax_activate_license() {
        check_ajax_referer('taics_license_nonce', 'nonce');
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

        $license_manager = new TAICS_License_Manager();
        $result = $license_manager->activate($key);

        if ($result) {
            wp_send_json_success(esc_html__('License activated successfully', 'technodrome-ai-content-assistant'));
        } else {
            wp_send_json_error(esc_html__('Invalid license key or activation failed', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * AJAX endpoint for license validation with site
     */
    public static function ajax_validate_license_with_site() {
        check_ajax_referer('taics_license_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        if (!isset($_POST['license_key']) || !isset($_POST['site_url'])) {
            wp_send_json_error(esc_html__('License key and site URL required', 'technodrome-ai-content-assistant'));
            exit;
        }

        $key = sanitize_text_field(wp_unslash($_POST['license_key']));
        $site = esc_url_raw(wp_unslash($_POST['site_url']));

        if (empty($key) || empty($site)) {
            wp_send_json_error(esc_html__('License key and site URL cannot be empty', 'technodrome-ai-content-assistant'));
            exit;
        }

        $license_manager = new TAICS_License_Manager();
        $result = $license_manager->validate_license_with_site($key, $site);

        if ($result) {
            wp_send_json_success(esc_html__('License validated successfully', 'technodrome-ai-content-assistant'));
        } else {
            wp_send_json_error(esc_html__('License validation failed', 'technodrome-ai-content-assistant'));
        }
    }

    /**
     * AJAX endpoint for license deactivation
     */
    public static function ajax_deactivate_license() {
        check_ajax_referer('taics_license_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
            exit;
        }

        $license_manager = new TAICS_License_Manager();
        $license_manager->deactivate();

        wp_send_json_success(esc_html__('License deactivated successfully', 'technodrome-ai-content-assistant'));
    }

    /**
     * Initialize AJAX actions
     */
    public static function init() {
        add_action('wp_ajax_taics_activate_license', [__CLASS__, 'ajax_activate_license']);
        add_action('wp_ajax_taics_validate_license_with_site', [__CLASS__, 'ajax_validate_license_with_site']);
        add_action('wp_ajax_taics_deactivate_license', [__CLASS__, 'ajax_deactivate_license']);
    }

    /**
     * Check if license is expired
     *
     * @return bool True if expired, false otherwise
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
     *
     * @return int|null Days until expiry or null if no expiry date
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
}