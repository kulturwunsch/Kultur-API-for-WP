<?php

use KA4WP\Adapters\AdapterInterface;
use KA4WP\Adapters\AdapterRegistry;
use KA4WP\Adapters\AbstractAdapter;
use KA4WP\SyncLog;
use PHPUnit\Framework\TestCase;

class SyncLogTestDatabase
{
	public $prefix = 'wp_';
	public $rows = [];
	public $queries = [];
	public $fail = false;

	public function insert($table, $data)
	{
		if ($this->fail) {
			return false;
		}
		$this->rows[] = $data;
		return 1;
	}
	public function prepare($sql, ...$args)
	{
		foreach ($args as $arg) {
			$sql = preg_replace('/%[sd]/', is_int($arg) ? (string) $arg : "'" . $arg . "'", $sql, 1);
		}
		return $sql;
	}
	public function query($sql) { $this->queries[] = $sql; return 1; }
	public function get_var($sql) { return '0'; }
}

class SyncLogTestAdapter implements AdapterInterface
{
	public function get_id(): string { return 'sync_test'; }
	public function get_label(): string { return 'Test'; }
	public function get_credential_fields(): array { return []; }
	public function get_endpoints(): array { return ['load_eventcategories' => ['method' => 'GET']]; }
	public function get_base_url(): string { return 'https://example.test'; }
	public function test_connection() { return true; }
	public function request(string $endpoint_key, array $data = []) { return $GLOBALS['ka4wp_sync_response']; }
}

class SyncLogHttpAdapter extends AbstractAdapter
{
	public function get_id(): string { return 'http_test'; }
	public function get_label(): string { return 'Test'; }
	public function get_credential_fields(): array { return []; }
	public function get_endpoints(): array
	{
		return [
			'check' => ['type' => 'check', 'method' => 'GET', 'path' => '/check'],
			'submit' => ['type' => 'submit', 'method' => 'POST', 'path' => '/submit'],
		];
	}
	protected function get_production_url(): string { return 'https://example.test'; }
	protected function build_headers(array $credentials): array { return []; }
}

class SyncLogTest extends TestCase
{
	protected function setUp(): void
	{
		$GLOBALS['wpdb'] = new SyncLogTestDatabase();
		$GLOBALS['ka4wp_test_options'] = ['ka4wp_log_enabled' => '1', 'ka4wp_crm_type' => 'sync_test', 'ka4wp_api_receive_eventcategories' => '1'];
		$GLOBALS['ka4wp_test_next_term_id'] = 0;
		$GLOBALS['ka4wp_test_term_meta'] = [];
		$GLOBALS['ka4wp_test_deleted_terms'] = [];
		$GLOBALS['ka4wp_test_fail_meta'] = false;
		$GLOBALS['ka4wp_test_http_handler'] = null;
		$GLOBALS['ka4wp_test_http_response'] = null;
		$GLOBALS['ka4wp_test_terms_handler'] = static function () { return []; };
		AdapterRegistry::instance()->register(new SyncLogTestAdapter());
	}

	protected function tearDown(): void
	{
		unset($GLOBALS['ka4wp_test_terms_handler'], $GLOBALS['ka4wp_test_fail_meta'], $GLOBALS['wpdb']);
	}

	public function testRedactionDoesNotStoreUnknownKeysOrValues(): void
	{
		$body = SyncLog::body([['name' => 'Sensitive Name', 'api_key' => 'secret', 'enabled' => 1]]);
		self::assertStringNotContainsString('Sensitive Name', $body);
		self::assertStringNotContainsString('secret', $body);
		self::assertStringNotContainsString('api_key', $body);
		self::assertStringContainsString('"enabled":1', $body);
		self::assertStringContainsString('omitted', SyncLog::body('<html>secret</html>'));
	}

