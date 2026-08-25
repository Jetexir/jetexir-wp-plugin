<?php

namespace Jetexir\App\Cart;

use Jetexir\Addons\Addon;
use Jetexir\Helper\Assets;
use Jetexir\Interfaces\AddonInterface;

/**
 * Toast Notices addon
 *
 * Converts WooCommerce notices (classic and block banners) into Toastify toasts
 * and enriches add-to-cart feedback with the product name.
 *
 * Identifier template: classes `jetexir-toast-<class-name>`,
 * JS class JetexirToastNotices, localized object JetexirToastNotices,
 * asset handles `jetexir-toastify` (vendored library) / `jetexir-toast` (compiled).
 *
 * @package Jetexir\App\Cart
 */
class CartToastNotices extends Addon implements AddonInterface {
  /**
   * Unique addon identifier.
   *
   * @var string
   */
  public string $addonID = 'toast-notices';

  /**
   * Admin tab the addon settings belong to.
   *
   * @var string
   */
  public string $currentTab = 'cart';

  /**
   * Pinned Toastify library version, vendored under assets/js-lib and assets/css-lib.
   *
   * @var string
   */
  private const TOASTIFY_VERSION = '1.12.0';

  /**
   * Register the addon WordPress/WooCommerce hooks.
   *
   * @return void
   */
  public function initAction(): void {
    // Frontend: expose the product name on loop add-to-cart buttons for toast messages.
    add_filter( 'woocommerce_loop_add_to_cart_args', [ $this, 'loopAddToCartArgs' ], 10, 2 );
  }

  /**
   * Enqueue the vendored Toastify library plus the compiled addon assets on the frontend.
   *
   * @return void
   */
  public function wpEnqueueScriptsAction(): void {
    if ( is_admin() || ! class_exists( 'WooCommerce' ) ) {
      return;
    }

    $pluginVersion = Assets::getVersion();
    $debugName     = JETEXIR_DEBUG_MODE ? '' : '.min';

    // Vendored Toastify library (assets/js-lib, assets/css-lib)
    wp_enqueue_style( 'jetexir-toastify',
      Assets::url( 'css-lib/toastify.min.css' ),
      array(), self::TOASTIFY_VERSION );

    wp_enqueue_script( 'jetexir-toastify',
      Assets::url( 'js-lib/toastify.min.js' ),
      array(), self::TOASTIFY_VERSION, true );

    wp_enqueue_style( 'jetexir-toast',
      Assets::url( 'css/toast-notices' . $debugName . '.css' ),
      [ 'jetexir-toastify' ], $pluginVersion );

    wp_enqueue_script( 'jetexir-toast',
      Assets::url( 'js/toast-notices' . $debugName . '.js' ),
      [ 'jetexir-toastify' ], $pluginVersion, true );

    wp_localize_script( 'jetexir-toast', 'JetexirToastNotices', array(
      'added'        => esc_html__( 'Added to cart.', 'jetexir' ),
      /* translators: %s: product name. */
      'addedProduct' => esc_html__( '%s added to cart.', 'jetexir' ),
    ) );
  }

  /**
   * Add the product name attribute to classic loop add-to-cart buttons.
   *
   * Hooked to the `woocommerce_loop_add_to_cart_args` filter; the compiled JS
   * reads it to build a named "added to cart" toast message.
   *
   * @param array $args Add-to-cart button arguments.
   * @param \WC_Product $product Product object.
   *
   * @return array Add-to-cart button arguments.
   */
  public function loopAddToCartArgs( $args, $product ): array {
    if ( ! $product instanceof \WC_Product ) {
      return $args;
    }

    $args['attributes']                      = isset( $args['attributes'] ) && is_array( $args['attributes'] ) ? $args['attributes'] : array();
    $args['attributes']['data-product_name'] = wp_strip_all_tags( $product->get_name() );

    return $args;
  }

  /**
   * Get the addon information.
   *
   * No extra plugin dependencies; the Toastify library is vendored locally (js-lib/css-lib) pinned by TOASTIFY_VERSION
   * pinned by TOASTIFY_VERSION.
   *
   * @return array Addon title, description, tags, category, icon, requirements, and more info link.
   */
  public function info(): array {
    $icon = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><g stroke="#873eff" stroke-width="1.5"><path stroke-linecap="round" d="M4 5h11l-2.2 8.8a1.5 1.5 0 0 1-1.46 1.14H7.66a1.5 1.5 0 0 1-1.46-1.14L4 5Zm3 15a1.5 1.5 0 1 0 0-.01M16 20a1.5 1.5 0 1 0 0-.01"/><path stroke-linecap="round" d="M6.5 9h8"/></g></svg>';

    return array(
      'id'               => $this->addonID,
      'title'            => esc_html__( 'Toast Notices', 'jetexir' ),
      'desc'             => esc_html__( 'Turn WooCommerce notices into modern Toastify popups with product names in add-to-cart messages.', 'jetexir' ),
      'tags'             => [ esc_html__( 'Cart', 'jetexir' ), esc_html__( 'Notices', 'jetexir' ) ],
      'cat'              => 'cart',
      'icon'             => $icon,
      'more_info_link'   => '{jetexir_website}/addons/toast-notices',
      'settings_key'     => $this->addonID,
    );
  }
}
