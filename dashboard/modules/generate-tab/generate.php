<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current user
$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// Use variables from dashboard scope or create fallbacks
if (!isset($categories)) {
    $categories = get_categories(array('hide_empty' => false));
}

// FIXED: Always get languages from Language Handler
$languages = array();
if (class_exists('TAICS_Language_Handler')) {
    $language_handler = new TAICS_Language_Handler();
    $language_data = TAICS_Language_Handler::get_supported_languages();
    
    // Convert to JS format with flags
    $flag_map = array(
        'en-US' => '🇺🇸',
        'en-GB' => '🇬🇧',
        'sr-RS' => '🇷🇸',
        'hr-HR' => '🇭🇷',
        'de-DE' => '🇩🇪',
        'fr-FR' => '🇫🇷',
        'es-ES' => '🇪🇸',
        'ru-RU' => '🇷🇺',
        'zh-CN' => '🇨🇳',
        'zh-TW' => '🇹🇼',
        'ja-JP' => '🇯🇵',
        'pt-BR' => '🇧🇷',
        'pt-PT' => '🇵🇹',
        'it-IT' => '🇮🇹',
        'tr-TR' => '🇹🇷',
        'ar-SA' => '🇸🇦',
        'nl-NL' => '🇳🇱',
        'pl-PL' => '🇵🇱',
        'cs-CZ' => '🇨🇿',
        'sk-SK' => '🇸🇰',
        'hu-HU' => '🇭🇺',
        'ro-RO' => '🇷🇴',
        'bg-BG' => '🇧🇬',
        'sl-SI' => '🇸🇮',
        'el-GR' => '🇬🇷',
        'he-IL' => '🇮🇱',
        'ko-KR' => '🇰🇷',
        'fi-FI' => '🇫🇮',
        'sv-SE' => '🇸🇪',
        'da-DK' => '🇩🇰',
        'no-NO' => '🇳🇴',
        'lt-LT' => '🇱🇹',
        'lv-LV' => '🇱🇻',
        'et-EE' => '🇪🇪',
        'uk-UA' => '🇺🇦',
        'hi-IN' => '🇮🇳',
        'vi-VN' => '🇻🇳',
        'th-TH' => '🇹🇭',
        'is-IS' => '🇮🇸',
        'mt-MT' => '🇲🇹'
    );
    
    foreach ($language_data as $code => $name) {
        $languages[] = array(
            'code' => $code,
            'name' => $name,
            'flag' => isset($flag_map[$code]) ? $flag_map[$code] : '🏳️',
            'search' => array(strtolower($name), strtolower($code))
        );
    }
}

if (!isset($ai_models)) {
    $ai_models = array(
        'demo' => array('Demo Mode'),
        'openai' => array('gpt-4', 'gpt-3.5-turbo'),
        'anthropic' => array('claude-3-opus', 'claude-3-sonnet'),
        'google' => array('gemini-1.5-pro', 'gemini-1.5-flash'),
        'deepseek' => array('deepseek-chat', 'deepseek-coder'),
        'cohere' => array('command-r-plus', 'command-r')
    );
}

// Get user plan for feature restrictions
$user_plan = 'free';
if (isset($settings) && $settings instanceof TAICS_Settings) {
    $user_plan = $settings->get_user_plan($user_id);
} else {
    $stored_plan = get_user_meta($user_id, 'taics_user_plan', true);
    $user_plan = !empty($stored_plan) ? $stored_plan : 'free';
}

// Get user selected language or default
$user_selected_language = get_user_meta($user_id, 'taics_language_preference', true) ?: 'en-US';

// Get language name from handler or default
$language_name = 'English (US)';
if (class_exists('TAICS_Language_Handler')) {
    $language_name = TAICS_Language_Handler::get_name($user_selected_language);
}

// Get flag for selected language
$selected_flag = '🇺🇸';
foreach ($languages as $lang) {
    if ($lang['code'] === $user_selected_language) {
        $selected_flag = $lang['flag'];
        break;
    }
}
?>

