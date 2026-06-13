<?php
/**
 * TAICS Model Manager - Hardcoded Model Lists
 *
 * Provides hardcoded lists of AI models for each provider
 * No online API calls - models are maintained manually
 *
 * @package TAICS_Content_Assistant
 * @version 4.8.6
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Model_Manager {

    /**
     * Get available models for a provider (hardcoded lists)
     *
     * @param string $provider Provider name
     * @param string $api_key API key (not used, kept for compatibility)
     * @param bool $force_refresh Force refresh (not used, kept for compatibility)
     * @return array List of available models
     */
    public static function get_models($provider, $api_key = '', $force_refresh = false) {
        return self::get_hardcoded_models($provider);
    }

    /**
     * Get hardcoded models for a provider
     *
     * @param string $provider Provider name
     * @return array List of models
     */
    public static function get_hardcoded_models($provider) {
        $models = array();

        switch ($provider) {
            case 'demo':
                $models = array(
                    array('id' => 'enhanced-demo-v2', 'name' => 'Enhanced Demo v2.0')
                );
                break;

            case 'openai':
                $models = array(
                    array('id' => 'gpt-4o-mini', 'name' => 'GPT-4o Mini'),
                    array('id' => 'gpt-5.5', 'name' => 'GPT-5.5'),
                    array('id' => 'gpt-5.4', 'name' => 'GPT-5.4'),
                    array('id' => 'gpt-5.4-mini', 'name' => 'GPT-5.4 Mini'),
                );
                break;

            case 'anthropic':
                $models = array(
                    array('id' => 'claude-sonnet-4-6', 'name' => 'Claude Sonnet 4.6'),
                    array('id' => 'claude-opus-4-8', 'name' => 'Claude Opus 4.8'),
                    array('id' => 'claude-haiku-4-5-20251001', 'name' => 'Claude Haiku 4.5'),
                );
                break;

            case 'google':
                $models = array(
                    array('id' => 'gemini-2.5-flash', 'name' => 'Gemini 2.5 Flash'),
                    array('id' => 'gemini-3.5-flash', 'name' => 'Gemini 3.5 Flash'),
                    array('id' => 'gemini-2.5-flash-lite', 'name' => 'Gemini 2.5 Flash-Lite'),
                    array('id' => 'gemini-2.5-pro', 'name' => 'Gemini 2.5 Pro'),
                );
                break;

            case 'deepseek':
                $models = array(
                    array('id' => 'deepseek-chat', 'name' => 'DeepSeek Chat'),
                );
                break;

            case 'cohere':
                $models = array(
                    array('id' => 'command-a-03-2025', 'name' => 'Command A 03-2025'),
                    array('id' => 'command-r', 'name' => 'Command R'),
                    array('id' => 'command-r-plus', 'name' => 'Command R+'),
                );
                break;

            case 'together':
                $models = array(
                    array('id' => 'meta-llama/Llama-3.3-70B-Instruct-Turbo', 'name' => 'Llama 3.3 70B Turbo'),
                    array('id' => 'Qwen/Qwen3.7-Max', 'name' => 'Qwen 3.7 Max'),
                );
                break;

            case 'mistral':
                $models = array(
                    array('id' => 'mistral-large-2512', 'name' => 'Mistral Large 3 (2512)'),
                    array('id' => 'mistral-large-latest', 'name' => 'Mistral Large Latest'),
                    array('id' => 'ministral-14b-2512', 'name' => 'Ministral 14B (2512)'),
                    array('id' => 'mistral-small-latest', 'name' => 'Mistral Small Latest'),
                );
                break;

            default:
                return array();
        }

        return $models;
    }

    /**
     * Clear cache (kept for compatibility, does nothing now)
     *
     * @param string $provider Provider name (null for all)
     */
    public static function clear_cache($provider = null) {
        // No longer using cache - hardcoded models only
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log('TAICS: clear_cache called but not using cache anymore (hardcoded models)');
        }
    }

    /**
     * Get cache expiration time (kept for compatibility, always returns false)
     *
     * @param string $provider Provider name
     * @return int|false Always returns false (no cache)
     */
    public static function get_cache_expiration($provider) {
        return false;
    }

    /**
     * Get all models for all providers
     *
     * @return array All models grouped by provider
     */
    public static function get_all_models() {
        $providers = array('demo', 'openai', 'anthropic', 'google', 'deepseek', 'cohere', 'together', 'mistral');
        $all_models = array();

        foreach ($providers as $provider) {
            $all_models[$provider] = self::get_hardcoded_models($provider);
        }

        return $all_models;
    }


    /**
     * v4.1.5: Fetch models dynamically from provider API
     * Falls back to hardcoded models if API call fails
     *
     * @param string $provider Provider name
     * @param string $api_key API key for the provider
     * @return array List of models
     */
    public static function get_dynamic_models($provider, $api_key = '') {
        if (empty($api_key) || $provider === 'demo') {
            return self::get_hardcoded_models($provider);
        }

        $models = array();

        switch ($provider) {
            case 'openai':
                $models = self::fetch_provider_models(
                    'https://api.openai.com/v1/models',
                    $api_key,
                    array('Authorization: Bearer ' . $api_key),
                    function($data) {
                        $models = array();
                        if (isset($data['data']) && is_array($data['data'])) {
                            foreach ($data['data'] as $model) {
                                if (isset($model['id'])) {
                                    $id = $model['id'];
                                    if (strpos($id, 'gpt') !== false || strpos($id, 'o1') !== false || strpos($id, 'o3') !== false) {
                                        $models[] = array('id' => $id, 'name' => $id);
                                    }
                                }
                            }
                        }
                        return $models;
                    }
                );
                break;

            case 'deepseek':
                $models = self::fetch_provider_models(
                    'https://api.deepseek.com/models',
                    $api_key,
                    array('Authorization: Bearer ' . $api_key),
                    function($data) {
                        $models = array();
                        if (isset($data['data']) && is_array($data['data'])) {
                            foreach ($data['data'] as $model) {
                                if (isset($model['id'])) {
                                    $models[] = array('id' => $model['id'], 'name' => $model['id']);
                                }
                            }
                        }
                        return $models;
                    }
                );
                break;

            case 'groq':
                $models = self::fetch_provider_models(
                    'https://api.groq.com/openai/v1/models',
                    $api_key,
                    array('Authorization: Bearer ' . $api_key),
                    function($data) {
                        $models = array();
                        if (isset($data['data']) && is_array($data['data'])) {
                            foreach ($data['data'] as $model) {
                                if (isset($model['id'])) {
                                    $models[] = array('id' => $model['id'], 'name' => $model['id']);
                                }
                            }
                        }
                        return $models;
                    }
                );
                break;

            case 'mistral':
                $models = self::fetch_provider_models(
                    'https://api.mistral.ai/v1/models',
                    $api_key,
                    array('Authorization: Bearer ' . $api_key),
                    function($data) {
                        $models = array();
                        if (isset($data['data']) && is_array($data['data'])) {
                            foreach ($data['data'] as $model) {
                                if (isset($model['id'])) {
                                    $models[] = array('id' => $model['id'], 'name' => $model['id']);
                                }
                            }
                        }
                        return $models;
                    }
                );
                break;

            default:
                return self::get_hardcoded_models($provider);
        }

        if (empty($models)) {
            return self::get_hardcoded_models($provider);
        }

        return $models;
    }

    /**
     * v4.1.5: Generic model fetcher using wp_remote_get
     *
     * @param string $url API endpoint URL
     * @param string $api_key API key
     * @param array $headers Request headers
     * @param callable $parser Function to parse response data into models array
     * @return array List of models or empty array on failure
     */
    private static function fetch_provider_models($url, $api_key, $headers, $parser) {
        $response = wp_remote_get($url, array(
            'headers' => $headers,
            'timeout' => 10,
        ));

        if (is_wp_error($response)) {
            return array();
        }

        $http_code = wp_remote_retrieve_response_code($response);
        if ($http_code !== 200) {
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (empty($data) || !is_array($data)) {
            return array();
        }

        return call_user_func($parser, $data);
    }

}
