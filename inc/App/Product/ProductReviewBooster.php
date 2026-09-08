<?php

namespace Jetexir\App\Product;

defined( 'ABSPATH' ) || exit;

use Jetexir\Addons\Addon;
use Jetexir\Helper\{Assets, Cache, Nonce, Param, Sanitizing, WooCommerce};
use Jetexir\Interfaces\AddonInterface;

/**
 * Product Review Booster addon
 *
 * Performance layer for the native WooCommerce product reviews. Keeps
 * WooCommerce reviews as the source of truth and removes the extra
 * per-request cost of showing them:
 *
 *  - Cached aggregates: the product rating average and review count are
 *    stored as a transient (and mirrored to a post meta fallback) so the
 *    product page does not run the aggregate queries on every load.
 *  - Lazy review list: the review list markup is rendered via AJAX after
 *    the page loads, so the initial product page TTFB is not increased.
 *  - Conditional loading: the addon's script and style are only enqueued
 *    on single product pages.
 *
 * Identifier template: classes `jetexir-prb-*`, data table id none,
 * localized object `JetexirProductReviewBooster`, AJAX action
 * `jetexir_prb_reviews`.
 *
 * @package Jetexir\App\Product
 */
class ProductReviewBooster extends Addon implements AddonInterface {
  /**
   * Unique addon identifier.
   *
   * @var string
   */
  public string $addonID = 'product-review-booster';

  /**
   * Admin tab the addon settings belong to.
   *
   * @var string
   */
  public string $currentTab = 'product';

  /**
   * Cache key prefix for the cached aggregates (used with the Cache helper).
   *
   * @var string
   */
  private const CACHE_TRANSIENT_PREFIX = 'jetexir_prb_aggregate_';

  /**
   * Post meta key used as a persistent fallback for the cached aggregates.
   *
   * @var string
   */
  private const CACHE_META_KEY = '_jetexir_prb_aggregate';

  /**
   * Register the addon WordPress/WooCommerce hooks.
   *
   * @return void
   */
  public function initAction(): void {
    // Register the settings section with the Product tab.
    add_filter( 'jetexir_product_settings_sections', [ $this, 'addSectionSettings' ] );

    // Cached aggregates.
    add_filter( 'woocommerce_product_get_rating_counts', [ $this, 'filterRatingCounts' ], 10, 2 );
    add_filter( 'woocommerce_product_get_review_count', [ $this, 'filterReviewCount' ], 10, 2 );
    add_filter( 'woocommerce_product_get_average_rating', [ $this, 'filterAverageRating' ], 10, 2 );

    // Invalidate the cache when reviews change.
    add_action( 'comment_post', [ $this, 'invalidateProductCache' ], 10, 3 );
    add_action( 'comment_unapproved_to_approved', [ $this, 'invalidateOnStatusChange' ] );
    add_action( 'comment_approved_to_unapproved', [ $this, 'invalidateOnStatusChange' ] );
    add_action( 'comment_approved_to_spam', [ $this, 'invalidateOnStatusChange' ] );
    add_action( 'comment_approved_to_trash', [ $this, 'invalidateOnStatusChange' ] );
    add_action( 'trashed_comment', [ $this, 'invalidateProductCacheByComment' ] );
    add_action( 'deleted_comment', [ $this, 'invalidateProductCacheByComment' ] );
    add_action( 'spam_comment', [ $this, 'invalidateProductCacheByComment' ] );
    add_action( 'edit_comment', [ $this, 'invalidateProductCacheByComment' ] );

    // Lazy review list.
    add_action( 'wp_ajax_jetexir_prb_reviews', [ $this, 'ajaxReviews' ] );
    add_action( 'wp_ajax_nopriv_jetexir_prb_reviews', [ $this, 'ajaxReviews' ] );

    // Replace the native review output with the lazy placeholder when enabled.
    add_action( 'template_redirect', [ $this, 'templateRedirectAction' ] );

    // Keep WooCommerce from double-printing the review form when lazy loading.
    add_filter( 'comments_open', [ $this, 'keepCommentsOpen' ], 10, 2 );
  }

