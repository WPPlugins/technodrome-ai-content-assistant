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
$current_user = wp_get_current_user();
$user_id = $current_user->ID;

$user_plan = 'free'; // Default fallback
if (isset($settings) && $settings instanceof TAICS_Settings) {
    $user_plan = $settings->get_user_plan($user_id);
} else {
    $stored_plan = get_user_meta($user_id, 'taics_user_plan', true);
    $user_plan = !empty($stored_plan) ? $stored_plan : 'free';
}

// Initial posts per page
$posts_per_page = 10;

// FIXED: Better query args to get ALL user's posts, not just AI-generated ones
$args = array(
    'post_type' => array('post', 'page'),
    'posts_per_page' => $posts_per_page,
    'post_status' => array('publish', 'draft', 'pending', 'private'),
    'orderby' => 'date',
    'order' => 'DESC',
    'author' => $user_id,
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

$history_query = new WP_Query($args);

$history_items = array();
$total_views = 0;
$published_count = 0;
$total_count = $history_query->found_posts;

if ($history_query->have_posts()) {
    while ($history_query->have_posts()) {
        $history_query->the_post();
        $post_id = get_the_ID();
        $post_status = get_post_status($post_id);

        // Calculate word count
        $content = get_the_content();
        $word_count = str_word_count(wp_strip_all_tags($content));
        
        // Get or simulate views
        $views = get_post_meta($post_id, 'taics_views', true);
        if (!$views) {
            $views = wp_rand(50, 500); // Simulate views for demo
            update_post_meta($post_id, 'taics_views', $views);
        }
        $total_views += intval($views);
        
        if ($post_status === 'publish') {
            $published_count++;
        }

        // Get categories
        $categories = get_the_category($post_id);
        $category_name = 'Uncategorized';
        if (!empty($categories)) {
            $category_name = $categories[0]->name;
        }

        // Check if AI generated
        $is_ai_generated = get_post_meta($post_id, 'taics_generated', true) === '1';
        $ai_provider = get_post_meta($post_id, 'taics_ai_provider', true) ?: 'Manual';

        $history_items[] = array(
            'id' => $post_id,
            'title' => get_the_title(),
            'date' => get_the_date('M j, Y'),
            'time' => get_the_time('H:i'),
            'word_count' => $word_count,
            'views' => $views,
            'status' => $post_status,
            'edit_link' => get_edit_post_link($post_id),
            'view_link' => get_permalink($post_id),
            'excerpt' => wp_trim_words(get_the_content(), 20),
            'category' => $category_name,
            'ai_provider' => $ai_provider,
            'is_ai_generated' => $is_ai_generated
        );
    }
    wp_reset_postdata();
} else {
    // If no posts found, maybe show some demo content or empty state
    $total_count = 0;
}

// Localize data for JS and AJAX - Only for load more functionality
if (is_admin() && wp_script_is('taics-dashboard', 'enqueued')) {
    wp_localize_script('taics-dashboard', 'taics_history', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('taics_history_nonce'),
        'user_plan' => $user_plan,
        'user_id' => $user_id,
        'posts_per_page' => $posts_per_page,
        'total_posts' => $total_count,
        'messages' => array(
            'loading' => __('Loading...', 'technodrome-ai-content-assistant'),
            'no_more' => __('No more articles to load.', 'technodrome-ai-content-assistant')
        )
    ));
}
?>

<!-- History Tab -->
<div id="tab-history" class="taics-tab-panel">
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
                    intval(count($history_items)),
                    intval($total_count)
                ); ?>
            </p>
        </div>
    </div>

    <div class="taics-history-list">
        <?php if (!empty($history_items)): ?>
            <?php foreach ($history_items as $item): ?>
                <div class="taics-history-item" data-post-id="<?php echo esc_attr($item['id']); ?>">
                    <div class="taics-item-main">
                        <div class="taics-item-header">
                            <h3 class="taics-item-title">
                                <?php echo esc_html($item['title']); ?>
                                <?php if ($item['is_ai_generated']): ?>
                                    <span class="taics-ai-badge" title="AI Generated">🤖</span>
                                <?php endif; ?>
                            </h3>
                            <div class="taics-item-status">
                                <span class="taics-status-badge taics-status-<?php echo esc_attr($item['status']); ?>">
                                    <?php echo esc_html(strtoupper($item['status'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="taics-item-meta">
                            <div class="taics-meta-left">
                                <span class="taics-meta-item">
                                    📅
                                    <?php echo esc_html($item['date']); ?>
                                </span>
                                <span class="taics-meta-item">
                                    👁️
                                    <?php echo esc_html($item['views']); ?>
                                </span>
                                <span class="taics-meta-item">
                                    📄
                                    <?php echo esc_html($item['word_count'] . ' words'); ?>
                                </span>
                                <span class="taics-meta-item">
                                    📖
                                    <?php echo esc_html($item['category']); ?>
                                </span>
                                <?php if ($item['is_ai_generated']): ?>
                                <span class="taics-meta-item">
                                    🤖
                                    <?php echo esc_html($item['ai_provider']); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="taics-item-excerpt">
                            <p><?php echo esc_html($item['excerpt']); ?></p>
                        </div>
                    </div>
                    <div class="taics-item-actions">
                        <a href="<?php echo esc_url($item['view_link']); ?>"
                           class="taics-action-btn taics-btn-view"
                           target="_blank"
                           title="<?php esc_attr_e('View Post', 'technodrome-ai-content-assistant'); ?>">
                            🔗
                        </a>
                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('post.php?post=' . $item['id'] . '&action=trash'), 'trash-post_' . $item['id'])); ?>"
                           class="taics-action-btn taics-btn-delete"
                           target="_blank"
                           title="<?php esc_attr_e('Move to Trash', 'technodrome-ai-content-assistant'); ?>">
                            🗑️
                        </a>
                        <a href="<?php echo esc_url($item['edit_link']); ?>"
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
    </div>

    <?php if ($total_count > $posts_per_page): ?>
    <div class="taics-history-footer">
        <button type="button" 
                class="taics-btn taics-btn-secondary taics-load-more"
                data-offset="<?php echo esc_attr($posts_per_page); ?>"
                data-total="<?php echo esc_attr($total_count); ?>">
            ⬇️
            <?php esc_html_e('Load More Articles', 'technodrome-ai-content-assistant'); ?>
            <span class="taics-load-count">(<?php echo esc_html($total_count - $posts_per_page); ?> remaining)</span>
        </button>
    </div>
    <?php endif; ?>
</div>