<?php

namespace Jetexir\Helper;

defined( 'ABSPATH' ) || exit;

use WP_Query;

class HTML {
  use DebugTrait;

  private const prefix = JETEXIR_CLASS_PREFIX;
  private const prefixName = JETEXIR_INPUT_PREFIX;

  public const saveFields = [
    'toggle',
    'checkbox',
    'radio',
    'radioinline',
    'checkboxinline',
    'textarea',
    'text',
    'password',
    'number',
    'url',
    'email',
    'tel',
    'search',
    'color',
    'colorpalette',
    'gradientcolorpicker',
    'range',
    'hidden',
    'select',
    'posttypeselect',
    'postselect',
    'taxonomyselect',
    'termselect',
    'menuselect',
    'imagesizeselect',
    'userroleselect',
    'userselect',
    'orderstatusselect',
    'currencyselect',
    'media',
    'addon',
    'wpcolorpicker'
  ];
  // FAQ

  private const checkIcon = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="' . self::prefix . 'check-icon">
    <path fill-rule="evenodd" clip-rule="evenodd"
          d="M20 10C20 15.5228 15.5228 20 10 20C4.47715 20 0 15.5228 0 10C0 4.47715 4.47715 0 10 0C15.5228 0 20 4.47715 20 10ZM14.0303 6.96967C14.3232 7.26256 14.3232 7.73744 14.0303 8.0303L9.0303 13.0303C8.7374 13.3232 8.2626 13.3232 7.96967 13.0303L5.96967 11.0303C5.67678 10.7374 5.67678 10.2626 5.96967 9.9697C6.26256 9.6768 6.73744 9.6768 7.03033 9.9697L8.5 11.4393L10.7348 9.2045L12.9697 6.96967C13.2626 6.67678 13.7374 6.67678 14.0303 6.96967Z"
          fill="#873EFF"/></svg>';

  private const crossIcon = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="' . self::prefix . 'cross-icon">
<path fill-rule="evenodd" clip-rule="evenodd" d="M13.5356 12.65C13.78 12.8937 13.78 13.2938 13.5356 13.5375C13.2919 13.7813 12.8956 13.7813 12.6513 13.5375L10.0037 10.8875L7.33749 13.5562C7.09124 13.8 6.69252 13.8 6.44627 13.5562C6.20064 13.3062 6.20064 12.9063 6.44627 12.6625L9.11251 9.99374L6.465 7.35001C6.22062 7.10626 6.22062 6.70623 6.465 6.46248C6.70812 6.21873 7.10437 6.21873 7.34875 6.46248L9.99626 9.11247L12.6825 6.42502C12.9287 6.18127 13.3269 6.18127 13.5731 6.42502C13.8187 6.67502 13.8187 7.06873 13.5731 7.31873L10.8875 10.0063L13.5356 12.65ZM10 0C4.47688 0 0 4.475 0 10C0 15.525 4.47688 20 10 20C15.5231 20 20 15.525 20 10C20 4.475 15.5231 0 10 0Z" fill="#8A8A8A"/>
</svg>';

  private const chevronRightIcon = '<svg width="16px" height="16px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">

<path d="M9 6L15 12L9 18" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
</svg>';

  private static function wrap( $field, $data ): string {
    if ( isset( $data['wrap'] ) && ! $data['wrap'] ) {
      return $field;
    }

    $controlDisabled = isset( $data['attributes']['disabled'] ) && $data['attributes']['disabled'] === 'disabled';
    $style           = isset( $data['wrap_style'] ) ? 'style="' . esc_attr( $data['wrap_style'] ) . '"' : '';

    return '<div class="' . self::getClass( $data, self::prefix . 'field-wrap ' . self::prefix . 'field-' . $data['type'] . ( $controlDisabled ? ' ' . self::prefix . 'control-disabled' : '' ) ) . '" ' . $style . '><div class="' . self::prefix . 'field-head">' . $field . '</div>' . ( ! empty( $data['desc'] ) ? '<div class="' . self::prefix . 'description">' . wp_kses_post( $data['desc'] ) . '</div>' : '' ) . '</div>';
  }

  public static function textarea( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $id   = self::prefix . $data['type'] . '-' . $data['id'];
    $name = self::prefixName . $data['id'];

    if ( isset( $data['is_repeatable'] ) && $data['is_repeatable'] ) {
      $name .= '[]';
      $id   = '';
    }
    $field = '';

    if ( ! empty( $data['title'] ) ) {
      $field .= '<label for="' . esc_attr( $id ) . '" class="' . self::prefix . 'input-label">' . esc_html( $data['title'] ) . $data['required_text'] . '</label>';
    }

    $field .= '<textarea name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" class="' . self::getClass( $data, self::prefix . 'field-textarea' ) . '" ' . self::getAttributes( $data ) . '>' . esc_textarea( $data['setting_value'] ) . '</textarea>';

    return self::wrap( $field, $data );
  }

  public static function inputText( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $id   = self::prefix . $data['type'] . '-' . $data['id'];
    $name = self::prefixName . $data['id'];

    if (
      ( isset( $data['is_repeatable'] ) && $data['is_repeatable'] ) ||
      ( isset( $data['is_multiple'] ) )
    ) {
      $name .= isset( $data['is_multiple'] ) && is_numeric( $data['is_multiple'] ) ? '[' . $data['is_multiple'] . ']' : '[]';
      $id   = '';
    }

    $field = '';

    if ( ! empty( $data['title'] ) ) {
      $field .= '<label for="' . esc_attr( $id ) . '" class="' . self::prefix . 'input-label">' . esc_html( $data['title'] ) . $data['required_text'] . '</label>';
    }

    $field .= '<input type="' . esc_attr( $data['type'] ) . '" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" class="' . self::prefix . 'input-' . esc_attr( $data['type'] ) . '" value="' . esc_attr( $data['setting_value'] ) . '" ' . self::getAttributes( $data ) . '>';

    return self::wrap( $field, $data );
  }

  public static function color( $data ): string {
    return self::inputText( $data );
  }

