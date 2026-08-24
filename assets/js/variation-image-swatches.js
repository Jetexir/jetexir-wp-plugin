/******/ (() => { // webpackBootstrap
/*!***************************************************!*\
  !*** ./assets/js-src/variation-image-swatches.js ***!
  \***************************************************/
/**
 * Jetexir - Variation Image Swatches addon
 * Front-end swatches engine (Elementor widget + native variations form sync).
 *
 * Structure: single PascalCase class `JetexirVis` (IIFE-scoped).
 * CSS classes follow `jetexir-vis-<class-name>`; events `.jetexirVis`;
 * data key 'jetexir-vis-initialized'; localized labels via window.JetexirVis.
 */
(function ($) {
	'use strict';

	const jetexirVisLoc = window.JetexirVis || {};

	class JetexirVis {
		constructor() {
			this.pending = false;

			jQuery(() => this.initAll(jQuery(document)));

			jQuery(window).on('elementor/frontend/init', () => {
				if (window.elementorFrontend && elementorFrontend.hooks) {
					elementorFrontend.hooks.addAction('frontend/element_ready/jetexir_variation_swatches.default', ($scope) => {
						this.initAll($scope);
					});
				}
			});
		}

		initAll($scope) {
			$scope.find('.jetexir-vis-widget').addBack('.jetexir-vis-widget').each((index, element) => {
				this.initWidget($(element));
			});
		}

		initWidget($widget) {
			if ($widget.data('jetexir-vis-initialized')) return;
			$widget.data('jetexir-vis-initialized', true);

			const variations = this.parseVariations($widget);
			const $form = this.getForm($widget);

			if ($form.length && String($widget.data('hide-native')) === 'yes') {
				$form.addClass('jetexir-vis-hide-native-selects');
			}
			if ($form.length && String($widget.data('hide-native-cart')) === 'yes' && !$form.closest('.jetexir-vis-native-form-shell').length) {
				$form.addClass('jetexir-vis-hide-native-cart-ui');
			}

			if ($form.length) {
				this.syncButtonsFromForm($widget, $form);

				$form.on('found_variation.jetexirVis', (event, variation) => {
					this.syncButtonsFromForm($widget, $form);
					this.updateSummary($widget, variation || null);
					this.updateButtonAvailability($widget, variations);
					this.updateCartState($widget, $form, variation || null);
				});

				$form.on('reset_data.jetexirVis', () => {
					this.syncButtonsFromForm($widget, $form);
					this.updateSummary($widget, null);
					this.updateButtonAvailability($widget, variations);
					this.updateCartState($widget, $form, null);
				});

				$form.on('woocommerce_variation_select_change.jetexirVis change.jetexirVis', 'select[name^="attribute_"]', () => {
					window.setTimeout(() => {
						this.syncButtonsFromForm($widget, $form);
						const exact = this.findExactVariation($widget, variations);
						if (exact) this.updateSummary($widget, exact);
						this.updateButtonAvailability($widget, variations);
						this.updateCartState($widget, $form, exact);
					}, 0);
				});
				$form.on('input.jetexirVis change.jetexirVis', '.quantity input.qty', () => {
					this.syncQtyFromForm($widget, $form);
				});
			}

			$widget.on('click', '.jetexir-vis-option', (event) => {
				this.onOptionClick($(event.currentTarget), $widget, $form, variations);
			});

			$widget.on('click', '[data-vis-qty-action]', (event) => {
				const direction = String($(event.currentTarget).data('vis-qty-action')) === 'minus' ? -1 : 1;
				this.stepQuantity($widget, $form, direction);
			});

			$widget.on('change input', '[data-vis-role="qty"]', (e) => {
				if (e.namespace === 'jetexirVis') return;
				this.pushQtyToForm($widget, $form, $(e.currentTarget).val());
			});

			$widget.on('click', '[data-vis-role="add-to-cart"]', (event) => {
				this.addToCart(event.originalEvent || event, $(event.currentTarget), $widget, $form);
			});

			this.updateChosenText($widget);
			const initialExact = this.findExactVariation($widget, variations);
			this.updateSummary($widget, initialExact);
			this.updateButtonAvailability($widget, variations);
			this.updateCartState($widget, $form, initialExact);
			if ($form.length) this.syncQtyFromForm($widget, $form);
		}

		onOptionClick($button, $widget, $form, variations) {
			if ($button.hasClass('jetexir-vis-disabled')) return;

			const attr = String($button.data('attribute'));
			const value = String($button.data('value'));

			$widget.find('.jetexir-vis-option').filter(function () {
				return String($(this).data('attribute')) === attr;
			}).removeClass('jetexir-vis-active').attr('aria-pressed', 'false');

			$button.addClass('jetexir-vis-active').attr('aria-pressed', 'true');
			this.updateChosenText($widget);

			if ($form.length) {
				const $select = $form.find('select[name="' + attr.replace(/"/g, '\\"') + '"]').first();
				if ($select.length) {
					$select.val(value).trigger('change');
				}
			}

			const exact = this.findExactVariation($widget, variations);
			this.updateSummary($widget, exact);
			this.updateButtonAvailability($widget, variations);
			this.updateCartState($widget, $form, exact);
		}

		addToCart(event, $button, $widget, $form) {
			event.preventDefault();
			if ($button.prop('disabled')) return;
			if (String($widget.data('editor-demo')) === 'yes') return;
			if (!$form.length) return;

			const $qty = $widget.find('[data-vis-role="qty"]');
			if ($qty.length) this.pushQtyToForm($widget, $form, $qty.val());

			const $nativeButton = $form.find('.single_add_to_cart_button').first();
			if (!$nativeButton.length || $nativeButton.hasClass('disabled') || $nativeButton.prop('disabled')) return;
			$nativeButton.get(0).click();
		}

		stepQuantity($widget, $form, direction) {
			const $input = $widget.find('[data-vis-role="qty"]');
			if (!$input.length) return;
			let step = parseFloat($input.attr('step'));
			if (isNaN(step) || step <= 0) step = 1;
			let current = parseFloat($input.val());
			if (isNaN(current)) current = parseFloat($input.attr('min')) || 1;
			this.pushQtyToForm($widget, $form, current + (direction * step));
		}

		parseVariations($widget) {
			const raw = $widget.find('.jetexir-vis-variation-json').text();
			if (!raw) return [];
			try { return JSON.parse(raw); } catch (e) { return []; }
		}

		getForm($widget) {
			if (String($widget.data('editor-demo')) === 'yes') return jQuery();

			const productId = String($widget.data('product-id') || '');
			const $internal = $widget.find('.jetexir-vis-native-form-shell form.variations_form').first();
			const $forms = $('form.variations_form').filter(function () {
				return !$(this).closest('.jetexir-vis-native-form-shell').length;
			});
			const $matched = $forms.filter(function () {
				return String($(this).data('product_id') || $(this).attr('data-product_id') || '') === productId;
			}).first();
			if ($matched.length) return $matched;
			if ($internal.length) return $internal;
			return $forms.first();
		}

		selectionFromButtons($widget) {
			const selected = {};
			$widget.find('.jetexir-vis-option.jetexir-vis-active').each(function () {
				selected[String($(this).data('attribute'))] = String($(this).data('value'));
			});
			return selected;
		}

		selectedCount($widget) {
			return Object.keys(this.selectionFromButtons($widget)).length;
		}

		groupCount($widget) {
			return $widget.find('.jetexir-vis-group').length;
		}

		variationMatches(variation, selection) {
			if (!variation || !variation.attributes) return false;
			for (const key in selection) {
				if (!Object.prototype.hasOwnProperty.call(selection, key)) continue;
				const wanted = String(selection[key] || '');
				if (!wanted) continue;
				const actual = Object.prototype.hasOwnProperty.call(variation.attributes, key) ? String(variation.attributes[key] || '') : '';
				if (actual && actual !== wanted) return false;
			}
			return true;
		}

		findExactVariation($widget, variations) {
			if (!variations.length || this.selectedCount($widget) !== this.groupCount($widget)) return null;
			const selected = this.selectionFromButtons($widget);
			for (let i = 0; i < variations.length; i++) {
				if (variations[i].variation_is_active !== false && this.variationMatches(variations[i], selected)) {
					return variations[i];
				}
			}
			return null;
		}

		updateButtonAvailability($widget, variations) {
			if (!variations.length) return;
			const selected = this.selectionFromButtons($widget);
			const self = this;

			$widget.find('.jetexir-vis-option').each(function () {
				const $button = $(this);
				const attr = String($button.data('attribute'));
				const value = String($button.data('value'));
				const test = $.extend({}, selected);
				test[attr] = value;

				const possible = variations.some((v) => {
					return v.variation_is_active !== false && self.variationMatches(v, test);
				});

				$button.toggleClass('jetexir-vis-disabled', !possible).attr('aria-disabled', possible ? 'false' : 'true');
			});
		}

		updateChosenText($widget) {
			const parts = [];
			$widget.find('.jetexir-vis-group').each(function () {
				const $group = $(this);
				const $active = $group.find('.jetexir-vis-option.jetexir-vis-active').first();
				if ($active.length) {
					parts.push(String($group.data('label')) + ': ' + String($active.data('option-label')));
				}
			});

			$widget.find('[data-vis-role="chosen"]').text(parts.length ? parts.join(' · ') : (jetexirVisLoc.nothingSelected || ''));
		}

		updateSummary($widget, variation) {
			this.updateChosenText($widget);

			const showPrice = String($widget.data('show-price')) === 'yes';
			const showStock = String($widget.data('show-stock')) === 'yes';
			const showQty = String($widget.data('show-stock-qty')) === 'yes';

			if (showPrice) {
				const priceHtml = variation && variation.price_html ? variation.price_html : String($widget.data('base-price-html') || '');
				$widget.find('[data-vis-role="price"]').html(priceHtml);
			}

			if (showStock) {
				let stockText = jetexirVisLoc.selectFirst || '';
				if (variation) {
					if (showQty && variation.jetexir_stock_quantity !== null && typeof variation.jetexir_stock_quantity !== 'undefined' && variation.is_in_stock) {
						stockText = (jetexirVisLoc.inStockLabel || '') + ' ' + variation.jetexir_stock_quantity;
					} else if (variation.jetexir_stock_text) {
						stockText = variation.jetexir_stock_text;
					} else if (variation.is_in_stock === false) {
						stockText = jetexirVisLoc.outOfStock || '';
					} else {
						stockText = jetexirVisLoc.inStock || '';
					}
				}
				$widget.find('[data-vis-role="stock"]').text(stockText);
			}
		}

		syncButtonsFromForm($widget, $form) {
			if (!$form.length) return;
			const self = this;

			$form.find('select[name^="attribute_"]').each(function () {
				const attr = String($(this).attr('name'));
				const value = String($(this).val() || '');
				const $buttons = $widget.find('.jetexir-vis-option').filter(function () {
					return String($(this).data('attribute')) === attr;
				});
				$buttons.removeClass('jetexir-vis-active').attr('aria-pressed', 'false');
				if (value) {
					$buttons.filter(function () {
						return String($(this).data('value')) === value;
					}).addClass('jetexir-vis-active').attr('aria-pressed', 'true');
				}
			});
			self.updateChosenText($widget);
		}


		nativeQuantity($form) {
			if (!$form.length) return jQuery();
			return $form.find('.woocommerce-variation-add-to-cart .quantity input.qty, .single_variation_wrap .quantity input.qty').first();
		}

		normalizeQty(value, min, max) {
			let qty = parseFloat(value);
			let minVal = parseFloat(min);
			const maxVal = parseFloat(max);
			if (isNaN(minVal)) minVal = 1;
			if (isNaN(qty)) qty = minVal;
			if (qty < minVal) qty = minVal;
			if (!isNaN(maxVal) && maxVal > 0 && qty > maxVal) qty = maxVal;
			return qty;
		}

		syncQtyFromForm($widget, $form) {
			const $custom = $widget.find('[data-vis-role="qty"]');
			if (!$custom.length || !$form.length) return;
			const $native = this.nativeQuantity($form);
			if (!$native.length) return;

			const min = $native.attr('min');
			const max = $native.attr('max');
			const step = $native.attr('step');
			const value = $native.val();
			if (typeof min !== 'undefined' && min !== '') $custom.attr('min', min); else $custom.removeAttr('min');
			if (typeof max !== 'undefined' && max !== '') $custom.attr('max', max); else $custom.removeAttr('max');
			if (typeof step !== 'undefined' && step !== '') $custom.attr('step', step); else $custom.attr('step', '1');
			$custom.val(value || 1);
			this.updateQtyButtons($widget);
		}

		pushQtyToForm($widget, $form, value) {
			const $custom = $widget.find('[data-vis-role="qty"]');
			const min = $custom.attr('min');
			const max = $custom.attr('max');
			const qty = this.normalizeQty(value, min, max);
			$custom.val(qty);
			if ($form.length) {
				const $native = this.nativeQuantity($form);
				if ($native.length) $native.val(qty).trigger('input').trigger('change');
			}
			this.updateQtyButtons($widget);
			return qty;
		}


		updateQtyButtons($widget) {
			const $input = $widget.find('[data-vis-role="qty"]');
			if (!$input.length) return;
			let value = parseFloat($input.val());
			const min = parseFloat($input.attr('min'));
			const max = parseFloat($input.attr('max'));
			if (isNaN(value)) value = isNaN(min) ? 1 : min;
			$widget.find('[data-vis-qty-action="minus"]').prop('disabled', !isNaN(min) && value <= min);
			$widget.find('[data-vis-qty-action="plus"]').prop('disabled', !isNaN(max) && max > 0 && value >= max);
		}

		updateCartState($widget, $form, variation) {
			const $cart = $widget.find('[data-vis-role="cart"]');
			const $button = $widget.find('[data-vis-role="add-to-cart"]');
			if (!$cart.length || !$button.length) return;

			const demo = String($widget.data('editor-demo')) === 'yes';
			let variationId = variation && variation.variation_id ? parseInt(variation.variation_id, 10) : 0;
			if (!variationId && $form.length) variationId = parseInt($form.find('input.variation_id').val() || 0, 10);

			let purchasable = !!variationId;
			if (variation) {
				if (variation.is_in_stock === false || variation.is_purchasable === false || variation.variation_is_active === false) purchasable = false;
			}
			if ($form.length && variationId) {
				const $nativeButton = $form.find('.single_add_to_cart_button').first();
				if ($nativeButton.length && ($nativeButton.hasClass('disabled') || $nativeButton.hasClass('wc-variation-is-unavailable') || $nativeButton.prop('disabled'))) {
					if (!variation || variation.is_purchasable === false || variation.is_in_stock === false) purchasable = false;
				}
			}

			const soldIndividually = variation && String(variation.is_sold_individually) === 'yes';
			$cart.toggleClass('jetexir-vis-sold-individually', !!soldIndividually);
			$button.prop('disabled', !purchasable).attr('aria-disabled', purchasable ? 'false' : 'true').attr('data-variation-id', variationId || 0);

			const $custom = $widget.find('[data-vis-role="qty"]');
			if ($custom.length) {
				let min = variation && typeof variation.min_qty !== 'undefined' ? variation.min_qty : $custom.attr('min');
				let max = variation && typeof variation.max_qty !== 'undefined' ? variation.max_qty : $custom.attr('max');
				if (soldIndividually) { min = 1; max = 1; }
				if (min !== '' && min !== null && typeof min !== 'undefined') $custom.attr('min', min); else $custom.attr('min', 1);
				if (max !== '' && max !== null && typeof max !== 'undefined' && parseFloat(max) > 0) $custom.attr('max', max); else $custom.removeAttr('max');
				$custom.val(this.normalizeQty($custom.val(), $custom.attr('min'), $custom.attr('max')));
				this.updateQtyButtons($widget);
			}

			if ($form.length) window.setTimeout(() => {
				this.syncQtyFromForm($widget, $form);
			}, 0);
			if (demo && variation) $button.prop('disabled', false).attr('aria-disabled', 'false');
		}
	}

	jQuery(function () {
		new JetexirVis();
	});
})(jQuery);

/******/ })()
;