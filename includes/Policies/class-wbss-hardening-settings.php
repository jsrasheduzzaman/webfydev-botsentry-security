<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Hardening_Settings {

	const OPTION_XMLRPC      = 'wbss_xmlrpc_settings';
	const OPTION_HEADERS     = 'wbss_security_headers_settings';
	const OPTION_FILE_EDITOR = 'wbss_file_editor_settings';

	public static function get_referrer_policies() {
		return array(
			''                                => __( 'Off — keep the current behaviour', 'webfydev-botsentry-security' ),
			'strict-origin-when-cross-origin' => __( 'strict-origin-when-cross-origin — modern browser default', 'webfydev-botsentry-security' ),
			'same-origin'                     => __( 'same-origin — send the full URL only to the same origin', 'webfydev-botsentry-security' ),
			'strict-origin'                   => __( 'strict-origin — send only the origin cross-site', 'webfydev-botsentry-security' ),
			'origin'                          => __( 'origin — send only the origin everywhere', 'webfydev-botsentry-security' ),
			'no-referrer'                     => __( 'no-referrer — never send a referrer', 'webfydev-botsentry-security' ),
			'origin-when-cross-origin'        => __( 'origin-when-cross-origin — legacy fallback', 'webfydev-botsentry-security' ),
		);
	}

	public static function get_frame_options() {
		return array(
			''           => __( 'Off — allow framing as it works now', 'webfydev-botsentry-security' ),
			'SAMEORIGIN' => __( 'SAMEORIGIN — allow framing only from the same origin', 'webfydev-botsentry-security' ),
			'DENY'       => __( 'DENY — block all framing', 'webfydev-botsentry-security' ),
		);
	}

	public static function get_xmlrpc_defaults() {
		return array(
			'restrict_methods'  => false,
			'disable_pingbacks' => false,
		);
	}

	public static function get_headers_defaults() {
		return array(
			'nosniff'         => false,
			'referrer_policy' => '',
			'frame_options'   => '',
		);
	}

	public static function get_file_editor_defaults() {
		return array(
			'enabled' => false,
		);
	}

	public static function get_xmlrpc_settings() {
		$stored = get_option( self::OPTION_XMLRPC, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return array(
			'restrict_methods'  => ! empty( $stored['restrict_methods'] ),
			'disable_pingbacks' => ! empty( $stored['disable_pingbacks'] ),
		);
	}

	public static function sanitize_xmlrpc_settings( $input ) {
		$input = is_array( $input ) ? $input : array();

		return array(
			'restrict_methods'  => ! empty( $input['restrict_methods'] ),
			'disable_pingbacks' => ! empty( $input['disable_pingbacks'] ),
		);
	}

	public static function save_xmlrpc_settings( $settings ) {
		update_option( self::OPTION_XMLRPC, self::sanitize_xmlrpc_settings( $settings ) );
		return self::get_xmlrpc_settings();
	}

	public static function get_headers_settings() {
		$stored = get_option( self::OPTION_HEADERS, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$defaults        = self::get_headers_defaults();
		$referrer_values = array_keys( self::get_referrer_policies() );
		$frame_values    = array_keys( self::get_frame_options() );

		$referrer_policy = isset( $stored['referrer_policy'] ) && is_string( $stored['referrer_policy'] ) ? $stored['referrer_policy'] : $defaults['referrer_policy'];
		if ( ! in_array( $referrer_policy, $referrer_values, true ) ) {
			$referrer_policy = $defaults['referrer_policy'];
		}

		$frame_options = isset( $stored['frame_options'] ) && is_string( $stored['frame_options'] ) ? $stored['frame_options'] : $defaults['frame_options'];
		if ( ! in_array( $frame_options, $frame_values, true ) ) {
			$frame_options = $defaults['frame_options'];
		}

		return array(
			'nosniff'         => ! empty( $stored['nosniff'] ),
			'referrer_policy' => $referrer_policy,
			'frame_options'   => $frame_options,
		);
	}

	public static function sanitize_headers_settings( $input ) {
		$input           = is_array( $input ) ? $input : array();
		$referrer_values = array_keys( self::get_referrer_policies() );
		$frame_values    = array_keys( self::get_frame_options() );

		$referrer_policy = isset( $input['referrer_policy'] ) && is_string( $input['referrer_policy'] ) ? $input['referrer_policy'] : '';
		if ( ! in_array( $referrer_policy, $referrer_values, true ) ) {
			$referrer_policy = '';
		}

		$frame_options = isset( $input['frame_options'] ) && is_string( $input['frame_options'] ) ? $input['frame_options'] : '';
		if ( ! in_array( $frame_options, $frame_values, true ) ) {
			$frame_options = '';
		}

		return array(
			'nosniff'         => ! empty( $input['nosniff'] ),
			'referrer_policy' => $referrer_policy,
			'frame_options'   => $frame_options,
		);
	}

	public static function save_headers_settings( $settings ) {
		update_option( self::OPTION_HEADERS, self::sanitize_headers_settings( $settings ) );
		return self::get_headers_settings();
	}

	public static function get_file_editor_settings() {
		$stored = get_option( self::OPTION_FILE_EDITOR, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return array(
			'enabled' => ! empty( $stored['enabled'] ),
		);
	}

	public static function sanitize_file_editor_settings( $input ) {
		$input = is_array( $input ) ? $input : array();

		return array(
			'enabled' => ! empty( $input['enabled'] ),
		);
	}

	public static function save_file_editor_settings( $settings ) {
		update_option( self::OPTION_FILE_EDITOR, self::sanitize_file_editor_settings( $settings ) );
		return self::get_file_editor_settings();
	}
}
