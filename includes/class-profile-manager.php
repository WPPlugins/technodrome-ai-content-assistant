<?php
/**
 * TAICS Profile Manager Class - FIXED COMPRESSION ISSUE WITH JSON STORAGE
 *
 * @package TAICS_Content_Assistant
 * @version 2.5.0
 * @author Technodrome
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Profile_Manager {
    
    /**
     * Meta key prefix for profiles
     */
    const PROFILE_META_PREFIX = 'taics_profile_';
    
    /**
     * Maximum number of profiles
     */
    const MAX_PROFILES = 6;
    
    /**
     * Default profile structure (v3.4.0 - AutoSave Revolution)
     *
     * NOVI SISTEM: Photos, Videos i AI Image settings sada u profilu
     * (prebačeno iz global storage za jednostavniju arhitekturu)
     */
    private static $default_profile = array(
        'name' => '',
        'topic' => '',  // Dinamično - ne čuva se u profil
        'language' => 'en-US',
        'content_type' => 'news',
        'default_tone' => 'article-specific',
        'content_length' => 'medium',
        'category' => 1,
        'generation_mode' => 'ai_only',
        'ai_settings' => array(
            'ai_provider' => 'demo',
            'ai_model' => '',
            'api_key' => '',
        ),
        'content_rules' => array(
            'structure_name' => '',
            'headings' => array(),
            'guidelines' => '',
            'web_sources' => array(),
        ),
        'layout_template' => array(
            'template_id' => 1,
            'photos' => array(),  // NOVO: Prebačeno iz taics_current_photos
            'videos' => array(),  // NOVO: Prebačeno iz taics_current_videos
            'advanced_template_canvas' => array(),
        ),
        'ai_image' => array(  // NOVO: AI Image generation settings
            'enabled' => false,  // Toggle state (prebačeno iz localStorage)
            'count' => 1,        // Broj AI slika (1-3)
            'style' => 'photo',  // Stil AI slike
            // v5.0.0: 'auto' = the model that writes the article also draws the image
            'model' => 'auto',
            'size' => 'auto',
            'quality' => 'standard',
            'prompt' => ''       // v5.0.0: user's own image description
        ),
        'extras' => array(
            'schedule_publishing' => '',
        ),
        'created' => '',
        'last_modified' => ''
    );
    
    /**
     * Save or update profile data as JSON string in user_meta
     *
     * @param int $profile_number Profile number (1-6)
     * @param array $profile_data Profile data array
     * @param string $profile_name Name of the profile (optional)
     * @return bool True on success, false on failure
     */
    public function save_profile($profile_number, $profile_data, $profile_name = '') {
        if (!$this->is_valid_profile_number($profile_number)) {
                        return false;
                    }

        $user_id = get_current_user_id();
        if (!$user_id) {
            return false;
                    }

        // Validate and sanitize profile data
        $profile_data = $this->sanitize_and_clean_profile_data($profile_data);
        
        $now = current_time('mysql');

        // Load existing profile to detect if created time exists
        $existing = $this->get_profile($profile_number);
        if (!empty($existing['created'])) {
            $profile_data['created'] = $existing['created'];
        } else {
            $profile_data['created'] = $now;
        }
        $profile_data['last_modified'] = $now;
        
        // Generate profile name if empty and no explicit profile_name is given
        if (empty($profile_data['name']) && !$profile_name) {
            $profile_data['name'] = sprintf(
                /* translators: %d: profile number */
                esc_html__('Profile %d', 'technodrome-ai-content-assistant'),
                $profile_number
        );
        }
        
        // Override name if profile_name argument provided
        if ($profile_name) {
            $profile_data['name'] = sanitize_text_field($profile_name);
        }

        try {
            // Use JSON_UNESCAPED_UNICODE to preserve Serbian/Croatian characters (Č, Ć, Š, Ž, etc.)
            $json_data = wp_json_encode($profile_data, JSON_UNESCAPED_UNICODE);
            if (false === $json_data) {
                throw new Exception('JSON encode error: ' . json_last_error_msg());
            }

            $meta_key = self::PROFILE_META_PREFIX . $profile_number;
            $result = update_user_meta($user_id, $meta_key, $json_data);

            // v4.0.3 FIX: update_user_meta returns false if data is identical, not if save failed
            // Only treat actual database errors as failure (return 0 from wpdb queries)
            // Success = true (data changed), false (data identical - still saved), or meta_id (new metadata)
            if (is_wp_error($result)) {
                return false;
            }

            if ($profile_name) {
                update_user_meta($user_id, $meta_key . '_name', sanitize_text_field($profile_name));
            }

            $this->log_profile_action('save', $profile_number, $user_id);
        return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Sanitize and clean profile data before saving
     * @param array $profile_data
     * @return array
     */
    private function sanitize_and_clean_profile_data($profile_data) {
        if (!is_array($profile_data)) {
            return self::$default_profile;
        }
        if (is_string($profile_data)) {
            $decoded = json_decode($profile_data, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                // Debug log removed for production
                return self::$default_profile; // Vraća default ako JSON nije validan
        }
            $profile_data = $decoded;
        } elseif (!is_array($profile_data)) {
            return self::$default_profile; // Vraća default ako podaci nisu niz ni string
            }

        // Osiguravamo da je ai_settings uvek prisutan kao niz
        if (!isset($profile_data['ai_settings']) || !is_array($profile_data['ai_settings'])) {
            $profile_data['ai_settings'] = array();
    }
        // Premeštamo stare ključeve u ai_settings ako postoje
        foreach (array('ai_provider', 'ai_model', 'api_key') as $key) {
            if (isset($profile_data[$key]) && !isset($profile_data['ai_settings'][$key])) {
                $profile_data['ai_settings'][$key] = $profile_data[$key];
                unset($profile_data[$key]); // Uklanjamo sa glavnog nivoa
            }
        }
    
        $sanitized = array();
        
        foreach (self::$default_profile as $key => $default_value) {
            if (isset($profile_data[$key])) {
                $value = $profile_data[$key];
            switch ($key) {
                case 'name':
                case 'topic':
                    case 'language':
                    case 'content_type':
                    case 'default_tone':
                    case 'content_length':
                    case 'generation_mode':
                    case 'created':
                    case 'last_modified':
                        $sanitized[$key] = sanitize_text_field($value);
                        break;
                    case 'category':
                        $sanitized[$key] = intval($value);
                        break;
                    case 'content_rules':
                        $sanitized[$key] = $this->sanitize_content_rules($value);
                        break;
                    case 'layout_template':
                        $sanitized[$key] = $this->sanitize_layout_template($value);
                        break;
                    case 'extras':
                        $sanitized[$key] = $this->sanitize_extras($value);
                        break;
                    case 'ai_settings':
                        // Ensure ai_settings is an array, merge with default to maintain structure
                        $current_ai_settings = is_array($value) ? $value : [];
                        $default_ai_settings = self::$default_profile['ai_settings'];

                        // Merge current settings with default, then sanitize
                        $merged_ai_settings = array_merge($default_ai_settings, $current_ai_settings);
                        $sanitized[$key] = array();
                        $sanitized[$key]['ai_provider'] = sanitize_text_field($merged_ai_settings['ai_provider'] ?? 'demo');
                        $sanitized[$key]['ai_model'] = sanitize_text_field($merged_ai_settings['ai_model'] ?? '');
                        // CRITICAL: Do NOT sanitize API keys with sanitize_text_field - it corrupts them
                        // API keys contain special characters (-, _, .) that are essential
                        // Only validate that it's a string, don't modify it
                        $api_key = isset($merged_ai_settings['api_key']) ? $merged_ai_settings['api_key'] : '';
                        $sanitized[$key]['api_key'] = is_string($api_key) ? $api_key : '';
                        break;
                    case 'ai_image':
                        // Ensure ai_image is an array with enabled, count, and style
                        $current_ai_image = is_array($value) ? $value : [];
                        $sanitized[$key] = array(
                            'enabled' => isset($current_ai_image['enabled']) ? (bool)$current_ai_image['enabled'] : false,
                            'count' => isset($current_ai_image['count']) ? intval($current_ai_image['count']) : 1,
                            'style' => isset($current_ai_image['style']) ? sanitize_text_field($current_ai_image['style']) : 'photo',
                            // v5.0.0: 'auto' keeps image generation on the article's own model
                            'model' => isset($current_ai_image['model']) ? sanitize_text_field($current_ai_image['model']) : 'auto',
                            'size' => isset($current_ai_image['size']) ? sanitize_text_field($current_ai_image['size']) : '1024x1024',
                            'quality' => isset($current_ai_image['quality']) ? sanitize_text_field($current_ai_image['quality']) : 'standard',
                            'prompt' => isset($current_ai_image['prompt']) ? sanitize_textarea_field($current_ai_image['prompt']) : ''
                        );
                        break;
                    default:
                        $sanitized[$key] = $default_value;
                    }
            } else {
                $sanitized[$key] = $default_value;
    }
        }
    
        return $sanitized;
    }

    /**
     * Get profile data by profile number
     *
     * @param int $profile_number
     * @param int|null $user_id Optional user ID, defaults to current user
     * @return array Profile data decoded from JSON or default profile on failure
     */
    public function get_profile($profile_number, $user_id = null) {
        if (!$this->is_valid_profile_number($profile_number)) {
            return [];
        }

        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        if (!$user_id) {
            return [];
        }

        $meta_key = self::PROFILE_META_PREFIX . $profile_number;
        $profile_data = get_user_meta($user_id, $meta_key, true);
        if (!$profile_data) {
            // v4.0.4 KRITIČNO FIX: Vrati KOPIJU default profila, ne referencu!
            // Bez ovoga, svi profili dijele istu referencu na self::$default_profile
            // što uzrokuje da promjena u jedan profil utiče na sve ostale
            return json_decode(json_encode(self::$default_profile), true);
        }

        if (is_string($profile_data)) {
            $decoded = json_decode($profile_data, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                // v4.0.4 KRITIČNO FIX: Vrati KOPIJU default profila, ne referencu!
                return json_decode(json_encode(self::$default_profile), true);
            }
            return $decoded;
        } elseif (is_array($profile_data)) {
            return $profile_data;
        } else {
            // v4.0.4 KRITIČNO FIX: Vrati KOPIJU default profila, ne referencu!
            return json_decode(json_encode(self::$default_profile), true);
        }
    }
    
    /**
     * Get all profiles for user
     *
     * @param int|null $user_id Optional user ID, defaults to current user
     * @return array All profiles
     */
    public function get_all_profiles($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return array();
            }

        $profiles = array();
        
        for ($i = 1; $i <= self::MAX_PROFILES; $i++) {
            $profiles[$i] = $this->get_profile($i, $user_id);
        }
        
        return $profiles;
    }
    
    /**
     * Delete profile
     *
     * @param int $profile_number Profile number (1-6)
     * @param int|null $user_id User ID (optional)
     * @return bool Success status
     */
    public function delete_profile($profile_number, $user_id = null) {
        if (!$this->is_valid_profile_number($profile_number)) {
            return false;
        }

        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }

        $meta_key = self::PROFILE_META_PREFIX . $profile_number;
        $result = delete_user_meta($user_id, $meta_key);
        delete_user_meta($user_id, $meta_key . '_name');

        // Log profile delete action
        if ($result) {
            $this->log_profile_action('delete', $profile_number, $user_id);
        }
        return $result;
    }
    
    /**
     * Duplicate profile
     *
     * @param int $source_profile Source profile number
     * @param int $target_profile Target profile number
     * @param int|null $user_id User ID (optional)
     * @return bool Success status
     */
    public function duplicate_profile($source_profile, $target_profile, $user_id = null) {
        if (!$this->is_valid_profile_number($source_profile) || 
            !$this->is_valid_profile_number($target_profile)) {
            return false;
        }
        
        $source_data = $this->get_profile($source_profile, $user_id);
        if (empty($source_data)) {
            return false;
        }

        // Update name and metadata for duplicate
        $source_data['name'] = sprintf(
            /* translators: %s: original profile name */
            esc_html__('Copy of %s', 'technodrome-ai-content-assistant'),
            $source_data['name']
        );
        $source_data['created'] = current_time('mysql');
        $source_data['last_modified'] = current_time('mysql');
        
        return $this->save_profile($target_profile, $source_data, $user_id);
    }
    
    /**
     * Export profile data
     *
     * @param int $profile_number Profile number (1-6)
     * @param int|null $user_id User ID (optional)
     * @return array|false Export data or false on failure
     */
    public function export_profile($profile_number, $user_id = null) {
        if (!$this->is_valid_profile_number($profile_number)) {
            return false;
        }
        
        $profile_data = $this->get_profile($profile_number, $user_id);
        
        if (empty($profile_data['name'])) {
            return false;
        }
        
        // Remove sensitive data from export
        $export_data = $profile_data;
        if (isset($export_data['ai_settings']['api_key'])) {
            $export_data['ai_settings']['api_key'] = ''; // Remove API keys for security
        }

        return array(
            'profile_number' => $profile_number,
            'export_date' => current_time('c'),
            'plugin_version' => defined('TAICS_VERSION') ? TAICS_VERSION : 'unknown',
            'data' => $export_data
        );
    }
    
    /**
     * Import profile data
     *
     * @param int $profile_number Profile number (1-6)
     * @param array $import_data Import data
     * @param int|null $user_id User ID (optional)
     * @return bool Success status
     */
    public function import_profile($profile_number, $import_data, $user_id = null) {
        if (!$this->is_valid_profile_number($profile_number)) {
            return false;
        }
        
        // Validate import data structure
        if (!is_array($import_data) ||
            !isset($import_data['data']) ||
            !is_array($import_data['data'])) {
            return false;
        }
        
        $profile_data = $import_data['data'];
        
        // Add import metadata
        $profile_data['imported_date'] = current_time('mysql');
        $profile_data['imported_from_version'] = $import_data['plugin_version'] ?? 'unknown';
        
        return $this->save_profile($profile_number, $profile_data, $user_id);
    }
    
    /**
     * Get profile statistics
     *
     * @param int|null $user_id User ID (optional)
     * @return array Profile statistics
     */
    public function get_profile_statistics($user_id = null) {
        $profiles = $this->get_all_profiles($user_id);
        
        $stats = array(
            'total_profiles' => 0,
            'active_profiles' => 0,
            'empty_profiles' => 0,
            'last_modified' => '',
            'generation_modes' => array(
                'ai_only' => 0,
                'ai_with_rules' => 0,
                'rules_only' => 0,
                'ai_with_video_url_context' => 0,
                'ai_with_video_channel_context' => 0
            ),
            'ai_providers' => array(),
            'languages' => array()
        );
        
        $last_modified_timestamp = 0;
        
        foreach ($profiles as $profile_number => $profile_data) {
            $stats['total_profiles']++;
            
            // Check if profile has data
            if (!empty($profile_data['name']) && $profile_data['name'] !== "Profile {$profile_number}") {
                $stats['active_profiles']++;
            } else {
                $stats['empty_profiles']++;
            }
            
            // Track last modified
            if (!empty($profile_data['last_modified'])) {
                $modified_timestamp = strtotime($profile_data['last_modified']);
                if ($modified_timestamp > $last_modified_timestamp) {
                    $last_modified_timestamp = $modified_timestamp;
                    $stats['last_modified'] = $profile_data['last_modified'];
                }
            }
            
            // Count generation modes
            $mode = $profile_data['generation_mode'] ?? 'ai_only';
            if (isset($stats['generation_modes'][$mode])) {
                $stats['generation_modes'][$mode]++;
            }
            
            // Count AI providers
            $provider = 'demo';
            if (isset($profile_data['ai_settings']['ai_provider'])) {
                $provider = $profile_data['ai_settings']['ai_provider'];
            }
            if (!isset($stats['ai_providers'][$provider])) {
                $stats['ai_providers'][$provider] = 0;
            }
            $stats['ai_providers'][$provider]++;
            
            // Count languages
            $language = $profile_data['language'] ?? 'en-US';
            if (!isset($stats['languages'][$language])) {
                $stats['languages'][$language] = 0;
            }
            $stats['languages'][$language]++;
        }
        
        return $stats;
    }
    
    /**
     * Search profiles by criteria
     *
     * @param array $criteria Search criteria
     * @param int|null $user_id User ID (optional)
     * @return array Matching profiles
     */
    public function search_profiles($criteria, $user_id = null) {
        $profiles = $this->get_all_profiles($user_id);
        $matches = array();
        
        foreach ($profiles as $profile_number => $profile_data) {
            if ($this->profile_matches_criteria($profile_data, $criteria)) {
                $matches[$profile_number] = $profile_data;
            }
        }
        
        return $matches;
    }
    
    /**
     * Validate profile number
     *
     * @param int $profile_number Profile number to validate
     * @return bool Is valid
     */
    private function is_valid_profile_number($profile_number) {
        return is_int($profile_number) &&
               $profile_number >= 1 &&
               $profile_number <= self::MAX_PROFILES;
    }
    
    /**
     * Sanitize web sources
     *
     * @param mixed $sources Web sources data
     * @return array Sanitized web sources
     */
    private function sanitize_web_sources($sources) {
        if (!is_array($sources)) {
            return array();
        }
        
        $sanitized = array();
        foreach ($sources as $url) {
            $clean_url = esc_url_raw($url);
            if (!empty($clean_url)) {
                $sanitized[] = $clean_url;
            }
        }
        
        return array_slice($sanitized, 0, 5); // Maximum 5 sources
    }
    
    /**
     * Sanitize template photos
     *
     * @param mixed $photos Template photos data
     * @return array Sanitized template photos
     */
    private function sanitize_content_rules($rules) {
        if (!is_array($rules)) {
            return self::$default_profile['content_rules'];
        }

        // Sanitize headings - can be array or string
        $headings = '';
        if (isset($rules['headings'])) {
            if (is_array($rules['headings'])) {
                // If it's an array, sanitize each item
                $headings = array_map('sanitize_text_field', $rules['headings']);
            } elseif (is_string($rules['headings'])) {
                // If it's a string, use wp_kses_post
                $headings = wp_kses_post($rules['headings']);
            }
        }

        // Sanitize guidelines - string only
        $guidelines = '';
        if (isset($rules['guidelines'])) {
            if (is_string($rules['guidelines'])) {
                $guidelines = wp_kses_post($rules['guidelines']);
            }
        }

        // Sanitize structure_name
        $structure_name = '';
        if (isset($rules['structure_name']) && is_string($rules['structure_name'])) {
            $structure_name = sanitize_text_field($rules['structure_name']);
        }

        return [
            'structure_name' => $structure_name,
            'headings' => $headings,
            'guidelines' => $guidelines,
            'web_sources' => isset($rules['web_sources']) ? $this->sanitize_web_sources($rules['web_sources']) : [],
        ];
    }

    private function sanitize_layout_template($template) {
        if (!is_array($template)) {
            return self::$default_profile['layout_template'];
        }
        return [
            'template_id' => isset($template['template_id']) ? intval($template['template_id']) : 1,
            'photos' => isset($template['photos']) ? $this->sanitize_template_photos($template['photos']) : [],
            'videos' => isset($template['videos']) ? $this->sanitize_template_videos($template['videos']) : [],
            'advanced_template_canvas' => isset($template['advanced_template_canvas']) ? $this->sanitize_advanced_canvas($template['advanced_template_canvas']) : [],
        ];
    }

    private function sanitize_advanced_canvas($canvas) {
        if (!is_array($canvas)) {
            return array();
        }

        $sanitized = array();
        foreach ($canvas as $element) {
            if (!is_array($element) || !isset($element['type'])) {
                continue;
            }

            $sanitized_element = array(
                'id' => isset($element['id']) ? sanitize_text_field($element['id']) : '',
                'type' => sanitize_text_field($element['type']),
                'config' => array()
            );

            // Sanitize config based on element type
            if (isset($element['config']) && is_array($element['config'])) {
                foreach ($element['config'] as $key => $value) {
                    $sanitized_key = sanitize_text_field($key);

                    // URL fields need esc_url_raw
                    if (in_array($sanitized_key, array('video-url', 'iframe-url'))) {
                        $sanitized_element['config'][$sanitized_key] = esc_url_raw($value);
                    }
                    // Text content fields need wp_kses_post (allows some HTML)
                    elseif ($sanitized_key === 'custom-content') {
                        $sanitized_element['config'][$sanitized_key] = wp_kses_post($value);
                    }
                    // Other fields are plain text
                    else {
                        $sanitized_element['config'][$sanitized_key] = sanitize_text_field($value);
                    }
                }
            }

            $sanitized[] = $sanitized_element;
        }

        return $sanitized;
    }

    private function sanitize_extras($extras) {
        if (!is_array($extras)) {
            return self::$default_profile['extras'];
        }
        return [
            'schedule_publishing' => isset($extras['schedule_publishing']) ? sanitize_text_field($extras['schedule_publishing']) : '',
        ];
    }

    /**
     * Sanitize template videos
     *
     * @param mixed $videos Template videos data
     * @return array Sanitized template videos
     */
    private function sanitize_template_videos($videos) {
        if (!is_array($videos)) {
            return array();
        }

        $sanitized = array();

        foreach ($videos as $video) {
            // Handle video object/array format with slot, platform, video_id, url, thumbnail
            if (is_array($video)) {
                $sanitized[] = array(
                    'slot' => isset($video['slot']) ? intval($video['slot']) : 0,
                    'platform' => isset($video['platform']) ? sanitize_text_field($video['platform']) : '',
                    'video_id' => isset($video['video_id']) ? sanitize_text_field($video['video_id']) : '',
                    'url' => isset($video['url']) ? esc_url_raw($video['url']) : '',
                    'thumbnail' => isset($video['thumbnail']) ? esc_url_raw($video['thumbnail']) : ''
                );
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize template photos
     *
     * @param mixed $photos Template photos data
     * @return array Sanitized template photos
     */
    private function sanitize_template_photos($photos) {
        if (!is_array($photos)) {
            return array();
        }

        $sanitized = array();

        foreach ($photos as $photo) {
            // Handle both old format (slot => url) and new format (array with slot, id, url, alt, link)
            if (is_array($photo) && isset($photo['slot']) && isset($photo['url'])) {
                // New format from TAICS_Photo_Positions.getValue()
                $sanitized[] = array(
                    'slot' => intval($photo['slot']),
                    'id' => isset($photo['id']) ? intval($photo['id']) : 0,
                    'url' => esc_url_raw($photo['url']),
                    'alt' => isset($photo['alt']) ? sanitize_text_field($photo['alt']) : '',
                    'link' => isset($photo['link']) ? esc_url_raw($photo['link']) : ''
                );
            } elseif (is_string($photo)) {
                // Old format fallback (just URL string)
                $clean_url = esc_url_raw($photo);
                if (!empty($clean_url)) {
                    $sanitized[] = array(
                        'slot' => count($sanitized) + 1,
                        'id' => 0,
                        'url' => $clean_url,
                        'alt' => '',
                        'link' => ''
                    );
                }
            }
        }

        return $sanitized;
    }
    
    /**
     * Check if profile matches search criteria
     *
     * @param array $profile_data Profile data
     * @param array $criteria Search criteria
     * @return bool Matches criteria
     */
    private function profile_matches_criteria($profile_data, $criteria) {
        foreach ($criteria as $key => $value) {
            if (!isset($profile_data[$key])) {
                // For nested ai_settings, support dot notation "ai_settings.ai_provider"
                if (strpos($key, 'ai_settings.') === 0) {
                    $sub_key = substr($key, strlen('ai_settings.'));
                    if (!isset($profile_data['ai_settings'][$sub_key])) {
                        continue;
                    }
                    if ($profile_data['ai_settings'][$sub_key] !== $value) {
                        return false;
                    }
                    continue;
                }
                continue;
            }
            
            switch ($key) {
                case 'name':
                case 'topic':
                    if (stripos($profile_data[$key], $value) === false) {
                        return false;
                    }
                    break;
                    
                default:
                    if ($profile_data[$key] !== $value) {
                        return false;
                    }
            }
        }
        
        return true;
    }
    
    /**
     * Log profile action
     *
     * @param string $action Action type
     * @param int $profile_number Profile number
     * @param int $user_id User ID
     */
    private function log_profile_action($action, $profile_number, $user_id) {
        // FIXED: Properly sanitize $_SERVER['REMOTE_ADDR']
        $ip = '';
        if (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
            // Additional validation for IP address format
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                $ip = '';
            }
        }
        
        $log_data = array(
            'action' => sanitize_text_field($action),
            'profile_number' => intval($profile_number),
            'user_id' => intval($user_id),
            'timestamp' => current_time('mysql'),
            'ip_address' => $ip
        );
        
        // Save to WordPress options for simple logging
        $log_key = 'taics_profile_log_' . intval($user_id);
        $existing_log = get_option($log_key, array());
        
        // Keep only last 50 entries per user
        if (count($existing_log) >= 50) {
            $existing_log = array_slice($existing_log, -49);
        }
        
        $existing_log[] = $log_data;
        update_option($log_key, $existing_log);
    }

    /**
     * Migrate old global storage data to profile system (v3.4.0 - AutoSave Revolution)
     *
     * Prebacuje photos i videos iz globalnog storage-a (user_meta) u aktivni profil.
     * Ova migracija se izvršava samo jednom po korisniku.
     *
     * @return bool True ako je migracija izvršena, false ako je već bila izvršena ili ako nije bilo podataka
     */
    public function migrate_to_profile_system() {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return false;
        }

        // Proveri da li je migracija već izvršena
        $migrated = get_user_meta($user_id, 'taics_migrated_to_autosave', true);
        if ($migrated === 'yes') {
            return false; // Već migrirano
        }

        // Učitaj stare podatke iz global storage
        $old_photos = get_user_meta($user_id, 'taics_current_photos', true);
        $old_videos = get_user_meta($user_id, 'taics_current_videos', true);

        // Ako nema starih podataka, samo označi migraciju kao završenu
        if (empty($old_photos) && empty($old_videos)) {
            update_user_meta($user_id, 'taics_migrated_to_autosave', 'yes');
            return false; // Nema šta da se migrira
        }

        // Utvrdi koji je profil trenutno aktivan (default je Profile 1)
        $active_profile = get_user_meta($user_id, 'taics_active_profile', true);
        if (!$active_profile || !$this->is_valid_profile_number($active_profile)) {
            $active_profile = 1;
        }

        // Učitaj trenutni profil
        $profile = $this->get_profile($active_profile);

        // Dodaj stare photos ako postoje
        if (!empty($old_photos) && is_array($old_photos)) {
            $profile['layout_template']['photos'] = $old_photos;
        }

        // Dodaj stare videos ako postoje
        if (!empty($old_videos) && is_array($old_videos)) {
            $profile['layout_template']['videos'] = $old_videos;
        }

        // Sačuvaj profil sa migriranim podacima
        $save_result = $this->save_profile($active_profile, $profile);

        if ($save_result) {
            // Označi migraciju kao uspešno završenu
            update_user_meta($user_id, 'taics_migrated_to_autosave', 'yes');

            // NAPOMENA: NE BRIŠEMO stare meta keys (taics_current_photos, taics_current_videos)
            // Razlog: Backup + mogućnost rollback-a na staru verziju
            // Brisanje će se izvršiti u verziji 4.0.0 (6+ meseci kasnije)

            return true;
        }

        return false;
    }

    /**
     * Cleanup old meta keys (za verziju 4.0.0 - 6+ meseci u budućnosti)
     *
     * Briše stare globalne storage keys nakon što se potvrdi da AutoSave sistem radi ispravno.
     * Ova metoda se poziva samo nakon što je migracija bila uspešna.
     *
     * @return bool True ako je cleanup izvršen, false ako ne
     */
    public function cleanup_old_meta_keys() {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return false;
        }

        // Proveri da li je migracija bila uspešna
        $migrated = get_user_meta($user_id, 'taics_migrated_to_autosave', true);

        if ($migrated === 'yes') {
            // Obriši stare globalne storage keys
            delete_user_meta($user_id, 'taics_current_photos');
            delete_user_meta($user_id, 'taics_current_videos');

            // Označi cleanup kao završen
            update_user_meta($user_id, 'taics_cleanup_completed', 'yes');

            return true;
        }

        return false; // Migracija nije bila izvršena, ne briši
    }
}
