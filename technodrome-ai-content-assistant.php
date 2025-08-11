<?php
/**
 * Plugin Name: Technodrome AI Content Assistant
 * Plugin URI: https://technodrome.nasrpskom.com/wordpress-plugins-1/ai-content-assistant-wordpress-plugin
 * Description: Professional AI-powered content generation for WordPress with multiple AI providers, custom content rules, and 40+ language support. This plugin is not affiliated with OpenAI, Anthropic, Google, DeepSeek, or Cohere.
 * Version: 1.0.0
 * Author: Technodrome
 * Author URI: https://technodrome.nasrpskom.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: technodrome-ai-content-assistant
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.8
 * Requires PHP: 8.0
 * 
 * @package TAICS_Content_Assistant
 * @version 1.0.0
 * @author Technodrome
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TAICS_PLUGIN_FILE', __FILE__);
define('TAICS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('TAICS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TAICS_PLUGIN_VERSION', '1.0.0');
define('TAICS_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main AI Content Assistant Class
 */
class TAICS_Content_Assistant {
    
    /**
     * Single instance of the class
     */
    private static $instance = null;
    
    /**
     * Get single instance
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
        $this->init_hooks();
        $this->includes();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
        add_action('wp_ajax_taics_generate_content', array($this, 'ajax_generate_content'));
        add_action('wp_ajax_taics_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_taics_delete_post', array($this, 'ajax_delete_post'));
        
        // Plugin activation/deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Include required files
     */
    private function includes() {
        require_once TAICS_PLUGIN_PATH . 'includes/class-content-generator.php';
        require_once TAICS_PLUGIN_PATH . 'includes/class-ai-providers.php';
        require_once TAICS_PLUGIN_PATH . 'includes/class-language-handler.php';
        require_once TAICS_PLUGIN_PATH . 'includes/class-settings.php';
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Textdomain is automatically loaded by WordPress for .org plugins
        // No need for manual load_plugin_textdomain() since WP 4.6
    }
    
