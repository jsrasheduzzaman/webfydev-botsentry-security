<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Traffic_Control_Enforcement {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_enforce_request' ), -2 );
	}

	public static function maybe_enforce_request() {
		if ( self::is_hard_exempt_request() ) {
			return;
		}

		$ip = self::get_client_ip();
		if ( '' === $ip ) {
			return;
		}

		$has_advanced_policy = has_filter( 'wbss_advanced_rate_limit_policy' );
		$context             = null;
		if ( $has_advanced_policy ) {
			$context = self::get_request_context();
			if ( in_array( $context['route_group'], array( 'login', 'rest' ), true ) ) {
				if ( Wbss_Ip_Rules::is_listed( 'allow', $ip ) ) {
					return;
				}
				$policy = apply_filters( 'wbss_advanced_rate_limit_policy', null, $ip, $context );
				if ( is_array( $policy ) ) {
					self::enforce_advanced_rate_policy( $ip, $context, $policy );
				}
				return;
			}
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

		if ( $has_advanced_policy ) {
			$policy = apply_filters( 'wbss_advanced_rate_limit_policy', null, $ip, $context );
			if ( is_array( $policy ) && self::enforce_advanced_rate_policy( $ip, $context, $policy ) ) {
				return;
			}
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

	private static function is_hard_exempt_request() {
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
		if ( ! has_filter( 'wbss_advanced_rate_limit_policy' ) && ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) ) ) {
			return true;
		}
		if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return true;
		}

		return false;
	}

	private static function get_request_context() {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$request_uri = substr( $request_uri, 0, 2048 );
		$path        = wp_parse_url( $request_uri, PHP_URL_PATH );
		$path        = self::normalize_request_path( is_string( $path ) ? $path : '/' );
		$home_path   = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( is_string( $home_path ) && '/' !== $home_path ) {
			$home_path = self::normalize_request_path( $home_path );
			if ( $path === $home_path ) {
				$path = '/';
			} elseif ( 0 === strpos( $path, $home_path . '/' ) ) {
				$path = substr( $path, strlen( $home_path ) );
			}
		}

		$route = 'global';
		if ( ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) || 'wp-login.php' === basename( $path ) ) {
			$route = 'login';
		} elseif ( 'xmlrpc.php' === basename( $path ) ) {
			$route = 'xmlrpc';
		} elseif ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'rest_get_url_prefix' ) && self::path_matches_prefix( $path, '/' . trim( rest_get_url_prefix(), '/' ) ) ) ) {
			$route = 'rest';
		} elseif ( isset( $GLOBALS['_GET']['s'] ) && is_string( $GLOBALS['_GET']['s'] ) && '' !== sanitize_text_field( wp_unslash( $GLOBALS['_GET']['s'] ) ) ) {
			$route = 'search';
		}

		$protected_prefixes = array(
			'/checkout',
			'/cart',
			'/my-account',
			'/wc-api',
			'/webhook',
			'/webhooks',
			'/callback',
			'/callbacks',
			'/payment',
			'/payments',
			'/health',
			'/health-check',
		);
		$safe_endpoint      = in_array( $route, array( 'login', 'rest', 'xmlrpc' ), true );
		foreach ( $protected_prefixes as $prefix ) {
			if ( self::path_matches_prefix( $path, $prefix ) ) {
				$safe_endpoint = true;
				break;
			}
		}
		if ( preg_match( '#/(?:callback|callbacks|webhook|webhooks|payment|payments|health|health-check)(?:/|$)#i', $path ) ) {
			$safe_endpoint = true;
		}
		if ( isset( $GLOBALS['_GET']['wc-api'] ) || isset( $GLOBALS['_GET']['wc-ajax'] ) ) {
			$safe_endpoint = true;
		}

		return array(
			'route_group'    => $route,
			'request_path'   => $path,
			'identity_group' => is_user_logged_in() ? 'authenticated' : 'unknown_bot',
			'safe_endpoint'  => $safe_endpoint,
		);
	}

	private static function normalize_request_path( $path ) {
		$path     = preg_replace( '/[\x00-\x1F\x7F]/', '', rawurldecode( $path ) );
		$segments = array();
		foreach ( explode( '/', $path ) as $segment ) {
			if ( '' === $segment || '.' === $segment ) {
				continue;
			}
			if ( '..' === $segment ) {
				array_pop( $segments );
				continue;
			}
			$segments[] = $segment;
		}
		return '/' . implode( '/', $segments );
	}

	private static function path_matches_prefix( $path, $prefix ) {
		return $path === $prefix || 0 === strpos( $path, trailingslashit( $prefix ) );
	}

	private static function enforce_advanced_rate_policy( $ip, $context, $policy ) {
		if ( ! isset( $policy['version'], $policy['enabled'] ) || Wbss_Rate_Limiting_Counter_Store::PRO_API_VERSION !== $policy['version'] || empty( $policy['enabled'] ) ) {
			return false;
		}
		if ( isset( $policy['skip'] ) && true === $policy['skip'] ) {
			return true;
		}
		if ( ! isset( $policy['action'], $policy['limits'] ) || ! in_array( $policy['action'], array( 'monitor', 'throttle', 'block' ), true ) || ! is_array( $policy['limits'] ) ) {
			do_action( 'wbss_traffic_control_rate_limit_error', 'invalid_advanced_policy' );
			return false;
		}

		$limited     = false;
		$retry_after = 1;
		$hit_count   = 0;
		foreach ( $policy['limits'] as $limit ) {
			if ( ! is_array( $limit ) || ! isset( $limit['bucket'], $limit['window_seconds'], $limit['max_requests'], $limit['burst'], $limit['cooldown_seconds'] ) ) {
				do_action( 'wbss_traffic_control_rate_limit_error', 'invalid_advanced_limit' );
				return false;
			}
			$result = Wbss_Rate_Limiting_Counter_Store::record_advanced_hit(
				$ip,
				$limit['bucket'],
				$limit['window_seconds'],
				$limit['max_requests'],
				$limit['burst'],
				$limit['cooldown_seconds']
			);
			if ( is_wp_error( $result ) ) {
				do_action( 'wbss_traffic_control_rate_limit_error', $result->get_error_code() );
				return false;
			}
			if ( ! empty( $result['limited'] ) ) {
				$limited     = true;
				$hit_count   = max( $hit_count, (int) $result['count'] );
				$retry_after = max( $retry_after, (int) $result['retry_after'] );
			}
		}

		if ( ! $limited ) {
			return true;
		}

		if ( 'monitor' === $policy['action'] ) {
			do_action( 'wbss_traffic_control_rate_monitored', $ip );
			return true;
		}
		do_action( 'wbss_traffic_control_rate_limited', $ip, $hit_count, 'advanced_rate_limit_' . $policy['action'] );
		self::send_advanced_rate_limit_response( $policy['action'], $retry_after );
		return true;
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
			$binary = inet_pton( $ip );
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

	private static function send_advanced_rate_limit_response( $action, $retry_after ) {
		$status = 'block' === $action ? 403 : 429;
		status_header( $status );
		header( 'Retry-After: ' . absint( $retry_after ) );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Wbss-Rate-Limit: ' . ( 'block' === $action ? 'blocked' : 'throttled' ) );
		header( 'Content-Type: text/plain; charset=UTF-8' );

		echo esc_html( (string) $status ) . ( 403 === $status ? " Forbidden\n\nThis request was blocked by BotSentry's advanced rate-limit policy.\n" : " Too Many Requests\n\nThis request was throttled by BotSentry's advanced rate-limit policy.\n" );
		exit;
	}
}
