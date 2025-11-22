<?php
/**
 * TAICS Video Manager
 *
 * Manages global video storage for AI Content Assistant WordPress plugin
 * Handles video URLs, embed codes, and metadata for all templates
 *
 * @package TechnodromeAIContentAssistant
 * @since 3.3.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Video_Manager {

    /**
     * Plugin instance
     *
     * @var TAICS_Video_Manager
     */
    private static $instance = null;

    /**
     * Video slots configuration
     */
    private $video_slots = 2; // 2 video slots as requested

    /**
     * Get plugin instance
     *
     * @return TAICS_Video_Manager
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
        // Initialize video management
    }

    /**
     * Get video slots configuration
     *
     * @return array
     */
    public function get_video_slots() {
        return $this->video_slots;
    }

    /**
     * Save video data globally (not in profiles)
     *
     * @param int $user_id User ID
     * @param array $video_data Video data array
     * @return bool|WP_Error
     */
    public function save_global_video_data($user_id, $video_data) {
        if (empty($user_id) || !is_numeric($user_id)) {
            return new WP_Error('invalid_user', 'Invalid user ID');
        }

        // Sanitize video data
        $sanitized_data = array();
        for ($i = 1; $i <= $this->video_slots; $i++) {
            if (isset($video_data["video-url-$i"])) {
                $sanitized_data["video-url-$i"] = esc_url_raw($video_data["video-url-$i"]);
            }
            if (isset($video_data["video-title-$i"])) {
                $sanitized_data["video-title-$i"] = sanitize_text_field($video_data["video-title-$i"]);
            }
        }

        // Save as user meta (global storage, not profile-specific)
        $meta_key = 'taics_global_video_data';
        $existing_data = get_user_meta($user_id, $meta_key, true);

        if (empty($existing_data) || !is_array($existing_data)) {
            $existing_data = array();
        }

        // Merge with existing data
        $existing_data = array_merge($existing_data, $sanitized_data);

        // Save updated data
        $result = update_user_meta($user_id, $meta_key, $existing_data);

        if ($result === false) {
            return new WP_Error('save_failed', 'Failed to save video data');
        }

        return true;
    }

    /**
     * Get global video data for user
     *
     * @param int $user_id User ID
     * @return array
     */
    public function get_global_video_data($user_id) {
        if (empty($user_id) || !is_numeric($user_id)) {
            return array();
        }

        $meta_key = 'taics_global_video_data';
        $video_data = get_user_meta($user_id, $meta_key, true);

        if (empty($video_data) || !is_array($video_data)) {
            return array();
        }

        // Sanitize and return data
        $sanitized_data = array();
        for ($i = 1; $i <= $this->video_slots; $i++) {
            if (isset($video_data["video-url-$i"])) {
                $sanitized_data["video-url-$i"] = esc_url_raw($video_data["video-url-$i"]);
            }
            if (isset($video_data["video-title-$i"])) {
                $sanitized_data["video-title-$i"] = sanitize_text_field($video_data["video-title-$i"]);
            }
        }

        return $sanitized_data;
    }

    /**
     * Get video embed code from URL
     *
     * @param string $url Video URL
     * @return string
     */
    public static function convert_video_to_embed($url) {
        if (empty($url)) {
            return '';
        }

        $url = esc_url($url);

        // YouTube
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtube\.com\/embed\/|youtu\.be\/)([^&\n?#]+)/', $url, $match)) {
            $video_id = $match[1];
            return '<div class="taics-video-embed"><iframe width="100%" height="450" src="https://www.youtube.com/embed/' . $video_id . '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
        }

        // Vimeo
        if (preg_match('/vimeo\.com\/(\d+)/', $url, $match)) {
            $video_id = $match[1];
            return '<div class="taics-video-embed"><iframe src="https://player.vimeo.com/video/' . $video_id . '" width="100%" height="450" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>';
        }

        // TikTok
        if (preg_match('/tiktok\.com\/@[\w.-]+\/video\/(\d+)/i', $url, $match)) {
            // Enqueue TikTok embed script
            wp_enqueue_script('taics-tiktok-embed', 'https://www.tiktok.com/embed.js', array(), TAICS_VERSION, true);
            return '<div class="taics-video-embed"><blockquote class="tiktok-embed" cite="' . esc_url($url) . '" data-video-id="' . $match[1] . '"><section></section></blockquote></div>';
        }

        // Twitter/X
        if (preg_match('/twitter\.com\/.*\/status\/(\d+)/', $url, $match)) {
            // Enqueue Twitter embed script
            wp_enqueue_script('taics-twitter-embed', 'https://platform.twitter.com/widgets.js', array(), TAICS_VERSION, true);
            return '<div class="taics-video-embed"><blockquote class="twitter-tweet"><a href="' . esc_url($url) . '"></a></blockquote></div>';
        }

        // Instagram
        if (preg_match('/instagram\.com\/p\/([^\/]+)/', $url, $match)) {
            // Enqueue Instagram embed script
            wp_enqueue_script('taics-instagram-embed', '//www.instagram.com/embed.js', array(), TAICS_VERSION, true);
            return '<div class="taics-video-embed"><blockquote class="instagram-media" data-instgrm-permalink="' . esc_url($url) . '"><a href="' . esc_url($url) . '"></a></blockquote></div>';
        }

        // Generic iframe embed
        if (strpos($url, 'embed') !== false || strpos($url, 'player') !== false) {
            return '<div class="taics-video-embed"><iframe src="' . esc_url($url) . '" width="100%" height="450" frameborder="0" allowfullscreen></iframe></div>';
        }

        // Default link
        return '<div class="taics-video-link"><a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">🎥 Watch Video</a></div>';
    }

    /**
     * Get video HTML for template rendering
     *
     * @param string $video_url Video URL
     * @param string $video_title Optional video title
     * @return string
     */
    public function get_video_html($video_url, $video_title = '') {
        if (empty($video_url)) {
            return '';
        }

        $embed_html = self::convert_video_to_embed($video_url);

        if (empty($embed_html)) {
            return '';
        }

        if (!empty($video_title)) {
            $video_title = sanitize_text_field($video_title);
            return '<div class="taics-video-container">' . $embed_html . '<div class="taics-video-title">' . esc_html($video_title) . '</div></div>';
        }

        return $embed_html;
    }

    /**
     * Validate video URL
     *
     * @param string $url Video URL
     * @return bool
     */
    public function is_valid_video_url($url) {
        if (empty($url)) {
            return false;
        }

        $allowed_domains = array(
            'youtube.com',
            'youtu.be',
            'vimeo.com',
            'tiktok.com',
            'twitter.com',
            'x.com',
            'instagram.com'
        );

        $url_parsed = wp_parse_url($url);

        if (!isset($url_parsed['host'])) {
            return false;
        }

        $host = strtolower($url_parsed['host']);

        foreach ($allowed_domains as $domain) {
            if (strpos($host, $domain) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clear global video data for user
     *
     * @param int $user_id User ID
     * @return bool
     */
    public function clear_global_video_data($user_id) {
        if (empty($user_id) || !is_numeric($user_id)) {
            return false;
        }

        $meta_key = 'taics_global_video_data';
        return delete_user_meta($user_id, $meta_key);
    }

    /**
     * Get video metadata from URL
     *
     * @param string $url Video URL
     * @return array
     */
    public function get_video_metadata($url) {
        if (empty($url)) {
            return array();
        }

        $metadata = array();

        // Extract platform
        if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
            $metadata['platform'] = 'youtube';
            if (preg_match('/(?:youtube\.com\/watch\?v=|youtube\.com\/embed\/|youtu\.be\/)([^&\n?#]+)/', $url, $match)) {
                $metadata['video_id'] = $match[1];
            }
        } elseif (strpos($url, 'vimeo.com') !== false) {
            $metadata['platform'] = 'vimeo';
            if (preg_match('/vimeo\.com\/(\d+)/', $url, $match)) {
                $metadata['video_id'] = $match[1];
            }
        } elseif (strpos($url, 'tiktok.com') !== false) {
            $metadata['platform'] = 'tiktok';
            if (preg_match('/tiktok\.com\/@[\w.-]+\/video\/(\d+)/i', $url, $match)) {
                $metadata['video_id'] = $match[1];
            }
        } elseif (strpos($url, 'twitter.com') !== false || strpos($url, 'x.com') !== false) {
            $metadata['platform'] = 'twitter';
            if (preg_match('/(?:twitter\.com|x\.com)\/.*\/status\/(\d+)/', $url, $match)) {
                $metadata['video_id'] = $match[1];
            }
        } elseif (strpos($url, 'instagram.com') !== false) {
            $metadata['platform'] = 'instagram';
            if (preg_match('/instagram\.com\/p\/([^\/]+)/', $url, $match)) {
                $metadata['video_id'] = $match[1];
            }
        }

        return $metadata;
    }

    /**
     * Get available video platforms
     *
     * @return array
     */
    public function get_available_platforms() {
        return array(
            'youtube' => 'YouTube',
            'vimeo' => 'Vimeo',
            'tiktok' => 'TikTok',
            'twitter' => 'Twitter/X',
            'instagram' => 'Instagram'
        );
    }

    /**
     * Get video embed URL for platform
     *
     * @param string $platform Platform name
     * @param string $video_id Video ID
     * @return string
     */
    public function get_embed_url($platform, $video_id) {
        switch ($platform) {
            case 'youtube':
                return 'https://www.youtube.com/embed/' . $video_id;
            case 'vimeo':
                return 'https://player.vimeo.com/video/' . $video_id;
            case 'tiktok':
                // TikTok doesn't have a direct embed URL format like others
                return 'https://www.tiktok.com/@unknown/video/' . $video_id;
            case 'twitter':
            case 'x':
                // Twitter doesn't have a direct embed URL format like others
                return 'https://twitter.com/i/status/' . $video_id;
            case 'instagram':
                // Instagram doesn't have a direct embed URL format like others
                return 'https://www.instagram.com/p/' . $video_id;
            default:
                return '';
        }
    }
}