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
    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     * @param string $api_key Ignorisano — zadržano radi obrnutne kompatibilnosti.
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('openai');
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

    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('anthropic');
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

    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('google');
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

    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('deepseek');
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

    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('cohere');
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

    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('groq');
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

    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('together');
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

    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('mistral');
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

    /**
     * v4.2.0: Delegira na centralni katalog (single source of truth).
     */
    public static function get_available_models($api_key = '') {
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_hardcoded_models('glm');
    }
}

class TAICS_AI_Providers {
    /**
     * Get all available AI models
     * 
     * @return array Array of provider => models
     */
    public static function get_all_models() {
        // v4.2.0: Delegira na centralni katalog (single source of truth)
        if (!class_exists('TAICS_Model_Manager')) {
            require_once plugin_dir_path(__FILE__) . 'class-model-manager.php';
        }
        return TAICS_Model_Manager::get_all_models();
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
            'openai' => 'gpt-5.5',
            'anthropic' => 'claude-opus-4-7',
            'google' => 'gemini-3.1-pro-preview',
            'deepseek' => 'deepseek-v4-pro',
            'cohere' => 'command-a-03-2025',
            'groq' => 'meta-llama/llama-4-scout-17b-16e-instruct',
            'together' => 'meta-llama/Llama-4-Maverick-17B-Instruct',
            'mistral' => 'mistral-large-2512',
            'glm' => 'glm-5.1'
        );
        
        return isset($defaults[$provider]) ? $defaults[$provider] : '';
    }
}