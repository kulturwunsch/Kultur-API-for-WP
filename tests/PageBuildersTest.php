<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures/elementor.php';
require_once dirname(__DIR__) . '/public/class-ka4wp-page-builders.php';

if (!defined('KA4WP_VERSION')) {
	define('KA4WP_VERSION', '2.0.0');
}

function vc_map($settings)
{
	$GLOBALS['ka4wp_test_vc_map'] = $settings;
}

class KA4WP_Test_Widget_Manager
{
	public $widget;

	public function register($widget)
	{
		$this->widget = $widget;
	}
}

class PageBuildersTest extends TestCase
{
	protected function setUp(): void
	{
		$GLOBALS['ka4wp_test_terms'] = [(object) ['term_id' => 1, 'name' => 'Partner']];
		$GLOBALS['ka4wp_test_term_meta'] = [1 => [
			'logo_image_id' => [10], 'street' => ['Main Street'], 'streetnumber' => ['1'],
			'zipcode' => ['12345'], 'city' => ['Town'], 'phonenumber' => ['123'],
			'website' => ['https://example.test/'],
		]];
		$GLOBALS['ka4wp_test_images'] = [10 => 'https://example.test/logo.png'];
		$GLOBALS['ka4wp_test_options'] = [];
		$GLOBALS['ka4wp_test_vc_map'] = null;
	}

	public function testWpbakeryRegistrationProvidesControlsAndDefaults(): void
	{
		$integration = new KA4WP_Page_Builders(new KA4WP_Public('ka4wp', '2.0.0'));
		$integration->register_wpbakery();
		$mapping = $GLOBALS['ka4wp_test_vc_map'];
		self::assertSame('ka4wp_partners_builder', $mapping['base']);
		$params = array_column($mapping['params'], null, 'param_name');
		self::assertSame('checkbox', $params['partnertype']['type']);
		self::assertSame('otherpartner', $params['partnertype']['value']['Other partner']);
		self::assertSame('1', $params['view_logo']['std']);
		self::assertSame('2', $params['grid_xs']['std']);
		self::assertSame('3', $params['grid_sm']['std']);
		self::assertSame('4', $params['grid_lg']['std']);
		self::assertSame('4', $params['grid_xl']['std']);
		self::assertSame(['element' => 'style', 'value' => 'grid'], $params['grid_xs']['dependency']);
	}

	public function testBuilderNormalizationAndShortcodeRendering(): void
	{
		$public = new KA4WP_Public('ka4wp', '2.0.0');
		$integration = new KA4WP_Page_Builders($public);
		$settings = [
			'partnertype' => 'organizer,otherpartner',
			'style' => 'table',
			'view_logo' => '0',
			'view_phone' => '0',
			'view_adress' => '0',
			'view_website' => '0',
			'grid_xs' => '6',
		];
		$output = $integration->render_wpbakery($settings);
		self::assertSame($public->ka4wp_load_shortcode_partners(KA4WP_Page_Builders::normalize_settings($settings)), $output);
		self::assertStringContainsString('ka4wp-table', $output);
		self::assertStringNotContainsString('Main Street', $output);
		self::assertStringNotContainsString('https://example.test/', $output);
		self::assertSame('OR', $GLOBALS['ka4wp_test_terms_query']['meta_query']['relation']);
		self::assertSame('organizer', $GLOBALS['ka4wp_test_terms_query']['meta_query'][0]['key']);
		self::assertSame('otherpartner', $GLOBALS['ka4wp_test_terms_query']['meta_query'][1]['key']);
	}

	public function testDefaultsAndValidation(): void
	{
		$defaults = KA4WP_Page_Builders::normalize_settings([]);
		self::assertSame('*', $defaults['partnertype']);
		self::assertSame('grid', $defaults['style']);
		self::assertSame('1', $defaults['view_logo']);
		self::assertSame('2', $defaults['grid_xs']);
		$settings = KA4WP_Page_Builders::normalize_settings([
			'partnertype' => ['socialpartner', 'invalid'], 'view_logo' => '', 'grid_sm' => '99',
		]);
		self::assertSame('socialpartner', $settings['partnertype']);
		self::assertSame('0', $settings['view_logo']);
		self::assertSame('3', $settings['grid_sm']);
	}

	public function testElementorRegistrationControlsAndInstanceRendering(): void
	{
		$integration = new KA4WP_Page_Builders(new KA4WP_Public('ka4wp', '2.0.0'));
		$manager = new KA4WP_Test_Widget_Manager();
		$integration->register_elementor($manager);
		$manager->widget->test_register_controls();
		self::assertSame('ka4wp_partners', $manager->widget->get_name());
		self::assertTrue($manager->widget->controls['partnertype']['multiple']);
		self::assertSame('1', $manager->widget->controls['view_logo']['default']);
		self::assertSame(['style' => 'grid'], $manager->widget->controls['grid_xs']['condition']);

		$widget = new KA4WP_Elementor_Partners(['settings' => [
			'partnertype' => ['socialpartner', 'otherpartner'],
			'style' => 'grid', 'view_logo' => '', 'view_phone' => '',
			'grid_xs' => 1, 'grid_sm' => 5, 'grid_lg' => 6, 'grid_xl' => 12,
		]], []);
		ob_start();
		$widget->test_render();
		$output = ob_get_clean();
		self::assertStringContainsString('ka4wp-partners-grid', $output);
		self::assertStringContainsString('--ka4wp-partners-columns-xs: 1;', $output);
		self::assertStringContainsString('--ka4wp-partners-columns-sm: 5;', $output);
		self::assertStringContainsString('--ka4wp-partners-columns-lg: 6;', $output);
		self::assertStringContainsString('--ka4wp-partners-columns-xl: 12;', $output);
		self::assertStringNotContainsString('ka4wp-partner-card__logo', $output);
		self::assertStringNotContainsString('Phone:', $output);
		self::assertSame('socialpartner', $GLOBALS['ka4wp_test_terms_query']['meta_query'][0]['key']);
		self::assertSame('otherpartner', $GLOBALS['ka4wp_test_terms_query']['meta_query'][1]['key']);
	}

	public function testElementorTableMatchesExistingShortcode(): void
	{
		$integration = new KA4WP_Page_Builders(new KA4WP_Public('ka4wp', '2.0.0'));
		$integration->register_elementor(new KA4WP_Test_Widget_Manager());
		$settings = [
			'partnertype' => [], 'style' => 'table',
			'view_logo' => '', 'view_adress' => '', 'view_phone' => '', 'view_website' => '',
		];
		$widget = new KA4WP_Elementor_Partners(['settings' => $settings], []);
		ob_start();
		$widget->test_render();
		$output = ob_get_clean();
		$public = new KA4WP_Public('ka4wp', '2.0.0');
		self::assertSame($public->ka4wp_load_shortcode_partners(KA4WP_Page_Builders::normalize_settings($settings)), $output);
		self::assertStringContainsString('ka4wp-table', $output);
		self::assertStringNotContainsString('Main Street', $output);
		self::assertSame([], $GLOBALS['ka4wp_test_terms_query']['meta_query']);
	}
}
