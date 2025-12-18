<?php
/**
 * AI Provider Handlers - FIXED ESCAPING ISSUES
 *
 * @package TAICS_Content_Assistant
 * @version 2.5.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TAICS_Provider_Openai {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'gpt-4o',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 3, // Increased from *2 to *3 for complete content
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 60
        ));

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error']) || !isset($data['choices'][0]['message']['content'])) {
            throw new Exception(esc_html__('OpenAI API error', 'technodrome-ai-content-assistant'));
        }

        $content = trim($data['choices'][0]['message']['content']);
        return $content;
    }

    /**
     * Generate an AI image using DALL-E 3
     *
     * @param array $args {
     *     @type string $prompt  The image generation prompt
     *     @type string $api_key The OpenAI API key
     * }
     * @return array {
     *     @type string $url            Temporary URL of generated image
     *     @type string $revised_prompt The prompt DALL-E actually used
     * }
     * @throws Exception If image generation fails
     */
    public static function generate_image($args) {
        // Validate inputs
        if (empty($args['prompt']) || empty($args['api_key'])) {
            throw new Exception(esc_html__('Missing prompt or API key for image generation', 'technodrome-ai-content-assistant'));
        }

        // Prepare DALL-E 3 request
        $request_data = array(
            'model' => 'dall-e-3',
            'prompt' => sanitize_text_field($args['prompt']),
            'n' => 1,
            'size' => '1024x1024',
            'quality' => 'standard',
            'response_format' => 'url'
        );

        // Make API request with extended timeout (images take longer)
        $response = wp_remote_post('https://api.openai.com/v1/images/generations', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120 // 2 minutes for image generation
        ));

        // Handle errors
        if (is_wp_error($response)) {
            throw new Exception('WP remote post failed: ' . esc_html($response->get_error_message()));
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        // Check for API errors
        if (isset($data['error'])) {
            $error_message = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown OpenAI image generation error';
            throw new Exception('OpenAI Image API error: ' . esc_html($error_message));
        }

        // Validate response format
        if (!$data || !isset($data['data'][0]['url'])) {
            throw new Exception(esc_html__('OpenAI Image API error: Unexpected response format', 'technodrome-ai-content-assistant'));
        }

        // Return image URL and revised prompt
        return array(
            'url' => esc_url_raw($data['data'][0]['url']),
            'revised_prompt' => isset($data['data'][0]['revised_prompt']) ? sanitize_text_field($data['data'][0]['revised_prompt']) : $args['prompt']
        );
    }

    /**
     * Get available models from OpenAI API
     * @param string $api_key OpenAI API key
     * @return array List of available models [{id: '...', name: '...'}, ...]
     * @throws Exception If API call fails
     */
    public static function get_available_models($api_key) {
        if (empty($api_key)) {
            throw new Exception('API key is required');
        }

        $response = wp_remote_get('https://api.openai.com/v1/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            throw new Exception('Failed to fetch models: ' . esc_html($response->get_error_message()));
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
            throw new Exception('OpenAI API error: ' . esc_html($error_msg));
        }

        if (!isset($data['data']) || !is_array($data['data'])) {
            throw new Exception('Unexpected API response format');
        }

        // Filter and format models - only include GPT models
        $models = [];
        foreach ($data['data'] as $model) {
            if (isset($model['id']) && (strpos($model['id'], 'gpt') !== false)) {
                $models[] = array(
                    'id' => sanitize_text_field($model['id']),
                    'name' => sanitize_text_field($model['id']),
                    'description' => ''
                );
            }
        }

        return $models;
    }
}

