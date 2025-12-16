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
        // Anthropic doesn't provide a public models list endpoint
        // Return hardcoded list of known Claude models
        return array(
            array('id' => 'claude-4-opus-20250514', 'name' => 'Claude 4 Opus (Latest)', 'description' => 'Most powerful reasoning'),
            array('id' => 'claude-4-sonnet-20250514', 'name' => 'Claude 4 Sonnet', 'description' => 'Best balance speed/quality'),
            array('id' => 'claude-3-5-sonnet-20241022', 'name' => 'Claude 3.5 Sonnet', 'description' => 'Previous generation'),
            array('id' => 'claude-3-5-haiku-20241022', 'name' => 'Claude 3.5 Haiku', 'description' => 'Lightning fast responses')
        );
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
        // Return hardcoded list of known Google models
        return array(
            array('id' => 'gemini-2.5-pro', 'name' => 'Gemini 2.5 Pro (Latest)', 'description' => 'Advanced reasoning & multimodal'),
            array('id' => 'gemini-2.0-flash', 'name' => 'Gemini 2.0 Flash', 'description' => 'Fast multimodal processing'),
            array('id' => 'gemini-1.5-pro', 'name' => 'Gemini 1.5 Pro', 'description' => 'Large context window'),
            array('id' => 'gemini-1.5-flash', 'name' => 'Gemini 1.5 Flash', 'description' => 'Fast & efficient'),
            array('id' => 'gemini-1.0-pro', 'name' => 'Gemini 1.0 Pro', 'description' => 'Stable & reliable')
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
        // DeepSeek doesn't provide a public models list endpoint
        // Return hardcoded list of known DeepSeek models
        return array(
            array('id' => 'deepseek-r1', 'name' => 'DeepSeek R1 (Latest)', 'description' => 'Advanced reasoning at low cost'),
            array('id' => 'deepseek-v3', 'name' => 'DeepSeek V3', 'description' => 'General purpose model'),
            array('id' => 'deepseek-coder', 'name' => 'DeepSeek Coder', 'description' => 'Coding specialist'),
            array('id' => 'deepseek-chat', 'name' => 'DeepSeek Chat', 'description' => 'Conversational AI')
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
        // Cohere doesn't provide a public models list endpoint
        // Return hardcoded list of known Cohere models
        return array(
            array('id' => 'command-r-plus', 'name' => 'Command R+ (Latest)', 'description' => 'Enhanced reasoning and longer context'),
            array('id' => 'command-r', 'name' => 'Command R', 'description' => 'General conversation and generation'),
            array('id' => 'command-light', 'name' => 'Command Light', 'description' => 'Fast and lightweight'),
            array('id' => 'command-nightly', 'name' => 'Command Nightly', 'description' => 'Experimental features and improvements')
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
        return array(
            'openai' => array('gpt-4o', 'gpt-4', 'gpt-3.5-turbo'),
            'anthropic' => array('claude-3-5-sonnet-20241022', 'claude-3-opus'),
            'google' => array('gemini-1.5-pro', 'gemini-1.0'),
            'deepseek' => array('deepseek-chat'),
            'cohere' => array('command-r-plus')
        );
    }
    
    /**
     * Get provider display names
     * 
     * @return array Array of provider => display name
     */
    public static function get_provider_names() {
        return array(
            'openai' => esc_html__('OpenAI', 'technodrome-ai-content-assistant'),
            'anthropic' => esc_html__('Anthropic', 'technodrome-ai-content-assistant'),
            'google' => esc_html__('Google', 'technodrome-ai-content-assistant'),
            'deepseek' => esc_html__('DeepSeek', 'technodrome-ai-content-assistant'),
            'cohere' => esc_html__('Cohere', 'technodrome-ai-content-assistant'),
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
                return preg_match('/^sk-[a-zA-Z0-9]{48}$/', $api_key);
            
            case 'anthropic':
                return preg_match('/^sk-ant-[a-zA-Z0-9\-_]{95}$/', $api_key);
            
            case 'google':
                return preg_match('/^[a-zA-Z0-9\-_]{39}$/', $api_key);
            
            case 'deepseek':
                return preg_match('/^sk-[a-zA-Z0-9]{48}$/', $api_key);
            
            case 'cohere':
                return preg_match('/^[a-zA-Z0-9\-_]{40}$/', $api_key);
            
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