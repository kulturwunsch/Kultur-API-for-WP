<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Optional page-builder integrations for the partner shortcode.
 */
class KA4WP_Page_Builders {
	private $public;

	public function __construct( $public ) {
		$this->public = $public;
	}

	public static function partner_types() {
		return [
			'organizer' => __( 'Organizer', 'kultur-api-for-wp' ),
			'socialpartner' => __( 'Social partner', 'kultur-api-for-wp' ),
			'otherpartner' => __( 'Other partner', 'kultur-api-for-wp' ),
		];
	}

	public static function visibility_options() {
		return [
			'view_logo' => __( 'Show logo', 'kultur-api-for-wp' ),
			'view_adress' => __( 'Show address', 'kultur-api-for-wp' ),
			'view_phone' => __( 'Show phone number', 'kultur-api-for-wp' ),
			'view_website' => __( 'Show website', 'kultur-api-for-wp' ),
		];
	}

	public static function grid_options() {
		return [
			'grid_xs' => [ __( 'Columns below 576px', 'kultur-api-for-wp' ), '2' ],
			'grid_sm' => [ __( 'Columns from 576px', 'kultur-api-for-wp' ), '3' ],
			'grid_lg' => [ __( 'Columns from 992px', 'kultur-api-for-wp' ), '4' ],
			'grid_xl' => [ __( 'Columns from 1200px', 'kultur-api-for-wp' ), '4' ],
		];
	}

	public static function normalize_settings( $settings ) {
		$types = $settings['partnertype'] ?? [];
		if ( ! is_array( $types ) ) {
			$types = explode( ',', (string) $types );
		}
		$types = array_intersect( array_keys( self::partner_types() ), array_map( 'trim', $types ) );

		$attributes = [
			'partnertype' => $types ? implode( ',', $types ) : '*',
			'style' => isset( $settings['style'] ) && $settings['style'] === 'table' ? 'table' : 'grid',
		];
		foreach ( self::visibility_options() as $key => $label ) {
			$attributes[$key] = isset( $settings[$key] ) ? ( $settings[$key] === '1' ? '1' : '0' ) : '1';
		}
		foreach ( self::grid_options() as $key => $option ) {
			$value = isset( $settings[$key] ) ? (string) $settings[$key] : $option[1];
			$attributes[$key] = ctype_digit( $value ) && (int) $value >= 1 && (int) $value <= 12
				? $value : $option[1];
		}
		return $attributes;
	}

	public function render_wpbakery( $attributes ) {
		return $this->public->ka4wp_load_shortcode_partners( self::normalize_settings( (array) $attributes ) );
	}

	public function register_wpbakery() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}

		$params = [
			[
				'type' => 'checkbox',
				'heading' => __( 'Partner types', 'kultur-api-for-wp' ),
				'param_name' => 'partnertype',
				'value' => array_flip( self::partner_types() ),
				'description' => __( 'Leave empty to show all partners.', 'kultur-api-for-wp' ),
			],
			[
				'type' => 'dropdown',
				'heading' => __( 'Display', 'kultur-api-for-wp' ),
				'param_name' => 'style',
				'value' => [
					__( 'Grid', 'kultur-api-for-wp' ) => 'grid',
					__( 'Table', 'kultur-api-for-wp' ) => 'table',
				],
				'std' => 'grid',
				'settings' => [ 'default' => 'grid' ],
			],
		];
		foreach ( self::visibility_options() as $key => $label ) {
			$params[] = [
				'type' => 'dropdown',
				'heading' => $label,
				'param_name' => $key,
				'value' => [
					__( 'Yes', 'kultur-api-for-wp' ) => '1',
					__( 'No', 'kultur-api-for-wp' ) => '0',
				],
				'std' => '1',
				'settings' => [ 'default' => '1' ],
			];
		}
		foreach ( self::grid_options() as $key => $option ) {
			$values = [];
			for ( $i = 1; $i <= 12; $i++ ) {
				$values[(string) $i] = (string) $i;
			}
			$params[] = [
				'type' => 'dropdown',
				'heading' => $option[0],
				'param_name' => $key,
				'value' => $values,
				'std' => $option[1],
				'settings' => [ 'default' => $option[1] ],
				'dependency' => [ 'element' => 'style', 'value' => 'grid' ],
			];
		}
		vc_map( [
			'name' => __( 'Kultur-API Partners', 'kultur-api-for-wp' ),
			'base' => 'ka4wp_partners_builder',
			'category' => __( 'Kultur-API', 'kultur-api-for-wp' ),
			'params' => $params,
		] );
	}

	public function register_elementor( $widgets_manager ) {
		require_once __DIR__ . '/class-ka4wp-elementor-partners.php';
		$widgets_manager->register( new KA4WP_Elementor_Partners() );
	}
}
