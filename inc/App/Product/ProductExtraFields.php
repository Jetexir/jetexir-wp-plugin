<?php

namespace Jetexir\App\Product;

use Jetexir\Addons\Addon;
use Jetexir\AppHelper\DataTableUI;
use Jetexir\Helper\{Assets, HTML, Notice, Number, Param, Sanitizing, Templates};
use Jetexir\Interfaces\AddonInterface;
use Jetexir\Providers\UI\DataTableUI as ProviderDataTableUI;

/**
 * Product Extra Fields addon
 *
 * Lets admins define extra meta fields (Title, Required, Type, Choices with
 * label + price) through a Data Table, renders them on the product page,
 * stores the selections as cart item metadata, adjusts the cart item price
 * and persists the selections into order item meta.
 *
 * Identifier template: classes `jetexir-pex-<class-name>`,
 * data table id `product_extra_fields`, cart item key `_jetexir_pex`.
 *
 * @package Jetexir\App\Product
 */
class ProductExtraFields extends Addon implements AddonInterface {
  /**
   * Unique addon identifier.
   *
   * @var string
   */
  public string $addonID = 'product-extra-fields';

  /**
   * Admin tab the addon settings belong to.
   *
   * @var string
   */
  public string $currentTab = 'product';

  /**
   * Admin section slug used by the data table and notices.
   *
   * @var string
   */
  public string $currentSection = 'product-extra-fields';
  public string $icon = '<svg xmlns="http://www.w3.org/2000/svg" width="256" height="256" fill="#873eff" stroke="#873eff" stroke-width=".648" viewBox="0 0 24 24"><path d="M22 6H2a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h20a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1zm0 4H2V7h20v3h.001M22 17H2a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h20a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1zm0 4H2v-3h20v3h.001M10 14v1H2v-1zM2 3h8v1H2z"/></svg>';

  /**
   * Cart item data key holding the selected extras.
   *
   * @var string
   */
  private const CART_ITEM_KEY = '_jetexir_pex';

  /**
   * Settings option key holding the data table rows.
   *
   * @var string
   */
  private const DATA_KEY = 'extra_fields_data';

  /**
   * Register the addon WordPress/WooCommerce hooks.
   *
   * @return void
   */
  public function initAction(): void {
    // Admin: data table CRUD actions.
    add_action( 'jetexir_data_table_ui_product_extra_fields_action', [ $this, 'dataTableActions' ], 10, 2 );

    // Frontend: render extras on the product page.
    add_action( 'template_redirect', [ $this, 'templateRedirectAction' ] );

    // Cart: validate, capture, price and display the selections.
    // The validation and capture hooks only matter while the fields are
    // rendered on the product page.
    if ( $this->getSetting( 'display_on_product', true ) ) {
      add_filter( 'woocommerce_add_to_cart_validation', [ $this, 'validateAddToCart' ], 10, 3 );
      add_filter( 'woocommerce_add_cart_item_data', [ $this, 'addCartItemData' ], 10, 3 );
    }
    add_action( 'woocommerce_before_calculate_totals', [ $this, 'calculateTotals' ], 10, 1 );
    add_filter( 'woocommerce_get_item_data', [ $this, 'displayInCart' ], 10, 2 );
    add_action( 'woocommerce_checkout_create_order_line_item', [ $this, 'addOrderItemMeta' ], 10, 4 );
  }

  /**
   * Register the product page rendering hooks.
   *
   * @return void
   */
  public function templateRedirectAction(): void {
    if ( is_admin() || is_feed() || ! $this->getSetting( 'display_on_product', true ) ) {
      return;
    }

    if ( ! wc_get_product( get_the_ID() ) instanceof \WC_Product ) {
      return;
    }

    $hook = $this->getSetting( 'display_position', 'before' ) === 'after'
      ? 'woocommerce_after_add_to_cart_button'
      : 'woocommerce_before_add_to_cart_button';

    add_action( $hook, [ $this, 'renderProductExtraFields' ] );

    $pluginVersion = Assets::getVersion();
    $debugName     = JETEXIR_DEBUG_MODE ? '' : '.min';

    wp_enqueue_style( JETEXIR_PLUGIN_KEY . '-product-extra-fields-style',
      Assets::url( 'css/product-extra-fields' . $debugName . '.css' ),
      false, $pluginVersion );
  }

