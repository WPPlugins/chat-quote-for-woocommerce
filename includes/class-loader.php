<?php
/**
 * Loader class.
 *
 * @package Chat Quote
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TQFW_Loader {

	/**
	 * Component instances.
	 *
	 * @var array<string,object>
	 */
	private $components = array();

	/**
	 * Register hooks for all plugin components.
	 *
	 * @return void
	 */
	public function register_hooks() {
		$this->load_components();

		foreach ( $this->components as $component ) {
			if ( method_exists( $component, 'register_hooks' ) ) {
				$component->register_hooks();
			}
		}
	}

	/**
	 * Load and instantiate plugin components.
	 *
	 * @return void
	 */
	private function load_components() {
		$this->components['settings']   = new TQFW_Settings();
		$this->components['analytics']  = new TQFW_Analytics();
		$this->components['whatsapp']   = new TQFW_WhatsApp();
		$this->components['cart']       = new TQFW_Cart();
		$this->components['dashboard']  = new TQFW_Dashboard();
	}
}
