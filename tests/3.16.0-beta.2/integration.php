<?php
/** Usage: php integration.php /path/to/disposable/wordpress/wp-load.php [--scale] */
require $argv[1];
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
wp_set_current_user( 1 );
$count = 0;
function ok( $value, $message ) { global $count; $count++; if ( ! $value ) { throw new RuntimeException( 'FAIL: ' . $message ); } }
function call_api( $op, $data = array(), $method = 'POST', $expected = 200 ) {
	$r = new WP_REST_Request( $method, '/corbuilder/v1/manager/' . $op );
	if ( 'GET' === $method ) { $r->set_query_params( $data ); }
	else { $r->set_header( 'Content-Type', 'application/json' ); $r->set_body( wp_json_encode( $data ) ); }
	$res = rest_do_request( $r );
	if ( $res->get_status() !== $expected ) { throw new RuntimeException( $op . ': expected ' . $expected . ', got ' . $res->get_status() . ': ' . wp_json_encode( $res->get_data() ) ); }
	return $res->get_data();
}
function job( $sid, $mode, $ids = array() ) {
	$j = call_api( 'job-start', array( 'series' => $sid, 'mode' => $mode, 'ids' => $ids ) );
	$i = 0;
	while ( ! in_array( $j['phase'], array( 'finished', 'cancelled' ), true ) ) {
		if ( ++$i > 1500 ) { throw new RuntimeException( 'Unfinished job' ); }
		$j = call_api( 'job-step', array( 'series' => $sid, 'token' => $j['token'] ) );
	}
	return $j;
}
wp_set_current_user( 0 ); call_api( 'overview', array(), 'GET', 401 );
wp_set_current_user( 1 ); call_api( 'create-page', array(), 'GET', 405 );
$config = array( 'variables' => array(
	array( 'key' => 'ville', 'label' => 'Ville', 'type' => 'text', 'required' => true, 'default' => '' ),
	array( 'key' => 'ville_slug', 'label' => 'Slug', 'type' => 'slug', 'required' => true, 'default' => '' ),
	array( 'key' => 'intro', 'label' => 'Intro', 'type' => 'richtext', 'required' => false, 'default' => '' ),
	array( 'key' => 'photo', 'label' => 'Photo', 'type' => 'image', 'required' => false, 'default' => 0 ),
), 'title' => 'Rencontres à {{ville}}', 'path' => '/sorties-{{ville_slug}}/', 'seo_title' => 'Club {{ville}}', 'description' => 'Sorties à {{ville}}', 'noindex' => false );
$prefix = 'test-' . strtolower( wp_generate_password( 6, false ) );
$s = call_api( 'save-series', array( 'name' => $prefix, 'config' => $config ) ); $sid = $s['id'];
ok( 'cb_series' === get_post_type( $sid ), 'private model record' );
$bad = $config; $bad['variables'][] = $bad['variables'][0];
call_api( 'save-series', array( 'series' => $sid, 'name' => 'bad', 'revision' => $s['revision'], 'config' => $bad ), 'POST', 400 );
call_api( 'save-series', array( 'series' => $sid, 'name' => 'bad', 'revision' => 'stale', 'config' => $config ), 'POST', 409 );
$sections = wp_json_encode( array(
	array( 'id' => 'main', 'type' => 'paragraph', 'data' => array( 'title' => '{{ville}}', 'text' => '<p>Bonjour {{ville}}. {{intro}}</p>', 'after_buttons' => array( array( 'button' => array( 'label' => '{{ville}}', 'url' => '/contact-{{ville_slug}}/' ) ) ) ) ),
	array( 'id' => 'conditional', 'type' => 'paragraph', 'data' => array( 'title' => 'Locale', 'text' => '{{intro}}', 'series_visible_if' => 'intro' ) ),
	array( 'id' => 'image', 'type' => 'single', 'data' => array( 'image' => '{{photo}}', 'title' => 'Photo {{ville}}' ) ),
) );
$clean = corbuilder_series_sanitize_template( $sections );
ok( '{{photo}}' === json_decode( $clean, true )[2]['data']['image'], 'image variable preserved in template' );
set_theme_mod( corbuilder_series_key( $sid ), $clean );
function rowdata( $ville, $slug, $intro = '' ) { return array( 'values' => array( 'ville' => $ville, 'ville_slug' => $slug, 'intro' => $intro, 'photo' => 0 ), 'overrides' => array() ); }
$r1 = call_api( 'save-row', array( 'series' => $sid, 'key' => 'lyon', 'data' => rowdata( 'Lyon', $prefix . '-lyon', '<b>Local</b><script>alert(1)</script>' ) ) );
$r2 = call_api( 'save-row', array( 'series' => $sid, 'key' => 'vienne', 'data' => rowdata( 'Vienne', $prefix . '-vienne' ) ) );
$check = job( $sid, 'check' ); ok( empty( $check['errors'] ), 'valid rows' ); ok( ! get_post_meta( $r1['id'], '_cb_page', true ), 'checking never creates public page' );
$j = job( $sid, 'publish' ); ok( 2 === $j['done'], 'publishes two rows' );
$pid1 = (int) get_post_meta( $r1['id'], '_cb_page', true ); $pid2 = (int) get_post_meta( $r2['id'], '_cb_page', true );
ok( 'publish' === get_post_status( $pid1 ), 'real published WP page' );
ok( false !== strpos( get_permalink( $pid1 ), '/sorties-' . $prefix . '-lyon/' ), 'individual permalink' );
ok( 'Club Lyon' === corbuilder_seo_settings( $pid1 )['title'], 'resolved SEO' );
ok( ! in_array( $pid1, array_map( fn( $p ) => $p->ID, corbuilder_get_pages() ), true ), 'generated pages excluded from sections list' );
$items = corbuilder_get_page_sections( $pid1 ); ok( 'Lyon' === $items[0]['data']['title'], 'resolved shared sections' );
ok( false === strpos( $items[0]['data']['text'], '<script>' ), 'richtext sanitized' );
ok( false !== strpos( $items[0]['data']['after_buttons'][0]['button']['url'], '/contact-' . $prefix . '-lyon/' ), 'nested button URL variables' );
ok( count( corbuilder_get_page_sections( $pid2 ) ) < count( $items ), 'empty condition hides section' );
$changed = str_replace( 'Bonjour', 'Bienvenue', $clean ); set_theme_mod( corbuilder_series_key( $sid ), $changed );
ok( false !== strpos( corbuilder_get_page_sections( $pid1 )[0]['data']['text'], 'Bonjour' ), 'model work copy does not affect public pages' );
$j = job( $sid, 'apply' ); ok( 'publish' === get_post_status( $pid1 ), 'apply preserves publish status' );
ok( false !== strpos( corbuilder_get_page_sections( $pid1 )[0]['data']['text'], 'Bienvenue' ), 'applying shares new template' );
ok( $pid1 === (int) get_post_meta( $r1['id'], '_cb_page', true ), 'repeated generation keeps page ID' );
$info = call_api( 'rows', array( 'series' => $sid ), 'GET' );
$rr = $info['rows'][0]; $newdata = $rr['data']; $newdata['values']['ville_slug'] = $prefix . '-nouvelle';
call_api( 'save-row', array( 'series' => $sid, 'id' => $rr['id'], 'key' => 'ignored-rename', 'revision' => $rr['revision'], 'data' => $newdata ) );
call_api( 'save-row', array( 'series' => $sid, 'id' => $rr['id'], 'revision' => $rr['revision'], 'data' => $newdata ), 'POST', 409 );
ok( false !== strpos( get_permalink( $pid1 ), '-lyon/' ), 'saving row keeps old public URL' );
job( $sid, 'apply', array( $r1['id'] ) );
ok( get_post_meta( $pid1, '_cb_old_path', true ) === 'sorties-' . $prefix . '-lyon', 'old path recorded for 301' );
ok( false !== strpos( get_permalink( $pid1 ), '-nouvelle/' ), 'new path applied' );
$dup = call_api( 'save-row', array( 'series' => $sid, 'key' => 'duplicate', 'data' => rowdata( 'Doublon', $prefix . '-vienne' ) ) );
$j = job( $sid, 'check' ); ok( count( $j['errors'] ) >= 1, 'duplicate of existing path flagged' );
call_api( 'trash-row', array( 'series' => $sid, 'id' => $dup['id'] ) );
$missing = call_api( 'save-row', array( 'series' => $sid, 'key' => 'missing', 'data' => rowdata( '', '' ) ) );
$j = job( $sid, 'publish', array( $missing['id'] ) ); ok( 1 === count( $j['errors'] ) && 0 === $j['done'], 'required values prevent publication' );
call_api( 'trash-row', array( 'series' => $sid, 'id' => $missing['id'] ) );
$csv = "id;ville;ville_slug;intro\r\nlyon;Lyon CSV;{$prefix}-csv;\"Texte; avec séparateur\"\r\n";
$import = call_api( 'import-preview', array( 'series' => $sid, 'csv' => $csv, 'delimiter' => ';', 'mapping' => array() ) );
ok( 1 === $import['count'], 'CSV quoted separator preview' );
$step = call_api( 'import-step', array( 'series' => $sid, 'token' => $import['token'] ) ); ok( $step['finished'], 'CSV imported' );
$step = call_api( 'import-step', array( 'series' => $sid, 'token' => $import['token'] ) ); ok( $step['finished'], 'CSV resume idempotent' );
ok( 2 === (int) corbuilder_series_rows( $sid )->found_posts, 'CSV updates id without duplicating and preserves absent rows' );
ok( 'Lyon CSV' === corbuilder_series_data( get_post( $r1['id'] ) )['values']['ville'], 'CSV update data' );
call_api( 'import-preview', array( 'series' => $sid, 'csv' => "id;ville\nx;Lyon\nx;Paris", 'delimiter' => ';' ), 'POST', 400 );
call_api( 'import-preview', array( 'series' => $sid, 'csv' => "ville\nLyon", 'delimiter' => ';' ), 'POST', 400 );
$j = call_api( 'job-start', array( 'series' => $sid, 'mode' => 'apply' ) );
call_api( 'save-row', array( 'series' => $sid, 'data' => rowdata( 'Blocked', 'blocked' ) ), 'POST', 409 );
call_api( 'job-cancel', array( 'series' => $sid ) );
$exp = call_api( 'export-series', array( 'series' => $sid ) );
$imported = call_api( 'import-series', array( 'data' => $exp ) );
while ( empty( $imported['finished'] ) ) { $progress = call_api( 'import-step', array( 'series' => $imported['id'], 'token' => $imported['token'] ) ); if ( $progress['finished'] ) { break; } }
ok( 2 === (int) corbuilder_series_rows( $imported['id'] )->found_posts, 'portable series import' );
ok( 'lyon' === corbuilder_series_rows( $imported['id'] )->posts[0]->post_name, 'same stable key allowed in distinct series' );
$replacement = $exp; $replacement['name'] = 'Updated JSON'; $replacement['rows'] = array_slice( $replacement['rows'], 0, 1 );
$replace = call_api( 'import-series', array( 'series' => $imported['id'], 'revision' => corbuilder_series_revision( $imported['id'] ), 'data' => $replacement ) );
call_api( 'import-step', array( 'series' => $replace['id'], 'token' => $replace['token'] ) );
ok( $replace['id'] === $imported['id'], 'JSON update keeps ensemble ID' );
ok( 2 === (int) corbuilder_series_rows( $replace['id'] )->found_posts, 'JSON update preserves absent rows' );

