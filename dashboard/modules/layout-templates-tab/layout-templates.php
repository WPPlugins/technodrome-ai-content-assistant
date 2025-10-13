<!-- Layout Templates Tab -->
<?php
// Get the current user and their plan dynamically. This is the single source of truth.
$current_user = wp_get_current_user();
$user_plan = get_user_meta($current_user->ID, 'taics_user_plan', true) ?: 'free';

// Get saved template settings from current profile
$current_profile = get_user_meta($current_user->ID, 'taics_current_profile', true) ?: 1;
$profile_data = get_user_meta($current_user->ID, "taics_profile_{$current_profile}", true);

// Handle profile_data potentially being a JSON string
if (is_string($profile_data)) {
    $profile_data = json_decode($profile_data, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $profile_data = array(); // Reset to empty array if JSON is invalid
    }
}

$layout_settings = $profile_data['layout_template'] ?? array();

$selected_template = $layout_settings['template_id'] ?? 1;
// Photos are now dynamic and not loaded from the profile by default.
$photo_positions = array();
?>
<div id="tab-layout" class="taics-tab-panel">
    <div class="taics-layout-templates-content">

        <!-- Section Header -->
        <div class="taics-section-header">
            <h2>
                🗂️
                <?php esc_html_e('Layout Templates', 'technodrome-ai-content-assistant'); ?>
            </h2>
            <p><?php esc_html_e('Choose template > Select photos from Media Library > Assign positions > Generate content', 'technodrome-ai-content-assistant'); ?></p>
        </div>

        <!-- a) Select Photos for Template Positions (Article Images) -->
        <div class="taics-positions-section">
            <h3>
                🖼️
                <?php esc_html_e('a) Select Photos for Template Positions', 'technodrome-ai-content-assistant'); ?>
            </h3>
            <p><?php esc_html_e('Assign photos to template positions: Green (1), Blue (2), Orange (3). Click to select from WordPress Media Library.', 'technodrome-ai-content-assistant'); ?></p>
            <div class="taics-positions-grid">
                <!-- Position 1 - Green -->
                <div class="taics-position-card taics-position-green" data-position="1">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Position 1 - Green', 'technodrome-ai-content-assistant'); ?></h4>
                    </div>
                    <div class="taics-image-preview" id="preview-position-1">
                        <div class="taics-empty-preview">
                            🖼️
                            <span><?php esc_html_e('Click to select image', 'technodrome-ai-content-assistant'); ?></span>
                        </div>
                    </div>
                    <div class="taics-position-actions">
                        <button type="button" class="taics-btn taics-btn-media" data-position="1">
                            🎞️ <?php esc_html_e('Select from Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="1" style="display:none;">
                            🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                    </div>
                    <div class="taics-photo-link-field" style="display:none;">
                        <label for="photo-link-1"><?php esc_html_e('Photo Link:', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="url" id="photo-link-1" class="taics-photo-link-input" data-position="1" placeholder="https://example.com">
                    </div>
                </div>

                <!-- Position 2 - Blue -->
                <div class="taics-position-card taics-position-blue" data-position="2">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Position 2 - Blue', 'technodrome-ai-content-assistant'); ?></h4>
                    </div>
                    <div class="taics-image-preview" id="preview-position-2">
                        <div class="taics-empty-preview">
                            🖼️
                            <span><?php esc_html_e('Click to select image', 'technodrome-ai-content-assistant'); ?></span>
                        </div>
                    </div>
                    <div class="taics-position-actions">
                        <button type="button" class="taics-btn taics-btn-media" data-position="2">
                            🎞️ <?php esc_html_e('Select from Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="2" style="display:none;">
                            🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                    </div>
                    <div class="taics-photo-link-field" style="display:none;">
                        <label for="photo-link-2"><?php esc_html_e('Photo Link:', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="url" id="photo-link-2" class="taics-photo-link-input" data-position="2" placeholder="https://example.com">
                    </div>
                </div>

                <!-- Position 3 - Orange -->
                <div class="taics-position-card taics-position-orange" data-position="3">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Position 3 - Orange', 'technodrome-ai-content-assistant'); ?></h4>
                    </div>
                    <div class="taics-image-preview" id="preview-position-3">
                        <div class="taics-empty-preview">
                            🖼️
                            <span><?php esc_html_e('Click to select image', 'technodrome-ai-content-assistant'); ?></span>
                        </div>
                    </div>
                    <div class="taics-position-actions">
                        <button type="button" class="taics-btn taics-btn-media" data-position="3">
                            🎞️ <?php esc_html_e('Select from Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="3" style="display:none;">
                            🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                    </div>
                    <div class="taics-photo-link-field" style="display:none;">
                        <label for="photo-link-3"><?php esc_html_e('Photo Link:', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="url" id="photo-link-3" class="taics-photo-link-input" data-position="3" placeholder="https://example.com">
                    </div>
                </div>
            </div>
        </div>

        <!-- b) Choose Template (1-6) -->
        <div class="taics-template-section">
            <h3>
                🔲
                <?php esc_html_e('b) Choose Template (1-6)', 'technodrome-ai-content-assistant'); ?>
            </h3>
            <p><?php esc_html_e('Select from 6 professional templates. Template 6 allows custom layouts with drag & drop builder below.', 'technodrome-ai-content-assistant'); ?></p>

            <div id="taics-template-selector-grid" class="taics-templates-grid">

                <!-- Template 1: Simple Text Layout (FREE) -->
                <label class="taics-template-card taics-template-free <?php echo $selected_template == 1 ? 'selected' : ''; ?>"
                     data-template="1" data-photos="0" data-plan="free">
                    <input type="radio" name="layout_template" value="1" <?php checked($selected_template, 1); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">1</span>
                        <span class="taics-plan-badge taics-plan-free">FREE</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Text Only Layout', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Clean text-only layout without images.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-text-block"><?php esc_html_e('Text Only Layout', 'technodrome-ai-content-assistant'); ?></div>
                            <div class="taics-text-line"></div>
                            <div class="taics-text-line"></div>
                            <div class="taics-text-line"></div>
                        </div>
                    </div>
                </label>

                <!-- Template 2: Single Image Layout (PRO) -->
                <label class="taics-template-card taics-template-pro <?php echo $selected_template == 2 ? 'selected' : ''; ?>"
                     data-template="2" data-photos="1" data-plan="pro">
                     <input type="radio" name="layout_template" value="2" <?php checked($selected_template, 2); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">2</span>
                        <span class="taics-plan-badge taics-plan-pro">PRO</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Single Image Layout', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Features a single prominent image.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-image-block taics-green" style="width: 100%; height: 50px; line-height: 50px;">G</div>
                            <div class="taics-text-line"></div>
                            <div class="taics-text-line"></div>
                        </div>
                    </div>
                </label>

                <!-- Template 3: Two Images Vertical Layout (PRO) -->
                <label class="taics-template-card taics-template-pro <?php echo $selected_template == 3 ? 'selected' : ''; ?>"
                     data-template="3" data-photos="2" data-plan="pro">
                     <input type="radio" name="layout_template" value="3" <?php checked($selected_template, 3); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">3</span>
                        <span class="taics-plan-badge taics-plan-pro">PRO</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Vertical Split Layout', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Two images stacked with text in between.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-image-block taics-green"><?php esc_html_e('Green (1)', 'technodrome-ai-content-assistant'); ?></div>
                            <div class="taics-text-line"></div>
                            <div class="taics-image-block taics-blue"><?php esc_html_e('Blue (2)', 'technodrome-ai-content-assistant'); ?></div>
                        </div>
                    </div>
                </label>

                <!-- Template 4: Gallery Style (PREMIUM) -->
                <label class="taics-template-card taics-template-premium <?php echo $selected_template == 4 ? 'selected' : ''; ?>"
                     data-template="4" data-photos="3" data-plan="premium">
                     <input type="radio" name="layout_template" value="4" <?php checked($selected_template, 4); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">4</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Gallery Style', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Three images in gallery formation.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-three-column">
                                <div class="taics-image-block taics-green">G</div>
                                <div class="taics-image-block taics-blue">B</div>
                                <div class="taics-image-block taics-orange">O</div>
                            </div>
                            <div class="taics-text-line"></div>
                        </div>
                    </div>
                </label>

                <!-- Template 5: Magazine Layout (PREMIUM) -->
                <label class="taics-template-card taics-template-premium <?php echo $selected_template == 5 ? 'selected' : ''; ?>"
                     data-template="5" data-photos="3" data-plan="premium">
                     <input type="radio" name="layout_template" value="5" <?php checked($selected_template, 5); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">5</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Magazine Layout', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Large main image with two smaller images.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-magazine-layout">
                                <div class="taics-image-block taics-green taics-large">G</div>
                                <div class="taics-magazine-side">
                                    <div class="taics-image-block taics-blue taics-small">B</div>
                                    <div class="taics-image-block taics-orange taics-small">O</div>
                                </div>
                            </div>
                            <div class="taics-text-line"></div>
                        </div>
                    </div>
                </label>

                <!-- Template 6: Custom Builder (PREMIUM) - LIVE CANVAS -->
                <label class="taics-template-card taics-template-premium taics-template-builder <?php echo $selected_template == 6 ? 'selected' : ''; ?>"
                     data-template="6" data-photos="0" data-plan="premium">
                     <input type="radio" name="layout_template" value="6" <?php checked($selected_template, 6); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">6</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Custom Builder', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Drag elements from palette below (max 8)', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                    <!-- LIVE CANVAS - This IS the builder canvas and preview -->
                    <div class="taics-builder-canvas-preview" id="taics-builder-canvas-t6">
                        <p class="taics-canvas-placeholder"><?php esc_html_e('Drag elements here (max 8)', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                </label>
            </div>
        </div>

        <!-- Element Palette (Always Visible Below Template Grid) -->
        <div class="taics-element-palette-section" id="taics-element-palette-section">
            <h3>
                🎨
                <?php esc_html_e('Custom Builder - Element Palette', 'technodrome-ai-content-assistant'); ?>
                <span class="taics-premium-badge">PREMIUM</span>
            </h3>
            <p><?php esc_html_e('Drag elements to Template 6 canvas above. Build your custom layout with AI text, photos, videos, and custom content (max 8 elements).', 'technodrome-ai-content-assistant'); ?></p>

            <div class="taics-element-palette">
                <div class="taics-palette-items">
                    <div class="taics-palette-item" data-element-type="ai-text" draggable="true">
                        <span class="taics-icon">📝</span>
                        <span><?php esc_html_e('AI Text', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item" data-element-type="photo-1" draggable="true">
                        <span class="taics-icon">🟢</span>
                        <span><?php esc_html_e('Photo 1', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item" data-element-type="photo-2" draggable="true">
                        <span class="taics-icon">🔵</span>
                        <span><?php esc_html_e('Photo 2', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item" data-element-type="photo-3" draggable="true">
                        <span class="taics-icon">🟠</span>
                        <span><?php esc_html_e('Photo 3', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item" data-element-type="video-embed" draggable="true">
                        <span class="taics-icon">🎥</span>
                        <span><?php esc_html_e('Video', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item" data-element-type="iframe-embed" draggable="true">
                        <span class="taics-icon">🌐</span>
                        <span><?php esc_html_e('iFrame', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item" data-element-type="custom-text" draggable="true">
                        <span class="taics-icon">✍️</span>
                        <span><?php esc_html_e('Custom Text', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- c) Template Status and Preview -->
        <div class="taics-template-status">
            <div class="taics-status-header">
                <h3>
                    ✅
                    <?php esc_html_e('Template Status', 'technodrome-ai-content-assistant'); ?>
                </h3>
            </div>
            <div class="taics-status-content">
                <div class="taics-status-item">
                    <span class="taics-status-label"><?php esc_html_e('Selected Template:', 'technodrome-ai-content-assistant'); ?></span>
                    <?php
                    // translators: %d is the selected template ID/number
                    $selected_template_text = sprintf(esc_html__('Template %d - Layout', 'technodrome-ai-content-assistant'), $selected_template);
                    ?>
                    <span class="taics-status-value" id="taics-selected-template"><?php echo esc_html($selected_template_text); ?></span>
                </div>
                <div class="taics-status-item">
                    <span class="taics-status-label"><?php esc_html_e('Images Required:', 'technodrome-ai-content-assistant'); ?></span>
                    <span class="taics-status-value" id="taics-images-required">0</span>
                </div>
                <div class="taics-status-item">
                    <span class="taics-status-label"><?php esc_html_e('Images Selected:', 'technodrome-ai-content-assistant'); ?></span>
                    <span class="taics-status-value" id="taics-images-selected">0</span>
                </div>
                <div class="taics-status-item">
                    <span class="taics-status-label"><?php esc_html_e('Template Status:', 'technodrome-ai-content-assistant'); ?></span>
                    <span class="taics-status-value taics-status-ready" id="taics-template-status">
                        <?php esc_html_e('Ready', 'technodrome-ai-content-assistant'); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- d) Advanced Theme Options Section (moved from Extras) -->
        <div class="taics-theme-section">
            <div class="taics-feature-header">
                <h2>
                    🎨
                    <?php esc_html_e('Advanced Theme Options', 'technodrome-ai-content-assistant'); ?>
                    <span class="taics-premium-badge">PREMIUM</span>
                </h2>
                <p><?php esc_html_e('Custom dashboard themes and white-label branding options for agencies.', 'technodrome-ai-content-assistant'); ?></p>
            </div>
            <div class="taics-theme-features">
                <div class="taics-theme-feature">
                    🎨
                    <span><?php esc_html_e('Custom themes', 'technodrome-ai-content-assistant'); ?></span>
                    <?php if ($user_plan !== 'premium'): ?>
                        🔒
                    <?php endif; ?>
                </div>
                <div class="taics-theme-feature">
                    🔖
                    <span><?php esc_html_e('White-label', 'technodrome-ai-content-assistant'); ?></span>
                    <?php if ($user_plan !== 'premium'): ?>
                        🔒
                    <?php endif; ?>
                </div>
                <div class="taics-theme-feature">
                    👥
                    <span><?php esc_html_e('Team management', 'technodrome-ai-content-assistant'); ?></span>
                    <?php if ($user_plan !== 'premium'): ?>
                        🔒
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