  /**
   * Print the extras fields on the product page.
   *
   * @return void
   */
  public function renderProductExtraFields(): void {
    $rows = $this->getActiveRows();

    if ( empty( $rows ) ) {
      return;
    }

    $rows = $this->filterRowsByProductCategories( $rows, get_the_ID() );

    if ( empty( $rows ) ) {
      return;
    }

    echo '<div class="jetexir-pex-groups">';

    foreach ( $rows as $row ) {
      $key     = $row['meta_key'];
      $type    = $row['type'];
      $choices = $row['choices'];
      ?>
      <div class="jetexir-pex-group">
        <div
          class="jetexir-pex-title"><?php echo esc_html( $row['title'] ); ?><?php echo $row['required'] ? ' <span class="required">*</span>' : ''; ?></div>

        <?php if ( $type === 'select' ) : ?>
          <select name="<?php echo esc_attr( JETEXIR_INPUT_PREFIX . "pex[{$key}]" ); ?>"
                  class="jetexir-pex-field" <?php echo $row['required'] ? 'required' : ''; ?>>
            <option value=""><?php esc_html_e( 'Choose an option', 'jetexir' ); ?></option>
            <?php foreach ( $choices as $choice ) : ?>
              <option
                value="<?php echo esc_attr( $choice['label'] ); ?>"><?php echo esc_html( $this->choiceLabel( $choice ) ); ?></option>
            <?php endforeach; ?>
          </select>
        <?php elseif ( $type === 'checkbox' ) : ?>
          <?php foreach ( $choices as $choice ) : ?>
            <label class="jetexir-pex-choice">
              <input type="checkbox"
                     name="<?php echo esc_attr( JETEXIR_INPUT_PREFIX . "pex[{$key}][]" ); ?>"
                     value="<?php echo esc_attr( $choice['label'] ); ?>"/>
              <span><?php echo esc_html( $this->choiceLabel( $choice ) ); ?></span>
            </label>
          <?php endforeach; ?>
        <?php elseif ( $type === 'radio' ) : ?>
          <?php foreach ( $choices as $choice ) : ?>
            <label class="jetexir-pex-choice">
              <input type="radio"
                     name="<?php echo esc_attr( JETEXIR_INPUT_PREFIX . "pex[{$key}]" ); ?>"
                     value="<?php echo esc_attr( $choice['label'] ); ?>"
                <?php echo $row['required'] ? 'required' : ''; ?>/>
              <span><?php echo esc_html( $this->choiceLabel( $choice ) ); ?></span>
            </label>
          <?php endforeach; ?>
        <?php else : ?>
          <?php $textPrice = isset( $row['text_price'] ) ? (float) $row['text_price'] : 0.0; ?>
          <div class="jetexir-pex-text-wrap">
            <input type="text" class="jetexir-pex-field jetexir-pex-field--text"
                   name="<?php echo esc_attr( JETEXIR_INPUT_PREFIX . "pex[{$key}]" ); ?>" <?php echo $row['required'] ? 'required' : ''; ?>/>
            <?php if ( $textPrice > 0 ) : ?>
              <span class="jetexir-pex-price"><?php echo wp_kses_post( wc_price( $textPrice ) ); ?></span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php
    }

    echo '</div>';
  }

  /**
   * Build a choice display label including its price when set.
   *
   * @param array $choice Choice data (label, price).
   *
   * @return string Display label.
   */
  private function choiceLabel( $choice ): string {
    $price = isset( $choice['price'] ) ? (float) $choice['price'] : 0.0;

    return $price > 0
      ? sprintf( '%s (+%s)', $choice['label'], wp_strip_all_tags( wc_price( $price ) ) )
      : (string) $choice['label'];
  }

