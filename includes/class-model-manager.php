<?php
/**
 * TAICS Model Manager - Dynamic Model Fetching and Caching
 *
 * Handles dynamic fetching of AI models from providers with 24-hour caching
 *
 * @package TAICS_Content_Assistant
 * @version 3.5.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Model_Manager {

    const CACHE_KEY_PREFIX = 'taics_models_';
    const CACHE_DURATION = 86400; // 24 hours in seconds

    /**
     * Get available models for a provider
     * Uses cache if available, otherwise fetches from API
     *
     * @param string $provider Provider name (openai, anthropic, google, deepseek, cohere)
     * @param string $api_key API key for the provider
     * @param bool $force_refresh Force fetch from API, bypass cache
     * @return array List of available models
     */
    public static function get_models($provider, $api_key, $force_refresh = false) {
        if (empty($provider) || empty($api_key)) {
            return array();
        }

        // Generate cache key
        $cache_key = self::CACHE_KEY_PREFIX . sanitize_text_field($provider);

        // Try to get from cache if not forcing refresh
        if (!$force_refresh) {
            $cached_models = get_transient($cache_key);
            if ($cached_models !== false) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log('TAICS: Models loaded from cache for provider: ' . esc_html($provider));
                }
                return $cached_models;
            }
        }

        // If we get here, need to fetch from provider
        $models = self::fetch_from_provider($provider, $api_key);

        // Cache the results if we got models
        if (!empty($models)) {
            set_transient($cache_key, $models, self::CACHE_DURATION);
        }

        return $models;
    }

    /**
     * Fetch models directly from provider API
     *
     * @param string $provider Provider name
     * @param string $api_key API key for the provider
     * @return array List of models from API
     */
    private static function fetch_from_provider($provider, $api_key) {
        require_once plugin_dir_path(__FILE__) . 'class-ai-providers.php';

        $models = array();

        switch ($provider) {
            case 'openai':
                $models = TAICS_Provider_Openai::get_available_models($api_key);
                break;

            case 'anthropic':
                $models = TAICS_Provider_Anthropic::get_available_models($api_key);
                break;

            case 'google':
                $models = TAICS_Provider_Google::get_available_models($api_key);
                break;

            case 'deepseek':
                $models = TAICS_Provider_Deepseek::get_available_models($api_key);
                break;

            case 'cohere':
                $models = TAICS_Provider_Cohere::get_available_models($api_key);
                break;

            // v3.5.0: New providers
            case 'groq':
                $models = TAICS_Provider_Groq::get_available_models($api_key);
                break;

            case 'together':
                $models = TAICS_Provider_Together::get_available_models($api_key);
                break;

            case 'mistral':
                $models = TAICS_Provider_Mistral::get_available_models($api_key);
                break;

            default:
                return array();
        }

        if (defined('WP_DEBUG') && WP_DEBUG) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log('TAICS: Models fetched from provider API for: ' . esc_html($provider) . ' (Count: ' . count($models) . ')');
        }

        return $models;
    }

    /**
     * Clear cache for a provider
     *
     * @param string $provider Provider name (null for all)
     */
    public static function clear_cache($provider = null) {
        if ($provider === null) {
            // Clear all provider caches
            $providers = array('openai', 'anthropic', 'google', 'deepseek', 'cohere');
            foreach ($providers as $prov) {
                delete_transient(self::CACHE_KEY_PREFIX . $prov);
            }
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: All model caches cleared');
            }
        } else {
            delete_transient(self::CACHE_KEY_PREFIX . sanitize_text_field($provider));
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Cache cleared for provider: ' . esc_html($provider));
            }
        }
    }

    /**
     * Get cache expiration time for a provider
     *
     * @param string $provider Provider name
     * @return int|false Unix timestamp when cache expires, or false if no cache
     */
    public static function get_cache_expiration($provider) {
        $cache_key = self::CACHE_KEY_PREFIX . sanitize_text_field($provider);

        // Check if transient exists
        if (get_transient($cache_key) === false) {
            return false;
        }

        // Get transient expiration time
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $expiration = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
                '_transient_timeout_' . $cache_key
            )
        );

        return $expiration ? intval($expiration) : false;
    }
}
