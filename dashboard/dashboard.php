<?php
/**
 * Admin Dashboard Coordinator - FIXED Tab Icons with Unicode
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 * @author Technodrome
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Suppress all WordPress admin notices during plugin dashboard rendering
add_action('admin_init', function() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if (isset($_GET['page']) && sanitize_text_field(wp_unslash($_GET['page'])) === 'taics-content-assistant') {
        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
        remove_all_actions('network_admin_notices');
    }
});

// Load required classes with error checking
$taics_includes_path = plugin_dir_path(__FILE__) . '../includes/';
$taics_required_classes = array(
    'class-settings.php',           
    'class-language-handler.php',
    'class-content-generator.php',
    'class-ai-providers.php',
    'class-license-manager.php'
);

foreach ($taics_required_classes as $taics_class_file) {
    $taics_file_path = $taics_includes_path . $taics_class_file;
    if (file_exists($taics_file_path)) {
        require_once $taics_file_path;
    }
}

// Initialize classes safely
$taics_settings = class_exists('TAICS_Settings') ? new TAICS_Settings() : null;
$taics_generator = class_exists('TAICS_Content_Generator') ? new TAICS_Content_Generator() : null;
$taics_language_handler = class_exists('TAICS_Language_Handler') ? new TAICS_Language_Handler() : null;
$taics_ai_providers = class_exists('TAICS_AI_Providers') ? new TAICS_AI_Providers() : null;
$taics_license_manager = class_exists('TAICS_License_Manager') ? new TAICS_License_Manager() : null;

// Get current user info
$taics_current_user = wp_get_current_user();
$taics_user_id = $taics_current_user->ID;

// Get data with fallbacks
$taics_recent_posts = $taics_generator ? $taics_generator->get_recent_content(5) : array();
$taics_stats = $taics_generator ? $taics_generator->get_user_stats() : array();
$taics_categories = get_categories(array('hide_empty' => false));
$taics_languages = $taics_language_handler ? $taics_language_handler->get_languages_for_js() : array();
$taics_ai_models = $taics_ai_providers ? $taics_ai_providers->get_all_models() : array();
$taics_user_plan = $taics_settings ? $taics_settings->get_user_plan($taics_user_id) : 'free';

// Fallback for categories
if (empty($taics_categories)) {
    $taics_categories = array((object)array('term_id' => 1, 'name' => 'Uncategorized'));
}

// Note: taicsData is already localized in technodrome-ai-content-assistant.php main plugin file
// with proper nonce, ajax_url, and all necessary data. No need to duplicate here.

$taics_generate_data = array(
    'languages' => $taics_languages,
    'selected_language' => get_user_meta($taics_user_id, 'taics_current_language', true) ?: 'en-US',
);
wp_localize_script('taics-dashboard-js', 'taics_generate', $taics_generate_data);
                
// License specific data
if ($taics_license_manager) {
    wp_localize_script('taics-dashboard-js', 'taics_license', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_license_validation'),
        'user_id' => $taics_user_id,
        'site_url' => get_site_url(),
        'messages' => array(
            'validating' => __('Validating license...', 'technodrome-ai-content-assistant'),
            'valid' => __('License valid!', 'technodrome-ai-content-assistant'),
            'invalid' => __('Invalid license key', 'technodrome-ai-content-assistant'),
            'error' => __('Validation error. Please try again.', 'technodrome-ai-content-assistant'),
            'empty_key' => __('Please enter a license key.', 'technodrome-ai-content-assistant'),
            'key_copied' => __('License key copied to clipboard!', 'technodrome-ai-content-assistant')
        )
    ));
}
?>


<div class="taics-dashboard-container">
    <!-- Include Header Module -->
    <?php
    $taics_header_path = plugin_dir_path(__FILE__) . 'modules/header/header.php';
    if (file_exists($taics_header_path)) {
        include $taics_header_path;
    }
    ?>
    
    <!-- Main Content Area with Tabs -->
    <div class="taics-main-content">
        <!-- Tab Navigation -->
        <div class="taics-tabs-nav">
            <button class="taics-tab-button active" data-tab="tab-generate">
                <span class="taics-tab-icon">📝</span>
                <span class="taics-tab-label"><?php echo esc_html__('Generate', 'technodrome-ai-content-assistant'); ?></span>
            </button>
            <button class="taics-tab-button" data-tab="tab-content-rules">
                <span class="taics-tab-icon">📋</span>
                <span class="taics-tab-label"><?php echo esc_html__('Content Rules', 'technodrome-ai-content-assistant'); ?></span>
            </button>
            <button class="taics-tab-button" data-tab="tab-layout-templates">
                <span class="taics-tab-icon">🎨</span>
                <span class="taics-tab-label"><?php echo esc_html__('Layout Templates', 'technodrome-ai-content-assistant'); ?></span>
            </button>
            <button class="taics-tab-button" data-tab="tab-extras">
                <span class="taics-tab-icon">⚙️</span>
                <span class="taics-tab-label"><?php echo esc_html__('Extras', 'technodrome-ai-content-assistant'); ?></span>
            </button>
            <button class="taics-tab-button" data-tab="tab-history">
                <span class="taics-tab-icon">📚</span>
                <span class="taics-tab-label"><?php echo esc_html__('History', 'technodrome-ai-content-assistant'); ?></span>
            </button>
        </div>
        
        <!-- Tab Content Container -->
        <div class="taics-tab-content">
            <!-- Generate Tab Panel -->
            <div class="taics-tab-panel active" id="tab-generate">
                <?php
                $taics_generate_path = plugin_dir_path(__FILE__) . 'modules/generate-tab/generate.php';
                if (file_exists($taics_generate_path)) {
                    include $taics_generate_path;
                }
                ?>
            </div>
            
            <!-- Content Rules Tab Panel -->
            <div class="taics-tab-panel" id="tab-content-rules">
                <?php
                $taics_content_rules_path = plugin_dir_path(__FILE__) . 'modules/content-rules-tab/content-rules.php';
                if (file_exists($taics_content_rules_path)) {
                    include $taics_content_rules_path;
                }
                ?>
            </div>
            
            <!-- Layout Templates Tab Panel -->
            <div class="taics-tab-panel" id="tab-layout-templates">
                <?php
                $taics_layout_templates_path = plugin_dir_path(__FILE__) . 'modules/layout-templates-tab/layout-templates.php';
                if (file_exists($taics_layout_templates_path)) {
                    include $taics_layout_templates_path;
                }
                ?>
            </div>
            
            <!-- Extras Tab Panel -->
            <div class="taics-tab-panel" id="tab-extras">
                <?php
                $taics_extras_path = plugin_dir_path(__FILE__) . 'modules/extras-tab/extras.php';
                if (file_exists($taics_extras_path)) {
                    include $taics_extras_path;
                }
                ?>
            </div>

            <!-- History Tab Panel -->
            <div class="taics-tab-panel" id="tab-history">
                <?php
                $taics_history_path = plugin_dir_path(__FILE__) . 'modules/history-tab/history.php';
                if (file_exists($taics_history_path)) {
                    include $taics_history_path;
                }
                ?>
            </div>
        </div>

        <!-- Bottom Tab Navigation (v3.5.4 - Dual Tab Navigation) -->
        <div class="taics-tabs-nav taics-tabs-nav-bottom">
            <button class="taics-tab-button active" data-tab="tab-generate">
                <span class="taics-tab-icon">📝</span>
                <span class="taics-tab-label"><?php echo esc_html__('Generate', 'technodrome-ai-content-assistant'); ?></span>
            </button>
            <button class="taics-tab-button" data-tab="tab-content-rules">
                <span class="taics-tab-icon">📋</span>
                <span class="taics-tab-label"><?php echo esc_html__('Content Rules', 'technodrome-ai-content-assistant'); ?></span>
            </button>
            <button class="taics-tab-button" data-tab="tab-layout-templates">
                <span class="taics-tab-icon">🎨</span>
                <span class="taics-tab-label"><?php echo esc_html__('Layout Templates', 'technodrome-ai-content-assistant'); ?></span>
            </button>
            <button class="taics-tab-button" data-tab="tab-extras">
                <span class="taics-tab-icon">⚙️</span>
                <span class="taics-tab-label"><?php echo esc_html__('Extras', 'technodrome-ai-content-assistant'); ?></span>
            </button>
            <button class="taics-tab-button" data-tab="tab-history">
                <span class="taics-tab-icon">📚</span>
                <span class="taics-tab-label"><?php echo esc_html__('History', 'technodrome-ai-content-assistant'); ?></span>
            </button>
        </div>
    </div>

    <!-- Include Footer Module -->
    <?php
    $taics_footer_path = plugin_dir_path(__FILE__) . 'modules/footer/footer.php';
    if (file_exists($taics_footer_path)) {
        include $taics_footer_path;
    }
    ?>
</div>
