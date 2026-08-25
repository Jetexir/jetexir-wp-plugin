/******/ (() => { // webpackBootstrap
/*!****************************************!*\
  !*** ./assets/js-src/toast-notices.js ***!
  \****************************************/
/**
 * Jetexir - Toast Notices addon
 * Converts WooCommerce notices into Toastify toasts and enhances
 * add-to-cart feedback with product names.
 *
 * Structure: single PascalCase class `JetexirToastNotices` (IIFE-scoped).
 * Localized labels via window.JetexirToastNotices.
 */
(function ($) {
	'use strict';

	const jetexirToastNoticesLoc = window.JetexirToastNotices || {};
	const NOTICE_SELECTOR = [
		'.woocommerce-message',
		'.woocommerce-error',
		'.woocommerce-info',
		'.wc-block-components-notice-banner'
	].join(',');

	class JetexirToastNotices {
		constructor() {
			this.recent = new Map();
			this.lastButton = null;

			this.bind();
			this.boot();
		}

		bind() {
			document.addEventListener('click', (event) => {
				const button = event.target.closest(
					'.add_to_cart_button, .single_add_to_cart_button, .wc-block-components-product-button__button, [data-product_id]'
				);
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
				this.scan();
				new MutationObserver((mutations) => {
					mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => {
						if (node.nodeType === Node.ELEMENT_NODE) setTimeout(() => this.scan(node), 0);
					}));
				}).observe(document.body, { childList: true, subtree: true });
			};

			document.readyState === 'loading'
				? document.addEventListener('DOMContentLoaded', init, { once: true })
				: init();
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

			window.Toastify({
				node: this.createNode(message, type),
				duration: 5200,
				close: true,
				gravity: 'bottom',
				position: document.documentElement.getAttribute('dir') === 'rtl' ? 'left' : 'right',
				stopOnFocus: true,
				oldestFirst: false,
				className: `jetexir-toast jetexir-toast-${type}`,
				offset: { x: 18, y: 18 }
			}).showToast();

			return true;
		}

		processNotice(element) {
			if (!(element instanceof Element) || element.dataset.jetexirToastNoticesDone === '1') return;
			element.dataset.jetexirToastNoticesDone = '1';

			const type = this.getType(element);
			const items = element.matches('.woocommerce-error')
				? [...element.querySelectorAll(':scope > li')]
				: [];

			let displayed = false;

			if (items.length) {
				items.forEach((item) => displayed = this.toast(this.getText(item), type) || displayed);
			} else {
				displayed = this.toast(this.getText(element), type);
			}

			if (displayed) element.remove();
		}

		scan(root = document) {
			if (root instanceof Element && root.matches(NOTICE_SELECTOR)) this.processNotice(root);
			if (root.querySelectorAll) root.querySelectorAll(NOTICE_SELECTOR).forEach((element) => this.processNotice(element));
		}

		productName(button) {
			if (!(button instanceof Element)) return '';
			if (button.dataset.product_name) return this.tidy(button.dataset.product_name);

			const product = button.closest(
				'.product, .wc-block-grid__product, .wc-block-product, .wp-block-post, [data-wc-context]'
			);

			const title = product?.querySelector(
				'.product_title, .woocommerce-loop-product__title, .wc-block-grid__product-title, .wc-block-components-product-name, .wp-block-post-title'
			);

			return this.tidy(title?.textContent);
		}

		added(button = null) {
			const name = this.productName(button || this.lastButton);
			const message = name && jetexirToastNoticesLoc.addedProduct
				? jetexirToastNoticesLoc.addedProduct.replace('%s', name)
				: (jetexirToastNoticesLoc.added || '');

			this.toast(message, 'success');
		}
	}

	jQuery(() => new JetexirToastNotices());
})(jQuery);

/******/ })()
;