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
$includes_path = plugin_dir_path(__FILE__) . '../includes/';
$required_classes = array(
    'class-settings.php',           
    'class-language-handler.php',
    'class-content-generator.php',
    'class-ai-providers.php',
    'class-license-manager.php'
);

foreach ($required_classes as $class_file) {
    $file_path = $includes_path . $class_file;
    if (file_exists($file_path)) {
        require_once $file_path;
    }
}

// Initialize classes safely
$settings = class_exists('TAICS_Settings') ? new TAICS_Settings() : null;
$generator = class_exists('TAICS_Content_Generator') ? new TAICS_Content_Generator() : null;
$language_handler = class_exists('TAICS_Language_Handler') ? new TAICS_Language_Handler() : null;
$ai_providers = class_exists('TAICS_AI_Providers') ? new TAICS_AI_Providers() : null;
$license_manager = class_exists('TAICS_License_Manager') ? new TAICS_License_Manager() : null;

// Get current user info
$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// Get data with fallbacks
$recent_posts = $generator ? $generator->get_recent_content(5) : array();
$stats = $generator ? $generator->get_user_stats() : array();
$categories = get_categories(array('hide_empty' => false));
$languages = $language_handler ? $language_handler->get_languages_for_js() : array();
$ai_models = $ai_providers ? $ai_providers->get_all_models() : array();
$user_plan = $settings ? $settings->get_user_plan($user_id) : 'free';

// Fallback for categories
if (empty($categories)) {
    $categories = array((object)array('term_id' => 1, 'name' => 'Uncategorized'));
}

// Prepare JavaScript data
$dashboard_data = array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('taics_dashboard_nonce'),
    'user_id' => $user_id,
    'user_plan' => $user_plan,
    'categories' => $categories,
    'languages' => $languages,
    'ai_models' => $ai_models,
    'stats' => $stats,
    'classes_available' => array(
        'settings' => !empty($settings),
        'generator' => !empty($generator),
        'language_handler' => !empty($language_handler),
        'ai_providers' => !empty($ai_providers),
        'license_manager' => !empty($license_manager)
    )
);

// Localize script data
wp_localize_script('taics-dashboard', 'taics_dashboard', $dashboard_data);

$generate_data = array(
    'languages' => $languages,
    'selected_language' => get_user_meta($user_id, 'taics_current_language', true) ?: 'en-US',
);
wp_localize_script('taics-dashboard', 'taics_generate', $generate_data);
                
// License specific data
if ($license_manager) {
    wp_localize_script('taics-dashboard', 'taics_license', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_license_validation')
    ));
}
?>

<div class="wrap">
    <div class="taics-dashboard-container">

        <!-- HEADER OUTSIDE OF MAIN CONTENT CONTAINER - NO MARGINS -->
        <?php
        $header_file = plugin_dir_path(__FILE__) . 'modules/header/header.php';
        if (file_exists($header_file)) {
            include_once($header_file);
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html__('Header module not found', 'technodrome-ai-content-assistant') . '</p></div>';
        }
        ?>
            
        <!-- MAIN CONTENT WITH PROPER MARGINS -->
        <div class="taics-main-content">
            <!-- Tabs Navigation - FIXED WITH UNICODE ICONS -->
            <div class="taics-tabs-nav">
                <button type="button" class="taics-tab-button active" data-tab="tab-generate">
                    <span class="taics-tab-icon">✨</span>
                    <?php esc_html_e('Generate Content', 'technodrome-ai-content-assistant'); ?>
                </button>
                <button type="button" class="taics-tab-button" data-tab="tab-content-rules">
                    <span class="taics-tab-icon">📋</span>
                    <?php esc_html_e('Content Rules', 'technodrome-ai-content-assistant'); ?>
                </button>
                <button type="button" class="taics-tab-button" data-tab="tab-layout">
                    <span class="taics-tab-icon">🖼️</span>
                    <?php esc_html_e('Layout Templates', 'technodrome-ai-content-assistant'); ?>
                </button>
                <button type="button" class="taics-tab-button" data-tab="tab-extras">
                    <span class="taics-tab-icon">🔧</span>
                    <?php esc_html_e('Extras', 'technodrome-ai-content-assistant'); ?>
                </button>
                <button type="button" class="taics-tab-button" data-tab="tab-history">
                    <span class="taics-tab-icon">📜</span>
                    <?php esc_html_e('History', 'technodrome-ai-content-assistant'); ?>
                </button>
            </div>
            
            <!-- Tab Content -->
            <div class="taics-tab-content">
                <?php 
                $module_path = plugin_dir_path(__FILE__) . 'modules/';
                $tab_modules = array(
                    'generate-tab/generate.php',
                    'content-rules-tab/content-rules.php',
                    'layout-templates-tab/layout-templates.php', 
                    'extras-tab/extras.php',
                    'history-tab/history.php'
                );
                
                foreach ($tab_modules as $module) {
                    $module_file = $module_path . $module;
                    if (file_exists($module_file)) {
                        include_once($module_file);
                    } else {
                        echo '<div class="taics-tab-panel">';
                        echo '<div class="notice notice-error">';
                        echo '<p>' . sprintf(
                            /* translators: %s: module file name */
                            esc_html__('Module not found: %s', 'technodrome-ai-content-assistant'), 
                            esc_html($module)
                        ) . '</p>';
                        echo '</div>';
                        echo '</div>';
                    }
                }
        ?>
            </div>
        </div>

        <!-- FOOTER WITH PROPER MARGINS -->
        <?php
        $footer_file = plugin_dir_path(__FILE__) . 'modules/footer/footer.php';
        if (file_exists($footer_file)) {
            include_once($footer_file);
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html__('Footer module not found', 'technodrome-ai-content-assistant') . '</p></div>';
        }
        ?>
    </div>
</div>