$page = call_api( 'create-page', array( 'title' => $prefix . ' indépendante', 'slug' => $prefix . '-independante', 'source' => $pid1 ) );
ok( 'draft' === get_post_status( $page['id'] ), 'independent page is draft' );
ok( ! get_post_meta( $page['id'], '_cb_series', true ), 'copy is independent' );
ok( ! empty( corbuilder_get_page_sections( $page['id'] ) ), 'sections copied from generated page resolved' );
call_api( 'create-page', array( 'title' => 'Conflict', 'slug' => 'sorties-' . $prefix . '-vienne' ), 'POST', 400 );
$before = get_permalink( $pid2 ); call_api( 'detach', array( 'series' => $sid, 'id' => $r2['id'] ) );
ok( $before === get_permalink( $pid2 ), 'detach preserves URL' );
ok( ! get_post_meta( $pid2, '_cb_series', true ), 'detached no longer linked' );
ok( in_array( $pid2, array_map( fn( $p ) => $p->ID, corbuilder_get_pages() ), true ), 'detached returns to normal sections list' );
// Filtering, unpublished duplicates and malformed inputs.
$filtered = call_api( 'rows', array( 'series' => $sid, 'status' => 'publish' ), 'GET' );
ok( 1 === $filtered['total'], 'status filter returns published rows only' );
call_api( 'save-row', array( 'series' => $sid, 'data' => 'invalid' ), 'POST', 400 );
$badconfig = $config; $badconfig['variables'] = array( 'invalid' );
call_api( 'save-series', array( 'name' => 'invalid', 'config' => $badconfig ), 'POST', 400 );
$collisionA = call_api( 'save-row', array( 'series' => $sid, 'key' => 'collision-a', 'data' => rowdata( 'Collision A', $prefix . '-collision' ) ) );
$collisionB = call_api( 'save-row', array( 'series' => $sid, 'key' => 'collision-b', 'data' => rowdata( 'Collision B', $prefix . '-collision' ) ) );
$collisions = job( $sid, 'check', array( $collisionA['id'], $collisionB['id'] ) );
ok( 2 === count( $collisions['errors'] ), 'two unpublished duplicate URLs both blocked' );
call_api( 'trash-row', array( 'series' => $sid, 'id' => $collisionA['id'] ) );
call_api( 'trash-row', array( 'series' => $sid, 'id' => $collisionB['id'] ) );
// Nested routes and unsafe URL checks.
ok( 'rhone/lyon' === corbuilder_series_path( '/rhone/lyon/' ), 'nested path supported' );
foreach ( array( '/wp-admin/x/', 'https://other.test/x', '/foo?x=1', '/foo/{{missing}}/', '/../x/', '/foo//bar/' ) as $badpath ) { ok( is_wp_error( corbuilder_series_path( $badpath ) ), 'reject unsafe path ' . $badpath ); }
// Preview reads draft values; public page stays separate.
$preview = corbuilder_series_preview_url( $sid, $r1['id'] ); parse_str( wp_parse_url( $preview, PHP_URL_QUERY ), $query ); $_GET = $query;
$previewid = (int) get_post_meta( $sid, '_cb_preview_page', true );
ok( 'Lyon CSV' === corbuilder_get_page_sections( $previewid )[0]['data']['title'], 'preview uses draft row values' );
ok( corbuilder_seo_settings( $previewid )['noindex'], 'preview noindex' );
$_GET = array();
// Scale uses 1,000 real generated WordPress pages, a single model, and resumable jobs.
if ( in_array( '--scale', $argv, true ) ) {
	$scaleconfig = $config; $scaleconfig['path'] = '/scale-{{ville_slug}}/';
	$scale = call_api( 'save-series', array( 'name' => 'Scale ' . $prefix, 'config' => $scaleconfig ) )['id'];
	set_theme_mod( corbuilder_series_key( $scale ), $clean );
	for ( $i = 0; $i < 1000; $i++ ) { corbuilder_series_save_row( $scale, array( 'key' => 'city-' . $i, 'data' => rowdata( 'Ville ' . $i, $prefix . '-' . $i ) ) ); }
	$start = microtime( true ); $scalejob = job( $scale, 'publish' );
	ok( 1000 === $scalejob['done'] && empty( $scalejob['errors'] ), '1,000 real pages generated' );
	$visible = corbuilder_get_pages(); ok( count( $visible ) < 1000, '1,000 pages absent from sections list' );
	$rows = call_api( 'rows', array( 'series' => $scale, 'page' => 40 ), 'GET' ); ok( 25 === count( $rows['rows'] ) && 1000 === $rows['total'], 'last page of pagination' );
	echo 'Scale: ' . round( microtime( true ) - $start, 2 ) . "s, 1000 pages\n";
}
echo "OK: {$count} integration checks\n";
