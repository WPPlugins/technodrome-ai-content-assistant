<?php
/**
 * AI Provider Handlers
 *
 * @package TAICS_Content_Assistant
 * @version 5.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('TAICS_HTTP_Transport')) {
    require_once plugin_dir_path(__FILE__) . 'class-http-transport.php';
}

abstract class TAICS_OpenAI_Compatible_Provider {
    /**
     * Does this OpenAI model use the newer parameter set?
     *
     * The GPT-5 family and the o-series reasoning models dropped 'max_tokens'
     * and custom 'temperature' in favour of 'max_completion_tokens' with fixed
     * sampling. Sending the old parameters returns HTTP 400, which is why only
     * the older gpt-4o-mini could write an article while GPT-5.4/5.5/5.6 failed.
     *
     * @param string $model Model id, e.g. "gpt-5.6-luna".
     * @return bool
     */
    protected static function uses_new_openai_parameters($model) {
        $model = strtolower(trim((string) $model));

        if ($model === '') {
            return false;
        }

        // gpt-5, gpt-5.4, gpt-5.6-luna/terra/sol, gpt-6 ...
        if (preg_match('/^gpt-([5-9]|[0-9]{2,})/', $model)) {
            return true;
        }

        // o1, o3, o4-mini and friends
        return (bool) preg_match('/^o[1-9]/', $model);
    }

    protected static function generate_chat($args, $endpoint, $provider_name, $default_model, array $headers) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        // v6.0.2: retired model IDs are replaced by their successor
        $model = !empty($args['model']) ? TAICS_Model_Manager::migrate($args['model']) : $default_model;
        // v6.0.2: a 256-token floor cut articles when word_count was missing
        $max_tokens = max(4096, intval($args['word_count']) * 5);

        $payload = array(
            'model' => $model,
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
        );
        if (strpos($endpoint, 'api.openai.com') !== false && self::uses_new_openai_parameters($model)) {
            $payload['max_completion_tokens'] = max(6000, $max_tokens);
        } else {
            $payload['max_tokens'] = $max_tokens;
        }
        if ($provider_name === 'DeepSeek') {
            $payload['thinking'] = ['type' => 'disabled'];
        }
        $response = TAICS_HTTP_Transport::post_json($endpoint, $payload, $headers, 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, $provider_name);
        $choice = $data['choices'][0] ?? [];
        $reason = $choice['finish_reason'] ?? 'stop';
        if ($reason !== 'stop' || !empty($choice['message']['refusal']) || empty($choice['message']['content'])) {
            throw new RuntimeException($provider_name . ' did not return a complete article (' . $reason . ').');
        }
        return trim(preg_replace('/<think>.*?<\/think>/is', '', $choice['message']['content']));
    }
}

