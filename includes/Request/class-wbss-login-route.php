<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Login_Route {
	const OPTION         = 'wbss_login_slug';
	private static $slug = '';

	public static function wbss_init() {
		add_action( 'template_redirect', array( __CLASS__, 'wbss_probe' ), 0 );
		add_action( 'plugins_loaded', array( __CLASS__, 'wbss_route' ), 1 );
	}

	public static function wbss_supported() {
		return ! is_multisite() && get_option( 'permalink_structure' ) && get_option( 'home' ) === get_option( 'siteurl' );
	}

	public static function wbss_valid( $slug ) {
		if ( ! is_string( $slug ) || ! preg_match( '/^[a-z][a-z0-9-]{2,59}$/D', $slug ) || 0 === strpos( $slug, 'wp-' ) ) {
			return false;
		}
		$reserved = array( 'admin', 'login', 'logout', 'register', 'feed', 'author', 'category', 'tag', 'page', 'search', 'index', 'xmlrpc', 'rest', 'comments', 'trackback', 'embed', 'robots', 'sitemap', 'dashboard', 'account', 'my-account', 'checkout', 'cart', 'shop', 'lostpassword', 'resetpass', 'signin', 'signup', 'files', 'assets', 'archives', 'attachment', 'rss', 'rss2', 'atom', 'rdf', 'api', 'blog' );
		foreach ( array( 'category_base', 'tag_base' ) as $base ) {
			$reserved[] = trim( (string) get_option( $base ), '/' );
		}
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		return ! in_array( $slug, $reserved, true ) && ! file_exists( get_home_path() . $slug ) && ! get_page_by_path( $slug, OBJECT, get_post_types( array( 'public' => true ) ) );
	}

	private static function wbss_nocache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
	}

	public static function wbss_route() {
		if ( ! self::wbss_supported() ) {
			return;
		}
		$slug = get_option( self::OPTION, '' );
		if ( is_string( $slug ) && preg_match( '/^[a-z][a-z0-9-]{2,59}$/D', $slug ) ) {
			self::$slug = $slug;
			add_action( 'init', array( __CLASS__, 'wbss_hide_admin' ), 0 );
			add_filter( 'wp_redirect', array( __CLASS__, 'wbss_redirect' ) );
			add_filter( 'site_url', array( __CLASS__, 'wbss_url' ), 20, 2 );
			if ( 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) || 'wp-login.php' === ( isset( $_SERVER['SCRIPT_NAME'] ) && is_string( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '' ) ) {
				self::wbss_nocache();
				status_header( 404 );
				exit;
			}
		}
		$path = Wbss_Settings::wbss_request_path( Wbss_Settings::wbss_sanitized_server() );
		if ( self::$slug && untrailingslashit( $path ) === untrailingslashit( wp_parse_url( home_url( '/' . self::$slug ), PHP_URL_PATH ) ) ) {
			self::wbss_nocache();
			$GLOBALS['pagenow'] = 'wp-login.php';
			add_action( 'wp_loaded', array( __CLASS__, 'wbss_dispatch' ), PHP_INT_MAX );
		}
	}

	public static function wbss_hide_admin() {
		if ( ! self::$slug || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || is_user_logged_in() ) {
			return;
		}
		$path = untrailingslashit( Wbss_Settings::wbss_request_path( Wbss_Settings::wbss_sanitized_server() ) );
		$base = untrailingslashit( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
		if ( in_array( $path, array( $base . '/login', $base . '/login.php', $base . '/wp-login.php' ), true ) ) {
			remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
		}
		if ( is_admin() && in_array( $GLOBALS['pagenow'] ?? '', array( 'admin-post.php', 'async-upload.php', 'load-styles.php', 'load-scripts.php' ), true ) ) {
			return;
		}
		if ( is_admin() || untrailingslashit( wp_parse_url( admin_url(), PHP_URL_PATH ) ) === $path ) {
			self::wbss_nocache();
			status_header( 404 );
			exit;
		}
	}

	public static function wbss_dispatch() {
		global $user_login, $error, $action, $interim_login, $redirect_to, $wp_version;
		require ABSPATH . 'wp-login.php';
		exit;
	}

	public static function wbss_url( $url, $path ) {
		if ( ! self::$slug || ! is_string( $path ) || ! preg_match( '~^/?wp-login\.php(?:\?|$)~D', $path ) ) {
			return $url;
		}
		return preg_replace( '~/wp-login\.php(?=\?|$)~', '/' . self::$slug . '/', $url, 1 );
	}

	public static function wbss_redirect( $location ) {
		if ( preg_match( '~^wp-login\.php(?:\?|$)~', $location ) ) {
			return site_url( $location, 'login' );
		}
		$base = home_url( '/' . self::$slug . '/' );
		foreach ( array( $base, wp_parse_url( $base, PHP_URL_PATH ) ) as $prefix ) {
			if ( 0 === strpos( $location, $prefix . 'wp-login.php?' ) ) {
				return $base . substr( $location, strlen( $prefix . 'wp-login.php' ) );
			}
		}
		return $location;
	}

	public static function wbss_probe() {
		if ( ! isset( $_POST['wbss_probe'] ) || ! is_404() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! wp_verify_nonce( Wbss_Two_Factor::wbss_input( $_POST, 'wbss_probe' ), 'wbss_probe' ) || ! self::wbss_supported() ) {
			return;
		}
		$slug = Wbss_Two_Factor::wbss_input( $_POST, 'wbss_slug' );
		if ( ! self::wbss_valid( $slug ) ) {
			return;
		}
		$path = wp_parse_url( home_url( '/' . $slug . '/' ), PHP_URL_PATH );
		if ( Wbss_Settings::wbss_request_path( Wbss_Settings::wbss_sanitized_server(), false ) !== $path ) {
			return;
		}
		global $wp;
		if ( ! empty( $wp->matched_rule ) && preg_match( '~^\^?' . preg_quote( $slug, '~' ) . '(?:/|\$)~', $wp->matched_rule ) ) {
			return;
		}
		self::wbss_nocache();
		wp_send_json_success( wp_create_nonce( 'wbss_route_' . $slug ), 200 );
	}
}
