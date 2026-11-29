<?php
/**
 * Channel Monitor - Automatic content generation from video channels
 *
 * Monitors a YouTube/Vimeo/TikTok channel and generates articles automatically
 * when new videos are published. Runs via WP-Cron in the background.
 *
 * @package TAICS_Content_Assistant
 * @version 4.1.0
 */

defined('ABSPATH') || exit;

class TAICS_Channel_Monitor {

    const OPTION_KEY      = 'taics_active_monitor';
    const CRON_HOOK       = 'taics_channel_monitor_check';
    const META_GENERATED  = '_taics_monitor_generated';
    const META_VIDEO_ID   = '_taics_monitor_video_id';
    const META_CHANNEL    = '_taics_monitor_channel';

    /**
     * Get current monitor configuration from options table.
     */
    public static function get_monitor(): ?array {
        $monitor = get_option(self::OPTION_KEY, null);
        return is_array($monitor) ? $monitor : null;
    }

    /**
     * Check if monitor is currently active.
     */
    public static function is_active(): bool {
        $monitor = self::get_monitor();
        return !empty($monitor) && !empty($monitor['active']);
    }

    /**
     * Activate channel monitoring for the currently active profile.
     *
     * Stores config in wp_options and schedules the recurring cron event.
     * Also fetches the current latest video as a baseline so we only react
     * to videos published AFTER activation.
     *
     * @param int    $profile_id  Profile number (1-6)
     * @param int    $user_id     WordPress user ID
     * @param string $channel_url Channel URL (YouTube / Vimeo / TikTok)
     * @param string $frequency   WP-Cron interval key
     * @param int    $max_posts   Max articles per day (0 = unlimited)
     * @param bool   $publish     true = publish immediately, false = draft
     * @return array{success: bool, message: string, baseline_title?: string}
     */
    public static function activate(
        int $profile_id,
        int $user_id,
        string $channel_url,
        string $frequency,
        int $max_posts,
        bool $publish
    ): array {

        if ( strlen( $channel_url ) < 10 ) {
            return [ 'success' => false, 'message' => 'Invalid channel URL.' ];
        }

        $allowed = [ 'taics_30min', 'taics_1hour', 'taics_12hours', 'daily' ];
        if ( ! in_array( $frequency, $allowed, true ) ) {
            $frequency = 'taics_1hour';
        }

        // Fetch current latest video as BASELINE (we want only future-new videos)
        $baseline_video = self::fetch_latest_video( $channel_url );
        $baseline_id    = $baseline_video ? ( $baseline_video['video_id'] ?? '' ) : '';
        $baseline_title = $baseline_video ? ( $baseline_video['title'] ?? 'No recent video found' ) : 'No recent video found';

        $monitor = [
            'active'             => true,
            'profile_id'         => $profile_id,
            'user_id'            => $user_id,
            'channel_url'        => esc_url_raw( $channel_url ),
            'frequency'          => $frequency,
            'max_posts'          => $max_posts,
            'publish'            => $publish,
            'last_video_id'      => $baseline_id,
            'last_video_title'   => $baseline_title,
            'last_check'         => current_time( 'mysql' ),
            'last_article_at'    => '',
            'activated_at'       => current_time( 'mysql' ),
            'articles_total'     => 0,
        ];

        update_option( self::OPTION_KEY, $monitor, false );

        // Remove any existing cron and reschedule with selected frequency
        wp_clear_scheduled_hook( self::CRON_HOOK );
        wp_schedule_event( time() + 60, $frequency, self::CRON_HOOK );

        return [
            'success'        => true,
            'message'        => 'Channel monitoring activated.',
            'baseline_title' => $baseline_title,
        ];
    }

    /**
     * Deactivate monitoring — remove cron and clear stored config.
     */
    public static function deactivate(): void {
        wp_clear_scheduled_hook( self::CRON_HOOK );
        delete_option( self::OPTION_KEY );
    }

