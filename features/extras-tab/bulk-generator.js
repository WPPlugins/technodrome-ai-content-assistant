(function($) {
  'use strict';

  const TAICS_Bulk_Generator = {

    init: function() {
      this.bindEvents();
    },

    bindEvents: function() {
      $('#taics-bulk-generate-btn').on('click', this.handleBulkGenerate.bind(this));
    },

    handleBulkGenerate: function() {
      alert('Bulk content generation feature is under development.');
      // Ova funkcija ce biti implementirana u buducnosti za masovno generisanje
    }
  };

  $(document).ready(function() {
    TAICS_Bulk_Generator.init();
  });

  window.TAICS_Bulk_Generator = TAICS_Bulk_Generator;

})(jQuery);
