<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Rate_Limiting_Counter_Store {

	const PRO_API_VERSION = 1;
	const SCHEMA_VERSION  = '1.5.0';
	const SCHEMA_OPTION  = 'wbss_rate_counter_schema';
	const PRUNE_INTERVAL = 86400;

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'ensure_table' ) );
	}

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'wbss_rate_counters';
	}

	public static function ensure_table() {
		if ( get_option( self::SCHEMA_OPTION ) === self::SCHEMA_VERSION ) {
			return;
		}

		global $wpdb;
		$table   = self::table_name();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			ip_key CHAR(64) NOT NULL,
			window_start BIGINT UNSIGNED NOT NULL,
			hit_count INT UNSIGNED NOT NULL DEFAULT 1,
			cooldown_until BIGINT UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (ip_key),
			KEY window_start (window_start)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		if ( wbss_table_exists( $table ) ) {
			update_option( self::SCHEMA_OPTION, self::SCHEMA_VERSION );
		}
	}

	public static function record_hit( $ip, $window_seconds ) {
		global $wpdb;

		$window_seconds = max( 1, absint( $window_seconds ) );
		$table          = self::table_name();
		$ip_key         = hash( 'sha256', $ip );
		$now            = time();
		$cutoff         = $now - $window_seconds;

		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (ip_key, window_start, hit_count) VALUES (%s, %d, 1)
				ON DUPLICATE KEY UPDATE
				hit_count = IF(window_start <= %d, 1, hit_count + 1),
				window_start = IF(window_start <= %d, %d, window_start)',
				$table,
				$ip_key,
				$now,
				$cutoff,
				$cutoff,
				$now
			)
		);

		if ( 1 === wp_rand( 1, 512 ) ) {
			self::prune();
		}

		return max( 1, self::wbss_hit_count( $ip_key ) );
	}

	public static function record_advanced_hit( $ip, $bucket, $window_seconds, $max_requests, $burst, $cooldown_seconds ) {
		if ( ! is_string( $ip ) || ! filter_var( $ip, FILTER_VALIDATE_IP ) || ! is_string( $bucket ) || ! preg_match( '/^[a-z0-9:_-]{1,64}$/D', $bucket ) ) {
			return new WP_Error( 'invalid_counter_key', __( 'The rate-limit counter key is invalid.', 'webfydev-botsentry-security' ) );
		}
		if ( ! is_int( $window_seconds ) || $window_seconds < 10 || $window_seconds > 3600 || ! is_int( $max_requests ) || $max_requests < 10 || $max_requests > 100000 || ! is_int( $burst ) || $burst < 0 || $burst > 10000 || ! is_int( $cooldown_seconds ) || $cooldown_seconds < 0 || $cooldown_seconds > DAY_IN_SECONDS ) {
			return new WP_Error( 'invalid_counter_limits', __( 'The rate-limit counter values are invalid.', 'webfydev-botsentry-security' ) );
		}

		global $wpdb;
		$table          = self::table_name();
		$ip_key         = hash_hmac( 'sha256', $ip . "\0" . $bucket, wp_salt( 'auth' ) );
		$now            = time();
		$cutoff         = $now - $window_seconds;
		$query_result   = $wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (ip_key, window_start, hit_count, cooldown_until) VALUES (%s, %d, 1, 0)
				ON DUPLICATE KEY UPDATE
				hit_count = IF(cooldown_until > %d, hit_count, IF(cooldown_until > 0 OR window_start <= %d, 1, hit_count + 1)),
				window_start = IF(cooldown_until > %d, window_start, IF(cooldown_until > 0 OR window_start <= %d, %d, window_start)),
				cooldown_until = IF(cooldown_until > %d, cooldown_until, 0)',
				$table,
				$ip_key,
				$now,
				$now,
				$cutoff,
				$now,
				$cutoff,
				$now,
				$now
			)
		);
		if ( false === $query_result ) {
			return new WP_Error( 'counter_write_failed', __( 'The advanced rate-limit counter could not be updated.', 'webfydev-botsentry-security' ) );
		}

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT window_start, hit_count, cooldown_until FROM %i WHERE ip_key = %s',
				$table,
				$ip_key
			),
			ARRAY_A
		);
		if ( ! is_array( $row ) || ! isset( $row['window_start'], $row['hit_count'], $row['cooldown_until'] ) ) {
			return new WP_Error( 'counter_read_failed', __( 'The advanced rate-limit counter could not be read.', 'webfydev-botsentry-security' ) );
		}

		$count          = (int) $row['hit_count'];
		$window_start   = (int) $row['window_start'];
		$cooldown_until = (int) $row['cooldown_until'];
		$threshold      = $max_requests + $burst;
		if ( $count > $threshold && $cooldown_seconds > 0 && $cooldown_until <= $now ) {
			$cooldown_until = $now + $cooldown_seconds;
			$updated        = $wpdb->query(
				$wpdb->prepare(
					'UPDATE %i SET cooldown_until = %d WHERE ip_key = %s AND cooldown_until <= %d AND hit_count > %d',
					$table,
					$cooldown_until,
					$ip_key,
					$now,
					$threshold
				)
			);
			if ( false === $updated ) {
				return new WP_Error( 'counter_cooldown_failed', __( 'The advanced rate-limit cooldown could not be started.', 'webfydev-botsentry-security' ) );
			}
			$stored_cooldown = $wpdb->get_var( $wpdb->prepare( 'SELECT cooldown_until FROM %i WHERE ip_key = %s', $table, $ip_key ) );
			if ( null === $stored_cooldown ) {
				return new WP_Error( 'counter_read_failed', __( 'The advanced rate-limit cooldown could not be confirmed.', 'webfydev-botsentry-security' ) );
			}
			$cooldown_until = (int) $stored_cooldown;
		}

		if ( 1 === wp_rand( 1, 512 ) ) {
			self::prune();
		}

		$limited = $count > $threshold || $cooldown_until > $now;
		$retry   = $cooldown_until > $now ? $cooldown_until - $now : max( 1, $window_start + $window_seconds - $now );
		return array(
			'count'          => $count,
			'limited'        => $limited,
			'cooldown_until' => $cooldown_until,
			'retry_after'    => $retry,
		);
	}

	public static function wbss_hit_count( $ip_key ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT hit_count FROM %i WHERE ip_key = %s', self::table_name(), $ip_key ) );
	}

	public static function prune() {
		global $wpdb;
		$table = self::table_name();
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE window_start < %d', $table, time() - self::PRUNE_INTERVAL ) );
	}
}
