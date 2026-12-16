<?php

use PHPUnit\Framework\TestCase;

function get_admin_page_title() { return 'Settings'; }
function wp_unslash($value) { return $value; }
function settings_fields($group) { echo '<input name="option_page" value="' . esc_attr($group) . '">'; }
function do_settings_sections($page) {}
function submit_button() {}

function settings_errors($setting = '')
{
	foreach ($GLOBALS['ka4wp_test_settings_errors'] as $error) {
		if ($setting === '' || $setting === $error['setting']) {
			echo '<div class="notice notice-' . esc_attr($error['type']) . '">' . esc_html($error['message']) . '</div>';
		}
	}
}

class AdminSettingsNoticesTest extends TestCase
{
	private $originalGet;

	protected function setUp(): void
	{
		$this->originalGet = $_GET;
		$_GET = [];
		$GLOBALS['ka4wp_test_settings_errors'] = [];
	}

	protected function tearDown(): void
	{
		$_GET = $this->originalGet;
		unset($GLOBALS['ka4wp_test_settings_errors']);
	}

	public function testSavedNoticeAppearsOnEveryTab(): void
	{
		$GLOBALS['ka4wp_test_settings_errors'] = [
			['setting' => 'general', 'type' => 'success', 'message' => 'Settings saved.'],
		];
		$_GET['settings-updated'] = 'true';
		$admin = new KA4WP_Admin('ka4wp', '2.0.0');

		foreach (['' => 'general', 'integrations' => 'integrations', 'logging' => 'logging', 'miscellaneous' => 'miscellaneous'] as $tab => $group) {
			if ($tab === '') {
				unset($_GET['tab']);
			} else {
				$_GET['tab'] = $tab;
			}
			ob_start();
			$admin->ka4wp_submenu_settings_callback();
			$output = ob_get_clean();
			self::assertStringContainsString('notice-success', $output);
			self::assertStringContainsString('Settings saved.', $output);
			self::assertStringContainsString('value="ka4wp_settings_' . $group . '"', $output);
		}
	}

	public function testSettingSpecificErrorIsDisplayedWithoutInventingSuccess(): void
	{
		$GLOBALS['ka4wp_test_settings_errors'] = [
			['setting' => 'ka4wp_crm_type', 'type' => 'error', 'message' => 'Invalid setting.'],
		];
		$_GET['tab'] = 'integrations';
		$_GET['settings-updated'] = 'true';
		$admin = new KA4WP_Admin('ka4wp', '2.0.0');
		ob_start();
		$admin->ka4wp_submenu_settings_callback();
		$output = ob_get_clean();
		self::assertStringContainsString('notice-error', $output);
		self::assertStringContainsString('Invalid setting.', $output);
		self::assertStringNotContainsString('notice-success', $output);
	}

	public function testInitialPageDoesNotDisplaySuccess(): void
	{
		$admin = new KA4WP_Admin('ka4wp', '2.0.0');
		ob_start();
		$admin->ka4wp_submenu_settings_callback();
		$output = ob_get_clean();
		self::assertStringNotContainsString('notice-success', $output);
	}
}
