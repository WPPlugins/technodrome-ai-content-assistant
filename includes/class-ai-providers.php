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
            'max_tokens' => intval($args['word_count']) * 5, // v4.1.2: Increased from *3 to *5 for non-English languages
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120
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
            'max_tokens' => intval($args['word_count']) * 5, // v4.1.2: Increased from *3 to *5 for non-English languages
            'messages' => array(array('role' => 'user', 'content' => $prompt))
        );

        $response = wp_remote_post('https://api.anthropic.com/v1/messages', array(
            'headers' => array(
                'x-api-key' => $args['api_key'],
                'Content-Type' => 'application/json',
                'anthropic-version' => '2023-06-01'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120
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
        // v4.1.0: Updated Feb 2026 with latest Claude models
        $models = array(
            array('id' => 'claude-opus-4.6', 'name' => 'Claude Opus 4.6 (Latest)', 'description' => 'Premium reasoning - Released Feb 5, 2026'),
            array('id' => 'claude-sonnet-4.5', 'name' => 'Claude Sonnet 4.5', 'description' => 'Balanced performance and cost'),
            array('id' => 'claude-haiku-4.5', 'name' => 'Claude Haiku 4.5', 'description' => 'Fast and affordable'),
            array('id' => 'claude-3-7-sonnet', 'name' => 'Claude 3.7 Sonnet', 'description' => 'Legacy stable'),
            array('id' => 'claude-sonnet-4', 'name' => 'Claude Sonnet 4', 'description' => 'Previous generation')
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
                'maxOutputTokens' => intval($args['word_count']) * 5 // v4.1.2: Increased from *3 to *5 for non-English languages
            )
        );
        
        $model = $args['model'] ?: 'gemini-1.5-pro';
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . $args['api_key'];

        $response = wp_remote_post($url, array(
            'headers' => array('Content-Type' => 'application/json'),
            'body' => json_encode($request_data),
            'timeout' => 120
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
        // v4.0.6: Fetch models from API instead of hardcoded list
        if (empty($api_key)) {
            return array();
        }

        // Google Gemini has a models endpoint
        $response = wp_remote_get('https://generativelanguage.googleapis.com/v1beta/models?key=' . $api_key, array(
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Google API error: ' . $response->get_error_message());
            }
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $error_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Google API error: ' . $error_msg);
            }
            return array();
        }

        // Parse models from API response
        $models = array();
        if (isset($data['models']) && is_array($data['models'])) {
            foreach ($data['models'] as $model) {
                if (isset($model['name'])) {
                    // Extract model ID from name (e.g., "models/gemini-pro" -> "gemini-pro")
                    $model_id = str_replace('models/', '', $model['name']);
                    // Only include models that support generateContent
                    if (isset($model['supportedGenerationMethods']) &&
                        in_array('generateContent', $model['supportedGenerationMethods'])) {
                        $models[] = array(
                            'id' => sanitize_text_field($model_id),
                            'name' => sanitize_text_field($model_id),
                            'description' => isset($model['displayName']) ? sanitize_text_field($model['displayName']) : ''
                        );
                    }
                }
            }
        }

        // v4.1.0: No hardcoded fallback - models only from API
        return $models;
    }
}

class TAICS_Provider_Deepseek {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'deepseek-chat',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 5, // v4.1.2: Increased from *3 to *5 for non-English languages
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.deepseek.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120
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
        // v4.0.6: Fetch models from API instead of hardcoded list
        if (empty($api_key)) {
            return array();
        }

        // DeepSeek uses OpenAI-compatible API
        $response = wp_remote_get('https://api.deepseek.com/v1/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: DeepSeek API error: ' . $response->get_error_message());
            }
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $error_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: DeepSeek API error: ' . $error_msg);
            }
            return array();
        }

        // Parse models from API response
        $models = array();
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $model) {
                if (isset($model['id'])) {
                    $models[] = array(
                        'id' => sanitize_text_field($model['id']),
                        'name' => sanitize_text_field($model['id']),
                        'description' => ''
                    );
                }
            }
        }

        // v4.1.0: No hardcoded fallback - models only from API
        return $models;
    }
}

class TAICS_Provider_Cohere {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'command-r-plus',
            'message' => $prompt,
            'max_tokens' => intval($args['word_count']) * 5, // v4.1.2: Increased from *3 to *5 for non-English languages
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.cohere.ai/v1/chat', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120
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
        // v4.0.6: Fetch models from API instead of hardcoded list
        if (empty($api_key)) {
            return array();
        }

