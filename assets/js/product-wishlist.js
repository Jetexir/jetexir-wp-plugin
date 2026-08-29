/******/ (() => { // webpackBootstrap
/*!*******************************************!*\
  !*** ./assets/js-src/product-wishlist.js ***!
  \*******************************************/
jQuery(document).ready(function ($) {
  $('.jetexir-product-wishlist-button').on('click', function (e) {
    e.preventDefault();

    const $this = $(this), jetexirWishlist = $this.attr('data-in-wishlist'),
      jetexirWishlistAddedAction = $this.attr('data-added-action');

    if (jetexirWishlist !== '' && jetexirWishlistAddedAction === 'open_page') {
      window.location.href = JetexirProductWishlist.wishlistPage;
      return;
    }

    if (jetexirAjax) return;
    jetexirAjax = true;

    $.post(Jetexir.ajaxUrl, {
      nonce: Jetexir.ajaxNonce, action: "jetexir_product_wishlist_add_remove", product_id: $this.data('product-id')
    })
      .done(function (data) {
        if (data.data.status === 'added') {
          $this.attr('data-in-wishlist', data.data.list);
          $this.addClass('jetexir-remove-action');
          $this.html($this.data('added-text'));

        } else if (data.data.status === 'removed') {
          $this.attr('data-in-wishlist', '');
          $this.removeClass('jetexir-remove-action');
          $this.html($this.data('add-text'));

        } else if (data.data.status === 'max_exceeded') alert(JetexirProductWishlist.maxExceededMessage.replace('%number%', data.data.count));

        if ($this.data('action') === 'refresh') window.location.reload(true);

        if (data.data?.redirect && data.data.redirect !== '') window.location.href = data.data.redirect;
      })
      .fail(function (xhr, status, error) {
        if (xhr.responseJSON?.data?.refresh) setTimeout(function () {
          window.location.reload(true);
        }, 3000);
      })
      .always(function () {
        jetexirAjax = false;
      });
  });

  // Copy the public wishlist share link to the clipboard.
  $(document).on('click', '.jetexir-product-wishlist-share', function (e) {
    e.preventDefault();

    const $button = $(this);
    const url = $button.attr('data-share-url');
    const original = $button.html();

    const done = (ok) => {
      $button.html(ok ? JetexirProductWishlist.shareCopied : JetexirProductWishlist.shareFailed);
      setTimeout(() => $button.html(original), 2000);
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(() => done(true)).catch(() => fallbackCopy(url, done));
    } else {
      fallbackCopy(url, done);
    }
  });

  function fallbackCopy(text, cb) {
    const $temp = $('<textarea>').css({ position: 'fixed', top: '-9999px' }).val(text).appendTo('body');
    $temp[0].select();
    let ok = false;
    try {
      ok = document.execCommand('copy');
    } catch (err) {
      ok = false;
    }
    $temp.remove();
    cb(ok);
  }
});

/******/ })()
;