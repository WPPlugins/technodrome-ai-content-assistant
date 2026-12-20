<?php
/**
 * Plugin Name: Technodrome AI Content Assistant
 * Plugin URI: https://technodrome.org/ai-content-assistant
 * Description: Advanced AI content generation plugin with multiple AI providers, profile system, layout templates, and content rules for WordPress.
 * Version: 6.0.4
 * Author: Technodrome Team
 * Author URI: https://technodrome.org
 * Text Domain: technodrome-ai-content-assistant
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 7.1
 * Requires PHP: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package TechnodromeAIContentAssistant
 * @since 1.0.0
 */

// Prevent direct access - must be the first executable statement
if (!defined('ABSPATH')) {
    exit;
}

if (defined('TAICS_PLUGIN_LOADED')) {
    return; // Prevent double loading
}
define('TAICS_PLUGIN_LOADED', true);

// Plugin constants
define('TAICS_VERSION', '6.0.4');
define('TAICS_PLUGIN_FILE', __FILE__);
define('TAICS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TAICS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TAICS_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('TAICS_MIN_WP_VERSION', '6.0');
define('TAICS_MIN_PHP_VERSION', '8.0');

/**
 * Main plugin class
 */
class TAICS_Plugin {

    /**
     * Plugin instance
     *
     * @var TAICS_Plugin
     */
    private static $instance = null;

    /**
     * Get plugin instance
     *
     * @return TAICS_Plugin
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    /**
     * Dependency files that could not be loaded (v5.0.0).
     *
     * @var array
     */
    private $missing_files = array();

    private function __construct() {
        $this->check_requirements();
        $this->init_hooks();
    }

    /**
     * Check plugin requirements
     */
    private function check_requirements(): bool {
        $wp_ok = true;

        // Check WordPress version
        if (version_compare(get_bloginfo('version'), TAICS_MIN_WP_VERSION, '<')) {
            add_action('admin_notices', array($this, 'wp_version_notice'));
            $wp_ok = false;
        }

        // Check PHP version
        if (version_compare(PHP_VERSION, TAICS_MIN_PHP_VERSION, '<')) {
            add_action('admin_notices', array($this, 'php_version_notice'));
            $wp_ok = false;
        }

        return $wp_ok;
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        static $hooks_registered = false;
        if ($hooks_registered) {
            return;
        }
        $hooks_registered = true;

        // Core hooks
        add_action('init', array($this, 'init_plugin'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));

        // AutoSave Revolution - Migration hook (v3.4.0)
        add_action('admin_init', array($this, 'run_profile_migration'));

        // Activation/Deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, 'taics_deactivate');
        register_uninstall_hook(__FILE__, 'taics_uninstall');

        // Manual ZIP upload must replace this copy, never install a second one (v6.0.1)
        add_filter('upgrader_source_selection', 'taics_keep_plugin_folder', 10, 3);
    }

    /**
     * Initialize plugin
     */
    public function init_plugin() {
        static $initialized = false;
        if ($initialized) {
            return;
        }
        $initialized = true;

        // Load required files - bail out cleanly if any are missing, so a broken
        // update cannot fatal the site (v5.0.0)
        if (!$this->load_dependencies()) {
            return;
        }

        // Initialize components
        if (class_exists('TAICS_Ajax_Handler')) {
            TAICS_Ajax_Handler::init();
        }
        if (class_exists('TAICS_License_Manager')) {
            TAICS_License_Manager::get_instance();
        }
        if (class_exists('TAICS_Scheduler')) {
            TAICS_Scheduler::get_instance();
        }

        // Channel Monitor: custom cron intervals + cron hook
        add_filter('cron_schedules', function($schedules) {
            $schedules['taics_30min']   = ['interval' => 1800,  'display' => 'Every 30 Minutes (TAICS)'];
            $schedules['taics_1hour']   = ['interval' => 3600,  'display' => 'Every Hour (TAICS)'];
            $schedules['taics_12hours'] = ['interval' => 43200, 'display' => 'Every 12 Hours (TAICS)'];
            return $schedules;
        });
        add_action('taics_channel_monitor_check', ['TAICS_Channel_Monitor', 'check']);
    }

    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        // v5.0.0 SAFETY: a bare require_once on a file that a partial or
        // interrupted update left missing is a FATAL ERROR on every request -
        // including wp-login.php and wp-admin - which locks the owner out of
        // their own site. Every dependency is now checked first, and a missing
        // file degrades the plugin to inert instead of taking the site down.
        $required = array(
            'includes/class-http-transport.php',
            'includes/class-generation-guard.php',
            'includes/class-content-generator.php',
            'includes/class-ai-providers.php',
            'includes/class-model-manager.php',      // Centralni katalog modela (single source of truth)
            'includes/class-ai-image-generator.php', // AI Image Generation (v3.3.0)
            'includes/class-profile-manager.php',
            'includes/class-template-manager.php',
            'includes/class-language-handler.php',
            'includes/class-settings.php',
            'includes/class-ajax-handler.php',
            'includes/class-license-manager.php',
            'includes/class-photo-manager.php',
            'includes/class-video-manager.php',
            'includes/class-scheduler.php',
            'includes/class-channel-monitor.php',
        );

        $missing = array();

        foreach ($required as $relative_path) {
            $full_path = TAICS_PLUGIN_DIR . $relative_path;

            if (!is_readable($full_path)) {
                $missing[] = $relative_path;
                continue;
            }

            require_once $full_path;
        }

        if (!empty($missing)) {
            $this->missing_files = $missing;
            add_action('admin_notices', array($this, 'missing_files_notice'));

            return false;
        }

        return true;
    }

    /**
     * Tell the administrator which files are missing, instead of a white screen.
     */
    public function missing_files_notice(): void {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        echo '<div class="notice notice-error"><p><strong>'
            . esc_html__('AI Content Assistant could not start.', 'technodrome-ai-content-assistant')
            . '</strong> '
            . esc_html__('These plugin files are missing or unreadable, most likely from an interrupted update. Reinstall the plugin to restore them:', 'technodrome-ai-content-assistant')
            . '</p><ul style="list-style:disc;margin-left:20px">';

        foreach ($this->missing_files as $file) {
            echo '<li><code>' . esc_html($file) . '</code></li>';
        }

        echo '</ul><p>'
            . esc_html__('The rest of your site is unaffected - the plugin has switched itself off rather than break WordPress.', 'technodrome-ai-content-assistant')
            . '</p></div>';
    }

    /**
     * Run profile migration (AutoSave Revolution v3.4.0)
     *
     * Poziva se pri admin_init da automatski migrira stare podatke
     * iz global storage u profile sistem.
     */
    public function run_profile_migration() {
        // Proveri da li je korisnik ulogovan
        if (!is_user_logged_in()) {
            return;
        }

        // Proveri da li je admin area
        if (!is_admin()) {
            return;
        }

        // Učitaj Profile Manager i pokreni migraciju
        if (class_exists('TAICS_Profile_Manager')) {
            $profile_manager = new TAICS_Profile_Manager();
            $profile_manager->migrate_to_profile_system();
        }
    }

    /**
     * Add admin menu
     */
    public function admin_menu() {
        add_menu_page(
            esc_html__('AI Content Assistant', 'technodrome-ai-content-assistant'),
            esc_html__('AI Content', 'technodrome-ai-content-assistant'),
            'manage_options',
            'taics-dashboard',
            array($this, 'dashboard_page'),
            'dashicons-edit-large',
            25
        );
    }

    /**
     * Dashboard page callback
     */
    public function dashboard_page() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'technodrome-ai-content-assistant'));
        }

        // Load dashboard
        require_once TAICS_PLUGIN_DIR . 'dashboard/dashboard.php';
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function admin_scripts($hook): void {
        // Only load on our plugin page
        if ('toplevel_page_taics-dashboard' !== $hook) {
            return;
        }

        // Enqueue WordPress media scripts
        wp_enqueue_media();

        // REMOVED: FontAwesome completely - using Unicode icons only

        // Enqueue main dashboard CSS
        wp_enqueue_style(
            'taics-dashboard-css',
            TAICS_PLUGIN_URL . 'dashboard/dashboard.css',
            array(),
            TAICS_VERSION,
            'all'
        );

        // Enqueue module CSS files
        $this->enqueue_module_styles();

        // Enqueue jQuery
        wp_enqueue_script('jquery');

        // Language select script
        wp_enqueue_script('taics-language-select', TAICS_PLUGIN_URL . 'features/generate-tab/language-select.js', array('jquery'), TAICS_VERSION, true);

        // Main dashboard JS
        wp_enqueue_script(
            'taics-dashboard-js',
            TAICS_PLUGIN_URL . 'features/dashboard.js',
            array('jquery', 'taics-language-select'),
            TAICS_VERSION,
            true
        );

        // Enqueue notifications system
        wp_enqueue_script(
            'taics-notifications',
            TAICS_PLUGIN_URL . 'features/notifications.js',
            array('jquery'),
            TAICS_VERSION,
            true
        );

        // Enqueue all feature scripts
        $this->enqueue_feature_scripts();

        // Localize scripts
        $this->localize_dashboard_data();
        $this->localize_ajax_scripts();
    }

    /**
     * Enqueue module CSS files
     */
    private function enqueue_module_styles() {
        $modules = array(
            'header' => 'header/header.css',
            'footer' => 'footer/footer.css',
            'generate' => 'generate-tab/generate.css',
            'content-rules' => 'content-rules-tab/content-rules.css',
            'layout-templates' => 'layout-templates-tab/layout-templates.css',
            'video-manager' => 'layout-templates-tab/video-manager.css',
            'extras' => 'extras-tab/extras.css',
            'history' => 'history-tab/history.css'
        );

        foreach ($modules as $handle => $file) {
            wp_enqueue_style(
                'taics-' . $handle . '-css',
                TAICS_PLUGIN_URL . 'dashboard/modules/' . $file,
                array('taics-dashboard-css'),
                TAICS_VERSION,
                'all'
            );
        }

        // v6.0.2: modern UI layer, loaded after every module stylesheet
        wp_enqueue_style(
            'taics-modern-css',
            TAICS_PLUGIN_URL . 'dashboard/modern.css',
            array_map(function ($handle) { return 'taics-' . $handle . '-css'; }, array_keys($modules)),
            TAICS_VERSION,
            'all'
        );
    }

    /**
     * Enqueue feature JavaScript files - CLEANED VERSION with photo-positions.js added and 'save-edit-button.js' renamed to 'save-button.js'
     */
    private function enqueue_feature_scripts() {
        $features = array(
            // Header features
            'add-licence' => 'header/add-licence.js',
            
            // Footer features
            'generate-button' => 'footer/generate-button.js',
            'api-status' => 'footer/api-status.js',
            'dark-mode-toggle' => 'footer/dark-mode-toggle.js',
            'publish-toggle' => 'footer/publish-toggle.js',
            'credit-toggle' => 'footer/credit-toggle.js',
            'save-button' => 'footer/save-button.js',
            'profile-buttons' => 'footer/profile-buttons.js',

            // Generate tab features
            'add-content-title' => 'generate-tab/add-content-title.js',
            'content-type' => 'generate-tab/content-type.js',
            'content-length' => 'generate-tab/content-length.js',
            'default-tone' => 'generate-tab/default-tone.js',
            'category-article' => 'generate-tab/category-article.js',
            'generation-mode' => 'generate-tab/generation-mode.js',
            'video-context-mode' => 'generate-tab/video-context-mode.js',
            'ai-provider-select' => 'generate-tab/ai-provider-select.js',
            'ai-image-toggle' => 'generate-tab/ai-image-toggle.js', // AI Image Generation toggle (v3.3.0)
            
            // Content rules features
            'headings-editor' => 'content-rules-tab/headings-editor.js',
            'guidelines-editor' => 'content-rules-tab/guidelines-editor.js',
            'websources-input' => 'content-rules-tab/websources-input.js',
            'profile-name-sync' => 'content-rules-tab/profile-name-sync.js',
            
            // Layout templates features
            'template-selector' => 'layout-templates-tab/template-selector.js',
            'photo-positions' => 'layout-templates-tab/photo-positions.js',
            'video-manager' => 'layout-templates-tab/video-manager.js',
            'video-slot-transformation' => 'layout-templates-tab/video-slot-transformation.js',
            'video-slots' => 'layout-templates-tab/video-slots.js', // v6.0.2: was an inline <script> in layout-templates.php
            'channel-monitor'          => 'layout-templates-tab/channel-monitor.js',
            'advanced-template' => 'layout-templates-tab/advanced-template.js',

            // Extras features
            'schedule-picker' => 'extras-tab/schedule-picker.js',
            'bulk-generator' => 'extras-tab/bulk-generator.js',
            
            // History features - CLEANED: Only load_more needed
            'history-load-more' => 'history-tab/history-load-more.js'
            // REMOVED: delete-post.js, edit-post.js, history-exporter.js, history-filter.js
        );

        foreach ($features as $handle => $file) {
            wp_enqueue_script(
                'taics-' . $handle,
                TAICS_PLUGIN_URL . 'features/' . $file,
                array('jquery', 'taics-dashboard-js'),
                TAICS_VERSION,
                true
            );
        }
    }

    /**
     * Localize AJAX scripts - CLEANED VERSION with photo-positions added and save-edit-button renamed to save-button
     */
    private function localize_ajax_scripts(): void {
        $ajax_scripts = [
            'taics-dashboard-js',
            'taics-dark-mode-toggle',
            'taics-generate-button',
            'taics-api-status',
            'taics-publish-toggle',
            'taics-credit-toggle',
            'taics-save-button',
            'taics-profile-buttons',
            'taics-add-content-title',
            'taics-language-select',
            'taics-content-type',
            'taics-content-length',
            'taics-default-tone',
            'taics-category-article',
            'taics-generation-mode',
            'taics-ai-provider-select',
            'taics-headings-editor',
            'taics-guidelines-editor',
            'taics-websources-input',
            'taics-template-selector',
            'taics-photo-positions', // NOVO
            'taics-video-manager', // NOVO
            'taics-video-slot-transformation', // NOVO - Video slot transformation
            'taics-channel-monitor',
            'taics-schedule-picker',
            'taics-bulk-generator',
            'taics-history-load-more'
            // REMOVED: taics-delete-post, taics-edit-post, taics-history-exporter, taics-history-filter
        ];

        // Get language handler safely
        $language_handler = null;
        if (class_exists('TAICS_Language_Handler')) {
            $language_handler = new TAICS_Language_Handler();
        }
        
        $all_languages = $language_handler ? $language_handler->get_languages_for_js() : array();
        
        $localized_data = array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('taics_ajax_nonce'),
            'selected_language' => get_user_meta(get_current_user_id(), 'taics_current_language', true) ?: 'en-US',
            'user' => array(
                'id' => get_current_user_id(),
                'plan' => get_user_meta(get_current_user_id(), 'taics_user_plan', true) ?: 'free'
            ),
            'languages' => $all_languages
        );

        foreach ($ajax_scripts as $script) {
            if (wp_script_is($script, 'enqueued')) {
                wp_localize_script($script, 'taics_generate', $localized_data);
            }
        }

        // v4.2.0: Single source of truth — proslediti centralni model katalog u JS
        // Eliminisan hardcoded duplikat iz ai-provider-select.js (ranije L50-158)
        if (class_exists('TAICS_Model_Manager') && wp_script_is('taics-ai-provider-select', 'enqueued')) {
            wp_localize_script(
                'taics-ai-provider-select',
                'TAICS_MODELS',
                TAICS_Model_Manager::get_all_models()
            );
        }
    }

    /**
     * Localize dashboard data for JavaScript
     */
    private function localize_dashboard_data() {
        $current_user = wp_get_current_user();
        
        // Get global video data for the current user
        $videos = [];
        if (class_exists('TAICS_Video_Manager')) {
            $video_manager = TAICS_Video_Manager::get_instance();
            $videos = $video_manager->get_global_video_data($current_user->ID);
            if (!is_array($videos)) {
                $videos = [];
            }
        }
        
        $localized_data = array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('taics_ajax_nonce'),
            'plugin_url' => TAICS_PLUGIN_URL,
            'user' => array(
                'id' => $current_user->ID,
                'name' => $current_user->display_name,
                'email' => $current_user->user_email,
                'plan' => get_user_meta($current_user->ID, 'taics_user_plan', true) ?: 'free',
                'dark_mode' => get_user_meta($current_user->ID, 'taics_dark_mode', true) ?: 'false'
            ),
            'license' => array(
                'key' => get_option('taics_license_key', ''),
                'status' => get_option('taics_license_status', 'inactive'),
                'expires' => get_option('taics_license_expires', '')
            ),
            'categories' => $this->get_wordpress_categories(),
            'languages' => $this->get_supported_languages(),
            'ai_models' => $this->get_ai_models(),
            'videos' => $videos, // Add global video data to the localized data
            'strings' => array(
                'generate_success' => esc_html__('Content generated successfully!', 'technodrome-ai-content-assistant'),
                'generate_error' => esc_html__('Error generating content. Please try again.', 'technodrome-ai-content-assistant'),
                'profile_saved' => esc_html__('Profile saved successfully!', 'technodrome-ai-content-assistant'),
                'profile_loaded' => esc_html__('Profile loaded successfully!', 'technodrome-ai-content-assistant'),
                'processing' => esc_html__('Processing...', 'technodrome-ai-content-assistant'),
                'error_occurred' => esc_html__('An error occurred. Please try again.', 'technodrome-ai-content-assistant'),
                'upgrade_required' => esc_html__('This feature requires a higher plan.', 'technodrome-ai-content-assistant') // NOVO
            )
        );

        wp_localize_script('taics-dashboard-js', 'taicsData', $localized_data);

        // FIXED: Clean inline script without FontAwesome dependencies
        $additional_script = "
        // Ensure global objects exist
        window.taics_ajax = window.taicsData;
        window.taics_history = window.taicsData;
        window.taics_generate = window.taicsData;
        window.taics_profiles = window.taicsData;
        ";
        
        wp_add_inline_script('taics-dashboard-js', $additional_script);
    }

    /**
     * Get WordPress categories
     */
    private function get_wordpress_categories() {
        $categories = get_categories(array(
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'ASC'
        ));

        $category_list = array();
        foreach ($categories as $category) {
            $category_list[] = array(
                'id' => $category->term_id,
                'name' => $category->name,
                'slug' => $category->slug
            );
        }

        return $category_list;
    }

    /**
     * Get supported languages
     */
    private function get_supported_languages() {
        return array(
            'en' => esc_html__('English', 'technodrome-ai-content-assistant'),
            'es' => esc_html__('Spanish', 'technodrome-ai-content-assistant'),
            'fr' => esc_html__('French', 'technodrome-ai-content-assistant'),
            'de' => esc_html__('German', 'technodrome-ai-content-assistant'),
            'it' => esc_html__('Italian', 'technodrome-ai-content-assistant'),
            'pt' => esc_html__('Portuguese', 'technodrome-ai-content-assistant'),
            'ru' => esc_html__('Russian', 'technodrome-ai-content-assistant'),
            'ja' => esc_html__('Japanese', 'technodrome-ai-content-assistant'),
            'ko' => esc_html__('Korean', 'technodrome-ai-content-assistant'),
            'zh' => esc_html__('Chinese', 'technodrome-ai-content-assistant'),
            'ar' => esc_html__('Arabic', 'technodrome-ai-content-assistant'),
            'hi' => esc_html__('Hindi', 'technodrome-ai-content-assistant'),
            'nl' => esc_html__('Dutch', 'technodrome-ai-content-assistant'),
            'sv' => esc_html__('Swedish', 'technodrome-ai-content-assistant'),
            'da' => esc_html__('Danish', 'technodrome-ai-content-assistant'),
            'no' => esc_html__('Norwegian', 'technodrome-ai-content-assistant'),
            'fi' => esc_html__('Finnish', 'technodrome-ai-content-assistant'),
            'pl' => esc_html__('Polish', 'technodrome-ai-content-assistant'),
            'cs' => esc_html__('Czech', 'technodrome-ai-content-assistant'),
            'hu' => esc_html__('Hungarian', 'technodrome-ai-content-assistant'),
            'ro' => esc_html__('Romanian', 'technodrome-ai-content-assistant'),
            'bg' => esc_html__('Bulgarian', 'technodrome-ai-content-assistant'),
            'hr' => esc_html__('Croatian', 'technodrome-ai-content-assistant'),
            'sk' => esc_html__('Slovak', 'technodrome-ai-content-assistant'),
            'sl' => esc_html__('Slovenian', 'technodrome-ai-content-assistant'),
            'et' => esc_html__('Estonian', 'technodrome-ai-content-assistant'),
            'lv' => esc_html__('Latvian', 'technodrome-ai-content-assistant'),
            'lt' => esc_html__('Lithuanian', 'technodrome-ai-content-assistant'),
            'uk' => esc_html__('Ukrainian', 'technodrome-ai-content-assistant'),
            'tr' => esc_html__('Turkish', 'technodrome-ai-content-assistant'),
            'el' => esc_html__('Greek', 'technodrome-ai-content-assistant'),
            'he' => esc_html__('Hebrew', 'technodrome-ai-content-assistant'),
            'th' => esc_html__('Thai', 'technodrome-ai-content-assistant')
        );
    }

    /**
     * Get AI models — v4.2.0: Single source of truth (TAICS_Model_Manager).
     * Eliminisan hardcoded duplikat (~130 linija).
     * Format: ['provider' => ['name' => 'Display Name', 'models' => ['id' => 'Display']]]
     */
    private function get_ai_models() {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once TAICS_PLUGIN_DIR . 'includes/class-model-manager.php';
        }

        $all_models = TAICS_Model_Manager::get_all_models();
        $provider_names = class_exists('TAICS_AI_Providers')
            ? TAICS_AI_Providers::get_provider_names()
            : array();

        $result = array();
        foreach ($all_models as $provider_key => $models_list) {
            $models_assoc = array();
            foreach ($models_list as $m) {
                $models_assoc[$m['id']] = $m['name'];
            }
            $result[$provider_key] = array(
                'name' => isset($provider_names[$provider_key]) ? $provider_names[$provider_key] : ucfirst($provider_key),
                'models' => $models_assoc
            );
        }
        return $result;
    }

    /**
     * Plugin activation
     */
    public function activate(): void {
        // Check requirements
        if (!$this->check_requirements()) {
            deactivate_plugins(plugin_basename(__FILE__));
            wp_die(esc_html__('Plugin cannot be activated because the requirements are not met.', 'technodrome-ai-content-assistant'));
        }

        // Set default options
        $this->set_default_options();

        // Create upload directories
        $this->create_upload_directories();

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Set default options
     */
    private function set_default_options() {
        $defaults = array(
            'taics_version' => TAICS_VERSION,
            'taics_license_status' => 'inactive',
            'taics_license_key' => '',
            'taics_default_language' => 'en',
            'taics_default_ai_provider' => 'openai',
            'taics_max_content_length' => 5000,
            'taics_enable_debug' => false
        );

        foreach ($defaults as $option => $value) {
            if (get_option($option) === false) {
                add_option($option, $value);
            }
        }
    }

    /**
     * Create upload directories
     */
    private function create_upload_directories() {
        $upload_dir = wp_upload_dir();
        $taics_dir = $upload_dir['basedir'] . '/taics/';
        
        if (!file_exists($taics_dir)) {
            wp_mkdir_p($taics_dir);
            
            // Create .htaccess for security
            $htaccess_content = "Options -Indexes\n<FilesMatch \"\\.php$\">\nDeny from all\n</FilesMatch>\n";
            $wp_filesystem = $this->get_wp_filesystem();
            if ($wp_filesystem) {
                $wp_filesystem->put_contents($taics_dir . '.htaccess', $htaccess_content);
            }
        }
    }

    /**
     * Get WP_Filesystem instance
     */
    private function get_wp_filesystem() {
        global $wp_filesystem;
        
        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        
        if (!WP_Filesystem()) {
            return false;
        }
        
        return $wp_filesystem;
    }

    /**
     * WordPress version notice
     */
    public function wp_version_notice() {
        $message = sprintf(
            /* translators: 1: minimum WordPress version required, 2: current WordPress version */
            esc_html__('Technodrome AI Content Assistant requires WordPress %1$s or higher. You are running version %2$s.', 'technodrome-ai-content-assistant'),
            esc_html(TAICS_MIN_WP_VERSION),
            esc_html(get_bloginfo('version'))
        );
        printf('<div class="notice notice-error"><p>%s</p></div>', esc_html($message));
    }
    
    /**
     * PHP version notice
     */
    public function php_version_notice() {
        $message = sprintf(
            /* translators: 1: minimum PHP version required, 2: current PHP version */
            esc_html__('Technodrome AI Content Assistant requires PHP %1$s or higher. You are running version %2$s.', 'technodrome-ai-content-assistant'),
            esc_html(TAICS_MIN_PHP_VERSION),
            esc_html(PHP_VERSION)
        );
        printf('<div class="notice notice-error"><p>%s</p></div>', esc_html($message));
    }
}

