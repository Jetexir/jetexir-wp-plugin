<?php

namespace Jetexir\App\Product;

use \Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Elementor "Variation Image Swatches" widget.
 *
 * Loaded only when Elementor is active; renders through the parent addon.
 * Registered under the "jetexir_variation_swatches" widget slug.
 *
 * @package Jetexir\App\Product
 */
class ProductVariationImageSwatchesElementor extends Widget_Base {

  /**
   * The parent addon instance, injected before registration.
   *
   * @var ProductVariationImageSwatches
   */
  public static $addon;

  public function get_name(): string {
    return 'jetexir_variation_swatches';
  }

  public function get_title(): string {
    return esc_html__( 'Variation Image Swatches', 'jetexir' );
  }

  public function get_icon(): string {
    return 'eicon-product-info';
  }

  public function get_categories(): array {
    return array( 'woocommerce-elements', 'general' );
  }

  public function get_keywords(): array {
    return array(
      'woocommerce',
      'variation',
      'swatch',
      'attribute',
      'image',
      'cart',
      'quantity'
    );
  }

  public function get_style_depends(): array {
    return array( 'jetexir-swatches' );
  }

  public function get_script_depends(): array {
    return array( 'jetexir-swatches' );
  }

  protected function register_controls(): void {
    $this->start_controls_section(
      'jetexir_vis_content',
      array(
        'label' => esc_html__( 'Display & features', 'jetexir' ),
        'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
      )
    );

    $this->add_control(
      'layout',
      array(
        'label'   => esc_html__( 'Options layout', 'jetexir' ),
        'type'    => \Elementor\Controls_Manager::SELECT,
        'default' => 'horizontal',
        'options' => array(
          'horizontal' => esc_html__( 'Horizontal card', 'jetexir' ),
          'vertical'   => esc_html__( 'Vertical card', 'jetexir' ),
          'circle'     => esc_html__( 'Circular image', 'jetexir' ),
          'pill'       => esc_html__( 'Compact pill', 'jetexir' ),
          'tile'       => esc_html__( 'Image tile', 'jetexir' ),
        ),
      )
    );

    $this->add_control(
      'show_summary',
      array(
        'label'        => esc_html__( 'Show user selection box', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'label_on'     => esc_html__( 'Yes', 'jetexir' ),
        'label_off'    => esc_html__( 'No', 'jetexir' ),
        'return_value' => 'yes',
        'default'      => 'yes',
      )
    );

    $this->add_control(
      'summary_layout',
      array(
        'label'     => esc_html__( 'Selection summary layout', 'jetexir' ),
        'type'      => \Elementor\Controls_Manager::SELECT,
        'default'   => 'bar',
        'options'   => array(
          'bar'       => esc_html__( 'Horizontal bar', 'jetexir' ),
          'stacked'   => esc_html__( 'Stacked card', 'jetexir' ),
          'stats'     => esc_html__( 'Three-column stats', 'jetexir' ),
          'pill'      => esc_html__( 'Compact pill', 'jetexir' ),
          'highlight' => esc_html__( 'Highlight card', 'jetexir' ),
        ),
        'condition' => array( 'show_summary' => 'yes' ),
      )
    );

    $this->add_control(
      'show_attribute_labels',
      array(
        'label'        => esc_html__( 'Show attribute label', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
      )
    );

    $this->add_control(
      'show_option_labels',
      array(
        'label'        => esc_html__( 'Show option names', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
      )
    );

    $this->add_control(
      'show_images',
      array(
        'label'        => esc_html__( 'Show option images', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
      )
    );

    $this->add_control(
      'show_price',
      array(
        'label'        => esc_html__( 'Show price', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => array( 'show_summary' => 'yes' ),
      )
    );

    $this->add_control(
      'show_stock',
      array(
        'label'        => esc_html__( 'Show stock', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => array( 'show_summary' => 'yes' ),
      )
    );

    $this->add_control(
      'show_stock_qty',
      array(
        'label'        => esc_html__( 'Show exact stock quantity', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => array(
          'show_summary' => 'yes',
          'show_stock'   => 'yes',
        ),
      )
    );

    $this->add_control(
      'hide_native_selects',
      array(
        'label'        => esc_html__( 'Hide default WooCommerce dropdown', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => '',
        'description'  => esc_html__( 'The native selects are hidden while WooCommerce variation and add-to-cart logic stays active.', 'jetexir' ),
      )
    );

    $this->add_control(
      'editor_preview_note',
      array(
        'type'            => \Elementor\Controls_Manager::RAW_HTML,
        'raw'             => esc_html__( 'In the Elementor editor, when no variable product is in context, the widget renders an interactive sample so you can preview layout and style changes live.', 'jetexir' ),
        'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
      )
    );

    $this->end_controls_section();

    $this->start_controls_section(
      'jetexir_vis_cart_content',
      array(
        'label' => esc_html__( 'Add to cart & quantity', 'jetexir' ),
        'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
      )
    );
    $this->add_control(
      'show_cart',
      array(
        'label'        => esc_html__( 'Show add to cart button', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
      )
    );
    $this->add_control(
      'cart_layout',
      array(
        'label'     => esc_html__( 'Button & quantity layout', 'jetexir' ),
        'type'      => \Elementor\Controls_Manager::SELECT,
        'default'   => 'row',
        'options'   => array(
          'row'     => esc_html__( 'Classic row', 'jetexir' ),
          'stacked' => esc_html__( 'Stacked', 'jetexir' ),
          'split'   => esc_html__( 'Split', 'jetexir' ),
          'compact' => esc_html__( 'Compact pill', 'jetexir' ),
          'full'    => esc_html__( 'Full width', 'jetexir' ),
        ),
        'condition' => array( 'show_cart' => 'yes' ),
      )
    );
    $this->add_control(
      'show_quantity',
      array(
        'label'        => esc_html__( 'Show quantity', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => array( 'show_cart' => 'yes' ),
      )
    );
    $this->add_control(
      'quantity_style',
      array(
        'label'     => esc_html__( 'Quantity style', 'jetexir' ),
        'type'      => \Elementor\Controls_Manager::SELECT,
        'default'   => 'box',
        'options'   => array(
          'box'     => esc_html__( 'Standard box', 'jetexir' ),
          'pill'    => esc_html__( 'Pill', 'jetexir' ),
          'minimal' => esc_html__( 'Minimal separate', 'jetexir' ),
        ),
        'condition' => array( 'show_cart' => 'yes', 'show_quantity' => 'yes' ),
      )
    );
    $this->add_control(
      'show_quantity_buttons',
      array(
        'label'        => esc_html__( 'Show + and − buttons', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => 'yes',
        'condition'    => array( 'show_cart' => 'yes', 'show_quantity' => 'yes' ),
      )
    );
    $this->add_control(
      'cart_button_text',
      array(
        'label'       => esc_html__( 'Button text', 'jetexir' ),
        'type'        => \Elementor\Controls_Manager::TEXT,
        'default'     => esc_html__( 'Add to cart', 'jetexir' ),
        'placeholder' => esc_html__( 'Add to cart', 'jetexir' ),
        'condition'   => array( 'show_cart' => 'yes' ),
      )
    );
    $this->add_control(
      'hide_native_cart',
      array(
        'label'        => esc_html__( 'Hide default WooCommerce cart UI', 'jetexir' ),
        'type'         => \Elementor\Controls_Manager::SWITCHER,
        'return_value' => 'yes',
        'default'      => '',
        'description'  => esc_html__( 'If your single product template also has the WooCommerce Add To Cart widget, enabling this option hides the default UI while the standard form stays active for syncing and order submission.', 'jetexir' ),
        'condition'    => array( 'show_cart' => 'yes' ),
      )
    );
    $this->end_controls_section();

    $this->start_controls_section(
      'jetexir_vis_general_style',
      array(
        'label' => esc_html__( 'Global style', 'jetexir' ),
        'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
      )
    );
    $this->add_control(
      'global_text_color',
      array(
        'label'     => esc_html__( 'Text color', 'jetexir' ),
        'type'      => \Elementor\Controls_Manager::COLOR,
        'selectors' => array( '{{WRAPPER}} .jetexir-vis-widget' => 'color: {{VALUE}};' ),
      )
    );
    $this->add_group_control(
      \Elementor\Group_Control_Typography::get_type(),
      array(
        'name'     => 'global_typography',
        'label'    => esc_html__( 'Typography', 'jetexir' ),
        'selector' => '{{WRAPPER}} .jetexir-vis-widget',
      )
    );
    $this->add_responsive_control(
      'groups_gap',
      array(
        'label'      => esc_html__( 'Space between attributes', 'jetexir' ),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => array( 'px' ),
        'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
        'selectors'  => array( '{{WRAPPER}} .jetexir-vis-groups' => 'gap: {{SIZE}}{{UNIT}};' ),
      )
    );
    $this->end_controls_section();

    $this->start_controls_section(
      'jetexir_vis_cards_style',
      array(
        'label' => esc_html__( 'Option cards', 'jetexir' ),
        'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
      )
    );
    $this->add_responsive_control(
      'options_gap',
      array(
        'label'      => esc_html__( 'Options gap', 'jetexir' ),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => array( 'px' ),
        'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
        'selectors'  => array( '{{WRAPPER}} .jetexir-vis-options' => 'gap: {{SIZE}}{{UNIT}}; --jetexir-vis-gap: {{SIZE}}{{UNIT}};' ),
      )
    );
    $this->add_responsive_control(
      'option_alignment',
      array(
        'label'     => esc_html__( 'Options alignment', 'jetexir' ),
        'type'      => \Elementor\Controls_Manager::CHOOSE,
        'options'   => array(
          'flex-start' => array( 'title' => esc_html__( 'Start', 'jetexir' ), 'icon' => 'eicon-text-align-right' ),
          'center'     => array( 'title' => esc_html__( 'Center', 'jetexir' ), 'icon' => 'eicon-text-align-center' ),
          'flex-end'   => array( 'title' => esc_html__( 'End', 'jetexir' ), 'icon' => 'eicon-text-align-left' ),
        ),
        'selectors' => array( '{{WRAPPER}} .jetexir-vis-options' => 'justify-content: {{VALUE}};' ),
      )
    );
    $this->add_responsive_control(
      'grid_columns',
      array(
        'label'     => esc_html__( 'Columns', 'jetexir' ),
        'type'      => \Elementor\Controls_Manager::SELECT,
        'default'   => '3',
        'options'   => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ),
        'condition' => array( 'layout' => array( 'vertical', 'tile' ) ),
        'selectors' => array( '{{WRAPPER}} .jetexir-vis-options' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
      )
    );

    $this->add_responsive_control(
      'card_min_width',
      array(
        'label'      => esc_html__( 'Card min width', 'jetexir' ),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => array( 'px', '%' ),
        'range'      => array(
          'px' => array( 'min' => 0, 'max' => 400 ),
          '%'  => array( 'min' => 0, 'max' => 100 )
        ),
        'selectors'  => array( '{{WRAPPER}} .jetexir-vis-option' => 'min-width: {{SIZE}}{{UNIT}};' ),
      )
    );
    $this->add_responsive_control(
      'card_padding',
      array(
        'label'      => esc_html__( 'Padding', 'jetexir' ),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => array( 'px', 'em' ),
        'selectors'  => array( '{{WRAPPER}} .jetexir-vis-option' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
      )
    );
    $this->add_responsive_control(
      'card_radius',
      array(
        'label'      => esc_html__( 'Corner radius', 'jetexir' ),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => array( 'px', '%' ),
        'selectors'  => array( '{{WRAPPER}} .jetexir-vis-option' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
      )
    );
    $this->add_group_control(
      \Elementor\Group_Control_Border::get_type(),
      array( 'name' => 'card_border_group', 'selector' => '{{WRAPPER}} .jetexir-vis-option' )
    );
    $this->add_group_control(
      \Elementor\Group_Control_Box_Shadow::get_type(),
      array( 'name' => 'card_shadow', 'selector' => '{{WRAPPER}} .jetexir-vis-option' )
    );

    $this->start_controls_tabs( 'card_state_tabs' );
    $this->start_controls_tab( 'card_normal_tab', array( 'label' => esc_html__( 'Normal', 'jetexir' ) ) );
    $this->add_control( 'card_bg', array(
      'label'     => esc_html__( 'Background', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-option' => 'background-color: {{VALUE}};' )
    ) );
    $this->add_control( 'card_text', array(
      'label'     => esc_html__( 'Text color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-option' => 'color: {{VALUE}};' )
    ) );
    $this->end_controls_tab();
    $this->start_controls_tab( 'card_hover_tab', array( 'label' => esc_html__( 'Hover', 'jetexir' ) ) );
    $this->add_control( 'hover_bg', array(
      'label'     => esc_html__( 'Background', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-option:hover' => 'background-color: {{VALUE}};' )
    ) );
    $this->add_control( 'hover_text', array(
      'label'     => esc_html__( 'Text color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-option:hover' => 'color: {{VALUE}};' )
    ) );
    $this->add_control( 'hover_border', array(
      'label'     => esc_html__( 'Border color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-option:hover' => 'border-color: {{VALUE}};' )
    ) );
    $this->end_controls_tab();
    $this->start_controls_tab( 'card_active_tab', array( 'label' => esc_html__( 'Active', 'jetexir' ) ) );
    $this->add_control( 'active_bg', array(
      'label'     => esc_html__( 'Background', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-option.jetexir-vis-active' => 'background-color: {{VALUE}};' )
    ) );
    $this->add_control( 'active_color', array(
      'label'     => esc_html__( 'Text color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-option.jetexir-vis-active' => 'color: {{VALUE}};' )
    ) );
    $this->add_control( 'active_border', array(
      'label'     => esc_html__( 'Border color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-option.jetexir-vis-active' => 'border-color: {{VALUE}}; box-shadow:0 0 0 1px {{VALUE}};' )
    ) );
    $this->end_controls_tab();
    $this->end_controls_tabs();

    $this->add_group_control(
      \Elementor\Group_Control_Typography::get_type(),
      array(
        'name'     => 'card_typography',
        'label'    => esc_html__( 'Option name typography', 'jetexir' ),
        'selector' => '{{WRAPPER}} .jetexir-vis-option-label'
      )
    );
    $this->end_controls_section();

    $this->start_controls_section(
      'jetexir_vis_image_style',
      array(
        'label'     => esc_html__( 'Option images', 'jetexir' ),
        'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
        'condition' => array( 'show_images' => 'yes' ),
      )
    );
    $this->add_responsive_control(
      'image_size',
      array(
        'label'      => esc_html__( 'Image size', 'jetexir' ),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => array( 'px' ),
        'range'      => array( 'px' => array( 'min' => 20, 'max' => 180 ) ),
        'selectors'  => array( '{{WRAPPER}} .jetexir-vis-option-image' => 'width:{{SIZE}}{{UNIT}};height:{{SIZE}}{{UNIT}};flex-basis:{{SIZE}}{{UNIT}};' )
      )
    );
    $this->add_responsive_control(
      'image_radius',
      array(
        'label'      => esc_html__( 'Image radius', 'jetexir' ),
        'type'       => \Elementor\Controls_Manager::DIMENSIONS,
        'size_units' => array( 'px', '%' ),
        'selectors'  => array( '{{WRAPPER}} .jetexir-vis-option-image' => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' )
      )
    );
    $this->add_control(
      'image_object_fit',
      array(
        'label'     => esc_html__( 'Object fit', 'jetexir' ),
        'type'      => \Elementor\Controls_Manager::SELECT,
        'default'   => 'cover',
        'options'   => array( 'cover' => 'Cover', 'contain' => 'Contain', 'fill' => 'Fill' ),
        'selectors' => array( '{{WRAPPER}} .jetexir-vis-option-image' => 'object-fit:{{VALUE}};' )
      )
    );
    $this->add_group_control( \Elementor\Group_Control_Border::get_type(), array(
      'name'     => 'image_border',
      'selector' => '{{WRAPPER}} .jetexir-vis-option-image'
    ) );
    $this->end_controls_section();

    $this->start_controls_section(
      'jetexir_vis_title_style',
      array(
        'label'     => esc_html__( 'Attribute titles', 'jetexir' ),
        'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
        'condition' => array( 'show_attribute_labels' => 'yes' ),
      )
    );
    $this->add_control( 'group_title_color', array(
      'label'     => esc_html__( 'Color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-group-title' => 'color:{{VALUE}};' )
    ) );
    $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
      'name'     => 'group_title_typography',
      'label'    => esc_html__( 'Typography', 'jetexir' ),
      'selector' => '{{WRAPPER}} .jetexir-vis-group-title'
    ) );
    $this->add_responsive_control( 'group_title_spacing', array(
      'label'      => esc_html__( 'Spacing to options', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::SLIDER,
      'size_units' => array( 'px' ),
      'range'      => array(
        'px' => array(
          'min' => 0,
          'max' => 40
        )
      ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-group-title' => 'margin-bottom:{{SIZE}}{{UNIT}};' )
    ) );
    $this->end_controls_section();

    $this->start_controls_section(
      'jetexir_vis_cart_style',
      array(
        'label'     => esc_html__( 'Buy button & quantity', 'jetexir' ),
        'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
        'condition' => array( 'show_cart' => 'yes' ),
      )
    );
    $this->add_responsive_control( 'cart_gap', array(
      'label'      => esc_html__( 'Gap between button and quantity', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::SLIDER,
      'size_units' => array( 'px' ),
      'range'      => array(
        'px' => array(
          'min' => 0,
          'max' => 50
        )
      ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-cart' => 'gap:{{SIZE}}{{UNIT}};' )
    ) );
    $this->add_responsive_control( 'cart_spacing_top', array(
      'label'      => esc_html__( 'Top spacing', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::SLIDER,
      'size_units' => array( 'px' ),
      'range'      => array(
        'px' => array(
          'min' => 0,
          'max' => 100
        )
      ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-cart' => 'margin-top:{{SIZE}}{{UNIT}};' )
    ) );
    $this->add_responsive_control( 'cart_max_width', array(
      'label'      => esc_html__( 'Group max width', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::SLIDER,
      'size_units' => array( 'px', '%' ),
      'range'      => array(
        'px' => array(
          'min' => 200,
          'max' => 1200
        ),
        '%'  => array(
          'min' => 20,
          'max' => 100
        )
      ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-cart' => 'max-width:{{SIZE}}{{UNIT}};' )
    ) );

    $this->add_control( 'qty_heading', array(
      'label'     => esc_html__( 'Quantity style', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::HEADING,
      'separator' => 'before',
      'condition' => array( 'show_quantity' => 'yes' )
    ) );
    $this->add_responsive_control( 'qty_width', array(
      'label'      => esc_html__( 'Quantity width', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::SLIDER,
      'size_units' => array( 'px', '%' ),
      'range'      => array(
        'px' => array(
          'min' => 80,
          'max' => 320
        ),
        '%'  => array(
          'min' => 10,
          'max' => 100
        )
      ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-quantity' => 'width:{{SIZE}}{{UNIT}};min-width:0;' ),
      'condition'  => array( 'show_quantity' => 'yes' )
    ) );
    $this->add_responsive_control( 'qty_height', array(
      'label'      => esc_html__( 'Height', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::SLIDER,
      'size_units' => array( 'px' ),
      'range'      => array(
        'px' => array(
          'min' => 32,
          'max' => 100
        )
      ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-quantity, {{WRAPPER}} .jetexir-vis-cart-button' => 'min-height:{{SIZE}}{{UNIT}};' ),
      'condition'  => array( 'show_quantity' => 'yes' )
    ) );
    $this->add_control( 'qty_bg', array(
      'label'     => esc_html__( 'Quantity background', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-quantity' => 'background-color:{{VALUE}};' ),
      'condition' => array( 'show_quantity' => 'yes' )
    ) );
    $this->add_control( 'qty_text_color', array(
      'label'     => esc_html__( 'Number color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-quantity, {{WRAPPER}} .jetexir-vis-quantity-input' => 'color:{{VALUE}}!important;' ),
      'condition' => array( 'show_quantity' => 'yes' )
    ) );
    $this->add_control( 'qty_control_bg', array(
      'label'     => esc_html__( '+/− background', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-quantity-button' => 'background-color:{{VALUE}};' ),
      'condition' => array(
        'show_quantity'         => 'yes',
        'show_quantity_buttons' => 'yes'
      )
    ) );
    $this->add_control( 'qty_control_color', array(
      'label'     => esc_html__( '+/− color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-quantity-button' => 'color:{{VALUE}};' ),
      'condition' => array(
        'show_quantity'         => 'yes',
        'show_quantity_buttons' => 'yes'
      )
    ) );
    $this->add_group_control( \Elementor\Group_Control_Border::get_type(), array(
      'name'      => 'qty_border',
      'selector'  => '{{WRAPPER}} .jetexir-vis-quantity',
      'condition' => array( 'show_quantity' => 'yes' )
    ) );
    $this->add_responsive_control( 'qty_radius', array(
      'label'      => esc_html__( 'Quantity radius', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::DIMENSIONS,
      'size_units' => array( 'px', '%' ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-quantity' => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
      'condition'  => array( 'show_quantity' => 'yes' )
    ) );
    $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
      'name'      => 'qty_typography',
      'label'     => esc_html__( 'Quantity typography', 'jetexir' ),
      'selector'  => '{{WRAPPER}} .jetexir-vis-quantity-input',
      'condition' => array( 'show_quantity' => 'yes' )
    ) );

    $this->add_control( 'cart_button_heading', array(
      'label'     => esc_html__( 'Buy button style', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::HEADING,
      'separator' => 'before'
    ) );
    $this->start_controls_tabs( 'cart_button_tabs' );
    $this->start_controls_tab( 'cart_button_normal', array( 'label' => esc_html__( 'Normal', 'jetexir' ) ) );
    $this->add_control( 'cart_button_bg', array(
      'label'     => esc_html__( 'Background', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-cart-button' => 'background-color:{{VALUE}};' )
    ) );
    $this->add_control( 'cart_button_color', array(
      'label'     => esc_html__( 'Text color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-cart-button' => 'color:{{VALUE}};' )
    ) );
    $this->add_control( 'cart_button_border_color', array(
      'label'     => esc_html__( 'Border color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-cart-button' => 'border-color:{{VALUE}};' )
    ) );
    $this->end_controls_tab();
    $this->start_controls_tab( 'cart_button_hover', array( 'label' => esc_html__( 'Hover', 'jetexir' ) ) );
    $this->add_control( 'cart_button_hover_bg', array(
      'label'     => esc_html__( 'Background', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-cart-button:hover:not(:disabled)' => 'background-color:{{VALUE}};' )
    ) );
    $this->add_control( 'cart_button_hover_color', array(
      'label'     => esc_html__( 'Text color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-cart-button:hover:not(:disabled)' => 'color:{{VALUE}};' )
    ) );
    $this->add_control( 'cart_button_hover_border', array(
      'label'     => esc_html__( 'Border color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-cart-button:hover:not(:disabled)' => 'border-color:{{VALUE}};' )
    ) );
    $this->end_controls_tab();
    $this->end_controls_tabs();
    $this->add_group_control( \Elementor\Group_Control_Border::get_type(), array(
      'name'     => 'cart_button_border',
      'selector' => '{{WRAPPER}} .jetexir-vis-cart-button'
    ) );
    $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array(
      'name'     => 'cart_button_shadow',
      'selector' => '{{WRAPPER}} .jetexir-vis-cart-button'
    ) );
    $this->add_responsive_control( 'cart_button_radius', array(
      'label'      => esc_html__( 'Button radius', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::DIMENSIONS,
      'size_units' => array( 'px', '%' ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-cart-button' => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' )
    ) );
    $this->add_responsive_control( 'cart_button_padding', array(
      'label'      => esc_html__( 'Button padding', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::DIMENSIONS,
      'size_units' => array( 'px', 'em' ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-cart-button' => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' )
    ) );
    $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
      'name'     => 'cart_button_typography',
      'label'    => esc_html__( 'Button typography', 'jetexir' ),
      'selector' => '{{WRAPPER}} .jetexir-vis-cart-button'
    ) );
    $this->add_control( 'cart_button_disabled_opacity', array(
      'label'     => esc_html__( 'Disabled state opacity', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::SLIDER,
      'range'     => array(
        'px' => array(
          'min'  => 0.1,
          'max'  => 1,
          'step' => 0.05
        )
      ),
      'default'   => array( 'size' => 0.42 ),
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-cart-button:disabled' => 'opacity:{{SIZE}};' )
    ) );
    $this->end_controls_section();

    $this->start_controls_section(
      'jetexir_vis_summary_style',
      array(
        'label'     => esc_html__( 'User selection box', 'jetexir' ),
        'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
        'condition' => array( 'show_summary' => 'yes' ),
      )
    );

    $this->add_responsive_control(
      'summary_gap',
      array(
        'label'      => esc_html__( 'Box elements gap', 'jetexir' ),
        'type'       => \Elementor\Controls_Manager::SLIDER,
        'size_units' => array( 'px' ),
        'range'      => array( 'px' => array( 'min' => 0, 'max' => 50 ) ),
        'selectors'  => array(
          '{{WRAPPER}} .jetexir-vis-summary'       => 'gap:{{SIZE}}{{UNIT}};',
          '{{WRAPPER}} .jetexir-vis-summary-meta' => 'gap:{{SIZE}}{{UNIT}};',
        ),
      )
    );
    $this->add_responsive_control(
      'summary_text_align',
      array(
        'label'     => esc_html__( 'Text align', 'jetexir' ),
        'type'      => \Elementor\Controls_Manager::CHOOSE,
        'options'   => array(
          'right'  => array( 'title' => esc_html__( 'Right', 'jetexir' ), 'icon' => 'eicon-text-align-right' ),
          'center' => array( 'title' => esc_html__( 'Center', 'jetexir' ), 'icon' => 'eicon-text-align-center' ),
          'left'   => array( 'title' => esc_html__( 'Left', 'jetexir' ), 'icon' => 'eicon-text-align-left' ),
        ),
        'selectors' => array( '{{WRAPPER}} .jetexir-vis-summary' => 'text-align:{{VALUE}};' ),
      )
    );
    $this->add_control( 'summary_bg', array(
      'label'     => esc_html__( 'Background', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-summary' => 'background-color:{{VALUE}};' )
    ) );
    $this->add_control( 'summary_text', array(
      'label'     => esc_html__( 'Text color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-summary' => 'color:{{VALUE}};' )
    ) );
    $this->add_control( 'summary_label_color', array(
      'label'     => esc_html__( '"Your selection" label color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-summary-label' => 'color:{{VALUE}};' )
    ) );
    $this->add_control( 'summary_value_color', array(
      'label'     => esc_html__( 'Selected value color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-summary-value' => 'color:{{VALUE}};' )
    ) );
    $this->add_control( 'summary_price_color', array(
      'label'     => esc_html__( 'Price color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-summary-price, {{WRAPPER}} .jetexir-vis-summary-price .price, {{WRAPPER}} .jetexir-vis-summary-price .amount' => 'color:{{VALUE}}!important;' ),
      'condition' => array( 'show_price' => 'yes' )
    ) );
    $this->add_control( 'summary_stock_color', array(
      'label'     => esc_html__( 'Stock color', 'jetexir' ),
      'type'      => \Elementor\Controls_Manager::COLOR,
      'selectors' => array( '{{WRAPPER}} .jetexir-vis-summary-stock' => 'color:{{VALUE}};' ),
      'condition' => array( 'show_stock' => 'yes' )
    ) );
    $this->add_group_control( \Elementor\Group_Control_Border::get_type(), array(
      'name'     => 'summary_border_group',
      'selector' => '{{WRAPPER}} .jetexir-vis-summary'
    ) );
    $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array(
      'name'     => 'summary_shadow',
      'selector' => '{{WRAPPER}} .jetexir-vis-summary'
    ) );
    $this->add_responsive_control( 'summary_radius', array(
      'label'      => esc_html__( 'Corner radius', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::DIMENSIONS,
      'size_units' => array( 'px', '%' ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-summary' => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' )
    ) );
    $this->add_responsive_control( 'summary_padding', array(
      'label'      => esc_html__( 'Padding', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::DIMENSIONS,
      'size_units' => array( 'px', 'em' ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-summary' => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' )
    ) );
    $this->add_responsive_control( 'summary_spacing', array(
      'label'      => esc_html__( 'Bottom spacing', 'jetexir' ),
      'type'       => \Elementor\Controls_Manager::SLIDER,
      'size_units' => array( 'px' ),
      'range'      => array(
        'px' => array(
          'min' => 0,
          'max' => 60
        )
      ),
      'selectors'  => array( '{{WRAPPER}} .jetexir-vis-summary' => 'margin-bottom:{{SIZE}}{{UNIT}};' )
    ) );
    $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
      'name'     => 'summary_typography',
      'label'    => esc_html__( 'Box typography', 'jetexir' ),
      'selector' => '{{WRAPPER}} .jetexir-vis-summary'
    ) );
    $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
      'name'     => 'summary_value_typography',
      'label'    => esc_html__( 'Selected value typography', 'jetexir' ),
      'selector' => '{{WRAPPER}} .jetexir-vis-summary-value'
    ) );
    $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
      'name'      => 'summary_price_typography',
      'label'     => esc_html__( 'Price typography', 'jetexir' ),
      'selector'  => '{{WRAPPER}} .jetexir-vis-summary-price',
      'condition' => array( 'show_price' => 'yes' )
    ) );
    $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array(
      'name'      => 'summary_stock_typography',
      'label'     => esc_html__( 'Stock typography', 'jetexir' ),
      'selector'  => '{{WRAPPER}} .jetexir-vis-summary-stock',
      'condition' => array( 'show_stock' => 'yes' )
    ) );
    $this->end_controls_section();
  }

  protected function render(): void {
    static::$addon->renderSwatchesWidget( $this->get_settings_for_display(), $this->get_id() );
  }
}
