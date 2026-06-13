<?php
/**
 * Settings and admin pages.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CQFW_Settings {

	const OPTION_NAME = 'cqfw_settings';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'register_menu_pages' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_admin_assets' ) );
	}

	/**
	 * Load admin assets on the settings screen.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return void
	 */
	public function maybe_enqueue_admin_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'cqfw-settings' ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			'cqfw-admin-settings-style',
			CQFW_URL . 'assets/css/admin-settings.css',
			array(),
			CQFW_VERSION
		);
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_script(
			'cqfw-admin-settings',
			CQFW_URL . 'assets/js/admin-settings.js',
			array( 'wp-color-picker' ),
			CQFW_VERSION,
			true
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_default_settings() {
		return array(
			'whatsapp_number'            => '',
			'whatsapp_fallback_number'   => '',
			'enable_product_button'      => 1,
			'enable_shop_button'         => 1,
			'enable_cart_button'         => 1,
			'enable_floating_button'     => 1,
			'enable_chat_widget'         => 1,
			'floating_button_text'       => __( 'Chat with us', 'chat-quote-for-woocommerce' ),
			'chat_popup_title'           => __( 'Chat with us', 'chat-quote-for-woocommerce' ),
			'require_phone_number'       => 0,
			'auto_redirect_whatsapp'     => 0,
			'button_position'            => 'after_add_to_cart',
			'button_background_color'    => '#0f766e',
			'button_text_color'          => '#ffffff',
			'button_border_color'        => '#0f766e',
			'button_hover_color'         => '#134e4a',
			'button_border_radius'       => '999px',
			'button_icon_url'            => '',
			'floating_button_icon_url'   => '',
			'shop_button_icon_url'       => '',
			'button_icon_size'           => '18px',
			'default_message_template'   => "Hello,\n\nI am interested in:\n\nProduct: {product_name}\nPrice: {product_price}\nQuantity: {product_qty}\n\nPlease provide a quote.",
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_settings() {
		return wp_parse_args( get_option( self::OPTION_NAME, array() ), self::get_default_settings() );
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get_setting( $key, $default = '' ) {
		$settings = self::get_settings();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	/**
	 * Build inline CSS variables for button styling.
	 *
	 * @return string
	 */
	public static function get_button_style_attr() {
		$settings = self::get_settings();

		$style = array(
			'--cqfw-button-bg:' . ( ! empty( $settings['button_background_color'] ) ? $settings['button_background_color'] : '#0f766e' ),
			'--cqfw-button-text:' . ( ! empty( $settings['button_text_color'] ) ? $settings['button_text_color'] : '#ffffff' ),
			'--cqfw-button-border:' . ( ! empty( $settings['button_border_color'] ) ? $settings['button_border_color'] : '#0f766e' ),
			'--cqfw-button-hover-bg:' . ( ! empty( $settings['button_hover_color'] ) ? $settings['button_hover_color'] : '#134e4a' ),
			'--cqfw-button-hover-text:' . ( ! empty( $settings['button_text_color'] ) ? $settings['button_text_color'] : '#ffffff' ),
			'--cqfw-button-radius:' . ( ! empty( $settings['button_border_radius'] ) ? $settings['button_border_radius'] : '999px' ),
			'--cqfw-button-icon-size:' . ( ! empty( $settings['button_icon_size'] ) ? $settings['button_icon_size'] : '18px' ),
			'--cqfw-button-icon-url:' . ( ! empty( $settings['button_icon_url'] ) ? 'url(' . $settings['button_icon_url'] . ')' : 'none' ),
		);

		return implode( ';', array_map( 'esc_attr', $style ) );
	}

	/**
	 * Build inline CSS for WooCommerce buttons.
	 *
	 * @return string
	 */
	public static function get_button_inline_style() {
		$settings = self::get_settings();

		$background = ! empty( $settings['button_background_color'] ) ? $settings['button_background_color'] : '#0f766e';
		$text       = ! empty( $settings['button_text_color'] ) ? $settings['button_text_color'] : '#ffffff';
		$border     = ! empty( $settings['button_border_color'] ) ? $settings['button_border_color'] : $background;
		$radius     = ! empty( $settings['button_border_radius'] ) ? $settings['button_border_radius'] : '999px';

		return sprintf(
			'background-color:%1$s !important;color:%2$s !important;border:1px solid %3$s !important;border-radius:%4$s !important;',
			esc_attr( $background ),
			esc_attr( $text ),
			esc_attr( $border ),
			esc_attr( $radius )
		);
	}

	/**
	 * Get the button icon URL.
	 *
	 * @param string $context Button context.
	 * @return string
	 */
	public static function get_button_icon_url( $context = 'default' ) {
		$settings = self::get_settings();

		if ( 'floating' === $context && ! empty( $settings['floating_button_icon_url'] ) ) {
			return esc_url( $settings['floating_button_icon_url'] );
		}

		if ( 'shop' === $context && ! empty( $settings['shop_button_icon_url'] ) ) {
			return esc_url( $settings['shop_button_icon_url'] );
		}

		return ! empty( $settings['button_icon_url'] ) ? esc_url( $settings['button_icon_url'] ) : '';
	}

	/**
	 * Register settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'cqfw_settings_group',
			self::OPTION_NAME,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_default_settings(),
			)
		);

		add_settings_section(
			'cqfw_general_section',
			__( 'General Settings', 'chat-quote-for-woocommerce' ),
			array( $this, 'render_general_section' ),
			'cqfw-settings'
		);

		add_settings_section(
			'cqfw_widget_section',
			__( 'Chat Widget', 'chat-quote-for-woocommerce' ),
			array( $this, 'render_widget_section' ),
			'cqfw-settings'
		);

		add_settings_section(
			'cqfw_buttons_section',
			__( 'WhatsApp Buttons', 'chat-quote-for-woocommerce' ),
			array( $this, 'render_buttons_section' ),
			'cqfw-settings'
		);

		add_settings_section(
			'cqfw_about_section',
			__( 'About', 'chat-quote-for-woocommerce' ),
			array( $this, 'render_about_section' ),
			'cqfw-settings'
		);

		$this->register_field( 'whatsapp_number', 'cqfw_general_section', __( 'WhatsApp Number', 'chat-quote-for-woocommerce' ), array( $this, 'render_text_field' ) );
		$this->register_field( 'whatsapp_fallback_number', 'cqfw_general_section', __( 'WhatsApp Fallback Number', 'chat-quote-for-woocommerce' ), array( $this, 'render_text_field' ) );
		$this->register_field( 'button_position', 'cqfw_general_section', __( 'Button Position', 'chat-quote-for-woocommerce' ), array( $this, 'render_button_position_field' ) );
		$this->register_field( 'default_message_template', 'cqfw_general_section', __( 'Default Message Template', 'chat-quote-for-woocommerce' ), array( $this, 'render_template_field' ) );

		$this->register_field( 'enable_chat_widget', 'cqfw_widget_section', __( 'Enable Chat Widget', 'chat-quote-for-woocommerce' ), array( $this, 'render_checkbox_field' ) );
		$this->register_field( 'chat_popup_title', 'cqfw_widget_section', __( 'Chat Popup Title', 'chat-quote-for-woocommerce' ), array( $this, 'render_text_field' ) );
		$this->register_field( 'require_phone_number', 'cqfw_widget_section', __( 'Require Phone Number', 'chat-quote-for-woocommerce' ), array( $this, 'render_checkbox_field' ) );
		$this->register_field( 'auto_redirect_whatsapp', 'cqfw_widget_section', __( 'Auto Redirect to WhatsApp', 'chat-quote-for-woocommerce' ), array( $this, 'render_checkbox_field' ) );

		$this->register_field( 'enable_product_button', 'cqfw_buttons_section', __( 'Enable Product Button', 'chat-quote-for-woocommerce' ), array( $this, 'render_checkbox_field' ) );
		$this->register_field( 'enable_shop_button', 'cqfw_buttons_section', __( 'Enable Shop Button', 'chat-quote-for-woocommerce' ), array( $this, 'render_checkbox_field' ) );
		$this->register_field( 'enable_cart_button', 'cqfw_buttons_section', __( 'Enable Cart Button', 'chat-quote-for-woocommerce' ), array( $this, 'render_checkbox_field' ) );
		$this->register_field( 'enable_floating_button', 'cqfw_buttons_section', __( 'Enable Floating Button', 'chat-quote-for-woocommerce' ), array( $this, 'render_checkbox_field' ) );
		$this->register_field( 'floating_button_text', 'cqfw_buttons_section', __( 'Floating Button Text', 'chat-quote-for-woocommerce' ), array( $this, 'render_text_field' ) );
		$this->register_field( 'button_background_color', 'cqfw_buttons_section', __( 'Button Background Color', 'chat-quote-for-woocommerce' ), array( $this, 'render_color_field' ) );
		$this->register_field( 'button_text_color', 'cqfw_buttons_section', __( 'Button Text Color', 'chat-quote-for-woocommerce' ), array( $this, 'render_color_field' ) );
		$this->register_field( 'button_border_color', 'cqfw_buttons_section', __( 'Button Border Color', 'chat-quote-for-woocommerce' ), array( $this, 'render_color_field' ) );
		$this->register_field( 'button_hover_color', 'cqfw_buttons_section', __( 'Button Hover Color', 'chat-quote-for-woocommerce' ), array( $this, 'render_color_field' ) );
		$this->register_field( 'button_border_radius', 'cqfw_buttons_section', __( 'Button Border Radius', 'chat-quote-for-woocommerce' ), array( $this, 'render_text_field' ) );
		$this->register_field( 'button_icon_url', 'cqfw_buttons_section', __( 'Product and Cart Button Icon', 'chat-quote-for-woocommerce' ), array( $this, 'render_image_field' ) );
		$this->register_field( 'shop_button_icon_url', 'cqfw_buttons_section', __( 'Shop Button Icon', 'chat-quote-for-woocommerce' ), array( $this, 'render_image_field' ) );
		$this->register_field( 'floating_button_icon_url', 'cqfw_buttons_section', __( 'Floating Button Icon', 'chat-quote-for-woocommerce' ), array( $this, 'render_image_field' ) );
		$this->register_field( 'button_icon_size', 'cqfw_buttons_section', __( 'Button Icon Size', 'chat-quote-for-woocommerce' ), array( $this, 'render_text_field' ) );
	}

	/**
	 * Register a field.
	 *
	 * @param string   $key       Setting key.
	 * @param string   $section   Section id.
	 * @param string   $label     Field label.
	 * @param callable $callback  Render callback.
	 * @return void
	 */
	private function register_field( $key, $section, $label, $callback ) {
		add_settings_field(
			$key,
			$label,
			$callback,
			'cqfw-settings',
			$section,
			array(
				'label_for' => $key,
				'key'       => $key,
			)
		);
	}

	/**
	 * Register admin menu pages.
	 *
	 * @return void
	 */
	public function register_menu_pages() {
		add_menu_page(
			__( 'Chat Quote', 'chat-quote-for-woocommerce' ),
			__( 'Chat Quote', 'chat-quote-for-woocommerce' ),
			'manage_woocommerce',
			'cqfw-settings',
			array( $this, 'render_settings_page' ),
			'dashicons-format-chat',
			56
		);

		add_submenu_page(
			'woocommerce',
			__( 'Chat Quote', 'chat-quote-for-woocommerce' ),
			__( 'Chat Quote', 'chat-quote-for-woocommerce' ),
			'manage_woocommerce',
			'cqfw-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		global $wp_settings_sections, $wp_settings_fields;

		$page = 'cqfw-settings';
		$sections = isset( $wp_settings_sections[ $page ] ) ? $wp_settings_sections[ $page ] : array();
		$fields   = isset( $wp_settings_fields[ $page ] ) ? $wp_settings_fields[ $page ] : array();

		?>
		<div class="cqfw-settings-wrap">
			<div class="cqfw-settings-header">
				<h1 class="cqfw-settings-title">
					<svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
						<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.888-.788-1.489-1.761-1.663-2.06-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.82 9.82 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.81 11.81 0 0 0 12.05 0C5.495 0 .16 5.333.158 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.88 11.88 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.332 11.893-11.893a11.82 11.82 0 0 0-3.48-8.413Z"/>
					</svg>
					<?php esc_html_e( 'Chat Quote Settings', 'chat-quote-for-woocommerce' ); ?>
					<span class="cqfw-settings-badge">PRO</span>
				</h1>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'cqfw_settings_group' ); ?>

				<div class="cqfw-settings-layout">
					<!-- Sidebar Tabs -->
					<div class="cqfw-settings-nav">
						<?php
						$first = true;
						foreach ( $sections as $section ) {
							$active_class = $first ? ' nav-tab-active' : '';
							$icon = 'dashicons-admin-generic';
							if ( $section['id'] === 'cqfw_widget_section' ) { $icon = 'dashicons-format-chat'; }
							if ( $section['id'] === 'cqfw_buttons_section' ) { $icon = 'dashicons-art'; }
							if ( $section['id'] === 'cqfw_about_section' ) { $icon = 'dashicons-info'; }
							?>
							<button type="button" class="cqfw-nav-tab<?php echo esc_attr( $active_class ); ?>" data-target="tab-<?php echo esc_attr( $section['id'] ); ?>">
								<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
								<?php echo esc_html( $section['title'] ); ?>
							</button>
							<?php
							$first = false;
						}
						?>
					</div>

					<!-- Content Panes -->
					<div class="cqfw-settings-content">
						<?php
						$first = true;
						foreach ( $sections as $section ) {
							$active_class = $first ? ' is-active' : '';
							?>
							<div id="tab-<?php echo esc_attr( $section['id'] ); ?>" class="cqfw-tab-pane<?php echo esc_attr( $active_class ); ?>">
								<div class="cqfw-settings-card">
									<h3><?php echo esc_html( $section['title'] ); ?></h3>
									<?php
									if ( $section['callback'] ) {
										call_user_func( $section['callback'], $section );
									}

									if ( isset( $fields[ $section['id'] ] ) ) {
										echo '<table class="form-table" role="presentation"><tbody>';
										do_settings_fields( $page, $section['id'] );
										echo '</tbody></table>';
									}
									?>
								</div>
							</div>
							<?php
							$first = false;
						}
						?>
					</div>
				</div>

				<div class="cqfw-settings-footer">
					<p style="margin:0; color:var(--cqfw-text-muted);">Save your changes before switching tabs if you want to keep them.</p>
					<?php submit_button( __( 'Save Settings', 'chat-quote-for-woocommerce' ), 'primary cqfw-btn-save', 'submit', false ); ?>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array<string,mixed> $input Raw input.
	 * @return array<string,mixed>
	 */
	public function sanitize_settings( $input ) {
		$defaults = self::get_default_settings();
		$sanitized = $defaults;
		$input     = is_array( $input ) ? wp_unslash( $input ) : array();

		$sanitized['whatsapp_number']          = isset( $input['whatsapp_number'] ) ? sanitize_text_field( $input['whatsapp_number'] ) : '';
		$sanitized['whatsapp_fallback_number'] = isset( $input['whatsapp_fallback_number'] ) ? sanitize_text_field( $input['whatsapp_fallback_number'] ) : '';
		$sanitized['floating_button_text']     = isset( $input['floating_button_text'] ) ? sanitize_text_field( $input['floating_button_text'] ) : $defaults['floating_button_text'];
		$sanitized['chat_popup_title']         = isset( $input['chat_popup_title'] ) ? sanitize_text_field( $input['chat_popup_title'] ) : $defaults['chat_popup_title'];
		$sanitized['default_message_template'] = isset( $input['default_message_template'] ) ? sanitize_textarea_field( $input['default_message_template'] ) : $defaults['default_message_template'];
		$sanitized['button_background_color']   = isset( $input['button_background_color'] ) ? sanitize_hex_color( $input['button_background_color'] ) : $defaults['button_background_color'];
		$sanitized['button_text_color']         = isset( $input['button_text_color'] ) ? sanitize_hex_color( $input['button_text_color'] ) : $defaults['button_text_color'];
		$sanitized['button_border_color']       = isset( $input['button_border_color'] ) ? sanitize_hex_color( $input['button_border_color'] ) : $defaults['button_border_color'];
		$sanitized['button_hover_color']        = isset( $input['button_hover_color'] ) ? sanitize_hex_color( $input['button_hover_color'] ) : $defaults['button_hover_color'];
		$sanitized['button_border_radius']      = isset( $input['button_border_radius'] ) ? sanitize_text_field( $input['button_border_radius'] ) : $defaults['button_border_radius'];
		$sanitized['button_icon_url']           = isset( $input['button_icon_url'] ) ? esc_url_raw( $input['button_icon_url'] ) : '';
		$sanitized['floating_button_icon_url']  = isset( $input['floating_button_icon_url'] ) ? esc_url_raw( $input['floating_button_icon_url'] ) : '';
		$sanitized['shop_button_icon_url']      = isset( $input['shop_button_icon_url'] ) ? esc_url_raw( $input['shop_button_icon_url'] ) : '';
		$sanitized['button_icon_size']          = isset( $input['button_icon_size'] ) ? sanitize_text_field( $input['button_icon_size'] ) : $defaults['button_icon_size'];
		$sanitized['enable_product_button']  = ! empty( $input['enable_product_button'] ) ? 1 : 0;
		$sanitized['enable_shop_button']     = ! empty( $input['enable_shop_button'] ) ? 1 : 0;
		$sanitized['enable_cart_button']     = ! empty( $input['enable_cart_button'] ) ? 1 : 0;
		$sanitized['enable_floating_button'] = ! empty( $input['enable_floating_button'] ) ? 1 : 0;
		$sanitized['enable_chat_widget']     = ! empty( $input['enable_chat_widget'] ) ? 1 : 0;
		$sanitized['require_phone_number']   = ! empty( $input['require_phone_number'] ) ? 1 : 0;
		$sanitized['auto_redirect_whatsapp']  = ! empty( $input['auto_redirect_whatsapp'] ) ? 1 : 0;

		$allowed_positions = array( 'before_add_to_cart', 'after_add_to_cart', 'product_meta' );
		$position          = isset( $input['button_position'] ) ? sanitize_text_field( $input['button_position'] ) : $defaults['button_position'];
		$sanitized['button_position'] = in_array( $position, $allowed_positions, true ) ? $position : $defaults['button_position'];

		return $sanitized;
	}

	/**
	 * General section helper.
	 *
	 * @return void
	 */
	public function render_general_section() {
		echo '<p>' . esc_html__( 'Configure your store-level WhatsApp number and global message template.', 'chat-quote-for-woocommerce' ) . '</p>';
	}

	/**
	 * Widget section helper.
	 *
	 * @return void
	 */
	public function render_widget_section() {
		echo '<p>' . esc_html__( 'The floating button opens an on-site chat widget before any WhatsApp redirect happens.', 'chat-quote-for-woocommerce' ) . '</p>';
	}

	/**
	 * Render buttons section.
	 *
	 * @return void
	 */
	public function render_buttons_section() {
		echo '<p>' . esc_html__( 'Configure the appearance and visibility of the WhatsApp quote/chat buttons.', 'chat-quote-for-woocommerce' ) . '</p>';
	}

	/**
	 * Render about section.
	 *
	 * @return void
	 */
	public function render_about_section() {
		?>
		<div class="cqfw-about-content" style="max-width: 800px; padding: 10px 0;">
			<p style="font-size: 15px; margin-bottom: 20px;">
				<?php esc_html_e( 'Thank you for using Chat Quote for WooCommerce! This plugin helps you connect with your customers seamlessly through WhatsApp.', 'chat-quote-for-woocommerce' ); ?>
			</p>

			<h4 style="font-size: 16px; margin-bottom: 10px; color: var(--cq-text);"><?php esc_html_e( 'How to use it:', 'chat-quote-for-woocommerce' ); ?></h4>
			<ul style="list-style-type: disc; margin-left: 20px; margin-bottom: 25px; line-height: 1.6;">
				<li><strong><?php esc_html_e( 'General Settings:', 'chat-quote-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Enter your WhatsApp Number to receive messages.', 'chat-quote-for-woocommerce' ); ?></li>
				<li><strong><?php esc_html_e( 'Chat Widget:', 'chat-quote-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Enable the floating widget so customers can chat with you from any page.', 'chat-quote-for-woocommerce' ); ?></li>
				<li><strong><?php esc_html_e( 'WhatsApp Buttons:', 'chat-quote-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Enable and customize WhatsApp buttons on your Product pages, Shop pages, or Cart.', 'chat-quote-for-woocommerce' ); ?></li>
				<li><strong><?php esc_html_e( 'Admin Inbox:', 'chat-quote-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Check the "Chat Messages" tab on the left menu to view the full history of customer chats and product inquiries.', 'chat-quote-for-woocommerce' ); ?></li>
			</ul>
			
			<h4 style="font-size: 16px; margin-bottom: 10px; color: var(--cq-text);"><?php esc_html_e( 'Support the Developer', 'chat-quote-for-woocommerce' ); ?></h4>
			<p style="margin-bottom: 20px;">
				<?php esc_html_e( 'If you find this plugin helpful, please consider checking out my portfolio or making a small donation to support future development!', 'chat-quote-for-woocommerce' ); ?>
			</p>
			
			<div style="display: flex; gap: 15px; align-items: center;">
				<a href="https://www.upwork.com/freelancers/~0183489752488a4017" target="_blank" rel="noopener noreferrer" class="button button-primary" style="display: flex; align-items: center; gap: 5px;">
					<span class="dashicons dashicons-portfolio" style="margin-top: 2px;"></span>
					<?php esc_html_e( 'Visit My Portfolio', 'chat-quote-for-woocommerce' ); ?>
				</a>
				<!-- <a href="https://profiles.wordpress.org/prokashsarker2026/" target="_blank" rel="noopener noreferrer" class="button button-secondary" style="display: flex; align-items: center; gap: 5px;">
					<span class="dashicons dashicons-heart" style="color: #d63638; margin-top: 2px;"></span>
					<?php esc_html_e( 'Donate', 'chat-quote-for-woocommerce' ); ?>
				</a> -->
			</div>
		</div>
		<?php
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param array<string,mixed> $args Field args.
	 * @return void
	 */
	public function render_checkbox_field( $args ) {
		$key     = $args['key'];
		$setting = self::get_setting( $key, 0 );
		$checked = checked( 1, (int) $setting, false );
		printf(
			'<div class="cqfw-toggle-switch">
				<input type="checkbox" id="%1$s" name="%2$s[%1$s]" value="1" %3$s />
				<label class="cqfw-toggle-slider" for="%1$s"></label>
			</div>',
			esc_attr( $key ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $checked )
		);
	}

	/**
	 * Render a text field.
	 *
	 * @param array<string,mixed> $args Field args.
	 * @return void
	 */
	public function render_text_field( $args ) {
		$key     = $args['key'];
		$setting = self::get_setting( $key, '' );
		printf(
			'<input type="text" class="regular-text" id="%1$s" name="%2$s[%1$s]" value="%3$s" />',
			esc_attr( $key ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $setting )
		);
	}

	/**
	 * Render a color field.
	 *
	 * @param array<string,mixed> $args Field args.
	 * @return void
	 */
	public function render_color_field( $args ) {
		$key     = $args['key'];
		$setting = self::get_setting( $key, '' );
		printf(
			'<input type="text" class="cqfw-color-field" id="%1$s" name="%2$s[%1$s]" value="%3$s" />',
			esc_attr( $key ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $setting )
		);
	}

	/**
	 * Render an image upload field.
	 *
	 * @param array<string,mixed> $args Field args.
	 * @return void
	 */
	public function render_image_field( $args ) {
		$key     = $args['key'];
		$setting = self::get_setting( $key, '' );
		?>
		<div class="cqfw-image-field">
			<input type="text" class="regular-text cqfw-image-url" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $setting ); ?>" />
			<button type="button" class="button cqfw-upload-image"><?php echo esc_html__( 'Upload Image', 'chat-quote-for-woocommerce' ); ?></button>
			<button type="button" class="button cqfw-remove-image"><?php echo esc_html__( 'Remove', 'chat-quote-for-woocommerce' ); ?></button>
			<div class="cqfw-image-preview" <?php echo '' === $setting ? 'style="display:none;"' : ''; ?>>
				<img src="<?php echo esc_url( $setting ); ?>" alt="" />
			</div>
		</div>
		<?php
	}

	/**
	 * Render template field.
	 *
	 * @param array<string,mixed> $args Field args.
	 * @return void
	 */
	public function render_template_field( $args ) {
		$key     = $args['key'];
		$setting = self::get_setting( $key, '' );
		printf(
			'<textarea class="large-text code" rows="8" id="%1$s" name="%2$s[%1$s]">%3$s</textarea><p class="description">%4$s</p>',
			esc_attr( $key ),
			esc_attr( self::OPTION_NAME ),
			esc_textarea( $setting ),
			esc_html__( 'Available variables: {product_name}, {product_price}, {product_sku}, {product_qty}, {product_url}', 'chat-quote-for-woocommerce' )
		);
	}

	/**
	 * Render position selector.
	 *
	 * @param array<string,mixed> $args Field args.
	 * @return void
	 */
	public function render_button_position_field( $args ) {
		$key     = $args['key'];
		$setting = self::get_setting( $key, 'after_add_to_cart' );
		$options = array(
			'before_add_to_cart' => __( 'Before Add to Cart', 'chat-quote-for-woocommerce' ),
			'after_add_to_cart'  => __( 'After Add to Cart', 'chat-quote-for-woocommerce' ),
			'product_meta'       => __( 'Product Meta Area', 'chat-quote-for-woocommerce' ),
		);

		echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( self::OPTION_NAME ) . '[' . esc_attr( $key ) . ']">';
		foreach ( $options as $value => $label ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $setting, $value, false ), esc_html( $label ) );
		}
		echo '</select>';
	}
}
