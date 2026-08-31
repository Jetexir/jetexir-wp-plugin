<?php

namespace Jetexir\App\Tools;

defined( 'ABSPATH' ) || exit;

use Jetexir\Addons\Addon;
use Jetexir\Enums\Colors;
use Jetexir\Helper\{Assets, WooCommerce};
use Jetexir\Interfaces\AddonInterface;

/**
 * Dashboard Styles addon
 *
 * Lets admins restyle the WooCommerce My Account dashboard. Provides:
 *  - four preset themes (default, modern, minimal, contrast),
 *  - customizable accent/background/text colors via the native WP color picker,
 *  - a configurable banner with its own colors and text,
 *  - a customizable welcome message (with avatar toggle),
 *  - typography controls (base font size, menu icon/text size, menu padding),
 *  - card radius and sidebar position.
 *
 * The compiled stylesheet `assets/css/dashboard-styles.css` ships the themes
 * and base rules, and the settings add an inline-style override on top so
 * per-addon details take effect without rebuilding assets.
 *
 * Identifier template: classes `jetexir-ds-*`, body class
 * `jetexir-ds-theme-<slug>`, inline CSS custom property `--jetexir-ds-*`.
 *
 * @package Jetexir\App\Tools
 */
class DashboardStyles extends Addon implements AddonInterface {
  /**
   * Unique addon identifier.
   *
   * @var string
   */
  public string $addonID = 'dashboard-styles';

  /**
   * Admin tab the addon settings belong to.
   *
   * @var string
   */
  public string $currentTab = 'tools';

  /**
   * Register the addon WordPress/WooCommerce hooks.
   *
   * @return void
   */
  public function initAction(): void {
    // Register the settings section under the Tools tab.
    add_filter( 'jetexir_tools_settings_sections', [ $this, 'addSectionSettings' ] );

    // Mark the body on the front end so the matching theme rules apply.
    add_filter( 'body_class', [ $this, 'addBodyClass' ] );

    // Render the banner and greeting on the dashboard content.
    add_action( 'woocommerce_account_content', [ $this, 'renderDashboardContent' ], 5 );
  }

  /**
   * Enqueue the compiled dashboard stylesheet and append an inline
   * style block built from the saved settings on the front end.
   *
   * Hooked to the `wp_enqueue_scripts` action.
   *
   * @return void
   */
  public function wpEnqueueScriptsAction(): void {
    $isAccount = is_account_page();

    if ( ! $isAccount ) {
      return;
    }

    $pluginVersion = Assets::getVersion();
    $debugName     = JETEXIR_DEBUG_MODE ? '' : '.min';
    $handle        = JETEXIR_PLUGIN_KEY . '-dashboard-styles-style';

    wp_enqueue_style( $handle,
      Assets::url( 'css/dashboard-styles' . $debugName . '.css' ),
      false, $pluginVersion );

    wp_add_inline_style( $handle, $this->buildInlineCSS() );
  }

