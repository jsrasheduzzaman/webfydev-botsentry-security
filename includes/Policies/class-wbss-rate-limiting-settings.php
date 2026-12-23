<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Rate_Limiting_Settings {

	const OPTION       = 'wbss_rate_limiting_settings';
	const MIN_WINDOW   = 10;
	const MAX_WINDOW   = 3600;
	const MIN_REQUESTS = 10;
	const MAX_REQUESTS = 100000;

	public static function get_presets() {
		return array(
			'relaxed'     => array(
				'window_seconds' => 60,
				'max_requests'   => 300,
			),
			'recommended' => array(
				'window_seconds' => 60,
				'max_requests'   => 120,
			),
		);
	}

	public static function get_modes() {
		return array( 'monitor', 'enforce' );
	}

	public static function get_defaults() {
		return array(
			'enabled'        => false,
			'preset'         => 'recommended',
			'mode'           => 'monitor',
			'window_seconds' => 60,
			'max_requests'   => 120,
		);
	}

	public static function get_settings() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$defaults = self::get_defaults();
		$settings = array(
			'enabled'        => ! empty( $stored['enabled'] ),
			'preset'         => isset( $stored['preset'] ) && is_string( $stored['preset'] ) ? $stored['preset'] : $defaults['preset'],
			'mode'           => isset( $stored['mode'] ) && is_string( $stored['mode'] ) ? $stored['mode'] : $defaults['mode'],
			'window_seconds' => isset( $stored['window_seconds'] ) ? absint( $stored['window_seconds'] ) : $defaults['window_seconds'],
			'max_requests'   => isset( $stored['max_requests'] ) ? absint( $stored['max_requests'] ) : $defaults['max_requests'],
		);

		if ( ! in_array( $settings['mode'], self::get_modes(), true ) ) {
			$settings['mode'] = $defaults['mode'];
		}

		$presets = self::get_presets();
		if ( isset( $presets[ $settings['preset'] ] ) ) {
			$settings['window_seconds'] = $presets[ $settings['preset'] ]['window_seconds'];
			$settings['max_requests']   = $presets[ $settings['preset'] ]['max_requests'];
		} else {
			$settings['preset'] = 'custom';
			$settings           = self::clamp_custom_values( $settings );
		}

		return $settings;
	}

	public static function sanitize_settings( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$presets = self::get_presets();

		$enabled = ! empty( $input['enabled'] );

		$preset = isset( $input['preset'] ) && is_string( $input['preset'] ) ? sanitize_key( $input['preset'] ) : 'recommended';
		if ( ! isset( $presets[ $preset ] ) ) {
			$preset = 'custom';
		}

		$mode = isset( $input['mode'] ) && is_string( $input['mode'] ) ? sanitize_key( $input['mode'] ) : 'monitor';
		if ( ! in_array( $mode, self::get_modes(), true ) ) {
			$mode = 'monitor';
		}

		$settings = array(
			'enabled'        => $enabled,
			'preset'         => $preset,
			'mode'           => $mode,
			'window_seconds' => isset( $input['window_seconds'] ) ? absint( $input['window_seconds'] ) : 60,
			'max_requests'   => isset( $input['max_requests'] ) ? absint( $input['max_requests'] ) : 120,
		);

		if ( 'custom' === $preset ) {
			$settings = self::clamp_custom_values( $settings );
		} else {
			$settings['window_seconds'] = $presets[ $preset ]['window_seconds'];
			$settings['max_requests']   = $presets[ $preset ]['max_requests'];
		}

		return $settings;
	}

	public static function save_settings( $settings ) {
		update_option( self::OPTION, self::sanitize_settings( $settings ) );
		return self::get_settings();
	}

	public static function clamp_custom_values( $settings ) {
		$settings['window_seconds'] = max( self::MIN_WINDOW, min( self::MAX_WINDOW, $settings['window_seconds'] ) );
		$settings['max_requests']   = max( self::MIN_REQUESTS, min( self::MAX_REQUESTS, $settings['max_requests'] ) );
		return $settings;
	}
}
