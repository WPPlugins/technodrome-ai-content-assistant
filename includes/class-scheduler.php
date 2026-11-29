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
     * Schedule one article (v6.0.2).
     *
     * Uses Action Scheduler when another plugin (e.g. WooCommerce) provides it,
     * otherwise WordPress cron. Before 6.0.2 the plugin called
     * as_schedule_single_action() directly while shipping only an empty
     * placeholder of the library, so scheduling was a fatal error on most sites.
     *
     * @param int   $timestamp UTC timestamp
     * @param array $args      title, post_status_to_be, profile_id, user_id
     * @return true|WP_Error
     */
    public static function schedule($timestamp, array $args) {
        if (function_exists('as_schedule_single_action')) {
            $id = as_schedule_single_action($timestamp, 'taics_generate_scheduled_content', array($args));
            return $id ? true : new WP_Error('taics_schedule_failed', __('The article could not be scheduled.', 'technodrome-ai-content-assistant'));
        }

        $result = wp_schedule_single_event($timestamp, 'taics_generate_scheduled_content', array($args), true);
        return is_wp_error($result) ? $result : true;
    }

    /**
     * Pending scheduled articles of a user, from Action Scheduler and WP cron.
     *
     * @param int $user_id
     * @return array list of ['timestamp' => int, 'args' => array]
     */
    public static function get_pending_jobs($user_id) {
        $jobs = array();

        if (function_exists('as_get_scheduled_actions')) {
            foreach (as_get_scheduled_actions(array('hook' => 'taics_generate_scheduled_content', 'status' => 'pending', 'per_page' => -1)) as $action) {
                $args = $action->get_args();
                $schedule = $action->get_schedule();
                $date = ($schedule && method_exists($schedule, 'get_date')) ? $schedule->get_date() : null;
                if (isset($args[0]['user_id']) && (int) $args[0]['user_id'] === (int) $user_id && $date) {
                    $jobs[] = array('timestamp' => $date->getTimestamp(), 'args' => $args[0]);
                }
            }
        }

        foreach ((array) _get_cron_array() as $timestamp => $hooks) {
            if (empty($hooks['taics_generate_scheduled_content'])) {
                continue;
            }
            foreach ($hooks['taics_generate_scheduled_content'] as $event) {
                $args = $event['args'][0] ?? array();
                if (isset($args['user_id']) && (int) $args['user_id'] === (int) $user_id) {
                    $jobs[] = array('timestamp' => (int) $timestamp, 'args' => $args);
                }
            }
        }

        usort($jobs, function ($a, $b) { return $a['timestamp'] <=> $b['timestamp']; });

        return $jobs;
    }

    /**
     * Constructor to hook into WordPress
     */
    public function __construct() {
        add_action('taics_generate_scheduled_content', array($this, 'trigger_generation'), 10, 1);
    }

    /**
     * Internal logging helper - only logs when WP_DEBUG is enabled
     *
     * @param string $message Log message
     */
    private function log($message) {
        // Only log if WP_DEBUG is explicitly enabled
        // This prevents Plugin Check warnings while maintaining debug capability
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log('TAICS Scheduler: ' . $message);
        }
    }

    /**
     * Trigger for the Action Scheduler.
     * @param array $args The arguments passed from the scheduled action.
     */
    public function trigger_generation($args) {
        // Load profile to get category
        require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
        $profile_manager = new TAICS_Profile_Manager();
        $profile = $profile_manager->get_profile(intval($args['profile_id']), intval($args['user_id']));

        // Get category from profile, default to 1 (Uncategorized) if not set
        $category_id = isset($profile['category']) ? intval($profile['category']) : 1;

        // Create a placeholder post first
        $post_data = array(
            'post_title'    => sanitize_text_field($args['title']) . ' (Generating...)',
            'post_content'  => '<!-- AI content generation in progress... -->',
            'post_status'   => 'draft', // Start as draft
            'post_author'   => intval($args['user_id']),
            'post_category' => array($category_id),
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
            $this->log('Post ' . $post->ID . ' is not a scheduled post.');
            return;
        }

        $this->log('Starting generation for post ' . $post->ID);

        // Get the metadata we need
        $profile_id = get_post_meta($post->ID, '_taics_profile_id_to_use', true);
        $topic = get_post_meta($post->ID, '_taics_original_topic', true);
        $final_status = get_post_meta($post->ID, '_taics_final_status', true);

        $this->log('Profile ID: ' . $profile_id . ', Topic: ' . $topic . ', Final Status: ' . $final_status);

        if (empty($profile_id) || empty($topic)) {
            $this->log('Missing profile_id or topic. Cleaning up meta.');
            $this->cleanup_meta($post->ID);
            return;
        }

        try {
            $this->log('Loading profile...');

            // Load profile settings using the post author's ID
            require_once plugin_dir_path(__FILE__) . 'class-profile-manager.php';
            $profile_manager = new TAICS_Profile_Manager();
            $profile = $profile_manager->get_profile(intval($profile_id), $post->post_author);
            // v6.0.2: a profile without a name is valid (the name is optional and
            // empty by default). The old "!$profile['name']" check made every
            // scheduled article fail for profiles that were never named.
            if (empty($profile)) {
                throw new Exception('Could not load settings for the specified profile. It might be empty or missing.');
            }

            // v6.0.2: generate as the author (cron runs without a user), the same
            // way the channel monitor does, so content filters and capabilities
            // are those of the person who scheduled the article.
            wp_set_current_user((int) $post->post_author);

            $this->log('Profile loaded: ' . ($profile['name'] !== '' ? $profile['name'] : 'Profile ' . intval($profile_id)));

            // Prepare arguments for our content-only generator.
            // This structure MUST match what generate_content_only expects.
            $generation_args = $profile;
            $generation_args['topic'] = $topic;
            $generation_args['user_id'] = intval($post->post_author); // Add user_id for template processing

            // Ensure ai_provider and api_key are correctly set at the top level for generate_content_only
            if (isset($profile['ai_settings'])) {
                $generation_args['ai_provider'] = $profile['ai_settings']['ai_provider'] ?? 'demo';
                $generation_args['api_key'] = $profile['ai_settings']['api_key'] ?? '';
            } else {
                $generation_args['ai_provider'] = 'demo';
                $generation_args['api_key'] = '';
            }

            $this->log('AI Provider: ' . $generation_args['ai_provider']);
            $this->log('Starting content generation...');

            // Generate the content string
            require_once plugin_dir_path(__FILE__) . 'class-content-generator.php';
            $content = TAICS_Content_Generator::generate_content_only($generation_args);

            $this->log('Content generated. Length: ' . strlen($content) . ' characters');

            if (empty($content)) {
                throw new Exception('AI provider returned empty content.');
            }

            $this->log('Updating post...');

            // Prepare the post update array
            $updated_post = array(
                'ID'           => $post->ID,
                'post_title'   => sanitize_text_field($topic),
                'post_content' => wp_kses_post($content),
                'post_status'  => sanitize_key($final_status),
            );

            // We don't need to unhook/rehook anymore as we are not using a standard WP hook
            wp_update_post($updated_post);

            $this->log('Post updated successfully.');

            // Add the crucial meta field for statistics tracking
            update_post_meta($post->ID, '_taics_generated', '1');

            $this->cleanup_meta($post->ID);

            $this->log('Generation completed for post ' . $post->ID);

        } catch (Exception $e) {
            $this->log('ERROR: ' . $e->getMessage());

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

            $this->log('Error handled. Post marked as failed.');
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
