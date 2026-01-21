<?php
/**
 * Footer Module - FIXED with Unicode Icons & Quick Start Guide
 *
 * @package TAICS_Content_Assistant
 * @version 2.1.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Helper function to get profile color
if (!function_exists('taics_get_profile_color')) {
    function taics_get_profile_color($profile_num) {
        if ($profile_num == 1) return 'green';
        if ($profile_num >= 2 && $profile_num <= 3) return 'blue';
        return 'orange';
    }
}

$current_user = wp_get_current_user();
$taics_user_id = $current_user->ID;

// Use classes from dashboard scope if available, with fallbacks
$taics_user_plan = 'free';
$taics_active_profile = 1;
$taics_is_dark_mode = false;
$taics_auto_publish = true; // Default to YES
$taics_api_status = 'ready';
$taics_profile_edit_mode = false; // Default to EDIT mode

// Get settings from dashboard scope or fallback to user meta
// Note: $taics_settings will be defined in dashboard.php after we fix it there
if (isset($taics_settings) && $taics_settings instanceof TAICS_Settings) {
    $taics_user_plan = $taics_settings->get_user_plan($taics_user_id);
} elseif (isset($settings) && $settings instanceof TAICS_Settings) {
    // Fallback for backward compatibility
    $taics_user_plan = $settings->get_user_plan($taics_user_id);
} else {
    $taics_stored_plan = get_user_meta($taics_user_id, 'taics_user_plan', true);
    $taics_user_plan = !empty($taics_stored_plan) ? $taics_stored_plan : 'free';
}

// Get active profile from user meta
$taics_stored_profile = get_user_meta($taics_user_id, 'taics_active_profile', true);
$taics_active_profile = !empty($taics_stored_profile) ? intval($taics_stored_profile) : 1;

// Get other settings from user meta
$taics_is_dark_mode = get_user_meta($taics_user_id, 'taics_dark_mode', true) === '1';
$taics_auto_publish = get_user_meta($taics_user_id, 'taics_auto_publish', true) !== '0'; // Default YES
$taics_show_credits = get_user_meta($taics_user_id, 'taics_show_credits', true) !== '0'; // Default YES
$taics_stored_api_status = get_user_meta($taics_user_id, 'taics_api_status', true);
$taics_api_status = !empty($taics_stored_api_status) ? $taics_stored_api_status : 'ready';
$taics_profile_edit_mode = get_user_meta($taics_user_id, 'taics_profile_edit_mode', true) === '1';

// API Status messages and colors
$taics_status_config = array(
    'ready' => array('text' => 'Google Ready', 'color' => 'green'),
    'connected' => array('text' => 'Connected', 'color' => 'green'),
    'connecting' => array('text' => 'Connecting...', 'color' => 'yellow'),
    'demo' => array('text' => 'Demo Mode', 'color' => 'yellow'),
    'error' => array('text' => 'Connection Failed', 'color' => 'red'),
    'disconnected' => array('text' => 'Disconnected', 'color' => 'red')
);

$taics_current_status = $taics_status_config[$taics_api_status] ?? $taics_status_config['ready'];
?>

<div class="taics-footer-compact">
    <div class="taics-footer-main-content">
        <!-- Profile Section - Left Side -->
        <div class="taics-footer-left">
            <!-- Profile Buttons (Wide Layout) -->
            <div class="taics-profile-buttons-wide">
                <?php for ($taics_i = 1; $taics_i <= 6; $taics_i++):
                    $taics_color = taics_get_profile_color($taics_i);
                    $taics_is_active = ($taics_i == $taics_active_profile);
                    // v4.0.2: Get custom profile name from user_meta, fallback to "PROFILE"
                    $taics_custom_name = get_user_meta($taics_user_id, 'taics_profile_' . $taics_i . '_name', true);
                    $taics_profile_label = !empty($taics_custom_name) ? strtoupper(substr($taics_custom_name, 0, 7)) : 'PROFILE';
                    /* translators: %d is the index number of the profile button */
                    $taics_title_text = sprintf(esc_attr__('Profile %d (%s)', 'technodrome-ai-content-assistant'), $taics_i, $taics_profile_label);
                ?>
                <button
                    class="taics-profile-btn-wide <?php echo $taics_is_active ? 'active' : ''; ?>"
                    data-profile="<?php echo esc_attr($taics_i); ?>"
                    data-color="<?php echo esc_attr($taics_color); ?>"
                    data-user-plan="<?php echo esc_attr($taics_user_plan); ?>"
                    title="<?php echo esc_attr($taics_title_text); ?>"
                    id="taics-profile-btn-<?php echo esc_attr($taics_i); ?>">
                    <span class="taics-profile-number taics-profile-number-<?php echo esc_attr($taics_color); ?>"><?php echo esc_html($taics_i); ?></span>
                    <span class="taics-profile-text" id="taics-profile-label-<?php echo esc_attr($taics_i); ?>"><?php echo esc_html($taics_profile_label); ?></span>
                </button>
                <?php endfor; ?>
            </div>
            <!-- AUTOSAVE REVOLUCIJA: Save/Edit Profile Button REMOVED -->
            <!-- AutoSave sistem aktivan - manual čuvanje više nije potrebno -->
            <!-- Sve izmene se automatski čuvaju u profil -->
            <!--
            <div class="taics-save-edit-profile">
                <button
                    class="taics-btn taics-save-edit-btn-large"
                    id="taics-save-edit-profile-btn"
                    title="<?php esc_attr_e('Save Current Profile', 'technodrome-ai-content-assistant'); ?>">
                    <span class="taics-icon" id="taics-profile-btn-icon">💾</span>
                <div class="taics-btn-text-double">
                        <span class="taics-btn-text-main" id="taics-profile-btn-text-main">
                            <?php esc_html_e('SAVE PROFILE', 'technodrome-ai-content-assistant'); ?>
                    </span>
                        <span class="taics-btn-text-sub" id="taics-profile-btn-text-sub">
                            <?php esc_html_e('save settings', 'technodrome-ai-content-assistant'); ?>
                    </span>
                </div>
                        </button>
                    </div>
            </div>
            -->
        <!-- Generate Content Section - Center - HIGHLIGHTED BLUE BUTTON -->
        <div class="taics-footer-center">
            <button
                class="taics-generate-btn-xl"
                id="taics-generate-content-btn"
                title="<?php esc_attr_e('Generate AI Content', 'technodrome-ai-content-assistant'); ?>">
                <span class="taics-generate-icon">✨</span>
                <span class="taics-btn-text-single">
                    <?php esc_html_e('GENERATE CONTENT', 'technodrome-ai-content-assistant'); ?>
                </span>
            </button>
        </div>

        <!-- Toggles and Status Section - Right Side -->
        <div class="taics-footer-right">
            <!-- Toggles in One Row -->
            <div class="taics-toggles-row">
                <!-- Auto Publish Toggle -->
                <div class="taics-publish-control">
                    <label for="taics-publish-toggle" class="taics-toggle-label">
                        <?php esc_html_e('Publish:', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <div class="taics-toggle-container">
                        <button
                            class="taics-toggle-switch <?php echo $taics_auto_publish ? 'taics-toggle-on' : 'taics-toggle-off'; ?>"
                            id="taics-publish-toggle"
                            data-state="<?php echo $taics_auto_publish ? 'on' : 'off'; ?>"
                            title="<?php esc_attr_e('Auto-publish generated articles', 'technodrome-ai-content-assistant'); ?>">
                            <div class="taics-toggle-slider"></div>
                        </button>
                        <span class="taics-toggle-status">
                            <?php echo $taics_auto_publish ? esc_html__('YES', 'technodrome-ai-content-assistant') : esc_html__('NO', 'technodrome-ai-content-assistant'); ?>
            </span>
    </div>
</div>

                <!-- Dark Mode Toggle -->
                <div class="taics-dark-mode-control">
                    <label for="taics-dark-mode-toggle" class="taics-toggle-label">
                        <?php esc_html_e('Dark Mode:', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <div class="taics-toggle-container">
                        <button
                            class="taics-toggle-switch <?php echo $taics_is_dark_mode ? 'taics-toggle-on' : 'taics-toggle-off'; ?>"
                            id="taics-dark-mode-toggle"
                            data-state="<?php echo $taics_is_dark_mode ? 'on' : 'off'; ?>"
                            title="<?php esc_attr_e('Toggle dark mode interface', 'technodrome-ai-content-assistant'); ?>">
                            <div class="taics-toggle-slider"></div>
                        </button>
                        <span class="taics-toggle-status">
                            <?php echo $taics_is_dark_mode ? esc_html__('YES', 'technodrome-ai-content-assistant') : esc_html__('NO', 'technodrome-ai-content-assistant'); ?>
                        </span>
</div>
                </div>

                <!-- Credit Toggle -->
                <div class="taics-credit-control">
                    <label for="taics-credit-toggle" class="taics-toggle-label">
                        <?php esc_html_e('Credit:', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <div class="taics-toggle-container">
                        <button
                            class="taics-toggle-switch <?php echo $taics_show_credits ? 'taics-toggle-on' : 'taics-toggle-off'; ?> <?php echo ($taics_user_plan === 'free') ? 'taics-toggle-disabled' : ''; ?>"
                            id="taics-credit-toggle"
                            data-state="<?php echo $taics_show_credits ? 'on' : 'off'; ?>"
                            data-user-plan="<?php echo esc_attr($taics_user_plan); ?>"
                            <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>
                            title="<?php
                                if ($taics_user_plan === 'free') {
                                    esc_attr_e('Upgrade to PRO to remove credits', 'technodrome-ai-content-assistant');
                                } else {
                                    esc_attr_e('Show Technodrome credits in articles', 'technodrome-ai-content-assistant');
                                }
                            ?>">
                            <div class="taics-toggle-slider"></div>
                        </button>
                        <span class="taics-toggle-status">
                            <?php echo $taics_show_credits ? esc_html__('YES', 'technodrome-ai-content-assistant') : esc_html__('NO', 'technodrome-ai-content-assistant'); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Buttons Row: Clear Model Cache + AI Status (v3.5.1) -->
            <div class="taics-buttons-row">
                <!-- Clear Model Cache Button -->
                <button
                    type="button"
                    id="taics-clear-model-cache"
                    class="taics-cache-btn"
                    title="<?php esc_attr_e('Clear cached AI models and load fresh model lists', 'technodrome-ai-content-assistant'); ?>">
                    <?php esc_html_e('Clear Model Cache', 'technodrome-ai-content-assistant'); ?>
                </button>

                <!-- AI Status Button -->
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
        </div>
    </div>
</div>

<!-- Quick Start Guide & Active Profile Info Footer - SEPARATE SECTION BELOW -->
<div class="taics-footer-bottom-compact">
    <!-- Active Profile Info - Left Side -->
    <div class="taics-active-profile-info">
        <strong><?php esc_html_e('Active Profile:', 'technodrome-ai-content-assistant'); ?></strong>
        <span id="taics-active-profile-name">Profile <?php echo esc_html($taics_active_profile); ?></span>
        | AI: <span id="taics-profile-ai">-</span>
        | <?php esc_html_e('Length:', 'technodrome-ai-content-assistant'); ?> <span id="taics-profile-length">-</span>
    </div>

    <!-- Quick Start Guide - Right Side -->
    <div class="taics-quick-start-guide">
        <strong><?php esc_html_e('Quick Start Guide:', 'technodrome-ai-content-assistant'); ?></strong>
        <span class="taics-guide-step">
            <span class="taics-step-number">1</span>
            <?php esc_html_e('Auto Save to Profile 1-6', 'technodrome-ai-content-assistant'); ?>
        </span>
        <span class="taics-guide-step">
            <span class="taics-step-number">2</span>
            <?php esc_html_e('Select desired profile', 'technodrome-ai-content-assistant'); ?>
        </span>
        <span class="taics-guide-step">
            <span class="taics-step-number">3</span>
            <?php esc_html_e('Enter article topic', 'technodrome-ai-content-assistant'); ?>
        </span>
        <span class="taics-guide-step">
            <span class="taics-step-number">4</span>
            <?php esc_html_e('Click Generate Content', 'technodrome-ai-content-assistant'); ?>
        </span>
    </div>
</div>

<?php
// Localize footer data in admin area (v3.5.1 - FIXED)
if (is_admin()) {
    wp_localize_script('taics-dashboard-js', 'taics_footer', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_footer_nonce'),
        'user_id' => $taics_user_id,
        'user_plan' => $taics_user_plan,
        'active_profile' => $taics_active_profile,
        'is_dark_mode' => $taics_is_dark_mode,
        'auto_publish' => $taics_auto_publish,
        'api_status' => $taics_api_status,
        'profile_edit_mode' => $taics_profile_edit_mode,
        'profile_colors' => array(
            1 => 'green',
            2 => 'blue', 3 => 'blue',
            4 => 'orange', 5 => 'orange', 6 => 'orange'
        ),
        'status_config' => $taics_status_config,
        'messages' => array(
            'edit_profile' => __('EDIT PROFILE', 'technodrome-ai-content-assistant'),
            'save_profile' => __('SAVE PROFILE', 'technodrome-ai-content-assistant'),
            'unlock_fields' => __('unlock fields', 'technodrome-ai-content-assistant'),
            'lock_fields' => __('lock fields', 'technodrome-ai-content-assistant'),
            'generating' => __('Generating...', 'technodrome-ai-content-assistant'),
            'create_article' => __('create article', 'technodrome-ai-content-assistant'),
            'profile_saved' => __('Profile saved successfully!', 'technodrome-ai-content-assistant'),
            'profile_loaded' => __('Profile loaded successfully!', 'technodrome-ai-content-assistant'),
            'api_connected' => __('API Connected', 'technodrome-ai-content-assistant'),
            'api_failed' => __('Connection Failed', 'technodrome-ai-content-assistant'),
            'enter_topic' => __('Please enter a topic', 'technodrome-ai-content-assistant'),
            'load_create_profile' => __('Please load or create a profile first', 'technodrome-ai-content-assistant'),
            'profile_incomplete' => __('Profile incomplete', 'technodrome-ai-content-assistant')
        )
    ));

    // Clear cache button handler - v3.5.1
    $cache_button_script = "
(function(\$) {
    \$(document).ready(function() {
        \$(document).on('click', '#taics-clear-model-cache', function(e) {
            e.preventDefault();
            var \$btn = \$(this);
            var nonce = (window.taics_footer && window.taics_footer.nonce) ? window.taics_footer.nonce : '';
            if (!nonce) return;
            var originalText = \$btn.text();
            \$btn.prop('disabled', true).text('CLEARING...');
            \$.ajax({
                url: (window.taics_footer && window.taics_footer.ajax_url) ? window.taics_footer.ajax_url : '/wp-admin/admin-ajax.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'taics_clear_model_cache',
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        \$btn.text('DONE!');
                        setTimeout(function() {
                            \$btn.prop('disabled', false).text(originalText);
                            if (window.TAICS_AI_Provider_Select && window.TAICS_AI_Provider_Select.loadModels) {
                                window.TAICS_AI_Provider_Select.loadModels();
                                window.TAICS_AI_Provider_Select.updateModelOptions();
                            }
                        }, 1500);
                    } else {
                        \$btn.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    \$btn.prop('disabled', false).text(originalText);
                }
            });
        });
    });
})(jQuery);
    ";
    wp_add_inline_script('taics-dashboard-js', $cache_button_script);
}
?>