  /**
   * Register the frontend rendering hooks on single product pages.
   *
   * Hooked to the `template_redirect` action.
   *
   * @return void
   */
  public function templateRedirectAction(): void {
    if ( ! WooCommerce::isProduct() || ! $this->getSetting( 'lazy_reviews', true ) ) {
      return;
    }

    // Replace the native reviews tab with the lazy list panel. The
    // `woocommerce_product_tabs` filter receives the $tabs array and must
    // return it (a real filter, not an action).
    add_filter( 'woocommerce_product_tabs', [ $this, 'addLazyReviewsTab' ], 11, 1 );
  }

  /**
   * Always keep comments open on products so the review form stays reachable
   * while the list itself is lazy loaded.
   *
   * Hooked to the `comments_open` filter.
   *
   * @param bool $open Whether the comments are open.
   * @param int $postID Post ID.
   *
   * @return bool
   */
  public function keepCommentsOpen( $open, $postID ): bool {
    if ( $open || get_post_type( $postID ) !== 'product' ) {
      return $open;
    }

    return $this->getSetting( 'lazy_reviews', true )
           && $this->getSetting( 'keep_form', true );
  }

  /**
   * Add the lazy reviews tab to the product tabs.
   *
   * Hooked to the `woocommerce_product_tabs` filter.
   *
   * @param array $tabs Product tabs.
   *
   * @return array Product tabs.
   */
  public function addLazyReviewsTab( $tabs ): array {
    global $product;

    if ( ! $product instanceof \WC_Product ) {
      return $tabs;
    }

    // Restore the reviews tab if a theme removed it and the admin wants the
    // lazy list in its place.
    $tabs['reviews'] = array(
      'title'    => $this->getReviewsTabTitle( $product ),
      'priority' => 30,
      'callback' => [ $this, 'printLazyReviewsPanel' ],
    );

    return $tabs;
  }

  /**
   * Build the reviews tab title, using the cached review count when enabled.
   *
   * @param \WC_Product $product Product object.
   *
   * @return string Tab title.
   */
  private function getReviewsTabTitle( $product ): string {
    $title = esc_html__( 'Reviews', 'jetexir' );

    if ( $this->getSetting( 'show_count_in_tab', true ) ) {
      $aggregate = $this->getAggregate( $product->get_id() );
      $count     = (int) ( $aggregate['count'] ?? 0 );

      if ( $count > 0 ) {
        /* translators: %d: review count */
        $title = sprintf( esc_html__( 'Reviews (%d)', 'jetexir' ), $count );
      }
    }

    return $title;
  }

