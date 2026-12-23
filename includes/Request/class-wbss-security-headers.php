<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Security_Headers {

	public static function tracked_headers() {
		return array( 'X-Content-Type-Options', 'Referrer-Policy', 'X-Frame-Options' );
	}

	public static function init() {
		add_action( 'send_headers', array( __CLASS__, 'send_security_headers' ) );
	}

	public static function send_security_headers() {
		if ( function_exists( 'headers_sent' ) && headers_sent() ) {
			return;
		}

		$settings = Wbss_Hardening_Settings::get_headers_settings();

		if ( ! empty( $settings['nosniff'] ) && ! self::header_exists( 'X-Content-Type-Options' ) ) {
			header( 'X-Content-Type-Options: nosniff' );
		}

		if ( ! empty( $settings['referrer_policy'] ) && ! self::header_exists( 'Referrer-Policy' ) ) {
			header( 'Referrer-Policy: ' . $settings['referrer_policy'] );
		}

		if ( ! empty( $settings['frame_options'] ) && ! self::header_exists( 'X-Frame-Options' ) ) {
			header( 'X-Frame-Options: ' . $settings['frame_options'] );
		}
	}

	public static function header_exists( $name ) {
		if ( ! function_exists( 'headers_list' ) ) {
			return false;
		}

		$name = strtolower( (string) $name );

		foreach ( headers_list() as $line ) {
			$parts = explode( ':', $line, 2 );
			if ( strtolower( trim( $parts[0] ) ) === $name ) {
				return true;
			}
		}

		return false;
	}

	public static function count_active_headers() {
		$settings = Wbss_Hardening_Settings::get_headers_settings();
		$count    = 0;

		if ( ! empty( $settings['nosniff'] ) ) {
			++$count;
		}

		if ( ! empty( $settings['referrer_policy'] ) ) {
			++$count;
		}

		if ( ! empty( $settings['frame_options'] ) ) {
			++$count;
		}

		return $count;
	}
}
