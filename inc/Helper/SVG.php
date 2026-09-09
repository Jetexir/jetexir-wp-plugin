<?php

namespace Jetexir\Helper;

defined( 'ABSPATH' ) || exit;

class SVG {
  /**
   * Build the base allowed tags array for SVG markup.
   *
   * Used by both {@see Sanitizing::svgAllowedTags()} and
   * {@see Media::addSvgToKses()} so the whitelisted elements and
   * attributes stay in sync between wp_kses and upload sanitization.
   *
   * @return array Nested array of element => attributes suitable for wp_kses.
   *
   * @since 1.2
   *
   */
  public static function allowedTags(): array {
    return array(
      'svg'      => array(
        'xml:space'       => true,
        'xmlns:x'         => true,
        'xmlns:i'         => true,
        'xmlns:graph'     => true,
        'class'           => true,
        'aria-hidden'     => true,
        'aria-labelledby' => true,
        'role'            => true,
        'xmlns'           => true,
        'xmlns:xlink'     => true,
        'width'           => true,
        'height'          => true,
        'viewbox'         => true, // <= Must be lower case!
        'fill'            => true,
        'x'               => true,
        'y'               => true,
        'style'           => true,
        'version'         => true,
        'transform'       => true,
      ),
      'g'        => array(
        'class'           => true,
        'transform'       => true,
        'd'               => true,
        'id'              => true,
        'fill'            => true,
        'fill-rule'       => true,
        'stroke'          => true,
        'stroke-width'    => true,
        'strokewidth'     => true,
        'stroke-linecap'  => true,
        'stroke-linejoin' => true,
        'data-name'       => true,
      ),
      'title'    => array( 'title' => true ),
      'defs'     => array(),
      'style'    => array(
        'type' => true,
      ),
      'circle'   => array(
        'class'           => true,
        'cx'              => true,
        'cy'              => true,
        'r'               => true,
        'fill'            => true,
        'stroke'          => true,
        'stroke-width'    => true,
        'stroke-linecap'  => true,
        'stroke-linejoin' => true,
      ),
      'ellipse'  => array(
        'class'           => true,
        'id'              => true,
        'cx'              => true,
        'cy'              => true,
        'rx'              => true,
        'ry'              => true,
        'fill'            => true,
        'stroke'          => true,
        'stroke-width'    => true,
        'stroke-linecap'  => true,
        'stroke-linejoin' => true,
      ),
      'path'     => array(
        'class'           => true,
        'transform'       => true,
        'd'               => true,
        'fill'            => true,
        'fill-rule'       => true,
        'clip-rule'       => true,
        'sketch:type'     => true,
        'stroke'          => true,
        'stroke-width'    => true,
        'strokewidth'     => true,
        'stroke-linecap'  => true,
        'stroke-linejoin' => true,
        'style'           => true,
      ),
      'line'     => array(
        'id'              => true,
        'class'           => true,
        'x1'              => true,
        'y1'              => true,
        'x2'              => true,
        'y2'              => true,
        'stroke'          => true,
        'stroke-width'    => true,
        'stroke-linecap'  => true,
        'stroke-linejoin' => true,
      ),
      'polygon'  => array(
        'points' => true
      ),
      'polyline' => array(
        'id'     => true,
        'points' => true
      ),
      'rect'     => array(
        'x'            => true,
        'y'            => true,
        'width'        => true,
        'height'       => true,
        'fill'         => true,
        'stroke'       => true,
        'stroke-width' => true,
        'transform'    => true,
      ),
    );
  }
}
