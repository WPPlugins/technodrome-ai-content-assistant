<!-- Content Rules Tab -->
<div id="tab-content-rules" class="taics-tab-panel">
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
                           class="taics-field taics-field-locked"
                           placeholder="<?php esc_attr_e('e.g., Blog Post Structure', 'technodrome-ai-content-assistant'); ?>">
                </div>
                
                <!-- Article Headings -->
                <div class="taics-form-group">
                    <label for="taics-article-headings">
                        🔢
                        <?php esc_html_e('Article Headings', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-pro-badge">PRO</span>
                    </label>
                    
                    <div class="taics-headings-list" id="taics-headings-list">
                        <div class="taics-heading-item" data-order="1">
                            <span class="taics-heading-number">1.</span>
                            <input type="text" 
                                   class="taics-heading-input taics-field-locked" 
                                   value="<?php esc_attr_e('Introduction', 'technodrome-ai-content-assistant'); ?>"
                                   placeholder="<?php esc_attr_e('Heading title', 'technodrome-ai-content-assistant'); ?>">
                            <button class="taics-remove-heading" type="button" title="<?php esc_attr_e('Remove heading', 'technodrome-ai-content-assistant'); ?>">
                                ❌
                            </button>
                        </div>
                        
                        <div class="taics-heading-item" data-order="2">
                            <span class="taics-heading-number">2.</span>
                            <input type="text" 
                                   class="taics-heading-input taics-field-locked" 
                                   value="<?php esc_attr_e('Main Content', 'technodrome-ai-content-assistant'); ?>"
                                   placeholder="<?php esc_attr_e('Heading title', 'technodrome-ai-content-assistant'); ?>">
                            <button class="taics-remove-heading" type="button" title="<?php esc_attr_e('Remove heading', 'technodrome-ai-content-assistant'); ?>">
                                ❌
                            </button>
                            🔒
                        </div>
                        
                        <div class="taics-heading-item" data-order="3">
                            <span class="taics-heading-number">3.</span>
                            <input type="text" 
                                   class="taics-heading-input taics-field-locked" 
                                   value="<?php esc_attr_e('Conclusion', 'technodrome-ai-content-assistant'); ?>"
                                   placeholder="<?php esc_attr_e('Heading title', 'technodrome-ai-content-assistant'); ?>">
                            <button class="taics-remove-heading" type="button" title="<?php esc_attr_e('Remove heading', 'technodrome-ai-content-assistant'); ?>">
                                ❌
                            </button>
                        </div>
                    </div>
                    
                    <button class="taics-btn taics-btn-success taics-add-heading-btn" 
                            id="taics-add-heading" 
                            type="button"
                            disabled>
                        ➕
                        <?php esc_html_e('Add', 'technodrome-ai-content-assistant'); ?>
                    </button>
                </div>
            </div>
            
            <!-- Middle Column - Writing Guidelines + Structure Preview -->
            <div class="taics-content-rules-middle">
                
                <!-- Writing Guidelines -->
                <div class="taics-form-group">
                    <label for="taics-writing-guidelines">
                        🖊️
                        <?php esc_html_e('Writing Guidelines', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-pro-badge">PRO</span>
                    </label>
                    
                    <textarea id="taics-writing-guidelines" 
                              class="taics-field taics-guidelines-textarea taics-field-locked"
                              rows="8"
                              placeholder="<?php esc_attr_e('Enter guidelines:', 'technodrome-ai-content-assistant'); ?>"><?php echo esc_textarea("• Write professionally\n• Include statistics  \n• Use bullet points\n• Keep it readable\n• Add call-to-action", 'technodrome-ai-content-assistant'); ?></textarea>
                    
                    <div class="taics-lock-overlay">
                        🔒
                    </div>
                    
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
                            <div class="taics-preview-item">
                                <span class="taics-preview-number">1.</span>
                                <span class="taics-preview-text"><?php esc_html_e('Introduction', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                            <div class="taics-preview-item">
                                <span class="taics-preview-number">2.</span>
                                <span class="taics-preview-text"><?php esc_html_e('Main Content', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                            <div class="taics-preview-item">
                                <span class="taics-preview-number">3.</span>
                                <span class="taics-preview-text"><?php esc_html_e('Conclusion', 'technodrome-ai-content-assistant'); ?></span>
                            </div>
                        </div>
                        
                        <div class="taics-preview-footer">
                            <span class="taics-sources-count">
                                🌐
                                <?php esc_html_e('Sources:', 'technodrome-ai-content-assistant'); ?> <span id="taics-sources-counter">5</span> <?php esc_html_e('websites', 'technodrome-ai-content-assistant'); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Web Sources -->
            <div class="taics-content-rules-right">
                
                <!-- Web Sources -->
                <div class="taics-form-group">
                    <label for="taics-web-sources">
                        🌐
                        <?php esc_html_e('Web Sources', 'technodrome-ai-content-assistant'); ?>
                        <span class="taics-premium-badge">PREMIUM</span>
                    </label>
                    
                    <div class="taics-web-sources-list" id="taics-web-sources-list">
                        <div class="taics-web-source-item">
                            <span class="taics-url-protocol">https://</span>
                            <input type="text" 
                                   class="taics-web-source-input taics-field-locked" 
                                   value="news.bbc.co.uk"
                                   placeholder="<?php esc_attr_e('Enter domain...', 'technodrome-ai-content-assistant'); ?>">
                            <button class="taics-remove-source" type="button" title="<?php esc_attr_e('Remove source', 'technodrome-ai-content-assistant'); ?>">
                                ❌
                            </button>
                        </div>
                        
                        <div class="taics-web-source-item">
                            <span class="taics-url-protocol">https://</span>
                            <input type="text" 
                                   class="taics-web-source-input taics-field-locked" 
                                   value="reuters.com"
                                   placeholder="<?php esc_attr_e('Enter domain...', 'technodrome-ai-content-assistant'); ?>">
                            <button class="taics-remove-source" type="button" title="<?php esc_attr_e('Remove source', 'technodrome-ai-content-assistant'); ?>">
                                ❌
                            </button>
                        </div>
                        
                        <div class="taics-web-source-item">
                            <span class="taics-url-protocol">https://</span>
                            <input type="text" 
                                   class="taics-web-source-input taics-field-locked" 
                                   value="techcrunch.com"
                                   placeholder="<?php esc_attr_e('Enter domain...', 'technodrome-ai-content-assistant'); ?>">
                            <button class="taics-remove-source" type="button" title="<?php esc_attr_e('Remove source', 'technodrome-ai-content-assistant'); ?>">
                                ❌
                            </button>
                        </div>
                        
                        <div class="taics-web-source-item">
                            <span class="taics-url-protocol">https://</span>
                            <input type="text" 
                                   class="taics-web-source-input taics-field-locked" 
                                   value="example.com"
                                   placeholder="<?php esc_attr_e('Enter domain...', 'technodrome-ai-content-assistant'); ?>">
                            <button class="taics-remove-source" type="button" title="<?php esc_attr_e('Remove source', 'technodrome-ai-content-assistant'); ?>">
                                ❌
                            </button>
                        </div>
                        
                        <div class="taics-web-source-item">
                            <span class="taics-url-protocol">https://</span>
                            <input type="text" 
                                   class="taics-web-source-input taics-field-locked" 
                                   placeholder="<?php esc_attr_e('Enter domain...', 'technodrome-ai-content-assistant'); ?>">
                            <button class="taics-remove-source" type="button" title="<?php esc_attr_e('Remove source', 'technodrome-ai-content-assistant'); ?>">
                                ❌
                            </button>
                        </div>
                    </div>
                    
                    <button class="taics-btn taics-btn-success taics-add-source-btn" 
                            id="taics-add-source" 
                            type="button"
                            disabled>
                        ➕
                        <?php esc_html_e('Add Source', 'technodrome-ai-content-assistant'); ?>
                    </button>
                    
                    <div class="taics-field-help">
                        ⚠️
                        <span class="taics-sources-notice"><?php esc_html_e('AI will research these websites for content', 'technodrome-ai-content-assistant'); ?></span>
                        ❗
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

