<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current user
$taics_current_user = wp_get_current_user();
$taics_user_id = $taics_current_user->ID;

// v6.0.1: the connection status (traffic light) moved here from the footer.
// Same config as footer.php so the first paint matches; api-status.js keeps it
// updated live afterwards.
$taics_api_status_meta = get_user_meta($taics_user_id, 'taics_api_status', true);
$taics_api_status = !empty($taics_api_status_meta) ? $taics_api_status_meta : 'ready';
$taics_status_config = array(
    'ready'        => array('text' => __('Google Ready', 'technodrome-ai-content-assistant'), 'color' => 'green'),
    'connected'    => array('text' => __('Connected', 'technodrome-ai-content-assistant'), 'color' => 'green'),
    'connecting'   => array('text' => __('Connecting...', 'technodrome-ai-content-assistant'), 'color' => 'yellow'),
    'demo'         => array('text' => __('Demo Mode', 'technodrome-ai-content-assistant'), 'color' => 'yellow'),
    'error'        => array('text' => __('Connection Failed', 'technodrome-ai-content-assistant'), 'color' => 'red'),
    'disconnected' => array('text' => __('Disconnected', 'technodrome-ai-content-assistant'), 'color' => 'red'),
);
$taics_current_status = $taics_status_config[$taics_api_status] ?? $taics_status_config['ready'];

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

