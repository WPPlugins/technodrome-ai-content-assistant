<?php
/**
 * TAICS Model Manager - Central Model Catalog
 *
 * @package TAICS_Content_Assistant
 * @version 4.9.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Model_Manager {
    public static function get_models($provider, $api_key = '', $force_refresh = false) {
        if (!empty($api_key) && $force_refresh) {
            $dynamic = self::get_dynamic_models($provider, $api_key);
            if (!empty($dynamic)) {
                return $dynamic;
            }
        }
        return self::get_hardcoded_models($provider);
    }

    public static function get_hardcoded_models($provider) {
        switch ($provider) {
            case 'demo':
                return array(array('id' => 'enhanced-demo-v2', 'name' => 'Enhanced Demo v2.0'));
            case 'openai':
                return array(
                    // v5.0.0: of the GPT-5.6 variants only Luna is offered - it is
                    // the cheapest and uses low reasoning effort, so it does not
                    // burn the token budget thinking before writing the article.
                    array('id' => 'gpt-5.6-luna', 'name' => 'GPT-5.6 Luna (Fast, cheapest)'),
                    array('id' => 'gpt-5.5', 'name' => 'GPT-5.5'),
                    array('id' => 'gpt-5.4', 'name' => 'GPT-5.4'),
                    array('id' => 'gpt-4o-mini', 'name' => 'GPT-4o Mini'),
                );
            case 'anthropic':
                return array(
                    // v5.0.0: Claude Opus 5 was missing from this list entirely
                    array('id' => 'claude-opus-5', 'name' => 'Claude Opus 5'),
                    array('id' => 'claude-sonnet-5', 'name' => 'Claude Sonnet 5'),
                    array('id' => 'claude-fable-5', 'name' => 'Claude Fable 5'),
                    array('id' => 'claude-opus-4-8', 'name' => 'Claude Opus 4.8'),
                    array('id' => 'claude-sonnet-4-6', 'name' => 'Claude Sonnet 4.6'),
                    array('id' => 'claude-haiku-4-5-20251001', 'name' => 'Claude Haiku 4.5'),
                );
            case 'google':
                return array(
                    array('id' => 'gemini-3.5-flash', 'name' => 'Gemini 3.5 Flash'),
                    array('id' => 'gemini-3.1-flash-lite', 'name' => 'Gemini 3.1 Flash-Lite'),
                    array('id' => 'gemini-2.5-flash', 'name' => 'Gemini 2.5 Flash'),
                    array('id' => 'gemini-2.5-pro', 'name' => 'Gemini 2.5 Pro'),
                );
            case 'deepseek':
                return array(
                    array('id' => 'deepseek-chat', 'name' => 'DeepSeek Chat'),
                    array('id' => 'deepseek-reasoner', 'name' => 'DeepSeek Reasoner'),
                );
            case 'cohere':
                return array(
                    array('id' => 'command-a-03-2025', 'name' => 'Command A 03-2025'),
                    array('id' => 'command-r-plus', 'name' => 'Command R+'),
                    array('id' => 'command-r', 'name' => 'Command R'),
                );
            case 'groq':
                return array(
                    array('id' => 'llama-3.3-70b-versatile', 'name' => 'Llama 3.3 70B Versatile'),
                    array('id' => 'llama-3.1-8b-instant', 'name' => 'Llama 3.1 8B Instant'),
                    array('id' => 'mixtral-8x7b-32768', 'name' => 'Mixtral 8x7B 32K'),
                );
            case 'huggingface':
                // v6.0.0: Hugging Face has no general model-list endpoint compatible
                // with the generic list check. Models are addressed as org/model
                // IDs and passed through to the Inference API.
                return array(
                    array('id' => 'mistralai/Mistral-7B-Instruct-v0.3', 'name' => 'Mistral 7B Instruct v0.3'),
                    array('id' => 'meta-llama/Llama-3.3-70B-Instruct', 'name' => 'Llama 3.3 70B Instruct'),
                    array('id' => 'HuggingFaceH4/zephyr-7b-beta', 'name' => 'Zephyr 7B Beta'),
                );
            case 'together':
                return array(
                    array('id' => 'meta-llama/Llama-3.3-70B-Instruct-Turbo', 'name' => 'Llama 3.3 70B Turbo'),
                    array('id' => 'Qwen/Qwen3.7-Max', 'name' => 'Qwen 3.7 Max'),
                );
            case 'mistral':
                return array(
                    array('id' => 'mistral-large-2512', 'name' => 'Mistral Large 3 (2512)'),
                    array('id' => 'mistral-large-latest', 'name' => 'Mistral Large Latest'),
                    array('id' => 'ministral-14b-2512', 'name' => 'Ministral 14B (2512)'),
                    array('id' => 'mistral-small-latest', 'name' => 'Mistral Small Latest'),
                );
            case 'glm':
                return array(
                    array('id' => 'glm-5.1', 'name' => 'GLM 5.1'),
                    array('id' => 'glm-5-turbo', 'name' => 'GLM 5 Turbo'),
                    array('id' => 'glm-4-flash', 'name' => 'GLM 4 Flash'),
                );
            default:
                return array();
        }
    }

    public static function clear_cache($provider = null) {
        if ($provider) {
            delete_transient('taics_models_' . sanitize_key($provider));
            return;
        }
        foreach (array_keys(self::get_all_models()) as $key) {
            delete_transient('taics_models_' . sanitize_key($key));
        }
    }

    public static function get_cache_expiration($provider) {
        return false;
    }

    public static function get_all_models() {
        $providers = array('demo', 'openai', 'anthropic', 'google', 'deepseek', 'cohere', 'groq', 'huggingface', 'together', 'mistral', 'glm');
        $all_models = array();
        foreach ($providers as $provider) {
            $all_models[$provider] = self::get_hardcoded_models($provider);
        }
        return $all_models;
    }

    public static function get_dynamic_models($provider, $api_key = '') {
        if (empty($api_key) || $provider === 'demo') {
            return self::get_hardcoded_models($provider);
        }
        if (!class_exists('TAICS_HTTP_Transport')) {
            require_once plugin_dir_path(__FILE__) . 'class-http-transport.php';
        }

        // v6.0.0: Hugging Face has no model-list endpoint compatible with the
        // generic check. Validate the key via whoami and serve catalog models.
        if ($provider === 'huggingface') {
            try {
                $whoami = TAICS_HTTP_Transport::get(
                    'https://huggingface.co/api/whoami',
                    array('Authorization' => 'Bearer ' . $api_key),
                    20
                );
                $whoami_data = TAICS_HTTP_Transport::decode_json_response($whoami, 'HuggingFace');
                if (empty($whoami_data) || (isset($whoami_data['error']) && !isset($whoami_data['name']) && !isset($whoami_data['id']))) {
                    return self::get_hardcoded_models($provider);
                }
            } catch (Exception $e) {
                return self::get_hardcoded_models($provider);
            }
            return self::get_hardcoded_models($provider);
        }

        $configs = array(
            'openai' => array('url' => 'https://api.openai.com/v1/models', 'headers' => array('Authorization' => 'Bearer ' . $api_key), 'filter' => 'openai'),
            'deepseek' => array('url' => 'https://api.deepseek.com/models', 'headers' => array('Authorization' => 'Bearer ' . $api_key), 'filter' => 'all'),
            'groq' => array('url' => 'https://api.groq.com/openai/v1/models', 'headers' => array('Authorization' => 'Bearer ' . $api_key), 'filter' => 'all'),
            'mistral' => array('url' => 'https://api.mistral.ai/v1/models', 'headers' => array('Authorization' => 'Bearer ' . $api_key), 'filter' => 'all'),
            'google' => array('url' => add_query_arg('key', rawurlencode($api_key), 'https://generativelanguage.googleapis.com/v1beta/models'), 'headers' => array(), 'filter' => 'google'),
        );
        if (empty($configs[$provider])) {
            return self::get_hardcoded_models($provider);
        }

        try {
            $response = TAICS_HTTP_Transport::get($configs[$provider]['url'], $configs[$provider]['headers'], 20);
            $data = TAICS_HTTP_Transport::decode_json_response($response, ucfirst($provider));
            $models = self::parse_model_response($provider, $data, $configs[$provider]['filter']);
            return !empty($models) ? $models : self::get_hardcoded_models($provider);
        } catch (Exception $e) {
            return self::get_hardcoded_models($provider);
        }
    }

    private static function parse_model_response($provider, array $data, $filter) {
        $items = isset($data['data']) && is_array($data['data']) ? $data['data'] : array();
        if ($provider === 'google' && isset($data['models']) && is_array($data['models'])) {
            $items = $data['models'];
        }
        $models = array();
        foreach ($items as $model) {
            $id = isset($model['id']) ? $model['id'] : (isset($model['name']) ? basename($model['name']) : '');
            if (!$id) {
                continue;
            }
            if ($filter === 'openai' && strpos($id, 'gpt') === false && strpos($id, 'o') !== 0) {
                continue;
            }
            if ($filter === 'google' && strpos($id, 'gemini') === false) {
                continue;
            }
            $models[] = array('id' => $id, 'name' => $id);
        }
        return $models;
    }
}
