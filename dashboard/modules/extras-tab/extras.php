<!-- Extras Tab -->
<div id="tab-extras" class="taics-tab-panel">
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
                           <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
                </div>
                
                <div class="taics-form-group">
                    <label for="taics-schedule-category">
                        📂 
                        <?php esc_html_e('Category', 'technodrome-ai-content-assistant'); ?>
                    </label>
                    <select id="taics-schedule-category" 
                            class="taics-field" 
                            <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo esc_attr($category->term_id); ?>">
                                <?php echo esc_html($category->name); ?>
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
                               <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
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
                               <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
                    </div>
                    
                    <div class="taics-form-group">
                        <label for="taics-publish-status">
                            👁️ 
                            <?php esc_html_e('Publish Status', 'technodrome-ai-content-assistant'); ?>
                        </label>
                        <select id="taics-publish-status" 
                                class="taics-field" 
                                <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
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
                        <?php if ($user_plan === 'free'): ?>
                            <span class="taics-pro-lock">🔒</span>
                        <?php endif; ?>
                    </label>
                    <textarea id="taics-schedule-notes" 
                              class="taics-field" 
                              rows="3" 
                              placeholder="<?php esc_attr_e('Add notes about this scheduled article...', 'technodrome-ai-content-assistant'); ?>"
                              <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>></textarea>
                </div>
                
                <div class="taics-schedule-buttons">
                    <button type="button" 
                            id="taics-add-schedule" 
                            class="taics-btn taics-btn-success" 
                            <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
                        ➕ 
                        <?php esc_html_e('Add to Schedule', 'technodrome-ai-content-assistant'); ?>
                    </button>
                    <button type="button" 
                            id="taics-clear-schedule" 
                            class="taics-btn taics-btn-secondary" 
                            <?php echo ($user_plan === 'free') ? 'disabled' : ''; ?>>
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
                <?php if ($user_plan === 'free'): ?>
                    🔒
                <?php endif; ?>
            </div>
            <div class="taics-bulk-feature">
                🔢
                <span><?php esc_html_e('Queue management', 'technodrome-ai-content-assistant'); ?></span>
                <?php if ($user_plan === 'free'): ?>
                    🔒
                <?php endif; ?>
            </div>
            <div class="taics-bulk-feature">
                📊
                <span><?php esc_html_e('Bulk analytics', 'technodrome-ai-content-assistant'); ?></span>
                <?php if ($user_plan === 'free'): ?>
                    🔒
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
