<?php
/**
 * Product/shop WhatsApp buttons and floating chat widget.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TQFW_WhatsApp {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_floating_widget' ) );

		$position = TQFW_Settings::get_setting( 'button_position', 'after_add_to_cart' );
		if ( 'before_add_to_cart' === $position ) {
			add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_product_button' ) );
		} elseif ( 'product_meta' === $position ) {
			add_action( 'woocommerce_product_meta_start', array( $this, 'render_product_button' ) );
		} else {
			add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'render_product_button' ) );
		}

		add_action( 'woocommerce_after_shop_loop_item', array( $this, 'render_shop_button' ), 11 );
	}

	/**
	 * Should assets load.
	 *
	 * @return bool
	 */
	private function should_load_assets() {
		if ( is_admin() ) {
			return false;
		}

		$settings = TQFW_Settings::get_settings();

		if ( ! empty( $settings['enable_chat_widget'] ) || ! empty( $settings['enable_floating_button'] ) ) {
			return true;
		}

		if ( function_exists( 'is_product' ) && is_product() && ! empty( $settings['enable_product_button'] ) ) {
			return true;
		}

		if ( function_exists( 'is_shop' ) && is_shop() && ! empty( $settings['enable_shop_button'] ) ) {
			return true;
		}

		if ( function_exists( 'is_cart' ) && is_cart() && ! empty( $settings['enable_cart_button'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Enqueue front-end assets.
	 *
	 * @return void
	 */
	public function maybe_enqueue_assets() {
		if ( ! $this->should_load_assets() ) {
			return;
		}

		wp_enqueue_style(
			'tqfw-chat-widget',
			TQFW_URL . 'assets/css/chat-widget.css',
			array(),
			TQFW_VERSION
		);

		wp_enqueue_script(
			'tqfw-chat-widget',
			TQFW_URL . 'assets/js/chat-widget.js',
			array(),
			TQFW_VERSION,
			true
		);

		wp_localize_script(
			'tqfw-chat-widget',
			'tqfwChat',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'tqfw_nonce' ),
				'settings'        => TQFW_Settings::get_settings(),
				'ajaxActionTrack' => 'tqfw_log_click',
				'ajaxActionChat'  => 'tqfw_send_chat_message',
				'context'         => $this->get_page_context(),
				'product'         => $this->get_product_context(),
			)
		);
	}

	/**
	 * Render the product button.
	 *
	 * @return void
	 */
	public function render_product_button() {
		$settings = TQFW_Settings::get_settings();

		if ( empty( $settings['enable_product_button'] ) || ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$product = $this->get_current_product();
		if ( ! $product ) {
			return;
		}

		$url = $this->build_product_whatsapp_url( $product );
		if ( '' === $url ) {
			return;
		}

		printf(
			'<p class="tqfw-product-cta"><a class="button alt tqfw-wa-button" style="%4$s" href="%1$s" data-tqfw-track="1" data-page-type="product" data-product-id="%2$d" data-whatsapp-url="%1$s">%5$s%6$s</a></p>',
			esc_url( $url ),
			absint( $product->get_id() ),
			esc_html__( 'Chat on WhatsApp', 'chat-quote-for-woocommerce' ),
			esc_attr( TQFW_Settings::get_button_inline_style() ),
			wp_kses_post( $this->render_button_icon() ),
			wp_kses_post( $this->render_button_label( __( 'Chat on WhatsApp', 'chat-quote-for-woocommerce' ) ) )
		);
	}

	/**
	 * Render the shop/archive button.
	 *
	 * @return void
	 */
	public function render_shop_button() {
		$settings = TQFW_Settings::get_settings();

		if ( empty( $settings['enable_shop_button'] ) || ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$url = $this->build_product_whatsapp_url( $product );
		if ( '' === $url ) {
			return;
		}

		echo '<div class="tqfw-shop-cta">';
		printf(
			'<a class="button tqfw-wa-button" style="%4$s" href="%1$s" data-tqfw-track="1" data-page-type="shop" data-product-id="%2$d" data-whatsapp-url="%1$s">%5$s%6$s</a>',
			esc_url( $url ),
			absint( $product->get_id() ),
			esc_html__( 'Request Quote', 'chat-quote-for-woocommerce' ),
			esc_attr( TQFW_Settings::get_button_inline_style() ),
			wp_kses_post( $this->render_button_icon( 'shop' ) ),
			wp_kses_post( $this->render_button_label( __( 'Request Quote', 'chat-quote-for-woocommerce' ), 'shop' ) )
		);
		echo '</div>';
	}

	/**
	 * Render floating button and messenger widget.
	 *
	 * @return void
	 */
	public function render_floating_widget() {
		$settings = TQFW_Settings::get_settings();

		if ( empty( $settings['enable_chat_widget'] ) || empty( $settings['enable_floating_button'] ) ) {
			return;
		}

		$title      = ! empty( $settings['chat_popup_title'] ) ? $settings['chat_popup_title'] : __( 'Chat with us', 'chat-quote-for-woocommerce' );
		$buttonText = ! empty( $settings['floating_button_text'] ) ? $settings['floating_button_text'] : __( 'Chat with us', 'chat-quote-for-woocommerce' );
		$product    = $this->get_product_context();
		$page_url   = $this->get_current_url();
		$has_icon   = '' !== TQFW_Settings::get_button_icon_url( 'floating' );
		$button_classes = $has_icon ? 'tqfw-floating-button tqfw-floating-button--icon-only' : 'tqfw-floating-button';

		?>
<div class="tqfw-widget-root" style="<?php echo esc_attr( TQFW_Settings::get_button_style_attr() ); ?>"
    data-page-url="<?php echo esc_attr( $page_url ); ?>"
    data-product-id="<?php echo esc_attr( $product['product_id'] ); ?>">
    <?php if ( ! empty( $settings['enable_floating_button'] ) ) : ?>
    <button type="button" class="<?php echo esc_attr( $button_classes ); ?>" aria-expanded="false" aria-controls="tqfw-chat-panel" aria-label="<?php echo esc_attr( $buttonText ); ?>">
        <?php if ( $has_icon ) : ?>
        <?php echo wp_kses_post( $this->render_button_icon( 'floating' ) ); ?>
        <?php else : ?>
        <span class="tqfw-floating-label"><?php echo esc_html( $buttonText ); ?></span>
        <?php endif; ?>
    </button>
    <?php endif; ?>

    <div id="tqfw-chat-panel" class="tqfw-chat-panel" aria-hidden="true">
        <div class="tqfw-chat-panel__header">
            <div>
                <strong><?php echo esc_html( $title ); ?></strong>
                <p><?php echo esc_html__( 'We usually reply quickly.', 'chat-quote-for-woocommerce' ); ?></p>
            </div>
            <button type="button" class="tqfw-chat-close"
                aria-label="<?php echo esc_attr__( 'Close chat', 'chat-quote-for-woocommerce' ); ?>">&times;</button>
        </div>

        <div class="tqfw-chat-panel__messages" role="log" aria-live="polite"></div>

        <form class="tqfw-chat-form" novalidate>
            <label class="screen-reader-text"
                for="tqfw-name"><?php echo esc_html__( 'Your name', 'chat-quote-for-woocommerce' ); ?></label>
            <input type="text" id="tqfw-name" name="name"
                placeholder="<?php echo esc_attr__( 'Your name', 'chat-quote-for-woocommerce' ); ?>"
                autocomplete="name" />

            <label class="screen-reader-text"
                for="tqfw-phone"><?php echo esc_html__( 'Phone number', 'chat-quote-for-woocommerce' ); ?></label>
            <input type="tel" id="tqfw-phone" name="phone"
                placeholder="<?php echo esc_attr__( 'Phone number', 'chat-quote-for-woocommerce' ); ?>"
                autocomplete="tel" />

            <label class="screen-reader-text"
                for="tqfw-message"><?php echo esc_html__( 'Message', 'chat-quote-for-woocommerce' ); ?></label>
            <textarea id="tqfw-message" name="message" rows="4"
                placeholder="<?php echo esc_attr__( 'Type your message...', 'chat-quote-for-woocommerce' ); ?>"></textarea>

            <div class="tqfw-chat-form__actions">
                <button type="submit"
                    class="tqfw-chat-send"><?php echo esc_html__( 'Send', 'chat-quote-for-woocommerce' ); ?></button>
            </div>
        </form>

        <div class="tqfw-chat-panel__options" hidden>
            <button type="button"
                class="tqfw-option tqfw-option--continue"><?php echo esc_html__( 'Continue on Website Chat', 'chat-quote-for-woocommerce' ); ?></button>
            <button type="button"
                class="tqfw-option tqfw-option--whatsapp"><?php echo esc_html__( 'Chat on WhatsApp', 'chat-quote-for-woocommerce' ); ?></button>
        </div>
    </div>
</div>
<?php
	}

	/**
	 * Get current product object.
	 *
	 * @return WC_Product|null
	 */
	private function get_current_product() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		$product_id = get_queried_object_id();
		if ( ! $product_id ) {
			return null;
		}

		$product = wc_get_product( $product_id );
		return $product ? $product : null;
	}

	/**
	 * Get product context for localizing scripts.
	 *
	 * @return array<string,mixed>
	 */
	private function get_product_context() {
		$product = $this->get_current_product();

		if ( ! $product ) {
			return array(
				'product_id'    => 0,
				'product_name'  => '',
				'product_price' => '',
				'product_sku'   => '',
				'product_url'   => '',
				'product_qty'   => 1,
			);
		}

		return array(
			'product_id'    => absint( $product->get_id() ),
			'product_name'  => $product->get_name(),
			'product_price' => TQFW_Analytics::format_price_text( $product->get_price() ),
			'product_sku'   => $product->get_sku(),
			'product_url'   => get_permalink( $product->get_id() ),
			'product_qty'   => 1,
		);
	}

	/**
	 * Get current URL.
	 *
	 * @return string
	 */
	private function get_current_url() {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$current_url = home_url( $request_uri );
		return esc_url_raw( $current_url );
	}

	/**
	 * Get page context.
	 *
	 * @return string
	 */
	private function get_page_context() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			return 'product';
		}

		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return 'cart';
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return 'shop';
		}

		return 'page';
	}

	/**
	 * Build product WhatsApp URL.
	 *
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	private function build_product_whatsapp_url( $product ) {
		$template = TQFW_Settings::get_setting( 'default_message_template', TQFW_Analytics::get_default_template() );
		$message  = str_replace(
			array( '{product_name}', '{product_price}', '{product_sku}', '{product_qty}', '{product_url}' ),
			array(
				$product->get_name(),
				TQFW_Analytics::format_price_text( $product->get_price() ),
				$product->get_sku(),
				'1',
				get_permalink( $product->get_id() ),
			),
			$template
		);

		return ( new TQFW_Analytics() )->build_whatsapp_url( $message );
	}

	/**
	 * Render the configured icon HTML.
	 *
	 * @return string
	 */
	private function render_button_icon( $context = 'default' ) {
		$icon_url = TQFW_Settings::get_button_icon_url( $context );
		if ( '' === $icon_url ) {
			return '';
		}

		return sprintf(
			'<span class="tqfw-button-icon" aria-hidden="true" style="background-image:url(%s)"></span>',
			esc_url( $icon_url )
		);
	}

	/**
	 * Render the button label, hiding it when an icon is configured.
	 *
	 * @param string $label Label text.
	 * @param string $context Button context.
	 * @return string
	 */
	private function render_button_label( $label, $context = 'default' ) {
		if ( '' !== TQFW_Settings::get_button_icon_url( $context ) ) {
			return '<span class="screen-reader-text">' . esc_html( $label ) . '</span>';
		}

		return '<span class="tqfw-floating-label">' . esc_html( $label ) . '</span>';
	}

}
