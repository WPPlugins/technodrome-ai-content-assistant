<?php
/**
 * AI Providers Class
 *
 * @package TAICS_Content_Assistant
 * @version 1.0.0
 * @author Technodrome
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class TAICS_AI_Providers {
    
    /**
     * Get all available AI models organized by provider
     */
    public function get_all_models() {
        return array(
            'openai' => $this->get_openai_models(),
            'anthropic' => $this->get_anthropic_models(),
            'google' => $this->get_google_models(),
            'deepseek' => $this->get_deepseek_models(),
            'cohere' => $this->get_cohere_models()
        );
    }
    
    /**
     * Get OpenAI models - Latest 2025
     */
    public function get_openai_models() {
        return array(
            array(
                'id' => 'gpt-4.1',
                'name' => 'GPT-4.1 (Latest 2025)',
                'description' => 'Most advanced reasoning & coding',
                'max_tokens' => 128000,
                'cost_per_1k' => 0.06
            ),
            array(
                'id' => 'gpt-4.1-mini',
                'name' => 'GPT-4.1 Mini',
                'description' => 'Fast & cost-effective',
                'max_tokens' => 128000,
                'cost_per_1k' => 0.003
            ),
            array(
                'id' => 'gpt-4o',
                'name' => 'GPT-4o',
                'description' => 'Multimodal flagship',
                'max_tokens' => 128000,
                'cost_per_1k' => 0.005
            ),
            array(
                'id' => 'gpt-4-turbo',
                'name' => 'GPT-4 Turbo',
                'description' => 'Legacy high-performance',
                'max_tokens' => 128000,
                'cost_per_1k' => 0.01
            ),
            array(
                'id' => 'gpt-3.5-turbo',
                'name' => 'GPT-3.5 Turbo',
                'description' => 'Fast & affordable',
                'max_tokens' => 16384,
                'cost_per_1k' => 0.002
            )
        );
    }
    
    /**
     * Get Anthropic Claude models - Latest 2025
     */
    public function get_anthropic_models() {
        return array(
            array(
                'id' => 'claude-4-opus-20250514',
                'name' => 'Claude 4 Opus (Latest)',
                'description' => 'Most powerful reasoning',
                'max_tokens' => 200000,
                'cost_per_1k' => 0.075
            ),
            array(
                'id' => 'claude-4-sonnet-20250514',
                'name' => 'Claude 4 Sonnet',
                'description' => 'Best balance speed/quality',
                'max_tokens' => 200000,
                'cost_per_1k' => 0.015
            ),
            array(
                'id' => 'claude-3-5-sonnet-20241022',
                'name' => 'Claude 3.5 Sonnet',
                'description' => 'Previous generation',
                'max_tokens' => 200000,
                'cost_per_1k' => 0.003
            ),
            array(
                'id' => 'claude-3-5-haiku-20241022',
                'name' => 'Claude 3.5 Haiku',
                'description' => 'Lightning fast responses',
                'max_tokens' => 200000,
                'cost_per_1k' => 0.0008
            )
        );
    }
    
    /**
     * Get Google Gemini models - Latest 2025
     */
    public function get_google_models() {
        return array(
            array(
                'id' => 'gemini-2.5-pro',
                'name' => 'Gemini 2.5 Pro (Latest)',
                'description' => 'Advanced reasoning & multimodal',
                'max_tokens' => 2000000,
                'cost_per_1k' => 0.0125
            ),
            array(
                'id' => 'gemini-2.0-flash',
                'name' => 'Gemini 2.0 Flash',
                'description' => 'Fast multimodal processing',
                'max_tokens' => 1000000,
                'cost_per_1k' => 0.002
            ),
            array(
                'id' => 'gemini-1.5-pro',
                'name' => 'Gemini 1.5 Pro',
                'description' => 'Large context window',
                'max_tokens' => 2000000,
                'cost_per_1k' => 0.007
            ),
            array(
                'id' => 'gemini-1.5-flash',
                'name' => 'Gemini 1.5 Flash',
                'description' => 'Fast & efficient',
                'max_tokens' => 1000000,
                'cost_per_1k' => 0.0005
            ),
            array(
                'id' => 'gemini-1.0-pro',
                'name' => 'Gemini 1.0 Pro',
                'description' => 'Stable & reliable',
                'max_tokens' => 32768,
                'cost_per_1k' => 0.001
            )
        );
    }
    
    /**
     * Get DeepSeek models - Latest 2025
     */
    public function get_deepseek_models() {
        return array(
            array(
                'id' => 'deepseek-r1',
                'name' => 'DeepSeek R1 (Latest)',
                'description' => 'Advanced reasoning at low cost',
                'max_tokens' => 65536,
                'cost_per_1k' => 0.0005
            ),
            array(
                'id' => 'deepseek-v3',
                'name' => 'DeepSeek V3',
                'description' => 'General purpose model',
                'max_tokens' => 65536,
                'cost_per_1k' => 0.0003
            ),
            array(
                'id' => 'deepseek-coder',
                'name' => 'DeepSeek Coder',
                'description' => 'Coding specialist',
                'max_tokens' => 65536,
                'cost_per_1k' => 0.0003
            ),
            array(
                'id' => 'deepseek-chat',
                'name' => 'DeepSeek Chat',
                'description' => 'Conversational AI',
                'max_tokens' => 32768,
                'cost_per_1k' => 0.0002
            )
        );
    }
    
    /**
     * Get Cohere models - Latest 2025
     */
    public function get_cohere_models() {
        return array(
            array(
                'id' => 'command-r-plus',
                'name' => 'Command R+ (Latest)',
                'description' => 'Enhanced capabilities',
                'max_tokens' => 128000,
                'cost_per_1k' => 0.003
            ),
            array(
                'id' => 'command-r',
                'name' => 'Command R',
                'description' => 'General conversation',
                'max_tokens' => 128000,
                'cost_per_1k' => 0.0015
            ),
            array(
                'id' => 'command-light',
                'name' => 'Command Light',
                'description' => 'Fast & lightweight',
                'max_tokens' => 4096,
                'cost_per_1k' => 0.0003
            ),
            array(
                'id' => 'command-nightly',
                'name' => 'Command Nightly',
                'description' => 'Experimental features',
                'max_tokens' => 128000,
                'cost_per_1k' => 0.003
            )
        );
    }
    
    /**
     * Get models for specific provider
     */
    public function get_provider_models($provider) {
        $all_models = $this->get_all_models();
        return isset($all_models[$provider]) ? $all_models[$provider] : array();
    }
    
    /**
     * Get provider information and links
     */
    public function get_provider_info() {
        return array(
            'openai' => array(
                'name' => 'OpenAI',
                'description' => '🧠 OpenAI GPT models - Latest: GPT-4.1',
                'website' => 'https://platform.openai.com',
                'api_docs' => 'https://platform.openai.com/docs',
                'signup_url' => 'https://platform.openai.com/signup',
                'pricing_url' => 'https://openai.com/pricing',
                'features' => array(
                    'Advanced reasoning',
                    'Code generation',
                    'Multiple languages',
                    'Fast responses'
                )
            ),
            'anthropic' => array(
                'name' => 'Anthropic',
                'description' => '🎯 Anthropic Claude models - Latest: Claude 4',
                'website' => 'https://console.anthropic.com',
                'api_docs' => 'https://docs.anthropic.com',
                'signup_url' => 'https://console.anthropic.com',
                'pricing_url' => 'https://www.anthropic.com/pricing',
                'features' => array(
                    'Constitutional AI',
                    'Long context windows',
                    'Safe & helpful',
                    'Advanced reasoning'
                )
            ),
            'google' => array(
                'name' => 'Google',
                'description' => '🌟 Google Gemini models - Latest: Gemini 2.5 Pro',
                'website' => 'https://ai.google.dev',
                'api_docs' => 'https://ai.google.dev/docs',
                'signup_url' => 'https://makersuite.google.com',
                'pricing_url' => 'https://ai.google.dev/pricing',
                'features' => array(
                    'Multimodal capabilities',
                    'Large context windows',
                    'Fast processing',
                    'Google integration'
                )
            ),
            'deepseek' => array(
                'name' => 'DeepSeek',
                'description' => '🔍 DeepSeek models - Latest: R1 with advanced reasoning',
                'website' => 'https://platform.deepseek.com',
                'api_docs' => 'https://platform.deepseek.com/api-docs',
                'signup_url' => 'https://platform.deepseek.com',
                'pricing_url' => 'https://platform.deepseek.com/pricing',
                'features' => array(
                    'Cost-effective',
                    'Advanced reasoning',
                    'Code specialization',
                    'High performance'
                )
            ),
            'cohere' => array(
                'name' => 'Cohere',
                'description' => '⚡ Cohere Command models - Latest: R+',
                'website' => 'https://dashboard.cohere.ai',
                'api_docs' => 'https://docs.cohere.com',
                'signup_url' => 'https://dashboard.cohere.ai/register',
                'pricing_url' => 'https://cohere.com/pricing',
                'features' => array(
                    'Enterprise-ready',
                    'Multilingual',
                    'RAG capabilities',
                    'Fine-tuning'
                )
            )
        );
    }
    
    /**
     * Get models formatted for JavaScript
     */
    public function get_models_for_js() {
        $all_models = $this->get_all_models();
        $js_models = array();
        
        foreach ($all_models as $provider => $models) {
            $js_models[$provider] = array();
            foreach ($models as $model) {
                $js_models[$provider][] = array(
                    'id' => $model['id'],
                    'name' => $model['name'],
                    'description' => $model['description']
                );
            }
        }
        
        return $js_models;
    }
    
    /**
     * Validate API key format for specific provider
     */
    public function validate_api_key_format($provider, $api_key) {
        if (empty($api_key)) {
            return false;
        }
        
        switch ($provider) {
            case 'openai':
                // OpenAI keys start with sk-
                return preg_match('/^sk-[a-zA-Z0-9]{48,}$/', $api_key);
                
            case 'anthropic':
                // Anthropic keys start with sk-ant-
                return preg_match('/^sk-ant-[a-zA-Z0-9_-]{95,}$/', $api_key);
                
            case 'google':
                // Google API keys are 39 characters
                return preg_match('/^[A-Za-z0-9_-]{39}$/', $api_key);
                
            case 'deepseek':
                // DeepSeek keys start with sk-
                return preg_match('/^sk-[a-zA-Z0-9]{48,}$/', $api_key);
                
            case 'cohere':
                // Cohere keys are usually 40 characters
                return preg_match('/^[A-Za-z0-9]{40}$/', $api_key);
                
            default:
                return false;
        }
    }
    
    /**
     * Get default model for provider
     */
    public function get_default_model($provider) {
        $defaults = array(
            'openai' => 'gpt-4o',
            'anthropic' => 'claude-3-5-sonnet-20241022',
            'google' => 'gemini-1.5-pro',
            'deepseek' => 'deepseek-chat',
            'cohere' => 'command-r'
        );
        
        return isset($defaults[$provider]) ? $defaults[$provider] : '';
    }
    
    /**
     * Calculate estimated cost for generation
     */
    public function calculate_cost($provider, $model_id, $word_count) {
        $models = $this->get_provider_models($provider);
        $model = null;
        
        foreach ($models as $m) {
            if ($m['id'] === $model_id) {
                $model = $m;
                break;
            }
        }
        
        if (!$model) {
            return 0;
        }
        
        // Rough estimation: 1 word ≈ 1.3 tokens
        $estimated_tokens = $word_count * 1.3;
        $cost_per_token = $model['cost_per_1k'] / 1000;
        
        return round($estimated_tokens * $cost_per_token, 6);
    }
    
    /**
     * Get provider status
     */
    public function get_provider_status($provider) {
        $info = $this->get_provider_info();
        
        if (!isset($info[$provider])) {
            return array(
                'status' => 'unknown',
                'message' => 'Unknown provider'
            );
        }
        
        // In a real implementation, you might check API status here
        return array(
            'status' => 'available',
            'message' => $info[$provider]['name'] . ' is available'
        );
    }
    
    /**
     * Get recommended provider for specific use case
     */
    public function get_recommended_provider($use_case = 'general') {
        $recommendations = array(
            'general' => 'openai',
            'coding' => 'deepseek',
            'reasoning' => 'anthropic',
            'creative' => 'anthropic',
            'fast' => 'google',
            'cost-effective' => 'deepseek',
            'enterprise' => 'cohere'
        );
        
        return isset($recommendations[$use_case]) ? $recommendations[$use_case] : 'openai';
    }
    
    /**
     * Get API endpoint for provider
     */
    public function get_api_endpoint($provider) {
        $endpoints = array(
            'openai' => 'https://api.openai.com/v1/chat/completions',
            'anthropic' => 'https://api.anthropic.com/v1/messages',
            'google' => 'https://generativelanguage.googleapis.com/v1beta/models/',
            'deepseek' => 'https://api.deepseek.com/v1/chat/completions',
            'cohere' => 'https://api.cohere.ai/v1/chat'
        );
        
        return isset($endpoints[$provider]) ? $endpoints[$provider] : '';
    }
    
    /**
     * Get provider capabilities
     */
    public function get_provider_capabilities($provider) {
        $capabilities = array(
            'openai' => array(
                'text_generation' => true,
                'code_generation' => true,
                'image_analysis' => true,
                'function_calling' => true,
                'streaming' => true,
                'fine_tuning' => true
            ),
            'anthropic' => array(
                'text_generation' => true,
                'code_generation' => true,
                'image_analysis' => true,
                'function_calling' => true,
                'streaming' => true,
                'fine_tuning' => false
            ),
            'google' => array(
                'text_generation' => true,
                'code_generation' => true,
                'image_analysis' => true,
                'function_calling' => true,
                'streaming' => true,
                'fine_tuning' => true
            ),
            'deepseek' => array(
                'text_generation' => true,
                'code_generation' => true,
                'image_analysis' => false,
                'function_calling' => true,
                'streaming' => true,
                'fine_tuning' => false
            ),
            'cohere' => array(
                'text_generation' => true,
                'code_generation' => true,
                'image_analysis' => false,
                'function_calling' => true,
                'streaming' => true,
                'fine_tuning' => true
            )
        );
        
        return isset($capabilities[$provider]) ? $capabilities[$provider] : array();
    }
}