  /**
   * Print the lazy reviews placeholder markup.
   *
   * Renders the theme's own review markup (`comments_template()`) for the
   * first page of reviews, then wraps it in a placeholder that the JS
   * appends more pages to. The "Load more" button is placed between the
   * review list and the review form so the visual flow is: summary,
   * list, load-more, form.
   *
   * Hooked as the reviews tab callback.
   *
   * @return void
   */
  public function printLazyReviewsPanel(): void {
    global $product, $wp_query;

    if ( ! $product instanceof \WC_Product ) {
      return;
    }

    $productID = $product->get_id();
    $aggregate = $this->getAggregate( $productID );

    // Prime the global comment query with the first page of approved reviews
    // so `comments_template()` renders the theme's review list instead of an
    // empty list. We save and restore $wp_query->comments so the regular
    // pagination math in core is not affected.
    $pageSize  = (int) $this->getSetting( 'per_page', 10 );
    $primeArgs = array(
      'post_id' => $productID,
      'status'  => 'approve',
      'type'    => 'review',
      'number'  => $pageSize,
      'paged'   => 1,
      'orderby' => 'comment_date_gmt',
      'order'   => 'DESC',
    );

    $primeComments     = get_comments( $primeArgs );
    $primeCount        = (int) ( $aggregate['count'] ?? 0 );
    $savedComments     = $wp_query->comments ?? null;
    $savedCommentCount = $wp_query->comment_count ?? null;

    $wp_query->comments      = $primeComments;
    $wp_query->comment_count = $primeCount;

    // Capture the theme's full reviews markup and split it into the
    // list block (ol.commentlist) and the form block (div#review_form)
    // so we can place the "Load more" button between them.
    //if ( $this->getSetting( 'keep_form', true ) ) {
    ob_start();
    comments_template();
    $templateHtml = (string) ob_get_clean();
    /*} else {
      // Form disabled by the admin: render the list only.
      $listOnly = '<ol class="commentlist">';
      wp_list_comments( apply_filters( 'woocommerce_product_review_list_args', array( 'callback' => 'woocommerce_comments' ) ) );
      $listOnly     .= '</ol>';
      $templateHtml = '<div id="comments"><div class="jetexir-prb-list-inner">' . $listOnly . '</div></div>';
    }*/

    $listHtml = $this->extractBlock( $templateHtml, '<div id="comments"' );

    $formHtml = '';
    if ( $this->getSetting( 'keep_form', true ) ) {
      $formHtml = $this->extractBlock( $templateHtml, '<div id="review_form"' );
    }

    ?>
    <div id="reviews" class="woocommerce-Reviews jetexir-prb-wrap"
         data-product-id="<?php echo esc_attr( $productID ); ?>"
         data-page-size="<?php echo esc_attr( $pageSize ); ?>"
         data-has-more="<?php echo esc_attr( $primeCount > $pageSize ? '1' : '0' ); ?>">
      <div class="jetexir-prb-summary">
        <?php if ( $this->getSetting( 'show_summary', true ) && $primeCount > 0 ) : ?>
          <div class="jetexir-prb-summary-average">
            <?php echo wp_kses_post( wc_get_rating_html( (float) $aggregate['average'] ) ); ?>
            <strong><?php echo esc_html( number_format_i18n( (float) $aggregate['average'], 1 ) ); ?></strong>
          </div>
          <p class="jetexir-prb-summary-count">
            <?php
            printf(
            /* translators: %d: review count */
              esc_html( _n( 'Based on %d review', 'Based on %d reviews', $primeCount, 'jetexir' ) ),
              $primeCount
            );
            ?>
          </p>
        <?php endif; ?>
      </div>

      <div class="jetexir-prb-list" aria-live="polite">
        <?php
        // Print the theme's list markup (rendered by comments_template
        // with our primed $wp_query->comments).
        echo $listHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        // "Load more" button between the list and the form.
        ?>
        <div class="jetexir-prb-more-wrap">
          <button type="button" class="jetexir-prb-more-button jetexir-button button alt" hidden>
            <?php esc_html_e( 'Load more reviews', 'jetexir' ); ?>
          </button>
          <p class="jetexir-prb-loading" hidden>
            <?php esc_html_e( 'Loading more reviews...', 'jetexir' ); ?>
          </p>
        </div>
        <?php
        // Print the form block, or nothing when the form is disabled.
        echo $formHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        ?>
      </div>
    </div>
    <?php

    // Restore the global comment query so other code on the page is
    // unaffected by our priming.
    $wp_query->comments      = $savedComments;
    $wp_query->comment_count = $savedCommentCount;
  }

