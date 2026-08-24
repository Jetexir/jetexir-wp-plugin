<?php

namespace Jetexir\App\Product;

use Jetexir\Addons\Addon;
use Jetexir\Helper\Assets;
use Jetexir\Interfaces\AddonInterface;

/**
 * Variation Image Swatches addon
 *
 * Adds images to WooCommerce attribute terms, and provides
 * an Elementor widget ("jetexir_variation_swatches") rendering clickable variation
 * swatches with a live price/stock summary.
 *
 * Identifier template: classes `jetexir-vis-<class-name>`, JS functions
 * `jetexirVis<Purpose>`, localized objects JetexirVis / JetexirVisAdmin.
 *
 * @package Jetexir\App\Product
 */
class ProductVariationImageSwatches extends Addon implements AddonInterface {
  /**
   * Unique addon identifier.
   *
   * @var string
   */
  public string $addonID = 'variation-image-swatches';

  /**
   * Admin tab the addon settings belong to.
   *
   * @var string
   */
  public string $currentTab = 'product';

  /**
   * Term meta key storing the attribute term swatch image ID.
   *
   * @var string
   */
  public const TERM_IMAGE_META = '_jetexir_image_id';

  /**
   * Term meta key storing the attribute term swatch solid color (hex).
   *
   * @var string
   */
  public const TERM_COLOR_META = '_jetexir_color';

  /**
   * Register the addon WordPress/WooCommerce hooks.
   *
   * @return void
   */
  public function initAction(): void {
    // Admin: attribute term swatch images (fields, save hooks, admin columns).
    add_action( 'init', [ $this, 'registerAttributeTermFields' ], 50 );

    // Frontend: expose stock/swatch data on each available variation.
    add_filter( 'woocommerce_available_variation', [ $this, 'extendAvailableVariationData' ], 10, 3 );

    // Elementor: register the swatches widget (only fires when Elementor is active).
    add_action( 'elementor/widgets/register', [ $this, 'registerElementorWidget' ] );
  }

  /**
   * Register the WooCommerce-hooks fallback rendering when Elementor is not active.
   *
   * Replaces the native variable-product add-to-cart block with the swatches UI
   * on eligible single product pages.
   *
   * @return void
   */
  public function templateRedirectAction(): void {
    if ( $this->isElementorActive() || ! $this->shouldRenderOnProductPage() ) {
      return;
    }

    remove_action( 'woocommerce_variable_add_to_cart', 'woocommerce_variable_add_to_cart', 30 );
    add_action( 'woocommerce_variable_add_to_cart', [ $this, 'renderSingleProductSwatches' ], 30 );
  }

  /**
   * Enqueue admin assets (media picker) on attribute term and product edit screens.
   *
   * @return void
   */
  public function adminEnqueueScriptsAction(): void {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen ) {
      return;
    }

    $isAttributeTerm = ! empty( $screen->taxonomy ) && 0 === strpos( $screen->taxonomy, 'pa_' );
    $isProductEdit   = 'product' === $screen->post_type && in_array( $screen->base, [
        'post',
        'post-new'
      ], true );

    if ( ! $isAttributeTerm && ! $isProductEdit ) {
      return;
    }

    $handle = JETEXIR_PLUGIN_KEY . '-variation-image-swatches-admin';

    wp_enqueue_media();
    wp_enqueue_script( 'jquery' );

    wp_register_script( $handle, false, [ 'jquery' ], Assets::getVersion(), [ 'in_footer' => true ] );
    wp_enqueue_script( $handle );

    wp_localize_script( $handle, 'JetexirVisAdmin', array(
      'selectImageTitle' => esc_html__( 'Select image', 'jetexir' ),
      'useImageButton'   => esc_html__( 'Use this image', 'jetexir' ),
    ) );