  public static function wpcolorpicker( $data ): string {
    return self::inputText( $data );
  }

  public static function text( $data ): string {
    return self::inputText( $data );
  }

  public static function email( $data ): string {
    return self::inputText( $data );
  }

  public static function tel( $data ): string {
    return self::inputText( $data );
  }

  public static function url( $data ): string {
    return self::inputText( $data );
  }

  public static function number( $data ): string {
    return self::inputText( $data );
  }

  public static function password( $data ): string {
    return self::inputText( $data );
  }

  public static function search( $data ): string {
    return self::inputText( $data );
  }

  public static function select( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $name  = self::prefixName . $data['id'] . ( isset( $data['attributes']['multiple'] ) && $data['attributes']['multiple'] ? '[]' : '' );
    $field = '';

    if ( ! empty( $data['title'] ) ) {
      $field .= '<label for="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" class="' . self::prefix . 'select-label">' . esc_html( $data['title'] ) . $data['required_text'] . '</label>';
    }

    $field .= '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" class="' . self::prefix . 'input-' . esc_attr( $data['type'] ) . '" ' . self::getAttributes( $data ) . '>';

    if ( ! empty( $data['option_none'] ) ) {
      $field .= '<option value="' . esc_attr( $data['option_none_value'] ) . '">-- ' . esc_html( $data['option_none'] ) . ' --</option>';
    }

    if ( ! empty( $data['options'] ) && is_array( $data['options'] ) ) {
      $isList = array_is_list( $data['options'] );

      foreach ( $data['options'] as $key => $value ) {
        $selected = isset( $data['multiple'] ) && $data['multiple'] && is_array( $data['setting_value'] ) ? in_array( ( $isList ? $value : $key ), $data['setting_value'], true ) : $data['setting_value'] == ( $isList ? $value : $key );

        $field .= '<option value="' . esc_attr( $isList ? $value : $key ) . '" ' . selected( $selected, true, false ) . '>' . esc_html( $value ) . '</option>';
      }
    }

    $field .= '</select>';

    return self::wrap( $field, $data );
  }

