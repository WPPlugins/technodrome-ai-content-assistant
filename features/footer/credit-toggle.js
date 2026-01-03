/**
 * Credit Toggle Module
 *
 * Manages the credit footer toggle functionality
 * FREE users: Toggle disabled (credits mandatory)
 * PRO/PREMIUM users: Can toggle credits on/off
 *
 * @package    Technodrome_AI_Content_Assistant
 * @subpackage Footer
 * @version    3.8.0
 */

(function($) {
    'use strict';

    const TAICS_Credit_Toggle = {
        isCreditsEnabled: true,
        userPlan: 'free',
        isSaving: false,

        init: function() {
            console.log('Initializing credit toggle module');
            this.loadInitialState();
            this.bindEvents();
        },

        loadInitialState: function() {
            const $toggle = $('#taics-credit-toggle');
            const initialState = $toggle.data('state');
            this.userPlan = $toggle.data('user-plan') || 'free';

            this.isCreditsEnabled = (initialState === 'on');
            this.updateToggleUI();
        },

        bindEvents: function() {
            $('#taics-credit-toggle').off('click.taics-credit');
            $('#taics-credit-toggle').on('click.taics-credit', this.toggleCredit.bind(this));
        },

        toggleCredit: function(e) {
            e.preventDefault();
            e.stopPropagation();

            // Prevent double-click issues
            if (this.isSaving) return;

            // FREE user check - cannot disable credits
            if (this.userPlan === 'free') {
                this.showUpgradeModal();
                return;
            }

            this.isSaving = true;
            this.isCreditsEnabled = !this.isCreditsEnabled;
            this.updateToggleUI();
            this.saveCreditPreference();

            console.log('Credits toggled:', this.isCreditsEnabled ? 'ON' : 'OFF');
        },

        updateToggleUI: function() {
            const $toggle = $('#taics-credit-toggle');
            const $statusText = $toggle.siblings('.taics-toggle-container').find('.taics-toggle-status');

            $toggle.removeClass('taics-toggle-on taics-toggle-off');

            if (this.isCreditsEnabled) {
                $toggle.addClass('taics-toggle-on');
                $toggle.data('state', 'on');
                $statusText.text('YES');

                $toggle.find('.taics-toggle-slider').css({
                    'transform': 'translateX(24px)',
                    'transition': 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)'
                });
            } else {
                $toggle.addClass('taics-toggle-off');
                $toggle.data('state', 'off');
                $statusText.text('NO');

                $toggle.find('.taics-toggle-slider').css({
                    'transform': 'translateX(0px)',
                    'transition': 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)'
                });
            }

            // Trigger a reflow to ensure animation
            $toggle[0].offsetHeight;
        },

        saveCreditPreference: function() {
            const nonce = taics_ajax?.nonce || window.taicsData?.nonce || '';

            if (!nonce) {
                console.error('TAICS: Nonce not found. Cannot save credit preference.');
                this.isSaving = false;
                return;
            }

            $.ajax({
                url: window.taicsData?.ajax_url || '/wp-admin/admin-ajax.php',
                method: 'POST',
                data: {
                    action: 'taics_save_show_credits',
                    nonce: nonce,
                    show_credits: this.isCreditsEnabled ? '1' : '0'
                },
                success: (response) => {
                    if (response.success) {
                        console.log('Credit preference saved successfully');
                    } else {
                        console.warn('Failed to save credit preference:', response.data);
                    }
                },
                error: (xhr, status, error) => {
                    console.warn('AJAX error saving credit preference:', error);
                },
                complete: () => {
                    this.isSaving = false;
                }
            });
        },

        showUpgradeModal: function() {
            // Use existing notification system if available
            if (window.TAICS_Notifications && typeof window.TAICS_Notifications.show === 'function') {
                window.TAICS_Notifications.show(
                    'Removing credits requires PRO or PREMIUM plan. Please upgrade to continue.',
                    'warning'
                );
            } else {
                alert('Removing credits requires PRO or PREMIUM plan. Please upgrade to continue.');
            }
        },

        getValue: function() {
            return this.isCreditsEnabled;
        },

        cleanup: function() {
            $('#taics-credit-toggle').off('click.taics-credit');
        }
    };

    $(document).ready(function() {
        TAICS_Credit_Toggle.init();
        window.TAICS_Credit_Toggle = TAICS_Credit_Toggle;
    });

})(jQuery);
