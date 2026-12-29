<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Robots_Txt_Admin {

	const PARENT_SLUG = 'botsentry-security';

	const SETTINGS_GROUP = 'wbss_robots_txt';

	public function init() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_wbss_save_robots_txt', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_wbss_preview_robots_txt', array( $this, 'ajax_preview_settings' ) );
	}

	public function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			Wbss_Robots_Txt_Integration::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Wbss_Robots_Txt_Integration', 'sanitize_settings' ),
				'default'           => Wbss_Robots_Txt_Integration::get_defaults(),
			)
		);
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::PARENT_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'wbss-robots-txt',
			BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-robots-txt.js',
			array( 'botsentry-admin' ),
			BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/js/wbss-robots-txt.js' ),
			true
		);

		wp_localize_script(
			'wbss-robots-txt',
			'wbssRobotsTxt',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'messages' => array(
					'saving'       => __( 'Saving…', 'webfydev-botsentry-security' ),
					'previewing'   => __( 'Updating preview…', 'webfydev-botsentry-security' ),
					'saved'        => __( 'robots.txt settings saved.', 'webfydev-botsentry-security' ),
					'error'        => __( 'Could not update robots.txt. Please try again.', 'webfydev-botsentry-security' ),
					'resetConfirm' => __( 'Reset robots.txt integration settings to safe defaults and save?', 'webfydev-botsentry-security' ),
				),
			)
		);
	}

	public function ajax_save_settings() {
		$settings = $this->verify_ajax_and_get_settings();
		$saved    = Wbss_Robots_Txt_Integration::save_settings( $settings );
		$preview  = Wbss_Robots_Txt_Integration::get_preview( $saved );

		wp_send_json_success(
			array(
				'message'         => __( 'robots.txt settings saved.', 'webfydev-botsentry-security' ),
				'enabled'         => ! empty( $saved['enabled'] ),
				'status_label'    => ! empty( $saved['enabled'] ) ? __( 'Active', 'webfydev-botsentry-security' ) : __( 'Inactive', 'webfydev-botsentry-security' ),
				'output'          => $preview['output'],
				'directive_count' => $preview['directive_count'],
				'directive_label' => __( 'Directives:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $preview['directive_count'] ),
			)
		);
	}

	public function ajax_preview_settings() {
		$settings = $this->verify_ajax_and_get_settings();
		$preview  = Wbss_Robots_Txt_Integration::get_preview( $settings );

		wp_send_json_success(
			array(
				'message'         => __( 'Preview updated. Save to apply changes.', 'webfydev-botsentry-security' ),
				'enabled'         => ! empty( $settings['enabled'] ),
				'status_label'    => ! empty( $settings['enabled'] ) ? __( 'Active (unsaved)', 'webfydev-botsentry-security' ) : __( 'Inactive', 'webfydev-botsentry-security' ),
				'output'          => $preview['output'],
				'directive_count' => $preview['directive_count'],
				'directive_label' => __( 'Directives:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $preview['directive_count'] ),
			)
		);
	}

	private function verify_ajax_and_get_settings() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! is_string( $_POST['_wpnonce'] ) || ! check_ajax_referer( self::SETTINGS_GROUP . '-options', '_wpnonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Your session expired. Reload the page and try again.', 'webfydev-botsentry-security' ) ),
				403
			);
			exit;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to change robots.txt settings.', 'webfydev-botsentry-security' ) ),
				403
			);
			exit;
		}

		$option_page = isset( $_POST['option_page'] ) && is_string( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';
		if ( self::SETTINGS_GROUP !== $option_page ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid settings payload.', 'webfydev-botsentry-security' ) ),
				400
			);
			exit;
		}

		$raw = isset( $_POST[ Wbss_Robots_Txt_Integration::OPTION ] ) && is_array( $_POST[ Wbss_Robots_Txt_Integration::OPTION ] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST[ Wbss_Robots_Txt_Integration::OPTION ] ) )
			: array();

		foreach ( array_keys( Wbss_Robots_Txt_Integration::get_defaults() ) as $key ) {
			if ( ! isset( $raw[ $key ] ) || ! in_array( $raw[ $key ], array( '0', '1' ), true ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid settings payload.', 'webfydev-botsentry-security' ) ), 400 );
			}
		}

		return Wbss_Robots_Txt_Integration::sanitize_settings( $raw );
	}

	public function render_fragment() {
		$settings = Wbss_Robots_Txt_Integration::get_settings();
		$compat   = Wbss_Robots_Txt_Integration::get_compatibility_status();
		$preview  = Wbss_Robots_Txt_Integration::get_preview( $settings );
		?>
		<div class="bs-panel">
			<div class="bs-crawler-intro">
				<div>
					<div class="bs-inline-title">
						<h2><?php esc_html_e( 'Crawler policy & robots.txt', 'webfydev-botsentry-security' ); ?></h2>
						<span class="bs-badge bs-badge-green"><?php esc_html_e( 'Free · Live', 'webfydev-botsentry-security' ); ?></span>
					</div>
					<p><?php esc_html_e( 'Choose which crawler rules to publish in the virtual robots.txt file generated by WordPress.', 'webfydev-botsentry-security' ); ?></p>
				</div>
				<span class="bs-badge <?php echo $settings['enabled'] ? 'bs-badge-green' : 'bs-badge-neutral'; ?>" id="wbss-robots-status-badge">
					<?php echo $settings['enabled'] ? esc_html__( 'Active', 'webfydev-botsentry-security' ) : esc_html__( 'Inactive', 'webfydev-botsentry-security' ); ?>
				</span>
			</div>

			<?php if ( ! empty( $compat['physical_file'] ) ) : ?>
				<div class="bs-info-note bs-info-note-inset wbss-robots-warning">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Compatibility notice: a physical robots.txt file exists in your WordPress root directory. Most web servers serve that static file directly, bypassing WordPress robots.txt filters.', 'webfydev-botsentry-security' ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( empty( $compat['blog_public'] ) ) : ?>
				<div class="bs-info-note bs-info-note-inset wbss-robots-warning">
					<span class="dashicons dashicons-warning" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Search engine visibility is currently discouraged in WordPress Reading Settings (blog_public = 0). WordPress outputs Disallow: / for all crawlers, so BotSentry does not append extra rules.', 'webfydev-botsentry-security' ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $compat['other_filter_owners'] ) ) : ?>
				<div class="bs-info-note bs-info-note-inset">
					<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
					<span>
						<?php
						echo esc_html(
							__( 'BotSentry preserves existing directives and skips duplicate User-agent blocks. Other active robots.txt filters:', 'webfydev-botsentry-security' ) . ' ' . implode( ', ', $compat['other_filter_owners'] )
						);
						?>
					</span>
				</div>
			<?php endif; ?>

			<form method="post" action="" id="wbss-robots-txt-form">
				<input type="hidden" name="option_page" value="<?php echo esc_attr( self::SETTINGS_GROUP ); ?>">
				<?php wp_nonce_field( self::SETTINGS_GROUP . '-options' ); ?>

				<?php $this->wbss_switch( 'enabled', 'enabled', $settings, 'media-text', __( 'Enable robots.txt integration', 'webfydev-botsentry-security' ), __( 'Add directives without replacing existing rules. These instructions guide crawlers but do not block requests.', 'webfydev-botsentry-security' ) ); ?>
				<div class="wbss-robots-sources">
					<?php
					$this->wbss_switch( 'include-ai', 'include_ai', $settings, 'superhero-alt', __( 'AI crawlers', 'webfydev-botsentry-security' ), __( 'Include active AI crawler rules. Monitor rules are skipped.', 'webfydev-botsentry-security' ) );
					$this->wbss_switch( 'include-search', 'include_search', $settings, 'search', __( 'Search engines', 'webfydev-botsentry-security' ), __( 'Include search and SEO rules without blocking protected crawlers.', 'webfydev-botsentry-security' ) );
					$this->wbss_switch( 'include-custom-ua', 'include_custom_ua', $settings, 'admin-generic', __( 'Custom User-Agents', 'webfydev-botsentry-security' ), __( 'Include blocked User-Agents from your custom rules.', 'webfydev-botsentry-security' ) );
					$this->wbss_switch( 'include-allow', 'include_allow_directives', $settings, 'yes-alt', __( 'Explicit Allow directives', 'webfydev-botsentry-security' ), __( 'Add Allow: / for supported crawlers set to Allow.', 'webfydev-botsentry-security' ) );
					?>
				</div>

				<div class="bs-robots-preview">
					<div class="bs-robots-preview-head">
						<strong id="wbss-robots-preview-title"><?php esc_html_e( 'robots.txt preview', 'webfydev-botsentry-security' ); ?></strong>
						<span class="bs-badge bs-badge-neutral" id="wbss-robots-directive-count"><?php echo esc_html( __( 'Directives:', 'webfydev-botsentry-security' ) . ' ' . number_format_i18n( $preview['directive_count'] ) ); ?></span>
						<button type="button" class="bs-outline-button" id="wbss-robots-preview-btn">
							<span class="dashicons dashicons-update" aria-hidden="true"></span><?php esc_html_e( 'Refresh preview', 'webfydev-botsentry-security' ); ?>
						</button>
					</div>
					<pre id="wbss-robots-preview-code" tabindex="0" aria-labelledby="wbss-robots-preview-title"><?php echo esc_html( $preview['output'] ); ?></pre>
					<div class="wbss-robots-preview-footer">
						<span><?php esc_html_e( 'BotSentry skips existing User-agent blocks.', 'webfydev-botsentry-security' ); ?></span>
						<a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View live robots.txt', 'webfydev-botsentry-security' ); ?><span class="dashicons dashicons-external" aria-hidden="true"></span></a>
					</div>
				</div>

				<div class="wbss-preference-actions">
					<button type="submit" class="button button-primary bs-wp-button" id="wbss-robots-save">
						<span class="dashicons dashicons-saved" aria-hidden="true"></span>
						<?php esc_html_e( 'Save robots.txt settings', 'webfydev-botsentry-security' ); ?>
					</button>
					<button type="button" class="bs-outline-button" id="wbss-robots-reset-btn">
						<span class="dashicons dashicons-backup" aria-hidden="true"></span>
						<?php esc_html_e( 'Reset defaults', 'webfydev-botsentry-security' ); ?>
					</button>
					<span class="wbss-save-status" id="wbss-robots-save-status" role="status" aria-live="polite"></span>
				</div>
			</form>
		</div>
		<?php
	}

	private function wbss_switch( $id, $key, $settings, $icon, $title, $description ) {
		?>
		<label class="wbss-preference-switch">
			<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
			<span><strong><?php echo esc_html( $title ); ?></strong><small><?php echo esc_html( $description ); ?></small></span>
			<span class="bs-rule-switch">
				<input type="checkbox" role="switch" id="wbss-robots-<?php echo esc_attr( $id ); ?>" name="wbss_robots_txt_settings[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $settings[ $key ] ); ?>>
				<span class="bs-rule-switch-track" aria-hidden="true"></span>
			</span>
		</label>
		<?php
	}
}
