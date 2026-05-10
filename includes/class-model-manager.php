<?php
/**
 * TAICS Model Manager - Hardcoded Model Lists
 *
 * Provides hardcoded lists of AI models for each provider
 * No online API calls - models are maintained manually
 *
 * @package TAICS_Content_Assistant
 * @version 4.2.0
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
                    array('id' => 'gpt-5.5', 'name' => 'GPT-5.5'),
                    array('id' => 'gpt-5.4', 'name' => 'GPT-5.4'),
                    array('id' => 'gpt-5.4-pro', 'name' => 'GPT-5.4 Pro'),
                    array('id' => 'gpt-5.4-mini', 'name' => 'GPT-5.4 Mini'),
                    array('id' => 'gpt-5.2', 'name' => 'GPT-5.2'),
                    array('id' => 'gpt-5.2-pro', 'name' => 'GPT-5.2 Pro'),
                    array('id' => 'gpt-5.2-mini', 'name' => 'GPT-5.2 Mini'),
                    array('id' => 'gpt-5.1', 'name' => 'GPT-5.1'),
                    array('id' => 'gpt-5.1-pro', 'name' => 'GPT-5.1 Pro'),
                    array('id' => 'gpt-5.1-mini', 'name' => 'GPT-5.1 Mini'),
                    array('id' => 'o3-pro', 'name' => 'o3-pro (Reasoning)'),
                    array('id' => 'o3-mini', 'name' => 'o3-mini (Reasoning)'),
                    array('id' => 'o1-pro', 'name' => 'o1-pro (Reasoning)'),
                    array('id' => 'gpt-4o-mini', 'name' => 'GPT-4o Mini'),
                );
                break;

            case 'anthropic':
                $models = array(
                    array('id' => 'claude-opus-4-7', 'name' => 'Claude Opus 4.7'),
                    array('id' => 'claude-sonnet-4-6', 'name' => 'Claude Sonnet 4.6'),
                    array('id' => 'claude-haiku-4-5-20251001', 'name' => 'Claude Haiku 4.5'),
                    array('id' => 'claude-3-7-sonnet-20250219', 'name' => 'Claude 3.7 Sonnet'),
                    array('id' => 'claude-3-5-sonnet-20241022', 'name' => 'Claude 3.5 Sonnet'),
                    array('id' => 'claude-3-5-haiku-20241022', 'name' => 'Claude 3.5 Haiku'),
                    array('id' => 'claude-3-opus-20240229', 'name' => 'Claude 3 Opus'),
                    array('id' => 'claude-3-sonnet-20240229', 'name' => 'Claude 3 Sonnet'),
                    array('id' => 'claude-3-haiku-20240307', 'name' => 'Claude 3 Haiku'),
                );
                break;

            case 'google':
                $models = array(
                    array('id' => 'gemini-3.1-pro-preview', 'name' => 'Gemini 3.1 Pro (Preview)'),
                    array('id' => 'gemini-3.1-flash-lite', 'name' => 'Gemini 3.1 Flash-Lite'),
                    array('id' => 'gemini-3-flash', 'name' => 'Gemini 3 Flash'),
                    array('id' => 'gemini-3-pro', 'name' => 'Gemini 3 Pro (deprecated Mar 2026)'),
                    array('id' => 'gemini-3-flash-lite', 'name' => 'Gemini 3 Flash-Lite'),
                    array('id' => 'gemini-2.5-pro', 'name' => 'Gemini 2.5 Pro'),
                    array('id' => 'gemini-2.5-flash', 'name' => 'Gemini 2.5 Flash'),
                    array('id' => 'gemini-2.0-pro', 'name' => 'Gemini 2.0 Pro'),
                    array('id' => 'gemini-2.0-flash', 'name' => 'Gemini 2.0 Flash'),
                    array('id' => 'gemini-2.0-flash-lite', 'name' => 'Gemini 2.0 Flash-Lite'),
                    array('id' => 'gemini-1.5-pro', 'name' => 'Gemini 1.5 Pro'),
                    array('id' => 'gemini-1.5-flash', 'name' => 'Gemini 1.5 Flash'),
                );
                break;

            case 'deepseek':
                $models = array(
                    array('id' => 'deepseek-v4-pro', 'name' => 'DeepSeek V4 Pro'),
                    array('id' => 'deepseek-v4-flash', 'name' => 'DeepSeek V4 Flash'),
                    array('id' => 'deepseek-v3.2', 'name' => 'DeepSeek V3.2'),
                    array('id' => 'deepseek-v3', 'name' => 'DeepSeek V3'),
                    array('id' => 'deepseek-r1', 'name' => 'DeepSeek R1 (Reasoning)'),
                    array('id' => 'deepseek-reasoner', 'name' => 'DeepSeek Reasoner'),
                    array('id' => 'deepseek-chat', 'name' => 'DeepSeek Chat'),
                );
                break;

            case 'cohere':
                $models = array(
                    array('id' => 'command-a-03-2025', 'name' => 'Command A 03-2025'),
                    array('id' => 'command-r-plus-08-2024', 'name' => 'Command R+ 08-2024'),
                    array('id' => 'command-r-08-2024', 'name' => 'Command R 08-2024'),
                    array('id' => 'command-r', 'name' => 'Command R'),
                    array('id' => 'command-light', 'name' => 'Command Light'),
                    array('id' => 'command-nightly', 'name' => 'Command Nightly'),
                );
                break;

            case 'groq':
                $models = array(
                    array('id' => 'meta-llama/llama-4-scout-17b-16e-instruct', 'name' => 'Llama 4 Scout 17B'),
                    array('id' => 'meta-llama/llama-4-maverick-17b-128e-instruct', 'name' => 'Llama 4 Maverick 17B (deprecated)'),
                    array('id' => 'llama-3.3-70b-versatile', 'name' => 'Llama 3.3 70B Versatile'),
                    array('id' => 'llama-3.3-70b-specdec', 'name' => 'Llama 3.3 70B SpecDec'),
                    array('id' => 'llama-3.1-8b-instant', 'name' => 'Llama 3.1 8B Instant'),
                    array('id' => 'gemma2-9b-it', 'name' => 'Gemma 2 9B IT'),
                    array('id' => 'qwen-2.5-72b', 'name' => 'Qwen 2.5 72B'),
                    array('id' => 'mixtral-8x7b-32768', 'name' => 'Mixtral 8x7B'),
                );
                break;

            case 'together':
                $models = array(
                    array('id' => 'meta-llama/Llama-4-Maverick-17B-Instruct', 'name' => 'Llama 4 Maverick 17B Instruct'),
                    array('id' => 'meta-llama/Llama-4-Scout-17B-Instruct', 'name' => 'Llama 4 Scout 17B Instruct'),
                    array('id' => 'meta-llama/Llama-3.3-70B-Instruct-Turbo', 'name' => 'Llama 3.3 70B Turbo'),
                    array('id' => 'nvidia/Llama-3.1-Nemotron-70B-Instruct', 'name' => 'Llama 3.1 Nemotron 70B'),
                    array('id' => 'deepseek-ai/DeepSeek-V3', 'name' => 'DeepSeek V3'),
                    array('id' => 'Qwen/Qwen3-72B-Instruct', 'name' => 'Qwen 3 72B'),
                    array('id' => 'Qwen/Qwen2.5-7B-Instruct', 'name' => 'Qwen 2.5 7B'),
                    array('id' => 'mistralai/Mixtral-8x22B-Instruct-v0.1', 'name' => 'Mixtral 8x22B'),
                    array('id' => 'mistralai/Mistral-7B-Instruct-v0.3', 'name' => 'Mistral 7B v0.3'),
                    array('id' => 'databricks/dbrx-instruct', 'name' => 'DBRX Instruct'),
                );
                break;

            case 'mistral':
                $models = array(
                    array('id' => 'mistral-large-2512', 'name' => 'Mistral Large 3 (2512)'),
                    array('id' => 'mistral-large-latest', 'name' => 'Mistral Large Latest'),
                    array('id' => 'mistral-large-2411', 'name' => 'Mistral Large 2411'),
                    array('id' => 'ministral-14b-2512', 'name' => 'Ministral 14B (2512)'),
                    array('id' => 'ministral-8b-2512', 'name' => 'Ministral 8B (2512)'),
                    array('id' => 'ministral-3b-2512', 'name' => 'Ministral 3B (2512)'),
                    array('id' => 'codestral-2501', 'name' => 'Codestral 2501'),
                    array('id' => 'ministral-8b-latest', 'name' => 'Ministral 8B Latest'),
                    array('id' => 'ministral-3b-latest', 'name' => 'Ministral 3B Latest'),
                    array('id' => 'open-mistral-nemo', 'name' => 'Open Mistral Nemo'),
                    array('id' => 'mistral-small-latest', 'name' => 'Mistral Small Latest'),
                );
                break;

            case 'glm':
                $models = array(
                    array('id' => 'glm-5.1', 'name' => 'GLM-5.1'),
                    array('id' => 'glm-5-turbo', 'name' => 'GLM-5 Turbo'),
                    array('id' => 'glm-5-pro', 'name' => 'GLM-5 Pro'),
                    array('id' => 'glm-5-flash', 'name' => 'GLM-5 Flash'),
                    array('id' => 'glm-4.7-plus', 'name' => 'GLM-4.7 Plus'),
                    array('id' => 'glm-4-plus', 'name' => 'GLM-4 Plus'),
                    array('id' => 'glm-4-air', 'name' => 'GLM-4 Air'),
                    array('id' => 'glm-4-airx', 'name' => 'GLM-4 AirX'),
                    array('id' => 'glm-4-flash', 'name' => 'GLM-4 Flash'),
                    array('id' => 'glm-4-flashx', 'name' => 'GLM-4 FlashX'),
                    array('id' => 'glm-4-long', 'name' => 'GLM-4 Long'),
                    array('id' => 'glm-z1-air', 'name' => 'GLM-Z1 Air (Reasoning)'),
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
        $providers = array('demo', 'openai', 'anthropic', 'google', 'deepseek', 'cohere', 'groq', 'together', 'mistral', 'glm');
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
