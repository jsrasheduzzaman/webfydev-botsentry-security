<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Traffic_Control_Enforcement {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_enforce_request' ), -2 );
	}

	public static function maybe_enforce_request() {
		if ( self::is_exempt_request() ) {
			return;
		}

		$ip = self::get_client_ip();
		if ( '' === $ip ) {
			return;
		}

		Wbss_Overview::wbss_track();
		if ( Wbss_Ip_Rules::is_listed( 'allow', $ip ) ) {
			do_action( 'wbss_traffic_control_ip_allowed', $ip, 'manual_allow_list' );
			return;
		}

		if ( Wbss_Ip_Rules::is_listed( 'block', $ip ) ) {
			do_action( 'wbss_traffic_control_ip_blocked', $ip, 'manual_block_list' );
			self::send_ip_block_response();
		}

		$settings = Wbss_Rate_Limiting_Settings::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$count = Wbss_Rate_Limiting_Counter_Store::record_hit( $ip, $settings['window_seconds'] );
		if ( $count > $settings['max_requests'] && 'monitor' === $settings['mode'] ) {
			do_action( 'wbss_traffic_control_rate_monitored', $ip );
		}
		if ( $count > $settings['max_requests'] && 'enforce' === $settings['mode'] ) {
			do_action( 'wbss_traffic_control_rate_limited', $ip, $count, 'rate_limit_enforced' );
			self::send_rate_limit_response( $settings );
		}
	}

	private static function is_exempt_request() {
		if ( 'cli' === PHP_SAPI ) {
			return true;
		}
		if ( is_admin() ) {
			return true;
		}
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return true;
		}
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return true;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}
		if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
			return true;
		}

		if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return true;
		}

		return false;
	}

	private static function get_client_ip() {
		if ( class_exists( 'Wbss_Settings' ) ) {
			return Wbss_Settings::resolve_client_ip();
		}

		if ( ! isset( $_SERVER['REMOTE_ADDR'] ) || ! is_string( $_SERVER['REMOTE_ADDR'] ) ) {
			return '';
		}

		$ip = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
		$ip = strtok( $ip, '%' );
		$ip = strtolower( $ip );

		if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$binary = @inet_pton( $ip );
			if ( false !== $binary ) {
				$ip = inet_ntop( $binary );
			}
		}

		return $ip;
	}

	private static function send_ip_block_response() {
		status_header( 403 );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Wbss-Ip: blocked' );
		header( 'Content-Type: text/plain; charset=UTF-8' );

		echo "403 Forbidden\n\nThis request was blocked by a BotSentry manual IP rule.\n";
		exit;
	}

	private static function send_rate_limit_response( $settings ) {
		status_header( 429 );
		header( 'Retry-After: ' . absint( $settings['window_seconds'] ) );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Wbss-Rate-Limit: blocked' );
		header( 'Content-Type: text/plain; charset=UTF-8' );

		echo "429 Too Many Requests\n\nThis request was rate limited by BotSentry.\n";
		exit;
	}
}