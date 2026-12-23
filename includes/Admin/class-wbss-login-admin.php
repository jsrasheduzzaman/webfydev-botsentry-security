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
		wp_enqueue_style( 'wbss-login', BOTSENTRY_PLUGIN_URL . 'assets/css/wbss-login.css', array(), BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/css/wbss-login.css' ) );
		wp_enqueue_script( 'wbss-qr', BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-qr.js', array(), BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/js/wbss-qr.js' ), true );
		wp_enqueue_script( 'wbss-login', BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-login.js', array( 'wbss-qr' ), BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/js/wbss-login.js' ), true );
		wp_localize_script(
			'wbss-login',
			'wbssLogin',
			array(
				'nonce'   => wp_create_nonce( 'wbss_login_settings' ),
				'probe'   => current_user_can( 'manage_options' ) ? wp_create_nonce( 'wbss_probe' ) : '',
				'error'   => __( 'Could not save. Reload and try again.', 'webfydev-botsentry-security' ),
				'blocked' => __( 'Route not verified. Check for a conflicting page, redirect or cache. The login address was not changed.', 'webfydev-botsentry-security' ),
				'copied'  => __( 'Copied. Keep this information private.', 'webfydev-botsentry-security' ),
				'manual'  => __( 'Copy the selected text manually.', 'webfydev-botsentry-security' ),
				'saved'   => __( 'Changes saved.', 'webfydev-botsentry-security' ),
				'stale'   => __( 'Changes saved, but the panel could not refresh. Reload before making more changes.', 'webfydev-botsentry-security' ),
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

	private static function wbss_current_password_valid( $fields, $user ) {
		if ( ! isset( $fields['current'] ) || ! is_string( $fields['current'] ) ) {
			return false;
		}
		$password = wp_unslash( $fields['current'] );
		return '' !== $password && strlen( $password ) <= 4096 && wp_check_password( $password, $user->user_pass, $user->ID );
	}

	public static function wbss_save() {
		if ( is_multisite() || ! isset( $_POST['nonce'] ) || ! is_string( $_POST['nonce'] ) || ! check_ajax_referer( 'wbss_login_settings', 'nonce', false ) || ! current_user_can( 'read' ) ) {
			self::wbss_error( __( 'Access denied. Reload and try again.', 'webfydev-botsentry-security' ), 403 );
		}
		nocache_headers();
		$user = wp_get_current_user();
		$task = Wbss_Two_Factor::wbss_input( $_POST, 'task' );
		if ( 'refresh' === $task ) {
			$panel = Wbss_Two_Factor::wbss_input( $_POST, 'panel' );
			if ( 'dashboard' === $panel && current_user_can( 'manage_options' ) ) {
				ob_start();
				self::wbss_templates();
			} elseif ( 'factor' === $panel && current_user_can( 'edit_user', $user->ID ) ) {
				ob_start();
				self::wbss_account();
			} elseif ( 'sessions' === $panel ) {
				$target = Wbss_Two_Factor::wbss_input( $_POST, 'target' );
				if ( ! preg_match( '/^[1-9][0-9]*$/D', $target ) || (string) (int) $target !== $target || ! current_user_can( 'edit_user', (int) $target ) || ( (int) $target !== (int) $user->ID && ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_users' ) ) ) ) {
					self::wbss_error( '', 403 );
				}
				$account = get_userdata( (int) $target );
				if ( ! $account ) {
					self::wbss_error();
				}
				ob_start();
				Wbss_Login_Controls::wbss_sessions( $account );
			} else {
				self::wbss_error( '', 403 );
			}
			wp_send_json_success( ob_get_clean() );
		}
		if ( 'sessions' === $task ) {
			if ( ! Wbss_Login_Controls::wbss_revoke( $_POST ) ) {
				self::wbss_error( __( 'Could not revoke sessions. Reload and check your permissions.', 'webfydev-botsentry-security' ), 403 );
			}
		} elseif ( in_array( $task, array( 'policy', 'route', 'restore', 'brute-force', 'honeypot' ), true ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				self::wbss_error( '', 403 );
			}
			if ( in_array( $task, array( 'brute-force', 'honeypot' ), true ) ) {
				$data = Wbss_Login_Controls::wbss_settings( $task, $_POST );
				if ( false === $data ) {
					self::wbss_error();
				}
				self::wbss_store( 'brute-force' === $task ? Wbss_Login_Guard::BRUTE : Wbss_Login_Guard::TRAP, $data );
			} elseif ( 'policy' === $task ) {
				if ( isset( $_POST['roles'] ) && ! is_array( $_POST['roles'] ) ) {
					self::wbss_error();
				}
				$roles = isset( $_POST['roles'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['roles'] ) ) : array();
				if ( isset( $_POST['roles'] ) && $roles !== $_POST['roles'] ) {
					self::wbss_error();
				}
				self::wbss_policy( $user, $roles, $_POST );
			} elseif ( 'restore' === $task ) {
				self::wbss_store( Wbss_Login_Route::OPTION, '' );
			} else {
				$slug = Wbss_Two_Factor::wbss_input( $_POST, 'wbss_slug' );
				if ( ! Wbss_Login_Route::wbss_supported() || ! Wbss_Login_Route::wbss_valid( $slug ) || ! wp_verify_nonce( Wbss_Two_Factor::wbss_input( $_POST, 'proof' ), 'wbss_route_' . $slug ) || '1' !== Wbss_Two_Factor::wbss_input( $_POST, 'ack' ) ) {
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
			if ( ! self::wbss_current_password_valid( $_POST, $user ) ) {
				set_transient( $limit, $count + 1, 300 );
				self::wbss_error( __( 'Enter your current WordPress password.', 'webfydev-botsentry-security' ) );
			}
			delete_transient( $limit );
			if ( 'disable' === $task && Wbss_Two_Factor::wbss_deadline( $user ) ) {
				self::wbss_error( __( 'Your role requires two-factor authentication.', 'webfydev-botsentry-security' ) );
			}
			$result = 'begin' === $task ? Wbss_Two_Factor::wbss_begin( $user->ID ) : Wbss_Two_Factor::wbss_verify( $user->ID, Wbss_Two_Factor::wbss_input( $_POST, 'code' ), $task );
			if ( ! $result ) {
				self::wbss_error( __( 'Check the code and try a fresh one. Setup expires after 10 minutes. After five failed attempts wait five minutes.', 'webfydev-botsentry-security' ) );
			}
			if ( 'begin' === $task ) {
				$account = $user->user_login . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
				if ( strlen( rawurlencode( $account ) ) > 50 ) {
					$account = 'User-' . $user->ID . '-' . substr( hash( 'sha256', home_url() ), 0, 8 );
				}
				wp_send_json_success(
					array(
						'key'     => $result,
						'account' => $account,
					)
				);
			}
			if ( is_array( $result ) ) {
				wp_send_json_success( array( 'codes' => $result ) );
			}
		}
		wp_send_json_success( array( 'saved' => true ) );
	}

	private static function wbss_policy( $user, $roles, $fields ) {
		$days  = Wbss_Two_Factor::wbss_input( $fields, 'days' );
		if ( ! is_array( $roles ) || ! in_array( $days, array( '7', '14', '30' ), true ) || '1' !== Wbss_Two_Factor::wbss_input( $fields, 'policy_form' ) ) {
			self::wbss_error();
		}
		foreach ( $roles as $role ) {
			if ( ! is_string( $role ) || ! isset( wp_roles()->roles[ $role ] ) || sanitize_key( $role ) !== $role ) {
				self::wbss_error();
			}
		}
		$factor = get_user_meta( $user->ID, Wbss_Two_Factor::META, true );
		if ( $roles && ( empty( $factor['codes'] ) || ! Wbss_Two_Factor::wbss_available() || '1' !== Wbss_Two_Factor::wbss_input( $fields, 'ack' ) ) ) {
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
		$user     = wp_get_current_user();
		$factor   = get_user_meta( $user->ID, Wbss_Two_Factor::META, true );
		$policy   = get_option( Wbss_Two_Factor::POLICY, array() );
		$required = array_intersect( $user->roles, $policy['roles'] ?? array() );
		?>
		<section id="wbss-factor" class="bs-panel wbss-login-box">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Two-Factor Authentication', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Protect your account with a second sign-in step using an authenticator app.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span data-factor-state class="wbss-pill <?php echo $factor ? 'is-on' : ''; ?>"><?php echo esc_html( $factor ? __( 'Enabled', 'webfydev-botsentry-security' ) : __( 'Off', 'webfydev-botsentry-security' ) ); ?></span>
			</div>
			<?php if ( ! Wbss_Two_Factor::wbss_available() ) : ?>
				<p class="wbss-note"><?php esc_html_e( 'Encryption unavailable. New setup is disabled. Existing users can sign in with recovery codes.', 'webfydev-botsentry-security' ); ?></p>
			<?php endif; ?>
			<?php if ( $factor || Wbss_Two_Factor::wbss_available() ) : ?>
			<div data-wbss-controls>
				<?php if ( $factor ) : ?>
					<p><?php echo esc_html( __( 'Authenticator connected. Unused recovery codes:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( count( $factor['codes'] ) ) ); ?></p>
					<?php if ( $required ) : ?>
						<p class="wbss-note"><?php esc_html_e( 'Your role requires 2FA. You can replace recovery codes, but cannot disable 2FA.', 'webfydev-botsentry-security' ); ?></p>
					<?php endif; ?>
					<p><?php esc_html_e( 'Confirm your password and one unused code to make changes.', 'webfydev-botsentry-security' ); ?></p>
				<?php endif; ?>
				<div class="wbss-identity" <?php echo $factor ? '' : 'data-first'; ?>>
					<?php if ( ! $factor ) : ?>
						<div>
							<span class="wbss-step"><?php esc_html_e( 'Step 1 of 3', 'webfydev-botsentry-security' ); ?></span>
							<strong><?php esc_html_e( 'Confirm your identity', 'webfydev-botsentry-security' ); ?></strong>
							<p><?php esc_html_e( 'Enabling 2FA signs you out of your other sessions.', 'webfydev-botsentry-security' ); ?></p>
						</div>
					<?php endif; ?>
					<label><?php esc_html_e( 'Current WordPress password', 'webfydev-botsentry-security' ); ?><input type="password" autocomplete="current-password" data-current></label>
				</div>
				<?php if ( ! $factor ) : ?>
					<div data-setup hidden>
						<div data-qr hidden>
							<canvas role="img" aria-label="<?php esc_attr_e( 'Private authenticator setup QR code', 'webfydev-botsentry-security' ); ?>"></canvas>
						</div>
						<div>
							<span class="wbss-step"><?php esc_html_e( 'Step 2 of 3', 'webfydev-botsentry-security' ); ?></span>
							<strong><?php esc_html_e( 'Connect your authenticator', 'webfydev-botsentry-security' ); ?></strong>
							<p class="wbss-scan-help"><?php esc_html_e( 'In your authenticator app, add an account and scan the QR code. Keep the QR code and setup key private.', 'webfydev-botsentry-security' ); ?></p>
							<details>
								<summary><?php esc_html_e( 'Enter a setup key manually', 'webfydev-botsentry-security' ); ?></summary>
								<p><?php esc_html_e( 'Keep this key private. Use time-based codes (SHA-1, 6 digits, 30 seconds).', 'webfydev-botsentry-security' ); ?></p>
								<code dir="ltr"></code>
								<button type="button" class="button" data-wbss-copy="code"><?php esc_html_e( 'Copy setup key', 'webfydev-botsentry-security' ); ?></button>
							</details>
						</div>
					</div>
					<p class="wbss-verify-help"><?php esc_html_e( 'Enter the code from your app within 10 minutes to enable 2FA and sign out your other sessions.', 'webfydev-botsentry-security' ); ?></p>
				<?php endif; ?>
				<p data-code-row <?php echo $factor ? '' : 'hidden'; ?>><label><?php echo esc_html( $factor ? __( 'Authenticator or recovery code', 'webfydev-botsentry-security' ) : __( 'Six-digit authenticator code', 'webfydev-botsentry-security' ) ); ?><input type="text" maxlength="<?php echo $factor ? '20' : '6'; ?>" inputmode="<?php echo $factor ? 'text' : 'numeric'; ?>" autocomplete="one-time-code" spellcheck="false" data-code></label></p>
				<div class="wbss-actions">
				<?php if ( $factor ) : ?>
					<button type="button" class="button" data-wbss-task="regenerate" data-confirm="<?php esc_attr_e( 'Replace all recovery codes? Your old codes will stop working.', 'webfydev-botsentry-security' ); ?>"><?php esc_html_e( 'Replace recovery codes', 'webfydev-botsentry-security' ); ?></button>
					<?php if ( ! $required ) : ?>
						<button type="button" class="button wbss-danger" data-wbss-task="disable" data-confirm="<?php esc_attr_e( 'Disable 2FA and remove your recovery codes? You will no longer need a code to sign in.', 'webfydev-botsentry-security' ); ?>"><?php esc_html_e( 'Disable 2FA', 'webfydev-botsentry-security' ); ?></button>
					<?php endif; ?>
				<?php else : ?>
					<button type="button" class="button button-primary" data-wbss-task="begin"><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span><?php esc_html_e( 'Set up 2FA', 'webfydev-botsentry-security' ); ?></button>
					<button type="button" class="button button-primary" data-wbss-task="confirm" hidden><?php esc_html_e( 'Verify and enable 2FA', 'webfydev-botsentry-security' ); ?></button>
					<button type="button" class="button" data-wbss-task="cancel" hidden><?php esc_html_e( 'Cancel setup', 'webfydev-botsentry-security' ); ?></button>
				<?php endif; ?>
				</div>
			</div>
			<div data-recovery hidden>
				<strong><?php echo esc_html( $factor ? __( 'New recovery codes', 'webfydev-botsentry-security' ) : __( 'Step 3 of 3 · 2FA enabled', 'webfydev-botsentry-security' ) ); ?></strong>
				<p><?php esc_html_e( 'Save these one-time codes offline. They will not appear again. Previous codes no longer work.', 'webfydev-botsentry-security' ); ?></p>
				<pre dir="ltr"></pre>
				<div class="wbss-actions">
					<button type="button" class="button" data-wbss-copy="pre"><?php esc_html_e( 'Copy codes', 'webfydev-botsentry-security' ); ?></button>
					<button type="button" class="button button-primary" data-wbss-task="done"><?php esc_html_e( 'I saved my codes', 'webfydev-botsentry-security' ); ?></button>
				</div>
			</div>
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
			<div class="wbss-factor-panels">
				<?php self::wbss_account(); ?>
				<form class="bs-panel wbss-login-box" data-wbss-form="policy">
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Require 2FA by role', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Enroll first. Selected users get a grace period from their first password login or admin visit. After it ends, unenrolled users cannot sign in with a password. Clear all roles to remove this requirement.', 'webfydev-botsentry-security' ); ?></p>
					<input type="hidden" name="policy_form" value="1">
					<div class="wbss-roles">
					<?php foreach ( wp_roles()->get_names() as $key => $name ) : ?>
						<label><input type="checkbox" name="roles[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $policy['roles'] ?? array(), true ) ); ?>> <?php echo esc_html( translate_user_role( $name ) ); ?></label>
					<?php endforeach; ?>
					</div>
					<p><label><?php esc_html_e( 'Grace period for new enrollments (days)', 'webfydev-botsentry-security' ); ?> <select name="days">
					<?php foreach ( array( 7, 14, 30 ) as $days ) : ?>
						<option <?php selected( $days, $policy['days'] ?? 7 ); ?>><?php echo esc_html( $days ); ?></option>
					<?php endforeach; ?>
					</select></label></p>
					<p><label><input type="checkbox" name="ack" value="1"> <?php esc_html_e( 'I saved my recovery codes and have server access for emergency recovery.', 'webfydev-botsentry-security' ); ?></label></p>
					<p class="wbss-note"><?php esc_html_e( 'Emergency recovery: deactivate this plugin from the server, or remove the role requirement with WP-CLI:', 'webfydev-botsentry-security' ); ?> <code>wp option delete wbss_factor_policy</code></p>
					<button class="button button-primary"><span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Save role policy', 'webfydev-botsentry-security' ); ?></button>
					<p role="status"></p>
				</form>
			</div>
		</template>
		<template id="wbss-login-custom-url">
			<section class="bs-panel bs-feature-card wbss-login-box">
				<div class="bs-inline-title">
					<h2><?php esc_html_e( 'Custom Login URL', 'webfydev-botsentry-security' ); ?></h2>
					<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
				</div>
				<p><?php esc_html_e( 'With a custom address, signed-out visitors to wp-admin or wp-login.php receive a 404. Keep 2FA enabled. Exclude the login path from all page caches. Test in a private window before signing out.', 'webfydev-botsentry-security' ); ?></p>
				<p><?php esc_html_e( 'Current login:', 'webfydev-botsentry-security' ); ?> <code><?php echo esc_html( wp_login_url() ); ?></code></p>
				<p class="wbss-note"><?php esc_html_e( 'To restore wp-login.php, temporarily rename this plugin folder on the server or run:', 'webfydev-botsentry-security' ); ?> <code>wp option delete wbss_login_slug</code></p>
				<?php if ( Wbss_Login_Route::wbss_supported() ) : ?>
					<form data-wbss-form="route" data-home="<?php echo esc_url( home_url( '/' ) ); ?>">
						<label class="bs-login-url-label"><?php esc_html_e( 'Unused slug (3–60 lowercase letters, digits or hyphens, start with a letter)', 'webfydev-botsentry-security' ); ?><input type="text" name="wbss_slug" pattern="/?[a-z][a-z0-9\-]{2,59}/?" maxlength="62" required placeholder="/custom-login" autocomplete="off"></label>
						<p class="bs-url-preview" hidden><output aria-live="polite"></output></p>
						<p><label><input type="checkbox" name="ack" value="1" required> <?php esc_html_e( 'I have saved the new address and know how to restore access.', 'webfydev-botsentry-security' ); ?></label></p>
						<button class="button button-primary"><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><?php esc_html_e( 'Verify and enable URL', 'webfydev-botsentry-security' ); ?></button>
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