    /**
     * Main cron callback — called by WP-Cron on each scheduled interval.
     *
     * Flow:
     * 1. Load stored monitor config
     * 2. Fetch latest video from the channel
     * 3. Compare video_id with last_video_id
     * 4. If new → check daily limit → generate article → update state
     */
    public static function check(): void {
        $monitor = self::get_monitor();

        if ( empty( $monitor ) || empty( $monitor['active'] ) ) {
            return;
        }

        // Update last_check timestamp immediately
        $monitor['last_check'] = current_time( 'mysql' );
        update_option( self::OPTION_KEY, $monitor, false );

        // Check daily post limit
        if ( $monitor['max_posts'] > 0 ) {
            $today_count = self::get_today_post_count( $monitor['user_id'], $monitor['profile_id'] );
            if ( $today_count >= $monitor['max_posts'] ) {
                return; // Daily limit reached
            }
        }

        // Fetch latest video
        $latest_video = self::fetch_latest_video( $monitor['channel_url'] );
        if ( empty( $latest_video ) || empty( $latest_video['video_id'] ) ) {
            return; // Could not reach channel
        }

        $new_id = $latest_video['video_id'];

        // No new video since last check
        if ( $new_id === $monitor['last_video_id'] ) {
            return;
        }

        // Safety: skip if we already have an article for this video (duplicate guard)
        if ( self::article_exists_for_video( $new_id ) ) {
            $monitor['last_video_id']    = $new_id;
            $monitor['last_video_title'] = $latest_video['title'] ?? '';
            update_option( self::OPTION_KEY, $monitor, false );
            return;
        }

        // Generate article
        $success = self::generate_article( $monitor, $latest_video );

        if ( $success ) {
            $monitor['last_video_id']    = $new_id;
            $monitor['last_video_title'] = $latest_video['title'] ?? '';
            $monitor['last_article_at']  = current_time( 'mysql' );
            $monitor['articles_total']   = ( $monitor['articles_total'] ?? 0 ) + 1;
            update_option( self::OPTION_KEY, $monitor, false );
        }
    }

