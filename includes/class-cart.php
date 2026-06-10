<?php
/**
 * Cart button and cart message handling.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TQFW_Cart {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'woocommerce_after_cart_totals', array( $this, 'render_cart_button' ) );
	}

	/**
	 * Render the cart button.
	 *
	 * @return void
	 */
	public function render_cart_button() {
		$settings = TQFW_Settings::get_settings();

		if ( empty( $settings['enable_cart_button'] ) || ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$message = $this->build_cart_message();
		$url     = ( new TQFW_Analytics() )->build_whatsapp_url( $message );

		if ( '' === $url ) {
			return;
		}

		echo '<div class="tqfw-cart-cta">';

		$allowed_icon = array(
			'span' => array(
				'class'       => array(),
				'aria-hidden' => array(),
				'style'       => array(),
			),
		);

		printf(
			'<a class="button alt tqfw-wa-button" style="%2$s" href="%1$s" data-tqfw-track="1" data-page-type="cart" data-product-id="" data-whatsapp-url="%1$s">%3$s%4$s</a>',
			esc_url( $url ),
			esc_attr( TQFW_Settings::get_button_inline_style() ),
			wp_kses( $this->render_button_icon(), $allowed_icon ),
			wp_kses( $this->render_button_label( __( 'Send Cart to WhatsApp', 'chat-quote-for-woocommerce' ) ), array( 'span' => array( 'class' => array() ) ) )
		);

		echo '</div>';
	}

	/**
	 * Build a cart summary message.
	 *
	 * @return string
	 */
	public function build_cart_message() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return '';
		}

		$lines   = array();
		$lines[] = __( 'Hello,', 'chat-quote-for-woocommerce' );
		$lines[] = '';
		$lines[] = __( 'I am interested in the following cart items:', 'chat-quote-for-woocommerce' );

		$index = 1;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
			if ( ! $product ) {
				continue;
			}

			$product_id   = $product->get_id();
			$product_name = $product->get_name();
			$product_price = TQFW_Analytics::format_price_text( $product->get_price() );
			$product_qty  = isset( $cart_item['quantity'] ) ? absint( $cart_item['quantity'] ) : 1;
			$product_sku  = $product->get_sku();
			$product_url  = get_permalink( $product_id );

			$lines[] = sprintf( '%1$d. %2$s', $index, $product_name );
			$lines[] = 'Product: ' . $product_name;
			$lines[] = 'Price: ' . $product_price;
			$lines[] = 'SKU: ' . $product_sku;
			$lines[] = 'Quantity: ' . $product_qty;
			$lines[] = 'URL: ' . $product_url;
			$lines[] = '';
			$index++;
		}

		$lines[] = '';
		$lines[] = __( 'Please provide a quote.', 'chat-quote-for-woocommerce' );

		return trim( implode( "\n", $lines ) );
	}

	/**
	 * Render the configured icon HTML.
	 *
	 * @return string
	 */
	private function render_button_icon() {
		$icon_url = TQFW_Settings::get_button_icon_url();
		if ( '' === $icon_url ) {
			return '';
		}

		$style = 'background-image:url(' . esc_url_raw( $icon_url ) . ')';

		return sprintf(
			'<span class="tqfw-button-icon" aria-hidden="true" style="%s"></span>',
			esc_attr( $style )
		);
	}

	/**
	 * Render label or screen-reader-only label when an icon is set.
	 *
	 * @param string $label Label text.
	 * @return string
	 */
	private function render_button_label( $label ) {
		if ( '' !== TQFW_Settings::get_button_icon_url() ) {
			return '<span class="screen-reader-text">' . esc_html( $label ) . '</span>';
		}

		return '<span class="tqfw-floating-label">' . esc_html( $label ) . '</span>';
	}
}