/**
 * Keep a manual ZIP upload an update of the installed plugin (v6.0.1)
 *
 * When the plugin files sit at the root of the ZIP, WordPress names the plugin
 * folder after the ZIP file as it was saved on the server. If the upload is
 * saved under another name (e.g. "technodrome-ai-content-assistant-1.zip"),
 * WordPress installs a second plugin and offers "Activate" instead of
 * "Replace current with uploaded". When the uploaded package is this plugin,
 * its folder is given the name of the installed folder, so the upload always
 * replaces the installed copy.
 *
 * @param string|WP_Error $source        Folder WordPress will install from.
 * @param string          $remote_source Unpacked working folder.
 * @param WP_Upgrader     $upgrader      Upgrader instance.
 * @return string|WP_Error
 */
function taics_keep_plugin_folder($source, $remote_source, $upgrader) {
    global $wp_filesystem;

    if (is_wp_error($source) || !($upgrader instanceof Plugin_Upgrader) || !$wp_filesystem) {
        return $source;
    }

    $source_dir  = untrailingslashit($source);
    $working_dir = untrailingslashit($remote_source);

    // Not this plugin's package - leave it alone
    if (!$wp_filesystem->exists($source_dir . '/' . basename(TAICS_PLUGIN_FILE))) {
        return $source;
    }

    // Folder of the installed copy, e.g. "technodrome-ai-content-assistant"
    $folder = dirname(TAICS_PLUGIN_BASENAME);

    if ('.' === $folder || '' === $folder || basename($source_dir) === $folder) {
        return $source;
    }

    $target = $working_dir . '/' . $folder;

    if ($source_dir === $working_dir) {
        // Files at the ZIP root: put them inside a folder with the installed name
        $temp  = $working_dir . '-taics';
        $moved = $wp_filesystem->move($working_dir, $temp, true)
            && $wp_filesystem->mkdir($working_dir)
            && $wp_filesystem->move($temp, $target);
    } else {
        // One top-level folder with a different name: rename it
        $moved = $wp_filesystem->move($source_dir, $target, true);
    }

    if (!$moved) {
        return new WP_Error(
            'taics_folder_rename_failed',
            __('AI Content Assistant: the uploaded package could not be prepared as an update, so the upload was stopped instead of installing a second copy. Please upload it again.', 'technodrome-ai-content-assistant')
        );
    }

    return trailingslashit($target);
}

