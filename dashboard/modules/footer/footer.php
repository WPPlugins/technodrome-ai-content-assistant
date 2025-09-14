<?php
/**
 * Footer Module - FIXED with Unicode Icons & Reduced Text
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Helper function to get profile color
function get_profile_color($profile_num) {
    if ($profile_num == 1) return 'green';
    if ($profile_num >= 2 && $profile_num <= 3) return 'blue';
    return 'orange';
}

$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// Use classes from dashboard scope if available, with fallbacks
$user_plan = 'free';
$active_profile = 1;
$is_dark_mode = false;
$auto_publish = true; // Default to YES
$api_status = 'ready';
$profile_edit_mode = false; // Default to EDIT mode

// Get settings from dashboard scope or fallback to user meta
if (isset($settings) && $settings instanceof TAICS_Settings) {
    $user_plan = $settings->get_user_plan($user_id);
} else {
    $stored_plan = get_user_meta($user_id, 'taics_user_plan', true);
    $user_plan = !empty($stored_plan) ? $stored_plan : 'free';
}

// Get active profile from user meta
$stored_profile = get_user_meta($user_id, 'taics_active_profile', true);
$active_profile = !empty($stored_profile) ? intval($stored_profile) : 1;

// Get other settings from user meta
$is_dark_mode = get_user_meta($user_id, 'taics_dark_mode', true) === '1';
$auto_publish = get_user_meta($user_id, 'taics_auto_publish', true) !== '0'; // Default YES
$stored_api_status = get_user_meta($user_id, 'taics_api_status', true);
$api_status = !empty($stored_api_status) ? $stored_api_status : 'ready';
$profile_edit_mode = get_user_meta($user_id, 'taics_profile_edit_mode', true) === '1';

// API Status messages and colors
$status_config = array(
    'ready' => array('text' => 'Google Ready', 'color' => 'green'),
    'connected' => array('text' => 'Connected', 'color' => 'green'),
    'connecting' => array('text' => 'Connecting...', 'color' => 'yellow'),
    'demo' => array('text' => 'Demo Mode', 'color' => 'yellow'),
    'error' => array('text' => 'Connection Failed', 'color' => 'red'),
    'disconnected' => array('text' => 'Disconnected', 'color' => 'red')
);

$current_status = $status_config[$api_status] ?? $status_config['ready'];
?>

<div class="taics-footer-compact">
    <div class="taics-footer-main-content">
        <!-- Profile Section - Left Side -->
        <div class="taics-footer-left">
            <!-- Profile Buttons (Wide Layout) -->
            <div class="taics-profile-buttons-wide">
                <?php for ($i = 1; $i <= 6; $i++): 
                    $color = get_profile_color($i);
                    $is_active = ($i == $active_profile);
                    /* translators: %d is the index number of the profile button */
                    $title_text = sprintf(esc_attr__('Profile %d', 'technodrome-ai-content-assistant'), $i);
                ?>
                <button
                    class="taics-profile-btn-wide <?php echo $is_active ? 'active' : ''; ?>"
                    data-profile="<?php echo esc_attr($i); ?>"
                    data-color="<?php echo esc_attr($color); ?>"
                    data-user-plan="<?php echo esc_attr($user_plan); ?>"
                    title="<?php echo esc_attr($title_text); ?>">
                    <span class="taics-profile-number taics-profile-number-<?php echo esc_attr($color); ?>"><?php echo esc_html($i); ?></span>
                    <span class="taics-profile-text">PROFILE</span>
                </button>
                <?php endfor; ?>
            </div>
            <!-- START MODIFICATION: Save/Edit Profile Button -->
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
            <!-- END MODIFICATION: Save/Edit Profile Button -->
            </div>
        <!-- Generate Content Section - Center -->
        <div class="taics-footer-center">
            <button
                class="taics-generate-btn-xl"
                id="taics-generate-content-btn"
                title="<?php esc_attr_e('Generate AI Content', 'technodrome-ai-content-assistant'); ?>">
                <span class="taics-generate-icon">✨</span>
                <div class="taics-btn-text-double">
                    <span class="taics-btn-text-main">
                        <?php esc_html_e('GENERATE CONTENT', 'technodrome-ai-content-assistant'); ?>
                    </span>
                    <span class="taics-btn-text-sub" id="taics-generate-status">
                        <?php esc_html_e('create article', 'technodrome-ai-content-assistant'); ?>
                    </span>
                </div>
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
                            class="taics-toggle-switch <?php echo $auto_publish ? 'taics-toggle-on' : 'taics-toggle-off'; ?>"
                            id="taics-publish-toggle"
                            data-state="<?php echo $auto_publish ? 'on' : 'off'; ?>"
                            title="<?php esc_attr_e('Auto-publish generated articles', 'technodrome-ai-content-assistant'); ?>">
                            <div class="taics-toggle-slider"></div>
                        </button>
                        <span class="taics-toggle-status">
                            <?php echo $auto_publish ? esc_html__('YES', 'technodrome-ai-content-assistant') : esc_html__('NO', 'technodrome-ai-content-assistant'); ?>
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
                            class="taics-toggle-switch <?php echo $is_dark_mode ? 'taics-toggle-on' : 'taics-toggle-off'; ?>"
                            id="taics-dark-mode-toggle"
                            data-state="<?php echo $is_dark_mode ? 'on' : 'off'; ?>"
                            title="<?php esc_attr_e('Toggle dark mode interface', 'technodrome-ai-content-assistant'); ?>">
                            <div class="taics-toggle-slider"></div>
                        </button>
                        <span class="taics-toggle-status">
                            <?php echo $is_dark_mode ? esc_html__('YES', 'technodrome-ai-content-assistant') : esc_html__('NO', 'technodrome-ai-content-assistant'); ?>
                        </span>
