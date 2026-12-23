<?php
/** Regression: a URL sent as JSON must contain &, not HTML entities. */
require __DIR__ . '/../3.17.0/permissions.php';
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg( $args, $url ) { return $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . http_build_query( $args, '', '&' ); }
function wp_create_nonce( $action ) { return 'token-for-' . $action; }
function esc_url( $url ) { return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8', false ); }
// Simulate core's HTML-escaped wp_nonce_url() return to expose the 3.17.0 bug.
function wp_nonce_url( $url, $action ) { return htmlspecialchars( add_query_arg( array( '_wpnonce' => wp_create_nonce( $action ) ), $url ), ENT_QUOTES, 'UTF-8', false ); }
$url = corbuilder_html_export_url( 42 );
parse_str( parse_url( $url, PHP_URL_QUERY ), $query );
expect( ( $query['action'] ?? '' ) === 'corbuilder_html_export', 'Action survives URL transport' );
expect( ( $query['post'] ?? '' ) === '42', 'Page ID survives URL transport' );
expect( ( $query['_wpnonce'] ?? '' ) === wp_create_nonce( 'corbuilder_html_export_42' ), 'Nonce survives JSON/DOM transport without entity encoding' );
expect( strpos( $url, '&amp;' ) === false, 'Raw URLs are not HTML encoded' );
$roundtrip = json_decode( json_encode( array( 'htmlExport' => $url ) ), true );
expect( $roundtrip['htmlExport'] === $url, 'JSON preserves the raw URL' );
$row = corbuilder_html_export_row_action( array(), $post );
expect( strpos( $row['corbuilder_html_export'], '&amp;_wpnonce=' ) !== false, 'WordPress HTML action escapes the raw URL at output' );
expect( strpos( $row['corbuilder_html_export'], '&amp;amp;' ) === false, 'HTML action not double encoded' );
if ( isset( $argv[2] ) ) {
 file_put_contents( $argv[2], json_encode( array( 'url' => $url, 'row' => $row['corbuilder_html_export'] ) ) );
}
echo "7 URL transport assertions passed\n";