  /**
   * Build the inline CSS that maps saved settings to CSS custom properties.
   *
   * @return string Inline CSS, ready to be appended to the compiled sheet.
   */
  private function buildInlineCSS(): string {
    $accent     = (string) $this->getSetting( 'accent_color', Colors::primary );
    $accentBg   = (string) $this->getSetting( 'accent_background', Colors::bg );
    $accentText = (string) $this->getSetting( 'accent_text_color', Colors::buttonText );
    $fontSize   = (int) $this->getSetting( 'font_size', 15 );
    $radius     = (int) $this->getSetting( 'card_radius', 8 );

    // The color picker stores values with a leading "#": strip it before
    // re-attaching a single "#" in the CSS output.
    $accent     = ltrim( $accent, '#' );
    $accentBg   = ltrim( $accentBg, '#' );
    $accentText = ltrim( $accentText, '#' );

    $menuIconSize = (int) $this->getSetting( 'menu_icon_size', 20 );
    $menuTextSize = (int) $this->getSetting( 'menu_text_size', 14 );
    $menuPadding  = (int) $this->getSetting( 'menu_padding', 10 );
    $cardPadding  = (int) $this->getSetting( 'card_padding', 15 );
    $shadowColor  = (string) $this->getSetting( 'card_shadow', Colors::primaryLight2 );

    // Ensure a single leading "#" on the color value. The color picker
    // already returns a full hex (e.g. "#873eff"), so we just normalize.
    $shadowColor = '#' . ltrim( $shadowColor, '#' );

    // Fixed shadow geometry with the admin-chosen hex color.
    $cardShadow = sprintf( '0 4px 12px %s', $shadowColor );

    $vars = sprintf(
      '--jetexir-ds-accent: #%s; --jetexir-ds-accent-bg: #%s; --jetexir-ds-accent-text: #%s; --jetexir-ds-font-size: %dpx; --jetexir-ds-card-radius: %dpx; --jetexir-ds-card-padding: %dpx; --jetexir-ds-menu-icon-size: %dpx; --jetexir-ds-menu-text-size: %dpx; --jetexir-ds-menu-padding: %dpx; --jetexir-ds-card-shadow: %s;',
      esc_attr( $accent ),
      esc_attr( $accentBg ),
      esc_attr( $accentText ),
      max( 12, $fontSize ),
      max( 0, $radius ),
      max( 0, $cardPadding ),
      max( 10, $menuIconSize ),
      max( 10, $menuTextSize ),
      max( 0, $menuPadding ),
      esc_attr( $cardShadow )
    );

    return sprintf(
      'body.woocommerce-account { %s }',
      $vars
    );
  }

  /**
   * Add the active theme as a body class so the matching theme rules
   * in the compiled stylesheet apply.
   *
   * @param array $classes Existing body classes.
   *
   * @return array Modified body classes.
   */
  public function addBodyClass( $classes ): array {
    if ( ! is_array( $classes ) ) {
      return $classes;
    }

    if ( ! WooCommerce::isDashboard() ) {
      return $classes;
    }

    $theme = (string) $this->getSetting( 'theme', 'default' );
    $valid = array( 'default', 'modern', 'minimal', 'contrast' );

    if ( ! in_array( $theme, $valid, true ) ) {
      $theme = 'default';
    }

    $classes[] = 'jetexir-ds-theme-' . $theme;

    $sidebar  = (string) $this->getSetting( 'sidebar_position', is_rtl() ? 'right' : 'left' );
    $sidebars = array( 'left', 'right', 'top' );

    if ( ! in_array( $sidebar, $sidebars, true ) ) {
      $sidebar = 'left';
    }

    $classes[] = 'jetexir-ds-sidebar-' . $sidebar;

    return $classes;
  }

  /**
   * Render the greeting and banner blocks at the top of the dashboard
   * content, using the saved settings.
   *
   * Hooked to `woocommerce_account_content` with a low priority so the
   * blocks appear above the default dashboard widgets.
   *
   * @return void
   */
  public function renderDashboardContent(): void {
    if ( ! WooCommerce::isDashboard() ) {
      return;
    }

    // Temporary diagnostic marker.
    if ( defined( 'JETEXIR_DEBUG_MODE' ) && JETEXIR_DEBUG_MODE ) {
      echo '<!-- DashboardStyles renderDashboardContent called -->';
    }

    $bannerEnabled   = (bool) $this->getSetting( 'banner_enabled', false );
    $bannerText      = (string) $this->getSetting( 'banner_text', '' );
    $bannerTextColor = (string) $this->getSetting( 'banner_text_color', Colors::text );
    $bannerBg        = (string) $this->getSetting( 'banner_background', Colors::primaryLight );
    $bannerBorder    = (string) $this->getSetting( 'banner_border', Colors::primaryLight2 );

    if ( $bannerEnabled && $bannerText !== '' ) {
      $bannerVars = sprintf(
        '--jetexir-ds-banner-text-color: #%s; --jetexir-ds-banner-background: #%s; --jetexir-ds-banner-border-color: #%s;',
        esc_attr( ltrim( $bannerTextColor, '#' ) ),
        esc_attr( ltrim( $bannerBg, '#' ) ),
        esc_attr( ltrim( $bannerBorder, '#' ) )
      );

      printf(
        '<div class="jetexir-ds-banner" style="%s">%s</div>',
        esc_attr( $bannerVars ),
        esc_html( $bannerText )
      );
    }

    $greetingEnabled = (bool) $this->getSetting( 'greeting_enabled', true );

    if ( $greetingEnabled ) {
      $raw  = (string) $this->getSetting( 'greeting_text', 'Hello, {customer_name}' );
      $user = wp_get_current_user();
      $name = $user->display_name ? $user->display_name : ( $user->user_login ?? '' );
      $text = str_replace( '{customer_name}', $name, $raw );

      $avatar = '';
      if ( (bool) $this->getSetting( 'show_avatar', true ) ) {
        $avatar = '<span class="jetexir-ds-greeting-avatar">' . get_avatar( $user->ID, 40 ) . '</span>';
      }

      printf(
        '<div class="jetexir-ds-greeting">%s<span>%s</span></div>',
        wp_kses_post( $avatar ),
        esc_html( $text )
      );
    }
  }

