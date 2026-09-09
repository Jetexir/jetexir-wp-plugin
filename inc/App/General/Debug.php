<?php

namespace Jetexir\App\General;

use Jetexir\Helper\Notice;
use Jetexir\Settings\Settings;

defined( 'ABSPATH' ) || exit;

class Debug {
  private const sectionID = 'debug';

  public function __construct() {
    add_filter( 'jetexir_general_settings_sections', [ $this, 'addSectionSettings' ] );
    add_action( 'jetexir_admin_init', [ $this, 'addNotice' ] );
  }

  public function addNotice( $tab ): void {
    if ( Settings::get( 'debug_mode', false ) ) {
      Notice::add( 'dashboard', esc_html__( 'Debug mode is enabled!', 'jetexir' ), 'warning' );
    }
  }

  public function addSectionSettings( array $sections ): array {
    $settings = [
      'start_grid_debug_mode' => array(
        'title' => esc_html__( 'Debugging', 'jetexir' ),
        'type'  => 'startGrid',
      ),
      'debug_mode'            => array(
        'id'       => 'debug_mode',
        'title'    => esc_html__( 'Enable debug mode', 'jetexir' ),
        'type'     => 'toggle',
        'value'    => 1,
        'default'  => false,
        'desc'     => esc_html__( 'By enabling this option, the uncompressed version of the JS and CSS files will be loaded.', 'jetexir' ),
        'sanitize' => 'bool'
      ),
      'end_grid_debug_mode'   => array(
        'type' => 'endGrid',
      )
    ];

    $sections[ self::sectionID ] = array(
      'title'    => esc_html__( 'Debug', 'jetexir' ),
      'desc'     => esc_html__( 'Debug Settings', 'jetexir' ),
      'icon'     => '<svg version="1.1" id="Icons" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 32 32" xml:space="preserve" fill="#000000"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <style type="text/css"> .st0{fill:none;stroke:#873eff;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;stroke-miterlimit:10;} .st1{fill:none;stroke:#873eff;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;} .st2{fill:none;stroke:#873eff;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:5.2066,0;} </style> <ellipse class="st0" cx="16" cy="17.5" rx="10" ry="10.5"></ellipse> <path class="st0" d="M11,8.4C11.3,5.9,13.4,4,16,4c2.6,0,4.7,1.9,5,4.4"></path> <line class="st0" x1="2" y1="17" x2="6" y2="17"></line> <line class="st0" x1="26" y1="17" x2="30" y2="17"></line> <line class="st0" x1="5" y1="8" x2="8.1" y2="11"></line> <line class="st0" x1="27.1" y1="8" x2="24" y2="11"></line> <path class="st0" d="M16,7v7.1c0,4.6-2.4,8.9-6.3,11.5"></path> <path class="st0" d="M16,7v7.1c0,4.6,2.4,8.9,6.3,11.5"></path> <line class="st0" x1="5" y1="26" x2="7.7" y2="23.4"></line> <line class="st0" x1="27.1" y1="26" x2="24.3" y2="23.3"></line> </g></svg>',
      'settings' => $settings
    );

    return $sections;
  }
}
