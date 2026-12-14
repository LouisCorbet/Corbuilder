<?php
/* php tests/3.4.0/regression.php /absolute/path/to/unpacked/corbuilder */
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message, $file, $line ) { throw new RuntimeException( "$message at $file:$line" ); } );
$theme = $argv[1];
define( 'ABSPATH', '/' );
define( 'CORBUILDER_VERSION', '3.4.0' );
function __( $s, $d = '' ) { return $s; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function apply_filters( $name, $value, ...$args ) { return $value; }
function get_template_directory() { global $theme; return $theme; }
function get_stylesheet_directory() { return get_template_directory(); }
function get_template_directory_uri() { return 'https://example.test/theme'; }
function get_stylesheet_directory_uri() { return get_template_directory_uri(); }
function get_queried_object_id() { return 42; }
function get_theme_mod( $k, $default = '' ) { return $default; }
function get_option( $k, $default = false ) { return $default; }
function get_pages( $args = array() ) { return array(); }
function get_posts( $args ) { return array(); }
function get_terms( $args ) { return array(); }
function get_post_meta( $pid, $key, $single = false ) { return 'download' === $key ? 'https://example.test/file.pdf' : ''; }
function is_customize_preview() { return false; }
function current_user_can( $cap ) { return true; }
function wp_parse_args( $v, $default = array() ) { return array_merge( $default, is_array( $v ) ? $v : array() ); }
function wp_json_encode( $v, $flags = 0 ) { return json_encode( $v, $flags ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $s ) ); }
function sanitize_title( $s ) { return sanitize_key( str_replace( ' ', '-', $s ) ); }
function sanitize_html_class( $s ) { return sanitize_key( $s ); }
function sanitize_text_field( $s ) { return trim( strip_tags( $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( $s ) ); }
function sanitize_hex_color( $s ) { return preg_match( '/^#[0-9a-f]{6}$/i', $s ) ? $s : ''; }
function wp_kses( $s, $allowed ) { return $s; }
function wp_kses_post( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) { return esc_attr( $s ); }
function esc_url( $s ) { return esc_attr( $s ); }
function esc_url_raw( $s ) { return $s; }
function esc_attr__( $s, $d = '' ) { return esc_attr( $s ); }
function esc_html__( $s, $d = '' ) { return esc_html( $s ); }
function absint( $v ) { return abs( (int) $v ); }
function is_wp_error( $v ) { return false; }
function is_email( $s ) { return false; }
function wp_enqueue_script( ...$args ) {}
function wp_get_attachment_image( $id, $size, $icon = false, $attr = array() ) { return '<img src="placeholder.svg" data-id="' . $id . '" data-size="' . $size . '" class="' . ( $attr['class'] ?? '' ) . '" alt="">'; }
function wp_get_attachment_url( $id ) { return 'https://example.test/media/' . $id; }
function wpautop( $s ) { return '<p>' . $s . '</p>'; }
function wp_generate_password( ...$args ) { return 'random'; }
function get_the_title( $id = null ) { return 'Page'; }
function do_shortcode( $html ) { return $html; }
function do_blocks( $html ) { return $html; }
class TestDB { function get_col( $q ) { return array(); } function prepare( $q, ...$args ) { return $q; } function esc_like( $q ) { return $q; } public $postmeta = 'postmeta'; public $posts = 'posts'; }
$wpdb = new TestDB();
foreach ( array( 'helpers', 'modules', 'buttons', 'cards', 'sections', 'headings', 'panels', 'editor-role', 'transfer', 'post-sections', 'customizer' ) as $file ) { if ( 'sections' === $file && is_file( $theme . '/inc/heading-style.php' ) ) { require_once $theme . '/inc/typography.php'; require_once $theme . '/inc/heading-style.php'; } if ( 'sections' === $file && is_file( $theme . '/inc/image-motion.php' ) ) { require_once $theme . '/inc/image-motion.php'; } if ( 'sections' === $file && is_file( $theme . '/inc/textures.php' ) ) { require_once $theme . '/inc/textures.php'; } require $theme . '/inc/' . $file . '.php'; }
$checks = 0;
function check( $condition, $label ) { global $checks; if ( ! $condition ) { throw new RuntimeException( 'FAIL: ' . $label ); } $checks++; }
function button( $label ) { return array_merge( corbuilder_button_default(), array( 'label' => $label, 'url' => 'https://example.test/' ) ); }
// H3 under a shared H2, irrespective of card wrapper divs; no edits to scripts or code samples.
$single = corbuilder_normalize_h3( '<h2>Title</h2><h3 class="section__subtitle" id="sub">Solo <em>title</em></h3>' );
check( false !== strpos( $single, '<p class="section__subtitle corbuilder-h3" id="sub"' ), 'single H3 becomes p, attributes retained' );
check( false !== strpos( $single, 'Solo <em>title</em></p>' ), 'inline markup retained' );
$pair = corbuilder_normalize_h3( '<h2>Cards</h2><div><h3>A</h3></div><div><h3>B</h3></div><h2>Next</h2><h3>C</h3>' );
check( 2 === substr_count( $pair, '<h3' ) && 1 === substr_count( $pair, '<p ' ), 'two sibling H3 remain headings, next group independent' );
$raw = '<script>const html="<h3>Fake</h3>";</script><!-- <h3>Hidden</h3> --><pre><h3>Code</h3></pre>';
check( corbuilder_normalize_h3( $raw ) === $raw, 'scripts, comments and pre untouched' );
check( false !== strpos( corbuilder_normalize_h3( '<h3 title="x > y" class=custom>Test</h3>' ), 'class="custom corbuilder-h3"' ), 'quoted angle bracket and unquoted classes' );
// Four legacy buttons, metadata source, icon, variant and alignment survive.
$legacy = array( 'button' => button( 'A' ), 'button2' => button( 'B' ), 'end_button' => button( 'C' ), 'end_button2' => button( 'D' ), 'text_align' => 'right', 'end_button_align' => 'left', 'button_source' => 'meta:download' );
$converted = corbuilder_migrate_section_buttons( $legacy );
check( 2 === count( $converted['before_buttons'] ) && 2 === count( $converted['after_buttons'] ), 'all four legacy buttons migrated' );
check( 'meta:download' === $converted['before_buttons'][0]['source'] && $converted['before_buttons'][1]['secondary'], 'source and secondary style retained' );
check( 'right' === $converted['before_buttons_align'] && 'left' === $converted['after_buttons_align'], 'alignment retained' );
check( corbuilder_migrate_section_buttons( $converted ) === $converted, 'migration idempotent' );
check( array() === corbuilder_migrate_section_buttons( array_merge( $legacy, array( 'before_buttons' => array() ) ) )['before_buttons'], 'cleared lists do not resurrect legacy buttons' );
$registry = corbuilder_get_sections();
foreach ( $registry as $type => $def ) { check( isset( $def['fields']['before_buttons'], $def['fields']['after_buttons'] ) && ! isset( $def['fields']['button'] ), 'two lists for ' . $type ); }
$rows = array();for ( $i = 1; $i <= 5; $i++ ) { $rows[] = array( 'button' => button( 'Button ' . $i ) ); }
$clean = corbuilder_sanitize_sections_for( json_encode( array( array( 'id' => 'a', 'type' => 'cards', 'data' => array( 'before_buttons' => $rows ) ) ) ), 'page' );
$clean = json_decode( $clean, true )[0]['data'];
check( 5 === count( $clean['before_buttons'] ), 'five buttons survive server sanitization' );
check( false !== strpos( corbuilder_section_buttons_html( $converted, 'before', false, 42 ), 'https://example.test/file.pdf' ), 'custom-field URL resolved per row' );
$empty_source = array( 'before_buttons' => array( array( 'button' => array( 'label' => 'X', 'url' => '' ), 'source' => 'meta:missing' ) ) );
check( '' === corbuilder_section_buttons_html( $empty_source, 'before', false, 42 ), 'missing dynamic URL without fallback stays hidden' );
$legacy_json = json_encode( array( array( 'type' => 'hero', 'id' => 'legacy', 'data' => $legacy ) ) );
check( 2 === count( json_decode( corbuilder_migrate_sections_json( $legacy_json ), true )[0]['data']['before_buttons'] ), 'Customizer JSON migrated' );
// Icons in nested lists remap in site import.
$row = array( 'button' => array_merge( button( 'Icon' ), array( 'icon_media' => 7 ) ) );
$json = json_encode( array( array( 'type' => 'cards', 'data' => array( 'before_buttons' => array( $row ) ) ) ) );
$remapped = json_decode( corbuilder_transfer_remap_sections( $json, array( 'media' => array( 7 => 70 ) ), array() ), true );
check( 70 === $remapped[0]['data']['before_buttons'][0]['button']['icon_media'], 'button icon IDs remap at import' );
// Restricted editor keeps original styles and list length when list editing disabled.
$old = $clean; $old['before_buttons'][0]['button']['variant'] = 'outline';
$new = $old; $new['before_buttons'][0]['button']['variant'] = 'solid'; $new['before_buttons'][0]['button']['label'] = 'Changed'; $new['before_buttons'][] = array( 'button' => button( 'Extra' ) );
$restricted = corbuilder_merge_editable( $registry['cards']['fields'], $old, $new, false );
check( 5 === count( $restricted['before_buttons'] ) && 'outline' === $restricted['before_buttons'][0]['button']['variant'] && 'Changed' === $restricted['before_buttons'][0]['button']['label'], 'restricted editor cannot change button style or count' );
function entry( $type, $id, $data ) { global $registry; return array( 'item' => array( 'type' => $type, 'id' => $id, 'data' => $data ), 'def' => $registry[$type], 'data' => corbuilder_section_data( $registry[$type], $data ) ); }
function render( $entries ) { ob_start();corbuilder_render_entries( $entries, 42, 'page' );return ob_get_clean(); }
$first = entry( 'paragraph', 'first', array( 'title' => 'First', 'text' => 'Content', 'bg_image' => 7, 'bg_mode' => 'gradient', 'divider' => 'wave', 'before_buttons' => $rows, 'after_buttons' => array( array( 'button' => button( 'After' ) ) ) ) );
$second = entry( 'paragraph', 'second', array( 'title' => 'Second', 'text' => 'Content 2', 'merge_previous_bg' => true, 'bg_image' => 8, 'divider' => 'curve' ) );
$third = entry( 'paragraph', 'third', array( 'title' => 'Third', 'merge_previous_bg' => true ) );
$merged = render( array( $first, $second, $third ) );
check( 1 === substr_count( $merged, 'section-group' ) && 1 === substr_count( $merged, 'class="section__bgimg' ), 'three merged sections use one shared image' );
check( false === strpos( $merged, 'has-divider--wave' ) && false === strpos( $merged, 'has-divider--curve' ), 'internal dividers removed' );
check( false !== strpos( $merged, 'id="section-first"' ) && false !== strpos( $merged, 'id="section-second"' ) && false !== strpos( $merged, 'id="section-third"' ), 'individual anchors preserved' );
check( 1 === substr_count( $merged, '>Button 5<' ) && 1 === substr_count( $merged, '>After<' ), 'before and after lists rendered once' );
$second['data']['merge_previous_bg'] = false;
$separate = render( array( $first, $second ) );
check( false === strpos( $separate, 'section-group' ) && 2 === substr_count( $separate, 'class="section__bgimg' ), 'disabling merge restores separate backgrounds' );
$first['data']['merge_previous_bg'] = true;
check( false === strpos( render( array( $first ) ), 'section-group' ), 'merge ignored on first section' );
foreach ( array( 'top', 'bottom' ) as $side ) {
	$html = render( array( entry( 'single', $side, array( 'title' => 'Image', 'image' => 3, 'image_side' => $side ) ) ) );
	check( false !== strpos( $html, 'single__grid--' . $side ) && false !== strpos( $html, 'data-size="full"' ), 'image ' . $side . ' full-size layout' );
}
$panel = array( 'side' => 'right', 'width' => 25, 'look' => array( 'classes' => array( 'has-bg-image', 'is-light-text' ), 'vars' => '--sec-overlay:rgba(0,0,0,.5);', 'image' => '<img class="section__bgimg" src="placeholder.svg" alt="">' ), 'head' => '<h2>Agenda</h2>', 'html' => '<p>Event</p>' );
ob_start();corbuilder_panel_open( $panel );echo '<div style="height:1800px">Main</div>';corbuilder_panel_close( $panel );$panel_html = ob_get_clean();
check( (bool) preg_match( '/<aside[^>]*class="side-panel has-bg-image is-light-text"[^>]*style="--sec-overlay:/', $panel_html ), 'panel background belongs to whole aside' );
$fixture = '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><link rel="stylesheet" href="style.css"><h1>Tests</h1>' . $merged . $panel_html . '<h2>Solo group</h2><h3 id="solo" class="section__subtitle">Solo</h3>';
foreach ( array( 'top', 'bottom' ) as $side ) { $fixture .= render( array( entry( 'single', $side, array( 'title' => 'Image ' . $side, 'image' => 3, 'image_side' => $side ) ) ) ); }
$fixture .= '<div id="dynamic"><h2>Dynamic group</h2><h3 id="dynamic-one" class="card__title">One</h3></div><script src="headings.js"></script><script src="panel.js"></script>';
if ( isset( $argv[2] ) ) {
 file_put_contents( $argv[2] . '/fixture.html', corbuilder_normalize_h3( $fixture ) );
 file_put_contents( $argv[2] . '/schema.json', wp_json_encode( corbuilder_js_schema() ) );
}
echo "PASS: $checks regression checks\n";
