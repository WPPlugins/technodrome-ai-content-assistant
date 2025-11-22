<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Initialize prefixed variables
// Check for variables from dashboard scope with both new and old names for compatibility
if (isset($taics_settings) && $taics_settings instanceof TAICS_Settings) {
    $taics_user_plan = $taics_settings->get_user_plan(get_current_user_id());
} elseif (isset($settings) && $settings instanceof TAICS_Settings) {
    $taics_user_plan = $settings->get_user_plan(get_current_user_id());
} else {
    $taics_user_plan = isset($user_plan) ? $user_plan : 'free';
}

// Categories
if (isset($taics_categories)) {
    // Already set
} elseif (isset($categories)) {
    $taics_categories = $categories;
} else {
    $taics_categories = get_categories(array('hide_empty' => false));
}
?>
<!-- Extras Tab -->
<div class="taics-extras-header">
        <h1>
            🧩 
            <?php esc_html_e('Extra Features', 'technodrome-ai-content-assistant'); ?>
        </h1>
        <p class="taics-extras-description">
            <?php esc_html_e('Additional tools and functionality for enhanced content creation', 'technodrome-ai-content-assistant'); ?>
        </p>
    </div>
    
    <!-- Schedule Publishing Section -->
    <div class="taics-schedule-section" data-feature="schedule_publishing">
        <div class="taics-feature-header">
            <h2>
                📅 
                <?php esc_html_e('Schedule Publishing', 'technodrome-ai-content-assistant'); ?>
                <span class="taics-pro-badge">PRO</span>
            </h2>
            <p><?php esc_html_e('Schedule your AI-generated articles for automatic publishing at specific dates and times.', 'technodrome-ai-content-assistant'); ?></p>
        </div>
        
        <div class="taics-schedule-form">
            <div class="taics-schedule-left">
                <div class="taics-form-group">
                    <label for="taics-schedule-title">
                        🏷️ 
                        <?php esc_html_e('Article Title', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <input type="text" 
                           id="taics-schedule-title" 
                           class="taics-field" 
                           placeholder="<?php esc_attr_e('Enter article title for scheduling...', 'technodrome-ai-content-assistant'); ?>"
                           <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>>
                </div>
                
                <div class="taics-form-group">
                    <label for="taics-schedule-category">
                        📂 
                        <?php esc_html_e('Category', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-schedule-category" 
                            class="taics-field" 
                            <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>>
                        <?php foreach ($taics_categories as $taics_category): ?>
                            <option value="<?php echo esc_attr($taics_category->term_id); ?>">
                                <?php echo esc_html($taics_category->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="taics-form-row">
                    <div class="taics-form-group">
                        <label for="taics-publish-date">
                            📆 
                            <?php esc_html_e('Publish Date', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <input type="date" 
                               id="taics-publish-date" 
                               class="taics-field" 
                               <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>>
                    </div>
                    
                    <div class="taics-form-group">
                        <label for="taics-publish-time">
                            🕒 
                            <?php esc_html_e('Publish Time', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <input type="time" 
                               id="taics-publish-time" 
                               class="taics-field" 
                               value="09:00" 
                               <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>>
                    </div>
                    
                    <div class="taics-form-group">
                        <label for="taics-publish-status">
                            👁️ 
                            <?php esc_html_e('Publish Status', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <select id="taics-publish-status" 
                                class="taics-field" 
                                <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>>
                            <option value="publish"><?php esc_html_e('Publish', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="draft"><?php esc_html_e('Draft', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="pending"><?php esc_html_e('Pending Review', 'technodrome-ai-content-assistant'); ?></option>
                        </select>
                    </div>
                </div>
                
                <div class="taics-form-group">
                    <label for="taics-schedule-notes">
                        🗒️ 
                        <?php esc_html_e('Notes (Optional)', 'technodrome-ai-content-assistant'); ?>
                        <?php if ($taics_user_plan === 'free'): ?>
                            <span class="taics-pro-lock">🔒</span>
                        <?php endif; ?>
                    </label>
                    <textarea id="taics-schedule-notes" 
                              class="taics-field" 
                              rows="3" 
                              placeholder="<?php esc_attr_e('Add notes about this scheduled article...', 'technodrome-ai-content-assistant'); ?>"
                              <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>></textarea>
                </div>
                
                <div class="taics-schedule-buttons">
                    <button type="button" 
                            id="taics-add-schedule" 
                            class="taics-btn taics-btn-success" 
                            <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>>
                        ➕ 
                        <?php esc_html_e('Add to Schedule', 'technodrome-ai-content-assistant'); ?>
                    </button>
                    <button type="button" 
                            id="taics-clear-schedule" 
                            class="taics-btn taics-btn-secondary" 
                            <?php echo ($taics_user_plan === 'free') ? 'disabled' : ''; ?>>
                        🧽 
                        <?php esc_html_e('Clear Form', 'technodrome-ai-content-assistant'); ?>
                    </button>
                </div>
            </div>
            
            <div class="taics-schedule-right">
                <div class="taics-scheduled-list">
                    <h3>
                        📋 
                        <?php esc_html_e('Scheduled Articles', 'technodrome-ai-content-assistant'); ?>
                    </h3>
                    
                    <div class="taics-empty-schedule">
                        <div class="taics-empty-icon">
                            ➕
                        </div>
                        <h4><?php esc_html_e('No Scheduled Articles', 'technodrome-ai-content-assistant'); ?></h4>
                        <p><?php esc_html_e('Add articles to the schedule to see them here.', 'technodrome-ai-content-assistant'); ?></p>
                    </div>
                </div>
                
                <div class="taics-schedule-stats">
                    <div class="taics-stat-box">
                        <div class="taics-stat-number">0</div>
                        <div class="taics-stat-label"><?php esc_html_e('SCHEDULED', 'technodrome-ai-content-assistant'); ?></div>
                    </div>
                    <div class="taics-stat-box">
                        <div class="taics-stat-number">0</div>
                        <div class="taics-stat-label"><?php esc_html_e('TODAY', 'technodrome-ai-content-assistant'); ?></div>
                    </div>
                    <div class="taics-stat-box">
                        <div class="taics-stat-number">0</div>
                        <div class="taics-stat-label"><?php esc_html_e('THIS WEEK', 'technodrome-ai-content-assistant'); ?></div>
                    </div>
                    <div class="taics-stat-box">
                        <div class="taics-stat-number">0</div>
                        <div class="taics-stat-label"><?php esc_html_e('THIS MONTH', 'technodrome-ai-content-assistant'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bulk Article Generation Section -->
    <div class="taics-bulk-section" data-feature="bulk_generation">
        <div class="taics-feature-header">
            <h2>
                🔥
                <?php esc_html_e('Bulk Article Generation', 'technodrome-ai-content-assistant'); ?>
                <span class="taics-active-badge">ACTIVE</span>
            </h2>
            <p><?php esc_html_e('Generate multiple articles at once with batch processing and queue management.', 'technodrome-ai-content-assistant'); ?></p>
        </div>

        <div class="taics-bulk-features">
            <div class="taics-bulk-feature">
                🔥
                <span><?php esc_html_e('Batch processing', 'technodrome-ai-content-assistant'); ?></span>
            </div>
            <div class="taics-bulk-feature">
                🔢
                <span><?php esc_html_e('Queue management', 'technodrome-ai-content-assistant'); ?></span>
            </div>
            <div class="taics-bulk-feature">
                📊
                <span><?php esc_html_e('Bulk analytics', 'technodrome-ai-content-assistant'); ?></span>
            </div>
        </div>

        <!-- Bulk Generation Form -->
        <div class="taics-bulk-form">
            <div class="taics-bulk-left">
                <div class="taics-form-group">
                    <label for="taics-bulk-topics">
                        📝
                        <?php esc_html_e('Article Topics', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-label-hint"><?php esc_html_e('(One topic per line)', 'technodrome-ai-content-assistant'); ?></span>
                    </label>
                    <textarea id="taics-bulk-topics"
                              class="taics-field taics-bulk-textarea"
                              rows="10"
                              placeholder="<?php esc_attr_e('Enter article topics, one per line...&#10;Example:&#10;How to optimize WordPress performance&#10;Top 10 SEO strategies for 2025&#10;Best AI tools for content creation', 'technodrome-ai-content-assistant'); ?>"></textarea>
                    <div class="taics-topic-counter">
                        <span id="taics-topic-count">0</span> <?php esc_html_e('topics', 'technodrome-ai-content-assistant'); ?>
                    </div>
                </div>

                <div class="taics-form-row">
                    <div class="taics-form-group">
                        <label for="taics-bulk-batch-size">
                            📦
                            <?php esc_html_e('Batch Size', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <select id="taics-bulk-batch-size" class="taics-field">
                            <option value="1">1 <?php esc_html_e('article at a time', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="2">2 <?php esc_html_e('articles at a time', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="3" selected>3 <?php esc_html_e('articles at a time', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="5">5 <?php esc_html_e('articles at a time', 'technodrome-ai-content-assistant'); ?></option>
                        </select>
                    </div>

                    <div class="taics-form-group">
                        <label for="taics-bulk-delay">
                            ⏱️
                            <?php esc_html_e('Delay Between Batches', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <select id="taics-bulk-delay" class="taics-field">
                            <option value="0"><?php esc_html_e('No delay', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="5">5 <?php esc_html_e('seconds', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="10" selected>10 <?php esc_html_e('seconds', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="30">30 <?php esc_html_e('seconds', 'technodrome-ai-content-assistant'); ?></option>
                            <option value="60">1 <?php esc_html_e('minute', 'technodrome-ai-content-assistant'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="taics-form-group">
                    <label>
                        ⚙️
                        <?php esc_html_e('Settings Source', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <div class="taics-radio-group">
                        <label class="taics-radio-label">
                            <input type="radio" name="taics-bulk-settings" value="active_profile" checked>
                            <span><?php esc_html_e('Use Active Profile Settings', 'technodrome-ai-content-assistant'); ?></span>
                        </label>
                        <label class="taics-radio-label">
                            <input type="radio" name="taics-bulk-settings" value="custom">
                            <span><?php esc_html_e('Use Custom Settings for Each Topic', 'technodrome-ai-content-assistant'); ?></span>
                        </label>
                    </div>
                </div>

                <div class="taics-bulk-buttons">
                    <button type="button"
                            id="taics-bulk-start"
                            class="taics-btn taics-btn-success">
                        🚀
                        <?php esc_html_e('Start Bulk Generation', 'technodrome-ai-content-assistant'); ?>
                    </button>
                    <button type="button"
                            id="taics-bulk-pause"
                            class="taics-btn taics-btn-warning"
                            style="display:none;">
                        ⏸️
                        <?php esc_html_e('Pause Queue', 'technodrome-ai-content-assistant'); ?>
                    </button>
                    <button type="button"
                            id="taics-bulk-resume"
                            class="taics-btn taics-btn-info"
                            style="display:none;">
                        ▶️
                        <?php esc_html_e('Resume Queue', 'technodrome-ai-content-assistant'); ?>
                    </button>
                    <button type="button"
                            id="taics-bulk-cancel"
                            class="taics-btn taics-btn-danger"
                            style="display:none;">
                        ⛔
                        <?php esc_html_e('Cancel Queue', 'technodrome-ai-content-assistant'); ?>
                    </button>
                    <button type="button"
                            id="taics-bulk-clear"
                            class="taics-btn taics-btn-secondary">
                        🧽
                        <?php esc_html_e('Clear Topics', 'technodrome-ai-content-assistant'); ?>
                    </button>
                </div>
            </div>

            <div class="taics-bulk-right">
                <!-- Queue Panel -->
                <div class="taics-bulk-queue">
                    <h3>
                        🔢
                        <?php esc_html_e('Generation Queue', 'technodrome-ai-content-assistant'); ?>
                    </h3>

                    <div class="taics-queue-progress">
                        <div class="taics-progress-bar">
                            <div class="taics-progress-fill" style="width: 0%;"></div>
                        </div>
                        <div class="taics-progress-text">
                            <span id="taics-queue-completed">0</span> / <span id="taics-queue-total">0</span> <?php esc_html_e('completed', 'technodrome-ai-content-assistant'); ?>
                        </div>
                    </div>

                    <div id="taics-queue-list" class="taics-queue-list">
                        <div class="taics-empty-queue">
                            <div class="taics-empty-icon">📋</div>
                            <h4><?php esc_html_e('Queue is Empty', 'technodrome-ai-content-assistant'); ?></h4>
                            <p><?php esc_html_e('Add topics to start bulk generation.', 'technodrome-ai-content-assistant'); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Bulk Analytics -->
                <div class="taics-bulk-stats">
                    <h3>
                        📊
                        <?php esc_html_e('Bulk Analytics', 'technodrome-ai-content-assistant'); ?>
                    </h3>
                    <div class="taics-stats-grid">
                        <div class="taics-stat-box">
                            <div class="taics-stat-number" id="taics-stat-total">0</div>
                            <div class="taics-stat-label"><?php esc_html_e('TOTAL', 'technodrome-ai-content-assistant'); ?></div>
                        </div>
                        <div class="taics-stat-box taics-stat-success">
                            <div class="taics-stat-number" id="taics-stat-completed">0</div>
                            <div class="taics-stat-label"><?php esc_html_e('COMPLETED', 'technodrome-ai-content-assistant'); ?></div>
                        </div>
                        <div class="taics-stat-box taics-stat-processing">
                            <div class="taics-stat-number" id="taics-stat-processing">0</div>
                            <div class="taics-stat-label"><?php esc_html_e('PROCESSING', 'technodrome-ai-content-assistant'); ?></div>
                        </div>
                        <div class="taics-stat-box taics-stat-error">
                            <div class="taics-stat-number" id="taics-stat-failed">0</div>
                            <div class="taics-stat-label"><?php esc_html_e('FAILED', 'technodrome-ai-content-assistant'); ?></div>
                        </div>
                    </div>

                    <div class="taics-time-stats">
                        <div class="taics-time-stat">
                            <span class="taics-time-label">⏱️ <?php esc_html_e('Avg. Time:', 'technodrome-ai-content-assistant'); ?></span>
                            <span class="taics-time-value" id="taics-avg-time">-</span>
                        </div>
                        <div class="taics-time-stat">
                            <span class="taics-time-label">⏳ <?php esc_html_e('Est. Remaining:', 'technodrome-ai-content-assistant'); ?></span>
                            <span class="taics-time-value" id="taics-est-time">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