/**
 * Plugin deactivation
 */
function taics_deactivate() {
    // Clear scheduled events
    wp_clear_scheduled_hook('taics_daily_cleanup');
    wp_clear_scheduled_hook('taics_channel_monitor_check');

    // Flush rewrite rules
    flush_rewrite_rules();
}

/**
 * Plugin uninstall
 *
 * v6.0.2: removes everything the plugin stores (options, user settings,
 * scheduled jobs). Articles that were generated are normal posts and stay.
 */
function taics_uninstall() {
    $options = array(
        'taics_version', 'taics_license_status', 'taics_license_key', 'taics_license_expires',
        'taics_license_data', 'taics_default_language', 'taics_default_ai_provider',
        'taics_max_content_length', 'taics_enable_debug', 'taics_active_monitor',
    );
    global $wpdb;
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('taics_guard_') . '%'));
    foreach ($options as $option) {
        delete_option($option);
    }

    $meta_keys = array(
        'taics_user_plan', 'taics_dark_mode', 'taics_active_profile', 'taics_api_status', 'taics_auto_publish',
        'taics_cleanup_completed', 'taics_content_rules', 'taics_current_language', 'taics_current_photos',
        'taics_current_profile', 'taics_current_videos', 'taics_language_preference', 'taics_migrated_to_autosave',
        'taics_photos', 'taics_profile_edit_mode', 'taics_show_credits',
    );
    for ($i = 1; $i <= 6; $i++) {
        $meta_keys[] = 'taics_profile_' . $i;
        $meta_keys[] = 'taics_profile_' . $i . '_name';
    }
    foreach ($meta_keys as $meta_key) {
        delete_metadata('user', 0, $meta_key, '', true);
    }

    foreach (get_users(array('fields' => 'ID')) as $user_id) {
        delete_option('taics_profile_log_' . intval($user_id));
    }

    foreach (array('openai', 'anthropic', 'google', 'deepseek', 'cohere', 'groq', 'huggingface', 'together', 'mistral', 'glm', 'xai', 'minimax') as $provider) {
        delete_transient('taics_models_' . $provider);
    }

    wp_clear_scheduled_hook('taics_daily_cleanup');
    wp_clear_scheduled_hook('taics_channel_monitor_check');
    wp_unschedule_hook('taics_generate_scheduled_content');
    if (function_exists('as_unschedule_all_actions')) {
        as_unschedule_all_actions('taics_generate_scheduled_content');
    }

    // Remove upload directory using WP_Filesystem
    $upload_dir = wp_upload_dir();
    $taics_dir = $upload_dir['basedir'] . '/taics/';
    
    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    
    if (WP_Filesystem()) {
        global $wp_filesystem;
        if ($wp_filesystem->exists($taics_dir)) {
            $wp_filesystem->rmdir($taics_dir, true);
        }
    }
}

/**
 * Initialize plugin
 */
function taics_init() {
    return TAICS_Plugin::get_instance();
}

// Initialize the plugin
taics_init();
