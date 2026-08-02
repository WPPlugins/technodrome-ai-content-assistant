<?php
/**
 * AI Provider Handlers
 *
 * @package TAICS_Content_Assistant
 * @version 4.9.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('TAICS_HTTP_Transport')) {
    require_once plugin_dir_path(__FILE__) . 'class-http-transport.php';
}

abstract class TAICS_OpenAI_Compatible_Provider {
    protected static function generate_chat($args, $endpoint, $provider_name, $default_model, array $headers) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $payload = array(
            'model' => !empty($args['model']) ? $args['model'] : $default_model,
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => max(256, intval($args['word_count']) * 5),
            'temperature' => 0.7,
        );
        $response = TAICS_HTTP_Transport::post_json($endpoint, $payload, $headers, 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, $provider_name);
        if (empty($data['choices'][0]['message']['content'])) {
            throw new Exception($provider_name . ' API error: unexpected response format');
        }
        return trim($data['choices'][0]['message']['content']);
    }
}

class TAICS_Provider_Openai extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) {
        return self::generate_chat($args, 'https://api.openai.com/v1/chat/completions', 'OpenAI', 'gpt-5.6-sol', array('Authorization' => 'Bearer ' . $args['api_key']));
    }

    public static function generate_image($args) {
        if (empty($args['prompt']) || empty($args['api_key'])) {
            throw new Exception(esc_html__('Missing prompt or API key for image generation', 'technodrome-ai-content-assistant'));
        }
        $model = !empty($args['image_model']) ? sanitize_text_field($args['image_model']) : 'gpt-image-1';
        if (!in_array($model, array('gpt-image-1', 'gpt-image-1-mini', 'dall-e-3'), true)) {
            $model = 'gpt-image-1';
        }
        $size = !empty($args['image_size']) ? sanitize_text_field($args['image_size']) : '1024x1024';
        if (!in_array($size, array('1024x1024', '1024x1536', '1536x1024', '1792x1024', '1024x1792'), true)) {
            $size = '1024x1024';
        }
        $quality = !empty($args['image_quality']) ? sanitize_text_field($args['image_quality']) : 'auto';
        if (!in_array($quality, array('auto', 'standard', 'hd', 'low', 'medium', 'high'), true)) {
            $quality = 'auto';
        }

        $payload = array('model' => $model, 'prompt' => sanitize_textarea_field($args['prompt']), 'n' => 1, 'size' => $size);
        if ($model === 'dall-e-3') {
            $payload['quality'] = in_array($quality, array('standard', 'hd'), true) ? $quality : 'standard';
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
            'model' => !empty($args['model']) ? $args['model'] : 'claude-sonnet-5',
            'max_tokens' => max(256, intval($args['word_count']) * 5),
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
        $model = !empty($args['model']) ? $args['model'] : 'gemini-3.5-flash';
        $payload = array(
            'contents' => array(array('parts' => array(array('text' => $prompt)))),
            'generationConfig' => array('temperature' => 0.7, 'maxOutputTokens' => max(256, intval($args['word_count']) * 5)),
        );
        $url = add_query_arg('key', rawurlencode($args['api_key']), 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent');
        $response = TAICS_HTTP_Transport::post_json($url, $payload, array(), 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, 'Google');
        if (empty($data['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception(esc_html__('Google API error: Unexpected response format.', 'technodrome-ai-content-assistant'));
        }
        return trim($data['candidates'][0]['content']['parts'][0]['text']);
    }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('google'); }
}

class TAICS_Provider_Deepseek extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.deepseek.com/v1/chat/completions', 'DeepSeek', 'deepseek-chat', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('deepseek'); }
}
class TAICS_Provider_Groq extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.groq.com/openai/v1/chat/completions', 'Groq', 'llama-3.3-70b-versatile', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('groq'); }
}
class TAICS_Provider_Together extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.together.xyz/v1/chat/completions', 'Together AI', 'meta-llama/Llama-3.3-70B-Instruct-Turbo', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('together'); }
}
class TAICS_Provider_Mistral extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://api.mistral.ai/v1/chat/completions', 'Mistral AI', 'mistral-large-2512', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('mistral'); }
}
class TAICS_Provider_GLM extends TAICS_OpenAI_Compatible_Provider {
    public static function generate($args) { return self::generate_chat($args, 'https://open.bigmodel.cn/api/paas/v4/chat/completions', 'GLM', 'glm-5.1', array('Authorization' => 'Bearer ' . $args['api_key'])); }
    public static function get_available_models($api_key = '') { require_once plugin_dir_path(__FILE__) . 'class-model-manager.php'; return TAICS_Model_Manager::get_hardcoded_models('glm'); }
}

class TAICS_Provider_Cohere {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $payload = array(
            'model' => !empty($args['model']) ? $args['model'] : 'command-a-03-2025',
            'message' => $prompt,
            'max_tokens' => max(256, intval($args['word_count']) * 5),
            'temperature' => 0.7,
        );
        $response = TAICS_HTTP_Transport::post_json('https://api.cohere.ai/v1/chat', $payload, array('Authorization' => 'Bearer ' . $args['api_key']), 120);
        $data = TAICS_HTTP_Transport::decode_json_response($response, 'Cohere');
        if (!empty($data['text'])) {
            return trim($data['text']);
        }
        if (!empty($data['message']['content'][0]['text'])) {
            return trim($data['message']['content'][0]['text']);
        }
        throw new Exception('Cohere API error: unexpected response format');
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
        $defaults = array(
            'openai' => 'gpt-5.6-sol',
            'anthropic' => 'claude-sonnet-5',
            'google' => 'gemini-3.5-flash',
            'deepseek' => 'deepseek-chat',
            'cohere' => 'command-a-03-2025',
            'groq' => 'llama-3.3-70b-versatile',
            'together' => 'meta-llama/Llama-3.3-70B-Instruct-Turbo',
            'mistral' => 'mistral-large-2512',
            'glm' => 'glm-5.1',
        );
        return isset($defaults[$provider]) ? $defaults[$provider] : '';
    }
}
