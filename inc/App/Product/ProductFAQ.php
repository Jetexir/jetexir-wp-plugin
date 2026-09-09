<?php

namespace Jetexir\App\Product;

defined( 'ABSPATH' ) || exit;

use Jetexir\Addons\Addon;
use Jetexir\Helper\{Cache, Param, PostMeta, Sanitizing, Schema, Templates};
use Jetexir\Interfaces\AddonInterface;

class ProductFAQ extends Addon implements AddonInterface {
  public string $icon = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="#873eff" stroke-width="1.5"/><path stroke="#873eff" stroke-linecap="round" stroke-width="1.5" d="M10.125 8.875a1.875 1.875 0 1 1 2.828 1.615c-.475.281-.953.708-.953 1.26V13"/><circle cx="12" cy="16" r="1" fill="#873eff"/></svg>';
  public string $addonID = 'product-faq';
  public string $currentTab = 'product';
  public string $currentSection = 'faq';
  private const maxProductFAQs = 10;

  public function initAction(): void {
    // Admin
    add_filter( 'woocommerce_product_data_tabs', [ $this, 'adminProductTab' ] );
    add_filter( 'woocommerce_product_data_panels', [ $this, 'adminProductSettings' ] );
    add_action( 'woocommerce_process_product_meta', [ $this, 'adminProductSaveMeta' ] );

    // Front
    add_filter( 'woocommerce_product_tabs', [ $this, 'productTab' ], 9999 );
    // FAQ schema (Product + FAQPage, linked via mainEntity)
    add_action( 'wp_head', [ $this, 'printFAQSchema' ] );
  }

  /**
   * Build the merged FAQ list for a product.
   *
   * Merges global FAQs (Settings) and per-product FAQs (post meta) in the
   * order defined by the `global_position` setting, then runs the public
   * filter `jetexir_product_faq_items`.
   *
   * @param int $productID Product (post) ID.
   *
   * @return array Merged FAQ items, each with `question` and `answer` keys.
   */
  private function getMergedFAQs( int $productID ): array {
    $cached = Cache::get( 'product_faq_items_' . $productID, false );
    if ( is_array( $cached ) ) {
      return $cached;
    }

    $globalPosition = $this->getSetting( 'global_position', 'before' );
    $globalFAQs     = $this->getSetting( 'product_faq', [] );
    $productFAQs    = PostMeta::get( $productID, JETEXIR_INPUT_PREFIX . 'product_faq' );
    $productFAQs    = is_array( $productFAQs ) ? $productFAQs : [];

    $FAQs = $globalPosition === 'before'
      ? array_merge( $globalFAQs, $productFAQs )
      : array_merge( $productFAQs, $globalFAQs );

    /** @var array $FAQs */
    $FAQs = (array) apply_filters( 'jetexir_product_faq_items', $FAQs, $productID );

    // Defensive: strip incomplete entries so schema consumers never see
    // an Answer with an empty name.
    $FAQItems = array_values( array_filter( $FAQs, static function ( $item ): bool {
      return ! empty( trim( (string) ( $item['question'] ?? '' ) ) )
             && ! empty( trim( (string) ( $item['answer'] ?? '' ) ) );
    } ) );
    Cache::set( 'product_faq_items_' . $productID, $FAQItems );

    return $FAQItems;
  }

  /**
   * Build the top-level schema wrapper(s) for a product.
   *
   * Emits a single `FAQPage` block whose `mainEntity` holds the product
   * FAQs. Google reads this alongside the `Product` block that
   * `WC_Structured_Data` already emits on product pages, and AI search
   * engines index the FAQPage entity directly.
   *
   * @param int $productID Product (post) ID.
   *
   * @return array Wrapper blocks (0 or 1).
   */
  public function buildGlobalFAQSchema( int $productID ): array {
    if ( ! $this->shouldDisplaySchema( $productID ) ) {
      return array();
    }

    $block = $this->buildFAQPageBlock( $productID );

    return $block === null ? array() : array( $block );
  }

  /**
   * Build a `Product` block that embeds the FAQs as `mainEntity`.
   *
   * Public helper for consumers that want a single `Product` JSON-LD
   * block (with the FAQ questions attached) instead of a standalone
   * `FAQPage`. Returns null when the product has no FAQ items.
   *
   * @param int $productID Product (post) ID.
   *
   * @return array|null
   */
  public function buildProductWithFAQsSchema( int $productID ): ?array {
    if ( ! $this->shouldDisplaySchema( $productID ) ) {
      return null;
    }

    return Schema::product(
      get_permalink( $productID ),
      $this->buildMainEntities( $productID )
    );
  }

