<?php

namespace Jetexir\App\WordPress;

defined( 'ABSPATH' ) || exit;

use Jetexir\Helper\SVG;
use Jetexir\Settings\Settings;

class Media {
  private const sectionID = 'media';

  public function __construct() {
    add_filter( 'jetexir_wordpress_settings_sections', [ $this, 'addSectionSettings' ] );
    add_filter( 'wp_kses_allowed_html', [ $this, 'addSvgToKses' ], 10, 2 );

    if ( Settings::get( 'svg_enable', true ) ) {
      add_filter( 'upload_mimes', [ $this, 'addSvgToMedia' ] );
      add_filter( 'image_downsize', [ $this, 'fixSvgSize' ], 10, 2 );
    }
  }

  public function addSvgToKses( $tags, $context ) {
    if ( $context === 'post' && is_array( $tags ) && ! isset( $tags['svg'] ) ) {
      $tags = array_merge( $tags, SVG::allowedTags() );
    }

    return $tags;
  }

  public function addSvgToMedia( $mimes ) {
    $mimes['svg'] = 'image/svg+xml';

    return $mimes;
  }

  /**
   * Removes the width and height attributes of <img> tags for SVG
   *
   * Without this filter, the width and height are set to "1" since
   * WordPress core can't seem to figure out an SVG file's dimensions.
   *
   * For SVG:s, returns an array with file url, width and height set
   * to null, and false for 'is_intermediate'.
   *
   * @wp-hook image_downsize
   *
   * @param mixed $out Value to be filtered
   * @param int $id Attachment ID for image.
   *
   * @return bool|array False if not in admin or not SVG. Array otherwise.
   */
  public function fixSvgSize( $out, $id ) {
    $url = wp_get_attachment_url( $id );
    $ext = pathinfo( $url, PATHINFO_EXTENSION );

    if ( 'svg' !== $ext || is_admin() ) {
      return false;
    }

    return array( $url, null, null, false );
  }

  public function addSectionSettings( array $sections ): array {
    $settings = [
      'start_grid_svg' => array(
        'title' => 'SVG',
        'type'  => 'startGrid',
      ),
      'svg_enable'     => array(
        'id'       => 'svg_enable',
        'title'    => esc_html__( 'Enable SVG support', 'jetexir' ),
        'type'     => 'toggle',
        'value'    => 1,
        'default'  => true,
        'desc'     => esc_html__( 'Allows upload SVG Files into your Media library', 'jetexir' ),
        'sanitize' => 'bool'
      ),
      'end_grid_svg'   => array(
        'type' => 'endGrid',
      )
    ];

    $sections[ self::sectionID ] = array(
      'title'    => esc_html__( 'Media', 'jetexir' ),
      'desc'     => esc_html__( 'Media Settings', 'jetexir' ),
      'icon'     => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><g stroke="#873eff" stroke-width="1.5"><path d="M2 14c0-3.771 0-5.657 1.172-6.828S6.229 6 10 6h4c3.771 0 5.657 0 6.828 1.172S22 10.229 22 14s0 5.657-1.172 6.828S17.771 22 14 22h-4c-3.771 0-5.657 0-6.828-1.172S2 17.771 2 14Z"/><path d="m4 7-.012-1c.112-.931.347-1.574.837-2.063C5.765 3 7.279 3 10.307 3h3.211c3.028 0 4.541 0 5.482.937.49.489.725 1.132.837 2.063v1"/><circle cx="17.5" cy="10.5" r="1.5"/><path stroke-linecap="round" d="m2 14.5 1.752-1.533a2.3 2.3 0 0 1 3.14.105l4.29 4.29a2 2 0 0 0 2.564.222l.299-.21a3 3 0 0 1 3.731.225L21 20.5"/></g></svg>',
      'settings' => $settings
    );

    return $sections;
  }
}
