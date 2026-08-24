<?php

namespace Jetexir\App\Order;

defined( 'ABSPATH' ) || exit;

use Jetexir\Addons\Addon;
use Jetexir\Helper\{Assets, Nonce, Param, Templates, UserMeta, WooCommerce};
use Jetexir\Interfaces\AddonInterface;
use WC_Coupon;

/**
 * First Order Coupon addon
 *
 * Offers a discount coupon exclusively for customers placing their first order.
 * Eligible customers see an offer sheet modal on the cart or checkout page with
 * the option to copy or directly apply the coupon to their cart.
 *
 * @package Jetexir\App\Order
 */
class FirstOrderCoupon extends Addon implements AddonInterface {
  /**
   * Unique addon identifier.
   *
   * @var string
   */
  public string $addonID = 'first-order-coupon';

  /**
   * Admin tab the addon settings belong to.
   *
   * @var string
   */
  public string $currentTab = 'order';

  /**
   * Coupon meta key used to flag a coupon as a first-order discount coupon.
   *
   * @var string
   */
  public const META_KEY = '_jetexir_first_order_coupon';

  /**
   * Register the addon WordPress hooks.
   *
   * Hooks into the WooCommerce admin coupon screen to display/save the first-order flag,
   * validates first-order coupons server-side when applied to the cart,
   * and registers the AJAX endpoint for applying the offer coupon.
   *
   * @return void
   */
  public function initAction(): void {
    // Admin: display and save the "First order discount" field on the coupon usage restriction screen.
    add_action( 'woocommerce_coupon_options_usage_restriction', [ $this, 'couponField' ], 10, 2 );
    add_action( 'woocommerce_coupon_options_save', [ $this, 'couponSave' ], 10, 2 );

    // Server-side validation: block first-order coupons for customers who already bought something.
    add_filter( 'woocommerce_coupon_is_valid', [ $this, 'validateCoupon' ], 10, 3 );
    add_filter( 'woocommerce_coupon_error', [ $this, 'couponErrorMessage' ], 10, 3 );

    // AJAX: apply the offer coupon to the current customer cart.
    add_action( 'wp_ajax_jetexir_first_order_coupon_apply', [ $this, 'ajaxApply' ] );
  }

  /**
   * Register the offer modal output hooks when the current request should display it.
   *
   * Prints the modal shell on the `jetexir_site_modals` action and fills its body
   * content through the `jetexir_first_order_coupon_modal_body` action.
   *
   * @return void
   */
  public function templateRedirectAction(): void {
    if ( $this->checkDisplay() ) {
      add_action( 'jetexir_site_modals', [ $this, 'printModal' ] );
      add_action( 'jetexir_first_order_coupon_modal_body', [ $this, 'printModalBody' ] );
    }
  }

  /**
   * Enqueue the offer sheet stylesheet and script on eligible pages.
   *
   * @return void
   */
  public function wpEnqueueScriptsAction(): void {
    if ( ! $this->checkDisplay() ) {
      return;
    }

    $pluginVersion = Assets::getVersion();
    $debugName     = JETEXIR_DEBUG_MODE ? '' : '.min';

    wp_enqueue_style( JETEXIR_PLUGIN_KEY . '-first-order-coupon-style',
      Assets::url( 'css/first-order-coupon' . $debugName . '.css' ),
      false, $pluginVersion );

    wp_enqueue_script( JETEXIR_PLUGIN_SLUG . '-first-order-coupon-script',
      Assets::url( 'js/first-order-coupon' . $debugName . '.js' ),
      [ JETEXIR_PLUGIN_SLUG . '-global' ], $pluginVersion, [ 'in_footer' => true ] );
  }

