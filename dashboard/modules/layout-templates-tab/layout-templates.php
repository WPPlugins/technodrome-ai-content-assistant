<!-- Layout Templates Tab -->
<?php
if (empty($user_plan)) {
    $user_plan = 'free';
}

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
$photo_positions = $layout_settings['template_photos'] ?? array();
?>
<div id="tab-layout" class="taics-tab-panel">
    <div class="taics-layout-templates-content">
        
        <!-- Section Header -->
        <div class="taics-section-header">
            <h2>
                🗂️
                <?php esc_html_e('Layout Templates', 'technodrome-ai-content-assistant'); ?>
            </h2>
            <p><?php esc_html_e('Choose template 7 Select photos from Media Library 7 Assign positions 7 Generate content', 'technodrome-ai-content-assistant'); ?></p>
        </div>
        
        <!-- a) Select Photos for Template Positions -->
        <div class="taics-positions-section">
            <h3>
                🖼️
                <?php esc_html_e('a) Select Photos for Template Positions', 'technodrome-ai-content-assistant'); ?>
            </h3>
            <p><?php esc_html_e('Assign photos to template positions: Green (1), Blue (2), Orange (3). Click to select from WordPress Media Library.', 'technodrome-ai-content-assistant'); ?></p>
            <div class="taics-positions-grid">
                <!-- Position 1 - Green -->
                <div class="taics-position-card taics-position-green">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Position 1 - Green', 'technodrome-ai-content-assistant'); ?></h4>
                        <span class="taics-plan-badge taics-plan-pro">PRO</span>
                    </div>
                    <div class="taics-image-preview" id="preview-position-1">
                        <?php if (isset($photo_positions[1])): ?>
                            <img src="<?php echo esc_url(wp_get_attachment_image_url($photo_positions[1], 'medium')); ?>" 
                                 class="taics-selected-image" alt="Position 1">
                        <?php else: ?>
                            <div class="taics-empty-preview">
                                🖼️
                                <span><?php esc_html_e('Click to select image', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                    <?php endif; ?>
                </div>
                    <div class="taics-position-actions">
                        <button type="button"
                                class="taics-btn taics-btn-media"
                                data-position="1"
                                <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
                            🎞️
                            <?php esc_html_e('Select from Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button"
                                class="taics-btn taics-btn-upload"
                                data-position="1"
                                <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
                            ⬆️
                            <?php esc_html_e('Upload New Image', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <?php if (isset($photo_positions[1])): ?>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="1">
                            🗑️
                            <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <?php endif; ?>
            </div>
        </div>

                <!-- Position 2 - Blue -->
                <div class="taics-position-card taics-position-blue">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Position 2 - Blue', 'technodrome-ai-content-assistant'); ?></h4>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-image-preview" id="preview-position-2">
                        <?php if (isset($photo_positions[2])): ?>
                            <img src="<?php echo esc_url(wp_get_attachment_image_url($photo_positions[2], 'medium')); ?>" 
                                 class="taics-selected-image" alt="Position 2">
                        <?php else: ?>
                            <div class="taics-empty-preview">
                                🖼️
                                <span><?php esc_html_e('Click to select image', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="taics-position-actions">
                        <button type="button"
                                class="taics-btn taics-btn-media"
                                data-position="2"
                                <?php echo ($user_plan !== 'premium') ? 'disabled' : ''; ?>>
                            🎞️
                            <?php esc_html_e('Select from Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button"
                                class="taics-btn taics-btn-upload"
                                data-position="2"
                                <?php echo ($user_plan !== 'premium') ? 'disabled' : ''; ?>>
                            ⬆️
                            <?php esc_html_e('Upload New Image', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <?php if (isset($photo_positions[2])): ?>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="2">
                            🗑️
                            <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Position 3 - Orange -->
                <div class="taics-position-card taics-position-orange">
                    <div class="taics-position-header">
                        <h4><?php esc_html_e('Position 3 - Orange', 'technodrome-ai-content-assistant'); ?></h4>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-image-preview" id="preview-position-3">
                        <?php if (isset($photo_positions[3])): ?>
                            <img src="<?php echo esc_url(wp_get_attachment_image_url($photo_positions[3], 'medium')); ?>" 
                                 class="taics-selected-image" alt="Position 3">
                        <?php else: ?>
                            <div class="taics-empty-preview">
                                🖼️
                                <span><?php esc_html_e('Click to select image', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="taics-position-actions">
                        <button type="button"
                                class="taics-btn taics-btn-media"
                                data-position="3"
                                <?php echo ($user_plan !== 'premium') ? 'disabled' : ''; ?>>
                            🎞️
                            <?php esc_html_e('Select from Media Library', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <button type="button"
                                class="taics-btn taics-btn-upload"
                                data-position="3"
                                <?php echo ($user_plan !== 'premium') ? 'disabled' : ''; ?>>
                            ⬆️
                            <?php esc_html_e('Upload New Image', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <?php if (isset($photo_positions[3])): ?>
                        <button type="button" class="taics-btn taics-btn-remove" data-position="3">
                            🗑️
                            <?php esc_html_e('Remove', 'technodrome-ai-content-assistant'); ?>
                        </button>
                        <?php endif; ?>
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
            <p><?php esc_html_e('Select from 6 professional templates. Each template supports different numbers of photos.', 'technodrome-ai-content-assistant'); ?></p>
            
            <div class="taics-templates-grid">
                
                <!-- Template 1: Simple Text Layout (FREE) -->
                <div class="taics-template-card taics-template-free <?php echo $selected_template == 1 ? 'selected' : ''; ?>" 
                     data-template="1" data-photos="0" data-plan="free">
                    <div class="taics-template-header">
                        <span class="taics-template-number">1</span>
                        <span class="taics-plan-badge taics-plan-free">FREE</span>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-text-block"><?php esc_html_e('Text Only Layout', 'technodrome-ai-content-assistant'); ?></div>
                            <div class="taics-text-line"></div>
                            <div class="taics-text-line"></div>
                            <div class="taics-text-line"></div>
                        </div>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Text Only Layout', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Clean text-only layout without images. Perfect for articles and blogs.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                </div>
                
                <!-- Template 2: Two Images Layout (PRO) -->
                <div class="taics-template-card taics-template-pro <?php echo $selected_template == 2 ? 'selected' : ''; ?>" 
                     data-template="2" data-photos="2" data-plan="pro">
                    <div class="taics-template-header">
                        <span class="taics-template-number">2</span>
                        <span class="taics-plan-badge taics-plan-pro">PRO</span>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-two-column">
                                <div class="taics-image-block taics-green">G</div>
                                <div class="taics-image-block taics-blue">B</div>
                            </div>
                            <div class="taics-text-line"></div>
                        </div>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Side-by-Side Layout', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Two images side-by-side with content below.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                </div>
                
                <!-- Template 3: Two Images Vertical Layout (PRO) -->
                <div class="taics-template-card taics-template-pro <?php echo $selected_template == 3 ? 'selected' : ''; ?>" 
                     data-template="3" data-photos="2" data-plan="pro">
                    <div class="taics-template-header">
                        <span class="taics-template-number">3</span>
                        <span class="taics-plan-badge taics-plan-pro">PRO</span>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-image-block taics-green"><?php esc_html_e('Green (1)', 'technodrome-ai-content-assistant'); ?></div>
                            <div class="taics-text-line"></div>
                            <div class="taics-image-block taics-blue"><?php esc_html_e('Blue (2)', 'technodrome-ai-content-assistant'); ?></div>
                        </div>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Vertical Split Layout', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Two images stacked with text in between.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                </div>
                
                <!-- Template 4: Gallery Style (PREMIUM) -->
                <div class="taics-template-card taics-template-premium <?php echo $selected_template == 4 ? 'selected' : ''; ?>" 
                     data-template="4" data-photos="3" data-plan="premium">
                    <div class="taics-template-header">
                        <span class="taics-template-number">4</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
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
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Gallery Style', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Three images in gallery formation.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                </div>
                
                <!-- Template 5: Magazine Layout (PREMIUM) -->
                <div class="taics-template-card taics-template-premium <?php echo $selected_template == 5 ? 'selected' : ''; ?>" 
                     data-template="5" data-photos="3" data-plan="premium">
                    <div class="taics-template-header">
                        <span class="taics-template-number">5</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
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
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Magazine Layout', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Large main image with two smaller images.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                </div>
                
                <!-- Template 6: Professional Grid (PREMIUM) -->
                <div class="taics-template-card taics-template-premium <?php echo $selected_template == 6 ? 'selected' : ''; ?>" 
                     data-template="6" data-photos="3" data-plan="premium">
                    <div class="taics-template-header">
                        <span class="taics-template-number">6</span>
                        <span class="taics-plan-badge taics-plan-premium">PREMIUM</span>
                    </div>
                    <div class="taics-template-preview">
                        <div class="taics-preview-layout">
                            <div class="taics-image-block taics-green"><?php esc_html_e('Green (1)', 'technodrome-ai-content-assistant'); ?></div>
                            <div class="taics-text-line"></div>
                            <div class="taics-two-column">
                                <div class="taics-image-block taics-blue">B</div>
                                <div class="taics-image-block taics-orange">O</div>
                            </div>
                        </div>
                    </div>
                    <div class="taics-template-info">
                        <h4><?php esc_html_e('Professional Grid', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Advanced grid with strategic placement.', 'technodrome-ai-content-assistant'); ?></p>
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
        
        <!-- Advanced Theme Options Section (moved from Extras) -->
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

