<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Firewall {
	const OPTION = 'wbss_firewall';
	const RULES  = array( 'method', 'malformed', 'path', 'payload' );
	const MODES  = array( 'monitor', 'block', 'off' );

	public static function wbss_rules() {
		return array(
			'method'    => array( __( 'Unexpected methods', 'webfydev-botsentry-security' ), __( 'Flags requests using uncommon tunneling or diagnostic methods.', 'webfydev-botsentry-security' ), 'dashicons-randomize' ),
			'malformed' => array( __( 'Malformed URLs', 'webfydev-botsentry-security' ), __( 'Detects invalid encoding, null bytes and line breaks in the request address.', 'webfydev-botsentry-security' ), 'dashicons-warning' ),
			'path'      => array( __( 'Sensitive paths', 'webfydev-botsentry-security' ), __( 'Checks for parent-directory references and requests for private configuration files.', 'webfydev-botsentry-security' ), 'dashicons-lock' ),
			'payload'   => array( __( 'Suspicious query content', 'webfydev-botsentry-security' ), __( 'Looks for script tags and database injection patterns in URL parameters.', 'webfydev-botsentry-security' ), 'dashicons-editor-code' ),
		);
	}

	public static function wbss_settings() {
		$stored = get_option( self::OPTION, array() );
		$config = array( 'enabled' => true === ( $stored['enabled'] ?? false ) );
		foreach ( self::RULES as $rule ) {
			$config[ $rule ] = in_array( $stored[ $rule ] ?? '', self::MODES, true ) ? $stored[ $rule ] : 'monitor';
		}
		return $config;
	}

	public static function wbss_match( $method, $uri, $config ) {
		$parts = explode( '?', substr( $uri, 0, 8192 ), 2 );
		$path  = rawurldecode( $parts[0] );
		$query = urldecode( $parts[1] ?? '' );
		$hits  = array(
			'method'    => in_array( strtoupper( $method ), array( 'CONNECT', 'TRACE', 'TRACK' ), true ),
			'malformed' => preg_match( '/%(?![0-9a-f]{2})/i', $parts[0] ) || preg_match( '/[\x00\r\n]/', $path . $query ),
			'path'      => preg_match( '~(?:^|/)(?:\.\.|\.git|\.env|wp-config\.php)(?:/|$)~i', str_replace( '\\', '/', $path ) ),
			'payload'   => preg_match( '~<script\b[^>]{0,512}>|\bunion\s+(?:all\s+)?select\b.{0,256}\bfrom\b~i', $query ),
		);
		$first = '';
		foreach ( $hits as $rule => $hit ) {
			if ( ! $hit || 'off' === $config[ $rule ] ) {
				continue;
			}
			if ( 'block' === $config[ $rule ] ) {
				return $rule;
			}
			if ( '' === $first ) {
				$first = $rule;
			}
		}
		return $first;
	}

	private static function wbss_match_request( $server, $config ) {
		if ( ! isset( $server['REQUEST_METHOD'], $server['REQUEST_URI'] ) || ! is_string( $server['REQUEST_METHOD'] ) || ! is_string( $server['REQUEST_URI'] ) ) {
			return '';
		}
		$method = sanitize_text_field( wp_unslash( $server['REQUEST_METHOD'] ) );
		$uri    = sanitize_text_field( wp_unslash( substr( $server['REQUEST_URI'], 0, 16384 ) ) );
		return self::wbss_match( $method, $uri, $config );
	}

	public static function wbss_inspect( $wp ) {
		$config = self::wbss_settings();
		if ( ! $config['enabled'] || is_admin() || wp_doing_ajax() || wp_doing_cron() || current_user_can( 'manage_options' ) || isset( $wp->query_vars['rest_route'] ) || in_array( $GLOBALS['pagenow'] ?? '', array( 'wp-login.php', 'xmlrpc.php', 'wp-cron.php' ), true ) ) {
			return;
		}
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return;
		}
		$ip = Wbss_Settings::resolve_client_ip();
		if ( '' !== $ip && Wbss_Ip_Rules::is_listed( 'allow', $ip ) ) {
			return;
		}
		$rule = self::wbss_match_request( Wbss_Settings::wbss_sanitized_server(), $config );
		if ( '' === $rule ) {
			return;
		}
		$block = 'block' === $config[ $rule ];
		Wbss_Activity_Log::wbss_firewall( $rule, $block, $ip );
		if ( $block ) {
			nocache_headers();
			status_header( 403 );
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'Content-Type: text/plain; charset=UTF-8' );
			echo "403 Forbidden\n";
			exit;
		}
	}
}
