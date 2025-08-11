<?php
/**
 * Admin Dashboard
 *
 * @package AI_Content_Assistant
 * @version 1.0.0
 * @author Technodrome
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get instances
$generator = new TAICS_Content_Generator();
$language_handler = new TAICS_Language_Handler();
$ai_providers = new TAICS_AI_Providers();

// Get data
$recent_posts = $generator->get_recent_content(5);
$stats = $generator->get_user_stats();
$categories = get_categories(array('hide_empty' => false));
$languages = $language_handler->get_languages_for_js();
$ai_models = $ai_providers->get_all_models();
?>

<div class="wrap">
    <div class="aca-dashboard-container">
        
        <!-- Header -->
        <div class="aca-header">
            <h1>🤖 Technodrome AI Content Assistant v1.0.0 
                <span class="aca-header-subtitle">
                    by <a href="https://technodrome.nasrpskom.com/wordpress-plugins-1/technodrome-ai-content-assistant-wordpress-plugin" target="_blank">Technodrome</a> ©
                </span>
            </h1>
        </div>
        
        <!-- Main Content -->
        <div class="aca-main-content">
            
            <!-- Tabs Navigation -->
            <div class="aca-tabs-nav">
                <button type="button" class="aca-tab-button active" data-tab="tab-generate">
                    📝 Generate Content
                </button>
                <button type="button" class="aca-tab-button" data-tab="tab-extras">
                    ⚙️ Extras
                </button>
                <button type="button" class="aca-tab-button" data-tab="tab-content-rules">
                    📝 Content Rules
                </button>
                <button type="button" class="aca-tab-button" data-tab="tab-layout">
                    🎨 Layout Templates
                </button>
                <button type="button" class="aca-tab-button" data-tab="tab-history">
                    📊 History
                </button>
            </div>
            
            <!-- Tab Content -->
            <div class="aca-tab-content">
                
                <!-- Generate Content Tab -->
                <div id="tab-generate" class="aca-tab-panel active">
                    <div class="aca-two-column">
                        
                        <!-- Left Column - Content Form -->
                        <div class="aca-content-form">
                            <h2>Create New Content</h2>
                            
                            <div class="aca-form-group">
                                <label for="aca-topic">📝 Content Topic *</label>
                                <textarea id="aca-topic" placeholder="Describe what you want to write about..." rows="3"></textarea>
                            </div>
                            
                            <div class="aca-form-row">
                                <div class="aca-form-group">
                                    <label for="aca-type">📄 Content Type</label>
                                    <select id="aca-type">
                                        <option value="post">📰 Blog Post</option>
                                        <option value="page">📄 Page</option>
                                        <option value="product">🛍️ Product Description</option>
                                        <option value="review">⭐ Review</option>
                                        <option value="tutorial">📚 Tutorial</option>
                                        <option value="news">📢 News Article</option>
                                    </select>
                                </div>
                                
                                <div class="aca-form-group">
                                    <label for="aca-tone">🎭 Writing Tone</label>
                                    <select id="aca-tone">
                                        <option value="professional">💼 Professional</option>
                                        <option value="friendly">😊 Friendly</option>
                                        <option value="casual">👋 Casual</option>
                                        <option value="formal">🎩 Formal</option>
                                        <option value="enthusiastic">🎉 Enthusiastic</option>
                                        <option value="informative">📖 Informative</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="aca-form-row">
                                <div class="aca-form-group">
                                    <label for="aca-word-count">📏 Word Count</label>
                                    <select id="aca-word-count">
                                        <option value="300">📄 300 words</option>
                                        <option value="500" selected>📄📄 500 words</option>
                                        <option value="800">📄📄📄 800 words</option>
                                        <option value="1200">📄📄📄📄 1200 words</option>
                                    </select>
                                </div>
                                
                                <div class="aca-form-group">
                                    <label for="aca-category">📁 Category</label>
                                    <select id="aca-category">
                                        <?php if (!empty($categories)): ?>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo esc_attr($category->term_id); ?>">
                                                    <?php echo esc_html($category->name); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="1">📂 Uncategorized</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Language Selector -->
                            <div class="aca-form-group">
                                <label for="aca-language">🌍 Content Language</label>
                                <div class="aca-language-controls">
                                    <div class="aca-language-selector">
                                        <span class="aca-language-flag" id="selected-flag">🇺🇸</span>
                                        <input type="text" 
                                               id="aca-language" 
                                               class="aca-language-input" 
                                               placeholder="Choose your language..." 
                                               value=""
                                               autocomplete="off">
                                        <div class="aca-language-dropdown" id="language-dropdown"></div>
                                    </div>
                                    <button type="button" id="save-language" class="aca-btn aca-btn-save">💾 SAVE</button>
                                    <button type="button" id="clear-language" class="aca-btn aca-btn-clear">🗑️ CLEAR</button>
                                </div>
                                <div id="language-status" class="aca-language-status">
                                    Choose your default language and press Save to remember it.
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column - AI Settings -->
                        <div class="aca-settings-panel">
                            <h3>🤖 AI Settings v1.0.0</h3>
                            
                            <div class="aca-settings-row">
                                <div class="aca-form-group">
                                    <label for="aca-provider">🚀 AI Provider</label>
                                    <select id="aca-provider">
                                        <option value="demo">🎭 Demo Mode</option>
                                        <option value="openai">🧠 OpenAI (GPT)</option>
                                        <option value="anthropic">🎯 Anthropic (Claude)</option>
                                        <option value="google">🌟 Google (Gemini)</option>
                                        <option value="deepseek">🔍 DeepSeek</option>
                                        <option value="cohere">⚡ Cohere</option>
                                    </select>
                                </div>
                                
                                <div class="aca-form-group aca-api-field aca-hidden">
                                    <label for="aca-model">⚙️ Model</label>
                                    <select id="aca-model">
                                        <option value="">Select model...</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="aca-settings-row aca-full-width aca-api-field aca-hidden">
                                <div class="aca-form-group">
                                    <label for="aca-api-key">🔑 API Key</label>
                                    <input type="password" id="aca-api-key" placeholder="Enter your API key...">
                                </div>
                            </div>
                            
                            <div class="aca-settings-row aca-api-field aca-hidden">
                                <div class="aca-form-group">
                                    <label for="aca-conversation">💬 Conversation Context</label>
                                    <select id="aca-conversation">
                                        <option value="">None - Fresh conversation</option>
                                        <option value="recipe-rules">🍳 Recipe Writing Rules</option>
                                        <option value="blog-style">📝 Blog Style Guide</option>
                                        <option value="technical-docs">📋 Technical Documentation</option>
                                        <option value="marketing-copy">📢 Marketing Copy Style</option>
                                    </select>
                                </div>
                                
                                <div class="aca-settings-actions">
                                    <button type="button" id="aca-save-settings" class="aca-btn aca-btn-save">
                                        💾 SAVE
                                    </button>
                                    <button type="button" id="aca-clear-settings" class="aca-btn aca-btn-clear">
                                        🗑️ CLEAR
                                    </button>
                                    <div id="aca-settings-status" class="aca-status-indicator aca-status-demo">
                                        Demo Mode
                                    </div>
                                </div>
                            </div>
                            
                            <div class="aca-provider-info">
                                <div class="aca-provider-info-title">💡 Provider Info</div>
                                <div id="provider-info">Demo Mode - No API key required.</div>
                            </div>
                        </div>
                        
                    </div>
                </div>
                
                <!-- Extras Tab -->
                <div id="tab-extras" class="aca-tab-panel">
                    <h2>⚙️ Extra Features</h2>
                    
                    <div class="aca-free-info">
                        <h3>🆓 Free Version Features:</h3>
                        <ul>
                            <li>✅ Demo content generation (unlimited)</li>
                            <li>✅ All 6 AI providers support</li>
                            <li>✅ Multiple content types (post, page, product, etc.)</li>
                            <li>✅ Writing tone selection</li>
                            <li>✅ Word count control (300-1200 words)</li>
                            <li>✅ Category assignment</li>
                            <li>✅ Generation history</li>
                            <li>✅ 40+ language support</li>
                        </ul>
                    </div>
                    
                    <div class="aca-pro-feature">
                        <h3>🚀 Coming in Pro Version:</h3>
                        <ul>
                            <li>🎯 <strong>Bulk Content Generation</strong> - Generate 10+ posts at once</li>
                            <li>📊 <strong>Advanced Analytics</strong> - Performance tracking & insights</li>
                            <li>🎨 <strong>Custom Templates</strong> - Create reusable content templates</li>
                            <li>🔄 <strong>Auto-Publishing</strong> - Schedule and auto-publish content</li>
                            <li>🌐 <strong>Multi-language Support</strong> - Generate content in 40+ languages</li>
                            <li>📈 <strong>SEO Optimization</strong> - Built-in SEO suggestions</li>
                            <li>🖼️ <strong>Image Generation</strong> - AI-generated featured images</li>
                            <li>👥 <strong>Team Collaboration</strong> - Multi-user access & workflows</li>
                        </ul>
                        <p>
                            <a href="https://technodrome.nasrpskom.com/wordpress-plugins-1/technodrome-ai-content-assistant-wordpress-plugin" target="_blank">
                                Learn More About Pro Version →
                            </a>
                        </p>
                    </div>
                </div>
                
                <!-- Content Rules Tab -->
                <div id="tab-content-rules" class="aca-tab-panel">
                    <h2>📝 Content Rules & Guidelines</h2>
                    
                    <div class="aca-free-info">
                        <h3>🆓 Free Version Rules:</h3>
                        <ul>
                            <li>✅ <strong>1 Content Rule</strong> - Create one custom writing guideline</li>
                            <li>✅ <strong>Basic Templates</strong> - Standard post, page, product formats</li>
                            <li>✅ <strong>Tone Control</strong> - Professional, friendly, casual, formal tones</li>
                            <li>✅ <strong>Word Count Limits</strong> - 300, 500, 800, 1200 word options</li>
                        </ul>
                        
                        <div class="aca-example-rule">
                            <h4>Example Free Rule:</h4>
                            <p><strong>"Business Blog Style"</strong><br>
                            Always include: Introduction, 3 main points, conclusion with CTA. Use professional tone with occasional friendly touches. Include statistics when possible.</p>
                        </div>
                    </div>
                    
                    <div class="aca-pro-feature">
                        <h3>🚀 Pro Content Rules:</h3>
                        <ul>
                            <li>📚 <strong>Unlimited Rules</strong> - Create unlimited custom guidelines</li>
                            <li>🎯 <strong>Industry-Specific Templates</strong> - Healthcare, legal, tech, finance</li>
                            <li>🔄 <strong>Rule Inheritance</strong> - Combine multiple rules</li>
                            <li>📋 <strong>Content Checklists</strong> - Automated quality checks</li>
                            <li>🎨 <strong>Brand Voice Training</strong> - AI learns your writing style</li>
                            <li>📊 <strong>A/B Testing Rules</strong> - Test different approaches</li>
                            <li>🌐 <strong>Multi-language Rules</strong> - Localized content guidelines</li>
                            <li>👥 <strong>Team Rule Sharing</strong> - Collaborate on guidelines</li>
                            <li>📈 <strong>Performance Analytics</strong> - Track rule effectiveness</li>
                            <li>🔍 <strong>SEO Rule Integration</strong> - Built-in optimization guidelines</li>
                        </ul>
                    </div>
                    
                    <div class="aca-coming-soon">
                        <h4>🎯 Coming Q2 2025:</h4>
                        <p><strong>AI Rule Builder</strong> - Describe your content needs in plain English, and our AI will automatically create optimized content rules for you!</p>
                    </div>
                </div>
                
                <!-- Layout Templates Tab -->
                <div id="tab-layout" class="aca-tab-panel">
                    <h2>🎨 Layout Templates</h2>
                    
                    <div class="aca-free-info">
                        <h3>📄 Current Layout Features:</h3>
                        <ul>
                            <li>✅ Standard post layout with paragraphs</li>
                            <li>✅ HTML formatting (headings, lists, emphasis)</li>
                            <li>✅ Automatic content structure</li>
                            <li>✅ Responsive design compatibility</li>
                        </ul>
                    </div>
                    
                    <div class="aca-pro-feature">
                        <h3>🎨 Pro Layout Templates Coming Soon:</h3>
                        <ul>
                            <li>📐 <strong>Image Positioning</strong> - Left, right, top, bottom alignment</li>
                            <li>📝 <strong>Advanced Typography</strong> - Custom fonts & styling</li>
                            <li>📱 <strong>Mobile-First Templates</strong> - Optimized for all devices</li>
                            <li>🎯 <strong>Call-to-Action Blocks</strong> - Built-in CTA templates</li>
                            <li>📊 <strong>Infographic Layouts</strong> - Data visualization templates</li>
                            <li>🎪 <strong>Landing Page Templates</strong> - High-conversion layouts</li>
                            <li>📰 <strong>Newsletter Formats</strong> - Email-ready templates</li>
                            <li>🎨 <strong>Custom CSS Integration</strong> - Full design control</li>
                        </ul>
                    </div>
                    
                    <p class="aca-text-center" style="margin-top: 30px; color: #666;">
                        📧 Want early access? <a href="mailto:support@technodrome.nasrpskom.com">Contact us</a> for beta testing opportunities!
                    </p>
                </div>
                
                <!-- History Tab -->
                <div id="tab-history" class="aca-tab-panel">
                    <h2>📊 Generation History</h2>
                    <?php if (!empty($recent_posts)): ?>
                        <?php foreach ($recent_posts as $post): ?>
                            <div class="aca-history-item">
                                <div class="aca-history-title">
                                    <?php echo esc_html($post->post_title); ?>
                                </div>
                                <div class="aca-history-meta">
                                    <div>
                                        📅 <?php echo esc_html(get_the_date('Y-m-d H:i', $post->ID)); ?> | 
                                        👁️ <?php echo esc_html(get_post_meta($post->ID, '_taics_word_count', true) ?: 'N/A'); ?> words |
                                        📝 <?php echo esc_html(ucfirst($post->post_status)); ?>
                                    </div>
                                    <div class="aca-history-actions">
                                        <a href="<?php echo esc_url(get_edit_post_link($post->ID)); ?>" class="aca-btn-small aca-btn-edit">
                                            ✏️ Edit
                                        </a>
                                        <button onclick="deletePost(<?php echo esc_js($post->ID); ?>, '<?php echo esc_js($post->post_title); ?>')" 
                                                class="aca-btn-small aca-btn-delete">
                                            🗑️ Delete
                                        </button>
                                    </div>
                                </div>
                                <div class="aca-history-excerpt">
                                    <?php 
                                    $excerpt = wp_strip_all_tags($post->post_content);
                                    echo esc_html(substr($excerpt, 0, 120) . (strlen($excerpt) > 120 ? '...' : ''));
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="aca-no-content">
                            <div class="aca-no-content-icon">📝</div>
                            <h3>No content generated yet</h3>
                            <p>Start by creating your first AI-generated content using the Generate Content tab!</p>
                        </div>
                    <?php endif; ?>
                </div>
                
            </div>
        </div>
        
        <!-- FOOTER SECTION -->
        <div class="aca-footer">
            
            <!-- Generate Button -->
            <div>
                <button type="button" id="aca-generate-btn" class="aca-generate-btn">
                    🤖 Generate Content
                </button>
            </div>
            
            <!-- Publish Toggle -->
            <div class="aca-footer-publish">
                <div class="aca-toggle-switch"></div>
                <span>Publish: ON</span>
            </div>
            
            <!-- API Status -->
            <div class="aca-api-status aca-demo" id="aca-api-status">
                <div id="api-indicator"></div>
                <span id="api-status-text">Demo Mode</span>
            </div>
            
            <!-- Statistics -->
            <div class="aca-mini-stats">
                <div class="aca-mini-stat">
                    <div class="aca-mini-stat-value"><?php echo esc_html(isset($stats['total']) ? $stats['total'] : '0'); ?></div>
                    <div class="aca-mini-stat-label">Total</div>
                </div>
                <div class="aca-mini-stat">
                    <div class="aca-mini-stat-value"><?php echo esc_html(isset($stats['today']) ? $stats['today'] : '0'); ?></div>
                    <div class="aca-mini-stat-label">Today</div>
                </div>
                <div class="aca-mini-stat">
                    <div class="aca-mini-stat-value"><?php echo esc_html(isset($stats['month']) ? $stats['month'] : '0'); ?></div>
                    <div class="aca-mini-stat-label">Month</div>
                </div>
            </div>
            
        </div>
        
    </div>
</div>