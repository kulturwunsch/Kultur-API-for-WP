<?php

use PHPUnit\Framework\TestCase;

class PartnerShortcodeTest extends TestCase
{
	protected function setUp(): void
	{
		$GLOBALS['ka4wp_test_terms'] = [];
		$GLOBALS['ka4wp_test_term_meta'] = [];
		$GLOBALS['ka4wp_test_images'] = [];
		$GLOBALS['ka4wp_test_options'] = [];
	}

	public function testReturnsOnlyRenderedMarkupWithoutIncludeReturnValue(): void
	{
		$GLOBALS['ka4wp_test_terms'] = [];
		$public = new KA4WP_Public('ka4wp', '2.0.0');

		ob_start();
		$result = $public->ka4wp_load_shortcode_partners([]);
		$output = ob_get_clean();

		self::assertSame('', $output);
		self::assertSame('', $result);
	}

	public function testGridUsesDedicatedClassesAndConfiguredColumns(): void
	{
		$GLOBALS['ka4wp_test_terms'] = [(object) ['term_id' => 1, 'name' => 'Partner & Co']];
		$GLOBALS['ka4wp_test_term_meta'][1] = [
			'logo_image_id' => [10],
			'organisation_holder' => ['Organisation'],
			'street' => ['Main Street'],
			'streetnumber' => ['1'],
			'zipcode' => ['12345'],
			'city' => ['Town'],
			'phonenumber' => ['123'],
			'website' => ['https://example.test/'],
		];
		$GLOBALS['ka4wp_test_images'][10] = 'https://example.test/logo.png';
		$public = new KA4WP_Public('ka4wp', '2.0.0');

		$result = $public->ka4wp_load_shortcode_partners([
			'grid_xs' => '1', 'grid_sm' => '5', 'grid_lg' => '6', 'grid_xl' => '12',
		]);

		self::assertStringContainsString('class="ka4wp-partners-grid"', $result);
		self::assertStringContainsString('--ka4wp-partners-columns-xs: 1;', $result);
		self::assertStringContainsString('--ka4wp-partners-columns-sm: 5;', $result);
		self::assertStringContainsString('--ka4wp-partners-columns-lg: 6;', $result);
		self::assertStringContainsString('--ka4wp-partners-columns-xl: 12;', $result);
		self::assertStringContainsString('class="ka4wp-partner-card"', $result);
		self::assertStringContainsString('Partner &amp; Co', $result);
		self::assertStringContainsString('https://example.test/logo.png', $result);
		self::assertStringContainsString('Main Street 1', $result);
		self::assertStringContainsString('12345 Town', $result);
		self::assertStringContainsString('class="ka4wp-partner-card__link"', $result);
		self::assertStringNotContainsString('wp-block-button__link', $result);
	}

	public function testGridUsesDefaultsForInvalidCountsAndHonoursVisibilityOptions(): void
	{
		$GLOBALS['ka4wp_test_terms'] = [(object) ['term_id' => 1, 'name' => 'Partner']];
		$GLOBALS['ka4wp_test_term_meta'][1] = [
			'logo_image_id' => [10], 'street' => ['Main Street'], 'city' => ['Town'],
			'phonenumber' => ['123'], 'website' => ['https://example.test/'],
		];
		$GLOBALS['ka4wp_test_images'][10] = 'https://example.test/logo.png';
		$public = new KA4WP_Public('ka4wp', '2.0.0');

		$result = $public->ka4wp_load_shortcode_partners([
			'grid_xs' => '0', 'grid_sm' => '13', 'grid_lg' => '0', 'grid_xl' => '99',
			'view_logo' => '0', 'view_adress' => '0', 'view_phone' => '0', 'view_website' => '0',
		]);

		self::assertStringContainsString('--ka4wp-partners-columns-xs: 2;', $result);
		self::assertStringContainsString('--ka4wp-partners-columns-sm: 3;', $result);
		self::assertStringContainsString('--ka4wp-partners-columns-lg: 4;', $result);
		self::assertStringContainsString('--ka4wp-partners-columns-xl: 4;', $result);
		self::assertStringNotContainsString('ka4wp-partner-card__logo', $result);
		self::assertStringNotContainsString('Main Street', $result);
		self::assertStringNotContainsString('123', $result);
		self::assertStringNotContainsString('ka4wp-partner-card__link', $result);
	}

	public function testTableViewRemainsAvailable(): void
	{
		$GLOBALS['ka4wp_test_terms'] = [(object) ['term_id' => 1, 'name' => 'Partner']];
		$GLOBALS['ka4wp_test_term_meta'][1] = [
			'logo_image_id' => [10], 'street' => ['Main Street'], 'streetnumber' => ['1'],
			'zipcode' => ['12345'], 'city' => ['Town'], 'phonenumber' => ['123'],
			'website' => ['https://example.test/'],
		];
		$public = new KA4WP_Public('ka4wp', '2.0.0');

		$result = $public->ka4wp_load_shortcode_partners(['style' => 'table']);

		self::assertStringContainsString('class="ka4wp-table ka4wp-table-striped ka4wp-table-hover"', $result);
		self::assertStringContainsString('Main Street 1, 12345 Town', $result);
		self::assertStringNotContainsString('ka4wp-partners-grid', $result);
	}

	public function testGridUsesDefaultLogoAndHandlesPartialAddress(): void
	{
		$GLOBALS['ka4wp_test_terms'] = [(object) ['term_id' => 1, 'name' => 'Partner']];
		$GLOBALS['ka4wp_test_term_meta'][1] = ['street' => ['Main Street'], 'city' => ['Town']];
		$GLOBALS['ka4wp_test_options']['ka4wp_partnerlogo_default'] = '20';
		$GLOBALS['ka4wp_test_images'][20] = 'https://example.test/default.png';
		$public = new KA4WP_Public('ka4wp', '2.0.0');

		$result = $public->ka4wp_load_shortcode_partners([]);

		self::assertStringContainsString('https://example.test/default.png', $result);
		self::assertStringContainsString('Main Street', $result);
		self::assertStringContainsString('Town', $result);
	}
}