    /**
     * Add admin menu
     */
    public function admin_menu() {
        add_menu_page(
            __('Technodrome AI Content Assistant', 'technodrome-ai-content-assistant'),
            __('Technodrome AI Content Assistant', 'technodrome-ai-content-assistant'),
            'edit_posts',
            'technodrome-ai-content-assistant',
            array($this, 'admin_page'),
            'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>'),
            30
        );
    }
    
    /**
     * Admin page content
     */
    public function admin_page() {
        include TAICS_PLUGIN_PATH . 'admin/dashboard.php';
    }
    
    /**
     * Load admin scripts and styles
     */
    public function admin_scripts($hook) {
        if ('toplevel_page_technodrome-ai-content-assistant' !== $hook) {
            return;
        }
        
        wp_enqueue_script(
            'taics-admin-js',
            TAICS_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            TAICS_PLUGIN_VERSION,
            true
        );
        
        wp_enqueue_style(
            'taics-admin-css',
            TAICS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            TAICS_PLUGIN_VERSION
        );
        
        // Localize script
        wp_localize_script('taics-admin-js', 'taics_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('taics_nonce'),
            'strings' => array(
                'generating' => __('🤖 Generating...', 'technodrome-ai-content-assistant'),
                'success' => __('✅ Content generated successfully!', 'technodrome-ai-content-assistant'),
                'error' => __('❌ Generation failed. Please try again.', 'technodrome-ai-content-assistant'),
                'api_key_required' => __('⚠️ API key required for selected provider!', 'technodrome-ai-content-assistant'),
                'topic_required' => __('Please enter a topic!', 'technodrome-ai-content-assistant'),
                'settings_saved' => __('🎉 Settings saved successfully!', 'technodrome-ai-content-assistant'),
                'language_saved' => __('🌍 Language preference saved!', 'technodrome-ai-content-assistant'),
                'language_cleared' => __('🗑️ Language preference cleared!', 'technodrome-ai-content-assistant')
            )
        ));
    }
    
    /**
     * AJAX handler for content generation
     */
    public function ajax_generate_content() {
        check_ajax_referer('taics_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_die(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
        }
        
        $topic = sanitize_text_field(wp_unslash($_POST['topic'] ?? ''));
        $type = sanitize_text_field(wp_unslash($_POST['type'] ?? 'post'));
        $word_count = intval(wp_unslash($_POST['word_count'] ?? 500));
        $tone = sanitize_text_field(wp_unslash($_POST['tone'] ?? 'professional'));
        $category = intval(wp_unslash($_POST['category'] ?? 1));
        $provider = sanitize_text_field(wp_unslash($_POST['provider'] ?? 'demo'));
        $api_key = sanitize_text_field(wp_unslash($_POST['api_key'] ?? ''));
        $model = sanitize_text_field(wp_unslash($_POST['model'] ?? ''));
        $language = sanitize_text_field(wp_unslash($_POST['language'] ?? 'en-US'));
        $publish = filter_var(wp_unslash($_POST['publish'] ?? true), FILTER_VALIDATE_BOOLEAN);
        
        try {
            $generator = new TAICS_Content_Generator();
            $result = $generator->generate_content(array(
                'topic' => $topic,
                'type' => $type,
                'word_count' => $word_count,
                'tone' => $tone,
                'category' => $category,
                'provider' => $provider,
                'api_key' => $api_key,
                'model' => $model,
                'language' => $language,
                'publish' => $publish
            ));
            
            wp_send_json_success($result);
            
        } catch (Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
    
    /**
     * AJAX handler for saving settings
     */
    public function ajax_save_settings() {
        check_ajax_referer('taics_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
        }
        
        // Initialize settings array
        $clean_settings = array();
        
        // Get and sanitize POST data in one step
        $post_data = filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW);
        
        // Check if settings data exists and is array
        if (isset($post_data['settings']) && is_array($post_data['settings'])) {
            // Process each setting individually with proper sanitization
            foreach ($post_data['settings'] as $key => $value) {
                $sanitized_key = sanitize_key($key);
                
                // Apply specific sanitization based on setting type
                if (in_array($sanitized_key, array('api_key_openai', 'api_key_anthropic', 'api_key_google', 'api_key_deepseek', 'api_key_cohere'), true)) {
                    // API keys - allow alphanumeric, hyphens, underscores
                    $clean_settings[$sanitized_key] = preg_replace('/[^a-zA-Z0-9\-_]/', '', sanitize_text_field($value));
                } elseif (in_array($sanitized_key, array('default_word_count'), true)) {
                    // Numeric values
                    $clean_settings[$sanitized_key] = intval($value);
                } elseif (in_array($sanitized_key, array('auto_publish'), true)) {
                    // Boolean values
                    $clean_settings[$sanitized_key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                } else {
                    // Text values
                    $clean_settings[$sanitized_key] = sanitize_text_field($value);
                }
            }
        }
        
        update_option('taics_settings', $clean_settings);
        
        wp_send_json_success(esc_html__('Settings saved successfully', 'technodrome-ai-content-assistant'));
    }
    
    /**
     * AJAX handler for deleting posts
     */
    public function ajax_delete_post() {
        check_ajax_referer('taics_nonce', 'nonce');
        
        if (!current_user_can('delete_posts')) {
            wp_die(esc_html__('Insufficient permissions', 'technodrome-ai-content-assistant'));
        }
        
        $post_id = intval(wp_unslash($_POST['post_id'] ?? 0));
        
        if (!$post_id) {
            wp_send_json_error(esc_html__('Invalid post ID', 'technodrome-ai-content-assistant'));
            return;
        }
        
        // Check if post exists and user owns it
        $post = get_post($post_id);
        if (!$post) {
            wp_send_json_error(esc_html__('Post not found', 'technodrome-ai-content-assistant'));
            return;
        }
        
        $current_user = wp_get_current_user();
        if ($post->post_author != $current_user->ID && !current_user_can('delete_others_posts')) {
            wp_send_json_error(esc_html__('You can only delete your own posts', 'technodrome-ai-content-assistant'));
            return;
        }
        
        // Move to trash
        $result = wp_trash_post($post_id);
        
        if ($result) {
            wp_send_json_success(esc_html__('Post moved to trash successfully', 'technodrome-ai-content-assistant'));
        } else {
            wp_send_json_error(esc_html__('Failed to move post to trash', 'technodrome-ai-content-assistant'));
        }
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options
        $default_settings = array(
            'default_provider' => 'demo',
            'default_language' => 'en-US',
            'default_word_count' => 500,
            'default_tone' => 'professional'
        );
        
        add_option('taics_settings', $default_settings);
        
        // Create custom table if needed
        $this->create_tables();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
    }
    
    /**
     * Create custom tables
     */
    private function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'taics_content_history';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) UNSIGNED NOT NULL,
            user_id bigint(20) UNSIGNED NOT NULL,
            topic varchar(255) NOT NULL,
            content_type varchar(50) NOT NULL,
            word_count int(11) NOT NULL,
            tone varchar(50) NOT NULL,
            language varchar(10) NOT NULL,
            provider varchar(50) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}

// Initialize the plugin
function taics_content_assistant_init() {
    return TAICS_Content_Assistant::get_instance();
}

// Start the plugin
taics_content_assistant_init();