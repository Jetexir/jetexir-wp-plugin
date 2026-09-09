<?php

namespace Jetexir\Helper;

defined( 'ABSPATH' ) || exit;

class Schema {

  /**
   * Build a schema.org `Question` entity from a raw FAQ item.
   *
   * Returns null when the question or the answer is empty after
   * sanitization, so callers can drop incomplete entries.
   *
   * @param string $question Raw question text.
   * @param string $answer   Raw answer HTML.
   *
   * @return array|null Question entity, or null when incomplete.
   */
  public static function question( $question, $answer ): ?array {
    $name = trim( wp_strip_all_tags( (string) $question, true ) );
    $text = trim( wp_kses_post( (string) $answer ) );

    if ( $name === '' || $text === '' ) {
      return null;
    }

    return array(
      '@type'          => 'Question',
      'name'           => $name,
      'acceptedAnswer' => array(
        '@type' => 'Answer',
        'text'  => $text,
      ),
    );
  }

  /**
   * Build `Question` entities from raw FAQ items.
   *
   * Each item needs `question` and `answer` keys; incomplete items
   * are dropped.
   *
   * @param array $items Raw FAQ items.
   *
   * @return array Question entities.
   */
  public static function questions( $items ): array {
    $entities = array();

    foreach ( (array) $items as $item ) {
      if ( ! is_array( $item ) ) {
        continue;
      }

      $entity = self::question( $item['question'] ?? '', $item['answer'] ?? '' );

      if ( $entity !== null ) {
        $entities[] = $entity;
      }
    }

    return $entities;
  }

  /**
   * Wrap entities in an `FAQPage` JSON-LD block.
   *
   * @param array  $entities Question entities for `mainEntity`.
   * @param string $id       Optional `@id` for the block.
   *
   * @return array|null FAQPage block, or null when there are no entities.
   */
  public static function faqPage( $entities, $id = '' ): ?array {
    $entities = array_values( (array) $entities );

    if ( empty( $entities ) ) {
      return null;
    }

    $block = array(
      '@context'   => 'https://schema.org',
      '@type'      => 'FAQPage',
      'mainEntity' => $entities,
    );

    if ( $id !== '' ) {
      $block['@id'] = $id;
    }

    return $block;
  }

  /**
   * Wrap entities in a `Product` JSON-LD block.
   *
   * @param string $url      Product URL used for the `@id` (`URL#product`).
   * @param array  $entities Entities for `mainEntity`.
   *
   * @return array|null Product block, or null when there are no entities.
   */
  public static function product( $url, $entities ): ?array {
    $entities = array_values( (array) $entities );

    if ( empty( $entities ) ) {
      return null;
    }

    return array(
      '@context'   => 'https://schema.org',
      '@type'      => 'Product',
      '@id'        => rtrim( (string) $url, '#' ) . '#product',
      'mainEntity' => $entities,
    );
  }

  /**
   * Build a `BreadcrumbList` block.
   *
   * @param array  $trail Ordered trail, each item with `name` and optional `item` URL.
   * @param string $id    Optional `@id` for the block.
   *
   * @return array|null BreadcrumbList block, or null when empty.
   */
  public static function breadcrumbList( $trail, $id = '' ): ?array {
    $items = array();

    foreach ( array_values( (array) $trail ) as $index => $crumb ) {
      if ( ! is_array( $crumb ) ) {
        continue;
      }

      $name = trim( wp_strip_all_tags( (string) ( $crumb['name'] ?? '' ) ) );
      $item = trim( (string) ( $crumb['item'] ?? $crumb['url'] ?? '' ) );

      if ( $name === '' ) {
        continue;
      }

      $entry = array(
        '@type'    => 'ListItem',
        'position' => $index + 1,
        'name'     => $name,
      );

      if ( $item !== '' ) {
        $entry['item'] = esc_url_raw( $item );
      }

      $items[] = $entry;
    }

    if ( empty( $items ) ) {
      return null;
    }

    $block = array(
      '@context'        => 'https://schema.org',
      '@type'           => 'BreadcrumbList',
      'itemListElement' => $items,
    );

    if ( $id !== '' ) {
      $block['@id'] = $id;
    }

    return $block;
  }

