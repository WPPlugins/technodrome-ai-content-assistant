<?php
/**
 * Settings Handler Class
 *
 * @package TAICS_Content_Assistant
 * @version 1.0.0
 * @author Technodrome
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Settings {
    
    /**
     * Option name for plugin settings
     */
    const OPTION_NAME = 'taics_settings';
    
    /**
     * Option name for user preferences
     */
    const USER_PREFS_NAME = 'taics_user_prefs';
    
    /**
     * Cache group for plugin data
     */
    const CACHE_GROUP = 'taics_plugin';
    
    /**
     * Get default settings
     */
    public function get_default_settings() {
        return array(
            'default_provider' => 'demo',
            'default_language' => 'en-US',
            'default_word_count' => 500,
            'default_tone' => 'professional',
            'default_type' => 'post',
            'default_category' => 1,
            'auto_publish' => true,
            'save_api_keys' => false,
            'show_word_count' => true,
            'show_generation_time' => true,
            'enable_statistics' => true,
            'max_history_items' => 50,
            'delete_on_uninstall' => false,
            'api_timeout' => 60,
            'retry_attempts' => 3,
            'cache_models' => true,
            'debug_mode' => false
        );
    }
    
    /**
     * Get all plugin settings
     */
    public function get_settings() {
        $defaults = $this->get_default_settings();
        $saved = get_option(self::OPTION_NAME, array());
        
        return wp_parse_args($saved, $defaults);
    }
    
    /**
     * Get specific setting value
     */
    public function get_setting($key, $default = null) {
        $settings = $this->get_settings();
        
        if (isset($settings[$key])) {
            return $settings[$key];
        }
        
        return $default;
    }
    
    /**
     * Update plugin settings
     */
    public function update_settings($new_settings) {
        $current_settings = $this->get_settings();
        $updated_settings = wp_parse_args($new_settings, $current_settings);
        
        // Validate settings before saving
        $validated_settings = $this->validate_settings($updated_settings);
        
        return update_option(self::OPTION_NAME, $validated_settings);
    }
    
    /**
     * Update single setting
     */
    public function update_setting($key, $value) {
        $settings = $this->get_settings();
        $settings[$key] = $value;
        
        return $this->update_settings($settings);
    }
    
    /**
     * Delete all plugin settings
     */
    public function delete_settings() {
        return delete_option(self::OPTION_NAME);
    }
    
    /**
     * Validate settings array
     */
    private function validate_settings($settings) {
        $defaults = $this->get_default_settings();
        $validated = array();
        
        foreach ($defaults as $key => $default_value) {
            if (!isset($settings[$key])) {
                $validated[$key] = $default_value;
                continue;
            }
            
            $value = $settings[$key];
            
            switch ($key) {
                case 'default_provider':
                    $validated[$key] = in_array($value, array('demo', 'openai', 'anthropic', 'google', 'deepseek', 'cohere')) ? $value : 'demo';
                    break;
                    
                case 'default_language':
                    $language_handler = new TAICS_Language_Handler();
                    $validated[$key] = $language_handler->is_valid_language_code($value) ? $value : 'en-US';
                    break;
                    
                case 'default_word_count':
                    $validated[$key] = in_array($value, array(300, 500, 800, 1200)) ? intval($value) : 500;
                    break;
                    
                case 'default_tone':
                    $validated[$key] = in_array($value, array('professional', 'friendly', 'casual', 'formal', 'enthusiastic', 'informative')) ? $value : 'professional';
                    break;
                    
                case 'default_type':
                    $validated[$key] = in_array($value, array('post', 'page', 'product', 'review', 'tutorial', 'news')) ? $value : 'post';
                    break;
                    
                case 'default_category':
                    $validated[$key] = intval($value) > 0 ? intval($value) : 1;
                    break;
                    
                case 'max_history_items':
                    $validated[$key] = max(10, min(200, intval($value)));
                    break;
                    
                case 'api_timeout':
                    $validated[$key] = max(30, min(300, intval($value)));
                    break;
                    
                case 'retry_attempts':
                    $validated[$key] = max(1, min(5, intval($value)));
                    break;
                    
                case 'auto_publish':
                case 'save_api_keys':
                case 'show_word_count':
                case 'show_generation_time':
                case 'enable_statistics':
                case 'delete_on_uninstall':
                case 'cache_models':
                case 'debug_mode':
                    $validated[$key] = (bool) $value;
                    break;
                    
                default:
                    $validated[$key] = $value;
            }
        }
        
        return $validated;
    }
    
    /**
     * Get user preferences (per-user settings)
     */
    public function get_user_preferences($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $defaults = array(
            'preferred_provider' => '',
            'preferred_language' => '',
            'preferred_tone' => '',
            'preferred_word_count' => '',
            'saved_api_keys' => array(),
            'recent_topics' => array(),
            'favorite_models' => array(),
            'dashboard_layout' => 'default',
            'show_tooltips' => true,
            'compact_view' => false
        );
        
        $saved = get_user_meta($user_id, self::USER_PREFS_NAME, true);
        if (!is_array($saved)) {
            $saved = array();
        }
        
        return wp_parse_args($saved, $defaults);
    }
    
    /**
     * Update user preferences
     */
    public function update_user_preferences($preferences, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $current_prefs = $this->get_user_preferences($user_id);
        $updated_prefs = wp_parse_args($preferences, $current_prefs);
        
        // Validate preferences
        $validated_prefs = $this->validate_user_preferences($updated_prefs);
        
        return update_user_meta($user_id, self::USER_PREFS_NAME, $validated_prefs);
    }
    
    /**
     * Get user preference
     */
    public function get_user_preference($key, $default = null, $user_id = null) {
        $preferences = $this->get_user_preferences($user_id);
        
        return isset($preferences[$key]) ? $preferences[$key] : $default;
    }
    
    /**
     * Update single user preference
     */
    public function update_user_preference($key, $value, $user_id = null) {
        $preferences = $this->get_user_preferences($user_id);
        $preferences[$key] = $value;
        
        return $this->update_user_preferences($preferences, $user_id);
    }
    
    /**
     * Validate user preferences
     */
    private function validate_user_preferences($preferences) {
        $validated = array();
        
        // Validate provider
        if (isset($preferences['preferred_provider'])) {
            $validated['preferred_provider'] = in_array($preferences['preferred_provider'], 
                array('', 'demo', 'openai', 'anthropic', 'google', 'deepseek', 'cohere')) ? 
                $preferences['preferred_provider'] : '';
        }
        
        // Validate language
        if (isset($preferences['preferred_language'])) {
            $language_handler = new TAICS_Language_Handler();
            $validated['preferred_language'] = $language_handler->is_valid_language_code($preferences['preferred_language']) ? 
                $preferences['preferred_language'] : '';
        }
        
        // Validate tone
        if (isset($preferences['preferred_tone'])) {
            $validated['preferred_tone'] = in_array($preferences['preferred_tone'], 
                array('', 'professional', 'friendly', 'casual', 'formal', 'enthusiastic', 'informative')) ? 
                $preferences['preferred_tone'] : '';
        }
        
        // Validate word count
        if (isset($preferences['preferred_word_count'])) {
            $validated['preferred_word_count'] = in_array($preferences['preferred_word_count'], 
                array('', 300, 500, 800, 1200)) ? $preferences['preferred_word_count'] : '';
        }
        
        // Validate API keys (ensure they're properly formatted)
        if (isset($preferences['saved_api_keys']) && is_array($preferences['saved_api_keys'])) {
            $validated['saved_api_keys'] = array();
            $ai_providers = new TAICS_AI_Providers();
            
            foreach ($preferences['saved_api_keys'] as $provider => $key) {
                if ($ai_providers->validate_api_key_format($provider, $key)) {
                    $validated['saved_api_keys'][$provider] = $key;
                }
            }
        }
        
        // Validate recent topics (limit to 20 items)
        if (isset($preferences['recent_topics']) && is_array($preferences['recent_topics'])) {
            $validated['recent_topics'] = array_slice($preferences['recent_topics'], 0, 20);
        }
        
        // Validate favorite models
        if (isset($preferences['favorite_models']) && is_array($preferences['favorite_models'])) {
            $validated['favorite_models'] = array_slice($preferences['favorite_models'], 0, 10);
        }
        
        // Validate dashboard layout
        if (isset($preferences['dashboard_layout'])) {
            $validated['dashboard_layout'] = in_array($preferences['dashboard_layout'], 
                array('default', 'compact', 'expanded')) ? $preferences['dashboard_layout'] : 'default';
        }
        
        // Validate boolean preferences
        foreach (array('show_tooltips', 'compact_view') as $bool_key) {
            if (isset($preferences[$bool_key])) {
                $validated[$bool_key] = (bool) $preferences[$bool_key];
            }
        }
        
        return $validated;
    }
    
    /**
     * Save API key for user
     */
    public function save_api_key($provider, $api_key, $user_id = null) {
        $preferences = $this->get_user_preferences($user_id);
        
        if (!isset($preferences['saved_api_keys'])) {
            $preferences['saved_api_keys'] = array();
        }
        
        // Validate API key format
        $ai_providers = new TAICS_AI_Providers();
        if (!$ai_providers->validate_api_key_format($provider, $api_key)) {
            return false;
        }
        
        $preferences['saved_api_keys'][$provider] = $api_key;
        
        return $this->update_user_preferences($preferences, $user_id);
    }
    
    /**
     * Get saved API key for user
     */
    public function get_saved_api_key($provider, $user_id = null) {
        $preferences = $this->get_user_preferences($user_id);
        
        if (isset($preferences['saved_api_keys'][$provider])) {
            return $preferences['saved_api_keys'][$provider];
        }
        
        return '';
    }
    
    /**
     * Remove saved API key
     */
    public function remove_api_key($provider, $user_id = null) {
        $preferences = $this->get_user_preferences($user_id);
        
        if (isset($preferences['saved_api_keys'][$provider])) {
            unset($preferences['saved_api_keys'][$provider]);
            return $this->update_user_preferences($preferences, $user_id);
        }
        
        return true;
    }
    
    /**
     * Add recent topic
     */
    public function add_recent_topic($topic, $user_id = null) {
        $preferences = $this->get_user_preferences($user_id);
        
        if (!isset($preferences['recent_topics'])) {
            $preferences['recent_topics'] = array();
        }
        
        // Remove if already exists
        $key = array_search($topic, $preferences['recent_topics']);
        if ($key !== false) {
            unset($preferences['recent_topics'][$key]);
        }
        
        // Add to beginning
        array_unshift($preferences['recent_topics'], $topic);
        
        // Limit to 20 items
        $preferences['recent_topics'] = array_slice($preferences['recent_topics'], 0, 20);
        
        return $this->update_user_preferences($preferences, $user_id);
    }
    
    /**
     * Get recent topics
     */
    public function get_recent_topics($limit = 10, $user_id = null) {
        $preferences = $this->get_user_preferences($user_id);
        
        if (isset($preferences['recent_topics']) && is_array($preferences['recent_topics'])) {
            return array_slice($preferences['recent_topics'], 0, $limit);
        }
        
        return array();
    }
    
    /**
     * Export user settings
     */
    public function export_user_settings($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }
        
        $export_data = array(
            'plugin_version' => TAICS_PLUGIN_VERSION,
            'export_date' => current_time('c'),
            'user_email' => $user->user_email,
            'preferences' => $this->get_user_preferences($user_id),
            'global_settings' => $this->get_settings()
        );
        
        // Remove sensitive data
        if (isset($export_data['preferences']['saved_api_keys'])) {
            unset($export_data['preferences']['saved_api_keys']);
        }
        
        return $export_data;
    }
    
    /**
     * Import user settings
     */
    public function import_user_settings($import_data, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!is_array($import_data) || !isset($import_data['preferences'])) {
            return false;
        }
        
        // Validate import data
        if (!isset($import_data['plugin_version']) || !isset($import_data['preferences'])) {
            return false;
        }
        
        // Import preferences (excluding API keys for security)
        $preferences = $import_data['preferences'];
        if (isset($preferences['saved_api_keys'])) {
            unset($preferences['saved_api_keys']);
        }
        
        return $this->update_user_preferences($preferences, $user_id);
    }
    
    /**
     * Reset user preferences to defaults
     */
    public function reset_user_preferences($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        return delete_user_meta($user_id, self::USER_PREFS_NAME);
    }
    
    /**
     * Get plugin capabilities for current user
     */
    public function get_user_capabilities($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $user = get_userdata($user_id);
        if (!$user) {
            return array();
        }
        
        return array(
            'can_generate_content' => user_can($user, 'edit_posts'),
            'can_publish_content' => user_can($user, 'publish_posts'),
            'can_edit_others_content' => user_can($user, 'edit_others_posts'),
            'can_delete_content' => user_can($user, 'delete_posts'),
            'can_manage_settings' => user_can($user, 'manage_options'),
            'can_use_api_providers' => user_can($user, 'edit_posts'),
            'can_export_settings' => user_can($user, 'edit_posts'),
            'can_view_statistics' => user_can($user, 'edit_posts')
        );
    }
    
    /**
     * Check if user has specific capability
     */
    public function user_can($capability, $user_id = null) {
        $capabilities = $this->get_user_capabilities($user_id);
        return isset($capabilities[$capability]) ? $capabilities[$capability] : false;
    }
    
    /**
     * Get plugin status information
     */
    public function get_plugin_status() {
        return array(
            'version' => TAICS_PLUGIN_VERSION,
            'active' => is_plugin_active(TAICS_PLUGIN_BASENAME),
            'settings_exist' => (bool) get_option(self::OPTION_NAME),
            'total_users' => $this->get_total_users_count(),
            'total_generated_posts' => $this->get_total_generated_posts(),
            'last_generation' => $this->get_last_generation_date(),
            'database_version' => get_option('taics_db_version', '1.0.0')
        );
    }
    
    /**
     * Get total users who have used the plugin (with caching)
     */
    private function get_total_users_count() {
        $cache_key = 'taics_total_users_count';
        $count = wp_cache_get($cache_key, self::CACHE_GROUP);
        
        if (false === $count) {
            // Use WordPress user meta API instead of direct query
            $users_with_prefs = get_users(array(
                'meta_key' => self::USER_PREFS_NAME,
                'fields' => 'ID',
                'count_total' => true
            ));
            
            $count = is_object($users_with_prefs) ? $users_with_prefs->get_total() : count($users_with_prefs);
            $count = intval($count);
            
            // Cache for 1 hour
            wp_cache_set($cache_key, $count, self::CACHE_GROUP, HOUR_IN_SECONDS);
        }
        
        return $count;
    }
    
    /**
     * Get total generated posts (with caching)
     */
    private function get_total_generated_posts() {
        $cache_key = 'taics_total_generated_posts';
        $count = wp_cache_get($cache_key, self::CACHE_GROUP);
        
        if (false === $count) {
            // Use WordPress post query instead of direct database query
            $generated_posts = get_posts(array(
                'meta_key' => '_taics_generated',
                'meta_value' => '1',
                'post_status' => 'any',
                'posts_per_page' => -1,
                'fields' => 'ids',
                'no_found_rows' => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false
            ));
            
            $count = count($generated_posts);
            
            // Cache for 30 minutes
            wp_cache_set($cache_key, $count, self::CACHE_GROUP, 30 * MINUTE_IN_SECONDS);
        }
        
        return $count;
    }
    
    /**
     * Get last generation date (with caching)
     */
    private function get_last_generation_date() {
        $cache_key = 'taics_last_generation_date';
        $date = wp_cache_get($cache_key, self::CACHE_GROUP);
        
        if (false === $date) {
            // Use WordPress post query instead of direct database query
            $recent_posts = get_posts(array(
                'meta_key' => '_taics_generation_date',
                'posts_per_page' => 1,
                'orderby' => 'meta_value',
                'order' => 'DESC',
                'post_status' => 'any',
                'fields' => 'ids',
                'no_found_rows' => true,
                'update_post_term_cache' => false
            ));
            
            if (!empty($recent_posts)) {
                $date = get_post_meta($recent_posts[0], '_taics_generation_date', true);
            } else {
                $date = '';
            }
            
            // Cache for 15 minutes
            wp_cache_set($cache_key, $date, self::CACHE_GROUP, 15 * MINUTE_IN_SECONDS);
        }
        
        return $date;
    }
    
    /**
     * Clean up old data (using WordPress functions)
     */
    public function cleanup_old_data($days = 90) {
        $date_threshold = gmdate('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        // Get trashed posts older than threshold with generation metadata
        $old_posts = get_posts(array(
            'meta_key' => '_taics_generation_date',
            'meta_value' => $date_threshold,
            'meta_compare' => '<',
            'post_status' => 'trash',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false
        ));
        
        // Clean up metadata for old trashed posts
        foreach ($old_posts as $post_id) {
                    delete_post_meta($post_id, '_taics_generated');
        delete_post_meta($post_id, '_taics_generation_date');
        delete_post_meta($post_id, '_taics_provider');
        delete_post_meta($post_id, '_taics_settings');
        }
        
        // Clear related caches
        wp_cache_delete('taics_total_generated_posts', self::CACHE_GROUP);
        wp_cache_delete('taics_last_generation_date', self::CACHE_GROUP);
        
        return true;
    }
    
    /**
     * Clear all plugin caches
     */
    public function clear_cache() {
        wp_cache_delete('taics_total_users_count', self::CACHE_GROUP);
        wp_cache_delete('taics_total_generated_posts', self::CACHE_GROUP);
        wp_cache_delete('taics_last_generation_date', self::CACHE_GROUP);
        
        return true;
    }
}