  /**
   * Whether the offer sheet should be displayed on the current request.
   *
   * Checks the offer sheet setting, the selected display pages (cart/checkout),
   * and whether the current customer is eligible. The result is cached per request.
   *
   * @return bool
   */
  private function checkDisplay(): bool {
    if ( is_admin() || is_order_received_page() || ! $this->getSetting( 'offer_sheet', false ) ) {
      return false;
    }

    static $offerSheetDisplay = null;

    if ( null !== $offerSheetDisplay ) {
      return (bool) $offerSheetDisplay;
    }

    $display        = false;
    $displayOnPages = (array) $this->getSetting( 'display_pages', [] );

    if (
      in_array( 'cart', $displayOnPages, true ) && WooCommerce::isCart() ||
      in_array( 'checkout', $displayOnPages, true ) && WooCommerce::isCheckout()
    ) {
      $display = true;
    }

    // Eligibility: logged-in customer without any previous order and an available offer coupon
    if ( $display && ! $this->isEligibleCustomer() ) {
      $display = false;
    }

    /**
     * Filters whether to display the first order coupon offer sheet.
     *
     * @param bool $display Whether to display the offer sheet.
     *
     * @return bool Whether to display the offer sheet.
     *
     * @since 1.1
     *
     */
    $offerSheetDisplay = (bool) apply_filters( 'jetexir_first_order_coupon_offer_sheet_display', $display );

    return $offerSheetDisplay;
  }

  /**
   * Whether the current customer is eligible to see the first order coupon offer.
   *
   * A customer is eligible when logged in, has no previous order, has not dismissed
   * the offer permanently, and the offer coupon exists and is not already applied.
   *
   * @return bool
   */
  public function isEligibleCustomer(): bool {
    $userID = get_current_user_id();

    if ( ! $userID || WooCommerce::userHasBought( $userID ) ) {
      return false;
    }

    if ( '1' === UserMeta::get( $userID, 'jetexir_first_order_dismissed' ) ) {
      return false;
    }

    $coupon = $this->getOfferCoupon();

    if ( ! $coupon ) {
      return false;
    }

    $applied = WC()->cart ? array_map( 'strtolower', WC()->cart->get_applied_coupons() ) : [];

    if ( in_array( strtolower( $coupon->get_code() ), $applied, true ) ) {
      return false;
    }

    return true;
  }

  /**
   * Print the first order coupon offer modal body content.
   *
   * @return void
   */
  public function printModalBody(): void {
    $coupon = $this->getOfferCoupon();

    if ( ! $coupon ) {
      return;
    }

    $code        = $coupon->get_code();
    $amountLabel = $this->amountLabel( $coupon );
    /**
     * Filters the first order coupon modal description.
     *
     * @param string $description Modal description.
     * @param WC_Coupon $coupon Coupon data.
     *
     * @return string Modal description.
     *
     * @since 1.1
     *
     */
    $description = (string) apply_filters( 'jetexir_first_order_coupon_modal_description', $this->getSetting( 'modal_description', '' ), $coupon );

    echo '<div class="jetexir-first-order-coupon-body">';

    if ( ! empty( $description ) ) {
      echo '<p class="jetexir-first-order-coupon-description">' . esc_html( $description ) . '</p>';
    }

    if ( ! empty( $amountLabel ) ) {
      echo '<span class="jetexir-first-order-coupon-amount">' . wp_kses_post( $amountLabel ) . '</span>';
    }

    echo '<div class="jetexir-first-order-coupon-code">';
    echo '<code class="jetexir-first-order-coupon-code-text">' . esc_html( $code ) . '</code>';
    echo '<button type="button" class="jetexir-button jetexir-button-secondary jetexir-first-order-coupon-copy" data-copied-label="' . esc_attr__( 'Copied!', 'jetexir' ) . '">' . esc_html__( 'Copy code', 'jetexir' ) . '</button>';
    echo '</div>';

    echo '<button type="button" class="jetexir-button jetexir-button-primary jetexir-first-order-coupon-apply">' . esc_html__( 'Apply coupon', 'jetexir' ) . '</button>';
    echo '</div>';
  }

  /**
   * Print the first order coupon offer modal shell with its title.
   *
   * @return void
   */
  public function printModal(): void {
    /**
     * Filters the first order coupon modal title.
     *
     * @param string $title Modal title.
     *
     * @return string Modal title.
     *
     * @since 1.1
     *
     */
    $title = (string) apply_filters( 'jetexir_first_order_coupon_modal_title', $this->getSetting( 'modal_title', '' ) );

    Templates::load( Templates::getPath( 'first-order-coupon/first_order_coupon_modal.php' ), array(
      'modal_title' => $title,
    ) );
  }