// v4.2.0: Single source of truth — modeli dolaze iz TAICS_Model_Manager.
// Eliminisana hardcoded lista (~15 linija) — sada se gradi iz centralnog kataloga.
// dashboard.php već poziva TAICS_AI_Providers::get_all_models() (koji deleguje na
// TAICS_Model_Manager). Ako iz nekog razloga nije postavljen, fallback ovde:
if (!isset($taics_ai_models) || empty(array_filter($taics_ai_models))) {
    if (!class_exists('TAICS_Model_Manager')) {
        require_once TAICS_PLUGIN_DIR . 'includes/class-model-manager.php';
    }
    $taics_ai_models = TAICS_Model_Manager::get_all_models();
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
                          rows="1"
                          maxlength="500"
                          style="resize: none; min-height: 36px; max-height: 36px; overflow-y: auto;"></textarea>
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
                            <?php esc_html_e('AI + Content Rules - AI skills combined with your Content Rules (FREE)', 'technodrome-ai-content-assistant'); ?>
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
                <!-- v5.0.0: logical top-to-bottom order -> pick provider, enter key, THEN load models -->
                <!-- STEP 1: AI Provider -->
                <div class="taics-settings-row taics-full-width">
                    <div class="taics-form-group">
                        <label for="taics-ai-provider">
                            🚀
                            <?php esc_html_e('1. AI Provider', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <select id="taics-ai-provider" class="taics-field">
                            <option value="demo"><?php esc_html_e('Demo Mode', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="openai" selected><?php esc_html_e('OpenAI (GPT)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="anthropic"><?php esc_html_e('Anthropic (Claude)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="google"><?php esc_html_e('Google (Gemini)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="deepseek"><?php esc_html_e('DeepSeek', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="cohere"><?php esc_html_e('Cohere', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="groq"><?php esc_html_e('Groq', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="huggingface"><?php esc_html_e('Hugging Face', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="together"><?php esc_html_e('Together AI (Open Models)', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="mistral"><?php esc_html_e('Mistral AI', 'technodrome-ai-content-assistant'); ?></option>
                        </select>
                    </div>
                </div>

                <!-- API Key Field (hidden for demo mode) -->
                <div class="taics-settings-row taics-full-width taics-api-field show">
                    <div class="taics-form-group">
                        <label for="taics-api-key">
                            🔑
                            <?php esc_html_e('2. API Key', 'technodrome-ai-content-assistant'); ?>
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

                <!-- STEP 3: AI Model (loaded using the key entered above) + the
                     per-article AI Image switch. v5.0.0: the switch lives here
                     because "do I want a picture for THIS article" is a
                     generation-time decision; the image settings themselves are
                     profile settings and live in the Content Rules tab. -->
                <div class="taics-settings-row taics-full-width taics-model-image-row">
                    <div class="taics-form-group">
                        <label for="taics-ai-model">
                            ⚙️
                            <?php esc_html_e('3. AI Model', 'technodrome-ai-content-assistant'); ?>
                        </label>

                        <!-- One line: refresh | model | switch | AI IMAGE -->
                        <div class="taics-model-image-line">

                        <button type="button"
                                class="taics-refresh-models"
                                id="taics-refresh-models"
                                title="<?php esc_attr_e('Reload the model list from the provider', 'technodrome-ai-content-assistant'); ?>"
                                aria-label="<?php esc_attr_e('Refresh AI models', 'technodrome-ai-content-assistant'); ?>">
                            🔄
                        </button>

                        <select id="taics-ai-model" class="taics-field">
                            <!-- v4.1.0: Models loaded dynamically from API, no hardcoded defaults -->
                            <option value="" selected><?php esc_html_e('Select a model...', 'technodrome-ai-content-assistant'); ?></option>
                            <?php if (!empty($taics_ai_models)): ?>
                                <?php foreach ($taics_ai_models as $taics_provider => $taics_models): ?>
                                    <optgroup label="<?php echo esc_attr(ucfirst($taics_provider)); ?>">
                                        <?php foreach ($taics_models as $taics_model): ?>
                                            <?php
                                            // v4.2.0: Model je {id, name} objekat iz TAICS_Model_Manager
                                            // (legacy fallback: stari format gde je $taics_model bio string)
                                            $taics_model_id = is_array($taics_model) ? $taics_model['id'] : $taics_model;
                                            $taics_model_name = is_array($taics_model) ? $taics_model['name'] : $taics_model;
                                            ?>
                                            <option value="<?php echo esc_attr($taics_model_id); ?>" data-provider="<?php echo esc_attr($taics_provider); ?>">
                                                <?php echo esc_html($taics_model_name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>

                        <!-- AI Image switch: plain YES/NO. Model, resolution,
                             quality and style are set in the Content Rules tab. -->
                        <button type="button"
                                class="taics-toggle-switch taics-toggle-off taics-image-unavailable"
                                id="taics-ai-image-toggle"
                                data-state="off"
                                disabled
                                aria-label="<?php esc_attr_e('Toggle AI Image Generation', 'technodrome-ai-content-assistant'); ?>">
                            <div class="taics-toggle-slider"></div>
                        </button>

                        <span class="taics-ai-image-caption">
                            🎨 <?php esc_html_e('AI IMAGE', 'technodrome-ai-content-assistant'); ?>
                            <span class="taics-toggle-status">NO</span>
                        </span>

                        </div><!-- /taics-model-image-line -->
                    </div>
                </div>

                <!-- Provider row: v6.0.1 the connection status (traffic light)
                     moved here from the footer, replacing the "API Key manage"
                     link. It is driven by api-status.js, which targets
                     #taics-api-status-btn / #taics-status-text. -->
                <div class="taics-settings-row taics-full-width taics-provider-status-row">
                    <button
                        class="taics-api-status-btn taics-api-status-<?php echo esc_attr($taics_current_status['color']); ?>"
                        id="taics-api-status-btn"
                        title="<?php esc_attr_e('AI Provider Connection Status - Click to refresh', 'technodrome-ai-content-assistant'); ?>">
                        <span class="taics-status-dot taics-status-dot-<?php echo esc_attr($taics_current_status['color']); ?>" id="taics-status-dot"></span>
                        <span class="taics-status-text" id="taics-status-text">
                            <?php echo esc_html($taics_current_status['text']); ?>
                        </span>
                        <span class="taics-status-refresh" id="taics-status-refresh">🔄</span>
                    </button>
                </div>

                <!-- NOTE v5.0.0: AI Image Generation moved to the Content Rules tab (column 2, above Web Sources) -->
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
                'description' => __('Curated article-first OpenAI text models', 'technodrome-ai-content-assistant'),
                'url' => 'https://platform.openai.com/api-keys'
            ),
            'anthropic' => array(
                'name' => __('Anthropic Claude', 'technodrome-ai-content-assistant'),
                'description' => __('Curated Claude text models for article generation', 'technodrome-ai-content-assistant'),
                'url' => 'https://console.anthropic.com/keys'
            ),
            'google' => array(
                'name' => __('Google Gemini', 'technodrome-ai-content-assistant'),
                'description' => __('Small curated Gemini text shortlist for article workflows', 'technodrome-ai-content-assistant'),
                'url' => 'https://makersuite.google.com/app/apikey'
            ),
            'deepseek' => array(
                'name' => __('DeepSeek AI', 'technodrome-ai-content-assistant'),
                'description' => __('Article-focused DeepSeek text model shortlist', 'technodrome-ai-content-assistant'),
                'url' => 'https://platform.deepseek.com/api_keys'
            ),
            'cohere' => array(
                'name' => __('Cohere AI', 'technodrome-ai-content-assistant'),
                'description' => __('Curated Cohere text-only shortlist for content writing', 'technodrome-ai-content-assistant'),
                'url' => 'https://dashboard.cohere.ai/api-keys'
            ),
            'together' => array(
                'name' => __('Together AI', 'technodrome-ai-content-assistant'),
                'description' => __('Small curated open-model shortlist for article generation', 'technodrome-ai-content-assistant'),
                'url' => 'https://www.together.ai/settings/keys'
            ),
            'mistral' => array(
                'name' => __('Mistral AI', 'technodrome-ai-content-assistant'),
                'description' => __('Curated Mistral text models kept for article workflows', 'technodrome-ai-content-assistant'),
                'url' => 'https://console.mistral.ai/keys'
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
