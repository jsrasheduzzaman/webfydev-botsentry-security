<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Login_Guard {
	const BRUTE  = 'wbss_brute_force';
	const TRAP   = 'wbss_login_honeypot';
	const LIMITS = array(
		'attempts' => array( 5, 10, 15, 20 ),
		'window'   => array( 10, 5, 15, 30 ),
		'cooldown' => array( 15, 5, 10, 30, 60 ),
	);

	public static function wbss_init() {
		if ( is_multisite() ) {
			return;
		}
		add_filter( 'authenticate', array( __CLASS__, 'wbss_check' ), 100, 3 );
		add_action( 'login_form', array( __CLASS__, 'wbss_field' ) );
		add_action( 'woocommerce_login_form', array( __CLASS__, 'wbss_field' ) );
		add_filter(
			'login_form_middle',
			static function ( $html ) {
				ob_start();
				self::wbss_field();
				return $html . ob_get_clean();
			}
		);
	}

	public static function wbss_field() {
		if ( ! empty( get_option( self::TRAP )['enabled'] ) ) {
			echo '<div hidden aria-hidden="true"><input type="text" name="wbss_extra_field" tabindex="-1" autocomplete="off" data-1p-ignore data-lpignore="true"></div>';
			wp_nonce_field( 'wbss_trap', 'wbss_trap_nonce', false );
		}
	}

	private static function wbss_error() {
		return new WP_Error( 'wbss_signin', __( 'Sign-in failed. Check your credentials or try again later.', 'webfydev-botsentry-security' ) );
	}

	public static function wbss_check( $user, $login, $password ) {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) || '' === $login || '' === $password || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || wp_doing_cron() ) {
			return $user;
		}
		if ( 'wp-login.php' !== ( $GLOBALS['pagenow'] ?? '' ) && ! isset( $_POST['log'], $_POST['pwd'] ) && ! isset( $_POST['woocommerce-login-nonce'] ) ) {
			return $user;
		}
		$trap = get_option( self::TRAP, array() );
		if ( ! empty( $trap['enabled'] ) && isset( $_POST['wbss_extra_field'] ) && is_string( $_POST['wbss_extra_field'] ) && '' !== sanitize_text_field( wp_unslash( $_POST['wbss_extra_field'] ) ) && wp_verify_nonce( Wbss_Two_Factor::wbss_input( $_POST, 'wbss_trap_nonce' ), 'wbss_trap' ) ) {
			do_action( 'wbss_login_signal', 'honeypot' );
		}
		$failed = is_wp_error( $user ) && in_array( $user->get_error_code(), array( 'invalid_username', 'invalid_email', 'incorrect_password', 'authentication_failed' ), true );
		$guard  = get_option( self::BRUTE, array() );
		if ( ! empty( $guard['enabled'] ) && ( $failed || $user instanceof WP_User ) && self::wbss_limited( $guard, $failed ) ) {
			return self::wbss_error();
		}
		return $failed && ! empty( $trap['generic'] ) ? self::wbss_error() : $user;
	}

	private static function wbss_limited( $guard, $failed ) {
		global $wpdb;
		$ip = Wbss_Settings::resolve_client_ip();
		if ( '' === $ip || ! get_option( Wbss_Rate_Limiting_Counter_Store::SCHEMA_OPTION ) ) {
			return false;
		}
		$table = Wbss_Rate_Limiting_Counter_Store::table_name();
		$key   = hash_hmac( 'sha256', 'login:' . $guard['revision'] . ':' . $ip, wp_salt( 'auth' ) );
		$now   = time();
		$limit = $guard['attempts'];
		$until = $wpdb->get_var( $wpdb->prepare( 'SELECT window_start FROM %i WHERE ip_key = %s AND hit_count >= %d', $table, $key, $limit ) );
		if ( (int) $until > $now ) {
			return true;
		}
		if ( ! $failed ) {
			return false;
		}
		$end = $now + MINUTE_IN_SECONDS * $guard['window'];
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (ip_key, window_start, hit_count) VALUES (%s, %d, 1)
				ON DUPLICATE KEY UPDATE
				hit_count = IF(window_start <= %d, 1, hit_count + 1),
				window_start = CASE WHEN hit_count = 1 THEN %d WHEN hit_count = %d THEN %d ELSE window_start END',
				$table,
				$key,
				$end,
				$now,
				$end,
				$limit,
				$now + MINUTE_IN_SECONDS * $guard['cooldown']
			)
		);
		$count = Wbss_Rate_Limiting_Counter_Store::wbss_hit_count( $key );
		if ( $count === $limit ) {
			do_action( 'wbss_login_signal', 'cooldown' );
		}
		if ( 1 === wp_rand( 1, 512 ) ) {
			Wbss_Rate_Limiting_Counter_Store::prune();
		}
		return $count >= $limit;
	}
}
