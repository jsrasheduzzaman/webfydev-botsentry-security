<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Ai_Crawler_Policies {

	const OPTION                   = 'wbss_ai_crawler_policies';
	const ENABLED_PROVIDERS_OPTION = 'wbss_ai_crawler_providers_enabled';
	const ENABLED_OPTION           = 'wbss_ai_crawler_rules_enabled';

	public static function get_actions() {
		return array( 'allow', 'monitor', 'block' );
	}

	public static function is_enabled() {
		return '1' === (string) get_option( self::ENABLED_OPTION, '1' );
	}

	public static function get_policies() {
		$stored   = get_option( self::OPTION, array() );
		$defaults = Wbss_Ai_Crawler_Catalog::get_default_policies();
		if ( ! is_array( $stored ) ) {
			return $defaults;
		}

		$policies = $defaults;
		foreach ( $defaults as $provider_id => $default_action ) {
			if ( isset( $stored[ $provider_id ] ) && in_array( $stored[ $provider_id ], self::get_actions(), true ) ) {
				$policies[ $provider_id ] = $stored[ $provider_id ];
			}
		}

		return $policies;
	}

	public static function get_action( $provider_id ) {
		$policies = self::get_policies();
		return isset( $policies[ $provider_id ] ) ? $policies[ $provider_id ] : 'monitor';
	}

	public static function get_counts() {
		$counts = array(
			'allow'   => 0,
			'monitor' => 0,
			'block'   => 0,
			'total'   => 0,
		);
		foreach ( self::get_policies() as $action ) {
			if ( isset( $counts[ $action ] ) ) {
				++$counts[ $action ];
			}
			++$counts['total'];
		}

		return $counts;
	}

	public static function sanitize_policies( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$clean = array();
		foreach ( $input as $provider_id => $action ) {
			$provider_id = sanitize_key( $provider_id );
			$action      = sanitize_key( $action );
			if ( ! Wbss_Ai_Crawler_Catalog::has_provider( $provider_id ) ) {
				continue;
			}
			if ( ! in_array( $action, self::get_actions(), true ) ) {
				continue;
			}
			$clean[ $provider_id ] = $action;
		}

		return $clean;
	}

	public static function get_enabled_providers() {
		$stored = get_option( self::ENABLED_PROVIDERS_OPTION, array() );
		$map    = array();
		foreach ( Wbss_Ai_Crawler_Catalog::get_provider_ids() as $provider_id ) {
			$map[ $provider_id ] = ! is_array( $stored ) || ! isset( $stored[ $provider_id ] ) || '1' === (string) $stored[ $provider_id ];
		}

		return $map;
	}

	public static function is_provider_enabled( $provider_id ) {
		$map = self::get_enabled_providers();
		return isset( $map[ $provider_id ] ) ? (bool) $map[ $provider_id ] : true;
	}

	public static function sanitize_enabled_providers( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$clean = array();
		foreach ( $input as $provider_id => $value ) {
			$provider_id = sanitize_key( $provider_id );
			if ( ! Wbss_Ai_Crawler_Catalog::has_provider( $provider_id ) ) {
				continue;
			}
			$clean[ $provider_id ] = ( isset( $value ) && (int) $value ) ? '1' : '0';
		}

		return $clean;
	}

	public static function sanitize_enabled( $input ) {
		return ( isset( $input ) && (int) $input ) ? '1' : '0';
	}

	public static function save_policies( array $policies ) {
		return (bool) update_option( self::OPTION, self::sanitize_policies( $policies ) );
	}

	public static function reset_defaults() {
		return (bool) update_option( self::OPTION, Wbss_Ai_Crawler_Catalog::get_default_policies() );
	}
}
