<?php
/**
 * Scheduler Class for AI Content Generation
 *
 * @package TAICS_Content_Assistant
 * @version 2.4.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Scheduler {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor to hook into WordPress
     */
    public function __construct() {
        add_action('future_to_publish', array($this, 'run_scheduled_generation'));
    }

    /**
     * The main function that intercepts the post publishing.
     *
     * @param WP_Post $post The post object being published.
     */
    public function run_scheduled_generation($post) {
        // Check if this is our scheduled post
        if (get_post_meta($post->ID, '_taics_is_scheduled', true) != true) {
            return;
        }

        // Get the metadata we need
        $profile_id = get_post_meta($post->ID, '_taics_profile_id_to_use', true);
        $topic = get_post_meta($post->ID, '_taics_original_topic', true);
        $final_status = get_post_meta($post->ID, '_taics_final_status', true);

        if (empty($profile_id) || empty($topic)) {
            $this->cleanup_meta($post->ID);
            return;
        }

        try {
            // Load profile settings
            require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
            $profile_manager = new TAICS_Profile_Manager();
            $profile = $profile_manager->get_profile(intval($profile_id));
            if (empty($profile)) {
                throw new Exception('Could not load settings for the specified profile.');
            }

            // Prepare arguments for our content-only generator
            $generation_args = $profile;
            $generation_args['topic'] = $topic;
            $generation_args['ai_provider'] = $profile['ai_settings']['ai_provider'] ?? 'demo';
            $generation_args['api_key'] = $profile['ai_settings']['api_key'] ?? '';
            
            // Generate the content string
            require_once plugin_dir_path(__FILE__) . 'class-content-generator.php';
            $content = TAICS_Content_Generator::generate_content_only($generation_args);
            
            if (empty($content)) {
                throw new Exception('AI provider returned empty content.');
            }

            // Prepare the post update array
            $updated_post = array(
                'ID'           => $post->ID,
                'post_title'   => sanitize_text_field($topic),
                'post_content' => wp_kses_post($content),
                'post_status'  => sanitize_key($final_status),
            );

            // Unhook to prevent infinite loops, then update the post
            remove_action('future_to_publish', array($this, 'run_scheduled_generation'));
            wp_update_post($updated_post);
            add_action('future_to_publish', array($this, 'run_scheduled_generation'));
            
            $this->cleanup_meta($post->ID);

        } catch (Exception $e) {
            // Handle generation failure
            $error_message = 'AI content generation failed with error: ' . $e->getMessage();
            $updated_post = array(
                'ID'           => $post->ID,
                'post_content' => $error_message,
                'post_status'  => 'draft',
            );
            
            remove_action('future_to_publish', array($this, 'run_scheduled_generation'));
            wp_update_post($updated_post);
            add_action('future_to_publish', array($this, 'run_scheduled_generation'));
            
            $this->cleanup_meta($post->ID);
        }
    }

    /**
     * Helper to clean up post meta.
     * @param int $post_id The ID of the post to clean.
     */
    private function cleanup_meta($post_id) {
        delete_post_meta($post_id, '_taics_is_scheduled');
        delete_post_meta($post_id, '_taics_profile_id_to_use');
        delete_post_meta($post_id, '_taics_original_topic');
        delete_post_meta($post_id, '_taics_final_status');
    }
}