        // Cohere has a models endpoint
        $response = wp_remote_get('https://api.cohere.ai/v1/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Cohere API error: ' . $response->get_error_message());
            }
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $error_msg = isset($data['message']) ? $data['message'] : 'Unknown error';
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Cohere API error: ' . $error_msg);
            }
            return array();
        }

        // Parse models from API response
        $models = array();
        if (isset($data['models']) && is_array($data['models'])) {
            foreach ($data['models'] as $model) {
                if (isset($model['name'])) {
                    $models[] = array(
                        'id' => sanitize_text_field($model['name']),
                        'name' => sanitize_text_field($model['name']),
                        'description' => isset($model['description']) ? sanitize_text_field($model['description']) : ''
                    );
                }
            }
        }

        // v4.1.0: No hardcoded fallback - models only from API
        return $models;
    }
}

class TAICS_Provider_Groq {
    public static function generate($args) {
        // v3.5.0: Groq - Ultra-fast inference provider
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'llama-3.3-70b-versatile',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 5, // v4.1.2: Increased from *3 to *5 for non-English languages
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.groq.com/openai/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120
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
        // v4.0.6: Fetch models from API instead of hardcoded list
        if (empty($api_key)) {
            return array();
        }

        // Groq uses OpenAI-compatible API
        $response = wp_remote_get('https://api.groq.com/openai/v1/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Groq API error: ' . $response->get_error_message());
            }
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $error_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Groq API error: ' . $error_msg);
            }
            return array();
        }

        // Parse models from API response
        $models = array();
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $model) {
                if (isset($model['id'])) {
                    $models[] = array(
                        'id' => sanitize_text_field($model['id']),
                        'name' => sanitize_text_field($model['id']),
                        'description' => ''
                    );
                }
            }
        }

        // v4.1.0: No hardcoded fallback - models only from API
        return $models;
    }
}

class TAICS_Provider_Together {
    public static function generate($args) {
        // v3.5.0: Together AI - Open models and variety
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'meta-llama/Meta-Llama-3.1-405B-Instruct',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 5, // v4.1.2: Increased from *3 to *5 for non-English languages
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.together.xyz/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120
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
        // v4.0.6: Fetch models from API instead of hardcoded list
        if (empty($api_key)) {
            return array();
        }

        // Together AI uses OpenAI-compatible API
        $response = wp_remote_get('https://api.together.xyz/v1/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Together AI API error: ' . $response->get_error_message());
            }
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $error_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Together AI API error: ' . $error_msg);
            }
            return array();
        }

        // Parse models from API response
        $models = array();
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $model) {
                if (isset($model['id'])) {
                    $models[] = array(
                        'id' => sanitize_text_field($model['id']),
                        'name' => sanitize_text_field($model['id']),
                        'description' => ''
                    );
                }
            }
        } elseif (is_array($data) && !isset($data['data'])) {
            // Some APIs return array directly
            foreach ($data as $model) {
                if (isset($model['id'])) {
                    $models[] = array(
                        'id' => sanitize_text_field($model['id']),
                        'name' => sanitize_text_field($model['id']),
                        'description' => ''
                    );
                }
            }
        }

        // v4.1.0: No hardcoded fallback - models only from API
        return $models;
    }
}

class TAICS_Provider_Mistral {
    public static function generate($args) {
        // v3.5.0: Mistral AI - Premium open models
        $prompt = TAICS_Content_Generator::build_prompt($args);
        $request_data = array(
            'model' => $args['model'] ?: 'mistral-large-latest',
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => intval($args['word_count']) * 5, // v4.1.2: Increased from *3 to *5 for non-English languages
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://api.mistral.ai/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120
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
        // v4.0.6: Fetch models from API instead of hardcoded list
        if (empty($api_key)) {
            return array();
        }

        // Mistral uses OpenAI-compatible API
        $response = wp_remote_get('https://api.mistral.ai/v1/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Mistral AI API error: ' . $response->get_error_message());
            }
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $error_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: Mistral AI API error: ' . $error_msg);
            }
            return array();
        }

        // Parse models from API response
        $models = array();
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $model) {
                if (isset($model['id'])) {
                    $models[] = array(
                        'id' => sanitize_text_field($model['id']),
                        'name' => sanitize_text_field($model['id']),
                        'description' => ''
                    );
                }
            }
        }

        // v4.1.0: No hardcoded fallback - models only from API
        return $models;
    }
}

