<?php
/**
 * Cart button and cart message handling.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CQFW_Cart {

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
		$settings = CQFW_Settings::get_settings();

		if ( empty( $settings['enable_cart_button'] ) || ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$message = $this->build_cart_message();
		$url     = ( new CQFW_Analytics() )->build_whatsapp_url( $message );

		if ( '' === $url ) {
			return;
		}

		echo '<div class="cqfw-cart-cta">';

		$allowed_icon = array(
			'span' => array(
				'class'       => array(),
				'aria-hidden' => array(),
				'style'       => array(),
			),
			'svg'  => array(
				'class'   => array(),
				'width'   => array(),
				'height'  => array(),
				'viewBox' => array(),
				'fill'    => array(),
				'xmlns'   => array(),
			),
			'path' => array(
				'd' => array(),
			),
		);

		printf(
			'<a class="button alt cqfw-wa-button" style="display: flex;justify-content: center; align-items: center; %2$s" href="%1$s" data-cqfw-track="1" data-page-type="cart" data-product-id="" data-whatsapp-url="%1$s">%3$s%4$s</a>',
			esc_url( $url ),
			esc_attr( CQFW_Settings::get_button_inline_style() ),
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
			$product_price = CQFW_Analytics::format_price_text( $product->get_price() );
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
		$icon_url = CQFW_Settings::get_button_icon_url();
		if ( '' === $icon_url ) {
			return '<svg class="cqfw-button-svg-icon" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.888-.788-1.489-1.761-1.663-2.06-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.82 9.82 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.81 11.81 0 0 0 12.05 0C5.495 0 .16 5.333.158 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.88 11.88 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.332 11.893-11.893a11.82 11.82 0 0 0-3.48-8.413Z"/></svg>';
		}

		$style = 'background-image:url(' . esc_url_raw( $icon_url ) . ')';

		return sprintf(
			'<span class="cqfw-button-icon" aria-hidden="true" style="%s"></span>',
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
		if ( '' !== CQFW_Settings::get_button_icon_url() ) {
			return '<span class="screen-reader-text">' . esc_html( $label ) . '</span>';
		}

		return '<span class="cqfw-floating-label">' . esc_html( $label ) . '</span>';
	}
}