class TAICS_Provider_Anthropic {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'claude-3-5-sonnet-20241022',
            'max_tokens' => intval($args['word_count']) * 3, // Increased from *2 to *3 for complete content
            'messages' => array(array('role' => 'user', 'content' => $prompt))
        );
        
        $response = wp_remote_post('https://api.anthropic.com/v1/messages', array(
            'headers' => array(
                'x-api-key' => $args['api_key'],
                'Content-Type' => 'application/json',
                'anthropic-version' => '2023-06-01'
            ),
            'body' => json_encode($request_data),
            'timeout' => 60
        ));
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || isset($data['error']) || !isset($data['content'][0]['text'])) {
            throw new Exception(esc_html__('Anthropic API error', 'technodrome-ai-content-assistant'));
        }
        
        $content = trim($data['content'][0]['text']);
        return $content;
    }

    public static function get_available_models($api_key) {
        // v3.5.0 FIXED: Use format validation instead of expensive API calls
        if (empty($api_key)) {
            return array();
        }

        // Quick format validation (no API call)
        // Support both old and new Anthropic key formats
        if (!preg_match('/^sk-ant-[a-zA-Z0-9_\-]{30,}$/', $api_key) && !preg_match('/^sk-ant-[a-zA-Z0-9]+$/', $api_key)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Anthropic API key format validation failed');
            }
            return array();
        }

        // Check cache first (avoid redundant API calls)
        $cache_key = 'taics_anthropic_models_' . md5($api_key);
        $cached_models = get_transient($cache_key);

        if ($cached_models !== false) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Anthropic models loaded from cache');
            }
            return $cached_models;
        }

        // Return hardcoded list of known Claude models (Anthropic doesn't provide models endpoint)
        // v3.5.1: Updated with latest Claude 4.5 versions (Dec 2025)
        $models = array(
            array('id' => 'claude-opus-4-5-20251101', 'name' => 'Claude Opus 4.5 (Latest)', 'description' => 'Most powerful reasoning & complex tasks (Dec 2025)'),
            array('id' => 'claude-sonnet-4-5-20250929', 'name' => 'Claude Sonnet 4.5', 'description' => 'Best balance of speed, intelligence & cost'),
            array('id' => 'claude-haiku-4-5-20251001', 'name' => 'Claude Haiku 4.5', 'description' => 'Fastest & most compact model'),
            array('id' => 'claude-3-5-sonnet-20241022', 'name' => 'Claude 3.5 Sonnet (Previous)', 'description' => 'Previous generation stable model'),
            array('id' => 'claude-3-5-haiku-20241022', 'name' => 'Claude 3.5 Haiku (Previous)', 'description' => 'Previous generation fast model')
        );

        // Cache for 24 hours
        set_transient($cache_key, $models, 86400);

        return $models;
    }

}

class TAICS_Provider_Google {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'contents' => array(array('parts' => array(array('text' => $prompt)))),
            'generationConfig' => array(
                'temperature' => 0.7,
                'maxOutputTokens' => intval($args['word_count']) * 3 // Increased from *2 to *3 for complete content
            )
        );
        
        $model = $args['model'] ?: 'gemini-1.5-pro';
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . $args['api_key'];
        
        $response = wp_remote_post($url, array(
            'headers' => array('Content-Type' => 'application/json'),
            'body' => json_encode($request_data),
            'timeout' => 60
        ));
        
        if (is_wp_error($response)) {
            throw new Exception('WP remote post failed: ' . esc_html($response->get_error_message()));
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['error'])) {
            $error_message = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown Google API error';
            throw new Exception('Google API error: ' . esc_html($error_message));
        }

        if (!$data || !isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception(esc_html__('Google API error: Unexpected response format.', 'technodrome-ai-content-assistant'));
        }
        
        return trim($data['candidates'][0]['content']['parts'][0]['text']);
    }

    public static function get_available_models($api_key) {
        // Google doesn't provide a public models list endpoint
        // v3.5.1: Updated with latest Gemini 3 Pro and lite variants (Dec 2025)
        return array(
            array('id' => 'gemini-3-pro', 'name' => 'Gemini 3 Pro (Latest)', 'description' => 'Latest generation with advanced reasoning (Dec 2025)'),
            array('id' => 'gemini-2.5-pro', 'name' => 'Gemini 2.5 Pro', 'description' => 'Advanced reasoning & multimodal processing'),
            array('id' => 'gemini-2.5-flash', 'name' => 'Gemini 2.5 Flash', 'description' => 'Ultra-fast multimodal with extended context'),
            array('id' => 'gemini-2.5-flash-lite', 'name' => 'Gemini 2.5 Flash Lite', 'description' => 'Lightweight fast model for simple tasks'),
            array('id' => 'gemini-2.0-flash', 'name' => 'Gemini 2.0 Flash (Previous)', 'description' => 'Fast multimodal processing'),
            array('id' => 'gemini-2.0-flash-lite', 'name' => 'Gemini 2.0 Flash Lite (Previous)', 'description' => 'Lightweight previous generation'),
            array('id' => 'gemini-1.5-pro', 'name' => 'Gemini 1.5 Pro', 'description' => 'Large context window model (older)'),
            array('id' => 'gemini-1.5-flash', 'name' => 'Gemini 1.5 Flash', 'description' => 'Fast variant (older)')
        );
    }
}

