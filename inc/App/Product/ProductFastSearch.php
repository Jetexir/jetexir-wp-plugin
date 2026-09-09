<?php

namespace Jetexir\App\Product;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Enums\ProductStatus;
use Jetexir\Addons\Addon;
use Jetexir\Helper\{Assets, Nonce, Param, WooCommerce};
use Jetexir\Interfaces\AddonInterface;

class ProductFastSearch extends Addon implements AddonInterface {

  public string $addonID = 'product-fast-search';

  public string $currentTab = 'product';

  public string $currentSection = 'fast-search';
  public string $icon = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><path stroke="#873eff" stroke-linecap="round" stroke-width="1.6" d="m20 20-3.5-3.5M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z"/></svg>';

  private const AJAX_ACTION = 'jetexir_product_fast_search';

  public function initAction(): void {
    add_action( 'wp_ajax_' . self::AJAX_ACTION, [ $this, 'fastSearch' ] );
    add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, [ $this, 'fastSearch' ] );
  }

  /**
   * Enqueue the live search script and styles on the frontend.
   *
   * The script only scans for real search forms (an input named "s" inside a
   * form) so it is safe to load on every frontend page, including the
   * WooCommerce product search and the default WordPress search form.
   *
   * @return void
   */
  public function wpEnqueueScriptsAction(): void {
    if ( is_admin() || ! $this->getSetting( 'search_enable', true ) ) {
      return;
    }

    $pluginVersion = Assets::getVersion();
    $debugName     = JETEXIR_DEBUG_MODE ? '' : '.min';

    wp_enqueue_style(
      JETEXIR_PLUGIN_SLUG . '-product-fast-search-style',
      Assets::url( 'css/product-fast-search' . $debugName . '.css' ),
      [],
      $pluginVersion
    );

    wp_enqueue_script(
      JETEXIR_PLUGIN_SLUG . '-product-fast-search-script',
      Assets::url( 'js/product-fast-search' . $debugName . '.js' ),
      [ JETEXIR_PLUGIN_SLUG . '-global', 'jquery' ],
      $pluginVersion,
      [ 'in_footer' => true ]
    );

    wp_localize_script(
      JETEXIR_PLUGIN_SLUG . '-product-fast-search-script',
      JETEXIR_PLUGIN_KEYCAP . 'FastSearch',
      [
        'action'      => self::AJAX_ACTION,
        'nonce'       => Nonce::create(),
        'minChars'    => (int) $this->getSetting( 'search_min_chars', 3 ),
        'limit'       => (int) $this->getSetting( 'search_limit', 8 ),
        'showThumb'   => (bool) $this->getSetting( 'search_show_thumb', true ),
        'showPrice'   => (bool) $this->getSetting( 'search_show_price', true ),
        'showAddCart' => (bool) $this->getSetting( 'search_show_addcart', true ),
        'noResults'   => esc_html__( 'No results found.', 'jetexir' ),
        'searching'   => esc_html__( 'Searching...', 'jetexir' ),
      ]
    );
  }

  /**
   * AJAX live search endpoint.
   *
   * @return void
   */
  public function fastSearch(): void {
    if ( ! Nonce::verify() ) {
      wp_send_json_error( [
        'error'   => 'nonce-invalid',
        'message' => esc_html__( 'Security check failed, please refresh the page.', 'jetexir' ),
      ], 403 );
    }

    $term = trim( (string) Param::post( 's', '' ) );

    if ( $term === '' ) {
      wp_send_json_success( [ 'results' => [], 'count' => 0 ] );
    }

    $searchIn = $this->getSetting( 'search_in', [ 'product' ] );
    $searchIn = is_array( $searchIn ) ? array_filter( $searchIn ) : [ $searchIn ];
    $limit    = (int) $this->getSetting( 'search_limit', 8 );
    $limit    = $limit > 0 ? $limit : 8;

    if ( empty( $searchIn ) ) {
      wp_send_json_success( [ 'results' => [], 'count' => 0 ] );
    }

    $results          = [];
    $perTypeLimit     = max( 1, (int) ceil( $limit / count( $searchIn ) ) );
    $productPostTypes = wc_get_product_types() ? array_keys( wc_get_product_types() ) : [ 'product' ];
    $productPostTypes = array_merge( $productPostTypes, [ 'product' ] );

    foreach ( $searchIn as $postType ) {
      $remaining = $limit - count( $results );
      if ( $remaining <= 0 ) {
        break;
      }

      $typeLimit = min( $remaining, $perTypeLimit );

      if ( in_array( $postType, $productPostTypes, true ) ) {
        $results = array_merge( $results, $this->searchProducts( $term, $typeLimit ) );
      } else {
        $results = array_merge( $results, $this->searchPosts( $term, $postType, $typeLimit ) );
      }
    }

    wp_send_json_success( [ 'results' => $results, 'count' => count( $results ) ] );
  }

  /**
   * Search WooCommerce products (name, excerpt, content and SKU).
   *
   * @param string $term Search term.
   * @param int $limit Max results.
   *
   * @return array
   */
  private function searchProducts( string $term, int $limit ): array {
    $products = WooCommerce::getProducts( [
      's'          => $term,
      'limit'      => $limit,
      'status'     => ProductStatus::PUBLISH,
      'visibility' => 'search',
      'orderby'    => 'relevance',
      'order'      => 'DESC',
    ] );

    if ( empty( $products ) ) {
      return [];
    }

    $showThumb   = (bool) $this->getSetting( 'search_show_thumb', true );
    $showPrice   = (bool) $this->getSetting( 'search_show_price', true );
    $showAddCart = (bool) $this->getSetting( 'search_show_addcart', true );
    $results     = [];

    foreach ( $products as $product ) {
      if ( ! $product instanceof \WC_Product ) {
        continue;
      }

      $results[] = [
        'type'        => 'product',
        'id'          => $product->get_id(),
        'title'       => wp_strip_all_tags( $product->get_name() ),
        'url'         => esc_url( $product->get_permalink() ),
        'thumb'       => $showThumb ? wp_kses_post( $product->get_image( 'thumbnail' ) ) : '',
        'price'       => $showPrice ? wp_kses_post( $product->get_price_html() ) : '',
        'add_to_cart' => $showAddCart ? wp_kses_post( WooCommerce::getAddToCartButton( $product ) ) : '',
      ];
    }

    return $results;
  }

  /**
   * Search posts or pages by title/content.
   *
   * @param string $term Search term.
   * @param string $postType post|page.
   * @param int $limit Max results.
   *
   * @return array
   */
  private function searchPosts( string $term, string $postType, int $limit ): array {
    $posts = get_posts( [
      's'              => $term,
      'post_type'      => $postType,
      'post_status'    => 'publish',
      'posts_per_page' => $limit,
    ] );

    if ( empty( $posts ) ) {
      return [];
    }

    $showThumb = (bool) $this->getSetting( 'search_show_thumb', true );
    $results   = [];

    foreach ( $posts as $post ) {
      $results[] = [
        'type'        => $postType,
        'id'          => $post->ID,
        'title'       => wp_strip_all_tags( get_the_title( $post ) ),
        'url'         => esc_url( get_permalink( $post->ID ) ),
        'thumb'       => $showThumb ? wp_kses_post( get_the_post_thumbnail( $post->ID, 'thumbnail' ) ) : '',
        'price'       => '',
        'add_to_cart' => '',
      ];
    }

    return $results;
  }

  public function addSectionSettings( $sections ): array {
    $sections[ $this->currentSection ] = array(
      'title'        => esc_html__( 'Fast Search', 'jetexir' ),
      'desc'         => esc_html__( 'Live product search dropdown for the WordPress and WooCommerce search forms.', 'jetexir' ),
      'icon'         => $this->icon,
      'settings_key' => $this->addonID,
      'settings'     => array(
        'search_general_start_grid' => array(
          'title' => esc_html__( 'General', 'jetexir' ),
          'type'  => 'startGrid',
        ),
        'search_enable'             => array(
          'id'       => 'search_enable',
          'title'    => esc_html__( 'Enable fast search', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'desc'     => esc_html__( 'Show instant results under the search form as the user types.', 'jetexir' ),
          'sanitize' => 'bool',
        ),
        'search_min_chars'          => array(
          'id'         => 'search_min_chars',
          'title'      => esc_html__( 'Minimum characters', 'jetexir' ),
          'desc'       => esc_html__( 'Start searching after this many typed characters.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 3,
          'attributes' => array(
            'placeholder' => 3,
            'step'        => 1,
            'min'         => 1,
            'max'         => 10,
          ),
          'sanitize'   => 'int',
        ),
        'search_limit'              => array(
          'id'         => 'search_limit',
          'title'      => esc_html__( 'Results limit', 'jetexir' ),
          'desc'       => esc_html__( 'Maximum number of results shown in the dropdown.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 8,
          'attributes' => array(
            'placeholder' => 8,
            'step'        => 1,
            'min'         => 1,
            'max'         => 50,
          ),
          'sanitize'   => 'int',
        ),
        'search_in'                 => array(
          'id'         => 'search_in',
          'title'      => esc_html__( 'Search in', 'jetexir' ),
          'desc'       => esc_html__( 'Select the content types to include in live results.', 'jetexir' ),
          'type'       => 'postTypeSelect',
          'multiple'   => true,
          'args'       => array(
            'public' => true,
          ),
          'ignore'     => array( 'attachment' ),
          'default'    => array( 'product' ),
          'sanitize'   => 'array',
          'attributes' => array(
            'size' => 5,
          ),
        ),
        'search_general_end_grid'   => array(
          'type' => 'endgrid',
        ),

        'search_display_start_grid' => array(
          'title' => esc_html__( 'Display', 'jetexir' ),
          'type'  => 'startGrid',
        ),
        'search_show_thumb'         => array(
          'id'       => 'search_show_thumb',
          'title'    => esc_html__( 'Show thumbnail', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'search_show_price'         => array(
          'id'       => 'search_show_price',
          'title'    => esc_html__( 'Show price', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'search_show_addcart'       => array(
          'id'       => 'search_show_addcart',
          'title'    => esc_html__( 'Show add to cart', 'jetexir' ),
          'desc'     => esc_html__( 'Only applies to product results.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'search_display_end_grid'   => array(
          'type' => 'endgrid',
        ),
      ),
    );

    return $sections;
  }

  public function info(): array {

    return array(
      'id'             => $this->addonID,
      'title'          => esc_html__( 'Fast Search', 'jetexir' ),
      'desc'           => esc_html__( 'Live product search dropdown for WordPress and WooCommerce search forms.', 'jetexir' ),
      'tags'           => [ esc_html__( 'Product', 'jetexir' ) ],
      'cat'            => 'product',
      'icon'           => $this->icon,
      'more_info_link' => '{jetexir_website}/addons/fast-search',
      'settings_key'   => $this->addonID
    );
  }
}
