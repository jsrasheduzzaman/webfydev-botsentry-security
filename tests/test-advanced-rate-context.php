<?php
define( 'ABSPATH', __DIR__ );
define( 'REST_REQUEST', false );

$test_home = 'https://example.test/subsite/';

function sanitize_text_field( $value ) {
	return trim( strip_tags( $value ) );
}
function wp_unslash( $value ) {
	return $value;
}
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}
function home_url() {
	global $test_home;
	return $test_home;
}
function rest_get_url_prefix() {
	return 'wp-json';
}
function trailingslashit( $value ) {
	return rtrim( $value, '/' ) . '/';
}
function is_user_logged_in() {
	return false;
}

require_once dirname( __DIR__ ) . '/includes/Request/class-wbss-traffic-control-enforcement.php';

function context_expect( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$method = new ReflectionMethod( 'Wbss_Traffic_Control_Enforcement', 'get_request_context' );
$method->setAccessible( true );

$_SERVER['REQUEST_URI'] = '/subsite/wp-json/wp/v2/posts';
$GLOBALS['pagenow'] = 'index.php';
$context = $method->invoke( null );
context_expect( 'rest' === $context['route_group'] && $context['safe_endpoint'], 'REST requests under a WordPress subdirectory should be protected.' );

$_SERVER['REQUEST_URI'] = '/subsite/private/%2e%2e/payment/callback?token=private';
$context = $method->invoke( null );
context_expect( $context['request_path'] === '/payment/callback' && $context['safe_endpoint'], 'Encoded traversal segments should normalize before protected-route checks.' );

$_SERVER['REQUEST_URI'] = '/subsite/wp-login.php';
$GLOBALS['pagenow'] = 'wp-login.php';
$context = $method->invoke( null );
context_expect( 'login' === $context['route_group'] && $context['safe_endpoint'], 'Login requests should be safe by default.' );

$_SERVER['REQUEST_URI'] = '/subsite/private-signin';
$GLOBALS['pagenow'] = 'wp-login.php';
$context = $method->invoke( null );
context_expect( 'login' === $context['route_group'] && $context['safe_endpoint'], 'Free Custom Login URL requests should use the login rate profile.' );

$_SERVER['REQUEST_URI'] = '/subsite/search';
$GLOBALS['pagenow'] = 'index.php';
$_GET['s'] = 'example';
$context = $method->invoke( null );
context_expect( 'search' === $context['route_group'] && ! $context['safe_endpoint'], 'Search requests should be classified separately from protected routes.' );

echo "Advanced rate-limit request context tests passed.\n";
