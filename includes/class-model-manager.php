<?php
/**
 * TAICS Model Manager - central model catalog (single source of truth)
 *
 * Curated text models for articles, newest first, plus one older model that is
 * known to work ("proven") where the provider has one. Last checked 2026-11-29.
 * The Joomla component uses the same list (Helper/ModelCatalog.php).
 *
 * RETIRED maps model IDs that providers shut down to their replacement, so
 * profiles saved with an old ID keep generating instead of failing.
 *
 * With an API key, get_dynamic_models() asks the provider for its live list
 * and keeps text models only, so the list cannot go stale.
 *
 * @package TAICS_Content_Assistant
 * @version 6.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Model_Manager {

    const LAST_CHECKED = '2026-11-29';

    private static $models = array(
        'demo' => array(
            array('id' => 'enhanced-demo-v2', 'name' => 'Enhanced Demo v2.0'),
        ),
        'openai' => array(
            array('id' => 'gpt-6-luna', 'name' => 'GPT-6 Luna (Recommended, fast)'),
            array('id' => 'gpt-6-sol', 'name' => 'GPT-6 Sol'),
            array('id' => 'gpt-6-astra', 'name' => 'GPT-6 Astra (Best quality)'),
            array('id' => 'gpt-5.6-luna', 'name' => 'GPT-5.6 Luna (Proven)'),
        ),
        'anthropic' => array(
            array('id' => 'claude-sonnet-5-5', 'name' => 'Claude Sonnet 5.5 (Recommended)'),
            array('id' => 'claude-haiku-5-5', 'name' => 'Claude Haiku 5.5 (Fast, cheapest)'),
            array('id' => 'claude-opus-5-5', 'name' => 'Claude Opus 5.5 (Best quality)'),
            array('id' => 'claude-fable-5-2', 'name' => 'Claude Fable 5.2 (Most capable)'),
            array('id' => 'claude-sonnet-4-6', 'name' => 'Claude Sonnet 4.6 (Proven)'),
        ),
        'google' => array(
            array('id' => 'gemini-3.8-flash', 'name' => 'Gemini 3.8 Flash (Recommended)'),
            array('id' => 'gemini-4-argon', 'name' => 'Gemini 4 Argon (Newest, best quality)'),
            array('id' => 'gemini-3.5-flash-lite', 'name' => 'Gemini 3.5 Flash-Lite (Fast, cheapest)'),
            array('id' => 'gemini-3.6-flash', 'name' => 'Gemini 3.6 Flash (Proven)'),
        ),
        'deepseek' => array(
            array('id' => 'deepseek-flash', 'name' => 'DeepSeek Flash V4.1 (Recommended)'),
            array('id' => 'deepseek-v4-pro', 'name' => 'DeepSeek V4 Pro (Best quality)'),
            array('id' => 'deepseek-v4-flash', 'name' => 'DeepSeek V4 Flash (Proven)'),
        ),
        'cohere' => array(
            array('id' => 'command-a-plus-05-2026', 'name' => 'Command A+ (Recommended)'),
            array('id' => 'command-a-03-2025', 'name' => 'Command A (Proven)'),
        ),
        'groq' => array(
            array('id' => 'openai/gpt-oss-120b', 'name' => 'GPT-OSS 120B (Recommended)'),
            array('id' => 'openai/gpt-oss-20b', 'name' => 'GPT-OSS 20B (Fast)'),
        ),
        'huggingface' => array(
            array('id' => 'openai/gpt-oss-120b', 'name' => 'GPT-OSS 120B (Recommended)'),
            array('id' => 'meta-llama/Llama-3.3-70B-Instruct', 'name' => 'Llama 3.3 70B Instruct (Proven)'),
        ),
        'together' => array(
            array('id' => 'openai/gpt-oss-120b', 'name' => 'GPT-OSS 120B (Recommended)'),
            array('id' => 'meta-llama/Llama-3.3-70B-Instruct-Turbo', 'name' => 'Llama 3.3 70B Turbo (Proven)'),
        ),
        'mistral' => array(
            array('id' => 'mistral-large-latest', 'name' => 'Mistral Large (Recommended, newest)'),
            array('id' => 'mistral-medium-latest', 'name' => 'Mistral Medium'),
            array('id' => 'mistral-small-latest', 'name' => 'Mistral Small (Fast, cheapest)'),
        ),
        'glm' => array(
            array('id' => 'glm-5.1', 'name' => 'GLM-5.1 (Recommended)'),
            array('id' => 'glm-5', 'name' => 'GLM-5'),
            array('id' => 'glm-4-flash', 'name' => 'GLM-4 Flash (Fast, free tier)'),
        ),
    );

    /** Model IDs that are not offered any more => replacement. */
    private static $retired = array(
        'gpt-4o' => 'gpt-6-luna',
        'gpt-4o-mini' => 'gpt-6-luna',
        'gpt-5.6-terra' => 'gpt-6-luna',
        'gpt-5.6-sol' => 'gpt-6-sol',
        'gpt-5.5' => 'gpt-6-luna',
        'gpt-5.4' => 'gpt-6-luna',
        'gpt-5.4-mini' => 'gpt-6-luna',
        'deepseek-chat' => 'deepseek-flash',
        'deepseek-reasoner' => 'deepseek-v4-pro',
        'gemini-3.5-flash' => 'gemini-3.8-flash',
        'gemini-3.7-flash' => 'gemini-3.8-flash',
        'gemini-3-pro-preview' => 'gemini-4-argon',
        'gemini-3.1-pro-preview' => 'gemini-4-argon',
        'gemini-2.5-pro' => 'gemini-3.8-flash',
        'gemini-2.5-flash' => 'gemini-3.8-flash',
        'gemini-3.1-flash-lite' => 'gemini-3.5-flash-lite',
        'llama-3.3-70b-versatile' => 'openai/gpt-oss-120b',
        'llama-3.1-8b-instant' => 'openai/gpt-oss-20b',
        'mixtral-8x7b-32768' => 'openai/gpt-oss-20b',
        'mistral-large-2512' => 'mistral-large-latest',
        'mistral-large-2411' => 'mistral-large-latest',
        'ministral-14b-2512' => 'mistral-small-latest',
        'grok-3' => 'grok-4.7',
        'grok-4-0709' => 'grok-4.7',
        'grok-4-fast' => 'grok-4.7',
        'grok-4-fast-non-reasoning' => 'grok-4.7',
        'grok-4-1-fast' => 'grok-4.7',
        'command-r-plus' => 'command-a-plus-05-2026',
        'command-r' => 'command-a-plus-05-2026',
        'command-r-plus-08-2024' => 'command-a-plus-05-2026',
        'claude-opus-5' => 'claude-opus-5-5',
        'claude-sonnet-5' => 'claude-sonnet-5-5',
        'claude-fable-5' => 'claude-fable-5-2',
        'claude-opus-4-8' => 'claude-opus-5-5',
        'claude-haiku-4-5-20251001' => 'claude-haiku-5-5',
        'moonshotai/Kimi-K2.5' => 'openai/gpt-oss-120b',
        'Qwen/Qwen3.7-Max' => 'openai/gpt-oss-120b',
        'mistralai/Mistral-7B-Instruct-v0.3' => 'openai/gpt-oss-120b',
        'HuggingFaceH4/zephyr-7b-beta' => 'openai/gpt-oss-120b',
        'glm-5-turbo' => 'glm-5.1',
    );

    /**
     * Curated catalog only. The provider's full list holds hundreds of old,
     * image, audio and code models that cannot write an article.
     */
    public static function get_models($provider, $api_key = '', $force_refresh = false) {
        return self::get_hardcoded_models($provider);
    }

    /** Other catalog models of the provider, tried when the chosen one fails. */
    public static function alternatives($provider, $model) {
        $ids = array();
        foreach (self::get_hardcoded_models($provider) as $row) {
            $ids[] = $row['id'];
        }
        $proven = array_pop($ids);
        array_unshift($ids, $proven);
        $out = array();
        foreach ($ids as $id) {
            if ($id !== null && $id !== $model) {
                $out[] = $id;
            }
        }
        return $out;
    }

    public static function get_hardcoded_models($provider) {
        return isset(self::$models[$provider]) ? self::$models[$provider] : array();
    }

    public static function default_model($provider) {
        return isset(self::$models[$provider][0]['id']) ? self::$models[$provider][0]['id'] : '';
    }

    /**
     * Replacement for a retired model ID; any other ID is returned unchanged (v6.0.2).
     */
    public static function migrate($model, $provider = '') {
        $model = trim((string) $model);
        if ($model === '' && $provider !== '') {
            return self::default_model($provider);
        }
        return isset(self::$retired[$model]) ? self::$retired[$model] : $model;
    }

    public static function clear_cache($provider = null) {
        if ($provider) {
            delete_transient('taics_models_' . sanitize_key($provider));
            return;
        }
        foreach (array_keys(self::$models) as $key) {
            delete_transient('taics_models_' . sanitize_key($key));
        }
    }

    public static function get_cache_expiration($provider) {
        return false;
    }

    public static function get_all_models() {
        return self::$models;
    }

    /**
     * Live model list for this key, text models only; curated ones first.
     */
    public static function get_dynamic_models($provider, $api_key = '') {
        if (empty($api_key) || $provider === 'demo') {
            return self::get_hardcoded_models($provider);
        }
        if (!class_exists('TAICS_HTTP_Transport')) {
            require_once plugin_dir_path(__FILE__) . 'class-http-transport.php';
        }

        $bearer = array('Authorization' => 'Bearer ' . $api_key);
        $configs = array(
            'openai' => array('https://api.openai.com/v1/models', $bearer),
            'anthropic' => array('https://api.anthropic.com/v1/models?limit=100', array('x-api-key' => $api_key, 'anthropic-version' => '2023-06-01')),
            'google' => array('https://generativelanguage.googleapis.com/v1beta/models?pageSize=200', array('x-goog-api-key' => $api_key)),
            'deepseek' => array('https://api.deepseek.com/models', $bearer),
            'cohere' => array('https://api.cohere.com/v1/models?endpoint=chat&page_size=100', $bearer),
            'groq' => array('https://api.groq.com/openai/v1/models', $bearer),
            'together' => array('https://api.together.xyz/v1/models', $bearer),
            'mistral' => array('https://api.mistral.ai/v1/models', $bearer),
            'huggingface' => array('https://router.huggingface.co/v1/models', $bearer),
            'glm' => array('https://open.bigmodel.cn/api/paas/v4/models', $bearer),
        );
        if (empty($configs[$provider])) {
            return self::get_hardcoded_models($provider);
        }

        try {
            $response = TAICS_HTTP_Transport::get($configs[$provider][0], $configs[$provider][1], 20);
            $data = TAICS_HTTP_Transport::decode_json_response($response, ucfirst($provider));
        } catch (Exception $e) {
            return self::get_hardcoded_models($provider);
        }

        $items = array();
        if (isset($data['data']) && is_array($data['data'])) {
            $items = $data['data'];
        } elseif (isset($data['models']) && is_array($data['models'])) {
            $items = $data['models'];
        } elseif (is_array($data) && isset($data[0])) {
            $items = $data;
        }

        $ids = array();
        foreach ($items as $row) {
            $id = (string) (isset($row['id']) ? $row['id'] : (isset($row['name']) ? $row['name'] : ''));
            if ($provider === 'google') {
                $id = preg_replace('#^models/#', '', $id);
                if (empty($row['supportedGenerationMethods']) || !in_array('generateContent', (array) $row['supportedGenerationMethods'], true)) {
                    continue;
                }
            }
            if ($provider === 'together' && isset($row['type']) && $row['type'] !== 'chat') {
                continue;
            }
            if ($id !== '' && self::is_text_model($id)) {
                $ids[$id] = true;
            }
        }
        if (empty($ids)) {
            return self::get_hardcoded_models($provider);
        }

        $models = array();
        foreach (self::get_hardcoded_models($provider) as $curated) {
            if (isset($ids[$curated['id']])) {
                $models[] = $curated;
                unset($ids[$curated['id']]);
            }
        }
        $others = array_keys($ids);
        sort($others, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($others as $id) {
            $models[] = array('id' => $id, 'name' => $id);
        }

        return $models;
    }

    /**
     * False for embedding, speech, image, moderation, code-only and similar models.
     */
    public static function is_text_model($id) {
        return !preg_match('/(embed|whisper|tts|transcri|audio|speech|realtime|image|dall-e|imagen|veo|moderation|guard|safeguard|rerank|ocr|search|computer-use|codex|coder|code-|-code|devstral|codestral|babbage|davinci|aqa|learnlm|live|native-audio|sora|clip|bge|sentence|nomic|flux|stable-diffusion|lyria|orpheus|playai|distil|compound)/i', (string) $id);
    }
}
