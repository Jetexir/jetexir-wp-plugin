/**
 * Jetexir Ajax Product Search
 *
 * Attaches a live results dropdown to any WordPress or WooCommerce search form
 * found on the page (an <input name="s"> inside a <form>). It sends the typed
 * term to the wp_ajax handler through the Jetexir global object.
 *
 * Class-based structure:
 *   - JetexirProductAjaxSearchForm    wraps a single search form and owns its request state.
 *   - JetexirProductAjaxSearchController  holds shared config, scans forms, observes dynamic forms.
 *
 * Names are prefixed with the plugin (Jetexir) and add-on (ProductAjaxSearch)
 * identifiers to avoid collisions with other scripts on the page.
 */
(function ($) {
  'use strict';

  const NS = 'JetexirAjaxSearch';

  function jetexirProductAjaxSearchEscapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/\"/g, '&quot;');
  }

  /**
   * One live-search instance bound to a single <form>.
   */
  class JetexirProductAjaxSearchForm {
    constructor(form, config) {
      this.$form = $(form);
      this.config = config;
      this.requestTimer = null;
      this.currentRequest = null;
      this.$input = this.$form.find('input[name="s"]');
      this.$results = null;

      if (!this.$input.length) {
        return;
      }

      this.init();
    }

    init() {
      // Guard against double-binding the same form.
      if (this.$form.data('jetexir-ajax-search')) {
        return;
      }
      this.$form.data('jetexir-ajax-search', 1);

      this.$results = $(
        '<div class="jetexir-ajax-search-results" role="listbox" aria-label="' +
        jetexirProductAjaxSearchEscapeHtml(this.config.searching || 'Search results') +
        '"></div>'
      );

      // Anchor the (absolutely positioned) dropdown to the search form, not to a
      // relative wrapper next to the input. An absolutely positioned child is
      // removed from the flex layout, so it always spans the full width of the
      // form even when the input's parent is display:flex (which would otherwise
      // collapse a relative, in-flow wrapper to zero width).
      let $field = this.$input.closest('form');
      if (!$field.length) {
        $field = this.$input.parent();
      }
      this.$field = $field;
      $field.addClass('jetexir-ajax-search-field');
      this.$input.attr('autocomplete', 'off');
      $field.append(this.$results);

      this.bindEvents();
    }

    bindEvents() {
      this.$input.on('input', () => {
        clearTimeout(this.requestTimer);
        this.requestTimer = setTimeout(() => this.doSearch(), 250);
      });

      this.$input.on('focus', () => {
        JetexirProductAjaxSearchController.closeAll(this.$results);
        if (this.$results.children().length) {
          this.$results.addClass('jetexir-open');
        }
      });

      // Prevent the dropdown click from being stolen by the form submit.
      this.$results.on('click', 'a', (e) => e.stopPropagation());

      this.$form.on('submit', () => JetexirProductAjaxSearchController.closeAll());
    }

    doSearch() {
      const term = $.trim(this.$input.val());

      if (term.length < (this.config.minChars || 3)) {
        this.$results.removeClass('jetexir-open').empty();
        return;
      }

      if (this.currentRequest && typeof this.currentRequest.abort === 'function') {
        this.currentRequest.abort();
      }

      this.$results.addClass('jetexir-loading').addClass('jetexir-open');
      this.$results.html(
        '<div class="jetexir-ajax-search-loading">' +
        jetexirProductAjaxSearchEscapeHtml(this.config.searching || 'Searching...') +
        '</div>'
      );

      this.currentRequest = $.ajax({
        url: window.Jetexir ? window.Jetexir.ajaxUrl : window.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
          action: this.config.action,
          nonce: this.config.nonce,
          s: term,
        },
      })
        .done((response) => {
          this.$results.removeClass('jetexir-loading');
          if (response && response.success && response.data) {
            this.renderResults(response.data);
          } else {
            this.$results.removeClass('jetexir-open').empty();
          }
        })
        .fail(() => {
          this.$results.removeClass('jetexir-loading').removeClass('jetexir-open').empty();
        });
    }

    buildItem(item) {
      const $link = $('<a>', {
        href: item.url,
        'class': 'jetexir-ajax-search-item jetexir-ajax-search-' + item.type,
      });

      if (item.thumb) {
        $link.append($('<div class="jetexir-ajax-search-thumb">').html(item.thumb));
      }

      const $info = $('<div class="jetexir-ajax-search-info">');
      $info.append($('<div class="jetexir-ajax-search-title">').text(item.title));

      if (item.price) {
        $info.append($('<div class="jetexir-ajax-search-price">').html(item.price));
      }

      if (item.add_to_cart) {
        $info.append($('<div class="jetexir-ajax-search-actions">').html(item.add_to_cart));
      }

      $link.append($info);
      return $link;
    }

    renderResults(data) {
      this.$results.empty();

      if (data.count === 0) {
        this.$results.append(
          $('<div class="jetexir-ajax-search-empty">').text(this.config.noResults || 'No results found.')
        );
        return;
      }

      $.each(data.results, (i, item) => {
        this.$results.append(this.buildItem(item));
      });
    }
  }

  /**
   * Page-level controller: reads config, scans forms, observes dynamic forms.
   */
  const JetexirProductAjaxSearchController = {
    config: {},

    init() {
      this.config = window[NS] || {};
      if (!this.config.action) {
        return;
      }

      this.scanForms();

      // Close dropdowns on outside click.
      $(document).on('click', (e) => {
        if (!$(e.target).closest('.jetexir-ajax-search-field').length) {
          this.closeAll();
        }
      });

      // Support dynamically injected search forms (e.g. WooCommerce widgets).
      if (window.MutationObserver) {
        const observer = new MutationObserver((mutations) => {
          mutations.forEach((mutation) => {
            $(mutation.addedNodes).find('form input[name="s"]').each(function () {
              new JetexirProductAjaxSearchForm($(this).closest('form'), JetexirProductAjaxSearchController.config);
            });
          });
        });
        observer.observe(document.body, { childList: true, subtree: true });
      }
    },

    scanForms() {
      $('form').each(function () {
        const $form = $(this);
        if ($form.find('input[name="s"]').length) {
          new JetexirProductAjaxSearchForm($form, JetexirProductAjaxSearchController.config);
        }
      });
    },

    closeAll(except) {
      $('.jetexir-ajax-search-results').not(except).removeClass('jetexir-open').empty();
    },
  };

  $(document).ready(() => JetexirProductAjaxSearchController.init());
})(jQuery);