  /**
   * Validate required extras before an item is added to the cart.
   *
   * Hooked to the `woocommerce_add_to_cart_validation` filter.
   *
   * @param bool $passed Whether the add-to-cart passed validation.
   * @param int $product_id Product ID.
   * @param int $quantity Quantity.
   *
   * @return bool Whether the add-to-cart passed validation.
   */
  public function validateAddToCart( $passed, $product_id, $quantity ): bool {
    if ( ! $passed ) {
      return false;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the add-to-cart nonce before this filter runs.
    $posted = isset( $_POST[ JETEXIR_INPUT_PREFIX . 'pex' ] ) ? wc_clean( wp_unslash( $_POST[ JETEXIR_INPUT_PREFIX . 'pex' ] ) ) : [];

    $rows = $this->filterRowsByProductCategories( $this->getActiveRows(), $product_id );

    foreach ( $rows as $row ) {
      if ( empty( $row['required'] ) ) {
        continue;
      }

      $value = $posted[ $row['meta_key'] ] ?? '';

      if ( is_array( $value ) ? empty( $value ) : trim( (string) $value ) === '' ) {
        /* translators: %s: extras title. */
        wc_add_notice( sprintf( esc_html__( '%s is a required field.', 'jetexir' ), esc_html( $row['title'] ) ), 'error' );

        return false;
      }
    }

    return true;
  }

  /**
   * Capture the posted extras into the cart item data.
   *
   * A unique hash is added so identical products with different extras
   * appear as separate cart line items.
   *
   * Hooked to the `woocommerce_add_cart_item_data` filter.
   *
   * @param array $cart_item_data Cart item data.
   * @param int $product_id Product ID.
   * @param int $variation_id Variation ID.
   *
   * @return array Cart item data.
   */
  public function addCartItemData( $cart_item_data, $product_id, $variation_id ): array {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the add-to-cart nonce before this filter runs.
    $posted = isset( $_POST[ JETEXIR_INPUT_PREFIX . 'pex' ] ) ? wc_clean( wp_unslash( $_POST[ JETEXIR_INPUT_PREFIX . 'pex' ] ) ) : [];

    $extras = $this->sanitizeSelections( $posted, $product_id );

    if ( empty( $extras ) ) {
      return $cart_item_data;
    }

    if ( ! isset( $cart_item_data['jetexir_pex_unique'] ) ) {
      $cart_item_data['jetexir_pex_unique'] = md5( microtime() . wp_json_encode( $extras ) );
    }

    $cart_item_data[ self::CART_ITEM_KEY ] = $extras;

    return $cart_item_data;
  }

  /**
   * Sanitize a posted selections payload against the configured rows.
   *
   * Only configured keys/labels survive; free-text types are sanitized text.
   *
   * @param array $posted Raw posted payload (groupKey => value|string[]).
   *
   * @return array Clean selections (groupKey => value[]).
   */
  private function sanitizeSelections( $posted, $productID = 0 ): array {
    $clean = [];

    if ( ! is_array( $posted ) ) {
      return $clean;
    }

    foreach ( $this->filterRowsByProductCategories( $this->getActiveRows(), $productID ) as $row ) {
      $key   = $row['meta_key'];
      $value = $posted[ $key ] ?? null;

      if ( $value === null || $value === '' || ( is_array( $value ) && empty( $value ) ) ) {
        continue;
      }

      $values = (array) $value;

      if ( in_array( $row['type'], [ 'select', 'radio', 'checkbox' ], true ) ) {
        $allowedLabels = wp_list_pluck( $row['choices'], 'label' );
        $values        = array_values( array_intersect( $values, $allowedLabels ) );
      } else {
        $values = array_map( 'sanitize_text_field', $values );
      }

      $values = array_values( array_filter( $values, static function ( $item ) {
        return $item !== '';
      } ) );

      if ( ! empty( $values ) ) {
        $clean[ $key ] = $row['type'] === 'checkbox' ? $values : [ $values[0] ];
      }
    }

    return $clean;
  }

  /**
   * Add the selected extras prices to the cart item price.
   *
   * The base price is always taken from a fresh product read so the active
   * (sale) price is used and the extras never accumulate: this action can
   * fire several times per request and `set_price()` mutates the shared
   * product object in place.
   *
   * Hooked to the `woocommerce_before_calculate_totals` action.
   *
   * @param \WC_Cart $cart Cart object.
   *
   * @return void
   */
  public function calculateTotals( $cart ): void {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
      return;
    }

    $prices = $this->getChoicePrices();

    foreach ( $cart->get_cart() as $cartItem ) {
      $extras = $cartItem[ self::CART_ITEM_KEY ] ?? [];

      if ( empty( $extras ) ) {
        continue;
      }

      $extraCost = 0;

      foreach ( $extras as $metaKey => $labels ) {
        foreach ( (array) $labels as $label ) {
          $extraCost += (float) ( $prices[ $metaKey ][ $label ] ?? 0 );
        }

        if ( ! empty( $prices[ $metaKey ]['__text_price__'] ) && ! empty( $labels ) ) {
          $extraCost += (float) $prices[ $metaKey ]['__text_price__'];
        }
      }

      if ( $extraCost > 0 ) {
        $productID = $cartItem['variation_id'] ?: $cartItem['product_id'];
        $product   = wc_get_product( $productID );

        // Fresh DB read: the item's product object may already carry extras added by a
        // previous pass of this hook, while the stored `_price` meta holds the current
        // active price (sale price when the product is on sale).
        $basePrice = $product ? (float) $product->get_price() : (float) $cartItem['data']->get_price();

        $cartItem['data']->set_price( $basePrice + $extraCost );
      }
    }
  }

