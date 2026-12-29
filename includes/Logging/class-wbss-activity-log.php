<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Activity_Log {
	const SCHEMA = 'wbss_activity_schema';
	const CRON   = 'wbss_activity_cleanup';

	public static function wbss_init() {
		add_action( 'admin_init', array( __CLASS__, 'wbss_install' ) );
		add_action( 'wbss_activity_backlog', array( __CLASS__, 'wbss_prune' ) );
		add_action( self::CRON, array( __CLASS__, 'wbss_prune' ) );
		add_action( 'wbss_login_signal', array( __CLASS__, 'wbss_login' ) );
		add_action( 'wbss_activity_match', array( __CLASS__, 'wbss_match' ), 10, 3 );
		foreach ( array( 'ip_allowed', 'ip_blocked', 'rate_monitored', 'rate_limited' ) as $event ) {
			add_action(
				'wbss_traffic_control_' . $event,
				static function ( $ip ) use ( $event ) {
					$rate = 0 === strpos( $event, 'rate_' );
					self::wbss_record( $rate ? 'rate_limit' : 'other', $event, $rate ? 'Rate limit' : 'Manual IP rule', explode( '_', $event, 2 )[1], $ip );
				}
			);
		}
	}

	public static function wbss_table() {
		global $wpdb;
		return $wpdb->prefix . 'wbss_activity_log';
	}

	public static function wbss_install() {
		global $wpdb;
		if ( '1' !== get_option( self::SCHEMA ) ) {
			$table   = self::wbss_table();
			$charset = $wpdb->get_charset_collate();
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta(
				"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				logged bigint(20) unsigned NOT NULL,
				expires bigint(20) unsigned NOT NULL,
				category varchar(24) NOT NULL,
				rule_id varchar(100) NOT NULL,
				provider varchar(191) NOT NULL,
				outcome varchar(16) NOT NULL,
				visitor varchar(64) NOT NULL,
				privacy varchar(8) NOT NULL,
				path varchar(255) NOT NULL,
				verb varchar(12) NOT NULL,
				agent varchar(512) NOT NULL,
				PRIMARY KEY  (id),
				KEY logged (logged,id),
				KEY expires (expires),
				KEY category (category,logged),
				KEY outcome (outcome,logged)
			) {$charset};"
			);
			if ( ! wbss_table_exists( $table ) ) {
				return;
			}
			update_option( self::SCHEMA, '1' );
		}
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::CRON );
		}
	}

	public static function wbss_stop() {
		wp_clear_scheduled_hook( self::CRON );
		wp_clear_scheduled_hook( 'wbss_activity_backlog' );
	}

	public static function wbss_prune() {
		global $wpdb;
		$hours = Wbss_Settings::get_privacy_settings()['event_retention_hours'];
		$count = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE expires <= %d OR logged <= %d LIMIT 1000', self::wbss_table(), time(), Wbss_Settings::wbss_event_cutoff( time(), $hours ) ) );
		if ( 1000 === $count && ! wp_next_scheduled( 'wbss_activity_backlog' ) ) {
			wp_schedule_single_event( time() + 30, 'wbss_activity_backlog' );
		}
	}

	public static function wbss_match( $source, $rule, $action ) {
		$actions = array(
			'allow'   => 'allowed',
			'monitor' => 'monitored',
			'block'   => 'blocked',
		);
		if ( ! isset( $actions[ $action ], $rule['id'], $rule['name'] ) ) {
			return;
		}
		$category = 'ai' === $source ? 'ai' : 'other';
		if ( 'search' === $source ) {
			$category = in_array( $rule['group'], array( 'core', 'regional' ), true ) ? 'search' : $rule['group'];
		}
		self::wbss_record( $category, $source . ':' . $rule['id'], $rule['name'], $actions[ $action ], Wbss_Settings::resolve_client_ip() );
	}

	public static function wbss_firewall( $rule, $block, $ip ) {
		$rules = Wbss_Firewall::wbss_rules();
		if ( isset( $rules[ $rule ] ) ) {
			self::wbss_record( 'firewall', 'FW_' . strtoupper( $rule ), $rules[ $rule ][0], $block ? 'blocked' : 'monitored', $ip );
		}
	}

	public static function wbss_login( $signal ) {
		if ( 'honeypot' === $signal ) {
			self::wbss_record( 'honeypot', 'login_trap', 'Login honeypot', 'monitored', Wbss_Settings::resolve_client_ip() );
		} elseif ( 'cooldown' === $signal ) {
			self::wbss_record( 'brute_force', 'login_cooldown', 'Brute force protection', 'blocked', Wbss_Settings::resolve_client_ip() );
		}
	}

	private static function wbss_safe_agent( $server ) {
		if ( ! isset( $server['HTTP_USER_AGENT'] ) || ! is_string( $server['HTTP_USER_AGENT'] ) ) {
			return '';
		}
		$agent = substr( wp_unslash( $server['HTTP_USER_AGENT'] ), 0, 512 );
		$agent = preg_replace( '~https?://\S+~i', '[URL]', $agent );
		if ( preg_match( '~[?=#@%]|cookie|bearer|basic |auth|passw|secret|token|nonce|api.?key|session|credentials|[a-z0-9_-]{32}|\d+\.\d+\.\d+\.\d+|:~i', $agent ) ) {
			$agent = '[redacted]';
		}
		return sanitize_text_field( $agent );
	}

	private static function wbss_record( $category, $rule, $name, $result, $ip ) {
		global $wpdb;
		$server = Wbss_Settings::wbss_sanitized_server();
		$login  = in_array( $category, array( 'brute_force', 'honeypot' ), true );
		if ( ! $login && ( 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) || ( isset( $_POST['wbss_probe'] ) && is_string( $_POST['wbss_probe'] ) && current_user_can( 'manage_options' ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbss_probe'] ) ), 'wbss_probe' ) ) ) ) {
			return;
		}
		$options = Wbss_Settings::get_privacy_settings();
		if ( ! $options['logging_enabled'] || '1' !== get_option( self::SCHEMA ) ) {
			return;
		}
		Wbss_Overview::wbss_track( $result, $category, $rule );
		$mode = $options['ip_storage'];
		$ip   = Wbss_Settings::normalize_ip( $ip );
		if ( '' !== $ip && 'full' !== $mode ) {
			$ip = 'hash' === $mode ? hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ) : wp_privacy_anonymize_ip( $ip );
		}
		$path  = $login ? '' : Wbss_Settings::wbss_request_path( $server );
		$agent = $login ? '' : self::wbss_safe_agent( $server );
		$verb  = isset( $server['REQUEST_METHOD'] ) ? $server['REQUEST_METHOD'] : '';
		if ( ! preg_match( '~^/[a-zA-Z0-9_./-]{0,254}$~D', $path ) || preg_match( '~token|secret|passw|reset|nonce|auth|api.?key|session|credentials|order-pay|order-received|webhook|[a-z0-9_-]{32}|\d+\.\d+\.\d+\.\d+~i', $path ) ) {
			$path = '/[redacted]';
		}
		$now = time();
		$old = $wpdb->suppress_errors();
		$wpdb->insert(
			self::wbss_table(),
			array(
				'logged'   => $now,
				'expires'  => $options['event_retention_hours'] ? $now + $options['event_retention_hours'] * HOUR_IN_SECONDS : PHP_INT_MAX,
				'category' => sanitize_key( $category ),
				'rule_id'  => sanitize_text_field( $rule ),
				'provider' => sanitize_text_field( $name ),
				'outcome'  => $result,
				'visitor'  => $ip,
				'privacy'  => $mode,
				'path'     => $login ? '[login]' : $path,
				'verb'     => in_array( $verb, array( 'GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS' ), true ) ? $verb : 'OTHER',
				'agent'    => $agent,
			)
		);
		$wpdb->suppress_errors( $old );
	}
}
