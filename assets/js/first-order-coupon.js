/******/ (() => { // webpackBootstrap
/*!*********************************************!*\
  !*** ./assets/js-src/first-order-coupon.js ***!
  \*********************************************/
jQuery(document).ready(function ($) {
  const foModalTarget = '#jetexir-first-order-coupon-modal';

  if (!$(foModalTarget).length || typeof window.jetexirToggleModal !== 'function') return;

  let pending = false;

  // Display the offer modal after the page is loaded
  $(window).on('load', function () {
    setTimeout(function () {
      if (!$('body').hasClass('jetexir-modal-open')) {
        window.jetexirToggleModal(true, foModalTarget);
      }
    }, 500);
  });

  // Copy the coupon code
  $(document).on('click', '.jetexir-first-order-coupon-copy', function () {
    const $this = $(this),
      copiedLabel = $this.attr('data-copied-label') || '',
      originalLabel = $this.text(),
      codeText = $(foModalTarget).find('.jetexir-first-order-coupon-code-text').first().text().trim();

    const done = function () {
      $this.text(copiedLabel);
      setTimeout(function () {
        $this.text(originalLabel);
      }, 1800);
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(codeText).then(done);
    } else {
      const tmp = document.createElement('textarea');
      tmp.value = codeText;
      document.body.appendChild(tmp);
      tmp.select();
      document.execCommand('copy');
      document.body.removeChild(tmp);
      done();
    }
  });

  // Apply the offer coupon to the current cart
  $(document).on('click', '.jetexir-first-order-coupon-apply', function () {
    if (pending || typeof Jetexir === 'undefined') return;
    pending = true;

    const $this = $(this);
    $this.prop('disabled', true);

    $.post(Jetexir.ajaxUrl, {
      action: 'jetexir_first_order_coupon_apply',
      nonce: Jetexir.ajaxNonce
    })
      .done(function (res) {
        if (res?.success) {
          const usesBlocks = $('.wp-block-woocommerce-cart, .wp-block-woocommerce-checkout').length > 0;

          if (usesBlocks && window.wp?.data?.dispatch) {
            // Cart/Checkout blocks: invalidate their data store so they refetch the cart from the Store API
            ['wc/store/cart', 'wc/store/checkout'].forEach(function (store) {
              try {
                window.wp.data.dispatch(store).invalidateResolutionForStore();
              } catch (e) {}
            });
            window.jetexirToggleModal(false);
          } else if (usesBlocks) {
            // Blocks present but their store is unavailable, fall back to a full refresh
            window.location.reload(true);
          } else {
            // Classic cart/checkout shortcodes
            $(document.body).trigger('update_checkout');
            $(document.body).trigger('wc_fragment_refresh');
            window.jetexirToggleModal(false);
          }
        } else {
          window.alert(res?.data?.message || '');
          if (res?.data?.refresh) window.location.reload(true);
        }
      })
      .fail(function (xhr) {
        if (xhr.responseJSON?.data?.refresh) setTimeout(function () {
          window.location.reload(true);
        }, 3000);
      })
      .always(function () {
        pending = false;
        $this.prop('disabled', false);
      });
  });
});

/******/ })()
;