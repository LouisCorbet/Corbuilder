<?php
/** Focused routing regression; WordPress dependencies are simulated.
 * Usage: php routing.php /path/to/extracted/corbuilder
 */
define( 'ABSPATH', __DIR__ . '/' );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function is_admin() { return false; }
function is_preview() { return false; }
function get_option( $key ) { return '/%postname%/'; }
function get_post_status( $id ) { return 'publish'; }
function get_permalink( $id ) { return '/page-' . $id . '/'; }
function wp_safe_redirect( ...$args ) { throw new RuntimeException( 'Unexpected redirect' ); }
$queries = array();
function get_posts( $args ) {
	global $queries;
	$queries[] = $args;
	// Like WP_Meta_Query: an empty meta_value doesn't constrain the value.
	if ( '' === $args['meta_value'] ) { return array( 900 ); }
	if ( '_cb_path' === $args['meta_key'] && 'rencontres-lyon' === $args['meta_value'] ) { return array( 101 ); }
	if ( '_cb_old_path' === $args['meta_key'] && 'ancienne-ville' === $args['meta_value'] ) { return array( 101 ); }
	return array();
}
require $argv[1] . '/inc/page-series.php';
$count = 0;
function same( $expected, $actual, $message ) {
	global $count; $count++;
	if ( $expected !== $actual ) { throw new RuntimeException( $message . ': ' . var_export( $actual, true ) ); }
}
$wp = (object) array( 'request' => '' );
$front = array( 'pagename' => '', 'customize_changeset_uuid' => 'test' );
same( $front, corbuilder_series_request( $front ), 'Customizer home keeps native WordPress routing' );
same( array(), corbuilder_series_request( array() ), 'Public home keeps native WordPress routing' );
same( 0, corbuilder_series_page_at( '' ), 'Empty path has no series page' );
same( 0, corbuilder_series_page_at( '', true ), 'Empty historical path has no series page' );
same( 0, corbuilder_series_page_at( '/' ), 'Root slash has no series page' );
same( 0, corbuilder_series_page_at( '///', true ), 'Root slashes have no historical page' );
same( array(), $queries, 'Home never queries metadata with an empty value' );
corbuilder_series_redirect();
same( array(), $queries, 'Home never looks up an arbitrary redirect target' );
$wp->request = 'rencontres-lyon';
same( array( 'page_id' => 101 ), corbuilder_series_request( array() ), 'Generated page still resolves' );
same( array( 'page_id' => 900, 'preview' => 'true' ), corbuilder_series_request( array( 'page_id' => 900, 'preview' => 'true' ) ), 'Template preview keeps its explicit target' );
same( array( 'rest_route' => '/test' ), corbuilder_series_request( array( 'rest_route' => '/test' ) ), 'REST requests are untouched' );
$wp->request = 'contact';
same( array( 'pagename' => 'contact' ), corbuilder_series_request( array( 'pagename' => 'contact' ) ), 'Independent pages keep native routing' );
same( 101, corbuilder_series_page_at( 'ancienne-ville', true ), 'Historical URL lookup still works' );
same( 0, corbuilder_series_page_at( 'inconnue' ), 'Unknown paths have no series page' );
echo "PASS: $count routing assertions\n";