  private function shouldDisplaySchema( int $productID ): bool {
    // Respect the per-product tab toggle: no tab, no schema.
    $enable = PostMeta::get( $productID, JETEXIR_INPUT_PREFIX . 'product_faq_enable' );
    $enable = $enable === '' ? 1 : (int) $enable;

    if ( $enable === 0 ) {
      return false;
    }

    return ! empty( $this->getMergedFAQs( $productID ) );
  }

  private function buildFAQPageBlock( int $productID ): ?array {
    return Schema::faqPage(
      $this->buildMainEntities( $productID ),
      get_permalink( $productID ) . '#faq'
    );
  }

  private function buildMainEntities( int $productID ): array {
    $FAQs = $this->getMergedFAQs( $productID );

    /**
     * FAQ schema items
     *
     * Filter the items that become schema `mainEntity` entries. Use this
     * to add/remove FAQs for schema only (the visible tab still uses
     * `jetexir_product_faq_items`).
     *
     * @param array $FAQs Merged FAQ items.
     * @param int $productID Current product ID.
     *
     * @return array FAQ items.
     *
     * @since 1.0
     */
    $FAQs = (array) apply_filters( 'jetexir_product_faq_schema_items', $FAQs, $productID );

    return Schema::questions( $FAQs );
  }

  /**
   * Print the FAQ structured data on single product pages.
   *
   * Emits a standalone `FAQPage` block. WooCommerce's own
   * `WC_Structured_Data` already emits a `Product` block; Google and
   * AI search read them together. For a single `Product` block with
   * FAQs attached, use `buildProductWithFAQsSchema()`.
   *
   * @return void
   */
  public function printFAQSchema(): void {
    if ( ! is_product() ) {
      return;
    }

    $productID = (int) get_the_ID();
    if ( ! $productID ) {
      return;
    }

    if ( ! $this->getSetting( 'enable_schema', true ) ) {
      return;
    }

    $blocks = $this->buildGlobalFAQSchema( $productID );

    if ( empty( $blocks ) ) {
      return;
    }

    Schema::print( $blocks[0] );
  }

  public function productTabContent(): void {
    $productID  = get_the_ID();
    $buttonIcon = $this->getSetting( 'button_icon', 'chevron' );
    $FAQs       = $this->getMergedFAQs( $productID );

    /**
     * Product FAQ title
     *
     * @param array $FAQs FAQ tab title
     * @param string $productID Current product ID
     *
     * @return string FAQ title
     *
     * @since 1.0
     *
     */
    $title = (string) apply_filters( 'jetexir_product_faq_tab_title', $this->getSetting( 'tab_title', esc_html__( 'FAQs', 'jetexir' ) ), $productID );

    Templates::load( Templates::getPath( 'product-faq/product_faq.php' ), array(
      'title' => $title,
      'items' => $FAQs,
      'icon'  => $this->getIcon( $buttonIcon ),
    ) );
  }

  public function productTab( $tabs ) {
    $productID = wc_get_product()->get_id();
    $enable    = PostMeta::get( $productID, JETEXIR_INPUT_PREFIX . 'product_faq_enable' );
    $enable    = $enable === '' ? 1 : (int) $enable;
    if ( $enable === 0 || ! $this->productHasFAQs( $productID ) ) {
      return $tabs;
    }

    /**
     * Product FAQ title
     *
     * @param array $FAQs FAQ tab title
     * @param string $productID Current product ID
     *
     * @return string FAQ title
     *
     * @since 1.0
     *
     */
    $title = (string) apply_filters( 'jetexir_product_faq_tab_title', $this->getSetting( 'tab_title', esc_html__( 'FAQs', 'jetexir' ) ), $productID );

    /**
     * Product FAQ title
     *
     * @param array $FAQs FAQ tab priority
     * @param string $productID Current product ID
     *
     * @return int FAQ tab priority
     *
     * @since 1.0
     *
     */
    $priority = (int) apply_filters( 'jetexir_product_faq_tab_priority', 50, $productID );

    $tabs['jetexir_product_faq'] = array(
      'title'    => $title,
      'priority' => $priority,
      'callback' => [ $this, 'productTabContent' ],
    );

    return $tabs;
  }

  private function productHasFAQs( $productID ): bool {
    $globalFAQs = $this->getSetting( 'product_faq', [] );
    if ( is_array( $globalFAQs ) && count( $globalFAQs ) ) {
      return true;
    }

    $productFAQs = PostMeta::get( $productID, JETEXIR_INPUT_PREFIX . 'product_faq' );

    return is_array( $productFAQs ) && count( $productFAQs );
  }