  /**
   * Display the selected extras under the cart item name.
   *
   * Hooked to the `woocommerce_get_item_data` filter.
   *
   * @param array $itemData Existing item data.
   * @param array $cartItem Cart item.
   *
   * @return array Item data.
   */
  public function displayInCart( $itemData, $cartItem ): array {
    $extras = $cartItem[ self::CART_ITEM_KEY ] ?? [];

    if ( empty( $extras ) ) {
      return $itemData;
    }

    $prices = $this->getChoicePrices();

    foreach ( $this->getRowByMetaKeys( array_keys( $extras ) ) as $row ) {
      foreach ( $extras[ $row['meta_key'] ] as $label ) {
        $price = $prices[ $row['meta_key'] ][ $label ] ?? 0;

        if ( $row['type'] === 'text' && $price === 0 ) {
          $price = (float) ( $prices[ $row['meta_key'] ]['__text_price__'] ?? 0 );
        }

        $displayVal = $price > 0 ? ' (' . wp_strip_all_tags( wc_price( $price ) ) . ')' : '';
        $itemData[] = array(
          'name'  => $row['title'],
          'value' => esc_html( $label . $displayVal ),
        );
      }
    }

    return $itemData;
  }

  /**
   * Persist the selected extras into the order item meta.
   *
   * Hooked to the `woocommerce_checkout_create_order_line_item` action.
   *
   * @param \WC_Order_Item_Product $item Order item object.
   * @param string $cartItemKey Cart item key.
   * @param array $values Cart item values.
   * @param \WC_Order $order Order object.
   *
   * @return void
   */
  public function addOrderItemMeta( $item, $cartItemKey, $values, $order ): void {
    $extras = $values[ self::CART_ITEM_KEY ] ?? [];

    if ( empty( $extras ) ) {
      return;
    }

    $prices = $this->getChoicePrices();

    foreach ( $this->getRowByMetaKeys( array_keys( $extras ) ) as $row ) {
      foreach ( $extras[ $row['meta_key'] ] as $label ) {
        $price = $prices[ $row['meta_key'] ][ $label ] ?? 0;

        if ( $row['type'] === 'text' && $price === 0 ) {
          $price = (float) ( $prices[ $row['meta_key'] ]['__text_price__'] ?? 0 );
        }

        $displayVal = $price > 0 ? ' (' . wp_strip_all_tags( wc_price( $price ) ) . ')' : '';
        $item->add_meta_data( $row['title'], $label . $displayVal, true );
      }
    }
  }

  /**
   * Get the active (non-empty, enabled) extras rows indexed by their meta key.
   *
   * @return array Active rows.
   */
  private function getActiveRows(): array {
    $rows = [];
    $data = (array) $this->getSetting( self::DATA_KEY, [] );

    foreach ( $data as $row ) {
      if ( empty( $row['is_active'] ) || empty( $row['title'] ) || empty( $row['meta_key'] ) ) {
        continue;
      }

      $rows[ $row['meta_key'] ] = $row;
    }

    return $rows;
  }

  /**
   * Get rows matching a list of meta keys.
   *
   * @param array $metaKeys Meta keys.
   *
   * @return array Matching rows.
   */
  private function getRowByMetaKeys( $metaKeys ): array {
    $rows = $this->getActiveRows();

    return array_values( array_intersect_key( $rows, array_flip( $metaKeys ) ) );
  }

  /**
   * Filter rows by the current product's categories.
   *
   * Rows with no categories selected are shown on all products.
   * Rows with categories selected are only shown on products belonging to those categories.
   *
   * @param array $rows Active rows.
   *
   * @return array Filtered rows.
   */
  private function filterRowsByProductCategories( $rows, $productID = 0 ): array {
    if ( ! $productID ) {
      $productID = get_the_ID();
    }

    $product = wc_get_product( $productID );

    if ( ! $product ) {
      return $rows;
    }

    $productCategoryIDs = array_map( 'absint', wp_get_post_terms( $productID, 'product_cat', array( 'fields' => 'ids' ) ) );

    return array_filter( $rows, function ( $row ) use ( $productCategoryIDs ) {
      $allowedCategories = array_map( 'absint', (array) ( $row['product_categories'] ?? array() ) );
      $allowedCategories = array_filter( $allowedCategories );

      if ( empty( $allowedCategories ) ) {
        return true;
      }

      return ! empty( array_intersect( $productCategoryIDs, $allowedCategories ) );
    } );
  }