    wp_register_style( $handle, false, array(), Assets::getVersion() );
    wp_enqueue_style( $handle );
    wp_add_inline_style( $handle, $this->adminCss() );
    wp_add_inline_script( $handle, $this->adminJs() );
  }

  /**
   * Register the frontend swatches assets (handles "jetexir-swatches").
   *
   * Handles are only registered here; they are enqueued on demand through the
   * Elementor widget style/script dependencies when the widget is used.
   *
   * @return void
   */
  public function wpEnqueueScriptsAction(): void {
    $pluginVersion = Assets::getVersion();
    $debugName     = JETEXIR_DEBUG_MODE ? '' : '.min';

    wp_register_style( 'jetexir-swatches',
      Assets::url( 'css/variation-image-swatches' . $debugName . '.css' ),
      false, $pluginVersion );

    wp_register_script( 'jetexir-swatches',
      Assets::url( 'js/variation-image-swatches' . $debugName . '.js' ),
      [ 'jquery', 'wc-add-to-cart-variation' ], $pluginVersion, [ 'in_footer' => true ] );

    wp_localize_script( 'jetexir-swatches', 'JetexirVis', array(
      'nothingSelected' => esc_html__( 'Nothing selected yet', 'jetexir' ),
      'selectFirst'     => esc_html__( 'Shown after completing the selection', 'jetexir' ),
      'inStock'         => esc_html__( 'In stock', 'jetexir' ),
      'inStockLabel'    => esc_html__( 'In stock:', 'jetexir' ),
      'outOfStock'      => esc_html__( 'Out of stock', 'jetexir' ),
      'backorder'       => esc_html__( 'Available on backorder', 'jetexir' ),
    ) );

    // Non-Elementor mode: enqueue directly on the single product page.
    if ( ! $this->isElementorActive() && $this->shouldRenderOnProductPage() ) {
      wp_enqueue_style( 'jetexir-swatches' );
      wp_enqueue_script( 'jetexir-swatches' );
    }
  }

  /**
   * Whether Elementor is active on the current request.
   *
   * @return bool
   */
  public function isElementorActive(): bool {
    return did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
  }

  /**
   * Whether the swatches UI should replace the native form
   * on the current single product page (non-Elementor mode).
   *
   * @return bool
   */
  public function shouldRenderOnProductPage(): bool {
    if ( is_admin() || is_feed() || ! $this->getSetting( 'single_product_swatches', true ) ) {
      return false;
    }

    $product = wc_get_product( get_the_ID() );

    return $product instanceof \WC_Product && $product->is_type( 'variable' );
  }

  /**
   * Render the swatches widget in place of the native variable add-to-cart block.
   *
   * Hooked to the `woocommerce_variable_add_to_cart` action when Elementor is not active.
   * Widget options are mapped from the addon settings.
   *
   * @return void
   */
  public function renderSingleProductSwatches(): void {
    $this->renderSwatchesWidget( $this->getSingleProductSettings(), '' );
  }

  /**
   * Map the addon settings to the widget settings array used by renderSwatchesWidget().
   *
   * @return array Widget settings.
   */
  private function getSingleProductSettings(): array {
    $yesNo = function ( $key, $default = true ): string {
      return $this->getSetting( $key, $default ) ? 'yes' : '';
    };

    return array(
      'layout'                => (string) $this->getSetting( 'layout', 'horizontal' ),
      'show_summary'          => $yesNo( 'show_summary' ),
      'summary_layout'        => (string) $this->getSetting( 'summary_layout', 'bar' ),
      'show_attribute_labels' => $yesNo( 'show_attribute_labels' ),
      'show_option_labels'    => $yesNo( 'show_option_labels' ),
      'show_images'           => $yesNo( 'show_images' ),
      'show_price'            => $yesNo( 'show_price' ),
      'show_stock'            => $yesNo( 'show_stock' ),
      'show_stock_qty'        => $yesNo( 'show_stock_qty' ),
      'hide_native_selects'   => $yesNo( 'hide_native_selects', false ),
      'show_cart'             => $yesNo( 'show_cart' ),
      'cart_layout'           => (string) $this->getSetting( 'cart_layout', 'row' ),
      'show_quantity'         => $yesNo( 'show_quantity' ),
      'quantity_style'        => (string) $this->getSetting( 'quantity_style', 'box' ),
      'show_quantity_buttons' => $yesNo( 'show_quantity_buttons' ),
      'cart_button_text'      => (string) $this->getSetting( 'cart_button_text', esc_html__( 'Add to cart', 'jetexir' ) ),
      'hide_native_cart'      => $yesNo( 'hide_native_cart', false ),
    );
  }

  /**
   * Register swatch image fields, save hooks, and admin columns
   * for every WooCommerce product attribute taxonomy (pa_*).
   *
   * @return void
   */
  public function registerAttributeTermFields(): void {
    if ( ! function_exists( 'wc_get_attribute_taxonomies' ) || ! function_exists( 'wc_attribute_taxonomy_name' ) ) {
      return;
    }

    $attributes = wc_get_attribute_taxonomies();
    if ( empty( $attributes ) ) {
      return;
    }

    foreach ( $attributes as $attribute ) {
      $taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );

      add_action( $taxonomy . '_add_form_fields', [ $this, 'addTermImageField' ] );
      add_action( $taxonomy . '_edit_form_fields', [ $this, 'editTermImageField' ], 10, 2 );
      add_action( 'created_' . $taxonomy, [ $this, 'saveTermSwatch' ] );
      add_action( 'edited_' . $taxonomy, [ $this, 'saveTermSwatch' ] );

      add_filter( 'manage_edit-' . $taxonomy . '_columns', [ $this, 'termImageColumn' ] );
      add_filter( 'manage_' . $taxonomy . '_custom_column', [ $this, 'termImageColumnContent' ], 10, 3 );
    }
  }

  /**
   * Print the swatch image field on the "add new attribute term" form.
   *
   * @param string $taxonomy Taxonomy slug.
   *
   * @return void
   */
  public function addTermImageField( $taxonomy ): void {
    wp_nonce_field( 'jetexir_vis_save_term_image', 'jetexir_vis_term_image_nonce' );
    ?>
    <div class="form-field jetexir-vis-term-image-field">
      <label><?php esc_html_e( 'Option image', 'jetexir' ); ?></label>
      <div class="jetexir-vis-media-field">
        <div class="jetexir-vis-admin-preview-wrap">
          <img class="jetexir-vis-admin-preview" src="" alt="" style="display:none;"/>
          <span class="jetexir-vis-admin-placeholder"><?php esc_html_e( 'No image', 'jetexir' ); ?></span>
        </div>
        <input type="hidden" class="jetexir-vis-image-id" name="jetexir_vis_term_image_id" value=""/>
        <p>
          <button type="button" class="button jetexir-vis-select-image"><?php esc_html_e( 'Select image', 'jetexir' ); ?></button>
          <button type="button" class="button-link-delete jetexir-vis-remove-image" style="display:none;"><?php esc_html_e( 'Remove image', 'jetexir' ); ?></button>
        </p>
      </div>
      <p class="description"><?php esc_html_e( 'This image is displayed in the product variation selection widget.', 'jetexir' ); ?></p>

      <div class="jetexir-vis-color-field">
        <label><?php esc_html_e( 'Option color', 'jetexir' ); ?></label>
        <input type="color" class="jetexir-vis-term-color" name="jetexir_vis_term_color" value="#873eff"/>
        <label class="jetexir-vis-color-none">
          <input type="checkbox" name="jetexir_vis_term_color_none" value="1"/>
          <?php esc_html_e( 'No color', 'jetexir' ); ?>
        </label>
        <span class="jetexir-vis-color-preview"></span>
      </div>
    </div>
    <?php
  }

  /**
   * Print the swatch image field on the "edit attribute term" form.
   *
   * @param \WP_Term $term Term object.
   * @param string $taxonomy Taxonomy slug.
   *
   * @return void
   */
  public function editTermImageField( $term, $taxonomy ): void {
    $image_id   = absint( get_term_meta( $term->term_id, self::TERM_IMAGE_META, true ) );
    $image_url  = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
    $term_color = sanitize_hex_color( (string) get_term_meta( $term->term_id, self::TERM_COLOR_META, true ) );
    wp_nonce_field( 'jetexir_vis_save_term_image', 'jetexir_vis_term_image_nonce' );
    ?>
    <tr class="form-field jetexir-vis-term-image-field">
      <th scope="row"><label><?php esc_html_e( 'Option image', 'jetexir' ); ?></label></th>
      <td>
        <div class="jetexir-vis-media-field">
          <div class="jetexir-vis-admin-preview-wrap">
            <img class="jetexir-vis-admin-preview" src="<?php echo esc_url( $image_url ); ?>"
                 alt="" <?php echo $image_url ? '' : 'style="display:none;"'; ?> />
            <span class="jetexir-vis-admin-placeholder" <?php echo $image_url ? 'style="display:none;"' : ''; ?>><?php esc_html_e( 'No image', 'jetexir' ); ?></span>
          </div>
          <input type="hidden" class="jetexir-vis-image-id" name="jetexir_vis_term_image_id"
                 value="<?php echo esc_attr( $image_id ); ?>"/>
          <p>
            <button type="button" class="button jetexir-vis-select-image"><?php esc_html_e( 'Change image', 'jetexir' ); ?></button>
            <button type="button"
                    class="button-link-delete jetexir-vis-remove-image" <?php echo $image_id ? '' : 'style="display:none;"'; ?>>
              <?php esc_html_e( 'Remove image', 'jetexir' ); ?>
            </button>
          </p>
        </div>
        <p class="description"><?php esc_html_e( 'If set, this image is used as the swatch for this attribute value.', 'jetexir' ); ?></p>

        <div class="jetexir-vis-color-field">
          <label><?php esc_html_e( 'Option color', 'jetexir' ); ?></label>
          <input type="color" class="jetexir-vis-term-color" name="jetexir_vis_term_color"
                 value="<?php echo esc_attr( $term_color ? $term_color : '#873eff' ); ?>"/>
          <label class="jetexir-vis-color-none">
            <input type="checkbox" name="jetexir_vis_term_color_none" value="1" <?php checked( ! $term_color ); ?>/>
            <?php esc_html_e( 'No color', 'jetexir' ); ?>
          </label>
        </div>
        <p class="description"><?php esc_html_e( 'Used as the swatch for this attribute value when no image is set.', 'jetexir' ); ?></p>
      </td>
    </tr>
    <?php
  }

  /**
   * Save (or delete) the term swatch image and color meta.
   *
   * Verifies the dedicated nonce and the term-management capability
   * (`manage_product_terms` or `manage_woocommerce`).
   *
   * @param int $term_id Term ID.
   *
   * @return void
   */
  public function saveTermSwatch( $term_id ): void {
    if ( ! isset( $_POST['jetexir_vis_term_image_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['jetexir_vis_term_image_nonce'] ) ), 'jetexir_vis_save_term_image' ) ) {
      return;
    }

    if ( ! current_user_can( 'manage_product_terms' ) && ! current_user_can( 'manage_woocommerce' ) ) {
      return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
    $image_id = isset( $_POST['jetexir_vis_term_image_id'] ) ? absint( $_POST['jetexir_vis_term_image_id'] ) : 0;

    if ( $image_id ) {
      update_term_meta( $term_id, self::TERM_IMAGE_META, $image_id );
    } else {
      delete_term_meta( $term_id, self::TERM_IMAGE_META );
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
    if ( isset( $_POST['jetexir_vis_term_color_none'] ) ) {
      delete_term_meta( $term_id, self::TERM_COLOR_META );

      return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
    $color = isset( $_POST['jetexir_vis_term_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['jetexir_vis_term_color'] ) ) : '';

    if ( $color ) {
      update_term_meta( $term_id, self::TERM_COLOR_META, $color );
    } else {
      delete_term_meta( $term_id, self::TERM_COLOR_META );
    }
  }

  /**
   * Add the swatch image column to the attribute term list table.
   *
   * @param array $columns Term list columns.
   *
   * @return array Term list columns.
   */
  public function termImageColumn( $columns ): array {
    $new = array();
    foreach ( $columns as $key => $label ) {
      if ( 'name' === $key ) {
        $new['jetexir_vis_image'] = esc_html__( 'Image', 'jetexir' );
      }
      $new[ $key ] = $label;
    }

    return $new;
  }

  /**
   * Render the swatch image column content for a term row.
   *
   * @param string $content Column content.
   * @param string $column_name Column name.
   * @param int $term_id Term ID.
   *
   * @return string Column content.
   */
  public function termImageColumnContent( $content, $column_name, $term_id ): string {
    if ( 'jetexir_vis_image' !== $column_name ) {
      return $content;
    }

    $image_id = absint( get_term_meta( $term_id, self::TERM_IMAGE_META, true ) );
    if ( ! $image_id ) {
      $color = sanitize_hex_color( (string) get_term_meta( $term_id, self::TERM_COLOR_META, true ) );

      if ( $color ) {
        return '<span style="display:block;width:44px;height:44px;border-radius:8px;background:' . esc_attr( $color ) . ';"></span>';
      }

      return '<span style="opacity:.45">—</span>';
    }

    return wp_get_attachment_image(
      $image_id,
      array( 44, 44 ),
      false,
      array(
        'style' => 'width:44px;height:44px;object-fit:cover;border-radius:8px;display:block;',
      )
    );
  }

  /**
   * Extend each available variation with stock text/quantity and swatch image data.
   *
   * Hooked to the `woocommerce_available_variation` filter.
   *
   * @param array $data Variation data.
   * @param \WC_Product_Variable $product Product object.
   * @param \WC_Product_Variation $variation Variation object.
   *
   * @return array Variation data.
   */
  public function extendAvailableVariationData( $data, $product, $variation ): array {
    $stock_qty = $variation->get_stock_quantity();
    $image_id = absint( $variation->get_image_id() );

    if ( ! $variation->is_in_stock() ) {
      $stock_text = esc_html__( 'Out of stock', 'jetexir' );
    } elseif ( $variation->managing_stock() && null !== $stock_qty ) {
      if ( $variation->backorders_allowed() && $stock_qty <= 0 ) {
        $stock_text = esc_html__( 'Available on backorder', 'jetexir' );
      } else {
        /* translators: %s: stock quantity. */
        $stock_text = sprintf( esc_html__( '%s in stock', 'jetexir' ), wc_format_localized_decimal( $stock_qty ) );
      }
    } else {
      $stock_text = esc_html__( 'In stock', 'jetexir' );
    }

    $data['jetexir_stock_quantity']   = null === $stock_qty ? null : (float) $stock_qty;
    $data['jetexir_stock_text']       = $stock_text;
    $data['jetexir_swatch_image_id']  = $image_id;
    $data['jetexir_swatch_image_url'] = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';

    return $data;
  }

  /**
   * Register the Elementor "Variation Image Swatches" widget.
   *
   * The widget class is only loaded when Elementor's Widget_Base exists,
   * registered under the "jetexir_variation_swatches" widget slug.
   *
   * @param mixed $widgets_manager Elementor widgets manager.
   *
   * @return void
   */
  public function registerElementorWidget( $widgets_manager ): void {
    if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
      return;
    }

    require_once JETEXIR_PLUGIN_PATH . '/inc/App/Product/ProductVariationImageSwatchesElementor.php';

    ProductVariationImageSwatchesElementor::$addon = $this;

    $widgets_manager->register( new ProductVariationImageSwatchesElementor() );
  }

  /**
   * Render the variation swatches widget output.
   *
   * @param array $settings Elementor widget settings.
   * @param string $widget_id Unique widget instance ID.
   *
   * @return void
   */
  public function renderSwatchesWidget( $settings, $widget_id = '' ): void {
    if ( ! function_exists( 'wc_get_product' ) ) {
      return;
    }

    global $product;
    if ( ! $product instanceof \WC_Product ) {
      $product = wc_get_product( get_the_ID() );
    }

    if ( ! $product || ! $product->is_type( 'variable' ) ) {
      if ( $this->isElementorEditMode() ) {
        $this->renderElementorDemoPreview( $settings, $widget_id );
      }

      return;
    }

    $variation_attributes = $product->get_variation_attributes();
    if ( empty( $variation_attributes ) ) {
      return;
    }

    $settings = wp_parse_args(
      $settings,
      array(
        'show_summary'          => 'yes',
        'show_attribute_labels' => 'yes',
        'show_images'           => 'yes',
        'show_price'            => 'yes',
        'show_stock'            => 'yes',
        'show_stock_qty'        => 'yes',
        'hide_native_selects'   => '',
        'layout'                => 'horizontal',
        'summary_layout'        => 'bar',
        'show_option_labels'    => 'yes',
        'show_cart'             => 'yes',
        'cart_layout'           => 'row',
        'show_quantity'         => 'yes',
        'quantity_style'        => 'box',
        'show_quantity_buttons' => 'yes',
        'cart_button_text'      => esc_html__( 'Add to cart', 'jetexir' ),
        'hide_native_cart'      => '',
      )
    );

    $fallback_images = count( $variation_attributes ) === 1 ? $this->singleAttributeVariationImageMap( $product, array_key_first( $variation_attributes ) ) : array();
    $variation_json  = $this->getLightVariationJson( $product );
    $base_price_html = $product->get_price_html();

    $allowed_layouts         = array( 'horizontal', 'vertical', 'circle', 'pill', 'tile' );
    $allowed_summary_layouts = array( 'bar', 'stacked', 'stats', 'pill', 'highlight' );
    $layout                  = in_array( $settings['layout'], $allowed_layouts, true ) ? $settings['layout'] : 'horizontal';
    $summary_layout          = in_array( $settings['summary_layout'], $allowed_summary_layouts, true ) ? $settings['summary_layout'] : 'bar';
    $allowed_cart_layouts    = array( 'row', 'stacked', 'split', 'compact', 'full' );
    $allowed_quantity_styles = array( 'box', 'pill', 'minimal' );
    $cart_layout             = in_array( $settings['cart_layout'], $allowed_cart_layouts, true ) ? $settings['cart_layout'] : 'row';
    $quantity_style          = in_array( $settings['quantity_style'], $allowed_quantity_styles, true ) ? $settings['quantity_style'] : 'box';
    $cart_button_text        = trim( (string) $settings['cart_button_text'] );
    if ( '' === $cart_button_text ) {
      $cart_button_text = $product->single_add_to_cart_text();
    }

    $wrapper_id = 'jetexir-vis-' . sanitize_html_class( $widget_id ? $widget_id : wp_unique_id() );
    ?>
    <div
        id="<?php echo esc_attr( $wrapper_id ); ?>"
        class="jetexir-vis-widget jetexir-vis-layout-<?php echo esc_attr( $layout ); ?>"
        data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
        data-show-price="<?php echo esc_attr( $settings['show_price'] ); ?>"
        data-show-stock="<?php echo esc_attr( $settings['show_stock'] ); ?>"
        data-show-stock-qty="<?php echo esc_attr( $settings['show_stock_qty'] ); ?>"
        data-hide-native="<?php echo esc_attr( $settings['hide_native_selects'] ); ?>"
        data-hide-native-cart="<?php echo esc_attr( $settings['hide_native_cart'] ); ?>"
        data-show-quantity="<?php echo esc_attr( $settings['show_quantity'] ); ?>"
        data-base-price-html="<?php echo esc_attr( $base_price_html ); ?>"
    >
      <?php if ( 'yes' === $settings['show_summary'] ) : ?>
        <div class="jetexir-vis-summary jetexir-vis-summary-<?php echo esc_attr( $summary_layout ); ?>" aria-live="polite">
          <div class="jetexir-vis-summary-chosen">
            <span class="jetexir-vis-summary-label"><?php esc_html_e( 'Your selection:', 'jetexir' ); ?></span>
            <span class="jetexir-vis-summary-value" data-vis-role="chosen"><?php esc_html_e( 'Nothing selected yet', 'jetexir' ); ?></span>
          </div>
          <div class="jetexir-vis-summary-meta">
            <?php if ( 'yes' === $settings['show_price'] ) : ?>
              <span class="jetexir-vis-summary-price"
                    data-vis-role="price"><?php echo wp_kses_post( $base_price_html ); ?></span>
            <?php endif; ?>
            <?php if ( 'yes' === $settings['show_stock'] ) : ?>
              <span class="jetexir-vis-summary-stock" data-vis-role="stock"><?php esc_html_e( 'Shown after completing the selection', 'jetexir' ); ?></span>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="jetexir-vis-groups">
        <?php foreach ( $variation_attributes as $attribute_name => $options ) :
          $input_name = 'attribute_' . sanitize_title( $attribute_name );
          $label      = wc_attribute_label( $attribute_name, $product );
          ?>
          <div class="jetexir-vis-group" data-attribute="<?php echo esc_attr( $input_name ); ?>"
               data-label="<?php echo esc_attr( $label ); ?>">
            <?php if ( 'yes' === $settings['show_attribute_labels'] ) : ?>
              <span class="jetexir-vis-group-title"><?php echo esc_html( $label ); ?></span>
            <?php endif; ?>
            <div class="jetexir-vis-options" role="group" aria-label="<?php echo esc_attr( $label ); ?>">
              <?php foreach ( $options as $option ) :
                $option_label = $this->getOptionLabel( $attribute_name, $option );
                $image_id     = $this->getTermOptionImageId( $attribute_name, $option );
                if ( ! $image_id && isset( $fallback_images[ $option ] ) ) {
                  $image_id = absint( $fallback_images[ $option ] );
                }
                $image_url    = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';
                $option_color = $this->getTermOptionColor( $attribute_name, $option );
                ?>
                <button
                    type="button"
                    class="jetexir-vis-option"
                    data-attribute="<?php echo esc_attr( $input_name ); ?>"
                    data-value="<?php echo esc_attr( $option ); ?>"
                    data-option-label="<?php echo esc_attr( $option_label ); ?>"
                    aria-pressed="false"
                    aria-disabled="false"
                >
                  <?php if ( 'yes' === $settings['show_images'] && $image_url ) : ?>
                    <img class="jetexir-vis-option-image" src="<?php echo esc_url( $image_url ); ?>"
                         alt="" loading="lazy"/>
                  <?php elseif ( 'yes' === $settings['show_images'] && ! empty( $option_color ) ) : ?>
                    <span class="jetexir-vis-option-image jetexir-vis-option-demo"
                          style="--jetexir-vis-demo-color:<?php echo esc_attr( $option_color ); ?>"
                          aria-hidden="true"></span>
                  <?php endif; ?>
                  <?php if ( 'yes' === $settings['show_option_labels'] ) : ?>
                    <span class="jetexir-vis-option-label"><?php echo esc_html( $option_label ); ?></span>
                  <?php endif; ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ( 'yes' === $settings['show_cart'] ) : ?>
        <div class="jetexir-vis-cart jetexir-vis-cart-<?php echo esc_attr( $cart_layout ); ?> jetexir-vis-qty-style-<?php echo esc_attr( $quantity_style ); ?>"
             data-vis-role="cart">
          <?php if ( 'yes' === $settings['show_quantity'] ) : ?>
            <div class="jetexir-vis-quantity" aria-label="<?php esc_attr_e( 'Product quantity', 'jetexir' ); ?>">
              <?php if ( 'yes' === $settings['show_quantity_buttons'] ) : ?>
                <button type="button" class="jetexir-vis-quantity-button" data-vis-qty-action="minus"
                        aria-label="<?php esc_attr_e( 'Decrease quantity', 'jetexir' ); ?>">−
                </button>
              <?php endif; ?>
              <input type="number" class="jetexir-vis-quantity-input" data-vis-role="qty" value="1" min="1"
                     step="1" inputmode="numeric" aria-label="<?php esc_attr_e( 'Quantity', 'jetexir' ); ?>"/>
              <?php if ( 'yes' === $settings['show_quantity_buttons'] ) : ?>
                <button type="button" class="jetexir-vis-quantity-button" data-vis-qty-action="plus"
                        aria-label="<?php esc_attr_e( 'Increase quantity', 'jetexir' ); ?>">+
                </button>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <button type="button" class="jetexir-vis-cart-button" data-vis-role="add-to-cart" disabled
                  aria-disabled="true"><?php echo esc_html( $cart_button_text ); ?></button>
        </div>
      <?php endif; ?>

      <?php $this->renderNativeVariationForm( $product ); ?>

      <script type="application/json"
              class="jetexir-vis-variation-json"><?php echo wp_json_encode( $variation_json, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
    </div>
    <?php
  }

  /**
   * Print the hidden native WooCommerce variations form used for syncing.
   *
   * @param \WC_Product_Variable $product Variable product object.
   *
   * @return void
   */
  private function renderNativeVariationForm( $product ): void {
    if ( ! $product instanceof \WC_Product_Variable || ! function_exists( 'wc_get_template' ) ) {
      return;
    }

    wp_enqueue_script( 'wc-add-to-cart-variation' );
    $get_variations       = count( $product->get_children() ) <= apply_filters( 'woocommerce_ajax_variation_threshold', 30, $product );
    $available_variations = $get_variations ? $product->get_available_variations() : false;
    ?>
    <div class="jetexir-vis-native-form-shell" aria-hidden="true">
      <?php
      wc_get_template(
        'single-product/add-to-cart/variable.php',
        array(
          'available_variations' => $available_variations,
          'attributes'           => $product->get_variation_attributes(),
          'selected_attributes'  => $product->get_default_attributes(),
        )
      );
      ?>
    </div>
    <?php
  }

  /**
   * Whether the current request runs inside the Elementor editor.
   *
   * @return bool
   */
  private function isElementorEditMode(): bool {
    return class_exists( '\Elementor\Plugin' )
      && isset( \Elementor\Plugin::$instance->editor )
      && \Elementor\Plugin::$instance->editor->is_edit_mode();
  }

  /**
   * Render an interactive demo preview of the widget inside the Elementor editor
   * when no variable product exists in the context.
   *
   * @param array $settings Elementor widget settings.
   * @param string $widget_id Unique widget instance ID.
   *
   * @return void
   */
  private function renderElementorDemoPreview( $settings, $widget_id = '' ): void {
    $settings = wp_parse_args(
      $settings,
      array(
        'show_summary'          => 'yes',
        'show_attribute_labels' => 'yes',
        'show_images'           => 'yes',
        'show_price'            => 'yes',
        'show_stock'            => 'yes',
        'show_stock_qty'        => 'yes',
        'hide_native_selects'   => '',
        'layout'                => 'horizontal',
        'summary_layout'        => 'bar',
        'show_option_labels'    => 'yes',
        'show_cart'             => 'yes',
        'cart_layout'           => 'row',
        'show_quantity'         => 'yes',
        'quantity_style'        => 'box',
        'show_quantity_buttons' => 'yes',
        'cart_button_text'      => esc_html__( 'Add to cart', 'jetexir' ),
        'hide_native_cart'      => '',
      )
    );

    $allowed_layouts         = array( 'horizontal', 'vertical', 'circle', 'pill', 'tile' );
    $allowed_summary_layouts = array( 'bar', 'stacked', 'stats', 'pill', 'highlight' );
    $layout                  = in_array( $settings['layout'], $allowed_layouts, true ) ? $settings['layout'] : 'horizontal';
    $summary_layout          = in_array( $settings['summary_layout'], $allowed_summary_layouts, true ) ? $settings['summary_layout'] : 'bar';
    $allowed_cart_layouts    = array( 'row', 'stacked', 'split', 'compact', 'full' );
    $allowed_quantity_styles = array( 'box', 'pill', 'minimal' );
    $cart_layout             = in_array( $settings['cart_layout'], $allowed_cart_layouts, true ) ? $settings['cart_layout'] : 'row';
    $quantity_style          = in_array( $settings['quantity_style'], $allowed_quantity_styles, true ) ? $settings['quantity_style'] : 'box';
    $cart_button_text        = trim( (string) $settings['cart_button_text'] );
    if ( '' === $cart_button_text ) {
      $cart_button_text = esc_html__( 'Add to cart', 'jetexir' );
    }
    $wrapper_id      = 'jetexir-vis-demo-' . sanitize_html_class( $widget_id ? $widget_id : wp_unique_id() );
    /* translators: %s: sample price amount. */
    $base_price_html = '<span class="price"><span class="woocommerce-Price-amount amount">1,980,000&nbsp;<span class="woocommerce-Price-currencySymbol">' . esc_html__( 'Toman', 'jetexir' ) . '</span></span></span>';

    $groups = array(
      array(
        'key'     => 'attribute_pa_color',
        'label'   => esc_html__( 'Color', 'jetexir' ),
        'options' => array(
          array( 'value' => 'red', 'label' => esc_html__( 'Red', 'jetexir' ), 'color' => '#e34b4b' ),
          array( 'value' => 'blue', 'label' => esc_html__( 'Blue', 'jetexir' ), 'color' => '#4b75e3' ),
          array( 'value' => 'black', 'label' => esc_html__( 'Black', 'jetexir' ), 'color' => '#262626' ),
        ),
      ),
      array(
        'key'     => 'attribute_pa_size',
        'label'   => esc_html__( 'Size', 'jetexir' ),
        'options' => array(
          array( 'value' => 's', 'label' => esc_html__( 'Small', 'jetexir' ), 'color' => '#e8e8e8' ),
          array( 'value' => 'm', 'label' => esc_html__( 'Medium', 'jetexir' ), 'color' => '#d2d2d2' ),
          array( 'value' => 'l', 'label' => esc_html__( 'Large', 'jetexir' ), 'color' => '#bcbcbc' ),
        ),
      ),
    );

    $variations = array();
    foreach ( array( 'red', 'blue', 'black' ) as $color ) {
      foreach ( array( 's', 'm', 'l' ) as $size ) {
        $qty = ( 'red' === $color && 'm' === $size ) ? 7 : 12;
        /* translators: %d: stock quantity. */
        $variations[] = array(
          'attributes'              => array( 'attribute_pa_color' => $color, 'attribute_pa_size' => $size ),
          'variation_id'            => 9000 + count( $variations ),
          'variation_is_active'     => true,
          'is_in_stock'             => true,
          'is_purchasable'          => true,
          'is_sold_individually'    => 'no',
          'min_qty'                 => 1,
          'max_qty'                 => $qty,
          'price_html'              => $base_price_html,
          'jetexir_stock_quantity'  => $qty,
          'jetexir_stock_text'      => sprintf( esc_html__( '%d in stock', 'jetexir' ), $qty ),
        );
      }
    }
    ?>
    <div class="jetexir-vis-editor-preview-note"><?php esc_html_e( 'Elementor live preview — sample data', 'jetexir' ); ?></div>
    <div
        id="<?php echo esc_attr( $wrapper_id ); ?>"
        class="jetexir-vis-widget jetexir-vis-editor-demo jetexir-vis-layout-<?php echo esc_attr( $layout ); ?>"
        data-product-id="0"
        data-editor-demo="yes"
        data-show-price="<?php echo esc_attr( $settings['show_price'] ); ?>"
        data-show-stock="<?php echo esc_attr( $settings['show_stock'] ); ?>"
        data-show-stock-qty="<?php echo esc_attr( $settings['show_stock_qty'] ); ?>"
        data-hide-native=""
        data-hide-native-cart=""
        data-show-quantity="<?php echo esc_attr( $settings['show_quantity'] ); ?>"
        data-base-price-html="<?php echo esc_attr( $base_price_html ); ?>"
    >
      <?php if ( 'yes' === $settings['show_summary'] ) : ?>
        <div class="jetexir-vis-summary jetexir-vis-summary-<?php echo esc_attr( $summary_layout ); ?>" aria-live="polite">
          <div class="jetexir-vis-summary-chosen">
            <span class="jetexir-vis-summary-label"><?php esc_html_e( 'Your selection:', 'jetexir' ); ?></span>
            <span class="jetexir-vis-summary-value" data-vis-role="chosen"><?php esc_html_e( 'Color: Red · Size: Medium', 'jetexir' ); ?></span>
          </div>
          <div class="jetexir-vis-summary-meta">
            <?php if ( 'yes' === $settings['show_price'] ) : ?>
              <span class="jetexir-vis-summary-price"
                    data-vis-role="price"><?php echo wp_kses_post( $base_price_html ); ?></span>
            <?php endif; ?>
            <?php if ( 'yes' === $settings['show_stock'] ) : ?>
              <span class="jetexir-vis-summary-stock"
                    data-vis-role="stock"><?php echo 'yes' === $settings['show_stock_qty'] ? esc_html__( 'In stock: 7', 'jetexir' ) : esc_html__( 'In stock', 'jetexir' ); ?></span>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="jetexir-vis-groups">
        <?php foreach ( $groups as $group_index => $group ) : ?>
          <div class="jetexir-vis-group" data-attribute="<?php echo esc_attr( $group['key'] ); ?>"
               data-label="<?php echo esc_attr( $group['label'] ); ?>">
            <?php if ( 'yes' === $settings['show_attribute_labels'] ) : ?>
              <span class="jetexir-vis-group-title"><?php echo esc_html( $group['label'] ); ?></span>
            <?php endif; ?>
            <div class="jetexir-vis-options" role="group" aria-label="<?php echo esc_attr( $group['label'] ); ?>">
              <?php foreach ( $group['options'] as $option_index => $option ) :
                $is_active = ( 0 === $group_index && 0 === $option_index ) || ( 1 === $group_index && 1 === $option_index );
                ?>
                <button
                    type="button"
                    class="jetexir-vis-option<?php echo $is_active ? ' jetexir-vis-active' : ''; ?>"
                    data-attribute="<?php echo esc_attr( $group['key'] ); ?>"
                    data-value="<?php echo esc_attr( $option['value'] ); ?>"
                    data-option-label="<?php echo esc_attr( $option['label'] ); ?>"
                    aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>"
                    aria-disabled="false"
                >
                  <?php if ( 'yes' === $settings['show_images'] ) : ?>
                    <span class="jetexir-vis-option-image jetexir-vis-option-demo"
                          style="--jetexir-vis-demo-color:<?php echo esc_attr( $option['color'] ); ?>"
                          aria-hidden="true"></span>
                  <?php endif; ?>
                  <?php if ( 'yes' === $settings['show_option_labels'] ) : ?>
                    <span class="jetexir-vis-option-label"><?php echo esc_html( $option['label'] ); ?></span>
                  <?php endif; ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if ( 'yes' === $settings['show_cart'] ) : ?>
        <div class="jetexir-vis-cart jetexir-vis-cart-<?php echo esc_attr( $cart_layout ); ?> jetexir-vis-qty-style-<?php echo esc_attr( $quantity_style ); ?>"
             data-vis-role="cart">
          <?php if ( 'yes' === $settings['show_quantity'] ) : ?>
            <div class="jetexir-vis-quantity" aria-label="<?php esc_attr_e( 'Product quantity', 'jetexir' ); ?>">
              <?php if ( 'yes' === $settings['show_quantity_buttons'] ) : ?>
                <button type="button" class="jetexir-vis-quantity-button" data-vis-qty-action="minus"
                        aria-label="<?php esc_attr_e( 'Decrease quantity', 'jetexir' ); ?>">−
                </button><?php endif; ?>
              <input type="number" class="jetexir-vis-quantity-input" data-vis-role="qty" value="1" min="1"
                     max="7" step="1" inputmode="numeric" aria-label="<?php esc_attr_e( 'Quantity', 'jetexir' ); ?>"/>
              <?php if ( 'yes' === $settings['show_quantity_buttons'] ) : ?>
                <button type="button" class="jetexir-vis-quantity-button" data-vis-qty-action="plus"
                        aria-label="<?php esc_attr_e( 'Increase quantity', 'jetexir' ); ?>">+
                </button><?php endif; ?>
            </div>
          <?php endif; ?>
          <button type="button" class="jetexir-vis-cart-button" data-vis-role="add-to-cart"
                  aria-disabled="false"><?php echo esc_html( $cart_button_text ); ?></button>
        </div>
      <?php endif; ?>
      <script type="application/json"
              class="jetexir-vis-variation-json"><?php echo wp_json_encode( $variations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
    </div>
    <?php
  }

  /**
   * Get the display label of a variation option value.
   *
   * @param string $attribute_name Attribute taxonomy name.
   * @param string $option Option slug.
   *
   * @return string Option label.
   */
  private function getOptionLabel( $attribute_name, $option ): string {
    if ( taxonomy_exists( $attribute_name ) ) {
      $term = get_term_by( 'slug', $option, $attribute_name );
      if ( $term && ! is_wp_error( $term ) ) {
        return apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute_name, null );
      }
    }

    return apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute_name, null );
  }

  /**
   * Get the term swatch image ID of a variation option value.
   *
   * @param string $attribute_name Attribute taxonomy name.
   * @param string $option Option slug.
   *
   * @return int Attachment ID, or 0 when not set.
   */
  private function getTermOptionImageId( $attribute_name, $option ): int {
    if ( ! taxonomy_exists( $attribute_name ) ) {
      return 0;
    }

    $term = get_term_by( 'slug', $option, $attribute_name );
    if ( ! $term || is_wp_error( $term ) ) {
      return 0;
    }

    return absint( get_term_meta( $term->term_id, self::TERM_IMAGE_META, true ) );
  }

  /**
   * Get the term swatch solid color of a variation option value.
   *
   * @param string $attribute_name Attribute taxonomy name.
   * @param string $option Option slug.
   *
   * @return string Hex color, or empty string when not set.
   */
  private function getTermOptionColor( $attribute_name, $option ): string {
    if ( ! taxonomy_exists( $attribute_name ) ) {
      return '';
    }

    $term = get_term_by( 'slug', $option, $attribute_name );
    if ( ! $term || is_wp_error( $term ) ) {
      return '';
    }

    $color = sanitize_hex_color( (string) get_term_meta( $term->term_id, self::TERM_COLOR_META, true ) );

    return $color ? $color : '';
  }

  /**
   * Map single-attribute variation values to their swatch image IDs
   * (falls back to the variation image itself).
   *
   * @param \WC_Product_Variable $product Variable product object.
   * @param string $attribute_name Attribute taxonomy name.
   *
   * @return array Value to attachment-ID map.
   */
  private function singleAttributeVariationImageMap( $product, $attribute_name ): array {
    $map = array();
    foreach ( $product->get_children() as $variation_id ) {
      $variation = wc_get_product( $variation_id );
      if ( ! $variation instanceof \WC_Product_Variation ) {
        continue;
      }

      $attrs = $variation->get_attributes();
      $key   = sanitize_title( $attribute_name );
      $value = isset( $attrs[ $key ] ) ? (string) $attrs[ $key ] : '';
      if ( '' === $value || isset( $map[ $value ] ) ) {
        continue;
      }

      $image_id = absint( $variation->get_image_id() );
      if ( $image_id ) {
        $map[ $value ] = $image_id;
      }
    }

    return $map;
  }

  /**
   * Get a lightweight JSON representation of the product variations
   * for client-side availability/summary logic.
   *
   * Returns an empty array above the WooCommerce AJAX variation threshold;
   * the native form then supplies found_variation events instead.
   *
   * @param \WC_Product_Variable $product Variable product object.
   *
   * @return array Variations rows.
   */
  private function getLightVariationJson( $product ): array {
    $children  = $product->get_children();
    $threshold = apply_filters( 'woocommerce_ajax_variation_threshold', 30, $product );

    // Keep the widget light on products with many variations; WooCommerce's own form
    // will still supply found_variation events and the summary remains fully functional.
    if ( count( $children ) > (int) $threshold ) {
      return array();
    }

    $rows = array();
    foreach ( $product->get_available_variations() as $variation ) {
      $rows[] = array(
        'attributes'               => isset( $variation['attributes'] ) ? $variation['attributes'] : array(),
        'variation_id'             => isset( $variation['variation_id'] ) ? absint( $variation['variation_id'] ) : 0,
        'variation_is_active'      => isset( $variation['variation_is_active'] ) ? (bool) $variation['variation_is_active'] : true,
        'is_in_stock'              => isset( $variation['is_in_stock'] ) ? (bool) $variation['is_in_stock'] : false,
        'is_purchasable'           => isset( $variation['is_purchasable'] ) ? (bool) $variation['is_purchasable'] : true,
        'is_sold_individually'     => isset( $variation['is_sold_individually'] ) ? $variation['is_sold_individually'] : 'no',
        'min_qty'                  => isset( $variation['min_qty'] ) ? $variation['min_qty'] : 1,
        'max_qty'                  => isset( $variation['max_qty'] ) ? $variation['max_qty'] : '',
        'price_html'               => isset( $variation['price_html'] ) ? $variation['price_html'] : '',
        'jetexir_stock_quantity'   => array_key_exists( 'jetexir_stock_quantity', $variation ) ? $variation['jetexir_stock_quantity'] : null,
        'jetexir_stock_text'       => isset( $variation['jetexir_stock_text'] ) ? $variation['jetexir_stock_text'] : '',
        'jetexir_swatch_image_url' => isset( $variation['jetexir_swatch_image_url'] ) ? $variation['jetexir_swatch_image_url'] : '',
      );
    }

    return $rows;
  }

  /**
   * Inline admin styles for the media picker fields.
   *
   * @return string CSS.
   */
  private function adminCss(): string {
    return '
		.jetexir-vis-media-field{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:6px}
		.jetexir-vis-color-field{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:6px}
		.jetexir-vis-color-field .jetexir-vis-term-color{width:48px;height:32px;padding:2px;border:1px solid #c3c4c7;border-radius:6px;background:#fff;cursor:pointer}
		.jetexir-vis-color-field .jetexir-vis-color-none{display:inline-flex;align-items:center;gap:4px}
		.jetexir-vis-color-field .jetexir-vis-color-preview{width:24px;height:24px;border-radius:50%;border:1px solid #c3c4c7;display:none}
		.jetexir-vis-admin-preview-wrap{width:96px;height:96px;border:1px dashed #c3c4c7;border-radius:12px;background:#f6f7f7;display:flex;align-items:center;justify-content:center;overflow:hidden}
		.jetexir-vis-admin-preview{width:100%;height:100%;object-fit:cover;display:block}
		.jetexir-vis-admin-placeholder{font-size:12px;color:#777;text-align:center;padding:8px}
		.column-jetexir_vis_image{width:70px}
		';
  }

  /**
   * Inline admin script wiring the media picker select/remove actions.
   *
   * @return string JavaScript.
   */
  private function adminJs(): string {
    return <<<'JS'
(function($){
	'use strict';

	var loc = window.JetexirVisAdmin || {};

	$(document).on('click', '.jetexir-vis-select-image', function(e){
		e.preventDefault();
		var $field = $(this).closest('.jetexir-vis-media-field');
		var frame = wp.media({
			title: loc.selectImageTitle || '',
			button: { text: loc.useImageButton || '' },
			library: { type: 'image' },
			multiple: false
		});

		frame.on('select', function(){
			var attachment = frame.state().get('selection').first().toJSON();
			var url = attachment.url;
			if (attachment.sizes && attachment.sizes.thumbnail) {
				url = attachment.sizes.thumbnail.url;
			}
			$field.find('.jetexir-vis-image-id').val(attachment.id).trigger('change');
			$field.find('.jetexir-vis-admin-preview').attr('src', url).show();
			$field.find('.jetexir-vis-admin-placeholder').hide();
			$field.find('.jetexir-vis-remove-image').show();
		});

		frame.open();
	});

	$(document).on('click', '.jetexir-vis-remove-image', function(e){
		e.preventDefault();
		var $field = $(this).closest('.jetexir-vis-media-field');
		$field.find('.jetexir-vis-image-id').val('').trigger('change');
		$field.find('.jetexir-vis-admin-preview').attr('src', '').hide();
		$field.find('.jetexir-vis-admin-placeholder').show();
		$(this).hide();
	});
})(jQuery);
JS;
  }

  /**
   * Add the addon settings section to the admin Product tab.
   *
   * Hooked to the `jetexir_product_settings_sections` filter.
   *
   * @param array $sections Admin sections.
   *
   * @return array Admin sections.
   */
  public function addSectionSettings( $sections ): array {
    $sections[ $this->addonID ] = array(
      'title'        => esc_html__( 'Variation Image Swatches', 'jetexir' ),
      'desc'         => esc_html__( 'Adds images to attribute terms and variations, plus clickable variation swatches.', 'jetexir' ),
      'settings_key' => $this->addonID,
      'settings'     => array(
        'jetexir_vis_start_grid'        => array(
          'title' => esc_html__( 'Single product', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'single_product_swatches'       => array(
          'id'       => 'single_product_swatches',
          'title'    => esc_html__( 'Swatches on product page', 'jetexir' ),
          'desc'     => esc_html__( 'Replace the native variable-product form with the swatches UI on single product pages. Used when Elementor is not active; the Elementor widget ignores this option.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'layout'                    => array(
          'id'       => 'layout',
          'title'    => esc_html__( 'Options layout', 'jetexir' ),
          'type'     => 'select',
          'options'  => array(
            'horizontal' => esc_html__( 'Horizontal card', 'jetexir' ),
            'vertical'   => esc_html__( 'Vertical card', 'jetexir' ),
            'circle'     => esc_html__( 'Circular image', 'jetexir' ),
            'pill'       => esc_html__( 'Compact pill', 'jetexir' ),
            'tile'       => esc_html__( 'Image tile', 'jetexir' ),
          ),
          'default'  => 'horizontal',
          'sanitize' => 'text'
        ),
        'jetexir_vis_end_grid'          => array(
          'type' => 'endgrid',
        ),

        'jetexir_vis_summary_start_grid' => array(
          'title' => esc_html__( 'Selection summary', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'show_summary'               => array(
          'id'       => 'show_summary',
          'title'    => esc_html__( 'Show summary box', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'summary_layout'             => array(
          'id'       => 'summary_layout',
          'title'    => esc_html__( 'Summary layout', 'jetexir' ),
          'type'     => 'select',
          'options'  => array(
            'bar'       => esc_html__( 'Horizontal bar', 'jetexir' ),
            'stacked'   => esc_html__( 'Stacked card', 'jetexir' ),
            'stats'     => esc_html__( 'Three-column stats', 'jetexir' ),
            'pill'      => esc_html__( 'Compact pill', 'jetexir' ),
            'highlight' => esc_html__( 'Highlight card', 'jetexir' ),
          ),
          'default'  => 'bar',
          'sanitize' => 'text'
        ),
        'show_attribute_labels'      => array(
          'id'       => 'show_attribute_labels',
          'title'    => esc_html__( 'Show attribute label', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'show_option_labels'         => array(
          'id'       => 'show_option_labels',
          'title'    => esc_html__( 'Show option names', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'show_images'                => array(
          'id'       => 'show_images',
          'title'    => esc_html__( 'Show option images', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'show_price'                 => array(
          'id'       => 'show_price',
          'title'    => esc_html__( 'Show price', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'show_stock'                 => array(
          'id'       => 'show_stock',
          'title'    => esc_html__( 'Show stock', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'show_stock_qty'             => array(
          'id'       => 'show_stock_qty',
          'title'    => esc_html__( 'Show exact stock quantity', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'jetexir_vis_summary_end_grid'   => array(
          'type' => 'endgrid',
        ),

        'jetexir_vis_cart_start_grid'    => array(
          'title' => esc_html__( 'Add to cart & quantity', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'show_cart'                  => array(
          'id'       => 'show_cart',
          'title'    => esc_html__( 'Show add to cart button', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'cart_layout'                => array(
          'id'       => 'cart_layout',
          'title'    => esc_html__( 'Button & quantity layout', 'jetexir' ),
          'type'     => 'select',
          'options'  => array(
            'row'     => esc_html__( 'Classic row', 'jetexir' ),
            'stacked' => esc_html__( 'Stacked', 'jetexir' ),
            'split'   => esc_html__( 'Split', 'jetexir' ),
            'compact' => esc_html__( 'Compact pill', 'jetexir' ),
            'full'    => esc_html__( 'Full width', 'jetexir' ),
          ),
          'default'  => 'row',
          'sanitize' => 'text'
        ),
        'show_quantity'              => array(
          'id'       => 'show_quantity',
          'title'    => esc_html__( 'Show quantity', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'quantity_style'             => array(
          'id'       => 'quantity_style',
          'title'    => esc_html__( 'Quantity style', 'jetexir' ),
          'type'     => 'select',
          'options'  => array(
            'box'     => esc_html__( 'Standard box', 'jetexir' ),
            'pill'    => esc_html__( 'Pill', 'jetexir' ),
            'minimal' => esc_html__( 'Minimal separate', 'jetexir' ),
          ),
          'default'  => 'box',
          'sanitize' => 'text'
        ),
        'show_quantity_buttons'      => array(
          'id'       => 'show_quantity_buttons',
          'title'    => esc_html__( 'Show + and − buttons', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'hide_native_selects'        => array(
          'id'       => 'hide_native_selects',
          'title'    => esc_html__( 'Hide default WooCommerce dropdown', 'jetexir' ),
          'desc'     => esc_html__( 'The native selects are hidden while WooCommerce variation and add-to-cart logic stays active.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => false,
          'sanitize' => 'bool'
        ),
        'hide_native_cart'           => array(
          'id'       => 'hide_native_cart',
          'title'    => esc_html__( 'Hide default WooCommerce cart UI', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => false,
          'sanitize' => 'bool'
        ),
        'cart_button_text'           => array(
          'id'          => 'cart_button_text',
          'title'       => esc_html__( 'Button text', 'jetexir' ),
          'type'        => 'text',
          'default'     => esc_html__( 'Add to cart', 'jetexir' ),
          'placeholder' => esc_html__( 'Add to cart', 'jetexir' ),
          'sanitize'    => 'text'
        ),
        'jetexir_vis_cart_end_grid'      => array(
          'type' => 'endgrid',
        ),
      )
    );

    return $sections;
  }

  /**
   * Get the addon information.
   *
   * Requires WooCommerce. When Elementor is active the widget version loads;
   * otherwise the swatches render through WooCommerce hooks on single product pages.
   *
   * @return array Addon title, description, tags, category, icon, requirements, and more info link.
   */
  public function info(): array {
    $icon = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <g id="Edit / Swatches_Palette"> <path id="Vector" d="M6.5 21H20.4706C20.763 21 21.0002 20.7631 21.0002 20.4707L21 14.5293M7.98047 20.6713L20.6421 14.7671C20.9071 14.6435 21.0217 14.3285 20.8981 14.0635L18.3872 8.6792C18.2636 8.41421 17.9486 8.29914 17.6836 8.42271L12.0303 11.0591M9.88182 18.4048C9.38152 20.2719 7.46235 21.38 5.59521 20.8797C3.72808 20.3794 2.61982 18.4604 3.12011 16.5933L6.73596 3.09863C6.81163 2.81621 7.10168 2.64855 7.3841 2.72422L13.1231 4.26171C13.4055 4.33738 13.5731 4.6276 13.4974 4.91002L9.88182 18.4048ZM6.5 17.6001H6.502L6.50195 17.6021L6.5 17.6021V17.6001Z" stroke="#873eff" stroke-width="1.56" stroke-linecap="round" stroke-linejoin="round"></path> </g> </g></svg>';

    return array(
      'id'               => $this->addonID,
      'title'            => esc_html__( 'Variation Image Swatches', 'jetexir' ),
      'desc'             => esc_html__( 'Adds images to attribute terms and variations, plus clickable variation swatches with live price/stock summary. Works standalone on product pages and via an Elementor widget when Elementor is active.', 'jetexir' ),
      'tags'             => [ esc_html__( 'Product', 'jetexir' ), esc_html__( 'Elementor', 'jetexir' ) ],
      'cat'              => 'product',
      'icon'             => $icon,
      'more_info_link'   => '{jetexir_website}/addons/variation-image-swatches',
      'settings_key'     => $this->addonID,
      'requires_plugins' => array(
        'woocommerce/woocommerce.php' => array(
          'function_check' => 'WC'
        ),
      ),
    );
  }
}
