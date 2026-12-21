<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wbss_ai_crawler_policies' );
delete_option( 'wbss_ai_crawler_providers_enabled' );
delete_option( 'wbss_ai_crawler_rules_enabled' );
delete_option( 'wbss_search_engine_policies' );
delete_option( 'wbss_search_engine_providers_enabled' );
delete_option( 'wbss_search_engine_rules_enabled' );
delete_option( 'wbss_custom_user_agent_rules' );
delete_option( 'wbss_robots_txt_settings' );
delete_option( 'wbss_rate_limiting_settings' );
delete_option( 'wbss_ip_allow_list' );
delete_option( 'wbss_ip_block_list' );
delete_option( 'wbss_rate_counter_schema' );
delete_option( 'wbss_xmlrpc_settings' );
delete_option( 'wbss_security_headers_settings' );
delete_option( 'wbss_file_editor_settings' );
delete_option( 'wbss_firewall' );
delete_option( 'wbss_brute_force' );
delete_option( 'wbss_login_honeypot' );
delete_option( 'wbss_login_slug' );
delete_option( 'wbss_factor_policy' );
delete_option( 'wbss_factor_active' );
if ( ! is_multisite() ) {
	foreach ( array( '_wbss_factor', '_wbss_factor_pending', '_wbss_factor_grace_' . get_current_blog_id() ) as $wbss_key ) {
		delete_metadata( 'user', 0, $wbss_key, '', true );
	}
}
delete_option( 'wbss_settings_general' );
delete_option( 'wbss_settings_privacy' );
delete_option( 'wbss_settings_advanced' );
delete_option( 'wbss_scan_findings_schema' );
delete_option( 'wbss_scan_state' );
delete_option( 'wbss_scan_files' );
delete_transient( 'wbss_core_checksums' );

global $wpdb;
wp_clear_scheduled_hook( 'wbss_activity_cleanup' );
wp_clear_scheduled_hook( 'wbss_activity_backlog' );
delete_option( 'wbss_activity_schema' );
delete_option( 'wbss_overview_schema' );
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'wbss_overview' ) );
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'wbss_activity_log' ) );
$wbss_rate_counters_table = $wpdb->prefix . 'wbss_rate_counters';
$wpdb->query( "DROP TABLE IF EXISTS {$wbss_rate_counters_table}" );

$wbss_scan_findings_table = $wpdb->prefix . 'wbss_scan_findings';
$wpdb->query( "DROP TABLE IF EXISTS {$wbss_scan_findings_table}" );
