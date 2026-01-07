<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current user
$taics_current_user = wp_get_current_user();
$taics_user_id = $taics_current_user->ID;

// Use variables from dashboard scope or create fallbacks
if (!isset($taics_categories)) {
    $taics_categories = get_categories(array('hide_empty' => false));
}

// FIXED: Always get languages from Language Handler
$taics_languages = array();
if (class_exists('TAICS_Language_Handler')) {
    $taics_language_handler = new TAICS_Language_Handler();
    $taics_language_data = TAICS_Language_Handler::get_supported_languages();
    
    // Convert to JS format with flags
    $taics_flag_map = array(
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
    
    foreach ($taics_language_data as $taics_code => $taics_name) {
        $taics_languages[] = array(
            'code' => $taics_code,
            'name' => $taics_name,
            'flag' => isset($taics_flag_map[$taics_code]) ? $taics_flag_map[$taics_code] : '🏳️',
            'search' => array(strtolower($taics_name), strtolower($taics_code))
        );
    }
}

if (!isset($taics_ai_models)) {
    // v3.5.1: Updated fallback models to Dec 2025 latest versions
    $taics_ai_models = array(
        'demo' => array('Enhanced Demo v2.0'),
        'openai' => array('gpt-5.2', 'gpt-5.1', 'gpt-4.1-mini', 'gpt-4.1', 'gpt-4o', 'gpt-4-turbo', 'o3', 'o1', 'dall-e-3'),
        'anthropic' => array('claude-opus-4-5-20251101', 'claude-sonnet-4-5-20250929', 'claude-haiku-4-5-20251001', 'claude-3-5-sonnet-20241022', 'claude-3-5-haiku-20241022'),
        'google' => array('gemini-3-pro', 'gemini-2.5-pro', 'gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-2.0-flash', 'gemini-2.0-flash-lite', 'gemini-1.5-pro', 'gemini-1.5-flash'),
        'deepseek' => array('deepseek-v3.5', 'deepseek-v3.2', 'deepseek-v3', 'deepseek-r1', 'deepseek-r1-distill'),
        'cohere' => array('command-a-03-2025', 'command-r-plus', 'command-r', 'command-light', 'command-nightly'),
        'groq' => array('llama-3.3-70b-versatile', 'qwen-qwq-32b-preview', 'qwen-2.5-coder-32b', 'qwen-2.5-32b', 'deepseek-r1-distill-llama-70b', 'mixtral-8x7b-32768'),
        'together' => array('openai/gpt-4-turbo', 'openai/gpt-3.5-turbo', 'google/gemini-pro', 'nvidia/nemotron-3-nano', 'meta-llama/Meta-Llama-3.1-405B-Instruct', 'meta-llama/Meta-Llama-3.1-70B-Instruct', 'meta-llama/Meta-Llama-3.1-8B-Instruct', 'Qwen/Qwen2.5-72B-Instruct', 'Qwen/Qwen2-72B-Instruct', 'deepseek-ai/DeepSeek-V3', 'deepseek-ai/DeepSeek-R1', 'deepseek-ai/DeepSeek-Coder'),
        'mistral' => array('mistral-large-latest', 'mistral-small-latest', 'codestral-latest', 'mistral-nemo', 'ministral-3b-latest', 'ministral-8b-latest')
    );
}

// Get user plan for feature restrictions
$taics_user_plan = 'free';
if (isset($taics_settings) && $taics_settings instanceof TAICS_Settings) {
    $taics_user_plan = $taics_settings->get_user_plan($taics_user_id);
} else {
    $taics_stored_plan = get_user_meta($taics_user_id, 'taics_user_plan', true);
    $taics_user_plan = !empty($taics_stored_plan) ? $taics_stored_plan : 'free';
}

// Get user selected language or default
$taics_user_selected_language = get_user_meta($taics_user_id, 'taics_language_preference', true) ?: 'en-US';

// Get language name from handler or default
$taics_language_name = 'English (US)';
if (class_exists('TAICS_Language_Handler')) {
    $taics_language_name = TAICS_Language_Handler::get_name($taics_user_selected_language);
}

// Get flag for selected language
$taics_selected_flag = '🇺🇸';
foreach ($taics_languages as $taics_lang) {
    if ($taics_lang['code'] === $taics_user_selected_language) {
        $taics_selected_flag = $taics_lang['flag'];
        break;
    }
}
?>

<!-- Generate Content Tab -->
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
            
            <!-- ROW 1: Add Content Title - HIGHLIGHTED SECTION -->
            <div class="taics-content-title-section">
                <label for="taics-topic">
                    💡
                    <?php esc_html_e('Add Content Title', 'technodrome-ai-content-assistant'); ?>
                </label>
                <textarea id="taics-topic" 
                          class="taics-field taics-topic-fixed"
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
                    <select id="taics-content-type" class="taics-field">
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
                    <select id="taics-content-length" class="taics-field">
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
                    <select id="taics-category" class="taics-field">
                        <?php if (!empty($taics_categories)): ?>
                            <?php foreach ($taics_categories as $taics_category): ?>
                                <option value="<?php echo esc_attr($taics_category->term_id); ?>">
                                    <?php echo esc_html($taics_category->name); ?>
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
                        🌐
                        <?php esc_html_e('Language Support (40 languages)', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-language" class="taics-field">
                        <?php foreach ($taics_languages as $taics_lang): ?>
                            <option value="<?php echo esc_attr($taics_lang['code']); ?>" <?php selected($taics_lang['code'], $taics_user_selected_language); ?>>
                                <?php echo esc_html($taics_lang['flag'] . ' ' . $taics_lang['name']); ?>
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
                    <select id="taics-generation-mode" class="taics-field">
                        <option value="ai_with_rules"><?php esc_html_e('AI Without Rules - Standard AI generation', 'technodrome-ai-content-assistant'); ?></option>
                        <option value="ai_only" <?php echo $taics_user_plan === 'free' ? 'disabled' : ''; ?>>
                            <?php esc_html_e('AI + Content Rules - AI skills combined with your Content Rules (PRO)', 'technodrome-ai-content-assistant'); ?>
                            <?php if ($taics_user_plan === 'free'): ?>
                            🔒
                            <?php endif; ?>
                        </option>
                        <option value="rules_only" <?php echo $taics_user_plan !== 'premium' ? 'disabled' : ''; ?>>
                            <?php esc_html_e('Only with Content Rules - Uses only your rules (PREMIUM)', 'technodrome-ai-content-assistant'); ?>
                            <?php if ($taics_user_plan !== 'premium'): ?>
                            🔒
                            <?php endif; ?>
                        </option>
                        <option value="ai_with_video_url_context" <?php echo $taics_user_plan === 'free' ? 'disabled' : ''; ?>>
                            🏆 <?php esc_html_e('AI + Video URL Context - Generate article from single video URL (PREMIUM)', 'technodrome-ai-content-assistant'); ?>
                            <?php if ($taics_user_plan === 'free'): ?>
                            🔒
                            <?php endif; ?>
                        </option>
                        <option value="ai_with_video_channel_context" <?php echo $taics_user_plan === 'free' ? 'disabled' : ''; ?>>
                            📡 <?php esc_html_e('AI + Video Channel Context - Generate article from entire channel (PREMIUM)', 'technodrome-ai-content-assistant'); ?>
                            <?php if ($taics_user_plan === 'free'): ?>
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
                        📊
                        <?php esc_html_e('Default Tone', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-default-tone" class="taics-field">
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
                        <select id="taics-ai-provider" class="taics-field">
                            <option value="demo"><?php esc_html_e('Demo Mode', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="openai"><?php esc_html_e('OpenAI (GPT)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="anthropic"><?php esc_html_e('Anthropic (Claude)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="google" selected><?php esc_html_e('Google (Gemini)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="deepseek"><?php esc_html_e('DeepSeek', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="cohere"><?php esc_html_e('Cohere', 'technodrome-ai-content-assistant'); ?></option>
                            <!-- v3.5.0: New providers -->
                            <option value="groq"><?php esc_html_e('Groq (Ultra-Fast)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="together"><?php esc_html_e('Together AI (Open Models)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="mistral"><?php esc_html_e('Mistral AI', 'technodrome-ai-content-assistant'); ?></option>
                        </select>
        </div>

                    <div class="taics-form-group">
                        <label for="taics-ai-model">
                            ⚙️
                            <?php esc_html_e('AI Model', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <select id="taics-ai-model" class="taics-field">
                            <option value="gemini-1.5-flash" selected><?php esc_html_e('Gemini 1.5 Flash', 'technodrome-ai-content-assistant'); ?></option>
                            <?php if (!empty($taics_ai_models)): ?>
                                <?php foreach ($taics_ai_models as $taics_provider => $taics_models): ?>
                                    <optgroup label="<?php echo esc_attr(ucfirst($taics_provider)); ?>">
                                        <?php foreach ($taics_models as $taics_model): ?>
                                            <option value="<?php echo esc_attr($taics_model); ?>" data-provider="<?php echo esc_attr($taics_provider); ?>">
                                                <?php echo esc_html($taics_model); ?>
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
                                   class="taics-field"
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
                            <?php esc_html_e('API key is stored securely in your database user profile.', 'technodrome-ai-content-assistant'); ?>
                        </small>
                    </div>
                </div>
                
                <!-- Provider Information - Compact Single Line -->
                <div class="taics-settings-row taics-full-width taics-api-field show">
                    <div class="taics-provider-info-compact">
                        <span class="taics-provider-name" id="taics-provider-name">
                            ⭐ <span id="taics-provider-display-name"><?php esc_html_e('Google Gemini', 'technodrome-ai-content-assistant'); ?></span>
                        </span>
                        <a href="https://makersuite.google.com/app/apikey"
                           id="taics-get-api-key"
                           class="taics-provider-link"
                           target="_blank"
                           rel="noopener noreferrer">
                            🔗 <?php esc_html_e('API Key manage', 'technodrome-ai-content-assistant'); ?>
                        </a>
                    </div>
                </div>

                <!-- AI Image Generation Toggle (v3.3.0) -->
                <div class="taics-settings-row taics-full-width taics-ai-image-section">
                    <div class="taics-ai-image-control">
                        <div class="taics-ai-image-header">
                            <label for="taics-ai-image-toggle" class="taics-toggle-label">
                                🎨
                                <?php esc_html_e('AI Image Generation', 'technodrome-ai-content-assistant'); ?>
                            </label>
                            <div class="taics-toggle-container">
                                <button type="button"
                                        class="taics-toggle-switch taics-toggle-off"
                                        id="taics-ai-image-toggle"
                                        data-state="off"
                                        disabled
                                        aria-label="<?php esc_attr_e('Toggle AI Image Generation', 'technodrome-ai-content-assistant'); ?>">
                                    <div class="taics-toggle-slider"></div>
                                </button>
                                <span class="taics-toggle-status">NO</span>
                            </div>
                        </div>
                        <div class="taics-ai-image-capability not-supported" id="taics-ai-image-capability">
                            <span class="taics-capability-icon">❌</span>
                            <span class="taics-capability-text">
                                <?php esc_html_e('This model does NOT support AI image generation', 'technodrome-ai-content-assistant'); ?>
                            </span>
                        </div>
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

<?php
// Only localize script if we're in admin area and script is enqueued
if (is_admin() && wp_script_is('taics-dashboard-js', 'enqueued')) {
    // Localize script for generate tab
    wp_localize_script('taics-dashboard-js', 'taics_generate', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_generate_nonce'),
        'user_id' => $taics_user_id,
        'user_plan' => $taics_user_plan,
        'languages' => $taics_languages, // Now properly formatted with ALL languages and flags
        'selected_language' => $taics_user_selected_language,
        'ai_models' => $taics_ai_models,
        'categories' => $taics_categories,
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