    /**
     * Fetch only the single most-recent video from a channel.
     * Uses the existing VideoManager (YouTube RSS / Vimeo oEmbed / TikTok scraping).
     */
    private static function fetch_latest_video( string $channel_url ): ?array {
        if ( ! class_exists( 'TAICS_Video_Manager' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'class-video-manager.php';
        }

        $video_manager = TAICS_Video_Manager::get_instance();
        $videos        = $video_manager->get_channel_videos( $channel_url, 1 );

        return ( ! empty( $videos ) && is_array( $videos ) ) ? $videos[0] : null;
    }

    /**
     * Count articles generated by the monitor today for a specific user + profile.
     */
    private static function get_today_post_count( int $user_id, int $profile_id ): int {
        $query = new WP_Query( [
            'post_type'      => 'post',
            'post_status'    => [ 'publish', 'draft', 'pending' ],
            'author'         => $user_id,
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'date_query'     => [ [
                'after'     => current_time( 'Y-m-d' ) . ' 00:00:00',
                'inclusive' => true,
            ] ],
            'meta_query'     => [ [
                'key'   => self::META_GENERATED,
                'value' => (string) $profile_id,
            ] ],
        ] );

        return (int) $query->found_posts;
    }

    /**
     * Check if we already generated an article for this specific video ID.
     */
    private static function article_exists_for_video( string $video_id ): bool {
        $query = new WP_Query( [
            'post_type'      => 'post',
            'post_status'    => [ 'publish', 'draft', 'pending', 'trash' ],
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [ [
                'key'   => self::META_VIDEO_ID,
                'value' => sanitize_text_field( $video_id ),
            ] ],
        ] );

        return $query->found_posts > 0;
    }

    /**
     * Generate an article from video data using the stored profile settings.
     * Follows the same pattern as TAICS_Scheduler::run_scheduled_generation().
     */
    private static function generate_article( array $monitor, array $video ): bool {
        if ( ! class_exists( 'TAICS_Profile_Manager' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'class-profile-manager.php';
        }
        if ( ! class_exists( 'TAICS_Content_Generator' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'class-content-generator.php';
        }

        // Load the profile settings for this user
        $profile_manager = new TAICS_Profile_Manager();
        $profile         = $profile_manager->get_profile( $monitor['profile_id'], $monitor['user_id'] );

        if ( empty( $profile ) ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( 'TAICS Channel Monitor: Could not load profile ' . $monitor['profile_id'] );
            return false;
        }

        $video_title = $video['title'] ?? $video['video_title'] ?? 'New Video';
        $video_url   = $video['url']   ?? $video['video_url']   ?? '';

        // Build generation args — same structure as the scheduler
        $generation_args                    = $profile;
        $generation_args['topic']           = $video_title;
        $generation_args['user_id']         = $monitor['user_id'];
        $generation_args['generation_mode'] = 'ai_with_video_url_context';
        $generation_args['video_url']       = $video_url;
        $generation_args['publish']         = $monitor['publish'];

        // v4.1.5: Pass video_context_metadata so AI gets video title, platform, author info
        $generation_args['video_context_metadata'] = array(
            'video_url'      => $video_url,
            'video_platform' => $video['video_platform'] ?? 'unknown',
            'video_id'       => $video['video_id'] ?? '',
            'video_title'    => $video_title,
            'video_author'   => $video['video_author'] ?? 'Unknown',
        );

        // v4.1.5: Pass video description if available (from YouTube RSS)
        if ( ! empty( $video['description'] ) ) {
            $generation_args['video_description'] = sanitize_textarea_field( $video['description'] );
        }

        // Ensure AI provider/key are at top level (same as scheduler pattern)
        if ( isset( $profile['ai_settings'] ) ) {
            $generation_args['ai_provider'] = $profile['ai_settings']['ai_provider'] ?? 'demo';
            $generation_args['api_key']     = $profile['ai_settings']['api_key']     ?? '';
            $generation_args['ai_model']    = $profile['ai_settings']['ai_model']    ?? '';
        } else {
            $generation_args['ai_provider'] = 'demo';
            $generation_args['api_key']     = '';
            $generation_args['ai_model']    = '';
        }

        // Set current user so post gets correct author
        wp_set_current_user( $monitor['user_id'] );

        try {
            $content = TAICS_Content_Generator::generate_content_only( $generation_args );

            if ( empty( $content ) ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( 'TAICS Channel Monitor: AI returned empty content for video: ' . $video_title );
                return false;
            }

            $post_status = $monitor['publish'] ? 'publish' : 'draft';
            $category    = isset( $profile['category'] ) ? intval( $profile['category'] ) : 1;

            $post_id = wp_insert_post( [
                'post_title'    => sanitize_text_field( $video_title ),
                'post_content'  => wp_kses_post( $content ),
                'post_status'   => $post_status,
                'post_author'   => $monitor['user_id'],
                'post_category' => [ $category ],
            ], true );

            if ( is_wp_error( $post_id ) ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( 'TAICS Channel Monitor: wp_insert_post failed: ' . $post_id->get_error_message() );
                return false;
            }

            // Tag the post for monitoring statistics + duplicate prevention
            update_post_meta( $post_id, self::META_GENERATED, (string) $monitor['profile_id'] );
            update_post_meta( $post_id, self::META_VIDEO_ID,   sanitize_text_field( $video['video_id'] ?? '' ) );
            update_post_meta( $post_id, self::META_CHANNEL,    esc_url_raw( $monitor['channel_url'] ) );
            update_post_meta( $post_id, '_taics_generated',    '1' );
            update_post_meta( $post_id, '_taics_provider',     sanitize_text_field( $generation_args['ai_provider'] ) );

            return true;

        } catch ( Exception $e ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( 'TAICS Channel Monitor: Exception during generation: ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Return monitor status data for the frontend status panel.
     */
    public static function get_status(): array {
        $monitor = self::get_monitor();

        if ( empty( $monitor ) ) {
            return [ 'active' => false ];
        }

        $last_check_ts = $monitor['last_check'] ? strtotime( $monitor['last_check'] ) : 0;
        $minutes_ago   = $last_check_ts ? (int) round( ( time() - $last_check_ts ) / 60 ) : null;

        // Human-readable "X min ago" / "X hours ago"
        $last_check_label = '';
        if ( $minutes_ago !== null ) {
            if ( $minutes_ago < 1 ) {
                $last_check_label = 'just now';
            } elseif ( $minutes_ago < 60 ) {
                $last_check_label = $minutes_ago . ' min ago';
            } else {
                $last_check_label = round( $minutes_ago / 60 ) . 'h ago';
            }
        }

        return [
            'active'           => ! empty( $monitor['active'] ),
            'profile_id'       => $monitor['profile_id'] ?? null,
            'channel_url'      => $monitor['channel_url'] ?? '',
            'frequency'        => $monitor['frequency'] ?? 'taics_1hour',
            'max_posts'        => $monitor['max_posts'] ?? 0,
            'last_check'       => $monitor['last_check'] ?? '',
            'last_check_label' => $last_check_label,
            'last_video_title' => $monitor['last_video_title'] ?? '',
            'last_article_at'  => $monitor['last_article_at'] ?? '',
            'articles_total'   => $monitor['articles_total'] ?? 0,
            'activated_at'     => $monitor['activated_at'] ?? '',
        ];
    }
}
