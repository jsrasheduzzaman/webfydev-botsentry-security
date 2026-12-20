<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Custom_User_Agent_Enforcement {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_block_request' ), -1 );
	}

	public static function maybe_block_request() {
		if ( self::is_exempt_request() ) {
			return;
		}

		$user_agent = self::get_request_user_agent();
		if ( '' === $user_agent ) {
			return;
		}

		$rule = Wbss_Custom_User_Agent_Rules::match_user_agent( $user_agent );
		if ( null === $rule ) {
			return;
		}

		do_action( 'wbss_activity_match', 'custom', $rule, $rule['action'] );
		if ( isset( $rule['action'] ) && 'block' === $rule['action'] ) {
			self::block_request( $rule );
		}

		if ( isset( $rule['action'] ) && 'allow' === $rule['action'] ) {

			do_action( 'wbss_custom_user_agent_request_allowed', $rule['id'], 'custom_user_agent_allow' );

			remove_action( 'init', array( 'Wbss_Ai_Crawler_Enforcement', 'maybe_block_request' ), 0 );
			remove_action( 'init', array( 'Wbss_Search_Engine_Enforcement', 'maybe_block_request' ), 0 );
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

	private static function block_request( $rule ) {

		do_action( 'wbss_custom_user_agent_request_blocked', $rule['id'], 'custom_user_agent_policy_block' );

		status_header( 403 );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Wbss-Custom-User-Agent: blocked' );
		header( 'Content-Type: text/plain; charset=UTF-8' );

		echo "403 Forbidden\n\nThis request was blocked by a BotSentry custom User-Agent policy.\n";
		exit;
	}
}
