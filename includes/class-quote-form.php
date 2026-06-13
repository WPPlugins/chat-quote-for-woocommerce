<?php
/**
 * Quote Request Form.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CQFW_Quote_Form {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_shortcode( 'cqfw_quote_form', array( $this, 'render_shortcode' ) );
		
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		
		add_action( 'wp_ajax_cqfw_submit_quote', array( $this, 'handle_submit_quote' ) );
		add_action( 'wp_ajax_nopriv_cqfw_submit_quote', array( $this, 'handle_submit_quote' ) );
	}

	/**
	 * Enqueue assets for the quote form.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		global $post;
		
		// Only enqueue if the shortcode is on the page.
		if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'cqfw_quote_form' ) ) {
			wp_enqueue_style(
				'cqfw-quote-form',
				CQFW_URL . 'assets/css/quote-form.css',
				array(),
				CQFW_VERSION
			);

			wp_enqueue_script(
				'cqfw-quote-form',
				CQFW_URL . 'assets/js/quote-form.js',
				array( 'jquery' ),
				CQFW_VERSION,
				true
			);

			wp_localize_script(
				'cqfw-quote-form',
				'cqfwQuoteData',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'cqfw_quote_nonce' ),
				)
			);
		}
	}

	/**
	 * Render the shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_shortcode( $atts ) {
		ob_start();
		?>
		<div class="cqfw-quote-form-wrapper" id="cqfw-quote-form-container">
			<form id="cqfw-quote-form" class="cqfw-quote-form" novalidate>
				
				<!-- Progress Bar -->
				<div class="cqfw-form-progress">
					<div class="cqfw-progress-step is-active" data-step="1">1</div>
					<div class="cqfw-progress-line"></div>
					<div class="cqfw-progress-step" data-step="2">2</div>
					<div class="cqfw-progress-line"></div>
					<div class="cqfw-progress-step" data-step="3">3</div>
				</div>

				<!-- Step 1: Contact Details -->
				<div class="cqfw-form-step is-active" data-step="1">
					<h3 class="cqfw-step-title"><?php esc_html_e( 'Contact Information', 'chat-quote-for-woocommerce' ); ?></h3>
					<p class="cqfw-step-desc"><?php esc_html_e( 'How can we reach you with your quote?', 'chat-quote-for-woocommerce' ); ?></p>
					
					<div class="cqfw-form-group">
						<label for="cqfw_q_name"><?php esc_html_e( 'Full Name *', 'chat-quote-for-woocommerce' ); ?></label>
						<input type="text" id="cqfw_q_name" name="customer_name" required />
						<span class="cqfw-error-msg"></span>
					</div>
					
					<div class="cqfw-form-group">
						<label for="cqfw_q_email"><?php esc_html_e( 'Email Address *', 'chat-quote-for-woocommerce' ); ?></label>
						<input type="email" id="cqfw_q_email" name="email" required />
						<span class="cqfw-error-msg"></span>
					</div>
					
					<div class="cqfw-form-group">
						<label for="cqfw_q_phone"><?php esc_html_e( 'Phone / WhatsApp *', 'chat-quote-for-woocommerce' ); ?></label>
						<input type="tel" id="cqfw_q_phone" name="phone" required />
						<span class="cqfw-error-msg"></span>
					</div>
					
					<div class="cqfw-form-actions">
						<button type="button" class="cqfw-btn cqfw-btn-next" data-next="2"><?php esc_html_e( 'Next Step', 'chat-quote-for-woocommerce' ); ?> &rarr;</button>
					</div>
				</div>

				<!-- Step 2: Request Details -->
				<div class="cqfw-form-step" data-step="2">
					<h3 class="cqfw-step-title"><?php esc_html_e( 'Quote Details', 'chat-quote-for-woocommerce' ); ?></h3>
					<p class="cqfw-step-desc"><?php esc_html_e( 'Tell us what you are looking for.', 'chat-quote-for-woocommerce' ); ?></p>
					
					<div class="cqfw-form-row">
						<div class="cqfw-form-group">
							<label for="cqfw_q_qty"><?php esc_html_e( 'Quantity *', 'chat-quote-for-woocommerce' ); ?></label>
							<input type="number" id="cqfw_q_qty" name="quantity" value="1" min="1" required />
						</div>
						<div class="cqfw-form-group">
							<label for="cqfw_q_budget"><?php esc_html_e( 'Target Budget', 'chat-quote-for-woocommerce' ); ?></label>
							<input type="text" id="cqfw_q_budget" name="budget" placeholder="$0.00" />
						</div>
					</div>
					
					<div class="cqfw-form-group">
						<label for="cqfw_q_message"><?php esc_html_e( 'Additional Details *', 'chat-quote-for-woocommerce' ); ?></label>
						<textarea id="cqfw_q_message" name="message" rows="4" required placeholder="<?php esc_attr_e( 'Describe your project, variations, or requirements...', 'chat-quote-for-woocommerce' ); ?>"></textarea>
						<span class="cqfw-error-msg"></span>
					</div>
					
					<div class="cqfw-form-actions cqfw-form-actions-split">
						<button type="button" class="cqfw-btn cqfw-btn-secondary cqfw-btn-prev" data-prev="1">&larr; <?php esc_html_e( 'Back', 'chat-quote-for-woocommerce' ); ?></button>
						<button type="button" class="cqfw-btn cqfw-btn-next" data-next="3"><?php esc_html_e( 'Review Request', 'chat-quote-for-woocommerce' ); ?> &rarr;</button>
					</div>
				</div>

				<!-- Step 3: Review & Submit -->
				<div class="cqfw-form-step" data-step="3">
					<h3 class="cqfw-step-title"><?php esc_html_e( 'Review & Submit', 'chat-quote-for-woocommerce' ); ?></h3>
					<p class="cqfw-step-desc"><?php esc_html_e( 'Please confirm your details before submitting.', 'chat-quote-for-woocommerce' ); ?></p>
					
					<div class="cqfw-quote-summary">
						<p><strong><?php esc_html_e( 'Name:', 'chat-quote-for-woocommerce' ); ?></strong> <span id="cqfw-sum-name"></span></p>
						<p><strong><?php esc_html_e( 'Email:', 'chat-quote-for-woocommerce' ); ?></strong> <span id="cqfw-sum-email"></span></p>
						<p><strong><?php esc_html_e( 'Phone:', 'chat-quote-for-woocommerce' ); ?></strong> <span id="cqfw-sum-phone"></span></p>
						<p><strong><?php esc_html_e( 'Quantity:', 'chat-quote-for-woocommerce' ); ?></strong> <span id="cqfw-sum-qty"></span></p>
						<p><strong><?php esc_html_e( 'Details:', 'chat-quote-for-woocommerce' ); ?></strong></p>
						<div class="cqfw-sum-msg-box" id="cqfw-sum-msg"></div>
					</div>
					
					<div class="cqfw-form-actions cqfw-form-actions-split">
						<button type="button" class="cqfw-btn cqfw-btn-secondary cqfw-btn-prev" data-prev="2">&larr; <?php esc_html_e( 'Back', 'chat-quote-for-woocommerce' ); ?></button>
						<button type="submit" class="cqfw-btn cqfw-btn-submit" id="cqfw-submit-quote-btn">
							<span class="cqfw-btn-text"><?php esc_html_e( 'Submit Quote Request', 'chat-quote-for-woocommerce' ); ?></span>
							<span class="cqfw-spinner" style="display:none;"></span>
						</button>
					</div>
				</div>
			</form>

			<!-- Success Message -->
			<div class="cqfw-quote-success" id="cqfw-quote-success" style="display:none;">
				<div class="cqfw-success-icon">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
					</svg>
				</div>
				<h3><?php esc_html_e( 'Request Sent Successfully!', 'chat-quote-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'We have received your quote request and will get back to you shortly.', 'chat-quote-for-woocommerce' ); ?></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Handle AJAX quote submission.
	 *
	 * @return void
	 */
	public function handle_submit_quote() {
		check_ajax_referer( 'cqfw_quote_nonce', 'nonce' );

		$name     = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '';
		$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$qty      = isset( $_POST['quantity'] ) ? absint( wp_unslash( $_POST['quantity'] ) ) : 1;
		$budget   = isset( $_POST['budget'] ) ? sanitize_text_field( wp_unslash( $_POST['budget'] ) ) : '';
		$message  = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		if ( empty( $name ) || empty( $email ) || empty( $phone ) || empty( $message ) ) {
			wp_send_json_error( array( 'message' => __( 'Please fill out all required fields.', 'chat-quote-for-woocommerce' ) ) );
		}

		global $wpdb;
		$table = CQFW_Analytics::get_table( 'quotes' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			array(
				'customer_name'  => $name,
				'email'          => $email,
				'phone'          => $phone,
				'quantity'       => $qty,
				'budget'         => $budget,
				'message'        => $message,
				'status'         => 'new',
				'created_at'     => current_time( 'mysql', true ),
				'updated_at'     => current_time( 'mysql', true ),
			)
		);

		if ( $inserted ) {
			$quote_id = $wpdb->insert_id;
			$this->send_admin_notification( $quote_id, $name, $email, $message );
			wp_send_json_success( array( 'message' => __( 'Quote request submitted.', 'chat-quote-for-woocommerce' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Database error. Please try again.', 'chat-quote-for-woocommerce' ) ) );
		}
	}

	/**
	 * Send email notification to admin.
	 *
	 * @param int    $quote_id The quote ID.
	 * @param string $name     Customer name.
	 * @param string $email    Customer email.
	 * @param string $message  Customer message.
	 * @return void
	 */
	private function send_admin_notification( $quote_id, $name, $email, $message ) {
		$admin_email = get_option( 'admin_email' );
		$subject     = sprintf(
			/* translators: %d: quote ID */
			__( 'New Quote Request #%d', 'chat-quote-for-woocommerce' ),
			$quote_id
		);
		$body        = sprintf(
			/* translators: 1: customer name, 2: customer email, 3: message, 4: quotes admin url */
			__( "You have received a new quote request.\n\nName: %1\$s\nEmail: %2\$s\nMessage:\n%3\$s\n\nManage quotes here: %4\$s", 'chat-quote-for-woocommerce' ),
			$name,
			$email,
			$message,
			admin_url( 'admin.php?page=cqfw-quotes' )
		);
		$headers     = array( 'Content-Type: text/plain; charset=UTF-8' );

		wp_mail( $admin_email, $subject, $body, $headers );
	}
}
