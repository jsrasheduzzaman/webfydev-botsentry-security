<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Two_Factor {
	const META    = '_wbss_factor';
	const POLICY  = 'wbss_factor_policy';
	const PENDING = '_wbss_factor_pending';
	const GRACE   = '_wbss_factor_grace';

	public static function wbss_init() {
		if ( is_multisite() ) {
			return;
		}
		add_action( 'application_password_did_authenticate', array( __CLASS__, 'wbss_application' ) );
		add_filter( 'authenticate', array( __CLASS__, 'wbss_auth' ), PHP_INT_MAX, 3 );
		add_action( 'login_form', array( __CLASS__, 'wbss_field' ) );
		add_action( 'woocommerce_login_form', array( __CLASS__, 'wbss_field' ) );
		add_filter(
			'login_form_middle',
			static function ( $html ) {
				ob_start();
				self::wbss_field();
				return $html . ob_get_clean();
			}
		);
		add_action( 'admin_notices', array( __CLASS__, 'wbss_notice' ) );
	}

	public static function wbss_field() {
		if ( ! get_option( 'wbss_factor_active' ) ) {
			return;
		}
		?>
		<p><label><?php esc_html_e( 'Authenticator or recovery code (if enabled)', 'webfydev-botsentry-security' ); ?><br>
		<input class="input" type="text" name="wbss_code" maxlength="20" autocomplete="one-time-code" autocapitalize="off" spellcheck="false"></label></p>
		<?php
		wp_nonce_field( 'wbss_login', 'wbss_login_nonce', false );
	}

	public static function wbss_input( $fields, $key ) {
		if ( ! isset( $fields[ $key ] ) || ! is_string( $fields[ $key ] ) || strlen( $fields[ $key ] ) > 4096 ) {
			return '';
		}
		$value = wp_unslash( $fields[ $key ] );
		return sanitize_text_field( $value ) === $value ? $value : '';
	}

	public static function wbss_available() {
		return function_exists( 'sodium_crypto_secretbox' ) && function_exists( 'sodium_crypto_secretbox_open' );
	}

	private static function wbss_key( $id ) {
		return hash_hmac( 'sha256', 'wbss-factor:' . $id, wp_salt( 'auth' ), true );
	}

	public static function wbss_begin( $id ) {
		if ( ! self::wbss_available() || get_user_meta( $id, self::META, true ) ) {
			return false;
		}
		$secret = random_bytes( 20 );
		$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$state  = array(
			'box'     => bin2hex( $nonce . sodium_crypto_secretbox( $secret, $nonce, self::wbss_key( $id ) ) ),
			'expires' => time() + 600,
			'last'    => 0,
			'codes'   => array(),
		);
		if ( ! update_user_meta( $id, self::PENDING, $state ) ) {
			return false;
		}
		$bits = '';
		foreach ( str_split( $secret ) as $byte ) {
			$bits .= sprintf( '%08b', ord( $byte ) );
		}
		$key = '';
		foreach ( str_split( $bits, 5 ) as $part ) {
			$key .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[ bindec( $part ) ];
		}
		return $key;
	}

	private static function wbss_totp( $secret, $step ) {
		$hash   = hash_hmac( 'sha1', pack( 'N2', 0, $step ), $secret, true );
		$offset = ord( $hash[19] ) & 15;
		$value  = unpack( 'N', substr( $hash, $offset, 4 ) )[1] & 0x7fffffff;
		return sprintf( '%06d', $value % 1000000 );
	}

	private static function wbss_match( $id, &$state, $code ) {
		if ( preg_match( '/^[a-f0-9]{20}$/iD', $code ) ) {
			foreach ( $state['codes'] as $index => $hash ) {
				if ( hash_equals( $hash, hash( 'sha256', strtolower( $code ) ) ) ) {
					unset( $state['codes'][ $index ] );
					return true;
				}
			}
			return false;
		}
		if ( ! self::wbss_available() || ! preg_match( '/^[0-9]{6}$/D', $code ) || ! preg_match( '/^[a-f0-9]{120}$/D', $state['box'] ) ) {
			return false;
		}
		$box    = hex2bin( $state['box'] );
		$secret = sodium_crypto_secretbox_open( substr( $box, 24 ), substr( $box, 0, 24 ), self::wbss_key( $id ) );
		if ( false === $secret ) {
			return false;
		}
		$now = intdiv( time(), 30 );
		for ( $step = $now - 1; $step <= $now + 1; $step++ ) {
			if ( $step > $state['last'] && hash_equals( self::wbss_totp( $secret, $step ), $code ) ) {
				$state['last'] = $step;
				return true;
			}
		}
		return false;
	}

	public static function wbss_verify( $id, $code, $task = 'login' ) {
		$setup = 'confirm' === $task;
		$key   = $setup ? self::PENDING : self::META;
		$old   = get_user_meta( $id, $key, true );
		if ( ! in_array( $task, array( 'login', 'confirm', 'disable', 'regenerate' ), true ) || ! is_array( $old ) || ! isset( $old['box'], $old['last'], $old['codes'] ) || ! is_array( $old['codes'] ) || ( $setup && time() >= ( $old['expires'] ?? 0 ) ) ) {
			return false;
		}
		$state = $old;
		if ( ( $state['until'] ?? 0 ) <= time() ) {
			$state['until'] = time() + 300;
			$state['tries'] = 0;
		}
		if ( $state['tries'] >= 5 ) {
			return false;
		}
		if ( ! self::wbss_match( $id, $state, $code ) ) {
			++$state['tries'];
			update_user_meta( $id, $key, $state, $old );
			return false;
		}
		unset( $state['until'], $state['tries'], $state['expires'] );
		if ( 'disable' === $task ) {
			return delete_user_meta( $id, self::META, $old );
		}
		if ( 'login' === $task ) {
			return (bool) update_user_meta( $id, self::META, $state, $old );
		}
		$codes          = array();
		$state['codes'] = array();
		for ( $i = 0; $i < 8; $i++ ) {
			$plain            = bin2hex( random_bytes( 10 ) );
			$codes[]          = $plain;
			$state['codes'][] = hash( 'sha256', $plain );
		}
		if ( $setup ) {
			if ( ! get_option( 'wbss_factor_active' ) && ! update_option( 'wbss_factor_active', 1 ) ) {
				return false;
			}
			if ( ! delete_user_meta( $id, self::PENDING, $old ) || ! add_user_meta( $id, self::META, $state, true ) ) {
				return false;
			}
			wp_destroy_other_sessions();
		} elseif ( ! update_user_meta( $id, self::META, $state, $old ) ) {
			return false;
		}
		return $codes;
	}

	public static function wbss_deadline( $user ) {
		$policy = get_option( self::POLICY, array() );
		if ( empty( $policy['roles'] ) || ! array_intersect( $user->roles, $policy['roles'] ) ) {
			return 0;
		}
		$key   = self::GRACE . '_' . get_current_blog_id();
		$grace = get_user_meta( $user->ID, $key, true );
		if ( ( $grace['revision'] ?? '' ) !== $policy['revision'] ) {
			$grace = array(
				'revision' => $policy['revision'],
				'end'      => time() + $policy['days'] * DAY_IN_SECONDS,
			);
			update_user_meta( $user->ID, $key, $grace );
		}
		return $grace['end'];
	}

	public static function wbss_notice() {
		$user = wp_get_current_user();
		if ( get_user_meta( $user->ID, self::META, true ) ) {
			return;
		}
		$end = self::wbss_deadline( $user );
		if ( $end ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( __( 'Set up two-factor authentication to keep signing in. Deadline:', 'webfydev-botsentry-security' ) . ' ' . wp_date( 'Y-m-d H:i T', $end ) ) . ' <a href="' . esc_url( admin_url( 'profile.php#wbss-factor' ) ) . '">' . esc_html__( 'Open profile', 'webfydev-botsentry-security' ) . '</a></p></div>';
		}
	}

	private static $application_user;

	public static function wbss_application( $user ) {
		self::$application_user = $user;
	}

	public static function wbss_auth( $user, $login, $password ) {
		$application            = self::$application_user;
		self::$application_user = null;
		if ( $user === $application ) {
			return $user;
		}
		if ( ! ( $user instanceof WP_User ) || '' === $password || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $user;
		}
		if ( ! metadata_exists( 'user', $user->ID, self::META ) ) {
			$end = self::wbss_deadline( $user );
			if ( $end && time() >= $end ) {
				return new WP_Error( 'wbss_enroll', __( 'Two-factor enrollment is overdue. Contact your site administrator to renew your grace period.', 'webfydev-botsentry-security' ) );
			}
			return $user;
		}
		if ( wp_verify_nonce( self::wbss_input( $_POST, 'wbss_login_nonce' ), 'wbss_login' ) && self::wbss_verify( $user->ID, self::wbss_input( $_POST, 'wbss_code' ) ) ) {
			return $user;
		}
		return new WP_Error( 'wbss_factor', __( 'Enter a fresh authenticator or recovery code. After five failed attempts, wait five minutes.', 'webfydev-botsentry-security' ) );
	}
}