  /**
   * Print the "First order discount" field on the coupon usage restriction screen.
   *
   * Hooked to the `woocommerce_coupon_options_usage_restriction` action.
   *
   * @param int $couponID Coupon unique ID
   * @param WC_Coupon $coupon WOO Coupon object
   *
   * @return void
   */
  public function couponField( $couponID, $coupon ): void {
    woocommerce_wp_checkbox( array(
      'id'              => self::META_KEY,
      'label'           => esc_html__( 'First order discount', 'jetexir' ),
      'description'     => esc_html__( 'Only for customers without any processing/completed order.', 'jetexir' ),
      'desc_tip'        => true,
      'checked_value'   => 1,
      'unchecked_value' => 0,
    ) );
  }

  /**
   * Save the first order discount coupon metadata.
   *
   * Hooked to the `woocommerce_coupon_options_save` action.
   *
   * @param int $postID Coupon post ID
   * @param WC_Coupon $coupon WOO Coupon object
   *
   * @return void
   */
  public function couponSave( $postID, $coupon ): void {
    $coupon->update_meta_data( self::META_KEY, (string) Param::post( self::META_KEY, 0 ) );
    $coupon->save_meta_data();
  }

  /**
   * Whether a coupon is flagged as a first-order discount coupon.
   *
   * @param WC_Coupon $coupon Coupon object.
   *
   * @return bool
   */
  public function isFirstOrderCoupon( WC_Coupon $coupon ): bool {
    return (bool) ( (int) $coupon->get_meta( self::META_KEY, true ) );
  }

  /**
   * Get the first published coupon flagged as a first-order discount coupon.
   *
   * @return WC_Coupon|null
   */
  public function getOfferCoupon(): ?WC_Coupon {
    static $offerCoupon = null;

    if ( null !== $offerCoupon ) {
      return $offerCoupon;
    }

    $couponIDs = get_posts( array(
      'post_type'              => 'shop_coupon',
      'post_status'            => 'publish',
      'numberposts'            => 1,
      'fields'                 => 'ids',
      'orderby'                => 'date',
      'order'                  => 'DESC',
      'no_found_rows'          => true,
      'update_post_term_cache' => false,
      // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
      'meta_query'             => array(
        array(
          'key'   => self::META_KEY,
          'value' => '1',
        ),
      ),
    ) );

    if ( empty( $couponIDs ) || ! $couponIDs[0] ) {
      return null;
    }

    $offerCoupon = new WC_Coupon( (int) $couponIDs[0] );

    if ( $offerCoupon->get_date_expires() && $offerCoupon->get_date_expires()->getTimestamp() < time() ) {
      return null;
    }

    return $offerCoupon;
  }

  /**
   * Get a human-readable label of the offer coupon discount amount.
   *
   * @param WC_Coupon $coupon Coupon object.
   *
   * @return string Discount amount label.
   */
  public function amountLabel( $coupon ): string {
    $amount = $coupon->get_amount();

    if ( strpos( $coupon->get_discount_type(), 'percent' ) !== false ) {
      $value = round( $amount ) . '%';
    } else {
      $value = wc_price( $amount, [ 'in_span' => true ] );
    }

    /**
     * Filters the discount amount label.
     *
     * @param string $value Amount label.
     * @param WC_Coupon $coupon Coupon data.
     *
     * @return string Amount label.
     *
     * @since 1.1
     *
     */
    return (string) apply_filters( 'jetexir_first_order_coupon_amount_label', $value, $coupon );
  }

  /**
   * Prevent first-order coupons from being applied by customers who already bought something.
   *
   * Hooked to the `woocommerce_coupon_is_valid` filter.
   *
   * @param bool $valid Whether the coupon is valid.
   * @param WC_Coupon $coupon Coupon object.
   * @param \WC_Discounts $discounts Discounts object.
   *
   * @return bool Whether the coupon is valid.
   *
   * @throws \Exception When the customer is not eligible for the first-order coupon.
   */
  public function validateCoupon( $valid, $coupon, $discounts ): bool {
    if ( ! $valid || ! $this->isFirstOrderCoupon( $coupon ) ) {
      return $valid;
    }

    $userID = get_current_user_id();

    if ( $userID ) {
      $bought = WooCommerce::userHasBought( $userID );
    } else {
      $email  = WC()->customer ? (string) WC()->customer->get_billing_email() : '';
      $bought = WooCommerce::userHasBought( 0, $email );
    }

    if ( $bought ) {
      throw new \Exception(
        esc_html__( 'This code is only valid for your first order.', 'jetexir' ),
        WC_Coupon::E_WC_COUPON_INVALID_FILTERED
      );
    }

    return $valid;
  }