  private function getIcon( $icon ): string {
    if ( $icon === 'chevron' ) {
      return '<i class="jetexir-icon-chevron-down"></i>';

    } elseif ( $icon === 'chevrons' ) {
      return '<i class="jetexir-icon-chevrons-down"></i>';

    } elseif ( $icon === 'arrow' ) {
      return '<i class="jetexir-icon-arrow-down"></i>';

    } elseif ( $icon === 'arrow-circle' ) {
      return '<i class="jetexir-icon-circle-down"></i>';

    } elseif ( $icon === 'plus' ) {
      return '<i class="jetexir-icon-plus"></i>';
    }

    return '';
  }

  public function adminProductSaveMeta( $productID ): void {
    $enable = (int) Sanitizing::bool( Param::post( JETEXIR_INPUT_PREFIX . 'product_faq_enable' ) );
    PostMeta::update( $productID, JETEXIR_INPUT_PREFIX . 'product_faq_enable', $enable );

    $FAQs = Param::post( JETEXIR_INPUT_PREFIX . 'product_faq' );
    if ( is_array( $FAQs ) ) {
      foreach ( $FAQs as $index => $faq ) {
        $faq = array_map( 'trim', $faq );
        if ( implode( $faq ) === '' ) {
          unset( $FAQs[ $index ] );
        }
      }
      $FAQs = array_values( $FAQs );

      PostMeta::update( $productID, JETEXIR_INPUT_PREFIX . 'product_faq', $FAQs );
    }
  }

  public function adminProductTab( $tabs ) {
    $tabs[ JETEXIR_PLUGIN_KEY . '_faq_control' ] = array(
      'label'  => esc_html__( 'FAQs', 'jetexir' ),
      'target' => JETEXIR_PLUGIN_KEY . '_faq_control'
    );

    return $tabs;
  }

  public function adminProductSettings(): void {
    $productID = get_the_ID();
    $enable    = PostMeta::get( $productID, JETEXIR_INPUT_PREFIX . 'product_faq_enable' );
    $enable    = $enable === '' ? 1 : (int) $enable;
    $FAQs      = PostMeta::get( $productID, JETEXIR_INPUT_PREFIX . 'product_faq' );
    $FAQs      = is_array( $FAQs ) ? $FAQs : [];
    ?>
    <div id="<?php echo esc_html( JETEXIR_PLUGIN_KEY ) . '_faq_control' ?>"
         class="panel woocommerce_options_panel"
         style="display: none">
      <div class="options_group">
        <?php
        woocommerce_wp_checkbox( array(
          'id'      => JETEXIR_INPUT_PREFIX . 'product_faq_enable',
          'name'    => JETEXIR_INPUT_PREFIX . 'product_faq_enable',
          'label'   => esc_html__( 'Enable Product FAQ', 'jetexir' ),
          'value'   => $enable === 1 ? 1 : 0,
          'cbvalue' => 1
        ) );

        echo '<p><strong>' . esc_html__( 'Product FAQs', 'jetexir' ) . '</strong></p>';

        for ( $i = 1; $i <= self::maxProductFAQs; $i ++ ) {
          $index = $i - 1;
          woocommerce_wp_text_input( array(
            'id'          => JETEXIR_INPUT_PREFIX . 'product_faq_question_' . $index,
            'name'        => JETEXIR_INPUT_PREFIX . 'product_faq[' . $index . '][question]',
            'label'       => esc_html__( 'Question', 'jetexir' ) . ' ' . $i,
            'type'        => 'text',
            'placeholder' => esc_html__( 'Question', 'jetexir' ),
            'value'       => $FAQs[ $index ]['question'] ?? '',
          ) );

          woocommerce_wp_textarea_input( array(
            'id'          => JETEXIR_INPUT_PREFIX . 'product_faq_answer_' . $index,
            'name'        => JETEXIR_INPUT_PREFIX . 'product_faq[' . $index . '][answer]',
            'label'       => esc_html__( 'Answer', 'jetexir' ) . ' ' . $i,
            'rows'        => 3,
            'placeholder' => esc_html__( 'Answer', 'jetexir' ),
            'value'       => $FAQs[ $index ]['answer'] ?? '',
          ) );

          if ( $i !== self::maxProductFAQs ) {
            echo '<hr>';
          }
        }
        ?>
      </div>
    </div>
    <?php
  }

