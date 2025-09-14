(function($) {
  'use strict';

  const TAICS_Category_Article = {

    init: function() {
      this.bindEvents();
    },

    bindEvents: function() {
      $('#taics-category').on('change', this.handleChange.bind(this));
    },

    handleChange: function() {
      const selectedCategory = $('#taics-category').val();
      $(document).trigger('taics_category_changed', selectedCategory);
    }
  };

  $(document).ready(function() {
    TAICS_Category_Article.init();
  });

  window.TAICS_Category_Article = TAICS_Category_Article;

})(jQuery);
