<?php
/**
 * Layout Templates Tab - Prevent direct access
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<?php
// Get the current user and their plan dynamically. This is the single source of truth.
$taics_current_user = wp_get_current_user();
$taics_user_plan = get_user_meta($taics_current_user->ID, 'taics_user_plan', true) ?: 'free';

// Get saved template settings from current profile
$taics_current_profile = get_user_meta($taics_current_user->ID, 'taics_current_profile', true) ?: 1;
$taics_profile_data = get_user_meta($taics_current_user->ID, "taics_profile_{$taics_current_profile}", true);

// Handle profile_data potentially being a JSON string
if (is_string($taics_profile_data)) {
    $taics_profile_data = json_decode($taics_profile_data, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $taics_profile_data = array(); // Reset to empty array if JSON is invalid
    }
}

$taics_layout_settings = $taics_profile_data['layout_template'] ?? array();

$taics_selected_template = $taics_layout_settings['template_id'] ?? 1;
// Load saved photo positions from profile data
$taics_photo_positions = $taics_layout_settings['photo_positions'] ?? array();
?>
<!-- Layout Templates Tab -->
<div class="taics-layout-templates-content">

        <!-- Section Header -->
        <div class="taics-section-header">
            <h2>
                🗂️
                <?php esc_html_e('Layout Templates', 'technodrome-ai-content-assistant'); ?>
            </h2>
            <p><?php esc_html_e('Choose template > Select photos from Media Library > Assign positions > Generate content', 'technodrome-ai-content-assistant'); ?></p>
        </div>

        <!-- v4.1.1: Combined media row — 3 photo slots + 2 video slots in one row -->
        <div class="taics-media-combined-section">

            <!-- Group labels above the row -->
            <div class="taics-media-group-labels">
                <div class="taics-photo-group-label">
                    <div class="taics-group-title">
                        🖼️ <?php esc_html_e('a) Photos for Template Positions', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-group-hint"><?php esc_html_e('Green · Blue · Orange', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-group-desc"><?php esc_html_e('Select photos from the Media Library and assign them to template positions. Each position corresponds to an image placeholder in the selected template.', 'technodrome-ai-content-assistant'); ?></div>
                </div>
                <div class="taics-video-group-label">
                    <div class="taics-group-title">
                        🎥 <?php esc_html_e('b) Video Slots', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-group-hint"><?php esc_html_e('YouTube · Vimeo · TikTok', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-group-desc"><?php esc_html_e('Add video URLs for AI content generation. Slot 1 is used in Generation Mode 4 (single video context), Slot 2 in Mode 5 (channel monitoring).', 'technodrome-ai-content-assistant'); ?></div>
                </div>
            </div>

            <!-- 5-column combined row -->
            <div class="taics-combined-media-row">

                <!-- Photo Slot 1 - Green -->
                <div class="taics-position-card taics-position-green" data-position="1">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Photo 1', 'technodrome-ai-content-assistant'); ?></h4>
                    </div>
                    <div class="taics-image-preview" id="preview-position-1">
                        <?php if (!empty($taics_photo_positions[1])): ?>
                            <img src="<?php echo esc_url($taics_photo_positions[1]['url']); ?>" alt="<?php echo esc_attr($taics_photo_positions[1]['alt'] ?? ''); ?>" style="width: 100%; height: auto; object-fit: cover;">
                            <button type="button" class="taics-btn taics-btn-remove" data-position="1" style="display: block; margin-top: 5px;">
                                🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                            </button>
                        <?php else: ?>
                            <div class="taics-empty-preview">
                                🖼️
                                <span><?php esc_html_e('Click to select', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="taics-position-actions">
                        <button type="button" class="taics-btn taics-btn-media" data-position="1">
                            🎞️ <?php esc_html_e('Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="1" style="display:none;">
                            🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                    </div>
                    <div class="taics-photo-link-field" style="display:none;">
                        <label for="photo-link-1"><?php esc_html_e('Link:', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="url" id="photo-link-1" class="taics-photo-link-input" data-position="1" placeholder="https://example.com">
                    </div>
                </div>

                <!-- Photo Slot 2 - Blue -->
                <div class="taics-position-card taics-position-blue" data-position="2">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Photo 2', 'technodrome-ai-content-assistant'); ?></h4>
                    </div>
                    <div class="taics-image-preview" id="preview-position-2">
                        <?php if (!empty($taics_photo_positions[2])): ?>
                            <img src="<?php echo esc_url($taics_photo_positions[2]['url']); ?>" alt="<?php echo esc_attr($taics_photo_positions[2]['alt'] ?? ''); ?>" style="width: 100%; height: auto; object-fit: cover;">
                            <button type="button" class="taics-btn taics-btn-remove" data-position="2" style="display: block; margin-top: 5px;">
                                🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                            </button>
                        <?php else: ?>
                            <div class="taics-empty-preview">
                                🖼️
                                <span><?php esc_html_e('Click to select', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="taics-position-actions">
                        <button type="button" class="taics-btn taics-btn-media" data-position="2">
                            🎞️ <?php esc_html_e('Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="2" style="display:none;">
                            🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                    </div>
                    <div class="taics-photo-link-field" style="display:none;">
                        <label for="photo-link-2"><?php esc_html_e('Link:', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="url" id="photo-link-2" class="taics-photo-link-input" data-position="2" placeholder="https://example.com">
                    </div>
                </div>

                <!-- Photo Slot 3 - Orange -->
                <div class="taics-position-card taics-position-orange" data-position="3">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Photo 3', 'technodrome-ai-content-assistant'); ?></h4>
                    </div>
                    <div class="taics-image-preview" id="preview-position-3">
                        <?php if (!empty($taics_photo_positions[3])): ?>
                            <img src="<?php echo esc_url($taics_photo_positions[3]['url']); ?>" alt="<?php echo esc_attr($taics_photo_positions[3]['alt'] ?? ''); ?>" style="width: 100%; height: auto; object-fit: cover;">
                            <button type="button" class="taics-btn taics-btn-remove" data-position="3" style="display: block; margin-top: 5px;">
                                🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                            </button>
                        <?php else: ?>
                            <div class="taics-empty-preview">
                                🖼️
                                <span><?php esc_html_e('Click to select', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="taics-position-actions">
                        <button type="button" class="taics-btn taics-btn-media" data-position="3">
                            🎞️ <?php esc_html_e('Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="3" style="display:none;">
                            🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                    </div>
                    <div class="taics-photo-link-field" style="display:none;">
                        <label for="photo-link-3"><?php esc_html_e('Link:', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="url" id="photo-link-3" class="taics-photo-link-input" data-position="3" placeholder="https://example.com">
                    </div>
                </div>

                <!-- Video Slot 1 -->
                <div class="taics-video-slot-card taics-video-slot-primary" data-slot="1">
                    <div class="taics-video-slot-header">
                        <h4><?php esc_html_e('Video 1', 'technodrome-ai-content-assistant'); ?></h4>
                    </div>
                    <div class="taics-video-preview" id="preview-video-slot-1">
                        <div class="taics-empty-video-preview">
                            🎥
                            <span><?php esc_html_e('Click to select', 'technodrome-ai-content-assistant'); ?></span>
                        </div>
                    </div>
                    <div class="taics-video-actions">
                        <button type="button" class="taics-btn taics-btn-video" data-slot="1">
                            🎬 <?php esc_html_e('Add Video URL', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button" class="taics-btn taics-btn-remove" data-slot="1" style="display:none;">
                            🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                    </div>
                    <div class="taics-video-url-field" style="display:none;">
                        <label for="video-url-1"><?php esc_html_e('Video URL:', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="url" id="video-url-1" class="taics-video-url-input" data-slot="1" placeholder="https://youtube.com/watch?v=...">
                    </div>
                    <div class="taics-video-title-field" style="display:none;">
                        <label for="video-title-1"><?php esc_html_e('Title (optional):', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="text" id="video-title-1" class="taics-video-title-input" data-slot="1" placeholder="Video title">
                    </div>
                </div>

                <!-- Video Slot 2 -->
                <div class="taics-video-slot-card taics-video-slot-secondary" data-slot="2">
                    <div class="taics-video-slot-header">
                        <h4><?php esc_html_e('Video 2', 'technodrome-ai-content-assistant'); ?></h4>
                    </div>
                    <div class="taics-video-preview" id="preview-video-slot-2">
                        <div class="taics-empty-video-preview">
                            🎥
                            <span><?php esc_html_e('Click to select', 'technodrome-ai-content-assistant'); ?></span>
                        </div>
                    </div>
                    <div class="taics-video-actions">
                        <button type="button" class="taics-btn taics-btn-video" data-slot="2">
                            🎬 <?php esc_html_e('Add Video URL', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button" class="taics-btn taics-btn-remove" data-slot="2" style="display:none;">
                            🗑️ <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                    </div>
                    <div class="taics-video-url-field" style="display:none;">
                        <label for="video-url-2"><?php esc_html_e('Video URL:', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="url" id="video-url-2" class="taics-video-url-input" data-slot="2" placeholder="https://youtube.com/watch?v=...">
                    </div>
                    <div class="taics-video-title-field" style="display:none;">
                        <label for="video-title-2"><?php esc_html_e('Title (optional):', 'technodrome-ai-content-assistant'); ?></label>
                        <input type="text" id="video-title-2" class="taics-video-title-input" data-slot="2" placeholder="Video title">
                    </div>
                </div>

            </div><!-- .taics-combined-media-row -->
        </div><!-- .taics-media-combined-section -->

        <!-- b) Choose Template (1-6) -->
        <div class="taics-template-section">
            <h3>
                🔲
                <?php esc_html_e('b) Choose Template (1-6)', 'technodrome-ai-content-assistant'); ?>
            </h3>
            <p><?php esc_html_e('Select from 6 professional templates. Template 6 allows custom layouts with drag & drop builder below.', 'technodrome-ai-content-assistant'); ?></p>

            <div id="taics-template-selector-grid" class="taics-templates-grid">

                <!-- Template 1: Simple Text Layout (FREE) -->
                <label class="taics-template-card taics-template-free <?php echo $taics_selected_template == 1 ? 'selected' : ''; ?>"
                     data-template="1" data-photos="0" data-plan="free">
                    <input type="radio" name="layout_template" value="1" <?php checked($taics_selected_template, 1); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">1</span>
                        <span class="taics-plan-badge taics-plan-free">FREE</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('1. Text Only Layout', 'technodrome-ai-content-assistant'); ?></h4>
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

                <!-- Template 2: Single Image Layout (FREE) -->
                <label class="taics-template-card taics-template-pro <?php echo $taics_selected_template == 2 ? 'selected' : ''; ?>"
                     data-template="2" data-photos="1" data-plan="free">
                     <input type="radio" name="layout_template" value="2" <?php checked($taics_selected_template, 2); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">2</span>
                        <span class="taics-plan-badge taics-plan-pro">FREE</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('2. Single Image Layout', 'technodrome-ai-content-assistant'); ?></h4>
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

                <!-- Template 3: Two Images Vertical Layout (FREE) -->
                <label class="taics-template-card taics-template-pro <?php echo $taics_selected_template == 3 ? 'selected' : ''; ?>"
                     data-template="3" data-photos="2" data-plan="free">
                     <input type="radio" name="layout_template" value="3" <?php checked($taics_selected_template, 3); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">3</span>
                        <span class="taics-plan-badge taics-plan-pro">FREE</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('3. Vertical Split Layout', 'technodrome-ai-content-assistant'); ?></h4>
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
                <label class="taics-template-card taics-template-premium <?php echo $taics_selected_template == 4 ? 'selected' : ''; ?>"
                     data-template="4" data-photos="3" data-plan="premium">
                     <input type="radio" name="layout_template" value="4" <?php checked($taics_selected_template, 4); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">4</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('4. Gallery Style', 'technodrome-ai-content-assistant'); ?></h4>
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
                <label class="taics-template-card taics-template-premium <?php echo $taics_selected_template == 5 ? 'selected' : ''; ?>"
                     data-template="5" data-photos="3" data-plan="premium">
                     <input type="radio" name="layout_template" value="5" <?php checked($taics_selected_template, 5); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">5</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('5. Magazine Layout', 'technodrome-ai-content-assistant'); ?></h4>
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
                <label class="taics-template-card taics-template-premium taics-template-builder <?php echo $taics_selected_template == 6 ? 'selected' : ''; ?>"
                     data-template="6" data-photos="0" data-plan="premium">
                     <input type="radio" name="layout_template" value="6" <?php checked($taics_selected_template, 6); ?> class="taics-hidden-radio">
                    <div class="taics-template-header">
                        <span class="taics-template-number">6</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('6. Custom Builder', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Drag elements from palette below (max 8)', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                    <!-- LIVE CANVAS - This IS the builder canvas and preview -->
                    <div class="taics-builder-canvas-preview taics-builder-canvas" id="taics-builder-canvas-t6">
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
                    <div class="taics-palette-item taics-clickable" data-element-type="ai-text" title="Click to add AI Text element">
                        <span class="taics-icon">📝</span>
                        <span><?php esc_html_e('AI Text', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item taics-clickable" data-element-type="photo-1" title="Click to add Photo 1 element">
                        <span class="taics-icon">🟢</span>
                        <span><?php esc_html_e('Photo 1', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item taics-clickable" data-element-type="photo-2" title="Click to add Photo 2 element">
                        <span class="taics-icon">🔵</span>
                        <span><?php esc_html_e('Photo 2', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item taics-clickable" data-element-type="photo-3" title="Click to add Photo 3 element">
                        <span class="taics-icon">🟠</span>
                        <span><?php esc_html_e('Photo 3', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item taics-clickable" data-element-type="video-embed" title="Click to add Video element">
                        <span class="taics-icon">🎥</span>
                        <span><?php esc_html_e('Video', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item taics-clickable" data-element-type="iframe-embed" title="Click to add iFrame element">
                        <span class="taics-icon">🌐</span>
                        <span><?php esc_html_e('iFrame', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                    <div class="taics-palette-item taics-clickable" data-element-type="custom-text" title="Click to add Custom Text element">
                        <span class="taics-icon">✍️</span>
                        <span><?php esc_html_e('Custom Text', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- c) Template Status and Preview (Compacted with Usage Guide) -->
        <div class="taics-template-status">
            <div class="taics-status-compact">
                <div class="taics-status-row">
                    <span class="taics-status-label">Template:</span>
                    <span class="taics-status-value" id="taics-selected-template">
                        <?php
                        // translators: %d is the selected template ID/number
                        $taics_selected_template_text = sprintf(esc_html__('Template %d - Layout', 'technodrome-ai-content-assistant'), $taics_selected_template);
                        echo esc_html($taics_selected_template_text);
                        ?>
                    </span>
                    <span class="taics-status-label">Images:</span>
                    <span class="taics-status-value" id="taics-images-selected">0</span>
                    <span class="taics-status-label">Status:</span>
                    <span class="taics-status-value taics-status-ready" id="taics-template-status">
                        <?php esc_html_e('Ready', 'technodrome-ai-content-assistant'); ?>
                    </span>
                </div>
                <div class="taics-status-guide">
                    <strong>💡 Usage Guide:</strong>
                    <span id="taics-template-guide">
                        <?php esc_html_e('Select a template above and configure photos/videos to generate content.', 'technodrome-ai-content-assistant'); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

