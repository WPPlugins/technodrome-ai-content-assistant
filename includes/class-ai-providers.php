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

        // Only OpenAI's own endpoint hosts the models with the new parameter set;
        // Groq/Together/Mistral etc. are OpenAI-compatible but run other models.
        if (strpos($endpoint, 'api.openai.com') !== false && self::uses_new_openai_parameters($model)) {
            // The GPT-5 family reasons before answering and those reasoning tokens
            // are billed against this same budget, so a tight allowance can be spent
            // entirely on thinking - the model then returns an EMPTY message with
            // finish_reason "length", which looks like "the model does not work".
            $payload['max_completion_tokens'] = max(8000, $max_tokens * 3);
        } else {
            $payload['max_tokens'] = $max_tokens;
            $payload['temperature'] = 0.7;
        }
        $response = TAICS_HTTP_Transport::post_json($endpoint, $payload, $headers, 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, $provider_name);
        if (empty($data['choices'][0]['message']['content'])) {
            // v5.0.0: a reasoning model that burned its whole budget on thinking
            // returns an empty message with finish_reason "length"
            $finish_reason = isset($data['choices'][0]['finish_reason'])
                ? (string) $data['choices'][0]['finish_reason']
                : '';

            if ($finish_reason === 'length') {
                throw new Exception(sprintf(
                    /* translators: %s: AI model id. */
                    esc_html__('The model "%s" used its entire token budget on internal reasoning and returned no article. Try a shorter content length, or pick a non-reasoning model such as gpt-4o.', 'technodrome-ai-content-assistant'),
                    esc_html($model)
                ));
            }

            throw new Exception($provider_name . ' API error: unexpected response format');
        }
        // v6.0.2: reasoning models may put <think>...</think> before the article
        return trim(preg_replace('/<think>.*?<\/think>/is', '', $data['choices'][0]['message']['content']));
    }
}

