<?php
/**
 * Header Module - PRODUCTION READY VERSION
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Load required classes safely
$includes_path = plugin_dir_path(__FILE__) . '../../../includes/';
$license_file = $includes_path . 'class-license-manager.php';
if (file_exists($license_file)) {
    require_once $license_file;
}

// Get current user info
$current_user = wp_get_current_user();

// Initialize license manager
$license_manager = null;
if (class_exists('TAICS_License_Manager')) {
    $license_manager = new TAICS_License_Manager();
}

// Get user details with fallbacks
$user_name = $current_user->display_name;
if (empty($user_name)) {
    $user_name = $current_user->user_login;
}
if (empty($user_name)) {
    $user_name = esc_html__('Super User', 'technodrome-ai-content-assistant');
}

// Get user plan
$user_plan = 'free';
if ($license_manager) {
    $user_plan = $license_manager->get_user_plan($current_user->ID);
} else {
    $stored_plan = get_user_meta($current_user->ID, 'taics_user_plan', true);
    $user_plan = !empty($stored_plan) ? $stored_plan : 'free';
}

// Get license key (masked for display)
$license_key = '';
if ($license_manager) {
    $full_key = $license_manager->get_license_key($current_user->ID);
    if (!empty($full_key)) {
        $license_key = substr($full_key, 0, 8) . '...' . substr($full_key, -4);
    }
}

// translators: %s URL to parse for site name extraction
$site_url = get_site_url();
$parsed_url = wp_parse_url($site_url);
$site_name = isset($parsed_url['host']) ? $parsed_url['host'] : $site_url;

// Use wp_strip_all_tags instead of strip_tags for content sanitization example
$clean_example_text = wp_strip_all_tags('<p>Some HTML content</p>');
?>

<div class="taics-header-main">
    <div class="taics-header">
        <div class="taics-header-left">
            <div class="taics-header-top-row">
                <!-- Robot icon - using Unicode instead of FontAwesome -->
                <span class="taics-header-icon">
                    🤖
                </span>
                <div class="taics-header-component-name"><?php echo esc_html__('AI CONTENT ASSISTANT', 'technodrome-ai-content-assistant'); ?></div>
            </div>
            <!-- SINGLE LINE SUBTITLE -->
            <div class="taics-header-subtitle">
                <?php
                echo sprintf(
                    /* translators: 1: version number, 2: author link, 3: year */
                    esc_html__('AI-powered content generation v%1$s by %2$s %3$s', 'technodrome-ai-content-assistant'),
                    '2.0.0',
                    '<a href="https://technodrome.nasrpskom.com/wordpress-plugins-1/ai-content-assistant-wordpress-plugin" target="_blank" rel="noopener noreferrer">' . esc_html__('Technodrome', 'technodrome-ai-content-assistant') . '</a>',
                    '2025'
                );
                ?>
            </div>
        </div>
        
        <div class="taics-header-right">
            <div class="taics-header-user-info">
                <span class="taics-header-user-name"><?php echo esc_html($user_name . ' v2.0.0'); ?></span>
                <span class="taics-header-version taics-plan-<?php echo esc_attr($user_plan); ?>">
                    <?php echo esc_html(strtoupper($user_plan)); ?>
                </span>
            </div>
            
            <div class="taics-header-license-fields">
                <?php wp_nonce_field('taics_license_validation', 'taics_license_nonce', false); ?>
                <input type="text" 
                       id="taics-license-key" 
                       placeholder="<?php echo esc_attr__('License Key', 'technodrome-ai-content-assistant'); ?>"
                       class="taics-header-license-input"
                       value="<?php echo esc_attr($license_key); ?>"
                       autocomplete="off" />
                       
                <input type="url" 
                       id="taics-site-url" 
                       placeholder="<?php echo esc_attr__('https://your-site.com', 'technodrome-ai-content-assistant'); ?>"
                       class="taics-header-license-input"
                       value="<?php echo esc_attr($site_url); ?>"
                       readonly />
                       
                <button type="button" 
                        class="taics-header-license-btn"
                        id="taics-validate-license-btn"
                        title="<?php echo esc_attr__('Validate License', 'technodrome-ai-content-assistant'); ?>">
                    🔑
                </button>
            </div>
        </div>
    </div>
</div>

<?php
// Only localize script if we're in admin area and script is enqueued
if (is_admin() && wp_script_is('taics-dashboard', 'enqueued')) {
    // Localize script for license validation
    wp_localize_script('taics-dashboard', 'taics_license', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_license_validation'),
        'user_id' => $current_user->ID,
        'site_url' => $site_url,
        'messages' => array(
            'validating' => __('Validating license...', 'technodrome-ai-content-assistant'),
            'valid' => __('License valid!', 'technodrome-ai-content-assistant'),
            'invalid' => __('Invalid license key', 'technodrome-ai-content-assistant'),
            'error' => __('Validation error. Please try again.', 'technodrome-ai-content-assistant'),
            'empty_key' => __('Please enter a license key.', 'technodrome-ai-content-assistant'),
            'key_copied' => __('License key copied to clipboard!', 'technodrome-ai-content-assistant')
        )
    ));
    
    // Header status info
    wp_localize_script('taics-dashboard', 'taics_header', array(
        'user_name' => $user_name,
        'user_plan' => $user_plan,
        'version' => '2.0.0',
        'site_url' => $site_url,
        'has_license' => !empty($license_key)
    ));
}
?>