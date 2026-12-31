<?php
if ( 'cli' !== PHP_SAPI || '1' !== getenv( 'WBSS_ISOLATED_TEST' ) || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$expect = static function ( $result, $message ) {
	if ( ! $result ) {
		throw new RuntimeException( $message );
	}
};
$expect( WP_DEBUG && ! Wbss_Malware_Scanner::is_scan_running(), 'Requires fresh isolated WordPress with debugging enabled.' );
$external = getenv( 'WBSS_EXTERNAL_MEDIA' );
if ( $external ) {
	add_filter(
		'upload_dir',
		static function ( $upload ) use ( $external ) {
			$upload['basedir'] = $external;
			return $upload;
		}
	);
}
$uploads = wp_get_upload_dir();
$expect( wp_mkdir_p( $uploads['basedir'] ), 'Upload directory' );
$file = trailingslashit( $uploads['basedir'] ) . 'wbss-' . wp_generate_uuid4() . '.php';
$link = $file . '-link.php';
$expect( false !== file_put_contents( $file, '<?php return;' ), 'Inert fixture' );
try {
	Wbss_Malware_Scanner::ensure_table();
	$map = array( 'index.php' => md5_file( getcwd() . '/index.php' ) );
	set_transient(
		Wbss_Malware_Scanner::CHECKSUM_TRANSIENT,
		array(
			'version' => get_bloginfo( 'version' ),
			'locale'  => get_locale(),
			'map'     => $map,
		),
		300
	);
	$state = Wbss_Malware_Scanner::start_scan();
	$paths = get_option( Wbss_Malware_Scanner::FILES_OPTION );
	$expect( ! empty( $state['total'] ) && ! $state['truncated'], 'Full enumeration' );
	$expect( count( $paths ) === count( array_unique( $paths ) ), 'No duplicate paths' );
	foreach ( array( '/index.php', '/wp-includes/version.php', '/wp-admin/index.php' ) as $key ) {
		$expect( in_array( $key, $paths, true ), 'Core path ' . $key );
		Wbss_Malware_Scanner::scan_file( $key, $checked, $verified );
		$expect( $checked && ( '/index.php' !== $key || $verified ), 'Core lookup ' . $key );
	}
	$expected = $external ? '/@uploads/' : '/wp-content/uploads/';
	$path     = $expected . basename( $file );
	$expect( in_array( $path, $paths, true ), 'Upload prefix' );
	$plugin = $external ? '/@plugins/' : '/wp-content/plugins/';
	$expect( in_array( $plugin . plugin_basename( BOTSENTRY_PLUGIN_FILE ), $paths, true ), 'Plugin path' );
	$theme = $external ? '/@content/themes/' : '/wp-content/themes/';
	$expect( in_array( $theme . 'twentytwentyfive/functions.php', $paths, true ), 'Theme path' );
	$found = Wbss_Malware_Scanner::scan_file( $path, $checked );
	$expect( $checked && 'location' === $found[0]['category'], 'PHP upload flagged' );
	$expect( symlink( $file, $link ), 'Link fixture' );
	foreach ( array( $path . '-link.php', '/../../index.php', '/outside/file.php', '/@content/../index.php', '/php://input.php' ) as $bad ) {
		Wbss_Malware_Scanner::scan_file( $bad, $checked );
		$expect( ! $checked, 'Rejected ' . $bad );
	}
	do {
		$batch = Wbss_Malware_Scanner::run_batch();
		$expect( is_array( $batch ), 'Scan batch' );
	} while ( ! $batch['done'] );
	$rows = Wbss_Malware_Scanner::get_findings();
	$key  = array_search( $path, wp_list_pluck( $rows, 'file_path' ), true );
	$expect( false !== $key && is_array( Wbss_Malware_Scanner::rescan_finding( $rows[ $key ]['id'] ) ), 'Stored finding rescan' );
	$preview = Wbss_Robots_Txt_Integration::get_preview();
	$expect( false !== strpos( $preview['output'], wp_parse_url( admin_url( 'admin-ajax.php' ), PHP_URL_PATH ) ), 'Robots AJAX path' );
	$expect( ! Wbss_Login_Route::wbss_valid( 'wp-admin' ), 'Reserved route' );
	echo 'Scan and rescan passed: ' . count( $paths ) . " paths, prefix $expected\n";
} finally {
	if ( is_link( $link ) ) {
		unlink( $link );
	}
	unlink( $file );
	delete_transient( Wbss_Malware_Scanner::CHECKSUM_TRANSIENT );
}
