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
    private $video_slots = 3; // 3 video slots as requested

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

        // BiliBili
        if (preg_match('/bilibili\.com\/video\/(BV[0-9A-Za-z]{9,12})/', $url, $match)) {
            $bvid = $match[1];
            return '<div class="taics-video-embed"><iframe src="https://player.bilibili.com/player.html?bvid=' . $bvid . '" width="100%" height="450" frameborder="0" allowfullscreen></iframe></div>';
        }

        // Dailymotion
        if (preg_match('/dailymotion\.com\/video\/([a-zA-Z0-9]+)/', $url, $match)) {
            $video_id = $match[1];
            return '<div class="taics-video-embed"><iframe src="https://www.dailymotion.com/embed/video/' . $video_id . '" width="100%" height="450" frameborder="0" allowfullscreen></iframe></div>';
        }

        // Rumble
        if (preg_match('/rumble\.com\/([a-zA-Z0-9\-\.]+)/', $url, $match)) {
            $video_slug = $match[1];
            return '<div class="taics-video-embed"><iframe src="https://rumble.com/embed/' . $video_slug . '" width="100%" height="450" frameborder="0" allowfullscreen></iframe></div>';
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
            'instagram.com',
            'bilibili.com',
            'dailymotion.com',
            'rumble.com'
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
        } elseif (strpos($url, 'bilibili.com') !== false) {
            $metadata['platform'] = 'bilibili';
            if (preg_match('/bilibili\.com\/video\/(BV[0-9A-Za-z]{9,12})/', $url, $match)) {
                $metadata['video_id'] = $match[1];
            }
        } elseif (strpos($url, 'dailymotion.com') !== false) {
            $metadata['platform'] = 'dailymotion';
            if (preg_match('/dailymotion\.com\/video\/([a-zA-Z0-9]+)/', $url, $match)) {
                $metadata['video_id'] = $match[1];
            }
        } elseif (strpos($url, 'rumble.com') !== false) {
            $metadata['platform'] = 'rumble';
            if (preg_match('/rumble\.com\/([a-zA-Z0-9\-\.]+)/', $url, $match)) {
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
            'instagram' => 'Instagram',
            'bilibili' => 'BiliBili',
            'dailymotion' => 'Dailymotion',
            'rumble' => 'Rumble'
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
                return 'https://www.instagram.com/p/' . $video_id;
            case 'bilibili':
                return 'https://player.bilibili.com/player.html?bvid=' . $video_id;
            case 'dailymotion':
                return 'https://www.dailymotion.com/embed/video/' . $video_id;
            case 'rumble':
                return 'https://rumble.com/embed/' . $video_id;
            default:
                return '';
        }
    }

    /**
     * Get oEmbed metadata from video URL
     *
     * @param string $url Video URL
     * @return array|false
     */
    public function get_oembed_metadata($url) {
        if (empty($url)) {
            return false;
        }

        $url = esc_url($url);
        $oembed_url = '';

        // Determine oEmbed endpoint based on platform
        if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
            $oembed_url = 'https://www.youtube.com/oembed?url=' . urlencode($url) . '&format=json';
        } elseif (strpos($url, 'vimeo.com') !== false) {
            $oembed_url = 'https://vimeo.com/api/oembed.json?url=' . urlencode($url);
        } elseif (strpos($url, 'tiktok.com') !== false) {
            $oembed_url = 'https://www.tiktok.com/oembed?url=' . urlencode($url);
        } else {
            // Fallback to noembed.com for other platforms
            $oembed_url = 'https://noembed.com/embed?url=' . urlencode($url);
        }

        // Fetch oEmbed data
        $response = wp_remote_get($oembed_url, array('timeout' => 10));

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (empty($data)) {
            return false;
        }

        // Extract relevant metadata
        $metadata = array(
            'title' => $data['title'] ?? '',
            'author_name' => $data['author_name'] ?? '',
            'author_url' => $data['author_url'] ?? '',
            'thumbnail_url' => $data['thumbnail_url'] ?? '',
            'type' => $data['type'] ?? 'video',
            'html' => $data['html'] ?? ''
        );

        return $metadata;
    }

    /**
     * Get complete video context metadata
     * Combines platform metadata with oEmbed data
     *
     * @param string $url Video URL
     * @return array
     */
    public function get_video_context_metadata($url) {
        if (empty($url)) {
            return array();
        }

        // Get platform metadata
        $platform_metadata = $this->get_video_metadata($url);

        if (empty($platform_metadata)) {
            return array();
        }

        // Get oEmbed metadata
        $oembed_metadata = $this->get_oembed_metadata($url);

        // Combine all metadata
        $context_metadata = array(
            'video_url' => $url,
            'video_platform' => $platform_metadata['platform'] ?? 'unknown',
            'video_id' => $platform_metadata['video_id'] ?? '',
            'video_title' => $oembed_metadata['title'] ?? $url, // Fallback to URL if no title
            'video_author' => $oembed_metadata['author_name'] ?? 'Unknown',
            'video_author_url' => $oembed_metadata['author_url'] ?? '',
            'thumbnail_url' => $oembed_metadata['thumbnail_url'] ?? '',
            'oembed_html' => $oembed_metadata['html'] ?? ''
        );

        return $context_metadata;
    }

    /**
     * Check if URL is a video channel URL (not a single video)
     *
     * @param string $url URL to check
     * @return bool
     */
    public function is_channel_url($url) {
        if (empty($url)) {
            return false;
        }

        // YouTube channel patterns
        $youtube_channel_patterns = array(
            '/youtube\.com\/@([a-zA-Z0-9_-]+)/',  // Custom URL @username
            '/youtube\.com\/channel\/([A-Za-z0-9_-]+)/',  // Legacy channel ID
            '/youtube\.com\/c\/([a-zA-Z0-9_-]+)/',  // Custom URL /c/
            '/youtube\.com\/user\/([a-zA-Z0-9_-]+)/',  // Legacy username
            '/youtube\.com\/playlist\?list=([a-zA-Z0-9_-]+)/'  // Playlist (can represent channel uploads)
        );

        // Vimeo channel/user patterns
        $vimeo_channel_patterns = array(
            '/vimeo\.com\/([a-zA-Z0-9_-]+)/',  // User or channel page
            '/vimeo\.com\/channels\/([a-zA-Z0-9_-]+)/'  // Channel page
        );

        // TikTok profile patterns
        $tiktok_patterns = array(
            '/tiktok\.com\/@([a-zA-Z0-9_.]+)[\/]?$/',  // Profile page
        );

        // Check YouTube
        foreach ($youtube_channel_patterns as $pattern) {
            if (preg_match($pattern, $url, $match)) {
                // Exclude single video URLs (they have /watch?v=)
                if (strpos($url, '/watch?v=') === false && strpos($url, 'youtu.be/') === false) {
                    return true;
                }
            }
        }

        // Check Vimeo - exclude single video URLs
        if (preg_match('/vimeo\.com\/(\d+)/', $url, $match)) {
            // If it's a numeric ID, check if it's likely a video (single video) or user page
            // Vimeo video URLs typically have just numbers, while user pages might have paths
            if (preg_match('/vimeo\.com\/(\d+)\/?$/', $url)) {
                // Single number at end - could be video or user, check if there's a video ID
                // This is a fallback - we'll try to fetch metadata to determine
                return true; // Assume channel/user for now
            }
        }

        // Check TikTok profile
        foreach ($tiktok_patterns as $pattern) {
            if (preg_match($pattern, $url, $match)) {
                // Exclude video URLs
                if (strpos($url, '/video/') === false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get channel metadata from channel URL
     *
     * @param string $url Channel URL
     * @return array
     */
    public function get_channel_metadata($url) {
        if (empty($url)) {
            return array();
        }

        $channel_metadata = array(
            'channel_url' => $url,
            'channel_type' => 'unknown',
            'channel_id' => '',
            'channel_name' => '',
            'channel_description' => '',
            'subscriber_count' => '',
            'video_count' => '',
            'thumbnail_url' => '',
            'profile_url' => ''
        );

        // Determine platform and extract channel info
        if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
            $channel_metadata['channel_type'] = 'youtube';
            
            // Extract channel identifier
            if (preg_match('/youtube\.com\/@([a-zA-Z0-9_-]+)/', $url, $match)) {
                $channel_metadata['channel_id'] = $match[1];
                $channel_metadata['channel_name'] = '@' . $match[1];
            } elseif (preg_match('/youtube\.com\/channel\/([A-Za-z0-9_-]+)/', $url, $match)) {
                $channel_metadata['channel_id'] = $match[1];
            } elseif (preg_match('/youtube\.com\/c\/([a-zA-Z0-9_-]+)/', $url, $match)) {
                $channel_metadata['channel_id'] = $match[1];
                $channel_metadata['channel_name'] = $match[1];
            } elseif (preg_match('/youtube\.com\/user\/([a-zA-Z0-9_-]+)/', $url, $match)) {
                $channel_metadata['channel_id'] = $match[1];
                $channel_metadata['channel_name'] = $match[1];
            } elseif (preg_match('/youtube\.com\/playlist\?list=([a-zA-Z0-9_-]+)/', $url, $match)) {
                $channel_metadata['channel_id'] = $match[1];
                $channel_metadata['channel_type'] = 'youtube_playlist';
                $channel_metadata['channel_name'] = 'Playlist';
            }

            // Try to get channel info from YouTube API or oEmbed
            $channel_metadata = $this-> enrich_youtube_channel_metadata($channel_metadata);

        } elseif (strpos($url, 'vimeo.com') !== false) {
            $channel_metadata['channel_type'] = 'vimeo';
            
            if (preg_match('/vimeo\.com\/channels\/([a-zA-Z0-9_-]+)/', $url, $match)) {
                $channel_metadata['channel_id'] = $match[1];
                $channel_metadata['channel_name'] = 'Channel: ' . $match[1];
            } elseif (preg_match('/vimeo\.com\/([a-zA-Z0-9_-]+)/', $url, $match) && strpos($url, '/channels/') === false) {
                $channel_metadata['channel_id'] = $match[1];
                $channel_metadata['channel_name'] = $match[1];
            }

            // Try to get channel info from Vimeo
            $channel_metadata = $this->enrich_vimeo_channel_metadata($channel_metadata);

        } elseif (strpos($url, 'tiktok.com') !== false) {
            $channel_metadata['channel_type'] = 'tiktok';
            
            if (preg_match('/tiktok\.com\/@([a-zA-Z0-9_.]+)/', $url, $match)) {
                $channel_metadata['channel_id'] = $match[1];
                $channel_metadata['channel_name'] = '@' . $match[1];
            }
        }

        return $channel_metadata;
    }

    /**
     * Enrich YouTube channel metadata with additional info
     *
     * @param array $channel_metadata Channel metadata
     * @return array
     */
    private function enrich_youtube_channel_metadata($channel_metadata): array {
        if (empty($channel_metadata['channel_id'])) {
            return $channel_metadata;
        }

        $channel_id = $channel_metadata['channel_id'];

        // v4.0.7: Try to resolve @handle to real channel ID via page scrape
        $page_url = 'https://www.youtube.com/@' . $channel_id;
        if (strpos($channel_id, 'UC') === 0) {
            $page_url = 'https://www.youtube.com/channel/' . $channel_id;
        }

        $response = wp_remote_get($page_url, array(
            'timeout' => 10,
            'user-agent' => 'Mozilla/5.0 (compatible; TAICS/4.0.7)'
        ));

        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            $body = wp_remote_retrieve_body($response);

            // Extract real channel ID (UCxxxx) from page
            if (preg_match('/channel_id=([A-Za-z0-9_-]+)/', $body, $m)) {
                $channel_metadata['channel_id'] = $m[1];
            } elseif (preg_match('/"channelId":"([A-Za-z0-9_-]+)"/', $body, $m)) {
                $channel_metadata['channel_id'] = $m[1];
            }

            // Extract channel name from page title
            if (preg_match('/<title>([^<]+)<\/title>/', $body, $m)) {
                $name = trim(str_replace(' - YouTube', '', $m[1]));
                if (!empty($name)) {
                    $channel_metadata['channel_name'] = $name;
                }
            }

            // Extract description from meta
            if (preg_match('/<meta name="description" content="([^"]*)"/', $body, $m)) {
                $channel_metadata['channel_description'] = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
            }
        }

        $channel_metadata['profile_url'] = $page_url;

        return $channel_metadata;
    }

    /**
     * Enrich Vimeo channel metadata with additional info
     *
     * @param array $channel_metadata Channel metadata
     * @return array
     */
    private function enrich_vimeo_channel_metadata($channel_metadata) {
        // Try to get oEmbed data for the channel
        if (!empty($channel_metadata['channel_id'])) {
            // Try to fetch channel info from Vimeo
            $channel_url = 'https://vimeo.com/' . $channel_metadata['channel_id'];
            $response = wp_remote_get($channel_url, array('timeout' => 10));

            if (!is_wp_error($response)) {
                $body = wp_remote_retrieve_body($response);
                
                // Look for creator name in page
                if (preg_match('/<span class="\s*clip_info-title[^>]*>([^<]+)<\/span>/', $body, $match)) {
                    $channel_metadata['channel_name'] = trim($match[1]);
                }
            }
        }

        return $channel_metadata;
    }

    /**
     * Get videos from a channel (for Video Channel Context mode)
     *
     * @param string $channel_url Channel URL
     * @param int $max_videos Maximum number of videos to retrieve
     * @return array
     */
    public function get_channel_videos($channel_url, $max_videos = 5) {
        if (empty($channel_url)) {
            return array();
        }

        $videos = array();

        // Determine platform and get videos accordingly
        if (strpos($channel_url, 'youtube.com') !== false) {
            $videos = $this->get_youtube_channel_videos($channel_url, $max_videos);
        } elseif (strpos($channel_url, 'vimeo.com') !== false) {
            $videos = $this->get_vimeo_channel_videos($channel_url, $max_videos);
        } elseif (strpos($channel_url, 'tiktok.com') !== false) {
            $videos = $this->get_tiktok_profile_videos($channel_url, $max_videos);
        }

        return $videos;
    }

    /**
     * Get videos from YouTube channel
     *
     * @param string $channel_url Channel URL
     * @param int $max_videos Maximum videos
     * @return array
     */
    private function get_youtube_channel_videos($channel_url, $max_videos): array {
        $videos = array();

        // v4.0.7: Resolve channel ID first
        $channel_id = '';

        // Check if URL contains @handle - need to resolve to UCxxxx
        if (preg_match('/youtube\.com\/@([a-zA-Z0-9_-]+)/', $channel_url, $match)) {
            // Scrape page to find real channel ID
            $response = wp_remote_get('https://www.youtube.com/@' . $match[1], array(
                'timeout' => 10,
                'user-agent' => 'Mozilla/5.0 (compatible; TAICS/4.0.7)'
            ));
            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                $body = wp_remote_retrieve_body($response);
                // Try multiple patterns — YouTube changes their HTML structure occasionally
                if (preg_match('/"channelId":"(UC[A-Za-z0-9_-]+)"/', $body, $m)) {
                    $channel_id = $m[1];
                } elseif (preg_match('/"externalChannelId":"(UC[A-Za-z0-9_-]+)"/', $body, $m)) {
                    $channel_id = $m[1];
                } elseif (preg_match('/channel_id=(UC[A-Za-z0-9_-]+)/', $body, $m)) {
                    $channel_id = $m[1];
                } elseif (preg_match('/youtube\.com\/channel\/(UC[A-Za-z0-9_-]+)/', $body, $m)) {
                    $channel_id = $m[1];
                } elseif (preg_match('/"browseId":"(UC[A-Za-z0-9_-]+)"/', $body, $m)) {
                    $channel_id = $m[1];
                }
            }
        } elseif (preg_match('/youtube\.com\/channel\/(UC[A-Za-z0-9_-]+)/', $channel_url, $match)) {
            $channel_id = $match[1];
        }

        if (empty($channel_id)) {
            // Fallback: single video if URL contains watch?v=
            if (strpos($channel_url, 'watch?v=') !== false) {
                $context_metadata = $this->get_video_context_metadata($channel_url);
                if (!empty($context_metadata)) {
                    $videos[] = $context_metadata;
                }
            }
            return $videos;
        }

        // v4.0.7: Use YouTube public RSS feed - NO API KEY NEEDED
        $rss_url = 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $channel_id;
        $rss_response = wp_remote_get($rss_url, array(
            'timeout' => 15,
            'user-agent' => 'Mozilla/5.0 (compatible; TAICS/4.0.7)'
        ));

        if (is_wp_error($rss_response) || wp_remote_retrieve_response_code($rss_response) !== 200) {
            return $videos;
        }

        $rss_body = wp_remote_retrieve_body($rss_response);
        if (empty($rss_body)) {
            return $videos;
        }

        // Parse RSS XML
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($rss_body);
        if ($xml === false) {
            return $videos;
        }

        // Register namespaces
        $namespaces = $xml->getNamespaces(true);

        $count = 0;
        foreach ($xml->entry as $entry) {
            if ($count >= $max_videos) {
                break;
            }

            $yt = $entry->children($namespaces['yt'] ?? 'http://www.youtube.com/xml/schemas/2015');
            $media = $entry->children($namespaces['media'] ?? 'http://search.yahoo.com/mrss/');

            $video_id = '';
            if (isset($yt->videoId)) {
                $video_id = (string) $yt->videoId;
            }

            $title = (string) ($entry->title ?? '');
            $published = (string) ($entry->published ?? '');
            $description = '';
            if (isset($media->group->description)) {
                $description = (string) $media->group->description;
            }

            if (!empty($video_id)) {
                $videos[] = array(
                    'video_id' => $video_id,
                    'title' => $title,
                    'video_title' => $title,
                    'url' => 'https://www.youtube.com/watch?v=' . $video_id,
                    'video_url' => 'https://www.youtube.com/watch?v=' . $video_id,
                    'video_platform' => 'YouTube',
                    'published' => $published,
                    'description' => mb_substr($description, 0, 300)
                );
                $count++;
            }
        }

        return $videos;
    }

    /**
     * Get videos from Vimeo channel/user
     *
     * @param string $channel_url Channel URL
     * @param int $max_videos Maximum videos
     * @return array
     */
    private function get_vimeo_channel_videos($channel_url, $max_videos): array {
        $videos = array();

        // v4.0.7: Try Vimeo oEmbed for user/channel pages
        $user_id = '';
        if (preg_match('/vimeo\.com\/channels\/([a-zA-Z0-9_-]+)/', $channel_url, $match)) {
            $user_id = $match[1];
        } elseif (preg_match('/vimeo\.com\/([a-zA-Z0-9_-]+)\/?$/', $channel_url, $match)) {
            $user_id = $match[1];
        }

        if (!empty($user_id)) {
            // Try to scrape user page for video links
            $response = wp_remote_get('https://vimeo.com/' . $user_id, array(
                'timeout' => 10,
                'user-agent' => 'Mozilla/5.0 (compatible; TAICS/4.0.7)'
            ));

            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                $body = wp_remote_retrieve_body($response);
                // Extract video IDs from page
                if (preg_match_all('/vimeo\.com\/(\d{6,12})/', $body, $matches)) {
                    $video_ids = array_unique($matches[1]);
                    $count = 0;
                    foreach ($video_ids as $vid_id) {
                        if ($count >= $max_videos) {
                            break;
                        }
                        // Get oEmbed data for each video
                        $oembed_url = 'https://vimeo.com/api/oembed.json?url=' . rawurlencode('https://vimeo.com/' . $vid_id);
                        $oembed_response = wp_remote_get($oembed_url, array('timeout' => 5));
                        if (!is_wp_error($oembed_response) && wp_remote_retrieve_response_code($oembed_response) === 200) {
                            $oembed_data = json_decode(wp_remote_retrieve_body($oembed_response), true);
                            if (!empty($oembed_data['title'])) {
                                $videos[] = array(
                                    'video_id' => $vid_id,
                                    'title' => $oembed_data['title'],
                                    'video_title' => $oembed_data['title'],
                                    'url' => 'https://vimeo.com/' . $vid_id,
                                    'video_url' => 'https://vimeo.com/' . $vid_id,
                                    'video_platform' => 'Vimeo',
                                    'video_author' => $oembed_data['author_name'] ?? ''
                                );
                                $count++;
                            }
                        }
                    }
                }
            }
        }

        // Fallback: single video
        if (empty($videos) && preg_match('/vimeo\.com\/(\d+)/', $channel_url, $match)) {
            $context_metadata = $this->get_video_context_metadata('https://vimeo.com/' . $match[1]);
            if (!empty($context_metadata)) {
                $videos[] = $context_metadata;
            }
        }

        return $videos;
    }

    /**
     * Get videos from TikTok profile
     *
     * @param string $profile_url TikTok profile URL
     * @param int $max_videos Maximum videos
     * @return array
     */
    private function get_tiktok_profile_videos($profile_url, $max_videos): array {
        $videos = array();

        // v4.0.7: TikTok has no public RSS/API - scrape profile page for video links
        $username = '';
        if (preg_match('/tiktok\.com\/@([a-zA-Z0-9_.]+)/', $profile_url, $match)) {
            $username = $match[1];
        }

        if (!empty($username)) {
            $response = wp_remote_get('https://www.tiktok.com/@' . $username, array(
                'timeout' => 10,
                'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
            ));

            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                $body = wp_remote_retrieve_body($response);
                // Extract video IDs from page
                if (preg_match_all('/@' . preg_quote($username, '/') . '\/video\/(\d+)/', $body, $matches)) {
                    $video_ids = array_unique($matches[1]);
                    $count = 0;
                    foreach ($video_ids as $vid_id) {
                        if ($count >= $max_videos) {
                            break;
                        }
                        $vid_url = 'https://www.tiktok.com/@' . $username . '/video/' . $vid_id;
                        // Try oEmbed for title
                        $oembed_url = 'https://www.tiktok.com/oembed?url=' . rawurlencode($vid_url);
                        $oembed_response = wp_remote_get($oembed_url, array('timeout' => 5));
                        $title = 'TikTok video #' . ($count + 1);
                        if (!is_wp_error($oembed_response) && wp_remote_retrieve_response_code($oembed_response) === 200) {
                            $oembed_data = json_decode(wp_remote_retrieve_body($oembed_response), true);
                            if (!empty($oembed_data['title'])) {
                                $title = $oembed_data['title'];
                            }
                        }
                        $videos[] = array(
                            'video_id' => $vid_id,
                            'title' => $title,
                            'video_title' => $title,
                            'url' => $vid_url,
                            'video_url' => $vid_url,
                            'video_platform' => 'TikTok',
                            'video_author' => '@' . $username
                        );
                        $count++;
                    }
                }
            }
        }

        // Fallback: single video
        if (empty($videos) && strpos($profile_url, '/video/') !== false) {
            $context_metadata = $this->get_video_context_metadata($profile_url);
            if (!empty($context_metadata)) {
                $videos[] = $context_metadata;
            }
        }

        return $videos;
    }
}