class TAICS_Provider_Openai extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) {
        return self::generate_chat($args, 'https://api.openai.com/v1/chat/completions', 'OpenAI', 'gpt-5.6-luna', array('Authorization' => 'Bearer ' . $args['api_key']));
    }

    /**
     * v5.0.0: AUTO / native image generation.
     *
     * Uses the Responses API with the built-in image_generation tool, so the SAME
     * GPT model that wrote the article also draws the picture — one request, and
     * the image reflects the article context instead of a short blind prompt.
     *
     * @param array $args prompt, api_key, main_model, image_size, image_quality
     * @return array url / b64_json / revised_prompt / model
     * @throws Exception On transport or response-shape failure.
     */
    public static function generate_image_native($args) {
        if (empty($args['prompt']) || empty($args['api_key'])) {
            throw new Exception(esc_html__('Missing prompt or API key for image generation', 'technodrome-ai-content-assistant'));
        }

        $model = !empty($args['main_model']) ? sanitize_text_field($args['main_model']) : 'gpt-5.6-luna';

        $image_tool = array('type' => 'image_generation');

        $size = !empty($args['image_size']) ? sanitize_text_field($args['image_size']) : '';
        if ($size !== '' && $size !== 'auto') {
            // The image tool runs on the GPT Image family, so the same size rules apply
            $clamped = self::clamp_image_size('gpt-image-2', $size);

            if ($clamped !== 'auto') {
                $image_tool['size'] = $clamped;
            }
        }

        $quality = self::normalize_image_quality(isset($args['image_quality']) ? $args['image_quality'] : '');
        if ($quality !== '') {
            $image_tool['quality'] = $quality;
        }

        $payload = array(
            'model' => $model,
            'input' => sanitize_textarea_field($args['prompt']),
            'tools' => array($image_tool),
        );

        // Not every chat model can drive the image tool - confirmed in testing that
        // the GPT-5.6 Luna/Terra/Sol variants return no image. Rather than failing
        // the article, fall back to a real image model so Auto always produces one.
        try {
            $response = TAICS_HTTP_Transport::post_json(
                'https://api.openai.com/v1/responses',
                $payload,
                array('Authorization' => 'Bearer ' . $args['api_key']),
                180
            );
            $data = TAICS_HTTP_Transport::decode_json_response($response, 'OpenAI Responses');
            $base64 = self::extract_native_image($data);
        } catch (Exception $e) {
            $base64 = '';
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS Auto image via ' . $model . ' failed, falling back to gpt-image-2: ' . $e->getMessage());
            }
        }

        if ($base64 === '') {
            return self::request_image_with_fallback_chain($args);
        }

        return array(
            'url' => '',
            'b64_json' => $base64,
            'revised_prompt' => sanitize_text_field($args['prompt']),
            'model' => $model,
        );
    }

    /**
     * Walk the Responses API output defensively and pull out the image payload.
     *
     * @param array $data Decoded response.
     * @return string Base64 image data, or '' when none present.
     */
    private static function extract_native_image($data) {
        if (!is_array($data)) {
            return '';
        }

        if (!empty($data['output']) && is_array($data['output'])) {
            foreach ($data['output'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                if (isset($item['type']) && $item['type'] === 'image_generation_call' && !empty($item['result'])) {
                    return $item['result'];
                }
                // Some responses nest the image inside a content array
                if (!empty($item['content']) && is_array($item['content'])) {
                    foreach ($item['content'] as $part) {
                        if (!is_array($part)) {
                            continue;
                        }
                        foreach (array('image_base64', 'b64_json', 'result') as $key) {
                            if (!empty($part[$key])) {
                                return $part[$key];
                            }
                        }
                    }
                }
            }
        }

        foreach (array('image_base64', 'b64_json') as $key) {
            if (!empty($data[$key])) {
                return $data[$key];
            }
        }

        if (!empty($data['data'][0]['b64_json'])) {
            return $data['data'][0]['b64_json'];
        }

        return '';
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
        if ($model === 'dall-e-2') {
            return in_array($size, array('256x256', '512x512', '1024x1024'), true) ? $size : '1024x1024';
        }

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
            return self::generate_image_native($args);
        }

        // v5.0.0: dall-e-3 was retired by OpenAI on 2026-03-04. Old profiles still
        // holding it are remapped instead of failing.
        // v6.0.2: dall-e-2 was removed from the API and gpt-image-1-mini shuts down 01.12.2026
        if (in_array($model, array('dall-e-2', 'gpt-image-1-mini'), true)) {
            $model = 'gpt-image-2';
        }
        if ($model === 'dall-e-3') {
            $model = 'gpt-image-2';
        }
        if (!in_array($model, array('gpt-image-2', 'gpt-image-1.5', 'gpt-image-1'), true)) {
            $model = 'gpt-image-2';
        }

        return self::request_image_endpoint($args, $model);
    }

    /**
     * Try the image models in order until one works.
     *
     * OpenAI grants image-model access PER PROJECT, so a perfectly valid key can
     * still answer "Project proj_... does not have access to model gpt-image-2".
     * Walk down to an older model the project is more likely to have, instead of
     * failing the article on the first refusal.
     *
     * @param array $args prompt, api_key, image_size, image_quality
     * @return array Same shape as request_image_endpoint().
     * @throws Exception When every model in the chain is unavailable.
     */
    private static function request_image_with_fallback_chain($args) {
        $chain = array('gpt-image-2', 'gpt-image-1.5', 'gpt-image-1');
        $last_error = '';

        foreach ($chain as $candidate) {
            try {
                return self::request_image_endpoint($args, $candidate);
            } catch (Exception $e) {
                $last_error = $e->getMessage();

                // Only keep walking when the project simply lacks access to this
                // model; any other failure (bad key, quota, network) repeats.
                $access_issue = (stripos($last_error, 'does not have access') !== false)
                    || (stripos($last_error, 'must be verified') !== false)
                    || (stripos($last_error, 'model_not_found') !== false)
                    || (stripos($last_error, 'does not exist') !== false);

                if (!$access_issue) {
                    break;
                }
            }
        }

        throw new Exception(esc_html($last_error !== ''
            ? $last_error
            : 'Image generation failed for every available OpenAI image model.'));
    }

    /**
     * Call the dedicated /v1/images/generations endpoint with a real image model.
     *
     * @param array  $args  prompt, api_key, image_size, image_quality
     * @param string $model A dedicated image model (never a chat model).
     * @return array url / b64_json / revised_prompt / model
     * @throws Exception On transport or response-shape failure.
     */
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

        if ($model === 'dall-e-2') {
            $payload['response_format'] = 'url';
        } else {
            $payload['quality'] = $quality;
        }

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
        if (empty($data['content'][0]['text'])) {
            throw new Exception('Anthropic API error: unexpected response format');
        }
        return trim($data['content'][0]['text']);
    }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('anthropic'); }
}