class TAICS_Provider_Deepseek {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'deepseek-chat',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 3, // Increased from *2 to *3 for complete content
            'temperature' => 0.7
        );
        
        $response = wp_remote_post('https://api.deepseek.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 60
        ));
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || isset($data['error']) || !isset($data['choices'][0]['message']['content'])) {
            throw new Exception(esc_html__('DeepSeek API error', 'technodrome-ai-content-assistant'));
        }
        
        $content = trim($data['choices'][0]['message']['content']);
        return $content;
    }

    public static function get_available_models($api_key) {
        // v3.5.0: Validate API key before returning models
        if (empty($api_key)) {
            return array();
        }

        // Attempt to verify API key by making a lightweight API call
        $response = wp_remote_post('https://api.deepseek.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'model' => 'deepseek-chat',
                'messages' => array(array('role' => 'user', 'content' => 'test')),
                'max_tokens' => 10
            )),
            'timeout' => 10
        ));

        // If API key is invalid, return empty array (fetchModelsFromAPI will catch error)
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: DeepSeek API key validation failed');
            }
            return array();
        }

        // API key is valid, return hardcoded list of known DeepSeek models
        // v3.5.1: Updated with latest DeepSeek models (Dec 2025)
        return array(
            array('id' => 'deepseek-v3.5', 'name' => 'DeepSeek V3.5 (Latest)', 'description' => 'Latest general purpose model'),
            array('id' => 'deepseek-v3.2', 'name' => 'DeepSeek V3.2', 'description' => 'Improved general purpose model'),
            array('id' => 'deepseek-v3', 'name' => 'DeepSeek V3', 'description' => 'Flagship general purpose model'),
            array('id' => 'deepseek-r1', 'name' => 'DeepSeek R1', 'description' => 'Advanced reasoning at low cost'),
            array('id' => 'deepseek-r1-distill', 'name' => 'DeepSeek R1 Distill', 'description' => 'Distilled reasoning model')
        );
    }
}

class TAICS_Provider_Cohere {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'command-r-plus',
            'message' => $prompt,
            'max_tokens' => intval($args['word_count']) * 3, // Increased from *2 to *3 for complete content
            'temperature' => 0.7
        );
        
        $response = wp_remote_post('https://api.cohere.ai/v1/chat', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 60
        ));
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || isset($data['error']) || !isset($data['text'])) {
            throw new Exception(esc_html__('Cohere API error', 'technodrome-ai-content-assistant'));
        }
        
        $content = trim($data['text']);
        return $content;
    }

    public static function get_available_models($api_key) {
        // v3.5.0: Validate API key before returning models
        if (empty($api_key)) {
            return array();
        }

        // Attempt to verify API key by making a lightweight API call
        $response = wp_remote_post('https://api.cohere.ai/v1/chat', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'model' => 'command-r',
                'message' => 'test',
                'max_tokens' => 10
            )),
            'timeout' => 10
        ));

        // If API key is invalid, return empty array (fetchModelsFromAPI will catch error)
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Cohere API key validation failed');
            }
            return array();
        }

        // API key is valid, return hardcoded list of known Cohere models
        // v3.5.1: Updated with latest Cohere Command A models (Dec 2025)
        return array(
            array('id' => 'command-a-03-2025', 'name' => 'Command A 03 (Latest)', 'description' => 'Latest advanced reasoning model'),
            array('id' => 'command-r-plus', 'name' => 'Command R+ (Previous)', 'description' => 'Previous generation high capability'),
            array('id' => 'command-r', 'name' => 'Command R', 'description' => 'General conversation model'),
            array('id' => 'command-light', 'name' => 'Command Light', 'description' => 'Fast & lightweight option'),
            array('id' => 'command-nightly', 'name' => 'Command Nightly', 'description' => 'Experimental features')
        );
    }
}

