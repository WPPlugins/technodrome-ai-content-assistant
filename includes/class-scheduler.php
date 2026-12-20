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

    private static function job_id($timestamp, $args) {
        return hash('sha256', wp_json_encode(['schedule', (int) $timestamp, (int) $args['user_id'],
            (int) $args['profile_id'], TAICS_Generation_Guard::topic($args['title'])]));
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
        $guard = new TAICS_Generation_Guard();
        try {
            $args['job_id'] = self::job_id($timestamp, $args);
            $guard->claim(['schedule', $args['job_id']]);
            foreach (self::get_pending_jobs($args['user_id']) as $job) {
                if (self::job_id($job['timestamp'], $job['args']) === $args['job_id']) {
                    return new WP_Error('taics_duplicate', 'This article is already scheduled for that time.');
                }
            }
            if (function_exists('as_schedule_single_action')) {
                $result = as_schedule_single_action($timestamp, 'taics_generate_scheduled_content', [$args]);
            } else {
                $result = wp_schedule_single_event($timestamp, 'taics_generate_scheduled_content', [$args], true);
            }
            if (is_wp_error($result)) {
                return $result;
            }
            return $result ? true : new WP_Error('taics_schedule_failed', 'The article could not be scheduled.');
        } catch (Exception $e) {
            return new WP_Error('taics_schedule_failed', $e->getMessage());
        } finally {
            $guard->release();
        }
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
        try {
            $result = TAICS_Content_Generator::run_as_owner($args['user_id'], [
                'topic' => $args['title'],
                'active_profile_id' => $args['profile_id'],
                'status' => $args['post_status_to_be'] ?? 'draft',
                'publish' => ($args['post_status_to_be'] ?? '') === 'publish',
                '_job_key' => $args['job_id'] ?? self::job_id(0, $args),
            ]);
            update_post_meta($result['post_id'], '_taics_is_scheduled', '1');
            return $result;
        } catch (Throwable $e) {
            $this->log($e->getMessage());
            do_action('taics_scheduled_generation_failed', $args, $e);
            if (doing_action('taics_generate_scheduled_content') && function_exists('as_get_current_action_id') && as_get_current_action_id()) {
                throw $e;
            }
            return new WP_Error('taics_generation_failed', $e->getMessage());
        }
    }
}