</div>
                </div>
            </div>

            <!-- AI Status Button - Full Width Below Toggles -->
            <div class="taics-api-status-container">
                <button
                    class="taics-api-status-btn taics-api-status-<?php echo esc_attr($current_status['color']); ?>"
                    id="taics-api-status-btn"
                    title="<?php esc_attr_e('AI Provider Connection Status - Click to refresh', 'technodrome-ai-content-assistant'); ?>">
                    <span class="taics-status-dot taics-status-dot-<?php echo esc_attr($current_status['color']); ?>" id="taics-status-dot"></span>
                    <span class="taics-status-text" id="taics-status-text">
                        <?php echo esc_html($current_status['text']); ?>
                    </span>
                    <span class="taics-status-refresh" id="taics-status-refresh">🔄</span>
                </button>
            </div>

            <!-- START MODIFICATION: Active Profile Info in Footer -->
            <div style="font-size: 130%; margin-top: 10px; padding-top: 5px; border-top: 1px solid #ccc; color: #555;">
                <strong><?php esc_html_e('Active Profile:', 'technodrome-ai-content-assistant'); ?></strong>
                <span id="taics-active-profile-name">Profile <?php echo esc_html($active_profile); ?></span>
                 | AI: <span id="taics-profile-ai">-</span>
                 | <?php esc_html_e('Length:', 'technodrome-ai-content-assistant'); ?> <span id="taics-profile-length">-</span>
        </div>
            <!-- END MODIFICATION: Active Profile Info in Footer -->
        </div>
    </div>

    <!-- Profile Integration Info Footer - REDUCED TEXT SIZE BY 40% -->
    <div class="taics-profile-integration-footer-compact">
        <div class="taics-integration-info-compact">
            <span class="taics-info-item-compact">
                <span class="taics-unicode-icon">👤</span>
                <strong><?php esc_html_e('Profile Integration v2.0.0', 'technodrome-ai-content-assistant'); ?></strong>
            </span>
            <span class="taics-info-item-compact">
                <?php esc_html_e('All settings, content rules, templates, and photos', 'technodrome-ai-content-assistant'); ?>
            </span>
            <span class="taics-info-item-compact">
                <?php esc_html_e('Auto-Save: Settings saved to profile when you click SAVE PROFILE', 'technodrome-ai-content-assistant'); ?>
            </span>
            <span class="taics-info-item-compact">
                <?php esc_html_e('32 languages with native support', 'technodrome-ai-content-assistant'); ?>
            </span>
            <span class="taics-info-item-compact">
                <?php esc_html_e('9 templates with 0-3 photos each', 'technodrome-ai-content-assistant'); ?>
            </span>
        </div>
    </div>
</div>

<?php
// Only localize script if we're in admin area and script is enqueued
if (is_admin() && wp_script_is('taics-dashboard-js', 'enqueued')) {
    wp_localize_script('taics-dashboard-js', 'taics_footer', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_footer_nonce'),
        'user_id' => $user_id,
        'user_plan' => $user_plan,
        'active_profile' => $active_profile,
        'is_dark_mode' => $is_dark_mode,
        'auto_publish' => $auto_publish,
        'api_status' => $api_status,
        'profile_edit_mode' => $profile_edit_mode,
        'profile_colors' => array(
            1 => 'green',
            2 => 'blue', 3 => 'blue',
            4 => 'orange', 5 => 'orange', 6 => 'orange'
        ),
        'status_config' => $status_config,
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
            /* translators: Message shown when topic field is empty on generate click. */
            'enter_topic' => __('Please enter a topic', 'technodrome-ai-content-assistant'),
            /* translators: Message shown when no profile is loaded or created. */
            'load_create_profile' => __('Please load or create a profile first', 'technodrome-ai-content-assistant'),
            /* translators: Message shown when profile is incomplete for generation. */
            'profile_incomplete' => __('Profile incomplete', 'technodrome-ai-content-assistant')
        )
    ));
}
?>