  /**
   * Get a flat map of choice prices (metaKey => label => price).
   *
   * @return array Price map.
   */
  private function getChoicePrices(): array {
    $prices = [];

    foreach ( (array) $this->getSetting( self::DATA_KEY, [] ) as $row ) {
      if ( empty( $row['meta_key'] ) ) {
        continue;
      }

      foreach ( (array) ( $row['choices'] ?? [] ) as $choice ) {
        $prices[ $row['meta_key'] ][ $choice['label'] ] = (float) ( $choice['price'] ?? 0 );
      }

      if ( $row['type'] === 'text' && ! empty( $row['text_price'] ) ) {
        $prices[ $row['meta_key'] ]['__text_price__'] = (float) $row['text_price'];
      }
    }

    return $prices;
  }

  /**
   * Handle the data table AJAX actions for the extras rows.
   *
   * Hooked to the `jetexir_data_table_ui_product_extra_fields_action` action.
   *
   * @param string $rowID Row ID (index), or -1 for new rows.
   * @param string $action Action name.
   *
   * @return void
   */
  public function dataTableActions( $rowID, $action ): void {
    $index = (int) $rowID;

    if ( $action === 'reload_table' ) {
      $dataTable = $this->getDataTable();

      wp_send_json_success( [
        'table'     => $dataTable->renderHTML( Templates::getPath( 'data-table/data_table_table.php' ) ),
        'row_count' => $dataTable->getRowCount()
      ] );

    } elseif ( $action === 'bulk_action' ) {
      $bulkAction = Sanitizing::text( Param::post( 'bulk_action' ) );
      $rowIDs     = array_map( 'Jetexir\Helper\Sanitizing::int', Sanitizing::array( Param::post( 'row_ids' ) ) );
      $rows       = (array) $this->getSetting( self::DATA_KEY, [] );

      foreach ( $rows as $rowIndex => $row ) {
        if ( ! in_array( $rowIndex, $rowIDs, true ) ) {
          continue;
        }

        if ( $bulkAction === 'bulk_delete' ) {
          unset( $rows[ $rowIndex ] );

        } elseif ( $bulkAction === 'bulk_enable' ) {
          $rows[ $rowIndex ]['is_active'] = true;

        } elseif ( $bulkAction === 'bulk_disable' ) {
          $rows[ $rowIndex ]['is_active'] = false;
        }
      }

      $this->saveSetting( self::DATA_KEY, array_values( $rows ) );
      $dataTable = $this->getDataTable();

      wp_send_json_success( [
        'table'     => $dataTable->renderHTML( Templates::getPath( 'data-table/data_table_table.php' ) ),
        'row_count' => $dataTable->getRowCount(),
      ] );

    } elseif ( $action === 'add_form' || $action === 'edit' ) {
      $data = [];
      $rows = (array) $this->getSetting( self::DATA_KEY, [] );

      if ( $index >= 0 && isset( $rows[ $index ] ) ) {
        $data = $rows[ $index ];
      }

      wp_send_json_success( [ 'content' => HTML::printFields( $this->getFields( $index, $data ), false ) ] );

    } elseif ( $action === 'save_form' ) {
      $formData     = DataTableUI::getFormData( $this->getFields() );
      $errorMessage = '';
      $rows         = (array) $this->getSetting( self::DATA_KEY, [] );
      $existing     = $index >= 0 && isset( $rows[ $index ] ) ? $rows[ $index ] : false;

      if ( empty( $formData['title'] ) ) {
        /* translators: %s: Title */
        $errorMessage = sprintf( esc_html__( '%s field is empty!', 'jetexir' ), esc_html__( 'Title', 'jetexir' ) );

      } elseif ( in_array( $formData['type'], [
          'select',
          'radio',
          'checkbox'
        ], true ) && empty( $formData['choices_raw'] ) ) {
        /* translators: %s: Options */
        $errorMessage = sprintf( esc_html__( '%s field is empty!', 'jetexir' ), esc_html__( 'Options', 'jetexir' ) );

      } elseif ( $existing !== false && $existing['meta_key'] !== $formData['meta_key'] && $this->metaKeyExists( $formData['meta_key'] ) ) {
        $errorMessage = esc_html__( 'This meta key is already used by another field!', 'jetexir' );
      }

      if ( ! empty( $errorMessage ) ) {
        wp_send_json_error( [
          'error'   => 'required-field',
          'message' => Notice::addAndDisplay( $this->currentSection, array(
            array(
              'type'    => 'error',
              'message' => $errorMessage,
            )
          ), false ),
        ], 403 );
      }

      $formData['choices'] = $this->parseChoices( $formData );

      if ( $existing !== false ) {
        $rows[ $index ] = $formData;
        $this->saveSetting( self::DATA_KEY, $rows );
        $successMessage = esc_html__( 'The field was successfully saved.', 'jetexir' );

      } else {
        $this->addToArraySetting( self::DATA_KEY, $formData, true );
        $successMessage = esc_html__( 'The field was added successfully.', 'jetexir' );
      }

      $dataTable = $this->getDataTable();

      wp_send_json_success( [
        'table'     => $dataTable->renderHTML( Templates::getPath( 'data-table/data_table_table.php' ) ),
        'row_count' => $dataTable->getRowCount(),
        'message'   => Notice::addAndDisplay( $this->currentSection, array(
          array(
            'type'    => 'success',
            'message' => $successMessage,
          )
        ), false ),
      ] );

    } elseif ( $action === 'delete' ) {
      if ( $this->deleteFromArraySetting( self::DATA_KEY, $index ) ) {
        $dataTable = $this->getDataTable();

        wp_send_json_success( [
          'table'     => $dataTable->renderHTML( Templates::getPath( 'data-table/data_table_table.php' ) ),
          'row_count' => $dataTable->getRowCount(),
          'message'   => Notice::addAndDisplay( $this->currentSection, array(
            array(
              'type'    => 'success',
              'message' => esc_html__( 'The field was removed.', 'jetexir' ),
            )
          ), false ),
        ] );
      }

      wp_send_json_error( [
        'error'   => 'not-found',
        'message' => Notice::addAndDisplay( $this->currentSection, array(
          array(
            'type'    => 'error',
            'message' => esc_html__( 'Selected item not found!', 'jetexir' ),
          )
        ), false ),
      ], 403 );
    }
  }

