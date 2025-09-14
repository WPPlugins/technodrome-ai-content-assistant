(function($) {
    'use strict';

    const TAICS_Notifications = {
        container: null,

        init: function() {
            this.createContainer();
            this.showNotification('Component loaded: AI Content Assistant v2.0.0', 'info');
            console.log('TAICS_Notifications initialized');
        },

        createContainer: function() {
            if (!this.container) {
                this.container = $('<div id="taics-toast-container"></div>').appendTo('body');
            }
        },

        showNotification: function(message, type = 'info', duration = 5000) {
            this.createContainer();
            const toast = $('<div class="taics-toast"></div>')
                .addClass(`taics-toast-${type}`)
                .text(message)
                .appendTo(this.container);

            // Animate show
            setTimeout(() => {
                toast.addClass('taics-toast-show');
            }, 50);

            // Hide on click
            toast.on('click', () => {
                this.hideNotification(toast);
            });

            // Auto hide after duration
            setTimeout(() => {
                this.hideNotification(toast);
            }, duration);
        },

        hideNotification: function(toast) {
            toast.removeClass('taics-toast-show');
            setTimeout(() => {
                toast.remove();
            }, 300);
        }
    };

    // const style = `
    //     #taics-toast-container {
    //         position: fixed;
    //         top: 20px;
    //         right: 20px;
    //         z-index: 9999;
    //         display: flex;
    //         flex-direction: column;
    //         gap: 10px;
    //         max-width: 320px;
    //         font-family: Arial, sans-serif;
    //         pointer-events: none;
    //     }
    //     .taics-toast {
    //         background-color: #333;
    //         color: white;
    //         padding: 12px 20px;
    //         border-radius: 4px;
    //         box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    //         opacity: 0;
    //         transform: translateX(120%);
    //         pointer-events: auto;
    //         cursor: pointer;
    //         transition: transform 0.3s ease, opacity 0.3s ease;
    //     }
    //     .taics-toast-success { background-color: #28a745; }
    //     .taics-toast-warning { background-color: #ffc107; color: #212529; }
    //     .taics-toast-error { background-color: #dc3545; }
    //     .taics-toast-info { background-color: #17a2b8; }
    //     .taics-toast-show {
    //         transform: translateX(0);
    //         opacity: 1;
    //     }
    // `;

    // $('<style></style>').text(style).appendTo('head');

    // $(document).ready(function() {
    //     TAICS_Notifications.init();
    // });

    window.TAICS_Notifications = TAICS_Notifications;
})(jQuery);