  /**
   * Extract the outermost block from a chunk of HTML that begins with
   * the given opening tag, returning the matching outer block (tag
   * included) or an empty string if not found.
   *
   * @param string $html Source HTML.
   * @param string $start Opening tag, e.g. `<div id="comments"`.
   *
   * @return string Block HTML.
   */
  private function extractBlock( string $html, string $start ): string {
    $openPos = strpos( $html, $start );

    if ( $openPos === false ) {
      return '';
    }

    // Find the matching closing tag for the same element.
    if ( ! preg_match( '/^<([a-z0-9]+)/i', $start, $tagMatch ) ) {
      return '';
    }

    $tagName = strtolower( $tagMatch[1] );
    $cursor  = $openPos;
    $depth   = 0;

    while ( $cursor < strlen( $html ) ) {
      $openTag  = '<' . $tagName;
      $closeTag = '</' . $tagName . '>';

      $nextOpen  = stripos( $html, $openTag, $cursor );
      $nextClose = stripos( $html, $closeTag, $cursor );

      if ( $nextClose === false ) {
        return '';
      }

      if ( $nextOpen !== false && $nextOpen < $nextClose ) {
        // Make sure the next occurrence is a real tag, not e.g. inside
        // a string. We only need to know if a same-name tag opens,
        // so a simple substring check is enough.
        $depth ++;
        $cursor = $nextOpen + strlen( $openTag );
        continue;
      }

      $depth --;

      if ( 0 === $depth ) {
        return substr( $html, $openPos, ( $nextClose + strlen( $closeTag ) ) - $openPos );
      }

      $cursor = $nextClose + strlen( $closeTag );
    }

    return '';
  }

  /**
   * AJAX endpoint: return a page of approved reviews for a product.
   *
   * Hooked to `wp_ajax_jetexir_prb_reviews` and `wp_ajax_nopriv_...`.
   *
   * @return void
   */
  public function ajaxReviews(): void {
    if ( ! Nonce::verify() ) {
      wp_send_json_error( array(
        'error'   => 'invalid-nonce',
        'message' => esc_html__( 'Security check failed, please refresh the page.', 'jetexir' ),
      ), 403 );
    }

    $productID = Sanitizing::int( Param::post( 'product_id' ) );
    $paged     = max( 1, Sanitizing::int( Param::post( 'paged', 1 ) ) );
    $pageSize  = max( 1, min( 50, Sanitizing::int( Param::post( 'page_size', 10 ) ) ) );

    if ( ! $productID || get_post_type( $productID ) !== 'product' ) {
      wp_send_json_error( array(
        'error'   => 'invalid-product',
        'message' => esc_html__( 'Invalid product.', 'jetexir' ),
      ), 400 );
    }

    $comments = get_comments( array(
      'post_id' => $productID,
      'status'  => 'approve',
      'type'    => 'review',
      'number'  => $pageSize,
      'paged'   => $paged,
      'orderby' => 'comment_date_gmt',
      'order'   => 'DESC',
    ) );

    $items = array();

    foreach ( $comments as $comment ) {
      $verified = false;

      if ( class_exists( 'WC_Comments' ) && method_exists( 'WC_Comments', 'get_comment_order' ) ) {
        $verified = wc_review_is_from_verified_owner( $comment->comment_ID );
      }

      $items[] = array(
        'id'       => (int) $comment->comment_ID,
        'author'   => get_comment_author( $comment ),
        'avatar'   => get_avatar( $comment, 60 ),
        'rating'   => (int) get_comment_meta( $comment->comment_ID, 'rating', true ),
        'verified' => (bool) $verified,
        'date'     => get_comment_date( 'F j, Y', $comment ),
        'content'  => wpautop( get_comment_text( $comment ) ),
      );
    }

    wp_send_json_success( array(
      'items'     => $items,
      'paged'     => $paged,
      'page_size' => $pageSize,
      'found'     => count( $items ),
      'more'      => count( $items ) === $pageSize,
    ) );
  }

