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
        add_action('taics_generate_scheduled_content', array($this, 'trigger_generation'), 10, 1);
    }

    /**
     * Trigger for the Action Scheduler.
     * @param array $args The arguments passed from the scheduled action.
     */
    public function trigger_generation($args) {
        // Create a placeholder post first
        $post_data = array(
            'post_title'    => sanitize_text_field($args['title']) . ' (Generating...)',
            'post_content'  => '<!-- AI content generation in progress... -->',
            'post_status'   => 'draft', // Start as draft
            'post_author'   => intval($args['user_id']),
            'post_category' => array(intval($args['category_id'])),
        );

        $post_id = wp_insert_post($post_data);

        if (is_wp_error($post_id)) {
            // Optional: Log error if post creation fails.
            return;
        }

        // Add the necessary meta data for the generation function
        update_post_meta($post_id, '_taics_is_scheduled', true);
        update_post_meta($post_id, '_taics_profile_id_to_use', intval($args['profile_id']));
        update_post_meta($post_id, '_taics_original_topic', sanitize_text_field($args['title']));
        update_post_meta($post_id, '_taics_final_status', sanitize_key($args['post_status_to_be']));

        // Call the main generation logic
        $this->run_scheduled_generation(get_post($post_id));
    }


    /**
     * The main function that generates content and publishes the post.
     *
     * @param WP_Post $post The post object.
     */
    public function run_scheduled_generation($post) {
        // Double check if this is our scheduled post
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
            // Load profile settings using the post author's ID
            require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
            $profile_manager = new TAICS_Profile_Manager();
            $profile = $profile_manager->get_profile(intval($profile_id), $post->post_author);
            if (empty($profile) || !$profile['name']) {
                throw new Exception('Could not load settings for the specified profile. It might be empty or missing.');
            }

            // Prepare arguments for our content-only generator.
            // This structure MUST match what generate_content_only expects.
            $generation_args = $profile;
            $generation_args['topic'] = $topic;

            // Ensure ai_provider and api_key are correctly set at the top level for generate_content_only
            if (isset($profile['ai_settings'])) {
                $generation_args['ai_provider'] = $profile['ai_settings']['ai_provider'] ?? 'demo';
                $generation_args['api_key'] = $profile['ai_settings']['api_key'] ?? '';
            } else {
                $generation_args['ai_provider'] = 'demo';
                $generation_args['api_key'] = '';
            }
            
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

            // We don't need to unhook/rehook anymore as we are not using a standard WP hook
            wp_update_post($updated_post);
            
            // Add the crucial meta field for statistics tracking
            update_post_meta($post->ID, '_taics_generated', '1');
            
            $this->cleanup_meta($post->ID);

        } catch (Exception $e) {
            // Handle generation failure
            $error_message = 'AI content generation failed with error: ' . $e->getMessage();
            $updated_post = array(
                'ID'           => $post->ID,
                'post_title'   => get_post_meta($post->ID, '_taics_original_topic', true) . ' (Generation Failed)',
                'post_content' => $error_message,
                'post_status'  => 'draft',
            );
            
            wp_update_post($updated_post);
            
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
