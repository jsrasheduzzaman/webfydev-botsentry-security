<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Search_Engine_Enforcement {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_block_request' ), 0 );
	}

	public static function match_user_agent( $user_agent ) {
		if ( ! is_string( $user_agent ) || '' === trim( $user_agent ) ) {
			return null;
		}

		$best        = null;
		$best_length = 0;
		foreach ( Wbss_Search_Engine_Catalog::get_catalogue() as $entry ) {
			foreach ( $entry['signatures'] as $signature ) {
				if ( false !== stripos( $user_agent, $signature ) && strlen( $signature ) > $best_length ) {
					$best        = $entry;
					$best_length = strlen( $signature );
				}
			}
		}

		return $best;
	}

	public static function maybe_block_request() {
		if ( ! Wbss_Search_Engine_Policies::is_enabled() ) {
			return;
		}
		if ( self::is_exempt_request() ) {
			return;
		}

		$user_agent = self::get_request_user_agent();
		if ( '' === $user_agent ) {
			return;
		}

		$provider = self::match_user_agent( $user_agent );
		if ( null === $provider ) {
			return;
		}

		if ( ! empty( $provider['protected_core'] ) ) {
			do_action( 'wbss_activity_match', 'search', $provider, 'allow' );
			return;
		}

		if ( ! Wbss_Search_Engine_Policies::is_provider_enabled( $provider['id'] ) ) {
			return;
		}

		$action = Wbss_Search_Engine_Policies::get_action( $provider['id'] );
		do_action( 'wbss_activity_match', 'search', $provider, $action );
		if ( 'block' !== $action ) {
			return;
		}

		self::block_request( $provider );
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

	private static function get_request_user_agent() {
		if ( ! isset( $_SERVER['HTTP_USER_AGENT'] ) || ! is_string( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}

		$user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		if ( strlen( $user_agent ) > 512 ) {
			$user_agent = substr( $user_agent, 0, 512 );
		}

		return $user_agent;
	}

	private static function block_request( $provider ) {

		do_action( 'wbss_search_engine_request_blocked', $provider['id'], 'search_engine_policy_block' );

		status_header( 403 );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Wbss-Search-Engine: blocked' );
		header( 'Content-Type: text/plain; charset=UTF-8' );

		echo "403 Forbidden\n\nThis request was blocked by a BotSentry Search Engine policy.\n";
		exit;
	}
}
