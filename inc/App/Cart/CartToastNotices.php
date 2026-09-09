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

  public string $icon = '<svg width="256px" height="256px" viewBox="0 0 24.00 24.00" fill="none" xmlns="http://www.w3.org/2000/svg" stroke="#000000" stroke-width="1.44"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M17 4C18.1046 4 19 4.89543 19 6C19 7.10457 18.1046 8 17 8V17C17 17.5523 16.5523 18 16 18H6C5.44772 18 5 17.5523 5 17V8C3.89543 8 3 7.10457 3 6C3 4.89543 3.89543 4 5 4H17ZM16.9999 8.592L20.6585 9.57249C21.573 9.81753 22.1157 10.7575 21.8707 11.6721C21.6257 12.5866 20.6857 13.1293 19.7711 12.8842L19.7368 12.8744L17.7477 20.2978C17.621 20.7709 17.1347 21.0516 16.6616 20.9248L8.23253 18.6663C7.90188 18.5777 7.66519 18.3134 7.59593 18.0008L16 18C16.5523 18 17 17.5523 17 17L16.9999 8.592Z" stroke="#873eff" stroke-linejoin="round"></path> </g></svg>';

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

    wp_enqueue_style( 'jetexir-cart-toast-notices',
      Assets::url( 'css/cart-toast-notices' . $debugName . '.css' ),
      [ 'jetexir-toastify' ], $pluginVersion );

    wp_enqueue_script( 'jetexir-cart-toast-notices',
      Assets::url( 'js/cart-toast-notices' . $debugName . '.js' ),
      [ 'jetexir-toastify' ], $pluginVersion, true );

    wp_localize_script( 'jetexir-cart-toast-notices', 'JetexirToastNotices', array(
      'added'        => esc_html__( 'Added to cart.', 'jetexir' ),
      /* translators: %s: product name. */
      'addedProduct' => esc_html__( '%s added to cart.', 'jetexir' ),
      'settings'     => array(
        'position'         => $this->getSetting( 'toast_position', 'bottom-right' ),
        'duration'         => (int) $this->getSetting( 'toast_duration', 5 ) * 1000,
        'closeButton'      => (bool) $this->getSetting( 'toast_close_button', true ),
        'pauseOnHover'     => (bool) $this->getSetting( 'toast_pause_on_hover', true ),
        'offset'           => (int) $this->getSetting( 'toast_offset', 18 ),
        'style'            => $this->getSetting( 'toast_style', 'default' ),
        'accentColor'      => $this->getSetting( 'toast_accent_color', '#873eff' ),
        'radius'           => (int) $this->getSetting( 'toast_radius', 16 ),
        'showIcon'         => (bool) $this->getSetting( 'toast_show_icon', true ),
        'convertWcNotices' => (bool) $this->getSetting( 'toast_convert_wc_notices', true ),
        'customAddedText'  => $this->getSetting( 'toast_added_text', '' ),
      ),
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
   * Register the addon settings under the Cart tab.
   *
   * @param array $sections Existing settings sections.
   *
   * @return array Modified settings sections.
   */
  public function addSectionSettings( $sections ): array {
    $sections[ $this->currentSection ] = array(
      'title'        => esc_html__( 'Toast Notices', 'jetexir' ),
      'desc'         => esc_html__( 'Control how WooCommerce notices and add-to-cart feedback appear as Toastify popups.', 'jetexir' ),
      'icon'         => $this->icon,
      'settings_key' => $this->addonID,
      'settings'     => array(
        'toast_behavior_start_grid' => array(
          'title' => esc_html__( 'Behavior', 'jetexir' ),
          'type'  => 'startGrid',
        ),
        'toast_convert_wc_notices'  => array(
          'id'       => 'toast_convert_wc_notices',
          'title'    => esc_html__( 'Convert WooCommerce notices', 'jetexir' ),
          'desc'     => esc_html__( 'Turn default WooCommerce notices into toasts. Disable to keep native notices.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'toast_position'            => array(
          'id'       => 'toast_position',
          'title'    => esc_html__( 'Position', 'jetexir' ),
          'desc'     => esc_html__( 'Corner where toasts appear.', 'jetexir' ),
          'type'     => 'select',
          'default'  => 'bottom-right',
          'options'  => array(
            'bottom-right' => esc_html__( 'Bottom right', 'jetexir' ),
            'bottom-left'  => esc_html__( 'Bottom left', 'jetexir' ),
            'top-right'    => esc_html__( 'Top right', 'jetexir' ),
            'top-left'     => esc_html__( 'Top left', 'jetexir' ),
          ),
          'sanitize' => 'text',
        ),
        'toast_duration'            => array(
          'id'         => 'toast_duration',
          'title'      => esc_html__( 'Auto dismiss (seconds)', 'jetexir' ),
          'desc'       => esc_html__( 'Seconds before a toast disappears. Set 0 to keep it until closed.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 5,
          'attributes' => array(
            'placeholder' => 5,
            'step'        => 1,
            'min'         => 0,
            'max'         => 60,
          ),
          'sanitize'   => 'int',
        ),
        'toast_close_button'        => array(
          'id'       => 'toast_close_button',
          'title'    => esc_html__( 'Show close button', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'toast_pause_on_hover'      => array(
          'id'       => 'toast_pause_on_hover',
          'title'    => esc_html__( 'Pause on hover', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'toast_offset'              => array(
          'id'         => 'toast_offset',
          'title'      => esc_html__( 'Edge offset', 'jetexir' ),
          'desc'       => esc_html__( 'Distance in pixels from the screen edge.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 18,
          'attributes' => array(
            'placeholder' => 18,
            'step'        => 1,
            'min'         => 0,
            'max'         => 120,
          ),
          'sanitize'   => 'int',
        ),
        'toast_behavior_end_grid'   => array(
          'type' => 'endgrid',
        ),

        'toast_view_start_grid' => array(
          'title' => esc_html__( 'View', 'jetexir' ),
          'type'  => 'startGrid',
        ),
        'toast_style'           => array(
          'id'       => 'toast_style',
          'title'    => esc_html__( 'Style', 'jetexir' ),
          'desc'     => esc_html__( 'Visual preset for the toast box.', 'jetexir' ),
          'type'     => 'select',
          'default'  => 'default',
          'options'  => array(
            'default' => esc_html__( 'Default', 'jetexir' ),
            'colored' => esc_html__( 'Colored (accent bar)', 'jetexir' ),
            'modern'  => esc_html__( 'Modern (solid accent)', 'jetexir' ),
            'minimal' => esc_html__( 'Minimal (outline)', 'jetexir' ),
          ),
          'sanitize' => 'text',
        ),
        'toast_accent_color'    => array(
          'id'       => 'toast_accent_color',
          'title'    => esc_html__( 'Accent color', 'jetexir' ),
          'desc'     => esc_html__( 'Used for the side bar, icon and progress on the colored style.', 'jetexir' ),
          'type'     => 'wpcolorpicker',
          'default'  => '#873eff',
          'sanitize' => 'text',
        ),
        'toast_radius'          => array(
          'id'         => 'toast_radius',
          'title'      => esc_html__( 'Corner radius', 'jetexir' ),
          'type'       => 'number',
          'default'    => 16,
          'attributes' => array(
            'placeholder' => 16,
            'step'        => 1,
            'min'         => 0,
            'max'         => 40,
          ),
          'sanitize'   => 'int',
        ),
        'toast_show_icon'       => array(
          'id'       => 'toast_show_icon',
          'title'    => esc_html__( 'Show icon', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'toast_added_text'      => array(
          'id'         => 'toast_added_text',
          'title'      => esc_html__( 'Custom added text', 'jetexir' ),
          'desc'       => esc_html__( 'Override the add-to-cart message. Use %s for the product name. Leave empty for the default.', 'jetexir' ),
          'type'       => 'text',
          'default'    => '',
          'attributes' => array(
            'placeholder' => esc_html__( '%s added to cart.', 'jetexir' ),
          ),
          'sanitize'   => 'text',
        ),
        'toast_view_end_grid'   => array(
          'type' => 'endgrid',
        ),
      ),
    );

    return $sections;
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
    return array(
      'id'             => $this->addonID,
      'title'          => esc_html__( 'Toast Notices', 'jetexir' ),
      'desc'           => esc_html__( 'Show WooCommerce notices and add-to-cart feedback as dismissible Toastify popup notifications.', 'jetexir' ),
      'tags'           => [ esc_html__( 'Cart', 'jetexir' ), esc_html__( 'Notices', 'jetexir' ) ],
      'cat'            => 'cart',
      'icon'           => $this->icon,
      'more_info_link' => '{jetexir_website}/addons/toast-notices',
      'settings_key'   => $this->addonID,
    );
  }
}