  /**
   * Replace the default filtered-coupon error message for first-order coupons.
   *
   * Hooked to the `woocommerce_coupon_error` filter.
   *
   * @param string $message Error message.
   * @param int $err_code Error code.
   * @param WC_Coupon|null $coupon Coupon object, or null when not available.
   *
   * @return string Error message.
   */
  public function couponErrorMessage( $message, $err_code, $coupon ): string {
    if ( WC_Coupon::E_WC_COUPON_INVALID_FILTERED === (int) $err_code && $coupon && $this->isFirstOrderCoupon( $coupon ) ) {
      return esc_html__( 'This code is only valid for your first order.', 'jetexir' );
    }

    return $message;
  }

  /**
   * AJAX handler: apply the offer coupon to the current customer cart.
   *
   * Hooked to the `wp_ajax_jetexir_first_order_coupon_apply` action.
   *
   * Verifies the security nonce, checks the customer eligibility, applies the
   * coupon, and returns the rendered WooCommerce notices in the response.
   *
   * @return void
   */
  public function ajaxApply(): void {
    if ( ! Nonce::verify() ) {
      wp_send_json_error( [
        'error'   => 'nonce-invalid',
        'message' => esc_html__( 'Security code is not valid, page will be refreshed.', 'jetexir' ),
        'refresh' => true
      ], 403 );
    }

    if ( ! is_user_logged_in() || ! WC()->cart ) {
      wp_send_json_error( array( 'message' => esc_html__( 'Error', 'jetexir' ) ) );
    }

    if ( WooCommerce::userHasBought( get_current_user_id() ) ) {
      wp_send_json_error( array( 'message' => esc_html__( 'This code is only valid for your first order.', 'jetexir' ) ) );
    }

    $coupon = $this->getOfferCoupon();
    if ( ! $coupon ) {
      wp_send_json_error( array( 'message' => esc_html__( 'Coupon not found.', 'jetexir' ) ) );
    }

    $code    = $coupon->get_code();
    $applied = WC()->cart->get_applied_coupons();
    if ( in_array( strtolower( $code ), array_map( 'strtolower', $applied ), true ) ) {
      wp_send_json_success( array( 'applied' => true, 'already' => true ) );
    }

    $result = WC()->cart->apply_coupon( $code );

    ob_start();
    wc_print_notices();
    $notices = (string) ob_get_clean();

    if ( ! $result ) {
      wp_send_json_error( array( 'message' => $notices ?: esc_html__( 'Failed to apply the coupon.', 'jetexir' ) ) );
    }

    wp_send_json_success( array(
      'applied' => true,
      'notices' => $notices,
    ) );
  }

