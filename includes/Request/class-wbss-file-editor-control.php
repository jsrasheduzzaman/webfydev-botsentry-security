<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_File_Editor_Control {

	public static function init() {
		if ( self::is_disallowed_by_plugin() ) {
			add_filter( 'map_meta_cap', array( __CLASS__, 'wbss_editor_caps' ), PHP_INT_MAX, 2 );
		}
	}

	public static function wbss_editor_caps( $caps, $cap ) {
		if ( in_array( $cap, array( 'edit_files', 'edit_plugins', 'edit_themes' ), true ) ) {
			return array( 'do_not_allow' );
		}
		return $caps;
	}

	public static function is_disallowed_by_constant() {
		return defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
	}

	public static function is_disallowed_by_plugin() {
		$settings = Wbss_Hardening_Settings::get_file_editor_settings();
		return ! self::is_disallowed_by_constant() && ! empty( $settings['enabled'] );
	}
}