  /**
   * Whether a meta key already exists on another row.
   *
   * @param string $metaKey Meta key.
   * @param int $excludeIndex Row index to exclude from the check.
   *
   * @return bool Whether it exists.
   */
  private function metaKeyExists( $metaKey, $excludeIndex = - 1 ): bool {
    foreach ( (array) $this->getSetting( self::DATA_KEY, [] ) as $rowIndex => $row ) {
      if ( $rowIndex !== $excludeIndex && ( $row['meta_key'] ?? '' ) === $metaKey ) {
        return true;
      }
    }

    return false;
  }

  /**
   * Parse the choices textarea into structured choices.
   *
   * Each non-empty line holds `Label | Price`; the price part is optional.
   *
   * @param array $formData Form data containing the raw `choices` text.
   *
   * @return array Choices (label, price).
   */
  private function parseChoices( $formData ): array {
    $choices = [];

    if ( $formData['type'] === 'text' ) {
      return $choices;
    }

    foreach ( preg_split( '/\r\n|\r|\n/', (string) ( $formData['choices_raw'] ?? '' ) ) as $line ) {
      $line = trim( (string) $line );

      if ( $line === '' ) {
        continue;
      }

      $parts = array_map( 'trim', explode( '|', $line, 2 ) );
      $label = sanitize_text_field( $parts[0] );
      $price = isset( $parts[1] ) ? (float) preg_replace( '/[^0-9.\-]/', '', Number::toEnglish( $parts[1] ) ) : 0.0;

      if ( $label !== '' ) {
        $choices[] = array(
          'label' => $label,
          'price' => $price,
        );
      }
    }

    return $choices;
  }

