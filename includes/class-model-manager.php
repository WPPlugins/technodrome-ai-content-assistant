<?php
/** Article models in order of preference. Live checks only narrow this list. */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Model_Manager {

    public const LAST_CHECKED = '2026-12-20';

    private static $models = [
        'demo' => [['id' => 'enhanced-demo-v2', 'name' => 'Enhanced Demo v2.0']],
        'openai' => [
            ['id' => 'gpt-6-luna', 'name' => 'GPT-6 Luna (Economy)'],
            ['id' => 'gpt-5.6-luna', 'name' => 'GPT-5.6 Luna (Earlier version)'],
        ],
        'anthropic' => [
            ['id' => 'claude-haiku-5-5', 'name' => 'Claude Haiku 5.5 (Economy)'],
            ['id' => 'claude-sonnet-5-5', 'name' => 'Claude Sonnet 5.5 (Higher cost)'],
        ],
        'google' => [
            ['id' => 'gemini-3.5-flash-lite', 'name' => 'Gemini 3.5 Flash-Lite (Economy)'],
            ['id' => 'gemini-3.6-flash', 'name' => 'Gemini 3.6 Flash'],
            ['id' => 'gemini-3.8-flash', 'name' => 'Gemini 3.8 Flash'],
        ],
        'deepseek' => [
            ['id' => 'deepseek-flash', 'name' => 'DeepSeek Flash'],
        ],
        'cohere' => [
            ['id' => 'command-r7b-12-2024', 'name' => 'Command R7B (Economy, 4k output)'],
            ['id' => 'command-a-03-2025', 'name' => 'Command A (Multilingual, higher cost)'],
        ],
        'groq' => [
            ['id' => 'openai/gpt-oss-20b', 'name' => 'GPT-OSS 20B'],
            ['id' => 'openai/gpt-oss-120b', 'name' => 'GPT-OSS 120B (Higher cost)'],
        ],
        'huggingface' => [
            ['id' => 'openai/gpt-oss-20b', 'name' => 'GPT-OSS 20B (Check routing price)'],
            ['id' => 'openai/gpt-oss-120b', 'name' => 'GPT-OSS 120B (Check routing price)'],
        ],
        'together' => [
            ['id' => 'deepseek-ai/DeepSeek-V4.1-Flash-1017', 'name' => 'DeepSeek V4.1 Flash 1017'],
        ],
        'mistral' => [
            ['id' => 'mistral-small-latest', 'name' => 'Mistral Small'],
        ],
    ];

    private const LEGACY = [
        'huggingface' => ['meta-llama/Llama-3.3-70B-Instruct', 'mistralai/Mistral-7B-Instruct-v0.3', 'HuggingFaceH4/zephyr-7b-beta'],
        'openai' => [
            'gpt-4-turbo-2024-04-09', 'gpt-4o', 'gpt-4o-mini', 'gpt-4.1',
            'gpt-4.1-mini', 'gpt-5.2', 'gpt-5.4-mini', 'gpt-5.4',
            'gpt-5.5', 'gpt-5.6-terra', 'gpt-5.6-sol', 'gpt-6-sol',
            'gpt-6-astra',
        ],
        'anthropic' => [
            'claude-3-5-sonnet-20241022', 'claude-3-5-haiku-20241022', 'claude-3-haiku-20240307', 'claude-3-sonnet-20240229',
            'claude-3-opus-20240229', 'claude-opus-4-7', 'claude-opus-4-8', 'claude-opus-5',
            'claude-sonnet-5', 'claude-fable-5', 'claude-haiku-4-5-20251001', 'claude-sonnet-4-7',
            'claude-sonnet-4-6', 'claude-opus-5-5', 'claude-fable-5-2',
        ],
        'google' => [
            'gemini-pro', 'gemini-2.0-flash-001', 'gemini-2.0-flash', 'gemini-2.0-pro',
            'gemini-2.5-pro', 'gemini-2.5-flash', 'gemini-3.1-flash-lite', 'gemini-3.5-flash',
            'gemini-3.7-flash', 'gemini-3-pro-preview', 'gemini-3.1-pro-preview', 'gemini-4-argon',
        ],
        'deepseek' => [
            'deepseek-chat', 'deepseek-v3', 'deepseek-v3.2', 'deepseek-reasoner',
            'deepseek-v4-flash', 'deepseek-v4-pro',
        ],
        'cohere' => [
            'command-r', 'command-r-plus', 'command-r-plus-08-2024', 'command-a-plus-05-2026',
            'command-light', 'command-nightly',
        ],
        'groq' => [
            'llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'mixtral-8x7b-32768',
        ],
        'mistral' => [
            'mistral-large-2512', 'mistral-large-2411', 'ministral-14b-2512', 'mistral-large-latest',
            'mistral-medium-latest',
        ],
        'together' => [
            'openai/gpt-oss-120b', 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
        ],
    ];

    /** Never escalate to a premium model or switch inference routers. */
    public static function alternatives(string $provider, string $model): array
    {
        $default = self::default_model($provider);
        return $default !== '' && $default !== $model
            && in_array($provider, ['openai', 'google', 'anthropic', 'cohere', 'groq'], true)
            ? [$default] : [];
    }
    public static function get_models($provider, $api_key = '', $force_refresh = false) {
        return self::get_hardcoded_models($provider);
    }

    public static function get_hardcoded_models($provider) {
        return isset(self::$models[$provider]) ? self::$models[$provider] : array();
    }

    public static function default_model($provider) {
        return isset(self::$models[$provider][0]['id']) ? self::$models[$provider][0]['id'] : '';
    }

    /**
     * Validate the selected model against its provider before generation.
     */
    public static function migrate($model, $provider = '') {
        $model = trim((string) $model);
        if ($provider === '' || in_array($model, array_column(self::get_hardcoded_models($provider), 'id'), true)) {
            return $model;
        }
        if (self::default_model($provider) && ($model === '' || in_array($model, self::LEGACY[$provider] ?? [], true))) {
            return self::default_model($provider);
        }
        throw new RuntimeException('Select and save a supported article model for this provider.');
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
        if (empty($configs[$provider]) || empty(self::$models[$provider])) {
            throw new RuntimeException('Unsupported provider.');
        }

        try {
            $response = TAICS_HTTP_Transport::get($configs[$provider][0], $configs[$provider][1], 20);
            $data = TAICS_HTTP_Transport::decode_json_response($response, ucfirst($provider));
        } catch (Exception $e) {
            throw new RuntimeException('Could not verify the provider catalog. Check your API key and model access.');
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


        $models = array();
        foreach (self::get_hardcoded_models($provider) as $curated) {
            if (isset($ids[$curated['id']])) {
                $models[] = $curated;
                unset($ids[$curated['id']]);
            }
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
