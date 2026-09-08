/******/ (() => { // webpackBootstrap
/*!*************************************************!*\
  !*** ./assets/js-src/product-review-booster.js ***!
  \*************************************************/
(function ($) {
  'use strict';

  const loc = window.JetexirProductReviewBooster || {};

  class JetexirPrb {
    constructor() {
      this.$wrap = $('.jetexir-prb-wrap');
      if (!this.$wrap.length) return;

      this.$list = this.$wrap.find('.jetexir-prb-list');
      this.productId = parseInt(this.$wrap.data('product-id'), 10) || 0;
      this.pageSize = parseInt(this.$wrap.data('page-size'), 10) || 10;
      this.paged = 1; // Page 1 already rendered server-side by the theme template.
      this.pending = false;

      this.init();
    }

    init() {
      // Hide the theme's native pagination: the lazy loader owns paging.
      this.$list.find('.woocommerce-pagination, .navigation.pagination').remove();

      // The theme template may print its own "no reviews" message; drop it
      // because the JS decides emptiness after the first AJAX page.
      this.$list.find('.woocommerce-noreviews').remove();

      this.appendMoreButton();
      this.$list.on('click.jetexirPrb', '.jetexir-prb-more-button', (event) => {
        event.preventDefault();
        this.loadNext();
      });
    }

    loadNext() {
      if (this.pending) return;

      this.pending = true;
      this.paged += 1;

      const $button = this.$list.find('.jetexir-prb-more-button');
      const buttonLabel = $button.text();
      if ($button.length) $button.prop('disabled', true).text('...');

      $.post(loc.ajaxUrl, {
        action: 'jetexir_prb_reviews',
        nonce: loc.nonce,
        product_id: this.productId,
        paged: this.paged,
        page_size: this.pageSize,
      }).done((response) => {
        if (!response || !response.success) {
          this.renderError();
          return;
        }

        const data = response.data || {};
        const items = data.items || [];

        if (items.length === 0) {
          if ($button.length) $button.remove();
          return;
        }

        for (const item of items) {
          this.$list.find('.commentlist').append(this.renderItem(item));
        }

        if (data.more) {
          if ($button.length) {
            $button.prop('disabled', false).text(buttonLabel);
          } else {
            this.appendMoreButton();
          }
        } else if ($button.length) {
          $button.remove();
        }
      }).fail(() => {
        this.renderError();
      }).always(() => {
        this.pending = false;
      });
    }

    // Render each item using the same structure WooCommerce's native
    // `woocommerce_comments` callback produces, so theme styles apply.
    renderItem(item) {
      const $li = $('<li />').addClass('review').attr('id', 'comment-' + item.id);

      const $inner = $('<div class="comment_container" />');

      const $avatar = $('<div class="jetexir-prb-item-avatar" />');
      if (item.avatar) $avatar.append($(item.avatar));
      $inner.append($avatar);

      const $text = $('<div class="comment-text" />');

      const $meta = $('<div class="jetexir-prb-item-meta" />');
      if (item.rating > 0) {
        $meta.append(this.renderStars(parseInt(item.rating, 10)));
      }
      $meta.append($('<p class="meta" />')
        .append($('<strong class="woocommerce-review__author" />').text(item.author || ''))
        .append(' ')
        .append($('<span class="woocommerce-review__dash" />').text('-'))
        .append(' ')
        .append($('<time />').text(item.date || '')));
      $text.append($meta);

      if (item.verified) {
        $text.append($('<span class="woocommerce-review__verified verified" />').text(loc.verified || 'Verified owner'));
      }

      $text.append($('<div class="description" />').html(item.content || ''));
      $inner.append($text);

      $li.append($inner);
      return $li;
    }

    renderStars(rating) {
      const $stars = $('<span class="star-rating" />').attr('aria-label', String(rating) + '/5');
      const $wrap = $('<span style="width:' + (rating * 20) + '%" />');
      $stars.append($('<strong itemprop="ratingValue" />').text(rating));
      $stars.append($wrap);
      return $stars;
    }

    appendMoreButton() {
      if (this.$list.find('.jetexir-prb-more-button').length) return;
      const $button = $('<button type="button" class="jetexir-prb-more-button button" />').text(loc.loadMore || 'Load more reviews');
      this.$list.append($button);
    }

    renderError() {
      this.$list.append($('<p class="jetexir-prb-error" />').text(loc.errorText || 'Could not load reviews.'));
    }
  }

  jQuery(function () {
    new JetexirPrb();
  });
})(jQuery);

/******/ })()
;