  /**
   * Build an `Organization` block.
   *
   * @param array $args Organization data: `name`, `url`, `logo`, `sameAs` (string[]).
   *
   * @return array|null Organization block, or null when name is empty.
   */
  public static function organization( $args ): ?array {
    $args = (array) $args;
    $name = trim( wp_strip_all_tags( (string) ( $args['name'] ?? '' ) ) );

    if ( $name === '' ) {
      return null;
    }

    $block = array(
      '@context' => 'https://schema.org',
      '@type'    => 'Organization',
      'name'     => $name,
    );

    if ( ! empty( $args['url'] ) ) {
      $block['url'] = esc_url_raw( (string) $args['url'] );
    }

    if ( ! empty( $args['logo'] ) ) {
      $block['logo'] = esc_url_raw( (string) $args['logo'] );
    }

    $sameAs = array_values( array_filter( array_map( 'esc_url_raw', (array) ( $args['sameAs'] ?? [] ) ) ) );

    if ( ! empty( $sameAs ) ) {
      $block['sameAs'] = $sameAs;
    }

    if ( ! empty( $args['id'] ) ) {
      $block['@id'] = rtrim( (string) $args['id'], '#' ) . '#organization';
    }

    return $block;
  }

  /**
   * Build a `PostalAddress` block.
   *
   * @param array $args Address parts: `streetAddress`, `addressLocality`, `addressRegion`, `postalCode`, `addressCountry`.
   *
   * @return array|null PostalAddress block, or null when all parts are empty.
   */
  public static function postalAddress( $args ): ?array {
    $map = array(
      'streetAddress'   => 'streetAddress',
      'addressLocality' => 'addressLocality',
      'addressRegion'   => 'addressRegion',
      'postalCode'      => 'postalCode',
      'addressCountry'  => 'addressCountry',
    );

    $block = array(
      '@type' => 'PostalAddress',
    );

    foreach ( $map as $key => $field ) {
      $value = trim( wp_strip_all_tags( (string) ( (array) $args[ $key ] ?? '' ) ) );

      if ( $value !== '' ) {
        $block[ $field ] = $value;
      }
    }

    return count( $block ) > 1 ? $block : null;
  }

  /**
   * Build an `Offer` block.
   *
   * @param array $args Offer data: `price`, `priceCurrency`, `availability`, `url`, `sku`, `priceValidUntil`.
   *
   * @return array|null Offer block, or null when price is empty.
   */
  public static function offer( $args ): ?array {
    $args  = (array) $args;
    $price = trim( (string) ( $args['price'] ?? '' ) );

    if ( $price === '' ) {
      return null;
    }

    $block = array(
      '@type' => 'Offer',
      'price' => $price,
    );

    if ( ! empty( $args['priceCurrency'] ) ) {
      $block['priceCurrency'] = strtoupper( trim( (string) $args['priceCurrency'] ) );
    }

    if ( ! empty( $args['availability'] ) ) {
      $availability = trim( (string) $args['availability'] );
      $block['availability'] = strpos( $availability, 'schema.org' ) !== false ? $availability : 'https://schema.org/' . ltrim( $availability, '/' );
    }

    if ( ! empty( $args['url'] ) ) {
      $block['url'] = esc_url_raw( (string) $args['url'] );
    }

    if ( ! empty( $args['sku'] ) ) {
      $block['sku'] = trim( wp_strip_all_tags( (string) $args['sku'] ) );
    }

    if ( ! empty( $args['priceValidUntil'] ) ) {
      $block['priceValidUntil'] = trim( (string) $args['priceValidUntil'] );
    }

    return $block;
  }

  /**
   * Build an `AggregateRating` block.
   *
   * @param float $ratingValue Average rating value.
   * @param int   $reviewCount Number of reviews.
   * @param int   $bestRating  Best rating value.
   * @param int   $worstRating Worst rating value.
   *
   * @return array|null AggregateRating block, or null when count is zero.
   */
  public static function aggregateRating( $ratingValue, $reviewCount, $bestRating = 5, $worstRating = 1 ): ?array {
    $reviewCount = (int) $reviewCount;

    if ( $reviewCount <= 0 ) {
      return null;
    }

    return array(
      '@type'       => 'AggregateRating',
      'ratingValue' => (string) $ratingValue,
      'reviewCount' => $reviewCount,
      'bestRating'  => (string) $bestRating,
      'worstRating' => (string) $worstRating,
    );
  }