class TAICS_Provider_Groq {
    public static function generate($args) {
        // v3.5.0: Groq - Ultra-fast inference provider
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'llama-3.3-70b-versatile',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 3,
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.groq.com/openai/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 60
        ));

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error']) || !isset($data['choices'][0]['message']['content'])) {
            throw new Exception(esc_html__('Groq API error', 'technodrome-ai-content-assistant'));
        }

        $content = trim($data['choices'][0]['message']['content']);
        return $content;
    }

    public static function get_available_models($api_key) {
        // v3.5.0: Validate API key before returning models
        if (empty($api_key)) {
            return array();
        }

        // Attempt to verify API key by making a lightweight API call
        $response = wp_remote_post('https://api.groq.com/openai/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'model' => 'llama-3.3-70b-versatile',
                'messages' => array(array('role' => 'user', 'content' => 'test')),
                'max_tokens' => 10
            )),
            'timeout' => 10
        ));

        // If API key is invalid, return empty array
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Groq API key validation failed');
            }
            return array();
        }

        // API key is valid, return list of available Groq models
        // v3.5.1: Updated with latest Groq models (Dec 2025)
        return array(
            array('id' => 'llama-3.3-70b-versatile', 'name' => 'Llama 3.3 70B Versatile', 'description' => 'Fastest ultra-high performance model'),
            array('id' => 'qwen-qwq-32b-preview', 'name' => 'Qwen QWQ 32B (Latest)', 'description' => 'Latest reasoning model'),
            array('id' => 'qwen-2.5-coder-32b', 'name' => 'Qwen 2.5 Coder 32B', 'description' => 'Code generation specialist'),
            array('id' => 'qwen-2.5-32b', 'name' => 'Qwen 2.5 32B', 'description' => 'General purpose model'),
            array('id' => 'deepseek-r1-distill-llama-70b', 'name' => 'DeepSeek R1 Distill Llama 70B', 'description' => 'Reasoning capabilities'),
            array('id' => 'mixtral-8x7b-32768', 'name' => 'Mixtral 8x7B', 'description' => 'Expert mixture model')
        );
    }
}

class TAICS_Provider_Together {
    public static function generate($args) {
        // v3.5.0: Together AI - Open models and variety
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'meta-llama/Meta-Llama-3.1-405B-Instruct',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 3,
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.together.xyz/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 60
        ));

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error']) || !isset($data['choices'][0]['message']['content'])) {
            throw new Exception(esc_html__('Together AI API error', 'technodrome-ai-content-assistant'));
        }

        $content = trim($data['choices'][0]['message']['content']);
        return $content;
    }

    public static function get_available_models($api_key) {
        // v3.5.1 FIXED: Format-only validation, no test API call (Together AI rejects test calls)
        if (empty($api_key)) {
            return array();
        }

        // Format validation only - Together AI keys are typically long alphanumeric strings
        // Support common patterns (uuid-like, alphanumeric, etc)
        if (!preg_match('/^[a-zA-Z0-9_\-]{20,}$/', $api_key)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Together AI API key format validation failed');
            }
            return array();
        }

        // Format is valid, return curated list of latest Together AI models
        // v3.5.1 ENHANCED: Together AI aggregates OpenAI, Google, and Chinese models (Qwen, DeepSeek)
        // Users can access same model via multiple providers with different API keys
        return array(
            // OpenAI models via Together AI
            array('id' => 'openai/gpt-4-turbo', 'name' => 'GPT-4 Turbo (via Together)', 'description' => 'OpenAI model available through Together'),
            array('id' => 'openai/gpt-3.5-turbo', 'name' => 'GPT-3.5 Turbo (via Together)', 'description' => 'Cost-effective OpenAI model'),
            // Google Gemini via Together AI (if available)
            array('id' => 'google/gemini-pro', 'name' => 'Gemini Pro (via Together)', 'description' => 'Google model through Together'),
            // Latest efficient models
            array('id' => 'nvidia/nemotron-3-nano', 'name' => 'Nvidia Nemotron 3 Nano (Latest)', 'description' => 'Latest efficient model from Nvidia'),
            // Llama models
            array('id' => 'meta-llama/Meta-Llama-3.1-405B-Instruct', 'name' => 'Llama 3.1 405B', 'description' => 'Largest most powerful open model'),
            array('id' => 'meta-llama/Meta-Llama-3.1-70B-Instruct', 'name' => 'Llama 3.1 70B', 'description' => 'High-performance balanced model'),
            array('id' => 'meta-llama/Meta-Llama-3.1-8B-Instruct', 'name' => 'Llama 3.1 8B', 'description' => 'Fast lightweight model'),
            // Qwen models (Chinese - latest and most used)
            array('id' => 'Qwen/Qwen2.5-72B-Instruct', 'name' => 'Qwen 2.5 72B (Latest Chinese)', 'description' => 'Latest Qwen multilingual model'),
            array('id' => 'Qwen/Qwen2-72B-Instruct', 'name' => 'Qwen 2 72B', 'description' => 'Previous Qwen generation'),
            // DeepSeek models (Chinese - advanced and cost-effective)
            array('id' => 'deepseek-ai/DeepSeek-V3', 'name' => 'DeepSeek V3 (Latest)', 'description' => 'Latest DeepSeek general purpose'),
            array('id' => 'deepseek-ai/DeepSeek-R1', 'name' => 'DeepSeek R1', 'description' => 'Advanced reasoning model at low cost'),
            array('id' => 'deepseek-ai/DeepSeek-Coder', 'name' => 'DeepSeek Coder', 'description' => 'Specialized for code generation')
        );
    }
}

