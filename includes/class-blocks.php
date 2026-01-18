<?php
/**
 * Gutenberg Blocks Handler
 *
 * Registers Gutenberg blocks for Listmonk subscription forms.
 *
 * @package WP_Listmonk_Bridge
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks Class
 */
class HC_Blocks {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Register Gutenberg blocks
	 */
	public function register_blocks() {
		// Only register if Gutenberg is active
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		// Register subscription form block
		register_block_type(
			'wplm/subscription-form',
			array(
				'attributes'      => array(
					'listId'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'title'       => array(
						'type'    => 'string',
						'default' => __( 'Subscribe to our newsletter', 'hashconnect' ),
					),
					'description' => array(
						'type'    => 'string',
						'default' => '',
					),
					'buttonText'  => array(
						'type'    => 'string',
						'default' => __( 'Subscribe', 'hashconnect' ),
					),
					'showName'    => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'render_callback' => array( $this, 'render_subscription_block' ),
			)
		);
	}

	/**
	 * Render subscription form block
	 *
	 * @param array $attributes Block attributes.
	 * @return string Block HTML.
	 */
	public function render_subscription_block( $attributes ) {
		$list_id    = isset( $attributes['listId'] ) ? $attributes['listId'] : '';
		$title      = isset( $attributes['title'] ) ? $attributes['title'] : __( 'Subscribe to our newsletter', 'hashconnect' );
		$description = isset( $attributes['description'] ) ? $attributes['description'] : '';
		$button_text = isset( $attributes['buttonText'] ) ? $attributes['buttonText'] : __( 'Subscribe', 'hashconnect' );
		$show_name   = isset( $attributes['showName'] ) ? $attributes['showName'] : true;

		// Use shortcode to render
		return do_shortcode( sprintf(
			'[listmonk_subscribe list_id="%s" title="%s" description="%s" button_text="%s" show_name="%s"]',
			esc_attr( $list_id ),
			esc_attr( $title ),
			esc_attr( $description ),
			esc_attr( $button_text ),
			$show_name ? 'yes' : 'no'
		) );
	}
}
