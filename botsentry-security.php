<?php
/**
 * Plugin Name: Webfydev BotSentry Security
 * Plugin URI:  https://webfydev.com/products/plugins/botsentry-security/
 * Description: Manage crawlers, protect logins, limit requests, scan files and review local security events in WordPress.
 * Version:     1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author:      Webfydev
 * Author URI:  https://webfydev.com/
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: webfydev-botsentry-security
 *
 * @package Webfydev\BotSentrySecurity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BOTSENTRY_VERSION', '1.0.0' );
define( 'BOTSENTRY_PLUGIN_FILE', __FILE__ );
define( 'BOTSENTRY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BOTSENTRY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

function wbss_table_exists( $table ) {
	global $wpdb;
	$cache_key = 'table_exists:' . md5( $table );
	$exists    = wp_cache_get( $cache_key, 'wbss_schema' );
	if ( false === $exists ) {
		$exists = $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		wp_cache_set( $cache_key, $exists, 'wbss_schema', HOUR_IN_SECONDS );
	}
	return $exists;
}

require_once BOTSENTRY_PLUGIN_DIR . 'includes/Catalog/class-wbss-ai-crawler-catalog.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-ai-crawler-policies.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-ai-crawler-admin.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-ai-crawler-enforcement.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Catalog/class-wbss-search-engine-catalog.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-search-engine-policies.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-search-engine-admin.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-search-engine-enforcement.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-custom-user-agent-rules.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-custom-user-agent-admin.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-custom-user-agent-enforcement.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-robots-txt-integration.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-robots-txt-admin.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-rate-limiting-settings.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-rate-limiting-counter-store.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-ip-rules.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-traffic-control-admin.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-traffic-control-enforcement.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-hardening-settings.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-xmlrpc-controls.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-security-headers.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-file-editor-control.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-hardening-admin.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Scanner/class-wbss-malware-scanner.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-malware-scanner-admin.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-settings.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-settings-admin.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Logging/class-wbss-overview.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Logging/class-wbss-activity-log.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-activity-admin.php';

require_once BOTSENTRY_PLUGIN_DIR . 'includes/Policies/class-wbss-two-factor.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-login-route.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-login-admin.php';

require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-login-guard.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-login-controls.php';

require_once BOTSENTRY_PLUGIN_DIR . 'includes/Request/class-wbss-firewall.php';
require_once BOTSENTRY_PLUGIN_DIR . 'includes/Admin/class-wbss-firewall-admin.php';

add_action( 'parse_request', array( 'Wbss_Firewall', 'wbss_inspect' ), 5 );
add_action( 'wp_ajax_wbss_firewall', array( 'Wbss_Firewall_Admin', 'wbss_save' ) );
Wbss_Login_Guard::wbss_init();
Wbss_Two_Factor::wbss_init();
Wbss_Login_Route::wbss_init();
Wbss_Login_Admin::wbss_init();
Wbss_Activity_Log::wbss_init();
add_action( 'admin_init', array( 'Wbss_Overview', 'wbss_install' ) );
add_action( Wbss_Activity_Log::CRON, array( 'Wbss_Overview', 'wbss_prune' ) );
add_action( 'wp_ajax_wbss_overview', array( 'Wbss_Overview', 'wbss_load' ) );
register_activation_hook( __FILE__, array( 'Wbss_Overview', 'wbss_install' ) );
register_activation_hook( __FILE__, array( 'Wbss_Activity_Log', 'wbss_install' ) );
register_deactivation_hook( __FILE__, array( 'Wbss_Activity_Log', 'wbss_stop' ) );
add_action( 'wp_ajax_wbss_activity', array( 'Wbss_Activity_Admin', 'wbss_handle' ) );
add_action( 'admin_post_wbss_activity_csv', array( 'Wbss_Activity_Admin', 'wbss_handle' ) );

function botsentry_register_admin_menu() {
	add_menu_page(
		__( 'BotSentry Security', 'webfydev-botsentry-security' ),
		__( 'BotSentry', 'webfydev-botsentry-security' ),
		'manage_options',
		'botsentry-security',
		'botsentry_render_admin_page',
		'dashicons-shield-alt',
		'58.7'
	);
}
add_action( 'admin_menu', 'botsentry_register_admin_menu' );

function botsentry_enqueue_admin_assets( $hook_suffix ) {
	if ( 'toplevel_page_botsentry-security' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_script( 'wbss-activity', BOTSENTRY_PLUGIN_URL . 'assets/js/wbss-activity.js', array( 'botsentry-admin' ), BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/js/wbss-activity.js' ), true );
	wp_enqueue_style(
		'botsentry-admin',
		BOTSENTRY_PLUGIN_URL . 'assets/css/admin.css',
		array(),
		BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/css/admin.css' )
	);

	wp_enqueue_script(
		'botsentry-admin',
		BOTSENTRY_PLUGIN_URL . 'assets/js/admin.js',
		array(),
		BOTSENTRY_VERSION . '.' . filemtime( BOTSENTRY_PLUGIN_DIR . 'assets/js/admin.js' ),
		true
	);
	wp_localize_script( 'botsentry-admin', 'wbssOverview', array( 'nonce' => wp_create_nonce( 'wbss_overview' ) ) );
}
add_action( 'admin_enqueue_scripts', 'botsentry_enqueue_admin_assets' );

function botsentry_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access BotSentry Security.', 'webfydev-botsentry-security' ) );
	}
	$wbss_ai_crawler_admin        = new Wbss_Ai_Crawler_Admin();
	$wbss_search_engine_admin     = new Wbss_Search_Engine_Admin();
	$wbss_custom_user_agent_admin = new Wbss_Custom_User_Agent_Admin();
	$wbss_robots_txt_admin        = new Wbss_Robots_Txt_Admin();
	$wbss_traffic_control_admin   = new Wbss_Traffic_Control_Admin();
	$wbss_hardening_admin         = new Wbss_Hardening_Admin();
	$wbss_settings_admin          = new Wbss_Settings_Admin();
	$wbss_malware_scanner_admin   = new Wbss_Malware_Scanner_Admin();
	?>
	<div class="wrap botsentry-wp-wrap">
		<?php $wbss_ai_crawler_admin->render_notices(); ?>
		<?php $wbss_search_engine_admin->render_notices(); ?>
		<?php $wbss_custom_user_agent_admin->render_notices(); ?>
		<div id="botsentry-app" class="botsentry-app" data-version="<?php echo esc_attr( BOTSENTRY_VERSION ); ?>">
			<div class="botsentry-loading" role="status">
				<span class="spinner is-active" aria-hidden="true"></span>
				<?php esc_html_e( 'Loading BotSentry…', 'webfydev-botsentry-security' ); ?>
			</div>
		</div>
		<noscript>
			<div class="notice notice-warning inline">
				<p><?php esc_html_e( 'The BotSentry dashboard requires JavaScript. Saved rules still apply.', 'webfydev-botsentry-security' ); ?></p>
			</div>
		</noscript>
		<?php Wbss_Login_Admin::wbss_templates(); ?>
		<template id="wbss-firewall-template"><?php Wbss_Firewall_Admin::wbss_render(); ?></template>
		<template id="wbss-activity-template"><?php Wbss_Activity_Admin::wbss_render(); ?></template>
		<template id="wbss-ai-crawler-template"><?php $wbss_ai_crawler_admin->render_fragment(); ?></template>
		<template id="wbss-search-engine-template"><?php $wbss_search_engine_admin->render_fragment(); ?></template>
		<template id="wbss-custom-user-agent-template"><?php $wbss_custom_user_agent_admin->render_fragment(); ?></template>
		<template id="wbss-robots-txt-template"><?php $wbss_robots_txt_admin->render_fragment(); ?></template>
		<template id="wbss-rate-limiting-template"><?php $wbss_traffic_control_admin->render_rate_limiting_fragment(); ?></template>
		<template id="wbss-ip-management-template"><?php $wbss_traffic_control_admin->render_ip_management_fragment(); ?></template>
		<template id="wbss-hardening-xmlrpc-template"><?php $wbss_hardening_admin->render_xmlrpc_fragment(); ?></template>
		<template id="wbss-hardening-headers-template"><?php $wbss_hardening_admin->render_headers_fragment(); ?></template>
		<template id="wbss-hardening-file-editor-template"><?php $wbss_hardening_admin->render_file_editor_fragment(); ?></template>
		<template id="wbss-settings-general-template"><?php $wbss_settings_admin->render_general_fragment(); ?></template>
		<template id="wbss-settings-privacy-template"><?php $wbss_settings_admin->render_privacy_fragment(); ?></template>
		<template id="wbss-settings-advanced-template"><?php $wbss_settings_admin->render_advanced_fragment(); ?></template>
		<template id="wbss-settings-tools-template"><?php $wbss_settings_admin->render_tools_fragment(); ?></template>
		<template id="wbss-malware-scanner-template"><?php $wbss_malware_scanner_admin->render_fragment(); ?></template>
	</div>
	<?php
}

$wbss_ai_crawler_admin = new Wbss_Ai_Crawler_Admin();
$wbss_ai_crawler_admin->init();
Wbss_Ai_Crawler_Enforcement::init();

$wbss_search_engine_admin = new Wbss_Search_Engine_Admin();
$wbss_search_engine_admin->init();
Wbss_Search_Engine_Enforcement::init();

$wbss_custom_user_agent_admin = new Wbss_Custom_User_Agent_Admin();
$wbss_custom_user_agent_admin->init();
Wbss_Custom_User_Agent_Enforcement::init();

$wbss_robots_txt_admin = new Wbss_Robots_Txt_Admin();
$wbss_robots_txt_admin->init();
Wbss_Robots_Txt_Integration::init();

$wbss_traffic_control_admin = new Wbss_Traffic_Control_Admin();
$wbss_traffic_control_admin->init();
Wbss_Rate_Limiting_Counter_Store::init();
Wbss_Traffic_Control_Enforcement::init();

$wbss_hardening_admin = new Wbss_Hardening_Admin();
$wbss_hardening_admin->init();
Wbss_Xmlrpc_Controls::init();
Wbss_Security_Headers::init();
Wbss_File_Editor_Control::init();

$wbss_malware_scanner_admin = new Wbss_Malware_Scanner_Admin();
$wbss_malware_scanner_admin->init();
Wbss_Malware_Scanner::init();

$wbss_settings_admin = new Wbss_Settings_Admin();
$wbss_settings_admin->init();

register_activation_hook( __FILE__, array( 'Wbss_Rate_Limiting_Counter_Store', 'ensure_table' ) );
register_activation_hook( __FILE__, array( 'Wbss_Malware_Scanner', 'ensure_table' ) );