class TAICS_Provider_Mistral {
    public static function generate($args) {
        // v3.5.0: Mistral AI - Premium open models
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'mistral-large-latest',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 3,
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.mistral.ai/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 60
        ));

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error']) || !isset($data['choices'][0]['message']['content'])) {
            throw new Exception(esc_html__('Mistral AI API error', 'technodrome-ai-content-assistant'));
        }

        $content = trim($data['choices'][0]['message']['content']);
        return $content;
    }

    public static function get_available_models($api_key) {
        // v3.5.0: Validate API key before returning models
        if (empty($api_key)) {
            return array();
        }

        // Attempt to verify API key by making a lightweight API call
        $response = wp_remote_post('https://api.mistral.ai/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'model' => 'mistral-large-latest',
                'messages' => array(array('role' => 'user', 'content' => 'test')),
                'max_tokens' => 10
            )),
            'timeout' => 10
        ));

        // If API key is invalid, return empty array
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Mistral AI API key validation failed');
            }
            return array();
        }

        // API key is valid, return list of available Mistral models
        // v3.5.1: Updated with latest Mistral models (Dec 2025)
        return array(
            array('id' => 'mistral-large-latest', 'name' => 'Mistral Large (Latest)', 'description' => 'Premier high-performance model'),
            array('id' => 'mistral-small-latest', 'name' => 'Mistral Small (Latest)', 'description' => 'Efficient general purpose model'),
            array('id' => 'codestral-latest', 'name' => 'Codestral (Latest)', 'description' => 'Specialized for code generation'),
            array('id' => 'mistral-nemo', 'name' => 'Mistral Nemo', 'description' => 'Advanced efficient model'),
            array('id' => 'ministral-3b-latest', 'name' => 'Ministral 3B (Latest)', 'description' => 'Smallest ultra-fast model'),
            array('id' => 'ministral-8b-latest', 'name' => 'Ministral 8B (Latest)', 'description' => 'Lightweight but capable')
        );
    }
}

class TAICS_AI_Providers {
    /**
     * Get all available AI models
     * 
     * @return array Array of provider => models
     */
    public static function get_all_models() {
        // v3.5.0: Added Groq, Together AI, and Mistral AI providers
        return array(
            'openai' => array('gpt-4o', 'gpt-4', 'gpt-3.5-turbo'),
            'anthropic' => array('claude-3-5-sonnet-20241022', 'claude-3-opus'),
            'google' => array('gemini-1.5-pro', 'gemini-1.0'),
            'deepseek' => array('deepseek-chat'),
            'cohere' => array('command-r-plus'),
            'groq' => array('llama-3.3-70b-versatile'),
            'together' => array('meta-llama/Meta-Llama-3.1-405B-Instruct'),
            'mistral' => array('mistral-large-latest')
        );
    }
    
