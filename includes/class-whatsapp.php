<?php
/**
 * Product/shop WhatsApp buttons and floating chat widget.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CQFW_WhatsApp {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_floating_widget' ) );

		$position = CQFW_Settings::get_setting( 'button_position', 'after_add_to_cart' );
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

		$settings = CQFW_Settings::get_settings();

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
			'cqfw-chat-widget',
			CQFW_URL . 'assets/css/chat-widget.css',
			array(),
			CQFW_VERSION
		);

		wp_enqueue_script(
			'cqfw-chat-widget',
			CQFW_URL . 'assets/js/chat-widget.js',
			array(),
			CQFW_VERSION,
			true
		);

		wp_localize_script(
			'cqfw-chat-widget',
			'cqfwChat',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'nonce'             => wp_create_nonce( 'cqfw_nonce' ),
				'settings'          => CQFW_Settings::get_settings(),
				'ajaxActionTrack'   => 'cqfw_log_click',
				'ajaxActionChat'    => 'cqfw_send_chat_message',
				'ajaxActionHistory' => 'cqfw_get_chat_history',
				'ajaxActionPoll'    => 'cqfw_poll_messages',
				'context'           => $this->get_page_context(),
				'product'           => $this->get_product_context(),
				'agentName'         => CQFW_Settings::get_setting( 'agent_name', '' ),
				'welcomeMessage'    => CQFW_Settings::get_setting( 'welcome_message', __( 'Hi there! 👋 How can we help you today?', 'chat-quote-for-woocommerce' ) ),
			)
		);
	}

	/**
	 * Render the product button.
	 *
	 * @return void
	 */
	public function render_product_button() {
		$settings = CQFW_Settings::get_settings();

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
			'<p class="cqfw-product-cta"><a class="cqfw-inline-btn" style="display: flex;justify-content: center; align-items: center; %4$s" href="%1$s" data-cqfw-track="1" data-page-type="product" data-product-id="%2$d" data-whatsapp-url="%1$s">%5$s%6$s</a></p>',
			esc_url( $url ),
			absint( $product->get_id() ),
			esc_html__( 'Chat on WhatsApp', 'chat-quote-for-woocommerce' ),
			esc_attr( CQFW_Settings::get_button_inline_style() ),
			wp_kses( $this->render_button_icon(), $allowed_icon ),
			wp_kses_post( $this->render_button_label( __( 'Chat on WhatsApp', 'chat-quote-for-woocommerce' ) ) )
		);
	}

	/**
	 * Render the shop/archive button.
	 *
	 * @return void
	 */
	public function render_shop_button() {
		$settings = CQFW_Settings::get_settings();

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

		echo '<div class="cqfw-shop-cta">';
		printf(
			'<a class="cqfw-inline-btn" style="display: flex; align-items: center; justify-content: center; %4$s" href="%1$s" data-cqfw-track="1" data-page-type="shop" data-product-id="%2$d" data-whatsapp-url="%1$s">%5$s%6$s</a>',
			esc_url( $url ),
			absint( $product->get_id() ),
			esc_html__( 'Request Quote', 'chat-quote-for-woocommerce' ),
			esc_attr( CQFW_Settings::get_button_inline_style() ),
			wp_kses( $this->render_button_icon( 'shop' ), $allowed_icon ),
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
		$settings = CQFW_Settings::get_settings();

		if ( empty( $settings['enable_chat_widget'] ) || empty( $settings['enable_floating_button'] ) ) {
			return;
		}

		$title      = ! empty( $settings['chat_popup_title'] ) ? $settings['chat_popup_title'] : __( 'Chat with us', 'chat-quote-for-woocommerce' );
		$buttonText = ! empty( $settings['floating_button_text'] ) ? $settings['floating_button_text'] : __( 'Chat with us', 'chat-quote-for-woocommerce' );
		$product    = $this->get_product_context();
		$page_url   = $this->get_current_url();
		$has_icon   = '' !== CQFW_Settings::get_button_icon_url( 'floating' );
		$button_classes = $has_icon ? 'cqfw-floating-button cqfw-floating-button--icon-only' : 'cqfw-floating-button';

		?>
<div id="cqfw-widget-root" class="cqfw-widget-root" style="<?php echo esc_attr( CQFW_Settings::get_button_style_attr() ); ?>"
    data-page-url="<?php echo esc_attr( $page_url ); ?>"
    data-product-id="<?php echo esc_attr( $product['product_id'] ); ?>">
    <?php if ( ! empty( $settings['enable_floating_button'] ) ) : ?>
    <button type="button" class="cqfw-floating-button cqfw-is-whatsapp" aria-expanded="false" aria-controls="cqfw-chat-panel" aria-label="<?php echo esc_attr( $buttonText ); ?>">
        <svg class="cqfw-wa-svg-icon" width="38" height="38" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.888-.788-1.489-1.761-1.663-2.06-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.82 9.82 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.81 11.81 0 0 0 12.05 0C5.495 0 .16 5.333.158 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.88 11.88 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.332 11.893-11.893a11.82 11.82 0 0 0-3.48-8.413Z"/>
        </svg>
    </button>
    <?php endif; ?>

    <div id="cqfw-chat-panel" class="cqfw-chat-panel" aria-hidden="true">
        <div class="cqfw-chat-panel__header">
            <div class="cqfw-header-brand">
                <div class="cqfw-header-avatar">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                    <span class="cqfw-online-dot"></span>
                </div>
                <div class="cqfw-header-text">
                    <strong><?php echo esc_html( $title ); ?> <span class="cqfw-pro-badge">PRO</span></strong>
                    <p><?php echo esc_html__( 'online', 'chat-quote-for-woocommerce' ); ?></p>
                </div>
            </div>
            <button type="button" class="cqfw-chat-close"
                aria-label="<?php echo esc_attr__( 'Close chat', 'chat-quote-for-woocommerce' ); ?>">&times;</button>
        </div>

        <div class="cqfw-chat-panel__messages" role="log" aria-live="polite"></div>

        <!-- Typing indicator -->
        <div class="cqfw-typing-indicator" aria-hidden="true">
            <span class="cqfw-typing-dot"></span>
            <span class="cqfw-typing-dot"></span>
            <span class="cqfw-typing-dot"></span>
        </div>

        <div class="cqfw-chat-form-container">
            <form class="cqfw-chat-form" novalidate>
                <div class="cqfw-form-inputs">
                    <label class="screen-reader-text"
                        for="cqfw-name"><?php echo esc_html__( 'Your name', 'chat-quote-for-woocommerce' ); ?></label>
                    <input type="text" id="cqfw-name" name="name"
                        placeholder="<?php echo esc_attr__( 'Your name', 'chat-quote-for-woocommerce' ); ?>"
                        autocomplete="name" />

                    <label class="screen-reader-text"
                        for="cqfw-phone"><?php echo esc_html__( 'Phone number', 'chat-quote-for-woocommerce' ); ?></label>
                    <input type="tel" id="cqfw-phone" name="phone"
                        placeholder="<?php echo esc_attr__( 'Phone number', 'chat-quote-for-woocommerce' ); ?>"
                        autocomplete="tel" />
                </div>
                
                <div class="cqfw-message-input-wrapper">
                    <label class="screen-reader-text"
                        for="cqfw-message"><?php echo esc_html__( 'Message', 'chat-quote-for-woocommerce' ); ?></label>
                    <textarea id="cqfw-message" name="message" rows="1"
                        placeholder="<?php echo esc_attr__( 'Type a message', 'chat-quote-for-woocommerce' ); ?>"></textarea>
                    
                    <button type="submit" class="cqfw-chat-send" title="<?php echo esc_attr__( 'Send', 'chat-quote-for-woocommerce' ); ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                        </svg>
                    </button>
                </div>
            </form>

            <div class="cqfw-chat-panel__options" hidden>
                <button type="button"
                    class="cqfw-option cqfw-option--continue"><?php echo esc_html__( 'Continue on Website Chat', 'chat-quote-for-woocommerce' ); ?></button>
                <button type="button"
                    class="cqfw-option cqfw-option--whatsapp">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.888-.788-1.489-1.761-1.663-2.06-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.82 9.82 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.81 11.81 0 0 0 12.05 0C5.495 0 .16 5.333.158 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.88 11.88 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.332 11.893-11.893a11.82 11.82 0 0 0-3.48-8.413Z"/></svg>
                    <?php echo esc_html__( 'Chat on WhatsApp', 'chat-quote-for-woocommerce' ); ?>
                </button>
            </div>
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
				'product_image' => '',
			);
		}

		$image_id  = $product->get_image_id();
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

		return array(
			'product_id'    => absint( $product->get_id() ),
			'product_name'  => $product->get_name(),
			'product_price' => CQFW_Analytics::format_price_text( $product->get_price() ),
			'product_sku'   => $product->get_sku(),
			'product_url'   => get_permalink( $product->get_id() ),
			'product_qty'   => 1,
			'product_image' => $image_url ? esc_url( $image_url ) : '',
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
		$template = CQFW_Settings::get_setting( 'default_message_template', CQFW_Analytics::get_default_template() );
		$message  = str_replace(
			array( '{product_name}', '{product_price}', '{product_sku}', '{product_qty}', '{product_url}' ),
			array(
				$product->get_name(),
				CQFW_Analytics::format_price_text( $product->get_price() ),
				$product->get_sku(),
				'1',
				get_permalink( $product->get_id() ),
			),
			$template
		);

		return ( new CQFW_Analytics() )->build_whatsapp_url( $message );
	}

	/**
	 * Render the configured icon HTML.
	 *
	 * @return string
	 */
	private function render_button_icon( $context = 'default' ) {
		$icon_url = CQFW_Settings::get_button_icon_url( $context );
		if ( '' === $icon_url ) {
			return '<svg class="cqfw-button-svg-icon" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.888-.788-1.489-1.761-1.663-2.06-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.82 9.82 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.81 11.81 0 0 0 12.05 0C5.495 0 .16 5.333.158 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.88 11.88 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.332 11.893-11.893a11.82 11.82 0 0 0-3.48-8.413Z"/></svg>';
		}

		return sprintf(
			'<span class="cqfw-button-icon" aria-hidden="true" style="background-image:url(%s)"></span>',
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
		if ( '' !== CQFW_Settings::get_button_icon_url( $context ) ) {
			return '<span class="screen-reader-text">' . esc_html( $label ) . '</span>';
		}

		return '<span class="cqfw-floating-label">' . esc_html( $label ) . '</span>';
	}

}
