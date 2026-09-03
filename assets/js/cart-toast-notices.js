/******/ (() => { // webpackBootstrap
/*!*********************************************!*\
  !*** ./assets/js-src/cart-toast-notices.js ***!
  \*********************************************/
/**
 * Jetexir - Toast Notices addon
 *
 * Converts WooCommerce notices into Toastify toasts and enhances
 * add-to-cart feedback with product names.
 *
 * Structure: single PascalCase class `JetexirCartToastNotices` (IIFE-scoped).
 * Localized labels + settings via window.JetexirToastNotices (set by the PHP add-on).
 */
(function ($) {
  'use strict';

  const jetexirCartToastNoticesLoc = window.JetexirToastNotices || {};
  const jetexirCartToastNoticesSelector = ['.woocommerce-message', '.woocommerce-error', '.woocommerce-info', '.wc-block-components-notice-banner'].join(',');

  // Default settings, overridden by the localized `settings` object.
  const jetexirCartToastNoticesDefaults = {
    position: 'bottom-right',
    duration: 5200,
    closeButton: true,
    pauseOnHover: true,
    offset: 18,
    style: 'default',
    accentColor: '#873eff',
    radius: 16,
    showIcon: true,
    convertWcNotices: true,
    customAddedText: '',
  };

  class JetexirCartToastNotices {
    constructor() {
      this.recent = new Map();
      this.lastButton = null;
      this.settings = Object.assign({}, jetexirCartToastNoticesDefaults, jetexirCartToastNoticesLoc.settings || {});

      this.applyRootVars();
      this.bind();
      this.boot();
    }

    // Expose accent color + radius as CSS variables so the SCSS can consume them.
    // When the style is "default" the accent color option is ignored and the
    // fixed SCSS :root accent is used instead.
    applyRootVars() {
      const root = document.documentElement;

      if (this.settings.style !== 'default') {
        const accent = Array.isArray(this.settings.accentColor)
          ? (this.settings.accentColor[0] || '')
          : (this.settings.accentColor || '');

        if (accent) {
          root.style.setProperty('--jetexir-toast-accent', accent);
        }
      }

      if (this.settings.radius || this.settings.radius === 0) {
        root.style.setProperty('--jetexir-toast-radius', this.settings.radius + 'px');
      }
    }

    bind() {
      document.addEventListener('click', (event) => {
        const button = event.target.closest('.add_to_cart_button, .single_add_to_cart_button, .wc-block-components-product-button__button, [data-product_id]');
        if (button) this.lastButton = button;
      }, true);

      if (window.jQuery) {
        window.jQuery(document.body).on('added_to_cart', (event, fragments, hash, $button) => {
          this.added($button?.[0] || this.lastButton);
        });
      }

      document.addEventListener('wc-blocks_added_to_cart', () => this.added(this.lastButton));
    }

    boot() {
      const init = () => {
        if (this.settings.convertWcNotices) this.scan();
        new MutationObserver((mutations) => {
          mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE) setTimeout(() => this.scan(node), 0);
          }));
        }).observe(document.body, {childList: true, subtree: true});
      };

      document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', init, {once: true}) : init();
    }

    parsePosition(position) {
      const parts = String(position || 'bottom-right').split('-');
      return {gravity: parts[0] || 'bottom', align: parts[1] || 'right'};
    }

    tidy(value) {
      return String(value || '').replace(/\s+/g, ' ').trim();
    }

    getType(element) {
      if (element.matches('.woocommerce-error, .is-error')) return 'error';
      if (element.matches('.woocommerce-message, .is-success')) return 'success';
      return 'info';
    }

    getText(element) {
      const clone = element.cloneNode(true);
      clone.querySelectorAll('a, button, svg, .button, [role="button"]').forEach((item) => item.remove());
      return this.tidy(clone.textContent);
    }

    createNode(message, type) {
      const body = document.createElement('div');
      const icon = document.createElement('span');
      const text = document.createElement('span');

      body.className = 'jetexir-toast-body';
      body.setAttribute('role', type === 'error' ? 'alert' : 'status');
      body.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');

      icon.className = 'jetexir-toast-icon';
      icon.textContent = type === 'success' ? '✓' : type === 'error' ? '!' : 'i';
      if (!this.settings.showIcon) {
        icon.style.display = 'none';
      }

      text.className = 'jetexir-toast-text';
      text.textContent = message;

      body.append(icon, text);
      return body;
    }

    toast(message, type = 'info') {
      message = this.tidy(message);
      if (!message || typeof window.Toastify !== 'function') return false;

      const key = `${type}|${message}`;
      const now = Date.now();

      if (this.recent.has(key) && now - this.recent.get(key) < 1800) return false;
      this.recent.set(key, now);

      const {gravity, align} = this.parsePosition(this.settings.position);
      const offset = Math.max(0, parseInt(this.settings.offset, 10) || 0);

      const options = {
        node: this.createNode(message, type),
        duration: parseInt(this.settings.duration, 10) || 0,
        close: !!this.settings.closeButton,
        gravity: gravity,
        position: align,
        stopOnFocus: !!this.settings.pauseOnHover,
        oldestFirst: false,
        className: `jetexir-toast jetexir-toast-${type} jetexir-toast-style-${this.settings.style}`,
        offset: {x: offset, y: offset},
      };

      window.Toastify(options).showToast();

      return true;
    }

    processNotice(element) {
      if (!(element instanceof Element) || element.dataset.jetexirCartToastNoticesDone === '1') return;
      element.dataset.jetexirCartToastNoticesDone = '1';

      const type = this.getType(element);
      const items = element.matches('.woocommerce-error') ? [...element.querySelectorAll(':scope > li')] : [];

      let displayed = false;

      if (items.length) {
        items.forEach((item) => displayed = this.toast(this.getText(item), type) || displayed);
      } else {
        displayed = this.toast(this.getText(element), type);
      }

      if (displayed) element.remove();
    }

    scan(root = document) {
      if (!this.settings.convertWcNotices) return;
      if (root instanceof Element && root.matches(jetexirCartToastNoticesSelector)) this.processNotice(root);
      if (root.querySelectorAll) root.querySelectorAll(jetexirCartToastNoticesSelector).forEach((element) => this.processNotice(element));
    }

    productName(button) {
      if (!(button instanceof Element)) return '';
      if (button.dataset.product_name) return this.tidy(button.dataset.product_name);

      const product = button.closest('.product, .wc-block-grid__product, .wc-block-product, .wp-block-post, [data-wc-context]');

      const title = product?.querySelector('.product_title, .woocommerce-loop-product__title, .wc-block-grid__product-title, .wc-block-components-product-name, .wp-block-post-title');

      return this.tidy(title?.textContent);
    }

    added(button = null) {
      const name = this.productName(button || this.lastButton);
      let message;

      if (this.settings.customAddedText) {
        message = name ? this.settings.customAddedText.replace('%s', name) : this.settings.customAddedText.replace('%s', '');
      } else {
        message = name && jetexirCartToastNoticesLoc.addedProduct ? jetexirCartToastNoticesLoc.addedProduct.replace('%s', name) : (jetexirCartToastNoticesLoc.added || '');
      }

      this.toast(message, 'success');
    }
  }

  jQuery(() => new JetexirCartToastNotices());
})(jQuery);

/******/ })()
;