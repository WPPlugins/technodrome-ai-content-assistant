(function($) {
  'use strict';

  const TAICS_Content_Length = {

    init: function() {
      this.bindEvents();
    },

    bindEvents: function() {
      $('#taics-content-length').on('change', this.handleChange.bind(this));
    },

    handleChange: function() {
      const length = $('#taics-content-length').val();
      $(document).trigger('taics_content_length_changed', length);
    }
  };

  $(document).ready(function() {
    TAICS_Content_Length.init();
  });

  window.TAICS_Content_Length = TAICS_Content_Length;

})(jQuery);