class TAICS_Provider_Google {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $model = !empty($args['model']) ? TAICS_Model_Manager::migrate($args['model']) : TAICS_Model_Manager::default_model('google');
        $payload = array(
            'contents' => array(array('parts' => array(array('text' => $prompt)))),
            'generationConfig' => array('temperature' => 0.7, 'maxOutputTokens' => max(16000, intval($args['word_count']) * 8)),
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

        if (trim($text) === '') {
            $reason = (string) ($data['candidates'][0]['finishReason'] ?? '');
            if ($reason === 'MAX_TOKENS') {
                throw new Exception(esc_html__('Google Gemini used the whole output limit before writing the article. Choose a shorter length or a Flash model.', 'technodrome-ai-content-assistant'));
            }
            throw new Exception(esc_html__('Google API error: Unexpected response format.', 'technodrome-ai-content-assistant'));
        }

        return trim($text);
    }
    /**
     * v5.0.0: Gemini native image output.
     *
     * Gemini returns images from the same generateContent endpoint when
     * responseModalities includes IMAGE — no separate image API involved.
     *
     * @param array $args prompt, api_key, main_model
     * @return array url / b64_json / revised_prompt / model
     * @throws Exception On transport or response-shape failure.
     */
    public static function generate_image_native($args) {
        if (empty($args['prompt']) || empty($args['api_key'])) {
            throw new Exception(esc_html__('Missing prompt or API key for image generation', 'technodrome-ai-content-assistant'));
        }

        $model = !empty($args['main_model']) ? sanitize_text_field($args['main_model']) : '';

        // Only the *-image models return picture data; fall back when the article
        // was written by a text-only Gemini model.
        // v6.0.2: Gemini image IDs change often - try the next one if a model is not available.
        if ($model === '' || strpos($model, 'image') === false) {
            $last_error = null;
            foreach (array('gemini-3.1-flash-image', 'gemini-3-pro-image', 'gemini-2.5-flash-image') as $candidate) {
                try {
                    return self::generate_image_native(array_merge($args, array('main_model' => $candidate)));
                } catch (Exception $e) {
                    $last_error = $e;
                    if (!preg_match('/not found|not supported|404|is not available|does not exist/i', $e->getMessage())) {
                        throw $e;
                    }
                }
            }
            throw $last_error;
        }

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
    public static function generate($args) { return self::generate_chat($args, 'https://api.deepseek.com/v1/chat/completions', 'DeepSeek', 'deepseek-v4-flash', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('deepseek'); }
}
class TAICS_Provider_Groq extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.groq.com/openai/v1/chat/completions', 'Groq', 'openai/gpt-oss-120b', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('groq'); }
}
class TAICS_Provider_Together extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.together.xyz/v1/chat/completions', 'Together AI', 'openai/gpt-oss-120b', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('together'); }
}
class TAICS_Provider_Mistral extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.mistral.ai/v1/chat/completions', 'Mistral AI', 'mistral-medium-latest', array('Authorization' => 'Bearer ' . $args['api_key'])); }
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
    public static function generate($args) { return self::generate_chat($args, 'https://router.huggingface.co/v1/chat/completions', 'Hugging Face', 'openai/gpt-oss-120b', array('Authorization' => 'Bearer ' . $args['api_key'])); }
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