  /**
   * Modal form fields for adding/editing an extras row.
   *
   * @param int $index Row index, or -1 for new rows.
   * @param array $data Existing row data.
   *
   * @return array Fields definition.
   */
  private function getFields( $index = - 1, $data = [] ): array {
    $choicesText = '';

    foreach ( (array) ( $data['choices'] ?? [] ) as $choice ) {
      $choicesText .= $choice['label'] . ( isset( $choice['price'] ) && (float) $choice['price'] !== 0.0 ? ' | ' . (float) $choice['price'] : '' ) . "\n";
    }

    return array(
      array(
        'id'            => 'row_id',
        'type'          => 'hidden',
        'save'          => false,
        'setting_value' => $index,
      ),
      array(
        'id'            => 'title',
        'title'         => esc_html__( 'Title', 'jetexir' ),
        'placeholder'   => esc_html__( 'Gift wrapping', 'jetexir' ),
        'type'          => 'text',
        'setting_value' => $data['title'] ?? '',
      ),
      array(
        'id'            => 'meta_key',
        'title'         => esc_html__( 'Meta key', 'jetexir' ),
        'desc'          => esc_html__( 'Unique key stored with the cart item. Leave empty to generate it from the title.', 'jetexir' ),
        'placeholder'   => esc_html__( 'gift_wrapping', 'jetexir' ),
        'type'          => 'text',
        'setting_value' => $data['meta_key'] ?? '',
      ),
      array(
        'title' => esc_html__( 'Required field', 'jetexir' ),
        'type'  => 'startgrid',
      ),
      array(
        'id'            => 'required',
        'title'         => esc_html__( 'Required', 'jetexir' ),
        'type'          => 'toggle',
        'value'         => 1,
        'default'       => false,
        'setting_value' => ! empty( $data['required'] ),
      ),
      array(
        'id'   => 'pex_modal_end_grid',
        'type' => 'endgrid',
      ),
      array(
        'id'            => 'type',
        'title'         => esc_html__( 'Type', 'jetexir' ),
        'type'          => 'select',
        'options'       => array(
          'radio'    => esc_html__( 'Radio (single choice)', 'jetexir' ),
          'checkbox' => esc_html__( 'Checkbox (multiple choice)', 'jetexir' ),
          'select'   => esc_html__( 'Dropdown (single choice)', 'jetexir' ),
          'text'     => esc_html__( 'Text input', 'jetexir' ),
        ),
        'default'       => 'radio',
        'setting_value' => $data['type'] ?? 'radio',
      ),
      array(
        'id'            => 'choices_raw',
        'title'         => esc_html__( 'Choices', 'jetexir' ),
        'desc'          => esc_html__( 'One option per line: Label | Price. The price part is optional. Example: VIP packaging | 25000', 'jetexir' ),
        'placeholder'   => "Standard\nVIP packaging | 25000",
        'type'          => 'textarea',
        'attributes'    => array(
          'resize' => 'none',
          'dir'    => 'ltr',
          'rows'   => 4
        ),
        'setting_value' => $choicesText,
      ),
      array(
        'id'            => 'text_price',
        'title'         => esc_html__( 'Price', 'jetexir' ),
        'desc'          => esc_html__( 'Fixed price added to the cart when this text field is filled in.', 'jetexir' ),
        'placeholder'   => '0',
        'type'          => 'number',
        'attributes'    => array(
          'min'  => 0,
          'step' => 'any',
          'dir'  => 'ltr',
        ),
        'setting_value' => $data['text_price'] ?? 0,
      ),
      array(
        'id'                => 'product_categories',
        'title'             => esc_html__( 'Product Categories', 'jetexir' ),
        'desc'              => esc_html__( 'Choose the product categories where this extra will be displayed. Leave empty to show on all products.', 'jetexir' ),
        'type'              => 'termselect',
        'args'              => array(
          'taxonomy'   => 'product_cat',
          'hide_empty' => true,
        ),
        'multiple'          => true,
        'default'           => 0,
        'option_none'       => '---',
        'option_none_value' => '',
        'sanitize'          => 'array',
        'sanitize_options'  => 'int',
        'attributes'        => array(
          'size' => 5,
        ),
        'setting_value'     => $data['product_categories'] ?? array(),
      ),
    );
  }