  public function addSectionSettings( $sections ) {
    $sections[ $this->currentSection ] = array(
      'title'        => esc_html__( 'FAQ', 'jetexir' ),
      'desc'         => esc_html__( 'Product frequently asked questions', 'jetexir' ),
      'icon'         => $this->icon,
      'settings_key' => $this->addonID,
      'settings'     => array(
        'product_faq_start_grid_1' => array(
          'id'    => 'product_faq_start_grid_1',
          'title' => esc_html__( 'Frequently asked questions', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'enable_schema'            => array(
          'id'       => 'enable_schema',
          'title'    => esc_html__( 'Enable FAQ schema', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
          'desc'     => esc_html__( 'Emit valid FAQPage JSON-LD on product pages for Google rich results and AI search.', 'jetexir' ),
        ),
        'tab_title'                => array(
          'id'          => 'tab_title',
          'title'       => esc_html__( 'Title', 'jetexir' ),
          'type'        => 'text',
          'default'     => esc_html__( 'FAQs', 'jetexir' ),
          'placeholder' => esc_html__( 'FAQs', 'jetexir' ),
          'desc'        => esc_html__( 'Product FAQ tab title', 'jetexir' )
        ),
        'global_position'          => array(
          'id'       => 'global_position',
          'title'    => esc_html__( 'Global FAQ position', 'jetexir' ),
          'type'     => 'select',
          'options'  => array(
            'before' => esc_html__( 'Before Product FAQs', 'jetexir' ),
            'after'  => esc_html__( 'After Product FAQs', 'jetexir' ),
          ),
          'default'  => 'before',
          'sanitize' => 'text'
        ),
        'button_icon'              => array(
          'id'       => 'button_icon',
          'title'    => esc_html__( 'Button icon', 'jetexir' ),
          'type'     => 'radioInline',
          'default'  => 'chevron',
          'options'  => array(
            'chevron'      => '<i class="jetexir-icon-chevron-down"></i>',
            'chevrons'     => '<i class="jetexir-icon-chevrons-down"></i>',
            'arrow'        => '<i class="jetexir-icon-arrow-down"></i>',
            'arrow-circle' => '<i class="jetexir-icon-circle-down"></i>',
            'plus'         => '<i class="jetexir-icon-plus"></i>',
          ),
          'sanitize' => 'text'
        ),
        'product_faq_end_grid_1'   => array(
          'type' => 'endgrid',
        ),

        'product_faq_start_grid_3'              => array(
          'id'    => 'product_faq_start_grid_3',
          'title' => esc_html__( 'Global FAQs', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'product_faq_start_repeatable'          => array(
          'id'         => 'product_faq_start_repeatable',
          'title'      => esc_html__( 'Global FAQs', 'jetexir' ),
          'max_repeat' => 10,
          'type'       => 'startRepeatable',
        ),
        'product_faq_start_repeatable_elements' => array(
          'id'    => 'product_faq',
          'title' => esc_html__( 'FAQ', 'jetexir' ),
          'type'  => 'startRepeatableElements',
        ),
        'product_faq_question'                  => array(
          'id'          => 'product_faq_question',
          'title'       => esc_html__( 'Question', 'jetexir' ),
          'placeholder' => esc_html__( 'Question', 'jetexir' ),
          'type'        => 'text'
        ),
        'product_faq_answer'                    => array(
          'id'         => 'product_faq_answer',
          'title'      => esc_html__( 'Answer', 'jetexir' ),
          'type'       => 'textarea',
          'attributes' => array(
            'rows'        => 2,
            'placeholder' => esc_html__( 'Answer', 'jetexir' ),
            'resize'      => 'none'
          )
        ),
        'product_faq_end_repeatable_elements'   => array(
          'type' => 'endRepeatableElements',
        ),
        'product_faq_end_repeatable'            => array(
          'add_text' => esc_html__( 'Add', 'jetexir' ),
          'type'     => 'endRepeatable',
        ),
        'product_faq_end_grid_3'                => array(
          'type' => 'endgrid',
        ),
      )
    );

    return $sections;
  }

  public function info(): array {
    return array(
      'id'             => $this->addonID,
      'title'          => esc_html__( 'Products FAQ', 'jetexir' ),
      'desc'           => esc_html__( 'Add an accordion FAQ section to individual product pages.', 'jetexir' ),
      'tags'           => [ esc_html__( 'Product', 'jetexir' ) ],
      'cat'            => 'product',
      'icon'           => $this->icon,
      'more_info_link' => '{jetexir_website}/addons/faq-section',
      'settings_key'   => $this->addonID,
    );
  }
}