	public function testLoggingCanBeDisabled(): void
	{
		$GLOBALS['ka4wp_test_options']['ka4wp_log_enabled'] = '0';
		SyncLog::write(['endpoint' => 'load']);
		self::assertSame([], $GLOBALS['wpdb']->rows);
	}

	public function testFailedWriteRecordsAnAdministratorWarning(): void
	{
		$GLOBALS['wpdb']->fail = true;
		SyncLog::write(['endpoint' => 'load']);
		self::assertSame('1', $GLOBALS['ka4wp_test_options']['ka4wp_log_error']);
	}

	public function testSyncDistinguishesPartialProcessingFromHttpSuccess(): void
	{
		$GLOBALS['ka4wp_sync_response'] = ['code' => 200, 'body' => [
			['id' => 1, 'name' => 'valid'],
			['id' => 2, 'name' => 'fail'],
		]];
		(new KA4WP_Admin('ka4wp', '2.0.0'))->ka4wp_api_request_update_eventcategories();
		self::assertSame('partial', $GLOBALS['wpdb']->rows[0]['result']);
		self::assertSame(200, $GLOBALS['wpdb']->rows[0]['http_status']);
		self::assertNull($GLOBALS['wpdb']->rows[0]['response_body']);
		self::assertSame([], $GLOBALS['ka4wp_test_deleted_terms']);
	}

	public function testRequestFailureAndDisabledSyncAreRecordedSeparately(): void
	{
		$admin = new KA4WP_Admin('ka4wp', '2.0.0');
		$GLOBALS['ka4wp_sync_response'] = new WP_Error('timeout', 'secret');
		$admin->ka4wp_api_request_update_eventcategories();
		self::assertSame('failed', $GLOBALS['wpdb']->rows[0]['result']);
		self::assertSame('request_error', $GLOBALS['wpdb']->rows[0]['detail']);
		self::assertStringNotContainsString('secret', json_encode($GLOBALS['wpdb']->rows));
		$GLOBALS['ka4wp_test_options']['ka4wp_api_receive_eventcategories'] = '';
		$admin->ka4wp_api_request_update_eventcategories();
		self::assertSame('not_run', $GLOBALS['wpdb']->rows[1]['result']);
		self::assertNull($GLOBALS['wpdb']->rows[1]['http_status']);
	}

	public function testEmptyResponseIsNotReportedAsProcessed(): void
	{
		$GLOBALS['ka4wp_sync_response'] = ['code' => 200, 'body' => []];
		(new KA4WP_Admin('ka4wp', '2.0.0'))->ka4wp_api_request_update_eventcategories();
		self::assertSame('not_run', $GLOBALS['wpdb']->rows[0]['result']);
		self::assertSame('empty_or_invalid_response', $GLOBALS['wpdb']->rows[0]['detail']);
		self::assertSame(200, $GLOBALS['wpdb']->rows[0]['http_status']);
	}

	public function testMetadataFailureIsNotReportedAsSuccess(): void
	{
		$GLOBALS['ka4wp_test_fail_meta'] = true;
		$GLOBALS['ka4wp_sync_response'] = ['code' => 200, 'body' => [['id' => 1, 'name' => 'valid']]];
		(new KA4WP_Admin('ka4wp', '2.0.0'))->ka4wp_api_request_update_eventcategories();
		self::assertSame('failed', $GLOBALS['wpdb']->rows[0]['result']);
	}

	public function testAllObsoleteTermsAreCleanedUp(): void
	{
		$GLOBALS['ka4wp_test_terms_handler'] = static function ($args) {
			return count($args['meta_query']) === 1 ? [(object) ['term_id' => 20], (object) ['term_id' => 21]] : [];
		};
		$GLOBALS['ka4wp_test_term_meta'][20]['external_id'] = ['20'];
		$GLOBALS['ka4wp_test_term_meta'][21]['external_id'] = ['21'];
		$GLOBALS['ka4wp_sync_response'] = ['code' => 200, 'body' => [['id' => 1, 'name' => 'valid']]];
		(new KA4WP_Admin('ka4wp', '2.0.0'))->ka4wp_api_request_update_eventcategories();
		self::assertSame([20, 21], $GLOBALS['ka4wp_test_deleted_terms']);
		self::assertSame('success', $GLOBALS['wpdb']->rows[0]['result']);
	}

