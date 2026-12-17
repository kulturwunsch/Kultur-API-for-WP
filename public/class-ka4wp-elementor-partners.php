<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class KA4WP_Elementor_Partners extends \Elementor\Widget_Base {
	public function get_name() {
		return 'ka4wp_partners';
	}

	public function get_title() {
		return __( 'Kultur-API Partners', 'kultur-api-for-wp' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_categories() {
		return [ 'general' ];
	}

	protected function register_controls() {
		$this->start_controls_section( 'partners_content', [
			'label' => __( 'Partners', 'kultur-api-for-wp' ),
			'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
		] );
		$this->add_control( 'partnertype', [
			'label' => __( 'Partner types', 'kultur-api-for-wp' ),
			'type' => \Elementor\Controls_Manager::SELECT2,
			'multiple' => true,
			'options' => KA4WP_Page_Builders::partner_types(),
			'default' => [],
			'description' => __( 'Leave empty to show all partners.', 'kultur-api-for-wp' ),
		] );
		$this->add_control( 'style', [
			'label' => __( 'Display', 'kultur-api-for-wp' ),
			'type' => \Elementor\Controls_Manager::SELECT,
			'options' => [
				'grid' => __( 'Grid', 'kultur-api-for-wp' ),
				'table' => __( 'Table', 'kultur-api-for-wp' ),
			],
			'default' => 'grid',
		] );
		foreach ( KA4WP_Page_Builders::visibility_options() as $key => $label ) {
			$this->add_control( $key, [
				'label' => $label,
				'type' => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => '1',
				'default' => '1',
			] );
		}
		foreach ( KA4WP_Page_Builders::grid_options() as $key => $option ) {
			$this->add_control( $key, [
				'label' => $option[0],
				'type' => \Elementor\Controls_Manager::NUMBER,
				'min' => 1,
				'max' => 12,
				'step' => 1,
				'default' => $option[1],
				'condition' => [ 'style' => 'grid' ],
			] );
		}
		$this->end_controls_section();
	}

	protected function render() {
		$partner_public = new KA4WP_Public( 'ka4wp', KA4WP_VERSION );
		echo $partner_public->ka4wp_load_shortcode_partners(
			KA4WP_Page_Builders::normalize_settings( $this->get_settings_for_display() )
		); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the partner template.
	}
}
