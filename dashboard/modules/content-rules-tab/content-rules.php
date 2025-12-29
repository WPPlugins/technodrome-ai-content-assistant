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
                        <span class="taics-pro-badge">PRO</span>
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
                        <span class="taics-pro-badge">PRO</span>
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

            <!-- Right Column - Web Sources -->
            <div class="taics-content-rules-right">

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
