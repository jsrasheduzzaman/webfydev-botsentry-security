<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Wbss_Login_Admin {
	public static function wbss_init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'wbss_assets' ) );
		if ( ! is_multisite() ) {
			add_action( 'show_user_profile', array( __CLASS__, 'wbss_account' ) );
			add_action( 'show_user_profile', array( 'Wbss_Login_Controls', 'wbss_sessions' ) );
			add_action( 'edit_user_profile', array( 'Wbss_Login_Controls', 'wbss_sessions' ) );
		}
		add_action( 'wp_ajax_wbss_login_settings', array( __CLASS__, 'wbss_save' ) );
	}

	public static function wbss_assets( $screen ) {
		if ( is_multisite() || ! in_array( $screen, array( 'profile.php', 'user-edit.php', 'toplevel_page_botsentry-security' ), true ) ) {
			return;
		}
		wp_enqueue_script( 'wbss-login', BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-login.js', array(), BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/js/wbss-login.js' ), true );
		wp_localize_script(
			'wbss-login',
			'wbssLogin',
			array(
				'nonce'   => wp_create_nonce( 'wbss_login_settings' ),
				'probe'   => current_user_can( 'manage_options' ) ? wp_create_nonce( 'wbss_probe' ) : '',
				'error'   => __( 'Could not save. Reload and try again.', 'webfydev-botsentry-security' ),
				'blocked' => __( 'Route not verified. Check for a conflicting page, redirect or cache. The login address was not changed.', 'webfydev-botsentry-security' ),
				'working' => __( 'Checking…', 'webfydev-botsentry-security' ),
			)
		);
	}

	private static function wbss_error( $message = '', $status = 400 ) {
		wp_send_json_error( $message ? $message : __( 'Invalid login security request.', 'webfydev-botsentry-security' ), $status );
	}

	private static function wbss_store( $key, $value ) {
		if ( ! update_option( $key, $value, false ) && get_option( $key ) !== $value ) {
			self::wbss_error( __( 'Settings could not be saved.', 'webfydev-botsentry-security' ), 500 );
		}
	}

	public static function wbss_save() {
		if ( is_multisite() || ! isset( $_POST['nonce'] ) || ! is_string( $_POST['nonce'] ) || ! check_ajax_referer( 'wbss_login_settings', 'nonce', false ) || ! current_user_can( 'read' ) ) {
			self::wbss_error( __( 'Access denied. Reload and try again.', 'webfydev-botsentry-security' ), 403 );
		}
		nocache_headers();
		$user = wp_get_current_user();
		$task = Wbss_Two_Factor::wbss_input( 'task' );
		if ( 'sessions' === $task ) {
			if ( ! Wbss_Login_Controls::wbss_revoke() ) {
				self::wbss_error( __( 'Could not revoke sessions. Reload and check your permissions.', 'webfydev-botsentry-security' ), 403 );
			}
		} elseif ( in_array( $task, array( 'policy', 'route', 'restore', 'brute-force', 'honeypot' ), true ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				self::wbss_error( '', 403 );
			}
			if ( in_array( $task, array( 'brute-force', 'honeypot' ), true ) ) {
				$data = Wbss_Login_Controls::wbss_settings( $task );
				if ( false === $data ) {
					self::wbss_error();
				}
				self::wbss_store( 'brute-force' === $task ? Wbss_Login_Guard::BRUTE : Wbss_Login_Guard::TRAP, $data );
			} elseif ( 'policy' === $task ) {
				self::wbss_policy( $user );
			} elseif ( 'restore' === $task ) {
				self::wbss_store( Wbss_Login_Route::OPTION, '' );
			} else {
				$slug = Wbss_Two_Factor::wbss_input( 'wbss_slug' );
				if ( ! Wbss_Login_Route::wbss_supported() || ! Wbss_Login_Route::wbss_valid( $slug ) || ! wp_verify_nonce( Wbss_Two_Factor::wbss_input( 'proof' ), 'wbss_route_' . $slug ) || '1' !== Wbss_Two_Factor::wbss_input( 'ack' ) ) {
					self::wbss_error( __( 'Choose an unused login path and verify the recovery instructions.', 'webfydev-botsentry-security' ) );
				}
				self::wbss_store( Wbss_Login_Route::OPTION, $slug );
			}
		} else {
			if ( ! in_array( $task, array( 'begin', 'confirm', 'disable', 'regenerate' ), true ) || ! current_user_can( 'edit_user', $user->ID ) ) {
				self::wbss_error( '', 403 );
			}
			$limit = 'wbss_auth_attempts_' . $user->ID;
			$count = (int) get_transient( $limit );
			if ( $count >= 5 ) {
				self::wbss_error( __( 'Wait five minutes before trying again.', 'webfydev-botsentry-security' ), 429 );
			}
			$password = Wbss_Two_Factor::wbss_input( 'current' );
			if ( '' === $password || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
				set_transient( $limit, $count + 1, 300 );
				self::wbss_error( __( 'Enter your current WordPress password.', 'webfydev-botsentry-security' ) );
			}
			delete_transient( $limit );
			if ( 'disable' === $task && Wbss_Two_Factor::wbss_deadline( $user ) ) {
				self::wbss_error( __( 'Your role requires two-factor authentication.', 'webfydev-botsentry-security' ) );
			}
			$result = 'begin' === $task ? Wbss_Two_Factor::wbss_begin( $user->ID ) : Wbss_Two_Factor::wbss_verify( $user->ID, Wbss_Two_Factor::wbss_input( 'code' ), $task );
			if ( ! $result ) {
				self::wbss_error( __( 'Check the code and try a fresh one. Setup expires after 10 minutes. After five failed attempts wait five minutes.', 'webfydev-botsentry-security' ) );
			}
			if ( 'begin' === $task ) {
				wp_send_json_success( array( 'key' => $result ) );
			}
			if ( is_array( $result ) ) {
				wp_send_json_success( array( 'codes' => $result ) );
			}
		}
		wp_send_json_success( array( 'saved' => true ) );
	}

	private static function wbss_policy( $user ) {
		$roles = isset( $_POST['roles'] ) ? wp_unslash( $_POST['roles'] ) : array();
		$days  = Wbss_Two_Factor::wbss_input( 'days' );
		if ( ! is_array( $roles ) || ! in_array( $days, array( '7', '14', '30' ), true ) || '1' !== Wbss_Two_Factor::wbss_input( 'policy_form' ) ) {
			self::wbss_error();
		}
		foreach ( $roles as $role ) {
			if ( ! is_string( $role ) || ! isset( wp_roles()->roles[ $role ] ) || sanitize_key( $role ) !== $role ) {
				self::wbss_error();
			}
		}
		$factor = get_user_meta( $user->ID, Wbss_Two_Factor::META, true );
		if ( $roles && ( empty( $factor['codes'] ) || ! Wbss_Two_Factor::wbss_available() || '1' !== Wbss_Two_Factor::wbss_input( 'ack' ) ) ) {
			self::wbss_error( __( 'Enroll your own account first and confirm that you saved your recovery codes.', 'webfydev-botsentry-security' ) );
		}
		$old = get_option( Wbss_Two_Factor::POLICY, array() );
		self::wbss_store(
			Wbss_Two_Factor::POLICY,
			array(
				'roles'    => array_values( array_unique( $roles ) ),
				'days'     => (int) $days,
				'revision' => empty( $old['roles'] ) ? wp_generate_uuid4() : $old['revision'],
			)
		);
	}

	public static function wbss_account() {
		$id     = get_current_user_id();
		$factor = get_user_meta( $id, Wbss_Two_Factor::META, true );
		?>
		<section id="wbss-factor" class="wbss-login-box">
			<h2><?php esc_html_e( 'Two-Factor Authentication', 'webfydev-botsentry-security' ); ?></h2>
			<p><?php echo esc_html( $factor ? sprintf( __( 'Enabled for your account. Unused recovery codes: %d.', 'webfydev-botsentry-security' ), count( $factor['codes'] ) ) : __( 'Not enabled. Connect a time-based authenticator app to protect your password sign-ins. Setup signs out your other sessions. Use HTTPS and keep your recovery codes offline.', 'webfydev-botsentry-security' ) ); ?></p>
			<?php if ( ! Wbss_Two_Factor::wbss_available() ) : ?>
				<p><?php esc_html_e( 'Sodium encryption is unavailable. New setup is disabled. Existing users can use recovery codes.', 'webfydev-botsentry-security' ); ?></p>
			<?php endif; ?>
			<?php if ( $factor || Wbss_Two_Factor::wbss_available() ) : ?>
			<div data-wbss-controls>
				<p><label><?php esc_html_e( 'Current WordPress password', 'webfydev-botsentry-security' ); ?><br><input type="password" autocomplete="current-password" data-current></label></p>
				<p data-setup hidden><?php esc_html_e( 'Add this private key manually in your authenticator. Choose time-based, SHA-1, 6 digits, 30 seconds. Enter the first code within 10 minutes.', 'webfydev-botsentry-security' ); ?><br><code dir="ltr"></code></p>
				<p data-code-row <?php echo $factor ? '' : 'hidden'; ?>><label><?php echo esc_html( $factor ? __( 'Fresh authenticator or recovery code', 'webfydev-botsentry-security' ) : __( 'First six-digit code', 'webfydev-botsentry-security' ) ); ?><br><input type="text" maxlength="20" autocomplete="one-time-code" data-code></label></p>
				<?php if ( $factor ) : ?>
					<button type="button" class="button" data-wbss-task="regenerate"><?php esc_html_e( 'Replace recovery codes', 'webfydev-botsentry-security' ); ?></button>
					<button type="button" class="button" data-wbss-task="disable"><?php esc_html_e( 'Disable 2FA', 'webfydev-botsentry-security' ); ?></button>
				<?php else : ?>
					<button type="button" class="button button-primary" data-wbss-task="begin"><?php esc_html_e( 'Set up authenticator', 'webfydev-botsentry-security' ); ?></button>
					<button type="button" class="button button-primary" data-wbss-task="confirm" hidden><?php esc_html_e( 'Verify and enable 2FA', 'webfydev-botsentry-security' ); ?></button>
				<?php endif; ?>
			</div>
			<div data-recovery hidden><strong><?php esc_html_e( '2FA enabled. Save these one-time recovery codes now. They will not be displayed again. Previous codes no longer work.', 'webfydev-botsentry-security' ); ?></strong><pre dir="ltr"></pre><button type="button" class="button button-primary" data-wbss-task="done"><?php esc_html_e( 'I saved my codes', 'webfydev-botsentry-security' ); ?></button></div>
			<p role="status"></p>
			<?php endif; ?>
		</section>
		<?php
	}

	public static function wbss_templates() {
		if ( is_multisite() ) {
			foreach ( array( '2fa', 'custom-url', 'brute-force', 'honeypot', 'sessions' ) as $tab ) {
				echo '<template id="wbss-login-' . esc_attr( $tab ) . '"><p class="bs-panel">' . esc_html__( 'Disabled on multisite to preserve network sign-in and shared user accounts.', 'webfydev-botsentry-security' ) . '</p></template>';
			}
			return;
		}
		Wbss_Login_Controls::wbss_templates();
		$policy = get_option( Wbss_Two_Factor::POLICY, array() );
		$slug   = get_option( Wbss_Login_Route::OPTION, '' );
		?>
		<template id="wbss-login-2fa">
			<div class="bs-panel bs-feature-card">
				<?php self::wbss_account(); ?>
				<form class="wbss-login-box" data-wbss-form="policy">
					<h2><?php esc_html_e( 'Require 2FA by role', 'webfydev-botsentry-security' ); ?></h2>
					<p><?php esc_html_e( 'Enroll first. Selected users get a grace period from their first password login or admin visit. After it ends, unenrolled users cannot sign in with a password. Clear all roles to remove this requirement.', 'webfydev-botsentry-security' ); ?></p>
					<input type="hidden" name="policy_form" value="1">
					<?php foreach ( wp_roles()->get_names() as $key => $name ) : ?>
						<label><input type="checkbox" name="roles[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $policy['roles'] ?? array(), true ) ); ?>> <?php echo esc_html( translate_user_role( $name ) ); ?></label>
					<?php endforeach; ?>
					<p><label><?php esc_html_e( 'Grace period for new enrollments (days)', 'webfydev-botsentry-security' ); ?> <select name="days">
					<?php foreach ( array( 7, 14, 30 ) as $days ) : ?>
						<option <?php selected( $days, $policy['days'] ?? 7 ); ?>><?php echo esc_html( $days ); ?></option>
					<?php endforeach; ?>
					</select></label></p>
					<p><label><input type="checkbox" name="ack" value="1"> <?php esc_html_e( 'I saved my recovery codes and have server access for emergency recovery.', 'webfydev-botsentry-security' ); ?></label></p>
					<p><?php esc_html_e( 'Emergency recovery: deactivate this plugin from the server, or remove the role requirement with WP-CLI:', 'webfydev-botsentry-security' ); ?> <code>wp option delete wbss_factor_policy</code></p>
					<button class="button button-primary"><?php esc_html_e( 'Save role policy', 'webfydev-botsentry-security' ); ?></button>
					<p role="status"></p>
				</form>
			</div>
		</template>
		<template id="wbss-login-custom-url">
			<section class="bs-panel bs-feature-card wbss-login-box">
				<h2><?php esc_html_e( 'Custom Login URL', 'webfydev-botsentry-security' ); ?></h2>
				<p><?php esc_html_e( 'An extra layer of obscurity, not a replacement for strong passwords or 2FA. Exclude the login path from all page caches. Test in a private window before signing out.', 'webfydev-botsentry-security' ); ?></p>
				<p><?php esc_html_e( 'Current login:', 'webfydev-botsentry-security' ); ?> <code><?php echo esc_html( wp_login_url() ); ?></code></p>
				<p><?php esc_html_e( 'To restore wp-login.php, temporarily rename this plugin folder on the server or run:', 'webfydev-botsentry-security' ); ?> <code>wp option delete wbss_login_slug</code></p>
				<?php if ( Wbss_Login_Route::wbss_supported() ) : ?>
					<form data-wbss-form="route" data-home="<?php echo esc_url( home_url( '/' ) ); ?>">
						<label class="bs-login-url-label"><?php esc_html_e( 'Unused slug (3–60 lowercase letters, digits or hyphens, start with a letter)', 'webfydev-botsentry-security' ); ?><input type="text" name="wbss_slug" pattern="[a-z][a-z0-9\-]{2,59}" maxlength="60" required placeholder="member-access" autocomplete="off"></label>
						<p class="bs-url-preview"><output aria-live="polite"></output></p>
						<p><label><input type="checkbox" name="ack" value="1" required> <?php esc_html_e( 'I have saved the new address and know how to restore access.', 'webfydev-botsentry-security' ); ?></label></p>
						<button class="button button-primary"><?php esc_html_e( 'Verify and enable URL', 'webfydev-botsentry-security' ); ?></button>
						<p role="status"></p>
					</form>
				<?php else : ?>
					<p><?php esc_html_e( 'Requires a single site, matching Home and Site URLs and pretty permalinks. Routing stays disabled on unsupported configurations.', 'webfydev-botsentry-security' ); ?></p>
				<?php endif; ?>
				<?php if ( $slug ) : ?>
					<form data-wbss-form="restore"><button class="button"><?php esc_html_e( 'Restore wp-login.php', 'webfydev-botsentry-security' ); ?></button><p role="status"></p></form>
				<?php endif; ?>
			</section>
		</template>
		<?php
	}
}