  /**
   * Add the dashboard style settings section under the Tools tab.
   *
   * @param array $sections Admin sections.
   *
   * @return array Admin sections.
   */
  public function addSectionSettings( array $sections ): array {
    $sections[ $this->addonID ] = array(
      'title'        => esc_html__( 'Dashboard Styles', 'jetexir' ),
      'desc'         => esc_html__( 'Restyle the WooCommerce My Account dashboard. Pick a theme, tune colors, add a banner, and customize the greeting.', 'jetexir' ),
      'settings_key' => $this->addonID,
      'settings'     => array(
        'startgrid_theme'  => array(
          'title' => esc_html__( 'Theme', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'theme'            => array(
          'id'       => 'theme',
          'title'    => esc_html__( 'Theme', 'jetexir' ),
          'desc'     => esc_html__( 'Preset visual style. "Default" leaves WooCommerce styling untouched.', 'jetexir' ),
          'type'     => 'select',
          'default'  => 'default',
          'sanitize' => 'text',
          'options'  => array(
            'default'  => esc_html__( 'Default (WooCommerce)', 'jetexir' ),
            'modern'   => esc_html__( 'Modern', 'jetexir' ),
            'minimal'  => esc_html__( 'Minimal', 'jetexir' ),
            'contrast' => esc_html__( 'Contrast', 'jetexir' ),
          ),
        ),
        'sidebar_position' => array(
          'id'       => 'sidebar_position',
          'title'    => esc_html__( 'Navigation position', 'jetexir' ),
          'desc'     => esc_html__( 'Where the account navigation menu appears relative to the content.', 'jetexir' ),
          'type'     => 'select',
          'default'  => is_rtl() ? 'right' : 'left',
          'sanitize' => 'text',
          'options'  => array(
            'left'  => esc_html__( 'Left', 'jetexir' ),
            'right' => esc_html__( 'Right', 'jetexir' ),
            'top'   => esc_html__( 'Top', 'jetexir' ),
          ),
        ),
        'endgrid_theme'    => array(
          'type' => 'endgrid',
        ),

        'startgrid_colors'  => array(
          'title' => esc_html__( 'Colors', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'accent_color'      => array(
          'id'       => 'accent_color',
          'title'    => esc_html__( 'Accent color', 'jetexir' ),
          'desc'     => esc_html__( 'Used for nav highlight, links, and buttons.', 'jetexir' ),
          'type'     => 'wpColorPicker',
          'default'  => Colors::primary,
          'sanitize' => 'color',
        ),
        'accent_background' => array(
          'id'       => 'accent_background',
          'title'    => esc_html__( 'Accent background', 'jetexir' ),
          'desc'     => esc_html__( 'Background of the active nav item.', 'jetexir' ),
          'type'     => 'wpColorPicker',
          'default'  => Colors::bg,
          'sanitize' => 'color',
        ),
        'accent_text_color' => array(
          'id'       => 'accent_text_color',
          'title'    => esc_html__( 'Accent text color', 'jetexir' ),
          'desc'     => esc_html__( 'Text color on top of the accent.', 'jetexir' ),
          'type'     => 'wpColorPicker',
          'default'  => Colors::buttonText,
          'sanitize' => 'color',
        ),
        'endgrid_colors'    => array(
          'type' => 'endgrid',
        ),

        'startgrid_banner'  => array(
          'title' => esc_html__( 'Banner', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'banner_enabled'    => array(
          'id'       => 'banner_enabled',
          'title'    => esc_html__( 'Enable banner', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => false,
          'sanitize' => 'bool',
        ),
        'banner_text'       => array(
          'id'       => 'banner_text',
          'title'    => esc_html__( 'Banner text', 'jetexir' ),
          'desc'     => esc_html__( 'Text shown in a banner at the top of the dashboard.', 'jetexir' ),
          'type'     => 'text',
          'default'  => '',
          'sanitize' => 'text',
        ),
        'banner_text_color' => array(
          'id'       => 'banner_text_color',
          'title'    => esc_html__( 'Banner text color', 'jetexir' ),
          'type'     => 'wpColorPicker',
          'default'  => Colors::text,
          'sanitize' => 'color',
        ),
        'banner_background' => array(
          'id'       => 'banner_background',
          'title'    => esc_html__( 'Banner background', 'jetexir' ),
          'type'     => 'wpColorPicker',
          'default'  => Colors::primaryLight,
          'sanitize' => 'color',
        ),
        'banner_border'     => array(
          'id'       => 'banner_border',
          'title'    => esc_html__( 'Banner border color', 'jetexir' ),
          'type'     => 'wpColorPicker',
          'default'  => Colors::primaryLight2,
          'sanitize' => 'color',
        ),
        'endgrid_banner'    => array(
          'type' => 'endgrid',
        ),

        'startgrid_greeting' => array(
          'title' => esc_html__( 'Welcome message', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'greeting_enabled'   => array(
          'id'       => 'greeting_enabled',
          'title'    => esc_html__( 'Enable greeting customization', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'greeting_text'      => array(
          'id'       => 'greeting_text',
          'title'    => esc_html__( 'Greeting text', 'jetexir' ),
          'desc'     => str_replace( '{customer_name}', '<code class="jetexir-copy-text">{customer_name}</code>', esc_html__( 'Text shown to the customer. Use {customer_name} as a placeholder for the user display name.', 'jetexir' ) ),
          'type'     => 'text',
          'default'  => 'Hello, {customer_name}',
          'sanitize' => 'text',
        ),
        'show_avatar'        => array(
          'id'       => 'show_avatar',
          'title'    => esc_html__( 'Show avatar', 'jetexir' ),
          'desc'     => esc_html__( 'Show the customer avatar next to the greeting.', 'jetexir' ),
          'type'     => 'toggle',
          'value'    => 1,
          'default'  => true,
          'sanitize' => 'bool',
        ),
        'endgrid_greeting'   => array(
          'type' => 'endgrid',
        ),

        'startgrid_typography' => array(
          'title' => esc_html__( 'Typography and layout', 'jetexir' ),
          'type'  => 'startgrid',
        ),
        'card_shadow'          => array(
          'id'       => 'card_shadow',
          'title'    => esc_html__( 'Card shadow color', 'jetexir' ),
          'desc'     => esc_html__( 'Color used for the card drop shadow. The shadow offset, blur, and spread are fixed defaults.', 'jetexir' ),
          'type'     => 'wpColorPicker',
          'default'  => Colors::primaryLight2,
          'sanitize' => 'color',
        ),
        'font_size'            => array(
          'id'         => 'font_size',
          'title'      => esc_html__( 'Base font size', 'jetexir' ),
          'desc'       => esc_html__( 'Base font size in pixels for the dashboard content.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 15,
          'sanitize'   => 'int',
          'attributes' => array(
            'min'  => 12,
            'max'  => 22,
            'step' => 1,
          ),
        ),
        'menu_icon_size'       => array(
          'id'         => 'menu_icon_size',
          'title'      => esc_html__( 'Menu icon size', 'jetexir' ),
          'desc'       => esc_html__( 'Size in pixels of the endpoint icon in the navigation menu.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 20,
          'sanitize'   => 'int',
          'attributes' => array(
            'min'  => 10,
            'max'  => 32,
            'step' => 1,
          ),
        ),
        'menu_text_size'       => array(
          'id'         => 'menu_text_size',
          'title'      => esc_html__( 'Menu text size', 'jetexir' ),
          'desc'       => esc_html__( 'Font size in pixels for the endpoint labels in the menu.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 14,
          'sanitize'   => 'int',
          'attributes' => array(
            'min'  => 10,
            'max'  => 20,
            'step' => 1,
          ),
        ),
        'menu_padding'         => array(
          'id'         => 'menu_padding',
          'title'      => esc_html__( 'Menu item padding', 'jetexir' ),
          'desc'       => esc_html__( 'Padding in pixels for each navigation menu item.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 10,
          'sanitize'   => 'int',
          'attributes' => array(
            'min'  => 0,
            'max'  => 30,
            'step' => 1,
          ),
        ),
        'card_radius'          => array(
          'id'         => 'card_radius',
          'title'      => esc_html__( 'Card radius', 'jetexir' ),
          'desc'       => esc_html__( 'Border radius in pixels for cards, navigation, and form fields.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 8,
          'sanitize'   => 'int',
          'attributes' => array(
            'min'  => 0,
            'max'  => 32,
            'step' => 1,
          ),
        ),
        'card_padding'         => array(
          'id'         => 'card_padding',
          'title'      => esc_html__( 'Card padding', 'jetexir' ),
          'desc'       => esc_html__( 'Inner padding in pixels for the content panel and cards.', 'jetexir' ),
          'type'       => 'number',
          'default'    => 15,
          'sanitize'   => 'int',
          'attributes' => array(
            'min'  => 0,
            'max'  => 64,
            'step' => 1,
          ),
        ),
        'endgrid_typography'   => array(
          'type' => 'endgrid',
        ),
      ),
    );

    return $sections;
  }

  /**
   * Display the addon information on the Addons page.
   *
   * @return array Addon info.
   */
  public function info(): array {
    $icon = '<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g><g id="SVGRepo_iconCarrier"> <g clip-path="url(#clip0_14_1960)"> <path d="M25.545 8H11C9.34315 8 8 9.34315 8 11V28.931C8 30.5879 9.34315 31.931 11 31.931H25.545C27.2019 31.931 28.545 30.5879 28.545 28.931V11C28.545 9.34315 27.2019 8 25.545 8Z" stroke="#873eff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path> <path d="M52.94 8H38.395C36.7382 8 35.395 9.34315 35.395 11V15.272C35.395 16.9289 36.7382 18.272 38.395 18.272H52.94C54.5969 18.272 55.94 16.9289 55.94 15.272V11C55.94 9.34315 54.5969 8 52.94 8Z" stroke="#9859ff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path> <path d="M52.94 25.121H38.395C36.7382 25.121 35.395 26.4641 35.395 28.121V52.94C35.395 54.5969 36.7382 55.94 38.395 55.94H52.94C54.5969 55.94 55.94 54.5969 55.94 52.94V28.121C55.94 26.4641 54.5969 25.121 52.94 25.121Z" stroke="#873eff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path> <path d="M25.545 38.818H11C9.34315 38.818 8 40.1611 8 41.818V52.939C8 54.5958 9.34315 55.939 11 55.939H25.545C27.2019 55.939 28.545 54.5958 28.545 52.939V41.818C28.545 40.1611 27.2019 38.818 25.545 38.818Z" stroke="#9859ff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></path> </g> <defs> <clipPath id="clip0_14_1960"> <rect width="51.94" height="51.939" fill="white" transform="translate(6 6)"></rect> </clipPath> </defs> </g></svg>';

    return array(
      'id'             => $this->addonID,
      'title'          => esc_html__( 'Dashboard Styles', 'jetexir' ),
      'desc'           => esc_html__( 'Restyle the WooCommerce My Account dashboard. Pick a theme, tune colors, add a banner, and customize the greeting.', 'jetexir' ),
      'tags'           => array( esc_html__( 'Dashboard', 'jetexir' ), esc_html__( 'My account', 'jetexir' ) ),
      'cat'            => 'customizations',
      'icon'           => $icon,
      'more_info_link' => '{jetexir_website}/addons/dashboard-styles',
      'settings_key'   => $this->addonID,
    );
  }
}
