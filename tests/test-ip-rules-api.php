<?php
define( 'ABSPATH', __DIR__ );

$test_options = array();
$test_rule_id = 0;

function get_option( $name, $default = false ) {
	global $test_options;
	return isset( $test_options[ $name ] ) ? $test_options[ $name ] : $default;
}

function update_option( $name, $value ) {
	global $test_options;
	$test_options[ $name ] = $value;
	return true;
}

function sanitize_text_field( $value ) {
	return trim( strip_tags( $value ) );
}

function sanitize_textarea_field( $value ) {
	return trim( strip_tags( $value ) );
}

function wp_generate_password( $length ) {
	global $test_rule_id;
	++$test_rule_id;
	return str_pad( (string) $test_rule_id, $length, 'a', STR_PAD_LEFT );
}

function expect( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

require_once dirname( __DIR__ ) . '/includes/Policies/class-wbss-ip-rules.php';

$created = time();
$added   = Wbss_Ip_Rules::add_rule( 'allow', '198.51.100.10', 'Office', $created + 3600 );
expect( ! empty( $added['success'] ), 'A valid rule should be added.' );
$rule_id = $added['rule']['id'];

$moved = Wbss_Ip_Rules::update_rule( 'allow', $rule_id, 'block', '203.0.113.20', 'Changed', $created + 7200 );
expect( ! empty( $moved['success'] ), 'An existing rule should move between action lists.' );
expect( empty( Wbss_Ip_Rules::get_rules( 'allow', true ) ), 'The old action list should no longer contain the rule.' );
$blocked = Wbss_Ip_Rules::get_rules( 'block', true );
expect( 1 === count( $blocked ) && $blocked[0]['id'] === $rule_id, 'The updated rule should preserve its ID.' );
expect( $blocked[0]['created'] === $added['rule']['created'], 'The updated rule should preserve its creation time.' );
expect( $blocked[0]['ip'] === '203.0.113.20' && $blocked[0]['note'] === 'Changed', 'The updated address and note should be stored.' );
expect( $blocked[0]['expires'] === $created + 7200, 'The updated expiry should be stored.' );

$other = Wbss_Ip_Rules::add_rule( 'block', '192.0.2.50', 'Other' );
expect( ! empty( $other['success'] ), 'A different active rule should be added.' );
$duplicate = Wbss_Ip_Rules::update_rule( 'block', $rule_id, 'block', '192.0.2.50', 'Conflict' );
expect( empty( $duplicate['success'] ) && 'duplicate_ip' === $duplicate['error'], 'An update must reject a duplicate active address.' );

$invalid_expiry = Wbss_Ip_Rules::update_rule( 'block', $rule_id, 'allow', '203.0.113.20', 'Invalid', time() - 1 );
expect( empty( $invalid_expiry['success'] ) && 'invalid_expiration' === $invalid_expiry['error'], 'An update must reject an expired timestamp.' );

$permanent = Wbss_Ip_Rules::update_rule( 'block', $rule_id, 'allow', '203.0.113.20', 'Trusted', 0 );
expect( ! empty( $permanent['success'] ), 'An update should support a permanent allow rule.' );
$permanent_rules = Wbss_Ip_Rules::get_rules( 'allow' );
expect( ! isset( $permanent_rules[0]['expires'] ), 'A permanent rule should not retain its previous expiry.' );

$test_options['wbss_ip_block_list'][] = array(
	'id'      => 'wbss_ip_bbbbbbbbbbbb',
	'ip'      => '192.0.2.100',
	'note'    => 'Expired',
	'created' => time() - 3600,
	'expires' => time() - 1,
);
$renewed = Wbss_Ip_Rules::update_rule( 'block', 'wbss_ip_bbbbbbbbbbbb', 'allow', '192.0.2.100', 'Renewed', time() + 3600 );
expect( ! empty( $renewed['success'] ), 'An expired rule should be editable when given a new future expiry.' );
expect( '192.0.2.100' === $renewed['rule']['ip'] && $renewed['rule']['expires'] > time(), 'Renewing an expired rule should reactivate it with the selected expiry.' );

echo "IP rule API update tests passed.\n";