  /**
   * Get the cached aggregate (average, count, rating distribution) for a product.
   *
   * Reads through the Cache helper (object cache first, then DB transient),
   * falls back to post meta, then computes and stores both. The lifetime is
   * controlled by the `cache_ttl` setting (hours); `0` means no expiration.
   *
   * @param int $productID Product ID.
   *
   * @return array Aggregate data.
   */
  public function getAggregate( int $productID ): array {
    $cached = Cache::get( self::CACHE_TRANSIENT_PREFIX . $productID );

    if ( is_array( $cached ) && isset( $cached['average'], $cached['count'] ) ) {
      return $cached;
    }

    $meta = get_post_meta( $productID, self::CACHE_META_KEY, true );
    if ( is_array( $meta ) && isset( $meta['average'], $meta['count'] ) ) {
      Cache::set( self::CACHE_TRANSIENT_PREFIX . $productID, $meta, $this->getCacheTTL() );

      return $meta;
    }

    return $this->rebuildAggregate( $productID );
  }

  /**
   * Recompute and store the aggregate for a product.
   *
   * @param int $productID Product ID.
   *
   * @return array Aggregate data.
   */
  public function rebuildAggregate( int $productID ): array {
    global $wpdb;

    $aggregate = array(
      'average'       => 0.0,
      'count'         => 0,
      'rating_counts' => array(),
    );

    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT meta_value AS rating, COUNT(*) AS total
         FROM {$wpdb->commentmeta} AS cm
         INNER JOIN {$wpdb->comments} AS c ON c.comment_ID = cm.comment_id
         WHERE cm.meta_key = 'rating'
           AND c.comment_post_ID = %d
           AND c.comment_approved = '1'
           AND c.comment_type = 'review'
         GROUP BY meta_value",
        $productID
      )
    );

    if ( $rows ) {
      $total  = 0;
      $sum    = 0.0;
      $counts = array();

      foreach ( $rows as $row ) {
        $rating            = (int) $row->rating;
        $counts[ $rating ] = (int) $row->total;
        $total             += (int) $row->total;
        $sum               += $rating * (int) $row->total;
      }

      ksort( $counts );

      $aggregate['count']   = $total;
      $aggregate['average'] = $total > 0 ? round( $sum / $total, 4 ) : 0.0;
      // WooCommerce expects a rating => count map with all five ratings.
      $aggregate['rating_counts'] = array_replace(
        array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 ),
        $counts
      );
    }

    update_post_meta( $productID, self::CACHE_META_KEY, $aggregate );
    Cache::set( self::CACHE_TRANSIENT_PREFIX . $productID, $aggregate, $this->getCacheTTL() );

    return $aggregate;
  }

  /**
   * Invalidate the cached aggregate for a product.
   *
   * @param int $productID Product ID.
   *
   * @return void
   */
  public function invalidateProductCache( int $productID ): void {
    Cache::delete( self::CACHE_TRANSIENT_PREFIX . $productID );
    delete_post_meta( $productID, self::CACHE_META_KEY );
  }

  /**
   * Invalidate the cache for the product a comment belongs to.
   *
   * Hooked to comment lifecycle actions that receive a comment ID.
   *
   * @param int|string $commentID Comment ID.
   *
   * @return void
   */
  public function invalidateProductCacheByComment( $commentID ): void {
    $comment = get_comment( $commentID );

    if ( ! $comment || (int) $comment->comment_post_ID <= 0 ) {
      return;
    }

    if ( get_post_type( $comment->comment_post_ID ) !== 'product' ) {
      return;
    }

    $this->invalidateProductCache( (int) $comment->comment_post_ID );
  }

  /**
   * Invalidate the cache for the product a comment belongs to.
   *
   * Hooked to comment transition actions that receive a comment object.
   *
   * @param \WP_Comment $comment Comment object.
   *
   * @return void
   */
  public function invalidateOnStatusChange( $comment ): void {
    $commentID = is_object( $comment ) ? $comment->comment_ID : $comment;
    $this->invalidateProductCacheByComment( $commentID );
  }

  /**
   * Transient lifetime in seconds, from the `cache_ttl` setting (hours).
   *
   * @return int
   */
  private function getCacheTTL(): int {
    $hours = (int) $this->getSetting( 'cache_ttl', 12 );

    if ( $hours <= 0 ) {
      // WooCommerce-style "never expire": use 30 days, invalidated on review events anyway.
      return 30 * DAY_IN_SECONDS;
    }

    return $hours * HOUR_IN_SECONDS;
  }

  /**
   * Serve cached aggregates through the WooCommerce product filters so every
   * consumer (stars, schema, loop, blocks) benefits from the cache.
   *
   * Hooked to `woocommerce_product_get_review_count`.
   *
   * @param mixed $count Default review count.
   * @param \WC_Product $product Product object.
   *
   * @return mixed
   */
  public function filterReviewCount( $count, $product ) {
    if ( ! $this->getSetting( 'cache_aggregates', true ) ) {
      return $count;
    }

    $aggregate = $this->getAggregate( $product->get_id() );

    return isset( $aggregate['count'] ) ? (int) $aggregate['count'] : $count;
  }

  /**
   * Serve the cached average rating.
   *
   * Hooked to `woocommerce_product_get_average_rating`.
   *
   * @param mixed $average Default average rating.
   * @param \WC_Product $product Product object.
   *
   * @return mixed
   */
  public function filterAverageRating( $average, $product ) {
    if ( ! $this->getSetting( 'cache_aggregates', true ) ) {
      return $average;
    }

    $aggregate = $this->getAggregate( $product->get_id() );

    return isset( $aggregate['average'] ) ? (float) $aggregate['average'] : $average;
  }

  /**
   * Serve the cached rating distribution.
   *
   * Hooked to `woocommerce_product_get_rating_counts`.
   *
   * @param mixed $counts Rating distribution.
   * @param \WC_Product $product Product object.
   *
   * @return mixed
   */
  public function filterRatingCounts( $counts, $product ) {
    if ( ! $this->getSetting( 'cache_aggregates', true ) ) {
      return $counts;
    }

    $aggregate = $this->getAggregate( $product->get_id() );

    return isset( $aggregate['rating_counts'] ) ? $aggregate['rating_counts'] : $counts;
  }

  /**
   * Enqueue the addon's script and style on single product pages only.
   *
   * Hooked to the `wp_enqueue_scripts` action.
   *
   * @return void
   */
  public function wpEnqueueScriptsAction(): void {
    if ( ! WooCommerce::isProduct() ) {
      return;
    }

    if ( ! $this->getSetting( 'lazy_reviews', true ) ) {
      return;
    }

    $pluginVersion = Assets::getVersion();
    $debugName     = JETEXIR_DEBUG_MODE ? '' : '.min';
    $styleHandle   = JETEXIR_PLUGIN_KEY . '-product-review-booster-style';
    $scriptHandle  = JETEXIR_PLUGIN_KEY . '-product-review-booster-script';

    wp_enqueue_style( $styleHandle,
      Assets::url( 'css/product-review-booster' . $debugName . '.css' ),
      false, $pluginVersion );

    wp_enqueue_script( $scriptHandle,
      Assets::url( 'js/product-review-booster' . $debugName . '.js' ),
      array( JETEXIR_PLUGIN_KEY . '-global' ), $pluginVersion, array( 'in_footer' => true, 'strategy' => 'defer' ) );

    wp_localize_script( $scriptHandle, 'JetexirProductReviewBooster', array(
      'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
      'nonce'     => Nonce::create(),
      'emptyText' => esc_html__( 'There are no reviews yet.', 'jetexir' ),
      'loadMore'  => esc_html__( 'Load more reviews', 'jetexir' ),
      'errorText' => esc_html__( 'Could not load reviews. Please try again.', 'jetexir' ),
      'verified'  => esc_html__( 'Verified owner', 'jetexir' ),
    ) );
  }

  /**
   * Add the settings section under the Product tab.
   *
   * Hooked to the `jetexir_product_settings_sections` filter.
   *
   * @param array $sections Admin sections.
   *
   * @return array Admin sections.
   */
  public function addSectionSettings( array $sections ): array {
    $sections[ $this->addonID ] = array(
      'title'        => esc_html__( 'Review Booster', 'jetexir' ),
      'desc'         => esc_html__( 'Make the native WooCommerce reviews load faster. Cached rating aggregates, lazy review list, and zero frontend weight outside product pages.', 'jetexir' ),
      'settings_key' => $this->addonID,
      'settings'     => array(
        'startgrid_cache'  => array(
          'title' => esc_html__( 'Cached aggregates', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'cache_aggregates' => array(
          'id'       => 'cache_aggregates',
          'title'    => esc_html__( 'Cache rating aggregates', 'jetexir' ),
          'desc'     => esc_html__( 'Serve the average rating, review count, and star distribution from a cache instead of recalculating them on every page load.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'cache_ttl'        => array(
          'id'         => 'cache_ttl',
          'title'      => esc_html__( 'Cache lifetime (hours)', 'jetexir' ),
          'desc'       => esc_html__( 'How long the aggregate cache lives. The cache is refreshed automatically whenever a review is added, approved, edited, or deleted. Set 0 for no expiration.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 12,
          'sanitize'   => 'int',
          'attributes' => array(
            'min'  => 0,
            'max'  => 168,
            'step' => 1,
          ),
        ),
        'endgrid_cache'    => array(
          'type' => 'endgrid',
        ),

        'startgrid_lazy'    => array(
          'title' => esc_html__( 'Lazy review list', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'lazy_reviews'      => array(
          'id'       => 'lazy_reviews',
          'title'    => esc_html__( 'Lazy load the review list', 'jetexir' ),
          'desc'     => esc_html__( 'Load the review list via AJAX after the page renders, keeping the product page response light.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'per_page'          => array(
          'id'         => 'per_page',
          'title'      => esc_html__( 'Reviews per page', 'jetexir' ),
          'desc'       => esc_html__( 'Number of reviews loaded per AJAX request.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 10,
          'sanitize'   => 'int',
          'attributes' => array(
            'min'  => 1,
            'max'  => 50,
            'step' => 1,
          ),
        ),
        'show_summary'      => array(
          'id'       => 'show_summary',
          'title'    => esc_html__( 'Show summary header', 'jetexir' ),
          'desc'     => esc_html__( 'Show the average rating and total review count above the list.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'show_count_in_tab' => array(
          'id'       => 'show_count_in_tab',
          'title'    => esc_html__( 'Show count in tab title', 'jetexir' ),
          'desc'     => esc_html__( 'Append the cached review count to the Reviews tab title, e.g. Reviews (12).', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'keep_form'         => array(
          'id'       => 'keep_form',
          'title'    => esc_html__( 'Keep review form', 'jetexir' ),
          'desc'     => esc_html__( 'Render the native WooCommerce review form under the lazy list.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'endgrid_lazy'      => array(
          'type' => 'endgrid',
        ),
      ),
    );

    return $sections;
  }

  /**
   * Get the addon information.
   *
   * @return array Addon title, description, tags, category, icon, and more info link.
   */
  public function info(): array {
    $icon = '<svg xmlns="http://www.w3.org/2000/svg" width="256" height="256" fill="none" viewBox="0 -0.5 25 25"><path stroke="#873eff" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5.5 12a7 7 0 0 0 11.027 5.726L19.5 18v-6a7 7 0 1 0-14 0" clip-rule="evenodd"/></svg>';

    return array(
      'id'             => $this->addonID,
      'title'          => esc_html__( 'Review Booster', 'jetexir' ),
      'desc'           => esc_html__( 'Make the native WooCommerce reviews load faster. Cached rating aggregates, lazy review list, and zero frontend weight outside product pages.', 'jetexir' ),
      'tags'           => array( esc_html__( 'Review', 'jetexir' ), esc_html__( 'Comment', 'jetexir' ) ),
      'cat'            => 'product',
      'icon'           => $icon,
      'more_info_link' => '{jetexir_website}/addons/review-booster',
      'settings_key'   => $this->addonID,
    );
  }
}
