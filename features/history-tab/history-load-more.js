(function($) {
    'use strict';

    const TAICS_History_LoadMore = {

        init: function() {
            if (this.bound) return;
            this.bound = true;
            this.bindDeleteButtons();
            $(document).on('taics_tab_switched.taicsHistory', (_, tabId) => {
                if (tabId === 'tab-history') this.refreshHistoryList();
            }).on('taics_content_generated.taicsHistory', () => {
                if ($('#tab-history').hasClass('active')) this.refreshHistoryList();
            });
            $('#tab-history').on('click.taicsHistory', '.taics-load-more', e => {
                if (!this.loading) this.refreshHistoryList(Number($(e.currentTarget).data('offset')) || 0);
            });
        },

        refreshHistoryList: function(offset = 0) {
            const list = $('.taics-history-list');
            const button = $('.taics-load-more');
            this.loading?.abort();
            button.prop('disabled', true).text('Loading…');
            this.loading = $.post(window.taicsData.ajax_url, {
                action: 'taics_load_more_history', nonce: window.taicsData.nonce, offset
            }).done(response => {
                if (!response.success || !response.data?.items) {
                    window.TAICS_Notifications.show('Could not load history.', 'error');
                    return;
                }
                const {items, next_offset, has_more, total} = response.data;
                if (!offset) list.empty();
                const ids = new Set(list.find('[data-post-id].taics-history-item').map((_, el) => el.dataset.postId).get());
                items.forEach(item => {
                    if (!ids.has(String(item.id))) list.append(this.generateHistoryItemHTML(item));
                    ids.add(String(item.id));
                });
                if (!total) list.text('No content found.');
                button.data('offset', next_offset).prop('hidden', !has_more).toggle(has_more);
                $('.taics-history-subtitle').text('Recent articles (showing ' + ids.size + ' of ' + total + ' total)');
                this.bindDeleteButtons();
            }).fail((xhr, status) => {
                if (status !== 'abort') window.TAICS_Notifications.show('Could not load history.', 'error');
            }).always(() => {
                this.loading = null;
                button.prop('disabled', false).text('Load More Articles');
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
                    url: window.taicsData.ajax_url,
                    method: 'POST',
                    data: {
                        action: 'taics_delete_post',
                        nonce: window.taicsData.nonce,
                        post_id: postId
                    },
                    success: function(response) {
                        if (response.success) {
                    self.refreshHistoryList();
                            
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
                        <h3 class="taics-item-title">${item.title} ${aiBadge} ${item.ai_provider || ''}</h3>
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
