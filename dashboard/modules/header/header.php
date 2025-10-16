<?php
/**
 * Header Module - PRODUCTION READY VERSION
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.1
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
            <!-- IMPROVED SUBTITLE WITH LINK -->
            <div class="taics-header-subtitle-improved">
                <?php
                echo sprintf(
                    /* translators: 1: version number, 2: author link, 3: year */
                    esc_html__('AI-powered content generation v%1$s by %2$s %3$s', 'technodrome-ai-content-assistant'),
                    esc_html(TAICS_VERSION),
                    '<a href="https://technodrome.nasrpskom.com/wordpress-plugins-1/ai-content-assistant-wordpress-plugin" target="_blank" rel="noopener noreferrer" class="taics-technodrome-link">' . esc_html__('Technodrome', 'technodrome-ai-content-assistant') . '</a>',
                    '2025'
                );
                ?>
            </div>
        </div>
        
        <div class="taics-header-right">
            <!-- IMPROVED USER INFO - SINGLE ROW WITH CORRECT FORMAT -->
            <div class="taics-header-user-info-improved">
                <span class="taics-header-user-name-large"><?php echo esc_html($user_name . ' v' . esc_html(TAICS_VERSION)); ?></span>
                <span class="taics-header-version-large taics-plan-<?php echo esc_attr($user_plan); ?>">
                    <?php echo esc_html(strtoupper($user_plan)); ?>
                </span>
            </div>
            
            <div class="taics-header-license-fields">
                <?php wp_nonce_field('taics_ajax_nonce', 'taics_license_nonce', false); ?>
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
// FIXED: Always localize script if we're in admin, regardless of enqueue status
if (is_admin()) {
    // Localize script for license validation - add to any enqueued script
    $available_scripts = ['taics-dashboard-js', 'taics-dashboard', 'taics-add-licence-js', 'taics-add-licence'];
    $script_localized = false;
    
    foreach ($available_scripts as $script_handle) {
        if (wp_script_is($script_handle, 'enqueued') || wp_script_is($script_handle, 'registered')) {
            wp_localize_script($script_handle, 'taics_license', array(
                'ajax_url' => esc_url(admin_url('admin-ajax.php')),
                'nonce' => esc_js(wp_create_nonce('taics_ajax_nonce')),
                'user_id' => intval($current_user->ID),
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
            
            wp_localize_script($script_handle, 'taics_header', array(
                'user_name' => $user_name,
                'user_plan' => $user_plan,
                'version' => esc_html(TAICS_VERSION),
                'site_url' => $site_url,
                'has_license' => !empty($license_key)
            ));
            
            $script_localized = true;
            break;
        }
    }
    
    // Fallback: output inline script if no script was localized
    if (!$script_localized) {
        ?>
        <script type="text/javascript">
        window.taics_license = {
            ajax_url: '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
            nonce: '<?php echo esc_js(wp_create_nonce('taics_ajax_nonce')); ?>',
            user_id: <?php echo intval($current_user->ID); ?>,
            site_url: '<?php echo esc_js($site_url); ?>',
            messages: {
                validating: '<?php echo esc_js(__('Validating license...', 'technodrome-ai-content-assistant')); ?>',
                valid: '<?php echo esc_js(__('License valid!', 'technodrome-ai-content-assistant')); ?>',
                invalid: '<?php echo esc_js(__('Invalid license key', 'technodrome-ai-content-assistant')); ?>',
                error: '<?php echo esc_js(__('Validation error. Please try again.', 'technodrome-ai-content-assistant')); ?>',
                empty_key: '<?php echo esc_js(__('Please enter a license key.', 'technodrome-ai-content-assistant')); ?>',
                key_copied: '<?php echo esc_js(__('License key copied to clipboard!', 'technodrome-ai-content-assistant')); ?>'
            }
        };
        
        window.taics_header = {
            user_name: '<?php echo esc_js($user_name); ?>',
            user_plan: '<?php echo esc_js($user_plan); ?>',
            version: '', // Removed version to avoid confusion
            site_url: '<?php echo esc_js($site_url); ?>',
            has_license: <?php echo !empty($license_key) ? 'true' : 'false'; ?>
        };
        </script>
        <?php
    }
}
?>