<?php
/**
 * Plugin Name: Technodrome AI Content Assistant
 * Plugin URI: https://technodrome.org/ai-content-assistant
 * Description: Advanced AI content generation plugin with multiple AI providers, profile system, layout templates, and content rules for WordPress.
 * Version: 4.1.2
 * Author: Technodrome Team
 * Author URI: https://technodrome.org
 * Text Domain: technodrome-ai-content-assistant
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.9
 * Requires PHP: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package TechnodromeAIContentAssistant
 * @since 1.0.0
 */

if (defined('TAICS_PLUGIN_LOADED')) {
    return; // Prevent double loading
}
define('TAICS_PLUGIN_LOADED', true);

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('TAICS_VERSION', '4.1.2');
define('TAICS_PLUGIN_FILE', __FILE__);
define('TAICS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TAICS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TAICS_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('TAICS_MIN_WP_VERSION', '6.0');
define('TAICS_MIN_PHP_VERSION', '8.0');

/**
 * Main plugin class
 */
class TechnodromeAIContentAssistant {

    /**
     * Plugin instance
     *
     * @var TechnodromeAIContentAssistant
     */
    private static $instance = null;

    /**
     * Get plugin instance
     *
     * @return TechnodromeAIContentAssistant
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

        // Load required files
        $this->load_dependencies();
        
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
        // Core classes
        require_once TAICS_PLUGIN_DIR . 'includes/class-content-generator.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-ai-providers.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-ai-image-generator.php'; // AI Image Generation (v3.3.0)
        require_once TAICS_PLUGIN_DIR . 'includes/class-profile-manager.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-template-manager.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-history-manager.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-language-handler.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-settings.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-ajax-handler.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-database.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-security.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-license-manager.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-photo-manager.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-video-manager.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-websources.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-scheduler.php';
        require_once TAICS_PLUGIN_DIR . 'includes/class-channel-monitor.php';

        // Load Action Scheduler library
        require_once TAICS_PLUGIN_DIR . 'includes/lib/action-scheduler/action-scheduler.php';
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
     * Get AI models
     * v4.2.0: Hardcoded model lists only - no API calls
     * Updated Feb 2026 with latest models
     */
    private function get_ai_models() {
        return array(
            'openai' => array(
                'name' => 'OpenAI',
                'models' => array(
                    'gpt-5.2' => 'GPT-5.2',
                    'gpt-5.2-pro' => 'GPT-5.2 Pro',
                    'gpt-5.2-mini' => 'GPT-5.2 Mini',
                    'gpt-5.1' => 'GPT-5.1',
                    'gpt-5.1-pro' => 'GPT-5.1 Pro',
                    'gpt-5.1-mini' => 'GPT-5.1 Mini',
                    'o3-pro' => 'O3 Pro',
                    'o3-mini' => 'O3 Mini',
                    'o1-pro' => 'O1 Pro',
                    'gpt-4o-mini' => 'GPT-4o Mini'
                )
            ),
            'anthropic' => array(
                'name' => 'Anthropic',
                'models' => array(
                    'claude-4-opus-20260210' => 'Claude 4 Opus (Feb 2026)',
                    'claude-4-sonnet-20260120' => 'Claude 4 Sonnet (Jan 2026)',
                    'claude-4-haiku-20260215' => 'Claude 4 Haiku (Feb 2026)',
                    'claude-3.7-sonnet' => 'Claude 3.7 Sonnet',
                    'claude-3.5-sonnet-latest' => 'Claude 3.5 Sonnet Latest',
                    'claude-3.5-haiku-latest' => 'Claude 3.5 Haiku Latest',
                    'claude-3-opus' => 'Claude 3 Opus',
                    'claude-3-sonnet' => 'Claude 3 Sonnet',
                    'claude-3-haiku' => 'Claude 3 Haiku'
                )
            ),
            'google' => array(
                'name' => 'Google',
                'models' => array(
                    'gemini-3-pro' => 'Gemini 3 Pro',
                    'gemini-3-flash' => 'Gemini 3 Flash',
                    'gemini-3-flash-lite' => 'Gemini 3 Flash-Lite',
                    'gemini-2.5-pro' => 'Gemini 2.5 Pro',
                    'gemini-2.5-flash' => 'Gemini 2.5 Flash',
                    'gemini-2.0-pro' => 'Gemini 2.0 Pro',
                    'gemini-2.0-flash' => 'Gemini 2.0 Flash',
                    'gemini-2.0-flash-lite' => 'Gemini 2.0 Flash-Lite',
                    'gemini-1.5-pro' => 'Gemini 1.5 Pro',
                    'gemini-1.5-flash' => 'Gemini 1.5 Flash'
                )
            ),
            'deepseek' => array(
                'name' => 'DeepSeek',
                'models' => array(
                    'deepseek-v3.2' => 'DeepSeek V3.2',
                    'deepseek-v3.1' => 'DeepSeek V3.1',
                    'deepseek-v3' => 'DeepSeek V3',
                    'deepseek-r1' => 'DeepSeek R1',
                    'deepseek-reasoner' => 'DeepSeek Reasoner',
                    'deepseek-chat' => 'DeepSeek Chat'
                )
            ),
            'cohere' => array(
                'name' => 'Cohere',
                'models' => array(
                    'command-r7-plus' => 'Command R7 Plus',
                    'command-r7' => 'Command R7',
                    'command-r-08-2025' => 'Command R 08-2025',
                    'command-r-plus-08-2025' => 'Command R+ 08-2025',
                    'command-r' => 'Command R',
                    'command-light' => 'Command Light',
                    'command-nightly' => 'Command Nightly'
                )
            ),
            'groq' => array(
                'name' => 'Groq',
                'models' => array(
                    'llama-4-maverick-17b-it' => 'Llama 4 Maverick 17B IT',
                    'llama-4-scout-17b-it' => 'Llama 4 Scout 17B IT',
                    'llama-3.3-70b-specdec' => 'Llama 3.3 70B SpecDec',
                    'llama-3.3-70b-versatile' => 'Llama 3.3 70B Versatile',
                    'llama-3.1-8b-instant' => 'Llama 3.1 8B Instant',
                    'llama3-70b-8192-tool-use' => 'Llama 3 70B Tool Use',
                    'llama3-8b-8192-tool-use' => 'Llama 3 8B Tool Use',
                    'gemma2-9b-it' => 'Gemma 2 9B IT',
                    'qwen-2.5-72b' => 'Qwen 2.5 72B',
                    'mixtral-8x7b-32768' => 'Mixtral 8x7B'
                )
            ),
            'together' => array(
                'name' => 'Together AI',
                'models' => array(
                    'meta-llama/Llama-4-Maverick-17B-Instruct' => 'Llama 4 Maverick 17B Instruct',
                    'meta-llama/Llama-4-Scout-17B-Instruct' => 'Llama 4 Scout 17B Instruct',
                    'meta-llama/Llama-3.3-70B-Instruct-Turbo' => 'Llama 3.3 70B Turbo',
                    'nvidia/Llama-3.1-Nemotron-70B-Instruct' => 'Llama 3.1 Nemotron 70B',
                    'deepseek-ai/DeepSeek-V3' => 'DeepSeek V3',
                    'Qwen/Qwen3-72B-Instruct' => 'Qwen 3 72B',
                    'Qwen/Qwen2.5-7B-Instruct' => 'Qwen 2.5 7B',
                    'mistralai/Mixtral-8x22B-Instruct-v0.1' => 'Mixtral 8x22B',
                    'mistralai/Mistral-7B-Instruct-v0.3' => 'Mistral 7B v0.3',
                    'databricks/dbrx-instruct' => 'DBRX Instruct'
                )
            ),
            'mistral' => array(
                'name' => 'Mistral AI',
                'models' => array(
                    'mistral-3-large' => 'Mistral 3 Large',
                    'mistral-3-medium' => 'Mistral 3 Medium',
                    'mistral-3-small' => 'Mistral 3 Small',
                    'mistral-large-latest' => 'Mistral Large Latest',
                    'mistral-large-2411' => 'Mistral Large 2411',
                    'codestral-v3' => 'Codestral V3',
                    'ministral-8b-latest' => 'Ministral 8B',
                    'ministral-3b-latest' => 'Ministral 3B',
                    'open-mistral-nemo' => 'Open Mistral Nemo',
                    'mistral-small-latest' => 'Mistral Small Latest'
                )
            ),
            'glm' => array(
                'name' => 'GLM (Zhipu AI)',
                'models' => array(
                    'glm-5-pro' => 'GLM-5 Pro',
                    'glm-5-flash' => 'GLM-5 Flash',
                    'glm-4.7-plus' => 'GLM-4.7 Plus',
                    'glm-4-plus' => 'GLM-4 Plus',
                    'glm-4-air' => 'GLM-4 Air',
                    'glm-4-airx' => 'GLM-4 AirX',
                    'glm-4-flash' => 'GLM-4 Flash',
                    'glm-4-flashx' => 'GLM-4 FlashX',
                    'glm-4-long' => 'GLM-4 Long',
                    'glm-z1-air' => 'GLM-Z1 Air'
                )
            )
        );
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

        // Create necessary database tables
        $this->create_database_tables();

        // Set default options
        $this->set_default_options();

        // Create upload directories
        $this->create_upload_directories();

        // Schedule events
        $this->schedule_events();

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Create database tables
     */
    private function create_database_tables() {
        if (class_exists('TAICS_Database')) {
            $database = TAICS_Database::get_instance();
            $database->create_tables();
        }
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
            $htaccess_content = "Options -Indexes\nDeny from all\n";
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
     * Schedule events
     */
    private function schedule_events() {
        if (!wp_next_scheduled('taics_daily_cleanup')) {
            wp_schedule_event(time(), 'daily', 'taics_daily_cleanup');
        }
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
 */
function taics_uninstall() {
    // Remove options
    $options = array(
        'taics_version',
        'taics_license_status',
        'taics_license_key',
        'taics_default_language',
        'taics_default_ai_provider',
        'taics_max_content_length',
        'taics_enable_debug'
    );

    foreach ($options as $option) {
        delete_option($option);
    }

    // Remove user meta using WordPress cache-safe method
    delete_metadata('user', 0, 'taics_profile_1', '', true);
    delete_metadata('user', 0, 'taics_profile_2', '', true);
    delete_metadata('user', 0, 'taics_profile_3', '', true);
    delete_metadata('user', 0, 'taics_profile_4', '', true);
    delete_metadata('user', 0, 'taics_profile_5', '', true);
    delete_metadata('user', 0, 'taics_profile_6', '', true);
    delete_metadata('user', 0, 'taics_user_plan', '', true);
    delete_metadata('user', 0, 'taics_dark_mode', '', true);

    // Remove custom posts
    $posts = get_posts(array(
        'post_type' => 'taics_history',
        'posts_per_page' => -1,
        'post_status' => 'any'
    ));

    foreach ($posts as $post) {
        wp_delete_post($post->ID, true);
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
    return TechnodromeAIContentAssistant::get_instance();
}

// Initialize the plugin
taics_init();