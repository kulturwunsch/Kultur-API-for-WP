<?php

use PHPUnit\Framework\TestCase;

if (!defined('MINUTE_IN_SECONDS')) {
	define('MINUTE_IN_SECONDS', 60);
}

class ClearLogRedirect extends RuntimeException {}

function get_current_user_id() { return $GLOBALS['ka4wp_test_user_id']; }
function set_transient($key, $value, $expiration) { $GLOBALS['ka4wp_test_transients'][$key] = $value; return true; }
function get_transient($key) { return $GLOBALS['ka4wp_test_transients'][$key] ?? false; }
function delete_transient($key) { unset($GLOBALS['ka4wp_test_transients'][$key]); return true; }
function delete_option($key) { unset($GLOBALS['ka4wp_test_options'][$key]); return true; }
function check_admin_referer($action) { $GLOBALS['ka4wp_test_checked_nonce'] = $action; return 1; }
function wp_safe_redirect($url) { throw new ClearLogRedirect($url); }

class ClearLogDatabase
{
	public $prefix = 'wp_';
	public $result;
	public $query;

	public function query($sql)
	{
		$this->query = $sql;
		return $this->result;
	}
}

class ClearLogNoticeTest extends TestCase
{
	protected function setUp(): void
	{
		$GLOBALS['ka4wp_test_can_manage'] = true;
		$GLOBALS['ka4wp_test_user_id'] = 7;
		$GLOBALS['ka4wp_test_transients'] = [];
		$GLOBALS['ka4wp_test_options'] = [];
		$GLOBALS['wpdb'] = new ClearLogDatabase();
	}

	protected function tearDown(): void
	{
		unset($GLOBALS['ka4wp_test_can_manage'], $GLOBALS['ka4wp_test_user_id'], $GLOBALS['ka4wp_test_transients'], $GLOBALS['wpdb']);
	}

	/**
	 * @dataProvider deletionResults
	 */
	public function testClearLogReportsActualResultOnce($databaseResult, string $noticeClass, string $message): void
	{
		$GLOBALS['wpdb']->result = $databaseResult;
		$admin = new KA4WP_Admin('ka4wp', '2.0.0');
		try {
			$admin->ka4wp_clear_log();
			self::fail('Expected redirect.');
		} catch (ClearLogRedirect $redirect) {
			self::assertSame('https://example.test/wp-admin/admin.php?page=ka4wp_settings&tab=logging', $redirect->getMessage());
		}
		self::assertSame('ka4wp_clear_log', $GLOBALS['ka4wp_test_checked_nonce']);
		self::assertSame('DELETE FROM wp_ka4wp_logs', $GLOBALS['wpdb']->query);

		ob_start();
		$admin->ka4wp_render_log();
		$output = ob_get_clean();
		self::assertStringContainsString($noticeClass, $output);
		self::assertStringContainsString($message, $output);
		if ($databaseResult === false) {
			self::assertStringNotContainsString('The synchronization log was cleared.', $output);
		}

		ob_start();
		$admin->ka4wp_render_log();
		$output = ob_get_clean();
		self::assertStringNotContainsString($message, $output);
	}

	public function deletionResults(): array
	{
		return [
			'entries removed' => [3, 'notice-success', 'The synchronization log was cleared.'],
			'already empty' => [0, 'notice-success', 'The synchronization log was cleared.'],
			'database failure' => [false, 'notice-error', 'The synchronization log could not be cleared.'],
		];
	}

	public function testNoticeBelongsToTheUserWhoClearedTheLog(): void
	{
		$GLOBALS['ka4wp_test_transients']['ka4wp_clear_log_result_7'] = 'success';
		$GLOBALS['ka4wp_test_user_id'] = 8;
		ob_start();
		(new KA4WP_Admin('ka4wp', '2.0.0'))->ka4wp_render_log();
		$output = ob_get_clean();
		self::assertStringNotContainsString('The synchronization log was cleared.', $output);
		self::assertArrayHasKey('ka4wp_clear_log_result_7', $GLOBALS['ka4wp_test_transients']);
	}
}