class TAICS_Provider_Openai extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) {
        return self::generate_chat($args, 'https://api.openai.com/v1/chat/completions', 'OpenAI', 'gpt-6-luna', array('Authorization' => 'Bearer ' . $args['api_key']));
    }
    // Auto uses one dedicated image request, independent of article-model tool support.
    public static function generate_image_native($args) {
        $args['image_model'] = 'auto';
        return self::generate_image($args);
    }

    /**
     * Clamp the requested resolution to one the chosen model actually accepts.
     *
     * The dashboard offers a single friendly list (square / wide / tall / 16:9 /
     * 9:16), but each OpenAI image model accepts a different set. Sending a size
     * the model does not know is a hard API error, so map to the nearest
     * supported aspect ratio instead of failing the whole article.
     *
     * @param string $model The image model that will be called.
     * @param string $size  Requested WxH.
     * @return string A size the model accepts.
     */
    private static function clamp_image_size($model, $size) {
        $size = sanitize_text_field((string) $size);

        // v5.0.0: 'auto' means "don't send a size at all" - the provider picks its
        // own default, which can never be an unsupported-size error.
        if ($size === 'auto' || $size === '') {
            return 'auto';
        }

        // DALL-E 2 only does small squares


        // The GPT Image family (and the Responses API image tool) accepts these
        $supported = array('1024x1024', '1536x1024', '1024x1536');
        if (in_array($size, $supported, true)) {
            return $size;
        }

        // Map the friendly dashboard values onto the nearest supported ratio
        $landscape = array('1792x1024', '1280x720', '1536x864');
        $portrait  = array('1024x1792', '720x1280', '864x1536');

        if (in_array($size, $landscape, true)) {
            return '1536x1024';
        }
        if (in_array($size, $portrait, true)) {
            return '1024x1536';
        }

        return '1024x1024';
    }

    /**
     * Map the dashboard's Low/Standard/High choice onto the provider's own scale.
     *
     * @param string $quality Raw value from the profile.
     * @return string Normalized value, or '' to let the provider decide.
     */
    private static function normalize_image_quality($quality) {
        $quality = sanitize_text_field((string) $quality);

        $map = array(
            'low' => 'low',
            'standard' => 'medium',
            'medium' => 'medium',
            'high' => 'high',
            'hd' => 'high',
        );

        return isset($map[$quality]) ? $map[$quality] : '';
    }

    public static function generate_image($args) {
        if (empty($args['prompt']) || empty($args['api_key'])) {
            throw new Exception(esc_html__('Missing prompt or API key for image generation', 'technodrome-ai-content-assistant'));
        }
        $model = !empty($args['image_model']) ? sanitize_text_field($args['image_model']) : 'auto';

        // v5.0.0: AUTO routes to the Responses API (text + image in a single call)
        if ($model === 'auto' || $model === '') {
            $model = 'gpt-image-2.6-flare';
        }
        if (!in_array($model, ['gpt-image-2.6-flare', 'gpt-image-2.5-flare', 'gpt-image-2'], true)) {
            throw new RuntimeException('Select an available image model.');
        }

        return self::request_image_endpoint($args, $model);
    }

    private static function request_image_endpoint($args, $model) {
        // v5.0.0: clamp to what THIS model accepts instead of erroring out
        $size = self::clamp_image_size($model, !empty($args['image_size']) ? $args['image_size'] : '1024x1024');
        $quality = self::normalize_image_quality(isset($args['image_quality']) ? $args['image_quality'] : '');
        if ($quality === '') {
            $quality = 'auto';
        }

        $payload = array('model' => $model, 'prompt' => sanitize_textarea_field($args['prompt']), 'n' => 1);

        // Omit 'size' entirely when auto - an absent size can never be rejected
        if ($size !== 'auto') {
            $payload['size'] = $size;
        }

        $payload['quality'] = $quality;

        $response = TAICS_HTTP_Transport::post_json('https://api.openai.com/v1/images/generations', $payload, array('Authorization' => 'Bearer ' . $args['api_key']), 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, 'OpenAI Image');
        if (empty($data['data'][0]['url']) && empty($data['data'][0]['b64_json'])) {
            throw new Exception(esc_html__('OpenAI Image API error: Unexpected response format', 'technodrome-ai-content-assistant'));
        }
        return array(
            'url' => !empty($data['data'][0]['url']) ? esc_url_raw($data['data'][0]['url']) : '',
            'b64_json' => !empty($data['data'][0]['b64_json']) ? $data['data'][0]['b64_json'] : '',
            'revised_prompt' => isset($data['data'][0]['revised_prompt']) ? sanitize_text_field($data['data'][0]['revised_prompt']) : $args['prompt'],
            'model' => $model,
        );
    }

    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('openai'); }
}

class TAICS_Provider_Anthropic {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $payload = array(
            'model' => !empty($args['model']) ? TAICS_Model_Manager::migrate($args['model']) : TAICS_Model_Manager::default_model('anthropic'),
            'max_tokens' => max(4096, intval($args['word_count']) * 5),
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
        );
        $response = TAICS_HTTP_Transport::post_json('https://api.anthropic.com/v1/messages', $payload, array('x-api-key' => $args['api_key'], 'anthropic-version' => '2023-06-01'), 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, 'Anthropic');
        $text = '';
        foreach ($data['content'] ?? [] as $block) {
            if (($block['type'] ?? 'text') === 'text') {
                $text .= $block['text'] ?? '';
            }
        }
        if (!in_array($data['stop_reason'] ?? 'end_turn', ['end_turn','stop_sequence'], true) || trim($text) === '') {
            throw new RuntimeException('Anthropic did not return a complete article.');
        }
        return trim($text);
    }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('anthropic'); }
}

