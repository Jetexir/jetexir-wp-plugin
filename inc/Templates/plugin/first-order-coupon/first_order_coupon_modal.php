<?php

defined( 'ABSPATH' ) or die();
?>

<div id="jetexir-first-order-coupon-modal" class="jetexir-modal jetexir-fade" tabindex="-1"
     aria-labelledby="jetexirFirstOrderCouponModalLabel" aria-hidden="true" style="--jetexir-modal-border-width:0">
  <div class="jetexir-modal-dialog">
    <div class="jetexir-modal-content">
      <div class="jetexir-modal-header">
        <span class="jetexir-modal-title"
              id="jetexirFirstOrderCouponModalLabel"><?php echo esc_html( $args['modal_title'] ?? '' ); ?></span>
        <button type="button" class="jetexir-button jetexir-button-close" data-jetexir-dismiss="modal"
                aria-label="<?php esc_html_e( 'Close', 'jetexir' ) ?>"></button>
      </div>
      <div class="jetexir-modal-body">
        <?php
        /**
         * Fires to display the first order coupon modal body content.
         *
         * @since 1.1
         *
         */
        do_action( 'jetexir_first_order_coupon_modal_body' );
        ?>
      </div>
    </div>
  </div>
</div>