  /**
   * Build a `Review` block.
   *
   * @param array $args Review data: `author`, `ratingValue`, `reviewBody`, `datePublished`, `bestRating`, `worstRating`.
   *
   * @return array|null Review block, or null when author and body are empty.
   */
  public static function review( $args ): ?array {
    $args   = (array) $args;
    $author = trim( wp_strip_all_tags( (string) ( $args['author'] ?? '' ) ) );
    $body   = trim( wp_kses_post( (string) ( $args['reviewBody'] ?? $args['body'] ?? '' ) ) );

    if ( $author === '' && $body === '' ) {
      return null;
    }

    $block = array(
      '@type' => 'Review',
    );

    if ( $author !== '' ) {
      $block['author'] = array(
        '@type' => 'Person',
        'name'  => $author,
      );
    }

    if ( isset( $args['ratingValue'] ) && $args['ratingValue'] !== '' ) {
      $block['reviewRating'] = array(
        '@type'       => 'Rating',
        'ratingValue' => (string) $args['ratingValue'],
        'bestRating'  => (string) ( $args['bestRating'] ?? 5 ),
        'worstRating' => (string) ( $args['worstRating'] ?? 1 ),
      );
    }

    if ( $body !== '' ) {
      $block['reviewBody'] = $body;
    }

    if ( ! empty( $args['datePublished'] ) ) {
      $block['datePublished'] = trim( (string) $args['datePublished'] );
    }

    return $block;
  }

  /**
   * Build a `Brand` block.
   *
   * @param string $name Brand name.
   *
   * @return array|null Brand block, or null when empty.
   */
  public static function brand( $name ): ?array {
    $name = trim( wp_strip_all_tags( (string) $name ) );

    if ( $name === '' ) {
      return null;
    }

    return array(
      '@type' => 'Brand',
      'name'  => $name,
    );
  }

  /**
   * Build a `Person` block.
   *
   * @param string $name Person name.
   * @param string $url  Optional URL.
   *
   * @return array|null Person block, or null when empty.
   */
  public static function person( $name, $url = '' ): ?array {
    $name = trim( wp_strip_all_tags( (string) $name ) );

    if ( $name === '' ) {
      return null;
    }

    $block = array(
      '@type' => 'Person',
      'name'  => $name,
    );

    if ( $url !== '' ) {
      $block['url'] = esc_url_raw( $url );
    }

    return $block;
  }

  /**
   * Build an `ImageObject` block.
   *
   * @param string $url     Image URL.
   * @param string $caption Optional caption.
   *
   * @return array|null ImageObject block, or null when URL is empty.
   */
  public static function imageObject( $url, $caption = '' ): ?array {
    $url = esc_url_raw( trim( (string) $url ) );

    if ( $url === '' ) {
      return null;
    }

    $block = array(
      '@type' => 'ImageObject',
      'url'   => $url,
    );

    $caption = trim( wp_strip_all_tags( (string) $caption ) );

    if ( $caption !== '' ) {
      $block['caption'] = $caption;
    }

    return $block;
  }

  /**
   * Build a `WebSite` block with optional `SearchAction`.
   *
   * @param string $name               Site name.
   * @param string $url                Site URL.
   * @param string $searchUrlTemplate  Search URL template containing `{search_term_string}`.
   *
   * @return array|null WebSite block, or null when name and URL are empty.
   */
  public static function webSite( $name, $url, $searchUrlTemplate = '' ): ?array {
    $name = trim( wp_strip_all_tags( (string) $name ) );
    $url  = esc_url_raw( trim( (string) $url ) );

    if ( $name === '' && $url === '' ) {
      return null;
    }

    $block = array(
      '@context' => 'https://schema.org',
      '@type'    => 'WebSite',
    );

    if ( $name !== '' ) {
      $block['name'] = $name;
    }

    if ( $url !== '' ) {
      $block['url'] = $url;
    }

    $searchUrlTemplate = trim( (string) $searchUrlTemplate );

    if ( $searchUrlTemplate !== '' ) {
      $block['potentialAction'] = array(
        '@type'       => 'SearchAction',
        'target'      => esc_url_raw( $searchUrlTemplate ),
        'query-input' => 'required name=search_term_string',
      );
    }

    return $block;
  }

  /**
   * Wrap blocks in a `@graph` container.
   *
   * @param array $blocks List of JSON-LD blocks.
   *
   * @return array|null Graph block, or null when empty.
   */
  public static function graph( $blocks ): ?array {
    $blocks = array_values( array_filter( (array) $blocks ) );

    if ( empty( $blocks ) ) {
      return null;
    }

    return array(
      '@context' => 'https://schema.org',
      '@graph'   => $blocks,
    );
  }

  /**
   * Print a JSON-LD block as a script tag.
   *
   * Does nothing when the block is empty.
   *
   * @param array $block JSON-LD block.
   *
   * @return void
   */
  public static function print( $block ): void {
    if ( empty( $block ) || ! is_array( $block ) ) {
      return;
    }

    echo '<script type="application/ld+json">' . wp_json_encode( $block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
  }
}