class TAICS_Provider_Google {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $model = !empty($args['model']) ? TAICS_Model_Manager::migrate($args['model']) : TAICS_Model_Manager::default_model('google');
        $payload = array(
            'contents' => array(array('parts' => array(array('text' => $prompt)))),
            'generationConfig' => ['maxOutputTokens' => max(4096, intval($args['word_count']) * 6)],
        );
        // v6.0.2: the key goes in the x-goog-api-key header, not in the URL
        // (URLs end up in server and proxy logs).
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
        $response = TAICS_HTTP_Transport::post_json($url, $payload, array('x-goog-api-key' => $args['api_key']), 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, 'Google');

        // v6.0.2: join every text part and skip "thought" parts of thinking models;
        // reading only parts[0] could return a fragment or the model's notes.
        $text = '';
        foreach ((array) ($data['candidates'][0]['content']['parts'] ?? array()) as $part) {
            if (!empty($part['thought']) || !isset($part['text'])) {
                continue;
            }
            $text .= $part['text'];
        }

        $reason = $data['candidates'][0]['finishReason'] ?? 'STOP';
        if ($reason !== 'STOP' || trim($text) === '') {
            throw new RuntimeException('Gemini did not return a complete article (' . $reason . ').');
        }

        return trim($text);
    }
    /**
     * v5.0.0: Gemini native image output.
     *
     * Gemini returns images from the same generateContent endpoint when
     * responseModalities includes IMAGE — no separate image API involved.
     *
     * @param array $args prompt, api_key
     * @return array url / b64_json / revised_prompt / model
     * @throws Exception On transport or response-shape failure.
     */
    public static function generate_image_native($args) {
        if (empty($args['prompt']) || empty($args['api_key'])) {
            throw new Exception(esc_html__('Missing prompt or API key for image generation', 'technodrome-ai-content-assistant'));
        }

        // One image request per explicit opt-in. Never escalate to a Pro model.
        $model = 'gemini-3.1-flash-image';

        $payload = array(
            'contents' => array(
                array('parts' => array(array('text' => sanitize_textarea_field($args['prompt'])))),
            ),
            'generationConfig' => array(
                'responseModalities' => array('IMAGE'),
            ),
        );

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';

        $response = TAICS_HTTP_Transport::post_json($url, $payload, array('x-goog-api-key' => $args['api_key']), 180);
        $data = TAICS_HTTP_Transport::decode_json_response($response, 'Google Image');

        $base64 = '';
        if (!empty($data['candidates'][0]['content']['parts']) && is_array($data['candidates'][0]['content']['parts'])) {
            foreach ($data['candidates'][0]['content']['parts'] as $part) {
                if (!is_array($part)) {
                    continue;
                }
                if (!empty($part['inlineData']['data'])) {
                    $base64 = $part['inlineData']['data'];
                    break;
                }
                // Some SDK versions use the snake_case spelling
                if (!empty($part['inline_data']['data'])) {
                    $base64 = $part['inline_data']['data'];
                    break;
                }
            }
        }

        if ($base64 === '') {
            throw new Exception(esc_html__('Gemini did not return an image. Check that your key has access to an image-capable model.', 'technodrome-ai-content-assistant'));
        }

        return array(
            'url' => '',
            'b64_json' => $base64,
            'revised_prompt' => sanitize_text_field($args['prompt']),
            'model' => $model,
        );
    }

    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('google'); }
}