  /**
   * Build the extras data table.
   *
   * @return ProviderDataTableUI
   */
  private function getDataTable(): ProviderDataTableUI {
    $dataTable = new ProviderDataTableUI();
    $dataTable->setID( 'product_extra_fields' )
              ->setRows( (array) $this->getSetting( self::DATA_KEY, [] ) )
              ->setIdField( $dataTable::ROW_INDEX )
              ->setTitle( esc_html__( 'Product Extra Fields', 'jetexir' ) )
              ->modalAddTitle( esc_html__( 'Add new field', 'jetexir' ) )
              ->modalEditTitle( esc_html__( 'Edit field', 'jetexir' ) )
              ->addNewButton( esc_html__( 'Add new', 'jetexir' ) )
              ->addAction( 'edit', '<i class="jetexir-icon-edit"></i>', $dataTable::ACTION_EDIT )
              ->addAction( 'delete', '<i class="jetexir-icon-trash"></i>', $dataTable::ACTION_DELETE )
              ->addColumn( esc_html__( 'Title', 'jetexir' ), 'title' )
              ->addColumn( esc_html__( 'Meta key', 'jetexir' ), 'meta_key', null, [ 'hide_on_mobile' => true ] )
              ->addColumn( esc_html__( 'Type', 'jetexir' ), 'type', function ( $row ) {
                $types = [
                  'radio'    => esc_html__( 'Radio', 'jetexir' ),
                  'checkbox' => esc_html__( 'Checkbox', 'jetexir' ),
                  'select'   => esc_html__( 'Dropdown', 'jetexir' ),
                  'text'     => esc_html__( 'Text', 'jetexir' ),
                ];

                return $types[ $row['type'] ] ?? (string) $row['type'];
              }, [ 'hide_on_mobile' => true ] )
              ->addColumn( esc_html__( 'Choices', 'jetexir' ), 'choices', function ( $row ) {
                return count( (array) ( $row['choices'] ?? [] ) );
              }, [ 'hide_on_mobile' => true ] )
              ->addColumn( esc_html__( 'Status', 'jetexir' ), $dataTable::ACTIVE_FIELD );

    return $dataTable;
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
  public function addSectionSettings( array $sections ): array {
    $sections[ $this->addonID ] = array(
      'title'        => esc_html__( 'Product Extra Fields', 'jetexir' ),
      'desc'         => esc_html__( 'Extra fields with options and prices', 'jetexir' ),
      'icon'         => $this->icon,
      'settings_key' => $this->addonID,
      'settings'     => array(
        'pex_start_grid'     => array(
          'title' => esc_html__( 'Product page', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'display_on_product' => array(
          'id'       => 'display_on_product',
          'title'    => esc_html__( 'Show on product page', 'jetexir' ),
          'desc'     => esc_html__( 'Render the configured extras above or below the add-to-cart button.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool'
        ),
        'display_position'   => array(
          'id'        => 'display_position',
          'title'     => esc_html__( 'Display position', 'jetexir' ),
          'type'      => 'radioInline',
          'not_equal' => true,
          'options'   => array(
            'before' => esc_html__( 'Before button', 'jetexir' ),
            'after'  => esc_html__( 'After button', 'jetexir' ),
          ),
          'default'   => 'before',
          'sanitize'  => 'text'
        ),
        'pex_end_grid'       => array(
          'type' => 'endgrid',
        ),

        'notice'         => array(
          'id'      => 'notice',
          'notices' => array(
            array(
              'message' => esc_html__( 'Each row below becomes one field on the product page. Its selections are stored as cart item meta data and copied into the order items.', 'jetexir' ),
              'type'    => 'info',
            )
          ),
          'type'    => 'notice',
        ),
        'pex_dt_space'   => array(
          'type' => 'space',
          'size' => 0
        ),
        'pex_data_table' => array(
          'id'         => 'product_extra_fields',
          'type'       => 'dataTable',
          'data_table' => $this->getDataTable()->render(),
        ),
      )
    );

    return $sections;
  }

  /**
   * Get the addon information.
   *
   * No extra plugin dependencies; the Data Table UI is provided by Jetexir itself.
   *
   * @return array Addon title, description, tags, category, icon, and more info link.
   */
  public function info(): array {
    return array(
      'id'             => $this->addonID,
      'title'          => esc_html__( 'Product Extra Fields', 'jetexir' ),
      'desc'           => esc_html__( 'Add priced extra product fields saved as order item meta data.', 'jetexir' ),
      'tags'           => [ esc_html__( 'Product', 'jetexir' ), esc_html__( 'Cart', 'jetexir' ) ],
      'cat'            => 'product',
      'icon'           => $this->icon,
      'more_info_link' => '{jetexir_website}/addons/extra-fields',
      'settings_key'   => $this->addonID,
    );
  }
}
