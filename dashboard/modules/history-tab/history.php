<?php
/**
 * History Tab Module - Fixed Version with WordPress Trash Redirect
 *
 * @package TAICS_Content_Assistant
 * @version 2.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current user and user plan
$taics_current_user = wp_get_current_user();
$taics_user_id = $taics_current_user->ID;

$taics_user_plan = 'free'; // Default fallback
if (isset($taics_settings) && $taics_settings instanceof TAICS_Settings) {
    $taics_user_plan = $taics_settings->get_user_plan($taics_user_id);
} elseif (isset($settings) && $settings instanceof TAICS_Settings) {
    $taics_user_plan = $settings->get_user_plan($taics_user_id);
} else {
    $taics_stored_plan = get_user_meta($taics_user_id, 'taics_user_plan', true);
    $taics_user_plan = !empty($taics_stored_plan) ? $taics_stored_plan : 'free';
}

// Initial posts per page
$taics_posts_per_page = 10;

// FIXED: Better query args to get ALL user's posts, not just AI-generated ones
$taics_args = array(
    'post_type' => array('post', 'page'),
    'posts_per_page' => $taics_posts_per_page,
    'post_status' => array('publish', 'draft', 'pending', 'private'),
    'orderby' => 'date',
    'order' => 'DESC',
    'author' => $taics_user_id,
    'meta_query' => array(
        'relation' => 'OR',
        array(
            'key' => 'taics_generated',
            'value' => '1',
            'compare' => '='
        ),
        array(
            'key' => 'taics_generated',
            'compare' => 'NOT EXISTS'
        )
    )
);

$taics_history_query = new WP_Query($taics_args);

$taics_history_items = array();
$taics_total_views = 0;
$taics_published_count = 0;
$taics_total_count = $taics_history_query->found_posts;

if ($taics_history_query->have_posts()) {
    while ($taics_history_query->have_posts()) {
        $taics_history_query->the_post();
        $taics_post_id = get_the_ID();
        $taics_post_status = get_post_status($taics_post_id);

        // Calculate word count
        $taics_content = get_the_content();
        $taics_word_count = str_word_count(wp_strip_all_tags($taics_content));
        
        // Get or simulate views
        $taics_views = get_post_meta($taics_post_id, 'taics_views', true);
        if (!$taics_views) {
            $taics_views = wp_rand(50, 500); // Simulate views for demo
            update_post_meta($taics_post_id, 'taics_views', $taics_views);
        }
        $taics_total_views += intval($taics_views);
        
        if ($taics_post_status === 'publish') {
            $taics_published_count++;
        }

        // Get categories
        $taics_categories = get_the_category($taics_post_id);
        $taics_category_name = 'Uncategorized';
        if (!empty($taics_categories)) {
            $taics_category_name = $taics_categories[0]->name;
        }

        // Check if AI generated
        $taics_is_ai_generated = get_post_meta($taics_post_id, 'taics_generated', true) === '1';
        $taics_ai_provider = get_post_meta($taics_post_id, 'taics_ai_provider', true) ?: 'Manual';

        $taics_history_items[] = array(
            'id' => $taics_post_id,
            'title' => get_the_title(),
            'date' => get_the_date('M j, Y'),
            'time' => get_the_time('H:i'),
            'word_count' => $taics_word_count,
            'views' => $taics_views,
            'status' => $taics_post_status,
            'edit_link' => get_edit_post_link($taics_post_id),
            'view_link' => get_permalink($taics_post_id),
            'excerpt' => wp_trim_words(get_the_content(), 20),
            'category' => $taics_category_name,
            'ai_provider' => $taics_ai_provider,
            'is_ai_generated' => $taics_is_ai_generated
        );
    }
    wp_reset_postdata();
} else {
    // If no posts found, maybe show some demo content or empty state
    $taics_total_count = 0;
}

// Localize data for JS and AJAX - Only for load more functionality
if (is_admin() && wp_script_is('taics-dashboard-js', 'enqueued')) {
    wp_localize_script('taics-dashboard-js', 'taics_history', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_history_nonce'),
        'user_plan' => $taics_user_plan,
        'user_id' => $taics_user_id,
        'posts_per_page' => $taics_posts_per_page,
        'total_posts' => $taics_total_count,
        'messages' => array(
            'loading' => __('Loading...', 'technodrome-ai-content-assistant'),
            'no_more' => __('No more articles to load.', 'technodrome-ai-content-assistant')
        )
    ));
}
?>

<!-- History Tab -->
<div class="taics-history-header">
        <div class="taics-history-title">
            <h1>
                ⏳
                <?php esc_html_e('Content History', 'technodrome-ai-content-assistant'); ?>
            </h1>
            <p class="taics-history-subtitle">
                <?php printf(
                    /* translators: 1: Number of recently shown articles, 2: Total number of articles */
                    esc_html__("Recent articles (showing %1\$d of %2\$d total)", 'technodrome-ai-content-assistant'),
                    intval(count($taics_history_items)),
                    intval($taics_total_count)
                ); ?>
            </p>
        </div>
    </div>

    <div class="taics-history-list">
        <?php if (!empty($taics_history_items)): ?>
            <?php foreach ($taics_history_items as $taics_item): ?>
                <div class="taics-history-item" data-post-id="<?php echo esc_attr($taics_item['id']); ?>">
                    <div class="taics-item-main">
                        <div class="taics-item-header">
                            <h3 class="taics-item-title">
                                <?php echo esc_html($taics_item['title']); ?>
                                <?php if ($taics_item['is_ai_generated']): ?>
                                    <span class="taics-ai-badge" title="AI Generated">🤖</span>
                                <?php endif; ?>
                            </h3>
                            <div class="taics-item-status">
                                <span class="taics-status-badge taics-status-<?php echo esc_attr($taics_item['status']); ?>">
                                    <?php echo esc_html(strtoupper($taics_item['status'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="taics-item-meta">
                            <div class="taics-meta-left">
                                <span class="taics-meta-item">
                                    📅
                                    <?php echo esc_html($taics_item['date']); ?>
                                </span>
                                <span class="taics-meta-item">
                                    👁️
                                    <?php echo esc_html($taics_item['views']); ?>
                                </span>
                                <span class="taics-meta-item">
                                    📄
                                    <?php echo esc_html($taics_item['word_count'] . ' words'); ?>
                                </span>
                                <span class="taics-meta-item">
                                    📖
                                    <?php echo esc_html($taics_item['category']); ?>
                                </span>
                                <?php if ($taics_item['is_ai_generated']): ?>
                                <span class="taics-meta-item">
                                    🤖
                                    <?php echo esc_html($taics_item['ai_provider']); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="taics-item-excerpt">
                            <p><?php echo esc_html($taics_item['excerpt']); ?></p>
                        </div>
                    </div>
                    <div class="taics-item-actions">
                        <a href="<?php echo esc_url($taics_item['view_link']); ?>"
                           class="taics-action-btn taics-btn-view"
                           target="_blank"
                           title="<?php esc_attr_e('View Post', 'technodrome-ai-content-assistant'); ?>">
                            🔗
                        </a>
                        <button type="button"
                                class="taics-action-btn taics-btn-delete"
                                data-post-id="<?php echo esc_attr($taics_item['id']); ?>"
                                title="<?php esc_attr_e('Move to Trash', 'technodrome-ai-content-assistant'); ?>">
                            🗑️
                        </button>
                        <a href="<?php echo esc_url($taics_item['edit_link']); ?>"
                           class="taics-action-btn taics-btn-edit"
                           target="_blank"
                           title="<?php esc_attr_e('Edit Post', 'technodrome-ai-content-assistant'); ?>">
                            ✏️
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="taics-empty-history">
                <div class="taics-empty-icon">
                    📄
                </div>
                <h3><?php esc_html_e('No content found', 'technodrome-ai-content-assistant'); ?></h3>
                <p><?php esc_html_e('Start by creating your first AI-generated content using the Generate Content tab!', 'technodrome-ai-content-assistant'); ?></p>
                <button type="button"
                        class="taics-btn taics-btn-primary taics-switch-tab"
                        data-tab="tab-generate">
                    ✨
                    <?php esc_html_e('Generate Content', 'technodrome-ai-content-assistant'); ?>
                </button>
            </div>
        <?php endif; ?>

    <?php if ($taics_total_count > $taics_posts_per_page): ?>
    <div class="taics-history-footer">
        <button type="button" 
                class="taics-btn taics-btn-secondary taics-load-more"
                data-offset="<?php echo esc_attr($taics_posts_per_page); ?>"
                data-total="<?php echo esc_attr($taics_total_count); ?>">
            ⬇️
            <?php esc_html_e('Load More Articles', 'technodrome-ai-content-assistant'); ?>
            <span class="taics-load-count">(<?php echo esc_html($taics_total_count - $taics_posts_per_page); ?> remaining)</span>
        </button>
    </div>
    <?php endif; ?>
</div>