<!-- Generate Content Tab -->
<div id="tab-generate" class="taics-tab-panel active">
    <div class="taics-generate-layout">
        <!-- Left Column - Content Form -->
        <div class="taics-content-form">
            <div class="taics-section-header">
                <h2>
                    ✨
                    <?php esc_html_e('Content Generation', 'technodrome-ai-content-assistant'); ?>
                </h2>
                <p><?php esc_html_e('Create AI-powered content with advanced profile system, generation modes, templates, and multi-language support', 'technodrome-ai-content-assistant'); ?></p>
            </div>
            
            <!-- ROW 1: Add Content Title -->
            <div class="taics-form-group">
                <label for="taics-topic">
                    💡
                    <?php esc_html_e('Add Content Title', 'technodrome-ai-content-assistant'); ?>
                </label>
                <textarea id="taics-topic" 
                          class="taics-field taics-field-locked taics-topic-fixed"
                          placeholder="<?php esc_attr_e('Enter your content title (e.g., \'Benefits of renewable energy\', \'How to create a website\', \'Review of latest smartphone\')...', 'technodrome-ai-content-assistant'); ?>" 
                          rows="2"
                          maxlength="500"
                          style="resize: none; min-height: 60px; max-height: 60px; overflow-y: auto;"></textarea>
                <small class="taics-character-count">
                    <span id="taics-topic-count">0</span> / 500 <?php esc_html_e('characters', 'technodrome-ai-content-assistant'); ?>
                </small>
                <div class="taics-field-help">
                    ℹ️
                    <?php esc_html_e('Be specific and descriptive. The AI will use this as the foundation for your content.', 'technodrome-ai-content-assistant'); ?>
                </div>
            </div>
            
            <!-- ROW 2: Content Type, Content Length, Category -->
            <div class="taics-form-row-three">
                <div class="taics-form-group">
                    <label for="taics-content-type">
                        📄
                        <?php esc_html_e('Content Type', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-content-type" class="taics-field taics-field-locked">
                        <option value="news"><?php esc_html_e('News', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="blog"><?php esc_html_e('Blog Post', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="review"><?php esc_html_e('Review', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="tutorial"><?php esc_html_e('Tutorial', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="guide"><?php esc_html_e('Guide', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="article"><?php esc_html_e('Article', 'technodrome-ai-content-assistant'); ?></option>
                    </select>
                </div>
                
                <div class="taics-form-group">
                    <label for="taics-content-length">
                        📏
                        <?php esc_html_e('Content Length', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-content-length" class="taics-field taics-field-locked">
                        <option value="medium"><?php esc_html_e('Medium (650 words)', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="short"><?php esc_html_e('Short (400 words)', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="long"><?php esc_html_e('Long (1000 words)', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="extended"><?php esc_html_e('Extended (1500 words)', 'technodrome-ai-content-assistant'); ?></option>
                    </select>
                </div>
                
                <div class="taics-form-group">
                    <label for="taics-category">
                        📁
                        <?php esc_html_e('Category', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-category" class="taics-field taics-field-locked">
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo esc_attr($category->term_id); ?>">
                                    <?php echo esc_html($category->name); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="1"><?php esc_html_e('Uncategorized', 'technodrome-ai-content-assistant'); ?></option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            
            <!-- ROW 3: Language Support, Generation Mode, Default Tone -->
            <div class="taics-form-row-three">
                <!-- Izmenjeni deo u okviru form-group za izbor jezika -->
                <div class="taics-form-group">
                    <label for="taics-language">
                        🌍
                        <?php esc_html_e('Language Support (40 languages)', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-language" class="taics-field taics-field-locked">
                        <?php foreach ($languages as $lang): ?>
                            <option value="<?php echo esc_attr($lang['code']); ?>" <?php selected($lang['code'], $user_selected_language); ?>>
                                <?php echo esc_html($lang['flag'] . ' ' . $lang['name']); ?>
                        </option>
                                        <?php endforeach; ?>
                        </select>
                    <div class="taics-language-status">
                        ℹ️
                        <?php esc_html_e('Select the language for your content. The AI will generate native-quality text in the chosen language.', 'technodrome-ai-content-assistant'); ?>
                    </div>
                </div>
                
                <!-- Uklonjen tekstualni input i zastava prikaz -->
                <div class="taics-language-controls" style="display:none!important;">
                    <div class="taics-language-selector">
                        <span class="taics-language-flag" id="taics-selected-flag"></span>
                        <input type="text" id="taics-language-text" class="taics-language-input taics-field" autocomplete="off" placeholder="Choose your language...">
                        <div class="taics-language-dropdown" id="taics-language-dropdown" style="display: none;"></div>
                    </div>
                        </div>
                <div class="taics-form-group">
                    <label for="taics-generation-mode">
                        ⚙️
                        <?php esc_html_e('Generation Mode', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-generation-mode" class="taics-field taics-field-locked">
                        <option value="ai_with_rules"><?php esc_html_e('AI Without Rules - Standard AI generation', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="ai_only" <?php echo $user_plan === 'free' ? 'disabled' : ''; ?>>
                            <?php esc_html_e('AI + Content Rules - AI skills combined with your Content Rules (PRO)', 'technodrome-ai-content-assistant'); ?>
                            <?php if ($user_plan === 'free'): ?>
                            🔒
                            <?php endif; ?>
                        </option>
                        <option value="rules_only" <?php echo $user_plan !== 'premium' ? 'disabled' : ''; ?>>
                            <?php esc_html_e('Only with Content Rules - Uses only your rules (PREMIUM)', 'technodrome-ai-content-assistant'); ?>
                            <?php if ($user_plan !== 'premium'): ?>
                            🔒
                            <?php endif; ?>
                        </option>
                    </select>
                    <div class="taics-field-help">
                        ℹ️
                        <?php esc_html_e('Choose how AI should handle your Content Rules from the Content Rules tab.', 'technodrome-ai-content-assistant'); ?>
                    </div>
                    </div>
                    <div class="taics-form-group">
                    <label for="taics-default-tone">
                        🔊
                        <?php esc_html_e('Default Tone', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-default-tone" class="taics-field taics-field-locked">
                        <option value="article-specific"><?php esc_html_e('Use article-specific tone', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="professional"><?php esc_html_e('Professional', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="friendly"><?php esc_html_e('Friendly & Conversational', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="casual"><?php esc_html_e('Casual', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="formal"><?php esc_html_e('Formal & Academic', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="enthusiastic"><?php esc_html_e('Enthusiastic', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="informative"><?php esc_html_e('Informative', 'technodrome-ai-content-assistant'); ?></option>
                    </select>
                    <div class="taics-field-help">
                        ℹ️
                        <?php esc_html_e('Set the writing tone for your content.', 'technodrome-ai-content-assistant'); ?>
                </div>
            </div>
        </div>
    </div>
    
        <!-- Right Column - AI Settings Panel -->
        <div class="taics-settings-panel">
            <div class="taics-section-header">
                <h3>
                    🤖
                    <?php esc_html_e('AI Provider', 'technodrome-ai-content-assistant'); ?>
                </h3>
            </div>
            
            <div class="taics-settings-content">
                <!-- AI Provider Selection -->
                <div class="taics-settings-row">
                    <div class="taics-form-group">
                        <label for="taics-ai-provider">
                            🚀
                            <?php esc_html_e('AI Provider', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <select id="taics-ai-provider" class="taics-field taics-field-locked">
                            <option value="demo"><?php esc_html_e('Demo Mode', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="openai"><?php esc_html_e('OpenAI (GPT)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="anthropic"><?php esc_html_e('Anthropic (Claude)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="google" selected><?php esc_html_e('Google (Gemini)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="deepseek"><?php esc_html_e('DeepSeek', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="cohere"><?php esc_html_e('Cohere', 'technodrome-ai-content-assistant'); ?></option>
                        </select>
        </div>

                    <div class="taics-form-group">
                        <label for="taics-ai-model">
                            ⚙️
                            <?php esc_html_e('AI Model', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <select id="taics-ai-model" class="taics-field taics-field-locked">
                            <option value="gemini-1.5-flash" selected><?php esc_html_e('Gemini 1.5 Flash', 'technodrome-ai-content-assistant'); ?></option>
                            <?php if (!empty($ai_models)): ?>
                                <?php foreach ($ai_models as $provider => $models): ?>
                                    <optgroup label="<?php echo esc_attr(ucfirst($provider)); ?>">
                                        <?php foreach ($models as $model): ?>
                                            <option value="<?php echo esc_attr($model); ?>" data-provider="<?php echo esc_attr($provider); ?>">
                                                <?php echo esc_html($model); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
        </div>
    </div>

                <!-- API Key Field (hidden for demo mode) -->
                <div class="taics-settings-row taics-full-width taics-api-field show">
                    <div class="taics-form-group">
                        <label for="taics-api-key">
                            🔑
                            <?php esc_html_e('API Key', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <div class="taics-api-key-wrapper">
                            <input type="password"
                                   id="taics-api-key"
                                   class="taics-field taics-field-locked"
                                   placeholder="<?php esc_attr_e('••••••••••••••••••••••••••••••••••••••••••••••••••••', 'technodrome-ai-content-assistant'); ?>">
                            <button type="button"
                                    class="taics-toggle-password"
                                    id="taics-toggle-api-key"
                                    title="<?php esc_attr_e('Show/Hide API Key', 'technodrome-ai-content-assistant'); ?>">
                                👁️
                            </button>
                        </div>
                        <small class="taics-field-help">
                            🛡️
                            <?php esc_html_e('API keys are stored locally in your browser for security.', 'technodrome-ai-content-assistant'); ?>
                        </small>
                    </div>
                </div>
                
                <!-- Provider Information -->
                <div class="taics-provider-info">
                    <div class="taics-provider-info-title">
                        ⭐
                        <?php esc_html_e('Google Gemini', 'technodrome-ai-content-assistant'); ?>
                    </div>
                    <div id="taics-provider-info-content">
                        <?php esc_html_e("Google's most capable AI model", 'technodrome-ai-content-assistant'); ?>
                    </div>
                </div>
                
                <!-- Get API Key Link -->
                <div class="taics-settings-row taics-full-width taics-api-field show">
                    <div class="taics-form-group">
                        <a href="https://makersuite.google.com/app/apikey"
                           id="taics-get-api-key"
                           class="taics-btn taics-btn-primary"
                           target="_blank">
                            🔗
                            <?php esc_html_e('Get API Key', 'technodrome-ai-content-assistant'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Content Preview Section (Hidden by default) -->
    <div class="taics-content-preview" id="taics-content-preview" style="display: none;">
        <div class="taics-preview-header">
            <h3>
                👁️
                <?php esc_html_e('Generated Content Preview', 'technodrome-ai-content-assistant'); ?>
            </h3>
            <div class="taics-preview-actions">
                <button type="button" class="taics-btn taics-btn-secondary" id="taics-edit-content">
                    ✏️
                    <?php esc_html_e('Edit', 'technodrome-ai-content-assistant'); ?>
                </button>
                <button type="button" class="taics-btn taics-btn-primary" id="taics-publish-content">
                    📤
                    <?php esc_html_e('Publish', 'technodrome-ai-content-assistant'); ?>
                </button>
            </div>
        </div>
        <div class="taics-preview-content" id="taics-preview-content">
            <!-- Generated content will be displayed here -->
        </div>
    </div>
</div>

<?php
// Only localize script if we're in admin area and script is enqueued
if (is_admin() && wp_script_is('taics-dashboard', 'enqueued')) {
    // Localize script for generate tab
    wp_localize_script('taics-dashboard', 'taics_generate', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_generate_nonce'),
        'user_id' => $user_id,
        'user_plan' => $user_plan,
        'languages' => $languages, // Now properly formatted with ALL languages and flags
        'selected_language' => $user_selected_language,
        'ai_models' => $ai_models,
        'categories' => $categories,
        'max_topic_length' => 500,
        'provider_info' => array(
            'demo' => array(
                'name' => __('Demo Mode', 'technodrome-ai-content-assistant'),
                'description' => __('No API key required. Perfect for testing the plugin functionality.', 'technodrome-ai-content-assistant'),
                'url' => '#'
            ),
            'openai' => array(
                'name' => __('OpenAI GPT', 'technodrome-ai-content-assistant'),
                'description' => __('Most advanced language models from OpenAI', 'technodrome-ai-content-assistant'),
                'url' => 'https://platform.openai.com/api-keys'
            ),
            'anthropic' => array(
                'name' => __('Anthropic Claude', 'technodrome-ai-content-assistant'),
                'description' => __('Constitutional AI designed for safety and helpfulness', 'technodrome-ai-content-assistant'),
                'url' => 'https://console.anthropic.com/keys'
            ),
            'google' => array(
                'name' => __('Google Gemini', 'technodrome-ai-content-assistant'),
                'description' => __("Google's most capable AI model", 'technodrome-ai-content-assistant'),
                'url' => 'https://makersuite.google.com/app/apikey'
            ),
            'deepseek' => array(
                'name' => __('DeepSeek AI', 'technodrome-ai-content-assistant'),
                'description' => __('Advanced reasoning and coding capabilities', 'technodrome-ai-content-assistant'),
                'url' => 'https://platform.deepseek.com/api_keys'
            ),
            'cohere' => array(
                'name' => __('Cohere AI', 'technodrome-ai-content-assistant'),
                'description' => __('Enterprise-grade language models', 'technodrome-ai-content-assistant'),
                'url' => 'https://dashboard.cohere.ai/api-keys'
            )
        ),
        'messages' => array(
            'topic_required' => __('Please enter a content title.', 'technodrome-ai-content-assistant'),
            'api_key_required' => __('API key is required for this provider.', 'technodrome-ai-content-assistant'),
            'generating' => __('Generating content...', 'technodrome-ai-content-assistant'),
            'generation_complete' => __('Content generated successfully!', 'technodrome-ai-content-assistant'),
            'generation_error' => __('Error generating content. Please try again.', 'technodrome-ai-content-assistant'),
            'settings_saved' => __('Settings saved successfully!', 'technodrome-ai-content-assistant'),
            'language_saved' => __('Language saved successfully!', 'technodrome-ai-content-assistant'),
            'upgrade_required' => __('This feature requires a higher plan.', 'technodrome-ai-content-assistant')
        )
    ));
}
?>