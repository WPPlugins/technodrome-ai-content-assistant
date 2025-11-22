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