  /**
   * Add the addon settings section to the admin Order tab.
   *
   * Hooked to the `jetexir_order_settings_sections` filter.
   *
   * @param array $sections Admin sections.
   *
   * @return array Admin sections.
   */
  public function addSectionSettings( $sections ): array {
    $sections[ $this->addonID ] = array(
      'title'        => esc_html__( 'First Order Coupon', 'jetexir' ),
      'desc'         => esc_html__( 'First order discount coupon', 'jetexir' ),
      'settings_key' => $this->addonID,
      'settings'     => array(
        'first_order_discount_start_grid' => array(
          'title' => esc_html__( 'First order discount', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'first_order_discount_notice'     => array(
          'id'      => 'first_order_discount_notice',
          'notices' => array(
            array(
              'message' => sprintf(
              /* translators: %s: WooCommerce coupons admin URL */
                wp_kses( __( 'To mark a coupon as a first-order discount, edit it under <a href="%s">WooCommerce &rarr; Marketing &rarr; Coupons</a> and enable the "First order discount" option in the Usage restriction tab.', 'jetexir' ), [
                  'a' => [ 'href' => [] ],
                ] ),
                esc_url( admin_url( 'edit.php?post_type=shop_coupon' ) )
              ),
              'type'    => 'info',
            )
          ),
          'type'    => 'notice',
        ),
        'first_order_discount_end_grid'   => array(
          'type' => 'endgrid',
        ),
        'first_order_coupon_start_grid'   => array(
          'title' => esc_html__( 'Coupon offer sheet', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'offer_sheet'                     => array(
          'id'       => 'offer_sheet',
          'title'    => esc_html__( 'Offer sheet', 'jetexir' ),
          'desc'     => esc_html__( 'Show the first-order discount offer sheet to eligible customers.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => false,
          'sanitize' => 'bool'
        ),
        'modal_title'                     => array(
          'id'          => 'modal_title',
          'title'       => esc_html__( 'Title', 'jetexir' ),
          'desc'        => esc_html__( 'Coupon offer modal title.', 'jetexir' ),
          'type'        => 'text',
          'default'     => esc_html__( 'Discount on your first order', 'jetexir' ),
          'placeholder' => esc_html__( 'Discount on your first order', 'jetexir' ),
          'sanitize'    => 'text'
        ),
        'modal_description'               => array(
          'id'          => 'modal_description',
          'title'       => esc_html__( 'Description', 'jetexir' ),
          'desc'        => esc_html__( 'Description text displayed above the coupon code.', 'jetexir' ),
          'type'        => 'textarea',
          'default'     => esc_html__( 'Use the discount code below for your first order.', 'jetexir' ),
          'placeholder' => esc_html__( 'Use the discount code below for your first order.', 'jetexir' ),
          'sanitize'    => 'text'
        ),
        'display_pages'                   => array(
          'id'        => 'display_pages',
          'title'     => esc_html__( 'Display on pages', 'jetexir' ),
          'desc'      => esc_html__( 'Choose where to display the coupon offer sheet.', 'jetexir' ),
          'type'      => 'checkboxInline',
          'not_equal' => true,
          'options'   => array(
            'cart'     => esc_html__( 'Cart page', 'jetexir' ),
            'checkout' => esc_html__( 'Checkout page', 'jetexir' ),
          ),
          'default'   => [ 'checkout' ],
          'sanitize'  => 'array'
        ),
        'first_order_coupon_end_grid'     => array(
          'type' => 'endgrid',
        ),
      )
    );

    return $sections;
  }

  /**
   * Get the addon information.
   *
   * @return array Addon title, description, tags, category, icon, and more info link.
   */
  public function info(): array {
    $icon = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <path d="M7.5 18C8.32843 18 9 18.6716 9 19.5C9 20.3284 8.32843 21 7.5 21C6.67157 21 6 20.3284 6 19.5C6 18.6716 6.67157 18 7.5 18Z" stroke="#873eff" stroke-width="1.5"></path> <path d="M16.5 18.0001C17.3284 18.0001 18 18.6716 18 19.5001C18 20.3285 17.3284 21.0001 16.5 21.0001C15.6716 21.0001 15 20.3285 15 19.5001C15 18.6716 15.6716 18.0001 16.5 18.0001Z" stroke="#873eff" stroke-width="1.5"></path> <path d="M11 10.8L12.1429 12L15 9" stroke="#873eff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path> <path d="M2 3L2.26121 3.09184C3.5628 3.54945 4.2136 3.77826 4.58584 4.32298C4.95808 4.86771 4.95808 5.59126 4.95808 7.03836V9.76C4.95808 12.7016 5.02132 13.6723 5.88772 14.5862C6.75412 15.5 8.14857 15.5 10.9375 15.5H12M16.2404 15.5C17.8014 15.5 18.5819 15.5 19.1336 15.0504C19.6853 14.6008 19.8429 13.8364 20.158 12.3075L20.6578 9.88275C21.0049 8.14369 21.1784 7.27417 20.7345 6.69708C20.2906 6.12 18.7738 6.12 17.0888 6.12H11.0235M4.95808 6.12H7" stroke="#873eff" stroke-width="1.5" stroke-linecap="round"></path> </g></svg>';

    return array(
      'id'             => $this->addonID,
      'title'          => esc_html__( 'First Order Coupon', 'jetexir' ),
      'desc'           => esc_html__( 'Offer a discount coupon exclusively for customers placing their first order.', 'jetexir' ),
      'tags'           => [ esc_html__( 'Marketing', 'jetexir' ) ],
      'cat'            => 'order',
      'icon'           => $icon,
      'more_info_link' => '{jetexir_website}/addons/first-order-coupon',
      'settings_key'   => $this->addonID,
    );
  }
}