class TAICS_Provider_Deepseek extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.deepseek.com/v1/chat/completions', 'DeepSeek', 'deepseek-flash', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('deepseek'); }
}
class TAICS_Provider_Groq extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.groq.com/openai/v1/chat/completions', 'Groq', 'openai/gpt-oss-20b', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('groq'); }
}
class TAICS_Provider_Together extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.together.xyz/v1/chat/completions', 'Together AI', 'deepseek-ai/DeepSeek-V4.1-Flash-1017', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('together'); }
}
class TAICS_Provider_Mistral extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.mistral.ai/v1/chat/completions', 'Mistral AI', 'mistral-small-latest', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('mistral'); }
}
class TAICS_Provider_GLM extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://open.bigmodel.cn/api/paas/v4/chat/completions', 'GLM', 'glm-5', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('glm'); }
}

/**
 * Hugging Face Inference Providers router (OpenAI-compatible). v6.0.2: the
 * provider was offered in the dashboard but had no class, so it always failed.
 */
class TAICS_Provider_Huggingface extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://router.huggingface.co/v1/chat/completions', 'Hugging Face', 'openai/gpt-oss-20b', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('huggingface'); }
}

/**
 * Cohere Chat API v2 (v6.0.2; v1 is legacy).
 */
class TAICS_Provider_Cohere {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $payload = array(
            'model' => !empty($args['model']) ? TAICS_Model_Manager::migrate($args['model']) : TAICS_Model_Manager::default_model('cohere'),
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => min(4000, max(1024, intval($args['word_count']) * 5)),
            'temperature' => 0.7,
        );
        $response = TAICS_HTTP_Transport::post_json('https://api.cohere.com/v2/chat', $payload, array('Authorization' => 'Bearer ' . $args['api_key']), 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, 'Cohere');
        if (strtoupper($data['finish_reason'] ?? 'COMPLETE') !== 'COMPLETE') {
            throw new RuntimeException('Cohere returned an incomplete article.');
        }
        $text = '';
        foreach ((array) ($data['message']['content'] ?? array()) as $part) {
            if (($part['type'] ?? '') === 'text') {
                $text .= $part['text'];
            }
        }
        if (trim($text) === '') {
            throw new Exception(esc_html__('Cohere API error: unexpected response format', 'technodrome-ai-content-assistant'));
        }
        return trim($text);
    }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('cohere'); }
}

class TAICS_AI_Providers {
    public static function get_all_models() {
        require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        return TAICS_Model_Manager::get_all_models();
    }

    public static function get_provider_names() {
        return array(
            'openai' => esc_html__('OpenAI', 'technodrome-ai-content-assistant'),
            'anthropic' => esc_html__('Anthropic', 'technodrome-ai-content-assistant'),
            'google' => esc_html__('Google', 'technodrome-ai-content-assistant'),
            'deepseek' => esc_html__('DeepSeek', 'technodrome-ai-content-assistant'),
            'cohere' => esc_html__('Cohere', 'technodrome-ai-content-assistant'),
            'groq' => esc_html__('Groq', 'technodrome-ai-content-assistant'),
            'together' => esc_html__('Together AI', 'technodrome-ai-content-assistant'),
            'mistral' => esc_html__('Mistral AI', 'technodrome-ai-content-assistant'),
            'glm' => esc_html__('GLM', 'technodrome-ai-content-assistant'),
            'demo' => esc_html__('Demo Mode', 'technodrome-ai-content-assistant'),
        );
    }

    public static function is_provider_available($provider) {
        return in_array($provider, array_keys(self::get_all_models()), true);
    }

    public static function validate_api_key_format($provider, $api_key) {
        if (empty($api_key)) {
            return false;
        }
        switch ($provider) {
            case 'openai':
            case 'deepseek':
                return (bool) preg_match('/^sk-[a-zA-Z0-9_\-]{30,}$/', $api_key);
            case 'anthropic':
                return (bool) preg_match('/^sk-ant-[a-zA-Z0-9_\-]{30,}$/', $api_key);
            case 'google':
            case 'cohere':
            case 'groq':
            case 'mistral':
            case 'glm':
                return (bool) preg_match('/^[a-zA-Z0-9_\-.]{20,}$/', $api_key);
            case 'together':
                return (bool) preg_match('/^[a-zA-Z0-9_\-.]{32,}$/', $api_key);
            default:
                return false;
        }
    }

    public static function get_default_model($provider) {
        require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        return TAICS_Model_Manager::default_model($provider);
    }
}