	public function testCheckIsLoggedButFormSubmitIsNot(): void
	{
		$adapter = new SyncLogHttpAdapter();
		$GLOBALS['ka4wp_test_http_response'] = ['response' => ['code' => 200], 'body' => '{"enabled":1}'];
		self::assertTrue($adapter->test_connection());
		self::assertSame('connection_test', $GLOBALS['wpdb']->rows[0]['source']);
		$adapter->request('submit', ['name' => 'Sensitive Name']);
		self::assertCount(1, $GLOBALS['wpdb']->rows);
	}

	public function testBodyOptionAloneDoesNotLogBodies(): void
	{
		$GLOBALS['ka4wp_test_options']['ka4wp_log_bodies'] = '1';
		$GLOBALS['ka4wp_test_options']['ka4wp_log_bodies_until'] = time() + 100;
		SyncLog::write(['response_body' => [['enabled' => 1]]]);
		self::assertNull($GLOBALS['wpdb']->rows[0]['response_body']);
	}

	/**
	 * @runInSeparateProcess
	 */
	public function testBodiesRequireDebugOptionAndUnexpiredConsent(): void
	{
		define('WP_DEBUG', true);
		$GLOBALS['ka4wp_test_options']['ka4wp_log_bodies'] = '1';
		$GLOBALS['ka4wp_test_options']['ka4wp_log_bodies_until'] = time() + 100;
		SyncLog::write(['request_body' => '{"enabled":1,"name":"request secret"}', 'response_body' => [['enabled' => 1, 'name' => 'secret']]]);
		self::assertStringContainsString('"enabled":1', $GLOBALS['wpdb']->rows[0]['response_body']);
		self::assertStringNotContainsString('secret', $GLOBALS['wpdb']->rows[0]['response_body']);
		self::assertStringContainsString('"enabled":1', $GLOBALS['wpdb']->rows[0]['request_body']);
		self::assertStringNotContainsString('secret', $GLOBALS['wpdb']->rows[0]['request_body']);
		SyncLog::begin_request_capture('http_test', 'submit');
		$GLOBALS['ka4wp_test_http_response'] = ['response' => ['code' => 200], 'body' => '{}'];
		(new SyncLogHttpAdapter())->request('submit', ['enabled' => 1, 'name' => 'private']);
		SyncLog::write(['request_body' => SyncLog::end_request_capture()]);
		self::assertStringContainsString('"enabled":1', $GLOBALS['wpdb']->rows[1]['request_body']);
		self::assertStringNotContainsString('private', $GLOBALS['wpdb']->rows[1]['request_body']);
		$GLOBALS['ka4wp_test_options']['ka4wp_log_bodies_until'] = time() - 1;
		SyncLog::write(['response_body' => [['enabled' => 1]]]);
		self::assertNull($GLOBALS['wpdb']->rows[2]['response_body']);
	}

	public function testCleanupRunsEvenWhenLoggingIsDisabled(): void
	{
		if (!defined('DAY_IN_SECONDS')) { define('DAY_IN_SECONDS', 86400); }
		$GLOBALS['ka4wp_test_options'] = ['ka4wp_log_enabled' => '0', 'ka4wp_log_schema' => '1', 'ka4wp_log_retention' => 3];
		SyncLog::cleanup();
		self::assertCount(2, $GLOBALS['wpdb']->queries);
		self::assertStringContainsString(gmdate('Y-m-d', time() - 3 * DAY_IN_SECONDS), $GLOBALS['wpdb']->queries[0]);
	}
}
