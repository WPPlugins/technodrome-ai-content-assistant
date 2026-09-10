<?php
/**
 * Content Rules Tab - Prevent direct access
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<!-- Content Rules Tab -->
<div class="taics-content-rules-layout">

        <!-- Section Header -->
        <div class="taics-section-header">
            <h2>
                🛠️
                <?php esc_html_e('Content Structure Builder', 'technodrome-ai-content-assistant'); ?>
            </h2>
            <p><?php esc_html_e('Define custom article structure with headings, guidelines, and web sources for AI research', 'technodrome-ai-content-assistant'); ?></p>
        </div>

        <!-- Three Column Layout -->
        <div class="taics-content-rules-grid">

            <!-- Left Column - Article Headings -->
            <div class="taics-content-rules-left">

                <!-- Structure Name -->
                <div class="taics-form-group">
                    <label for="taics-structure-name">
                        🔖
                        <?php esc_html_e('Structure Name', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <input type="text"
                           id="taics-structure-name"
                           class="taics-field"
                           placeholder="<?php esc_attr_e('e.g., Blog Post Structure', 'technodrome-ai-content-assistant'); ?>">
                </div>

                <!-- Article Headings -->
                <div class="taics-form-group" data-feature="content_rules">
                    <label for="taics-article-headings">
                        🔢
                        <?php esc_html_e('Article Headings', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-pro-badge">FREE</span>
                    </label>

                    <div class="taics-headings-list" id="taics-headings-list">
                        <!-- Initial headings will be loaded by JavaScript -->
                    </div>

                    <button class="taics-btn taics-btn-success taics-add-heading-btn"
                            id="taics-add-heading"
                            type="button">
                        ➕
                        <?php esc_html_e('Add Heading', 'technodrome-ai-content-assistant'); ?>
                    </button>
                </div>
            </div>

            <!-- Middle Column - Writing Guidelines + Structure Preview -->
            <div class="taics-content-rules-middle">

                <!-- Writing Guidelines -->
                <div class="taics-form-group" data-feature="content_rules">
                    <label for="taics-writing-guidelines">
                        🖊️
                        <?php esc_html_e('Writing Guidelines', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-pro-badge">FREE</span>
                    </label>

                    <textarea id="taics-writing-guidelines"
                              class="taics-field taics-guidelines-textarea"
                              rows="8"
                              placeholder="<?php esc_attr_e('Enter detailed writing instructions for AI...', 'technodrome-ai-content-assistant'); ?>"></textarea>

                    <div class="taics-field-help">
                        ℹ️
                        <?php esc_html_e('Detailed AI writing instructions', 'technodrome-ai-content-assistant'); ?>
                    </div>
                </div>

                <!-- Structure Preview -->
                <div class="taics-form-group">
                    <label>
                        👁️
                        <?php esc_html_e('Structure Preview', 'technodrome-ai-content-assistant'); ?>
                    </label>

                    <div class="taics-structure-preview">
                        <div class="taics-preview-header">
                            <strong><?php esc_html_e('[Article Title]', 'technodrome-ai-content-assistant'); ?></strong>
                        </div>

                        <div class="taics-preview-content">
                            <!-- Preview will be populated by JavaScript -->
                        </div>

                        <div class="taics-preview-footer">
                            <span class="taics-sources-count">
                                🌐
                                <?php esc_html_e('Sources:', 'technodrome-ai-content-assistant'); ?> <span id="taics-sources-counter">0</span> <?php esc_html_e('websites', 'technodrome-ai-content-assistant'); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - AI Image Generation + Web Sources -->
            <div class="taics-content-rules-right">

                <!-- AI IMAGE GENERATION (v5.0.0 - moved here from the Generate tab, FREE feature) -->
                <div class="taics-form-group taics-ai-image-highlight" data-feature="ai_image">
                    <div class="taics-ai-image-header">
                        <span class="taics-ai-image-title">
                            🎨
                            <?php esc_html_e('AI Image Generation', 'technodrome-ai-content-assistant'); ?>
                            <span class="taics-free-badge">FREE</span>
                        </span>
                        <span class="taics-ai-image-state" id="taics-ai-image-state">OFF</span>
                    </div>

                    <!-- v5.0.0: the YES/NO switch itself lives in the Generate tab,
                         next to the AI Model. This panel holds the settings only. -->
                    <small class="taics-field-help taics-ai-image-switch-hint">
                        <?php esc_html_e('Turn images on or off with the switch in the Generate tab, next to AI Model.', 'technodrome-ai-content-assistant'); ?>
                    </small>

                    <!-- Settings (always editable; dimmed while the switch is off) -->
                    <div class="taics-ai-image-options" id="taics-ai-image-options">

                        <div class="taics-ai-image-row">
                            <label for="taics-ai-image-prompt">
                                ✏️
                                <?php esc_html_e('Image Description', 'technodrome-ai-content-assistant'); ?>
                            </label>
                            <textarea id="taics-ai-image-prompt"
                                      class="taics-field taics-ai-image-prompt"
                                      rows="2"
                                      placeholder="<?php esc_attr_e('Describe the image you want (leave empty to use the article topic)...', 'technodrome-ai-content-assistant'); ?>"></textarea>
                            <small class="taics-field-help">
                                <?php esc_html_e('Tell the AI exactly what the image should show', 'technodrome-ai-content-assistant'); ?>
                            </small>
                        </div>

                        <div class="taics-ai-image-row">
                            <label for="taics-ai-image-model">
                                🎭
                                <?php esc_html_e('Image Model', 'technodrome-ai-content-assistant'); ?>
                            </label>
                            <select id="taics-ai-image-model" class="taics-field">
                                <!-- v5.0.0: AUTO uses the same model that writes the article -->
                                <option value="auto" selected><?php esc_html_e('Auto — use main AI model', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="gpt-image-2"><?php esc_html_e('GPT Image 2 (Best quality)', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="gpt-image-1"><?php esc_html_e('GPT Image 1', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="gpt-image-1-mini"><?php esc_html_e('GPT Image 1 Mini (Fast)', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="dall-e-2"><?php esc_html_e('DALL-E 2 (Legacy)', 'technodrome-ai-content-assistant'); ?></option>
                            </select>
                            <small class="taics-field-help">
                                <?php esc_html_e('Auto = one call, image matches the article context', 'technodrome-ai-content-assistant'); ?>
                            </small>
                        </div>

                        <div class="taics-ai-image-row">
                            <label for="taics-ai-image-size">
                                📐
                                <?php esc_html_e('Resolution', 'technodrome-ai-content-assistant'); ?>
                            </label>
                            <select id="taics-ai-image-size" class="taics-field">
                                <!-- v5.0.0: Auto sends NO size at all - the model uses
                                     its own default, so an unsupported-size error
                                     becomes impossible -->
                                <option value="auto" selected><?php esc_html_e('Auto (model default — safest)', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="1024x1024">1024x1024 (<?php esc_html_e('Square', 'technodrome-ai-content-assistant'); ?>)</option>
                                <option value="1792x1024">1792x1024 (<?php esc_html_e('Wide', 'technodrome-ai-content-assistant'); ?>)</option>
                                <option value="1024x1792">1024x1792 (<?php esc_html_e('Tall', 'technodrome-ai-content-assistant'); ?>)</option>
                                <option value="1280x720">1280x720 (16:9)</option>
                                <option value="720x1280">720x1280 (9:16)</option>
                            </select>
                        </div>

                        <!-- v5.0.0: quality/detail level, separate from pixel resolution -->
                        <div class="taics-ai-image-row">
                            <label for="taics-ai-image-quality">
                                💎
                                <?php esc_html_e('Quality', 'technodrome-ai-content-assistant'); ?>
                            </label>
                            <select id="taics-ai-image-quality" class="taics-field">
                                <option value="low"><?php esc_html_e('Low (fastest, cheapest)', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="standard" selected><?php esc_html_e('Standard (balanced)', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="high"><?php esc_html_e('High (best detail)', 'technodrome-ai-content-assistant'); ?></option>
                            </select>
                            <small class="taics-field-help">
                                <?php esc_html_e('Higher quality costs more tokens per image', 'technodrome-ai-content-assistant'); ?>
                            </small>
                        </div>

                        <div class="taics-ai-image-row">
                            <label for="taics-ai-image-style">
                                🖌️
                                <?php esc_html_e('Style', 'technodrome-ai-content-assistant'); ?>
                            </label>
                            <select id="taics-ai-image-style" class="taics-field">
                                <option value="photo" selected><?php esc_html_e('Photorealistic', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="illustration"><?php esc_html_e('Digital Art', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="abstract"><?php esc_html_e('Abstract', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="painting"><?php esc_html_e('Oil Painting', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="sketch"><?php esc_html_e('Pencil Sketch', 'technodrome-ai-content-assistant'); ?></option>
                                <option value="anime"><?php esc_html_e('Anime/Manga', 'technodrome-ai-content-assistant'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="taics-field-help">
                        ℹ️
                        <?php esc_html_e('Generates an image and sets it as the featured image', 'technodrome-ai-content-assistant'); ?>
                    </div>
                </div>

                <!-- Web Sources -->
                <div class="taics-form-group" data-feature="web_sources">
                    <label for="taics-web-sources">
                        🌐
                        <?php esc_html_e('Web Sources', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-premium-badge">PREMIUM</span>
                    </label>

                    <div class="taics-web-sources-list" id="taics-web-sources-list">
                        <!-- Web sources will be loaded by JavaScript -->
                    </div>

                    <button class="taics-btn taics-btn-success taics-add-source-btn"
                            id="taics-add-source"
                            type="button">
                        ➕
                        <?php esc_html_e('Add Source', 'technodrome-ai-content-assistant'); ?>
                    </button>

                    <button class="taics-btn taics-btn-primary taics-check-sources-btn"
                            id="taics-check-sources"
                            type="button">
                        🔍
                        <?php esc_html_e('Check the entered websources', 'technodrome-ai-content-assistant'); ?>
                    </button>

                    <div class="taics-field-help">
                        ℹ️
                        <span class="taics-sources-notice"><?php esc_html_e('No sources added yet', 'technodrome-ai-content-assistant'); ?></span>
                    </div>
                </div>
            </div>
        </div>
</div>