class TAICS_Provider_GLM {
    public static function generate($args) {
        $prompt = TAICS_Content_Generator::build_prompt($args);
        
        // GLM API uses different endpoint structure
        $request_data = array(
            'model' => $args['model'] ?: 'glm-4-flash',
            'messages' => array(
                array('role' => 'user', 'content' => $prompt)
            ),
            'max_tokens' => intval($args['word_count']) * 5, // v4.1.2: Increased from *3 to *5 for non-English languages
            'temperature' => 0.7
        );

        $response = wp_remote_post('https://open.bigmodel.cn/api/paas/v4/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $args['api_key'],
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($request_data),
            'timeout' => 120
        ));

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error']) || !isset($data['choices'][0]['message']['content'])) {
            throw new Exception(esc_html__('GLM API error', 'technodrome-ai-content-assistant'));
        }

        $content = trim($data['choices'][0]['message']['content']);
        return $content;
    }

    public static function get_available_models($api_key) {
        // v4.1.0: Fetch models from API instead of hardcoded list
        if (empty($api_key)) {
            return array();
        }

        // GLM uses OpenAI-compatible API
        $response = wp_remote_get('https://open.bigmodel.cn/api/paas/v4/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: GLM API error: ' . $response->get_error_message());
            }
            return array();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!$data || isset($data['error'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                $error_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('TAICS: GLM API error: ' . $error_msg);
            }
            return array();
        }

        // Parse models from API response
        $models = array();
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $model) {
                if (isset($model['id'])) {
                    $models[] = array(
                        'id' => sanitize_text_field($model['id']),
                        'name' => sanitize_text_field($model['id']),
                        'description' => ''
                    );
                }
            }
        }

        // v4.1.0: No hardcoded fallback - models only from API
        return $models;
    }
}

class TAICS_AI_Providers {
    /**
     * Get all available AI models
     * 
     * @return array Array of provider => models
     */
    public static function get_all_models() {
        // v4.1.0: Added GLM (Zhipu AI) provider, removed hardcoded lists
        // Models are now fetched dynamically from API
        return array(
            'openai' => array(),
            'anthropic' => array(),
            'google' => array(),
            'deepseek' => array(),
            'cohere' => array(),
            'groq' => array(),
            'together' => array(),
            'mistral' => array(),
            'glm' => array()
        );
    }
    
    /**
     * Get provider display names
     *
     * @return array Array of provider => display name
     */
    public static function get_provider_names() {
        // v4.1.0: Added GLM (Zhipu AI) provider
        return array(
            'openai' => esc_html__('OpenAI', 'technodrome-ai-content-assistant'),
            'anthropic' => esc_html__('Anthropic', 'technodrome-ai-content-assistant'),
            'google' => esc_html__('Google', 'technodrome-ai-content-assistant'),
            'deepseek' => esc_html__('DeepSeek', 'technodrome-ai-content-assistant'),
            'cohere' => esc_html__('Cohere', 'technodrome-ai-content-assistant'),
            'groq' => esc_html__('Groq', 'technodrome-ai-content-assistant'),
            'together' => esc_html__('Together AI', 'technodrome-ai-content-assistant'),
            'mistral' => esc_html__('Mistral AI', 'technodrome-ai-content-assistant'),
            'glm' => esc_html__('GLM (Zhipu AI)', 'technodrome-ai-content-assistant'),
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

            case 'glm':
                // v4.1.0: GLM (Zhipu AI) API keys are alphanumeric, typically 32+ chars
                return preg_match('/^[a-zA-Z0-9_\-]{30,}$/', $api_key);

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
        // v4.2.0: Return default models for each provider (Updated Feb 2026)
        $defaults = array(
            'openai' => 'gpt-5.2',
            'anthropic' => 'claude-4-opus-20260210',
            'google' => 'gemini-3-pro',
            'deepseek' => 'deepseek-v3.2',
            'cohere' => 'command-r7-plus',
            'groq' => 'llama-4-maverick-17b-it',
            'together' => 'meta-llama/Llama-4-Maverick-17B-Instruct',
            'mistral' => 'mistral-3-large',
            'glm' => 'glm-5-pro'
        );
        
        return isset($defaults[$provider]) ? $defaults[$provider] : '';
    }
}