  public static function imagesizeselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }
    /**
     * Filters the available image sizes items for the image size select field.
     *
     * @param array $sizes Image sizes items.
     *
     * @return array Image sizes items.
     *
     * @since 1.0
     *
     */
    $data['options'] = (array) apply_filters( 'jetexir_image_sizes_select_items', Assets::getImageSizes() );

    return self::select( $data );
  }

  public static function userselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $userList       = [];
    $defaultArgs    = array(
      'number'      => 50,
      'count_total' => false
    );
    $args           = wp_parse_args( $data['args'], $defaultArgs );
    $args['fields'] = [ 'ID', 'display_name', 'user_login', 'user_email' ];
    $users          = get_users( $args );
    if ( ! empty( $users ) && is_array( $users ) ) {
      foreach ( $users as $user ) {
        $userList[ $user->ID ] = $user->display_name . ' (' . $user->ID . ', ' . $user->user_login . ', ' . $user->user_email . ')';
      }
    }
    $data['options'] = $userList;

    return self::select( $data );
  }

  public static function userroleselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $roles           = get_editable_roles();
    $roleNames       = array_keys( $roles );
    $roleLabels      = wp_list_pluck( $roles, 'name' );
    $data['options'] = array_combine( $roleNames, $roleLabels );

    return self::select( $data );
  }

  public static function taxonomyselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $defaultArgs     = array( 'public' => true );
    $args            = wp_parse_args( $data['args'], $defaultArgs );
    $taxonomies      = get_taxonomies( $args, 'objects' );
    $taxonomyNames   = wp_list_pluck( $taxonomies, 'name' );
    $taxonomyLabels  = wp_list_pluck( $taxonomies, 'label' );
    $data['options'] = array_combine( $taxonomyNames, $taxonomyLabels );

    return self::select( $data );
  }

  public static function termselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $defaultArgs     = array(
      'taxonomy'   => 'category',
      'hide_empty' => true,
      'orderby'    => 'name',
      'order'      => 'ASC',
    );
    $args            = wp_parse_args( $data['args'], $defaultArgs );
    $args['fields']  = 'all';
    $terms           = get_terms( $args );
    $termIds         = wp_list_pluck( $terms, 'term_id' );
    $termNames       = wp_list_pluck( $terms, 'name' );
    $data['options'] = array_combine( $termIds, $termNames );

    return self::select( $data );
  }

  public static function posttypeselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $defaultArgs     = array( 'public' => true );
    $args            = wp_parse_args( $data['args'], $defaultArgs );
    $postTypes       = get_post_types( $args, 'objects' );

    // Allow callers to exclude specific post types (e.g. attachment) via an
    // 'ignore' array in the field data. Backward compatible: when omitted, all
    // fetched public post types are kept.
    $ignore = isset( $data['ignore'] ) ? (array) $data['ignore'] : array();
    if ( ! empty( $ignore ) ) {
      $ignore  = array_map( 'sanitize_key', $ignore );
      $postTypes = array_filter( $postTypes, static function ( $postType ) use ( $ignore ) {
        return ! in_array( $postType->name, $ignore, true );
      } );
    }

    $postTypeNames   = wp_list_pluck( $postTypes, 'name' );
    $postTypeLabels  = wp_list_pluck( $postTypes, 'label' );
    $data['options'] = array_combine( $postTypeNames, $postTypeLabels );

    return self::select( $data );
  }

  public static function postselect( $data ): string {
    global $post;
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $postTemp        = $post;
    $defaultArgs     = array(
      'post_type'              => 'post',
      'post_status'            => 'publish',
      'posts_per_page'         => 50,
      'ignore_sticky_posts'    => true,
      'no_found_rows'          => true,
      'order'                  => 'DESC',
      'orderby'                => 'date',
      'update_post_meta_cache' => false,
      'update_post_term_cache' => false,
    );
    $args            = wp_parse_args( $data['args'], $defaultArgs );
    $args['fields']  = 'all';
    $postsQuery      = new WP_Query( $args );
    $postIds         = wp_list_pluck( $postsQuery->posts, 'ID' );
    $postTitles      = wp_list_pluck( $postsQuery->posts, 'post_title' );
    $data['options'] = array_combine( $postIds, $postTitles );

    wp_reset_postdata();
    $post = $postTemp;

    return self::select( $data );
  }

  public static function menuselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $defaults = array(
      'hide_empty' => false,
      'orderby'    => 'name',
    );

    $data['args']             = wp_parse_args( $data['args'], $defaults );
    $data['args']['taxonomy'] = 'nav_menu';

    return self::termselect( $data );
  }

  public static function orderstatusselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $data['options'] = WooCommerce::getOrderStatuses();

    return self::select( $data );
  }

  public static function currencyselect( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $options = [];
    foreach ( get_woocommerce_currencies() as $code => $name ) {
      $options[ $code ] = esc_html( sprintf( '%1$s (%2$s)', $name, $code ) );
    }

    $data['options'] = $options;

    return self::select( $data );
  }

  public static function media( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $field = '';
    if ( ! empty( $data['title'] ) ) {
      $field .= '<label class="' . self::prefix . 'input-label">' . esc_html( $data['title'] ) . '</label>';
    }

    $id                                           = self::prefix . $data['type'] . '-' . $data['id'];
    $placeholder                                  = $data['placeholder'] ?? esc_html__( 'Select Media(s)', 'jetexir' );
    $selectButton                                 = $data['select_button'] ?? $placeholder;
    $removeAllButton                              = $data['remove_all_button'] ?? esc_html__( 'Remove all media', 'jetexir' );
    $maxNumber                                    = $data['media_max_number'] ?? 1;
    $data['attributes']['data-title']             = $data['media_title'] ?? esc_html__( 'Select or Upload Media', 'jetexir' );
    $data['attributes']['data-button']            = $data['media_button'] ?? esc_html__( 'Use this media', 'jetexir' );
    $data['attributes']['data-type']              = $data['media_type'] ?? ''; // image, video, audio
    $data['attributes']['data-multi-selection']   = (int) ( $data['upload_multi_selection'] ?? true );
    $data['attributes']['data-accept-extensions'] = $data['upload_accept_extensions'] ?? '';  // Separate with comma (,), example: pdf,doc,docx
    $_mediaIDs                                    = explode( ',', $data['setting_value'] );
    $_mediaIDs                                    = array_filter( $_mediaIDs );
    $_mediaIDs                                    = array_map( 'intval', $_mediaIDs );
    $medias                                       = $mediaIDs = [];
    $counter                                      = 0;

    foreach ( $_mediaIDs as $_mediaID ) {
      if ( $counter >= $maxNumber ) {
        break;
      }

      $media = false;

      if ( wp_attachment_is( 'image', $_mediaID ) ) {
        $media = wp_get_attachment_thumb_url( $_mediaID );
      } else {
        $attachmentThumbnailID = get_post_thumbnail_id( $_mediaID );
        if ( $attachmentThumbnailID ) {
          $image = wp_get_attachment_image_src( $attachmentThumbnailID, 'thumbnail', true );
          if ( is_array( $image ) ) {
            $media = $image[0];
          }
        }

        if ( ! $media ) {
          $image = wp_get_attachment_image_src( $_mediaID, 'thumbnail', true );
          if ( is_array( $image ) ) {
            $media = $image[0];
          }
        }
      }

      if ( $media ) {
        $medias[ $_mediaID ] = $media;
        $mediaIDs[]          = $_mediaID;
        $counter ++;
      }
    }

    $field .= '<div id="' . esc_attr( $id ) . '" class="' . self::getClass( $data, self::prefix . 'media-wrap ' . ( count( $medias ) ? self::prefix . 'media-selected' : '' ) ) . '" ' . self::getAttributes( $data ) . '>';
    $field .= '<input type="hidden" name="' . esc_attr( self::prefixName . $data['id'] ) . '" class="' . self::prefix . 'media-value"  value="' . esc_attr( implode( ',', $mediaIDs ) ) . '">';

    // Image(s)
    $field .= '<div class="' . self::prefix . 'media-images">';
    foreach ( $medias as $id => $media ) {
      $imageTitle = $id . ': ';
      $title      = wp_get_attachment_caption( $id );
      if ( empty( $title ) ) {
        $title = get_the_title( $id );
      }
      $imageTitle .= $title;

      $imageType = 'application';
      if ( wp_attachment_is( 'image', $id ) || wp_attachment_is( 'svg', $id ) ) {
        $imageType = 'image';
      } elseif ( wp_attachment_is( 'video', $id ) ) {
        $imageType = 'video';
      } elseif ( wp_attachment_is( 'audio', $id ) ) {
        $imageType = 'audio';
      }

      $imageTitle .= ' (' . $imageType . ')';

      $field .= '<div class="' . self::prefix . 'media-image" data-id="' . esc_attr( $id ) . '"><img src="' . esc_url( $media ?: '' ) . '" title="' . esc_attr( $imageTitle ) . '" alt="image"><span class="' . self::prefix . 'media-image-title">' . esc_html( $imageTitle ) . '</span></div>';
    }
    $field .= '</div>';

    // Buttons
    $field .= '<div class="' . self::prefix . 'media-buttons">';
    $field .= self::button( array(
      'id'           => $data['id'] . '_select',
      'title'        => $selectButton,
      'type'         => 'button',
      'button_type'  => 'button',
      'button_theme' => 'secondary',
      'class'        => [ 'jetexir-media-select' ]
    ) );
    if ( $removeAllButton ) {
      $field .= self::button( array(
        'id'          => $data['id'] . '_remove_all',
        'title'       => $removeAllButton,
        'type'        => 'button',
        'button_type' => 'button',
        'class'       => [ 'jetexir-media-remove-all' ]
      ) );
    }
    $field .= '</div>';

    // Placeholder
    $field .= '<div class="' . self::prefix . 'media-placeholder ' . self::prefix . 'media-select">' . esc_html( $placeholder ) . '</div>';

    $field .= '</div>';

    return self::wrap( $field, $data );
  }

  public static function range( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $field = '';

    if ( ! empty( $data['title'] ) ) {
      $field .= '<label for="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" class="' . self::prefix . 'title ' . self::prefix . 'input-label ">' . esc_html( $data['title'] ) . '</label>';
    }

    $field .= '<div class="' . self::prefix . 'range-field-wrap' . '"><input type="' . esc_attr( $data['type'] ) . '" name="' . esc_attr( self::prefixName . $data['id'] ) . '" id="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" class="' . self::getClass( $data, self::prefix . 'input-' . esc_attr( $data['type'] ) ) . '" value="' . esc_attr( $data['setting_value'] ) . '" ' . self::getAttributes( $data ) . '>';

    if ( isset( $data['display_value'] ) && $data['display_value'] ) {
      $field .= '<output>' . esc_html( $data['setting_value'] ) . '</output>';
    }

    $field .= '</div>';

    return self::wrap( $field, $data );
  }

  public static function hidden( $data ): string {
    return '<input type="hidden" name="' . esc_attr( self::prefixName . $data['id'] ) . '" id="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" value="' . esc_attr( $data['setting_value'] ) . '" >';
  }

  public static function radio( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }
    $field = '<label class="' . self::prefix . 'radio-wrap">' .
             '<input type="radio" name="' . esc_attr( self::prefixName . $data['id'] ) . '" id="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" value="' . esc_attr( $data['value'] ) . '"  ' . checked( $data['setting_value'] == $data['value'], true, false ) . self::getAttributes( $data ) . '>' .
             '<span class="' . self::prefix . 'checkmark"></span><span class="' . self::prefix . 'title">' . esc_html( $data['title'] ) . '</span></label>';

    return self::wrap( $field, $data );
  }

  public static function radioinline( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    if ( array_is_list( $data['options'] ) ) {
      $data['options'] = array_combine( $data['options'], $data['options'] );
    }

    $field      = self::startinlineelements( $data );
    $labelClass = self::prefix . 'radio-inline' . ( isset( $data['not_equal'] ) && $data['not_equal'] ? ' jetexir-not-equal' : '' );

    foreach ( $data['options'] as $key => $value ) {
      $field .= '<label class="' . esc_attr( $labelClass ) . '">' .
                '<input type="radio" name="' . esc_attr( self::prefixName . $data['id'] ) . '" id="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" value="' . esc_attr( $key ) . '"  ' . checked( $data['setting_value'] == $key, true, false ) . self::getAttributes( $data ) . '>' .
                '<span class="' . self::prefix . 'checkmark"></span><span class="' . self::prefix . 'title">' . wp_kses_post( $value ) . '</span></label>';
    }

    $field .= self::endinlineelements( $data );

    return $field;
  }

  public static function checkboxinline( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $isList = array_is_list( $data['options'] );
    if ( $isList ) {
      $data['options'] = array_combine( $data['options'], $data['options'] );
    }

    $field = self::startinlineelements( $data );

    $labelClass = self::prefix . 'checkbox-inline' . ( isset( $data['not_equal'] ) && $data['not_equal'] ? ' jetexir-not-equal' : '' );
    foreach ( $data['options'] as $key => $value ) {
      $checked = is_array( $data['setting_value'] ) ? in_array( ( $isList ? $value : $key ), $data['setting_value'], true ) : $data['setting_value'] == ( $isList ? $value : $key );

      $field .= '<label class="' . esc_attr( $labelClass ) . '">' .
                '<input type="checkbox" name="' . esc_attr( self::prefixName . $data['id'] ) . '[]" id="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" value="' . esc_attr( $key ) . '"  ' . checked( $checked, true, false ) . self::getAttributes( $data ) . '>' .
                '<span class="' . self::prefix . 'checkmark"></span><span class="' . self::prefix . 'title">' . $value . '</span></label>';
    }

    $field .= self::endinlineelements( $data );

    return $field;
  }

  public static function checkbox( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }
    $field = '<label class="' . self::prefix . 'checkbox-wrap">' .
             '<input type="hidden" name="' . esc_attr( self::prefixName . $data['id'] ) . '" value="' . esc_attr( $data['unchecked_value'] ) . '">' .
             '<input type="checkbox" name="' . esc_attr( self::prefixName . $data['id'] ) . '" id="' . esc_attr( self::prefix . $data['type'] . '-' . $data['id'] ) . '" value="' . esc_attr( $data['value'] ) . '"  ' . checked( $data['setting_value'] == $data['value'], true, false ) . self::getAttributes( $data ) . '>' .
             '<span class="' . self::prefix . 'checkmark"></span>' . ( ! empty( $data['title'] ) ? '<span class="' . self::prefix . 'title">' . esc_html( $data['title'] ) . '</span>' : '' ) . '</label>';

    return self::wrap( $field, $data );
  }

  public static function toggle( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $field = '<label class="' . self::prefix . 'toggle">' .
             '<input type="hidden" name="' . esc_attr( self::prefixName . $data['id'] ) . '" value="' . esc_attr( $data['unchecked_value'] ) . '">' .
             '<input type="checkbox" name="' . esc_attr( self::prefixName . $data['id'] ) . '" id="' . esc_attr( self::prefix . 'toggle-' . $data['id'] ) . '" value="' . esc_attr( $data['value'] ) . '" ' . checked( $data['setting_value'] == $data['value'], true, false ) . self::getAttributes( $data ) . '>' .
             '<span class="' . self::prefix . 'toggle-slider" type="button"><span class="' . self::prefix . 'toggle-handle">' . self::checkIcon . self::crossIcon . '</span></span></label>';
    if ( ! empty( $data['title'] ) ) {
      $field .= '<label for="' . esc_attr( self::prefix . 'toggle-' . $data['id'] ) . '" class="' . self::prefix . 'input-title">' . esc_html( $data['title'] ) . '</label>';
    }

    return self::wrap( $field, $data );
  }

  public static function button( $data ): string {
    $data['type'] = $data['type'] ?? 'button';
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    return '<button id="' . esc_attr( self::prefix . $data['id'] . '-button' ) . '" class="' . self::getClass( $data, self::prefix . 'button ' . self::prefix . 'button-' . $data['button_type'] ) . '" type="' . esc_attr( $data['button_type'] ) . '" ' . self::getAttributes( $data ) . '>' . esc_html( $data['title'] ) . '</button>';
  }

  public static function hr(): string {
    return '<hr />';
  }

  public static function space( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    return '<div style="height: ' . esc_attr( $data['size'] ) . 'px"></div>';
  }

  public static function startinlineelements( $data ): string {
    if ( $data['type'] === 'startinlineelements' ) {
      $type = 'inline-elements';
    } else if ( $data['type'] === 'radioinline' ) {
      $type = 'radio';
    } else {
      $type = 'checkbox';
    }
    $style = isset( $data['wrap_style'] ) ? 'style="' . esc_attr( $data['wrap_style'] ) . '"' : '';

    // fieldset
    $element = '<div id="' . esc_attr( self::prefix . ( empty( $data['id'] ) ? '' : $data['id'] . '-' ) . $type . '-group' ) . '" class="' . self::getClass( $data, self::prefix . $type . '-group' ) . '" ' . $style . '>';
    if ( ! empty( $data['title'] ) ) {
      $element .= '<legend class="' . self::prefix . 'title">' . esc_html( $data['title'] ) . '</legend>';
    }
    $element .= '<div class="' . self::prefix . $type . '-group-options">';

    return $element;
  }

  public static function endinlineelements( $data ): string {
    return '</div>' . ( ! empty( $data['desc'] ) ? '<div class="' . self::prefix . 'description">' . wp_kses_post( $data['desc'] ) . '</div>' : '' ) . '</div>'; // fieldset
  }

  public static function startrepeatable( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $addRepeat = '<a href="#" class="' . self::prefix . 'add-repeatable" data-position="start"><i class="jetexir-icon-plus-circle"></i></a>';

    return '<div class="' . self::prefix . 'repeatable ' . ( ! empty( $data['class'] ) ? ' ' . esc_attr( $data['class'] ) : '' ) . '" ' . self::getAttributes( $data ) . '>' .
           '<div class="' . self::prefix . 'title">' . esc_html( $data['title'] ) . $addRepeat . '</div>' .
           ( ! empty( $data['desc'] ) ? '<div class="' . self::prefix . 'description">' . wp_kses_post( $data['desc'] ) . '</div>' : '' ) .
           '<div class="' . self::prefix . 'repeatable-wrap">';
  }

  public static function endrepeatable( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $addText   = ! empty( $data['add_text'] ) ? ' ' . esc_html( $data['add_text'] ) : '';
    $addRepeat = '<a href="#" class="' . self::prefix . 'add-repeatable" data-position="end"><i class="jetexir-icon-plus-circle"></i>' . $addText . '</a>';

    return '</div>' . $addRepeat . '</div>';
  }

  public static function startrepeatableelements( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $data         = wp_parse_args( $data, [ 'move_action' => true ] );
    $moveUpRepeat = $moveDownRepeat = '';

    if ( $data['move_action'] ) {
      $moveUpRepeat   = '<a href="#" class="' . self::prefix . 'move-up-repeatable"><svg width="24px" height="24px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M6 15L12 9L18 15" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
</svg></a>';
      $moveDownRepeat = '<a href="#" class="' . self::prefix . 'move-down-repeatable"><svg width="24px" height="24px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M6 9L12 15L18 9" stroke="#000000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
</svg></a>';
    }

    $removeRepeat = '<a href="#" class="' . self::prefix . 'remove-repeatable"><svg width="24px" height="24px" viewBox="0 0 32 32" version="1.1" xmlns="http://www.w3.org/2000/svg">
    <g id="Page-1" stroke="none" stroke-width="1" fill-rule="evenodd">
        <g transform="translate(-516.000000, -1087.000000)">
            <path d="M532,1117 C524.268,1117 518,1110.73 518,1103 C518,1095.27 524.268,1089 532,1089 C539.732,1089 546,1095.27 546,1103 C546,1110.73 539.732,1117 532,1117 L532,1117 Z M532,1087 C523.163,1087 516,1094.16 516,1103 C516,1111.84 523.163,1119 532,1119 C540.837,1119 548,1111.84 548,1103 C548,1094.16 540.837,1087 532,1087 L532,1087 Z M538,1102 L526,1102 C525.447,1102 525,1102.45 525,1103 C525,1103.55 525.447,1104 526,1104 L538,1104 C538.553,1104 539,1103.55 539,1103 C539,1102.45 538.553,1102 538,1102 L538,1102 Z">
            </path>
        </g>
    </g>
</svg></a>';

    return '<div class="' . self::prefix . 'repeatable-fields-wrap" data-repeat-title="' . esc_attr( $data['title'] ?? '' ) . '">' .
           '<div class="' . self::prefix . 'repeatable-actions">' . $moveUpRepeat . $moveDownRepeat . $removeRepeat . '</div>';
  }

  public static function endrepeatableelements( $data ): string {
    return '</div>';
  }

  public static function startgrid( $data ): string {
    if ( ! isset( $data['cols'] ) ) {
      $data['cols'] = 2;
    }

    return '<div class="' . self::prefix . 'grid ' . self::prefix . 'grid-cols-' . esc_attr( $data['cols'] ) . ( ! empty( $data['class'] ) ? ' ' . esc_attr( $data['class'] ) : '' ) . '">' .
           '<div class="' . self::prefix . 'title">' . esc_html( $data['title'] ) . '</div>' .
           '<div class="' . self::prefix . 'fields-wrap">';
  }

  public static function endgrid( $data ): string {
    return '</div></div>';
  }

  public static function h2( $data ): string {
    return '<h2 class="' . self::prefix . 'heading-2">' . esc_html( $data['title'] ) . '</h2>';
  }

  public static function addon( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $canActivate = isset( $data['can_activate'] ) && $data['can_activate'];
    $class       = self::getclass( $data );
    if ( ! $canActivate ) {
      $class .= ' ' . self::prefix . 'addon-inactive';
    }

    $addon = '<div class="' . self::prefix . 'addon-wrap' . $class . '">' .
             '<div class="' . self::prefix . 'image-wrap">';

    if ( is_array( $data['tags'] ) && ! empty( $data['tags'] ) && is_string( $data['tags'][0] ) ) {
      $addon .= '<span class="' . self::prefix . 'tag">' . esc_html( $data['tags'][0] ) . '</span>';
    }

    $image = '';
    if ( ! empty( $data['icon'] ) ) {
      $image = $data['icon'];
    } elseif ( ! empty( $data['image'] ) ) {
      $image = self::image( [ 'src' => $data['image'] ] );
    }

    if ( ! empty( $image ) ) {
      if ( ! empty( $data['image_link'] ) ) {
        $addon .= '<a href="' . esc_url( $data['image_link'] ) . '" target="_blank" class="' . self::prefix . 'image-link">' . $image . '</a>';
      } else {
        $addon .= $image;
      }
    }


    $addon .= '</div><div class="' . self::prefix . 'title-desc"><strong class="' . self::prefix . 'title">' . esc_html( $data['title'] ) . '</strong>' .
              ( ! empty( $data['desc'] ) ? '<p class="' . self::prefix . 'desc">' . wp_kses_post( $data['desc'] ) . '</p>' : '' ) .
              ( ! empty( $data['more_info_link'] ) ? '<a href="' . esc_url( $data['more_info_link'] ) . '" target="_blank" class="' . self::prefix . 'more-info-link"><i class="jetexir-icon-chevron-right"></i><span>' . esc_html__( 'More info', 'jetexir' ) . '</span></a>' : '' ) .
              '</div><div class="' . self::prefix . 'action-wrap">';

    if ( $canActivate ) {
      $addon .= self::toggle( array(
        'id'            => $data['id'],
        'type'          => 'toggle',
        'title'         => $data['action_title'],
        'value'         => $data['force_enable'] ?: $data['value'],
        'setting_value' => $data['force_enable'] ?: $data['setting_value'],
        'attributes'    => $data['force_enable'] ? [ 'disabled' => 'disabled' ] : [],
      ) );

    } else if ( ! empty( $data['action_link'] ) ) {
      $addon .= '<a href="' . esc_url( $data['action_link'] ) . '" ' . ( $data['action_link_external'] ? 'target="_blank"' : '' ) . ' class="' . self::prefix . 'action-link">' . esc_html( $data['action_title'] ) . '</a>';

    }

    $addon .= '</div></div>';

    return $addon;
  }

  public static function startaddons( $data ): string {
    return '<div class="' . self::prefix . 'addons-wrap' . ( ! empty( $data['class'] ) ? ' ' . esc_attr( is_array( $data['class'] ) ? implode( ' ', $data['class'] ) : $data['class'] ) : '' ) . '">' . self::h2( $data ) . '<div class="' . self::prefix . 'addons-grid">';
  }

  public static function endaddons( $data ): string {
    return '</div></div>';
  }

  public static function notice( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $key = 'notice_element_' . $data['id'];

    return Notice::addAndDisplay( $key, $data['notices'], false );
  }

  public static function paragraph( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $class = self::getClass( $data, self::prefix . 'paragraph-wrap' );

    return '<p class="' . $class . '">' . wp_kses_post( $data['text'] ) . '</p>';
  }

  public static function image( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    return '<img src="' . esc_url( $data['src'] ) . '" class="' . self::getClass( $data, self::prefix . 'image' ) . '" ' . self::getAttributes( $data ) . '>';
  }

  public static function gradientcolorpicker( $data ): string {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $field = '';
    if ( ! empty( $data['title'] ) ) {
      $field .= '<label class="' . self::prefix . 'input-label">' . esc_html( $data['title'] ) . '</label>';
    }

    $id            = self::prefix . $data['type'] . '-' . $data['id'];
    $value         = is_array( $data['setting_value'] ) ? $data['setting_value'] : [];
    $function      = $value['function'] = $value['function'] ?? 'linear-gradient';
    $rotate        = $value['rotate'] = $value['rotate'] ?? 90;
    $shape         = $value['shape'] = $value['shape'] ?? 'ellipse';
    $colors        = $value['colors'] = isset( $value['colors'] ) && is_array( $value['colors'] ) && count( $value['colors'] ) >= 2 ? $value['colors'] : $data['default']['colors'];
    $gradientStyle = 'background: ' . Assets::cssGradient( $value, $data['default'] );
    $jsonValue     = str_replace( '"', "'", JSON::encode( $value ) );
    $firstColor    = false;

    $field .= '<div id="' . esc_attr( $id ) . '" class="' . self::getClass( $data, self::prefix . 'gradient-color-picker-wrap' ) . '" ' . self::getAttributes( $data ) . '>';
    $field .= '<input type="hidden" name="' . esc_attr( self::prefixName . $data['id'] ) . '" class="' . self::prefix . 'gradient-color-picker-value"  value="' . esc_attr( $jsonValue ) . '">';

    $field .= '<div class="' . self::prefix . 'gradient-color-picker" style="' . esc_attr( $gradientStyle ) . '">';
    $i     = 0;
    foreach ( $colors as $position => $color ) {
      $pointID = $id . '-' . $i;
      $field   .= '<div id="' . esc_attr( $pointID ) . '" class="' . self::prefix . 'gradient-color-point ' . ( ! $firstColor ? 'is-active' : '' ) . '" data-color="' . esc_attr( $color ) . '" data-position="' . esc_attr( $position ) . '" data-index="' . esc_attr( $i ) . '" style="left:5px"><span style="background-color: ' . esc_attr( $color ) . '"></span></div>';
      $i ++;
      if ( ! $firstColor ) {
        $firstColor = $color;
      }
    }
    $field .= '</div>';

    $field .= self::wpcolorpicker( array(
      'id'            => $data['id'] . '_color_picker',
      'title'         => esc_html__( 'Color', 'jetexir' ),
      'type'          => 'wpcolorpicker',
      'class'         => 'jetexir-gradient-select-color',
      'setting_value' => $firstColor,
    ) );

    $field .= self::radioinline( array(
      'id'            => $data['id'] . '_type',
      'title'         => esc_html__( 'Type', 'jetexir' ),
      'type'          => 'radioinline',
      'setting_value' => $function,
      'not_equal'     => true,
      'class'         => 'jetexir-gradient-color-type',
      'options'       => array(
        'linear-gradient' => esc_html__( 'Linear', 'jetexir' ),
        'radial-gradient' => esc_html__( 'Radial', 'jetexir' ),
      )
    ) );

    $field .= self::radioinline( array(
      'id'            => $data['id'] . '_shape',
      'title'         => esc_html__( 'Shape', 'jetexir' ),
      'type'          => 'radioinline',
      'setting_value' => $shape,
      'class'         => 'jetexir-gradient-color-shape jetexir-gradient-color-variant',
      'wrap_style'    => $function !== 'radial-gradient' ? 'display:none' : '',
      'options'       => array(
        'ellipse' => esc_html__( 'Ellipse', 'jetexir' ),
        'circle'  => esc_html__( 'Circle', 'jetexir' ),
      )
    ) );

    $field .= self::range( array(
      'id'            => $data['id'] . '_range',
      'title'         => esc_html__( 'Rotation °', 'jetexir' ),
      'type'          => 'range',
      'setting_value' => $rotate,
      'display_value' => true,
      'class'         => 'jetexir-gradient-color-rotation jetexir-gradient-color-variant',
      'wrap_style'    => $function !== 'linear-gradient' ? 'display:none' : '',
      'attributes'    => array(
        'min' => 0,
        'max' => 360,
      ),
    ) );

    $field .= '</div>';

    return self::wrap( $field, $data );
  }

  public static function colorpalette( $data ) {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $field = '';
    if ( ! empty( $data['title'] ) ) {
      $field .= '<label class="' . self::prefix . 'input-label">' . esc_html( $data['title'] ) . '</label>';
    }

    $colors = is_array( $data['setting_value'] ) ? $data['setting_value'] : [];

    $field .= '<div class="' . self::getClass( $data, self::prefix . 'color-palette ' . self::prefix . 'color-palette-' . $data['mode'] ) . '" ' . self::getAttributes( $data ) . '>';
    if ( count( $colors ) ) {
      $field .= '<div class="' . self::prefix . 'color-palette-items' . '">';
      foreach ( $colors as $i => $color ) {
        $field .= self::wpcolorpicker( array(
          'id'            => $data['id'],
          'type'          => 'wpcolorpicker',
          'default'       => '#ffffff',
          'setting_value' => $color,
          'is_multiple'   => $i,
          'wrap'          => false
        ) );
      }
      $field .= '</div>';
    }

    if ( $data['addable'] ) {
      $addText = ! empty( $data['add_text'] ) ? ' ' . $data['add_text'] : '';
      $field   .= '<div class="' . self::prefix . 'add-color-wrap"><a href="#" class="' . self::prefix . 'add-color" ' . ( count( $colors ) >= $data['max_items'] ? 'disable="true"' : '' ) . '><i class="jetexir-icon-plus-circle"></i>' . $addText . '</a></div>';
    }

    $field .= '</div>';

    return self::wrap( $field, $data );
  }

  public static function datatable( $data ) {
    if ( ! $data = self::checkData( $data ) ) {
      return '';
    }

    $dataTable                 = $data['data_table'];
    $dataTable['component_id'] = self::prefix . $data['type'] . '-' . $data['id'];
    $template                  = Templates::getPath( 'data-table/data_table.php' );

    return Templates::load( $template, $dataTable, false, false );
  }

  public static function printFields( $fields, $echo = true ) {
    if ( ! is_array( $fields ) ) {
      return '';
    }

    $output = '';
    foreach ( $fields as $field ) {
      if ( ! empty( $field['type'] ) && method_exists( self::class, strtolower( $field['type'] ) ) ) {
        $field['type'] = strtolower( $field['type'] );
        $output        .= self::{$field['type']}( $field );
      }
    }

    if ( $echo ) {
      echo wp_kses_post( $output );
    } else {
      return $output;
    }
  }

  /**
   * Check input data
   *
   * @param array $data
   *
   * @return bool|array
   */
  private static function checkData( array $data ) {
    if ( ! isset( $data['class'] ) ) {
      $data['class'] = [];
    } else {
      $data['class'] = is_array( $data['class'] ) ? $data['class'] : [ $data['class'] ];
    }

    $data['required_text'] = $data['required_text'] ?? '';
    if ( $data['required_text'] ) {
      $requiredText = '*';
      if ( is_string( $data['required_text'] ) ) {
        $requiredText = $data['required_text'];
      }

      $data['required_text'] = ' <abbr class="required" title="' . esc_html__( 'Required', 'jetexir' ) . '">' . esc_html( $requiredText ) . '</abbr>';
    }

    $attributes = empty( $data['attributes'] ) || ! is_array( $data['attributes'] ) ? [] : $data['attributes'];

    if ( isset( $data['type'] ) && ! in_array( $data['type'], self::saveFields, true ) ) {
      if ( $data['type'] === 'image' && filter_var( $data['src'], FILTER_VALIDATE_URL ) ) {
        return false;
      }
      if ( $data['type'] === 'notice' && ( empty( $data['id'] ) || empty( $data['notices'] ) || ! is_array( $data['notices'] ) ) ) {
        return false;
      }
      if ( $data['type'] === 'startrepeatable' ) {
        if ( ! empty( $data['max_repeat'] ) ) {
          $attributes['data-max-repeat'] = (int) $data['max_repeat'];
        }
      }
      if ( $data['type'] === 'startrepeatableelements' ) {
        if ( isset( $data['move_action'] ) ) {
          $data['move_action'] = Sanitizing::bool( $data['move_action'] );
        }
      }

      if ( $data['type'] === 'space' ) {
        if ( ! isset( $data['size'] ) ) {
          $data['size'] = 20;
        }
      }

      if ( $data['type'] === 'button' ) {
        if ( isset( $data['button_theme'] ) ) {
          $data['class'][] = 'jetexir-button-' . $data['button_theme'];
        }
      }

      $data['attributes'] = $attributes;

      return $data;
    }

    if ( ! isset( $data['wrap'] ) ) {
      $data['wrap'] = true;
    }

    if ( empty( $data['id'] ) && in_array( $data['type'], self::saveFields, true ) ) {
      return false;
    }
    $default = $data['default'] ?? '';
    if ( is_array( $default ) ) {
      $default = str_replace( '"', "'", JSON::encode( $default ) );
    }
    $attributes['data-default'] = $default;

    if ( isset( $data['setting_value'] ) && ( is_string( $data['setting_value'] ) || is_numeric( $data['setting_value'] ) ) ) {
      $settingValue = html_entity_decode( $data['setting_value'] );
      if ( mb_strlen( $settingValue ) !== mb_strlen( $data['setting_value'] ) ) {
        $data['setting_value'] = $settingValue;
      }
    }
    if ( ! isset( $data['setting_value'] ) ) {
      $data['setting_value'] = null;
    }
    if ( isset( $data['multiple'] ) && $data['multiple'] ) {
      $attributes['multiple'] = 'multiple';
    }
    if ( isset( $data['disabled'] ) && $data['disabled'] ) {
      $attributes['disabled'] = 'disabled';
    }
    if ( isset( $data['readonly'] ) && $data['readonly'] ) {
      $attributes['readonly'] = 'readonly';
    }
    if ( isset( $data['required'] ) && $data['required'] ) {
      $attributes['required'] = 'required';
    }
    if ( ! empty( $data['placeholder'] ) ) {
      $attributes['placeholder'] = $data['placeholder'];
    }
    if ( $data['type'] === 'range' && isset( $data['display_value'] ) && $data['display_value'] ) {
      $attributes['oninput'] = 'this.nextElementSibling.value = this.value';
    }
    if ( ! empty( $data['option_none'] ) && ! isset( $data['option_none_value'] ) ) {
      $data['option_none_value'] = '';
    }
    if ( in_array( $data['type'], [ 'select', 'radioinline', 'checkboxinline', 'colorpalette' ] )
         && ( ! isset( $data['options'] ) || ! is_array( $data['options'] ) ) ) {
      $data['options'] = array();
    }

    if ( in_array( $data['type'], [ 'checkbox', 'toggle' ] ) ) {
      if ( ! isset( $data['value'] ) ) {
        $data['value'] = 1;
      }
      if ( ! isset( $data['unchecked_value'] ) ) {
        $data['unchecked_value'] = 0;
      }
    }

    if ( $data['type'] === 'colorpalette' ) {
      if ( ! isset( $data['addable'] ) ) {
        $data['addable'] = false;
      }

      if ( ! isset( $data['removable'] ) ) {
        $data['removable'] = $data['addable'];
      }

      if ( ! isset( $data['mode'] ) || ! in_array( $data['mode'], [ 'vertical', 'horizontal' ], true ) ) {
        $data['mode'] = 'horizontal';
      }

      $attributes['data-addable']   = (int) $data['addable'];
      $attributes['data-removable'] = (int) $data['removable'];
      $attributes['data-mode']      = $data['mode'];

      if ( ! isset( $data['max_items'] ) ) {
        $data['max_items'] = 20;
      }

      if ( ! empty( $data['max_items'] ) ) {
        $attributes['data-max-items'] = (int) $data['max_items'];
      }
    }

    if ( $data['type'] === 'gradientcolorpicker' ) {
      if ( ! isset( $data['max_colors'] ) ) {
        $data['max_colors'] = 4;
      }

      $attributes['data-max-colors'] = (int) $data['max_colors'];
    }

    if ( $data['type'] === 'media' ) {
      if ( ! isset( $data['media_max_number'] ) ) {
        $data['media_max_number'] = 1;
      }
      $data['media_max_number'] = (int) $data['media_max_number'];
      $data['media_max_number'] = max( 1, $data['media_max_number'] );
      $data['media_max_number'] = min( 18, $data['media_max_number'] );

      $attributes['data-max-number'] = $data['media_max_number'];
    }

    if ( in_array( $data['type'], [
        'userselect',
        'userroleselect',
        'posttypeselect',
        'postselect',
        'taxonomyselect',
        'termselect',
        'menuselect',
      ] ) && ( ! isset( $data['args'] ) || ! is_array( $data['args'] ) ) ) {
      $data['args'] = array();
    }

    if ( $data['type'] === 'wpcolorpicker' ) {
      $data['class'] = self::getClass( $data, self::prefix . 'wp-color-picker' );
      $data['type']  = 'text';
    }
    $data['attributes'] = $attributes;

    return $data;
  }

  public static function getAttributes( $data, $default = [] ): string {
    $attributes = '';

    if ( is_array( $data['attributes'] ) && is_array( $default ) ) {
      $data['attributes'] = array_merge( $default, $data['attributes'] );
    }

    if ( ! empty( $data['attributes'] ) && is_array( $data['attributes'] ) ) {
      foreach ( $data['attributes'] as $key => $value ) {
        $attributes .= ' ' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
      }
    }

    return $attributes;
  }

  private static function getClass( $data, $default = '' ): string {
    $class = $default;

    if ( ! empty( $data['class'] ) ) {
      $class .= ' ' . ( is_array( $data['class'] ) ? implode( ' ', $data['class'] ) : $data['class'] );
    }

    return esc_attr( $class );
  }
}
