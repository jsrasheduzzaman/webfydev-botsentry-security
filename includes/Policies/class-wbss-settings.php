<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Settings {

	const OPTION_GENERAL  = 'wbss_settings_general';
	const OPTION_PRIVACY  = 'wbss_settings_privacy';
	const OPTION_ADVANCED = 'wbss_settings_advanced';

	public static function get_general_defaults() {
		return array(
			'enabled'      => true,
			'default_mode' => 'recommended',
			'show_notices' => true,
		);
	}

	public static function get_privacy_defaults() {
		return array(
			'logging_enabled'          => true,
			'event_retention_hours'    => 24,
			'aggregate_retention_days' => 30,
			'ip_storage'               => 'masked',
		);
	}

	public static function get_advanced_defaults() {
		return array(
			'trusted_proxy_enabled' => false,
			'trusted_proxy_header'  => 'x_forwarded_for',
			'trusted_proxies'       => '',
			'debug_logging'         => false,
		);
	}

	public static function get_trusted_proxy_headers() {
		return array(
			'x_forwarded_for'  => 'X-Forwarded-For',
			'cf_connecting_ip' => 'CF-Connecting-IP',
			'x_real_ip'        => 'X-Real-IP',
		);
	}

	public static function get_default_modes() {
		return array(
			'recommended' => __( 'Recommended — decide per signal', 'webfydev-botsentry-security' ),
			'monitor'     => __( 'Monitor only — never block, always record', 'webfydev-botsentry-security' ),
			'strict'      => __( 'Strict — block uncertain activity', 'webfydev-botsentry-security' ),
		);
	}

	public static function get_event_retention_options() {
		return array(
			1  => __( '1 hour — minimal footprint', 'webfydev-botsentry-security' ),
			24 => __( '24 hours — Free edition limit', 'webfydev-botsentry-security' ),
		);
	}

	public static function get_aggregate_retention_options() {
		return array(
			7  => __( '7 days', 'webfydev-botsentry-security' ),
			30 => __( '30 days', 'webfydev-botsentry-security' ),
		);
	}

	public static function get_ip_storage_options() {
		return array(
			'masked' => __( 'Masked IP — privacy-conscious default', 'webfydev-botsentry-security' ),
			'full'   => __( 'Full IP — admin-only visibility, weaker privacy', 'webfydev-botsentry-security' ),
			'hash'   => __( 'Privacy-preserving hash — no recoverable IP', 'webfydev-botsentry-security' ),
		);
	}

	public static function get_general_settings() {
		$stored = get_option( self::OPTION_GENERAL, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$defaults = self::get_general_defaults();
		$modes    = array_keys( self::get_default_modes() );

		$default_mode = isset( $stored['default_mode'] ) && is_string( $stored['default_mode'] ) ? $stored['default_mode'] : $defaults['default_mode'];
		if ( ! in_array( $default_mode, $modes, true ) ) {
			$default_mode = $defaults['default_mode'];
		}

		return array(
			'enabled'      => array_key_exists( 'enabled', $stored ) ? ! empty( $stored['enabled'] ) : $defaults['enabled'],
			'default_mode' => $default_mode,
			'show_notices' => array_key_exists( 'show_notices', $stored ) ? ! empty( $stored['show_notices'] ) : $defaults['show_notices'],
		);
	}

	public static function sanitize_general_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		$modes = array_keys( self::get_default_modes() );

		$default_mode = isset( $input['default_mode'] ) && is_string( $input['default_mode'] ) ? $input['default_mode'] : 'recommended';
		if ( ! in_array( $default_mode, $modes, true ) ) {
			$default_mode = 'recommended';
		}

		return array(
			'enabled'      => ! empty( $input['enabled'] ),
			'default_mode' => $default_mode,
			'show_notices' => ! empty( $input['show_notices'] ),
		);
	}

	public static function save_general_settings( $settings ) {
		update_option( self::OPTION_GENERAL, self::sanitize_general_settings( $settings ) );
		return self::get_general_settings();
	}

	public static function get_privacy_settings() {
		$stored = get_option( self::OPTION_PRIVACY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$defaults          = self::get_privacy_defaults();
		$event_options     = array_map( 'strval', array_keys( self::get_event_retention_options() ) );
		$aggregate_options = array_map( 'strval', array_keys( self::get_aggregate_retention_options() ) );
		$ip_options        = array_keys( self::get_ip_storage_options() );

		$event_retention = isset( $stored['event_retention_hours'] ) ? (string) absint( $stored['event_retention_hours'] ) : (string) $defaults['event_retention_hours'];
		if ( ! in_array( $event_retention, $event_options, true ) ) {
			$event_retention = (string) $defaults['event_retention_hours'];
		}

		$aggregate_retention = isset( $stored['aggregate_retention_days'] ) ? (string) absint( $stored['aggregate_retention_days'] ) : (string) $defaults['aggregate_retention_days'];
		if ( ! in_array( $aggregate_retention, $aggregate_options, true ) ) {
			$aggregate_retention = (string) $defaults['aggregate_retention_days'];
		}

		$ip_storage = isset( $stored['ip_storage'] ) && is_string( $stored['ip_storage'] ) ? $stored['ip_storage'] : $defaults['ip_storage'];
		if ( ! in_array( $ip_storage, $ip_options, true ) ) {
			$ip_storage = $defaults['ip_storage'];
		}

		return array(
			'logging_enabled'          => array_key_exists( 'logging_enabled', $stored ) ? ! empty( $stored['logging_enabled'] ) : $defaults['logging_enabled'],
			'event_retention_hours'    => (int) $event_retention,
			'aggregate_retention_days' => (int) $aggregate_retention,
			'ip_storage'               => $ip_storage,
		);
	}

	public static function sanitize_privacy_settings( $input ) {
		$input             = is_array( $input ) ? $input : array();
		$event_options     = array_map( 'strval', array_keys( self::get_event_retention_options() ) );
		$aggregate_options = array_map( 'strval', array_keys( self::get_aggregate_retention_options() ) );
		$ip_options        = array_keys( self::get_ip_storage_options() );

		$event_retention = isset( $input['event_retention_hours'] ) ? (string) absint( $input['event_retention_hours'] ) : '24';
		if ( ! in_array( $event_retention, $event_options, true ) ) {
			$event_retention = '24';
		}

		$aggregate_retention = isset( $input['aggregate_retention_days'] ) ? (string) absint( $input['aggregate_retention_days'] ) : '30';
		if ( ! in_array( $aggregate_retention, $aggregate_options, true ) ) {
			$aggregate_retention = '30';
		}

		$ip_storage = isset( $input['ip_storage'] ) && is_string( $input['ip_storage'] ) ? $input['ip_storage'] : 'masked';
		if ( ! in_array( $ip_storage, $ip_options, true ) ) {
			$ip_storage = 'masked';
		}

		return array(
			'logging_enabled'          => ! empty( $input['logging_enabled'] ),
			'event_retention_hours'    => (int) $event_retention,
			'aggregate_retention_days' => (int) $aggregate_retention,
			'ip_storage'               => $ip_storage,
		);
	}

	public static function save_privacy_settings( $settings ) {
		update_option( self::OPTION_PRIVACY, self::sanitize_privacy_settings( $settings ) );
		return self::get_privacy_settings();
	}

	public static function reset_general() {
		delete_option( self::OPTION_GENERAL );
		return self::get_general_settings();
	}

	public static function reset_privacy() {
		delete_option( self::OPTION_PRIVACY );
		return self::get_privacy_settings();
	}

	public static function get_advanced_settings() {
		$stored = get_option( self::OPTION_ADVANCED, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$defaults = self::get_advanced_defaults();
		$headers  = array_keys( self::get_trusted_proxy_headers() );

		$header = isset( $stored['trusted_proxy_header'] ) && is_string( $stored['trusted_proxy_header'] ) ? $stored['trusted_proxy_header'] : $defaults['trusted_proxy_header'];
		if ( ! in_array( $header, $headers, true ) ) {
			$header = $defaults['trusted_proxy_header'];
		}

		$proxies = isset( $stored['trusted_proxies'] ) && is_string( $stored['trusted_proxies'] ) ? self::sanitize_trusted_proxies( $stored['trusted_proxies'] ) : $defaults['trusted_proxies'];

		return array(
			'trusted_proxy_enabled' => array_key_exists( 'trusted_proxy_enabled', $stored ) ? ! empty( $stored['trusted_proxy_enabled'] ) : $defaults['trusted_proxy_enabled'],
			'trusted_proxy_header'  => $header,
			'trusted_proxies'       => $proxies,
			'debug_logging'         => array_key_exists( 'debug_logging', $stored ) ? ! empty( $stored['debug_logging'] ) : $defaults['debug_logging'],
		);
	}

	public static function sanitize_advanced_settings( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$headers = array_keys( self::get_trusted_proxy_headers() );

		$header = isset( $input['trusted_proxy_header'] ) && is_string( $input['trusted_proxy_header'] ) ? sanitize_key( $input['trusted_proxy_header'] ) : 'x_forwarded_for';
		if ( ! in_array( $header, $headers, true ) ) {
			$header = 'x_forwarded_for';
		}

		$raw_proxies = isset( $input['trusted_proxies'] ) && is_string( $input['trusted_proxies'] ) ? $input['trusted_proxies'] : '';

		return array(
			'trusted_proxy_enabled' => ! empty( $input['trusted_proxy_enabled'] ),
			'trusted_proxy_header'  => $header,
			'trusted_proxies'       => self::sanitize_trusted_proxies( $raw_proxies ),
			'debug_logging'         => ! empty( $input['debug_logging'] ),
		);
	}

	public static function sanitize_trusted_proxies( $raw ) {
		$parts = preg_split( '/[\r\n,]+/', (string) $raw );
		if ( ! is_array( $parts ) ) {
			return '';
		}

		$valid = array();
		foreach ( $parts as $part ) {
			$ip = self::normalize_ip( $part );
			if ( '' !== $ip ) {
				$valid[] = $ip;
			}
			if ( count( $valid ) >= 50 ) {
				break;
			}
		}

		$valid = array_values( array_unique( $valid ) );

		return implode( "\n", $valid );
	}

	public static function save_advanced_settings( $settings ) {
		update_option( self::OPTION_ADVANCED, self::sanitize_advanced_settings( $settings ) );
		return self::get_advanced_settings();
	}

	public static function reset_advanced() {
		delete_option( self::OPTION_ADVANCED );
		return self::get_advanced_settings();
	}

	public static function reset_all() {
		self::reset_general();
		self::reset_privacy();
		self::reset_advanced();

		return array(
			'general'  => self::get_general_settings(),
			'privacy'  => self::get_privacy_settings(),
			'advanced' => self::get_advanced_settings(),
		);
	}

	public static function normalize_ip( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$ip = trim( sanitize_text_field( $value ) );
		$ip = strtok( $ip, '%' );
		$ip = strtolower( (string) $ip );

		if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return '';
		}

		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$binary = inet_pton( $ip );
			if ( false !== $binary ) {
				$ip = inet_ntop( $binary );
			}
		}

		return is_string( $ip ) ? $ip : '';
	}

	public static function wbss_request_path( $server, $allow_query = true ) {
		if ( ! isset( $server['REQUEST_URI'] ) || ! is_string( $server['REQUEST_URI'] ) ) {
			return '';
		}
		$parts = explode( '?', wp_unslash( $server['REQUEST_URI'] ), 2 );
		if ( ! $allow_query && isset( $parts[1] ) ) {
			return '';
		}
		$path = $parts[0];
		if ( 0 !== strpos( $path, '/' ) || 0 === strpos( $path, '//' ) || preg_match( '/[\x00-\x20\x7f#]|%(?![a-f0-9]{2})/i', $path ) || false !== strpos( $path, '\\' ) ) {
			return '';
		}
		return $path;
	}

	public static function wbss_sanitized_server() {
		$server = array();
		foreach ( array( 'REQUEST_METHOD', 'REQUEST_URI', 'SCRIPT_NAME', 'HTTP_USER_AGENT' ) as $key ) {
			if ( isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) ) {
				$server[ $key ] = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
			}
		}
		return $server;
	}

	public static function resolve_client_ip() {
		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] )
			? self::normalize_ip( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) )
			: '';

		if ( '' === $remote_addr ) {
			return '';
		}

		$advanced = self::get_advanced_settings();
		if ( empty( $advanced['trusted_proxy_enabled'] ) || '' === $advanced['trusted_proxies'] ) {
			return $remote_addr;
		}

		$trusted_list = explode( "\n", $advanced['trusted_proxies'] );
		if ( ! in_array( $remote_addr, $trusted_list, true ) ) {
			return $remote_addr;
		}

		$header_map = array(
			'x_forwarded_for'  => 'HTTP_X_FORWARDED_FOR',
			'cf_connecting_ip' => 'HTTP_CF_CONNECTING_IP',
			'x_real_ip'        => 'HTTP_X_REAL_IP',
		);
		$server_key = isset( $header_map[ $advanced['trusted_proxy_header'] ] ) ? $header_map[ $advanced['trusted_proxy_header'] ] : 'HTTP_X_FORWARDED_FOR';

		if ( empty( $_SERVER[ $server_key ] ) || ! is_string( $_SERVER[ $server_key ] ) ) {
			return $remote_addr;
		}

		$raw_header = sanitize_text_field( wp_unslash( $_SERVER[ $server_key ] ) );
		$candidates = array_reverse( explode( ',', $raw_header ) );

		foreach ( $candidates as $candidate ) {
			$ip = self::normalize_ip( $candidate );
			if ( '' !== $ip && ! in_array( $ip, $trusted_list, true ) ) {
				return $ip;
			}
		}

		return $remote_addr;
	}

	public static function debug_log( $event, $context = array() ) {
		$advanced = self::get_advanced_settings();
		if ( empty( $advanced['debug_logging'] ) ) {
			return;
		}

		$sensitive = array( 'password', 'pass', 'token', 'cookie', 'authorization', 'secret', 'nonce', 'key', 'auth' );
		$clean     = array();
		if ( is_array( $context ) ) {
			foreach ( $context as $k => $v ) {
				$lower  = strtolower( (string) $k );
				$redact = false;
				foreach ( $sensitive as $needle ) {
					if ( false !== strpos( $lower, $needle ) ) {
						$redact = true;
						break;
					}
				}
				$clean[ sanitize_key( (string) $k ) ] = $redact ? '[redacted]' : ( is_scalar( $v ) ? sanitize_text_field( (string) $v ) : '[array]' );
			}
		}

		do_action( 'wbss_debug_event', sanitize_text_field( (string) $event ), $clean );
	}
}
