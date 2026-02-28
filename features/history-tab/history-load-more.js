(function($) {
    'use strict';

    const TAICS_History_LoadMore = {

        initialized: false,

        init: function() {
            this.bindEvents();
            this.bindCustomEvents();
            this.bindTabSwitching();
        },

        bindEvents: function() {
            $('#tab-history').on('click', '.taics-load-more', this.handleLoadMore.bind(this));
            
            // Bind delete buttons immediately on init
            this.bindDeleteButtons();
        },

        bindCustomEvents: function() {
            $(document).on('taics_content_generated', () => {
                this.refreshHistoryList();
            });
        },
        
        // Auto-refresh when History tab is opened
        bindTabSwitching: function() {
            $(document).on('taics_tab_switched', (e, tabId) => {
                if (tabId === 'tab-history' && !this.initialized) {
                    this.refreshHistoryList();
                    this.initialized = true;
                }
            });
        },

        handleLoadMore: function(e) {
            e.preventDefault();
            const $btn = $(e.currentTarget);

            let offset = parseInt($btn.data('offset'), 10) || 0;
            const total = parseInt($btn.data('total'), 10) || 0;

            $btn.prop('disabled', true).text('Loading...');

            $.ajax({
                url: taics_history.ajax_url,
                method: 'POST',
                data: {
                    action: 'taics_load_more_history',
                    nonce: taics_history.nonce,
                    offset: offset
                },
                success: (response) => {
                    if (response.success && response.data.items.length > 0) {
                        this.appendHistoryItems(response.data.items);
                        offset += response.data.items.length;
                        $btn.data('offset', offset);

                        if (offset >= total) {
                            $btn.remove();
                        } else {
                            $btn.prop('disabled', false).text('Load More Articles');
                        }
                    } else if(!response.success) {
                        if (window.TAICS_Notifications) {
                            window.TAICS_Notifications.showNotification('Error loading more articles: ' + response.data, 'error');
                        }
                        $btn.prop('disabled', false).text('Load More Articles');
                    } else {
                        if (window.TAICS_Notifications) {
                            window.TAICS_Notifications.showNotification('No more articles to load.', 'info');
                        }
                        $btn.remove();
                    }
                },
                error: () => {
                    if (window.TAICS_Notifications) {
                        window.TAICS_Notifications.showNotification('AJAX Error: Could not load articles.', 'error');
                    }
                    $btn.prop('disabled', false).text('Load More Articles');
                }
            });
        },

        appendHistoryItems: function(items) {
            const $list = $('.taics-history-list');
            items.forEach(item => {
                const html = this.generateHistoryItemHTML(item);
                $list.append(html);
            });
            this.bindDeleteButtons();
        },

        refreshHistoryList: function() {
            const $list = $('.taics-history-list');
            const $loadMoreBtn = $('.taics-load-more');

            $list.html('<p style="text-align:center; padding:20px;">Loading history...</p>');

            if ($loadMoreBtn.length) {
                $loadMoreBtn.data('offset', 0).prop('disabled', false).text('Load More Articles');
            }

            $.ajax({
                url: taics_history.ajax_url,
                method: 'POST',
                data: {
                    action: 'taics_load_more_history',
                    nonce: taics_history.nonce,
                    offset: 0
                },
                success: (response) => {
                    $list.empty();
                    if (response.success && response.data && response.data.items.length > 0) {
                        this.appendHistoryItems(response.data.items);
                        const total = parseInt(taics_history.posts_per_page || 10, 10);
                        if (response.data.total <= total) {
                            $('.taics-load-more').remove();
                        }
                    } else {
                        $list.html('<div class="taics-empty-history"><div class="taics-empty-icon">📄</div><h3>No content found</h3><p>Start by creating your first AI-generated content!</p></div>');
                    }
                },
                error: () => {
                    $list.html('<p style="text-align:center; padding:20px; color: red;">Error loading history.</p>');
                }
            });
        },

        bindDeleteButtons: function() {
            const self = this;
            $('.taics-btn-delete').off('click').on('click', function(e) {
                e.preventDefault();
                const $button = $(this);
                const postId = $button.data('post-id');
                const $historyItem = $button.closest('.taics-history-item');

                if (!postId) return;

                if (!confirm('Are you sure you want to move this post to trash?')) {
                    return;
                }

                $button.prop('disabled', true).css('opacity', '0.5');

                $.ajax({
                    url: taics_history.ajax_url,
                    method: 'POST',
                    data: {
                        action: 'taics_delete_post',
                        nonce: taics_history.nonce,
                        post_id: postId
                    },
                    success: function(response) {
                        if (response.success) {
                            $historyItem.fadeOut(400, function() {
                                $(this).remove();
                                if ($('.taics-history-item').length === 0) {
                                    $('.taics-history-list').html(
                                        '<div class="taics-empty-history">' +
                                        '<div class="taics-empty-icon">📄</div>' +
                                        '<h3>No content found</h3>' +
                                        '<p>All articles have been deleted.</p>' +
                                        '</div>'
                                    );
                                }
                            });
                            
                            if (window.TAICS_Notifications) {
                                window.TAICS_Notifications.showNotification('Article moved to trash!', 'success', 3000);
                            }
                        } else {
                            if (window.TAICS_Notifications) {
                                window.TAICS_Notifications.showNotification('Error: ' + (response.data || 'Unknown error'), 'error');
                            }
                            $button.prop('disabled', false).css('opacity', '1');
                        }
                    },
                    error: function() {
                        if (window.TAICS_Notifications) {
                            window.TAICS_Notifications.showNotification('AJAX error when deleting post.', 'error');
                        }
                        $button.prop('disabled', false).css('opacity', '1');
                    }
                });
            });
        },

        generateHistoryItemHTML: function(item) {
            const aiBadge = item.is_ai_generated ? '<span class="taics-ai-badge" title="AI Generated">🤖</span>' : '';
            return `
            <div class="taics-history-item" data-post-id="${item.id}">
                <div class="taics-item-main">
                    <div class="taics-item-header">
                        <h3 class="taics-item-title">${item.title} ${aiBadge}</h3>
                        <div class="taics-item-status">
                            <span class="taics-status-badge taics-status-${item.status}">${item.status.toUpperCase()}</span>
                        </div>
                    </div>
                    <div class="taics-item-meta">
                        <div class="taics-meta-left">
                            <span class="taics-meta-item">📅 ${item.date}</span>
                            <span class="taics-meta-item">👁️ ${item.views || 0}</span>
                            <span class="taics-meta-item">📄 ${item.word_count || 0} words</span>
                        </div>
                    </div>
                    <div class="taics-item-excerpt">
                        <p><em style="font-size:11px;color:#888;">Preview (first 75 words):</em><br>${item.excerpt}</p>
                    </div>
                </div>
                <div class="taics-item-actions">
                    <a href="${item.view_link}" class="taics-action-btn taics-btn-view" target="_blank" title="View Post">🔗</a>
                    <button type="button" class="taics-action-btn taics-btn-delete" data-post-id="${item.id}" title="Delete Post">🗑️</button>
                    <a href="${item.edit_link}" class="taics-action-btn taics-btn-edit" target="_blank" title="Edit Post">✏️</a>
                </div>
            </div>`;
        }
    };

    $(document).ready(function() {
        // Delay init slightly to ensure all other scripts are loaded
        setTimeout(() => {
            if (window.TAICS_Dashboard && window.TAICS_Dashboard.isInitialized) {
                TAICS_History_LoadMore.init();
            } else {
                $(document).on('taics_dashboard_initialized', () => {
                     TAICS_History_LoadMore.init();
                });
            }
        }, 150);
    });

    window.TAICS_History_LoadMore = TAICS_History_LoadMore;
})(jQuery);
