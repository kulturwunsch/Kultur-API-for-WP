<?php

namespace KA4WP;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Bounded, private log for synchronization and connection checks.
 *
 * @since 2.0.0
 */
class SyncLog {
	private const TABLE_VERSION = '1';
	private const MAX_BODY = 16384;
	private static $requestCapture = null;

	public static function install(): void {
		if (get_option('ka4wp_log_schema') === self::TABLE_VERSION) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = $wpdb->prefix . 'ka4wp_logs';
		$charset = $wpdb->get_charset_collate();
		dbDelta("CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			endpoint varchar(100) NOT NULL,
			adapter varchar(100) NOT NULL,
			method varchar(10) NOT NULL,
			source varchar(20) NOT NULL,
			http_status smallint NULL,
			duration_ms int unsigned NULL,
			result varchar(30) NOT NULL,
			detail varchar(100) NOT NULL,
			request_body longtext NULL,
			response_body longtext NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) $charset;");
		if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
			update_option('ka4wp_log_schema', self::TABLE_VERSION, false);
		} else {
			self::report_failure();
		}
	}

	public static function enabled(): bool {
		return get_option('ka4wp_log_enabled', '0') === '1';
	}

	public static function retention(): int {
		return max(1, min(365, (int) get_option('ka4wp_log_retention', 30)));
	}

	public static function body_enabled(): bool {
		return self::enabled() && defined('WP_DEBUG') && WP_DEBUG
			&& get_option('ka4wp_log_bodies', '0') === '1'
			&& (int) get_option('ka4wp_log_bodies_until', 0) > time();
	}

	public static function begin_request_capture(string $adapter, string $endpoint): void {
		self::$requestCapture = self::body_enabled()
			? ['adapter' => $adapter, 'endpoint' => $endpoint, 'body' => null] : null;
	}

	public static function capture_request(string $adapter, string $endpoint, $body): void {
		if (self::$requestCapture !== null && self::$requestCapture['adapter'] === $adapter
			&& self::$requestCapture['endpoint'] === $endpoint && $body !== null) {
			self::$requestCapture['body'] = is_string($body) ? $body : '[unsupported format; omitted]';
		}
	}

	public static function end_request_capture(): ?string {
		$body = self::$requestCapture['body'] ?? null;
		self::$requestCapture = null;
		return $body;
	}

	/**
	 * Only explicitly known, non-sensitive boolean flags are kept.
	 * All other values and keys are omitted from persisted diagnostic data.
	 */
	public static function body($value): string {
		if (is_string($value)) {
			$value = json_decode($value, true);
			if (json_last_error() !== JSON_ERROR_NONE) {
				return '[unsupported format; omitted]';
			}
		}
		if (!is_array($value)) {
			return '[unsupported format; omitted]';
		}
		$remaining = 1000;
		$filtered = self::filter_body($value, 0, $remaining);
		$json = wp_json_encode($filtered);
		if (!is_string($json)) {
			return '[encoding failed; omitted]';
		}
		if (strlen($json) > self::MAX_BODY) {
			return substr($json, 0, self::MAX_BODY) . "\n[truncated]";
		}
		return $json;
	}

	private static function filter_body(array $value, int $depth, int &$remaining): array {
		if ($depth >= 8) {
			return ['[depth limit]'];
		}
		$result = [];
		$count = 0;
		foreach ($value as $key => $item) {
			if (++$count > 200 || --$remaining < 0) {
				$result[] = '[truncated]';
				break;
			}
			if (is_int($key) && is_array($item)) {
				$result[] = self::filter_body($item, $depth + 1, $remaining);
			} elseif (is_string($key) && in_array($key, ['enabled', 'organizer', 'socialpartner', 'otherpartner'], true)
				&& in_array($item, [true, false, 0, 1, '0', '1'], true)) {
				$result[$key] = $item;
			} else {
				$result[] = '[redacted]';
			}
		}
		return $result;
	}

	/**
	 * @param array<string, mixed> $entry Safe metadata and optional bodies to sanitize.
	 */
	public static function write(array $entry): void {
		if (!self::enabled()) {
			return;
		}
		global $wpdb;
		$data = [
			'created_at' => gmdate('Y-m-d H:i:s'),
			'endpoint' => substr((string) ($entry['endpoint'] ?? ''), 0, 100),
			'adapter' => substr((string) ($entry['adapter'] ?? ''), 0, 100),
			'method' => substr((string) ($entry['method'] ?? ''), 0, 10),
			'source' => substr((string) ($entry['source'] ?? 'unknown'), 0, 20),
			'http_status' => $entry['http_status'] ?? null,
			'duration_ms' => $entry['duration_ms'] ?? null,
			'result' => (string) ($entry['result'] ?? 'failed'),
			'detail' => substr((string) ($entry['detail'] ?? ''), 0, 100),
			'request_body' => null,
			'response_body' => null,
		];
		if (self::body_enabled()) {
			foreach (['request_body', 'response_body'] as $key) {
				if (array_key_exists($key, $entry) && $entry[$key] !== null) {
					$data[$key] = self::body($entry[$key]);
				}
			}
		}
		if ($wpdb->insert($wpdb->prefix . 'ka4wp_logs', $data) === false) {
			self::report_failure();
		} elseif (!empty($wpdb->insert_id) && (int) $wpdb->insert_id % 100 === 0) {
			self::cleanup();
		}
	}

	/** @param array<string, mixed>|\WP_Error $response */
	public static function capture_response(array &$entry, $response, float $start): void {
		$entry['duration_ms'] = (int) round((microtime(true) - $start) * 1000);
		if (is_wp_error($response)) {
			$data = $response->get_error_data();
			if (is_array($data) && isset($data['code'])) {
				$entry['http_status'] = (int) $data['code'];
				$entry['response_body'] = $data['body'] ?? null;
				$entry['detail'] = 'http_error';
			} else {
				$code = $response->get_error_code();
				$entry['detail'] = in_array($code, ['ka4wp_not_configured', 'ka4wp_unknown_endpoint'], true) ? $code : 'request_error';
			}
			return;
		}
		$entry['http_status'] = isset($response['code']) ? (int) $response['code'] : null;
		$entry['response_body'] = $response['body'] ?? null;
	}

	public static function cleanup(): void {
		if (get_option('ka4wp_log_schema') !== self::TABLE_VERSION) {
			return;
		}
		global $wpdb;
		$table = $wpdb->prefix . 'ka4wp_logs';
		$expiry = gmdate('Y-m-d H:i:s', time() - self::retention() * DAY_IN_SECONDS);
		$bodyExpiry = gmdate('Y-m-d H:i:s', time() - min(7, self::retention()) * DAY_IN_SECONDS);
		$deleted = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE created_at < %s", $expiry));
		$cleared = $wpdb->query($wpdb->prepare("UPDATE $table SET request_body = NULL, response_body = NULL WHERE created_at < %s AND (request_body IS NOT NULL OR response_body IS NOT NULL)", $bodyExpiry));
		$count = $wpdb->get_var("SELECT COUNT(*) FROM $table");
		$pruned = $count !== null && (int) $count > 1000
			? $wpdb->query($wpdb->prepare("DELETE FROM $table ORDER BY id ASC LIMIT %d", (int) $count - 1000))
			: 0;
		if ($deleted === false || $cleared === false || $count === null || $pruned === false) {
			self::report_failure();
		}
	}

	public static function report_failure(): void {
		error_log('[KA4WP] Synchronization logging or cleanup failed.');
		update_option('ka4wp_log_error', '1', false);
	}
}