    /**
     * Get provider display names
     * 
     * @return array Array of provider => display name
     */
    public static function get_provider_names() {
        // v3.5.0: Added Groq, Together AI, and Mistral AI providers
        return array(
            'openai' => esc_html__('OpenAI', 'technodrome-ai-content-assistant'),
            'anthropic' => esc_html__('Anthropic', 'technodrome-ai-content-assistant'),
            'google' => esc_html__('Google', 'technodrome-ai-content-assistant'),
            'deepseek' => esc_html__('DeepSeek', 'technodrome-ai-content-assistant'),
            'cohere' => esc_html__('Cohere', 'technodrome-ai-content-assistant'),
            'groq' => esc_html__('Groq', 'technodrome-ai-content-assistant'),
            'together' => esc_html__('Together AI', 'technodrome-ai-content-assistant'),
            'mistral' => esc_html__('Mistral AI', 'technodrome-ai-content-assistant'),
            'demo' => esc_html__('Demo Mode', 'technodrome-ai-content-assistant')
        );
    }
    
    /**
     * Check if provider is available
     * 
     * @param string $provider Provider name
     * @return bool Whether provider is available
     */
    public static function is_provider_available($provider) {
        $providers = array_keys(self::get_all_models());
        $providers[] = 'demo'; // Demo is always available
        
        return in_array($provider, $providers, true);
    }
    
    /**
     * Validate API key format for provider
     * 
     * @param string $provider Provider name
     * @param string $api_key API key to validate
     * @return bool Whether API key format is valid
     */
    public static function validate_api_key_format($provider, $api_key) {
        if (empty($api_key)) {
            return false;
        }
        
        switch ($provider) {
            case 'openai':
                return preg_match('/^sk-[a-zA-Z0-9]{48,}$/', $api_key); // v3.5.0: Allow variable length

            case 'anthropic':
                // v3.5.0 FIXED: Support newer Anthropic key format like sk-ant-api03--MT...
                // Anthropic keys can have dashes and numbers in various positions
                return preg_match('/^sk-ant-[a-zA-Z0-9_\-]{30,}$/', $api_key) || preg_match('/^sk-ant-[a-zA-Z0-9]+$/', $api_key);

            case 'google':
                return preg_match('/^[a-zA-Z0-9\-_]{20,}$/', $api_key); // v3.5.0: Flexible API key format

            case 'deepseek':
                // v3.5.0 FIXED: DeepSeek keys can also have variations
                return preg_match('/^sk-[a-zA-Z0-9]{48,}$/', $api_key) || preg_match('/^sk-[a-zA-Z0-9_\-]{40,}$/', $api_key);

            case 'cohere':
                return preg_match('/^[a-zA-Z0-9\-_]{30,}$/', $api_key); // v3.5.0: Fixed - support variable length

            case 'groq':
                // v3.5.0: Groq API keys start with gsk_ or similar, typically 40+ chars
                return preg_match('/^[a-zA-Z0-9_\-]{20,}$/', $api_key);

            case 'together':
                // v3.5.0: Together AI API keys are typically hex format or alphanumeric
                return preg_match('/^[a-f0-9]{32,}$/i', $api_key) || preg_match('/^[a-zA-Z0-9]{50,}$/', $api_key);

            case 'mistral':
                // v3.5.0: Mistral API keys are alphanumeric, typically 32+ chars
                return preg_match('/^[a-zA-Z0-9]{32,}$/', $api_key);

            default:
                return false;
        }
    }
    
    /**
     * Get default model for provider
     * 
     * @param string $provider Provider name
     * @return string Default model name
     */
    public static function get_default_model($provider) {
        $models = self::get_all_models();
        
        if (!isset($models[$provider]) || empty($models[$provider])) {
            return '';
        }
        
        return $models[$provider][0]; // Return first model as default
    }
}