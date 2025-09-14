(function($) {
    'use strict';

    const TAICS_History_LoadMore = {

        init: function() {
            this.bindEvents();
            this.bindCustomEvents();
        },

        bindEvents: function() {
            $('#tab-history').on('click', '.taics-load-more', this.handleLoadMore.bind(this));
        },

        bindCustomEvents: function() {
            $(document).on('taics_content_generated', () => {
                this.refreshHistoryList();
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
                        alert('Error loading more articles: ' + response.data);
                        $btn.prop('disabled', false).text('Load More Articles');
                    } else {
                        alert('No more articles to load.');
                        $btn.remove();
                    }
                },
                error: () => {
                    alert('Error loading more articles. Please try again.');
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
            this.bindEditButtons();
        },

        refreshHistoryList: function() {
            const $list = $('.taics-history-list');
            const $loadMoreBtn = $('.taics-load-more');

            $list.empty();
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
                    if (response.success && response.data && response.data.items) {
                        this.appendHistoryItems(response.data.items);
                        const total = parseInt(taics_history.posts_per_page || 5, 10);
                        if (response.data.total <= total) {
                            $('.taics-load-more').remove();
                        }
                    } else {
                        $list.html('<p>No articles found.</p>');
                    }
                },
                error: () => {
                    alert('Error refreshing history. Please try again.');
                }
            });
        },

        bindDeleteButtons: function() {
            const self = this;
            $('.taics-btn-delete').off('click').on('click', function(e) {
                e.preventDefault();
                const postId = $(this).data('post-id');
                if (!postId) return;

                if (!confirm('Are you sure you want to move this post to trash?')) {
                    return;
                }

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
                            self.refreshHistoryList();
                            alert('Post moved to trash.');
                        } else {
                            alert('Error deleting post: ' + (response.data || 'Unknown error'));
                        }
                    },
                    error: function() {
                        alert('AJAX error when deleting post. Please try again.');
                    }
                });
            });
        },

        bindEditButtons: function() {
            $('.taics-btn-edit').off('click').on('click', function(e) {
                e.preventDefault();
                const url = $(this).attr('href');
                if (url) {
                    window.open(url, '_blank');
                }
            });
        },

        generateHistoryItemHTML: function(item) {
            return `
            <div class="taics-history-item" data-post-id="${item.id}">
                <div class="taics-item-main">
                    <div class="taics-item-header">
                        <h3 class="taics-item-title">${item.title}</h3>
                        <div class="taics-item-status">
                            <span class="taics-status-badge taics-status-${item.status}">
                                ${item.status.toUpperCase()}
                            </span>
                        </div>
                    </div>
                    <div class="taics-item-meta">
                        <div class="taics-meta-left">
                            <span class="taics-meta-item">
                                <i class="fas fa-calendar"></i> ${item.date}
                            </span>
                            <span class="taics-meta-item">
                                <i class="fas fa-eye"></i> ${item.views || 0}
                            </span>
                            <span class="taics-meta-item">
                                <i class="fas fa-file-word"></i> ${item.word_count || 0} words
                            </span>
                        </div>
                    </div>
                    <div class="taics-item-excerpt">
                        <p>${item.excerpt}</p>
                    </div>
                </div>
                <div class="taics-item-actions">
                    <a href="${item.view_link}" class="taics-action-btn taics-btn-view" target="_blank" title="View Post">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                    <button type="button" class="taics-action-btn taics-btn-delete" data-post-id="${item.id}" title="Delete Post">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                    <a href="${item.edit_link}" class="taics-action-btn taics-btn-edit" target="_blank" title="Edit Post">
                        <i class="fas fa-edit"></i>
                    </a>
                </div>
            </div>
            `;
        }

    };

    $(document).ready(function() {
        TAICS_History_LoadMore.init();
    });

    window.TAICS_History_LoadMore = TAICS_History_LoadMore;

})(jQuery);
