<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Xmlrpc_Controls {

	public static function restricted_method_prefixes() {
		return array( 'wp.', 'metaWeblog.', 'mt.', 'blogger.', 'mux.', 'timyx.' );
	}

	public static function init() {
		add_filter( 'xmlrpc_methods', array( __CLASS__, 'filter_methods' ), 5 );
		add_action( 'init', array( __CLASS__, 'remove_outbound_pings' ), 5 );
	}

	public static function filter_methods( $methods ) {
		$settings = Wbss_Hardening_Settings::get_xmlrpc_settings();

		if ( empty( $settings['restrict_methods'] ) && empty( $settings['disable_pingbacks'] ) ) {
			return $methods;
		}

		if ( ! is_array( $methods ) ) {
			return $methods;
		}

		foreach ( $methods as $name => $callback ) {
			if ( ! is_string( $name ) ) {
				continue;
			}

			if ( ! empty( $settings['restrict_methods'] ) && self::starts_with_any( $name, self::restricted_method_prefixes() ) ) {
				unset( $methods[ $name ] );
				continue;
			}

			if ( ! empty( $settings['disable_pingbacks'] ) && 0 === strpos( $name, 'pingback.' ) ) {
				unset( $methods[ $name ] );
			}
		}

		return $methods;
	}

	public static function remove_outbound_pings() {
		$settings = Wbss_Hardening_Settings::get_xmlrpc_settings();

		if ( empty( $settings['disable_pingbacks'] ) ) {
			return;
		}

		remove_action( 'do_pings', 'do_all_pings' );
	}

	public static function count_active_controls() {
		$settings = self::active_settings();
		$count    = 0;

		if ( ! empty( $settings['restrict_methods'] ) ) {
			++$count;
		}

		if ( ! empty( $settings['disable_pingbacks'] ) ) {
			++$count;
		}

		return $count;
	}

	private static function active_settings() {
		return Wbss_Hardening_Settings::get_xmlrpc_settings();
	}

	private static function starts_with_any( $subject, $prefixes ) {
		foreach ( $prefixes as $prefix ) {
			if ( 0 === strpos( $subject, $prefix ) ) {
				return true;
			}
		}

		return false;
	}
}
