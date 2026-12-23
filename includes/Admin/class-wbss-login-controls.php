<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Login_Controls {
	public static function wbss_settings( $task, $fields ) {
		$brute = 'brute-force' === $task;
		$data  = array();
		foreach ( $brute ? array( 'enabled' ) : array( 'enabled', 'generic' ) as $key ) {
			if ( isset( $fields[ $key ] ) && '1' !== $fields[ $key ] ) {
				return false;
			}
			$data[ $key ] = isset( $fields[ $key ] );
		}
		if ( $brute ) {
			foreach ( Wbss_Login_Guard::LIMITS as $key => $choices ) {
				$value = Wbss_Two_Factor::wbss_input( $fields, $key );
				if ( ! in_array( $value, array_map( 'strval', $choices ), true ) ) {
					return false;
				}
				$data[ $key ] = (int) $value;
			}
			$data['revision'] = wp_generate_uuid4();
		}
		return $data;
	}

	public static function wbss_revoke( $fields ) {
		$raw    = Wbss_Two_Factor::wbss_input( $fields, 'target' );
		$id     = absint( $raw );
		$single = isset( $fields['session'] );
		$ref    = Wbss_Two_Factor::wbss_input( $fields, 'session' );
		if ( $single && ! preg_match( '/^[a-f0-9]{64}$/D', $ref ) ) {
			return false;
		}
		$action = 'wbss_revoke_' . $id . ( $single ? '_' . $ref : '' );
		if ( ! $id || (string) $id !== $raw || ! wp_verify_nonce( Wbss_Two_Factor::wbss_input( $fields, 'proof' ), $action ) || ! current_user_can( 'edit_user', $id ) ) {
			return false;
		}
		$self = get_current_user_id() === $id;
		if ( ! $self && ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_users' ) || ! get_userdata( $id ) ) ) {
			return false;
		}
		$manager = WP_Session_Tokens::get_instance( $id );
		if ( $self ) {
			$token = wp_get_session_token();
			if ( ! $token || ! $manager->verify( $token ) ) {
				return false;
			}
			if ( $single ) {
				if ( 'WP_User_Meta_Session_Tokens' !== get_class( $manager ) ) {
					return false;
				}
				$old = get_user_meta( $id, 'session_tokens', true );
				foreach ( (array) $old as $verifier => $session ) {
					if ( ! hash_equals( self::wbss_reference( $id, $verifier ), $ref ) || hash( 'sha256', $token ) === $verifier ) {
						continue;
					}
					$remaining = $old;
					unset( $remaining[ $verifier ] );
					return (bool) update_user_meta( $id, 'session_tokens', wp_slash( $remaining ), $old );
				}
				return false;
			}
			$manager->destroy_others( $token );
			return $manager->verify( $token ) && 1 === count( $manager->get_all() );
		}
		if ( $single ) {
			return false;
		}
		$manager->destroy_all();
		return ! $manager->get_all();
	}

	private static function wbss_reference( $id, $verifier ) {
		return hash_hmac( 'sha256', 'wbss-session:' . $id . ':' . $verifier, wp_salt( 'nonce' ) );
	}

	private static function wbss_browser( $session ) {
		$agent = $session['ua'] ?? '';
		foreach ( array(
			'Edg/'     => 'Edge',
			'Firefox/' => 'Firefox',
			'Chrome/'  => 'Chrome',
			'Safari/'  => 'Safari',
		) as $match => $label ) {
			if ( is_string( $agent ) && false !== strpos( $agent, $match ) ) {
				return $label;
			}
		}
		return __( 'Unknown browser', 'webfydev-botsentry-security' );
	}

	public static function wbss_sessions( $user ) {
		$id   = (int) $user->ID;
		$self = get_current_user_id() === $id;
		if ( ! current_user_can( 'edit_user', $id ) || ( ! $self && ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_users' ) ) ) ) {
			return;
		}
		$manager  = WP_Session_Tokens::get_instance( $id );
		$sessions = $manager->get_all();
		$current  = $self ? $manager->get( wp_get_session_token() ) : null;
		$keyed    = $self && 'WP_User_Meta_Session_Tokens' === get_class( $manager );
		if ( $keyed ) {
			$sessions = array_filter(
				(array) get_user_meta( $id, 'session_tokens', true ),
				static function ( $session ) {
					return is_array( $session ) && ( $session['expiration'] ?? 0 ) >= time();
				}
			);
			$current  = hash( 'sha256', wp_get_session_token() );
		}
		$warning = $self ? __( 'Sign out all other browsers and devices? This session will stay active.', 'webfydev-botsentry-security' ) : $user->user_login . ': ' . __( 'Sign this user out on every device, including their current session?', 'webfydev-botsentry-security' );
		?>
		<section class="wbss-login-box" id="wbss-sessions">
			<div class="bs-inline-title">
				<h2><?php esc_html_e( 'Session Management', 'webfydev-botsentry-security' ); ?></h2>
				<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
			</div>
			<p><?php echo esc_html( __( 'Active WordPress sessions:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( count( $sessions ) ) ); ?></p>
			<?php if ( $self ) : ?>
				<ul class="bs-crawler-grid wbss-session-grid">
				<?php foreach ( $sessions as $verifier => $session ) : ?>
					<?php
					$here = $keyed ? $verifier === $current : $session === $current;
					if ( $here ) {
						$current = null;
					}
					$mobile = preg_match( '/Mobile|Android|iPhone|iPad/i', $session['ua'] ?? '' );
					?>
					<li class="bs-provider-card <?php echo $here ? 'wbss-current' : ''; ?>">
						<div class="bs-provider-card-head">
							<span class="dashicons <?php echo $mobile ? 'dashicons-smartphone' : 'dashicons-desktop'; ?>" aria-hidden="true"></span>
							<strong><?php echo esc_html( self::wbss_browser( $session ) ); ?></strong>
						</div>
						<p><?php echo esc_html( ! empty( $session['login'] ) ? __( 'Signed in:', 'webfydev-botsentry-security' ) . ' ' . wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $session['login'] ) : __( 'Sign-in time unavailable', 'webfydev-botsentry-security' ) ); ?></p>
						<div class="bs-provider-card-footer">
							<span class="wbss-pill <?php echo $here ? 'is-on' : ''; ?>"><?php echo esc_html( $here ? __( 'This session', 'webfydev-botsentry-security' ) : __( 'Other session', 'webfydev-botsentry-security' ) ); ?></span>
							<?php if ( $here ) : ?>
								<a class="button wbss-danger" data-wbss-logout="<?php esc_attr_e( 'Sign out of this browser now?', 'webfydev-botsentry-security' ); ?>" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Sign out', 'webfydev-botsentry-security' ); ?></a>
							<?php elseif ( $keyed ) : ?>
								<?php $ref = self::wbss_reference( $id, $verifier ); ?>
								<button type="button" class="button wbss-danger" data-wbss-revoke="<?php echo esc_attr( $id ); ?>" data-session="<?php echo esc_attr( $ref ); ?>" data-proof="<?php echo esc_attr( wp_create_nonce( 'wbss_revoke_' . $id . '_' . $ref ) ); ?>" data-confirm="<?php esc_attr_e( 'Sign out only this session? Your current browser will stay signed in.', 'webfydev-botsentry-security' ); ?>"><?php esc_html_e( 'Sign out', 'webfydev-botsentry-security' ); ?></button>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( count( $sessions ) > ( $self ? 1 : 0 ) ) : ?>
				<p><?php echo esc_html( $warning ); ?></p>
				<button type="button" class="button" data-wbss-revoke="<?php echo esc_attr( $id ); ?>" data-proof="<?php echo esc_attr( wp_create_nonce( 'wbss_revoke_' . $id ) ); ?>" data-confirm="<?php echo esc_attr( $warning ); ?>"><?php echo esc_html( $self ? __( 'Sign out other sessions', 'webfydev-botsentry-security' ) : __( 'Sign out this user everywhere', 'webfydev-botsentry-security' ) ); ?></button>
			<?php endif; ?>
			<p role="status"></p>
		</section>
		<?php
	}

	public static function wbss_templates() {
		$guard  = get_option( Wbss_Login_Guard::BRUTE, array() );
		$trap   = get_option( Wbss_Login_Guard::TRAP, array() );
		$labels = array(
			'attempts' => __( 'Failed attempts per IP', 'webfydev-botsentry-security' ),
			'window'   => __( 'Attempt window (minutes)', 'webfydev-botsentry-security' ),
			'cooldown' => __( 'Cooldown (minutes)', 'webfydev-botsentry-security' ),
		);
		?>
		<template id="wbss-login-brute-force">
			<form class="bs-panel bs-feature-card wbss-login-box" data-wbss-form="brute-force">
				<div class="bs-inline-title">
					<h2><?php esc_html_e( 'Brute Force Protection', 'webfydev-botsentry-security' ); ?></h2>
					<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
				</div>
				<p><?php esc_html_e( 'Temporarily refuse password sign-ins from an IP after repeated failures. Shared networks can affect multiple users. Check trusted proxy settings first.', 'webfydev-botsentry-security' ); ?></p>
				<label class="wbss-toggle"><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $guard['enabled'] ) ); ?>> <?php esc_html_e( 'Enable temporary IP cooldowns', 'webfydev-botsentry-security' ); ?></label>
				<div class="wbss-limits">
				<?php foreach ( Wbss_Login_Guard::LIMITS as $key => $choices ) : ?>
					<p><label><?php echo esc_html( $labels[ $key ] ); ?> <select name="<?php echo esc_attr( $key ); ?>">
					<?php foreach ( $choices as $value ) : ?>
						<option <?php selected( $value, $guard[ $key ] ?? $choices[0] ); ?>><?php echo esc_html( $value ); ?></option>
					<?php endforeach; ?>
					</select></label></p>
				<?php endforeach; ?>
				</div>
				<p class="wbss-note"><?php esc_html_e( 'Saving clears current cooldowns. For emergency recovery wait for expiry or run:', 'webfydev-botsentry-security' ); ?> <code>wp option delete wbss_brute_force</code></p>
				<button class="button button-primary"><span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Save and reset cooldowns', 'webfydev-botsentry-security' ); ?></button><p role="status"></p>
			</form>
		</template>
		<template id="wbss-login-honeypot">
			<form class="bs-panel bs-feature-card wbss-login-box" data-wbss-form="honeypot">
				<div class="bs-inline-title">
					<h2><?php esc_html_e( 'Login Honeypot', 'webfydev-botsentry-security' ); ?></h2>
					<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
				</div>
				<p><?php esc_html_e( 'Monitor only. A filled hidden field can indicate automation but never blocks a login. Review signals in Activity when logging is enabled.', 'webfydev-botsentry-security' ); ?></p>
				<p class="wbss-toggle"><label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $trap['enabled'] ) ); ?>> <?php esc_html_e( 'Monitor hidden-field submissions', 'webfydev-botsentry-security' ); ?></label></p>
				<p class="wbss-toggle"><label><input type="checkbox" name="generic" value="1" <?php checked( ! empty( $trap['generic'] ) ); ?>> <?php esc_html_e( 'Use the same error for an unknown account and an incorrect password', 'webfydev-botsentry-security' ); ?></label></p>
				<button class="button button-primary"><span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Save login settings', 'webfydev-botsentry-security' ); ?></button><p role="status"></p>
			</form>
		</template>
		<template id="wbss-login-sessions">
			<div class="bs-panel bs-feature-card wbss-login-box">
				<?php self::wbss_sessions( wp_get_current_user() ); ?>
				<?php if ( current_user_can( 'edit_users' ) ) : ?>
					<p><a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>"><?php esc_html_e( 'Manage another user', 'webfydev-botsentry-security' ); ?></a> — <?php esc_html_e( 'Edit their profile and open Session Management.', 'webfydev-botsentry-security' ); ?></p>
				<?php endif; ?>
			</div>
		</template>
		<?php
	}
}
