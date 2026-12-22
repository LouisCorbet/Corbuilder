<?php
/* php tests/3.4.0/regression.php /absolute/path/to/unpacked/corbuilder */
error_reporting( E_ALL );
set_error_handler( function ( $severity, $message, $file, $line ) { throw new RuntimeException( "$message at $file:$line" ); } );
$theme = $argv[1];
define( 'ABSPATH', '/' );
define( 'CORBUILDER_VERSION', '4.0.0-beta.1' );
function __( $s, $d = '' ) { return $s; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function apply_filters( $name, $value, ...$args ) { return $value; }
function get_template_directory() { global $theme; return $theme; }
function get_stylesheet_directory() { return get_template_directory(); }
function get_template_directory_uri() { return 'https://example.test/theme'; }
function get_stylesheet_directory_uri() { return get_template_directory_uri(); }
function get_queried_object_id() { return 42; }
function get_theme_mod( $k, $default = '' ) { return $GLOBALS['mods'][$k] ?? $default; }
function set_theme_mod( $k, $v ) { if (empty($GLOBALS['fail_save'])) { $GLOBALS['mods'][$k] = $v; } }
function get_option( $k, $default = false ) { return $default; }
function get_pages( $args = array() ) { return array(); }
function get_posts( $args ) { return array(); }
function get_terms( $args ) { return array(); }
function get_post_meta( $pid, $key, $single = false ) { return 'download' === $key ? 'https://example.test/file.pdf' : ''; }
function is_user_logged_in() { return false; }
function is_customize_preview() { return false; }
function current_user_can( $cap, ...$args ) { return $GLOBALS['caps'][$cap] ?? true; }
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
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function is_email( $s ) { return false; }
function wp_enqueue_script( ...$args ) { $GLOBALS['scripts'][] = $args; }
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

function get_post($id) { return $GLOBALS['posts'][$id] ?? null; }
function get_permalink($p) { return 'https://example.test/page/'.$p->ID; }
function get_preview_post_link($p) { return 'https://example.test/?preview=true&p='.$p->ID; }
function wp_enqueue_media() {}
function wp_enqueue_style(...$args) { $GLOBALS['styles'][] = $args; }
function wp_localize_script(...$args) { $GLOBALS['localized'][$args[0]] = $args; }
function admin_url($p) { return 'https://example.test/wp-admin/'.$p; }
function wp_create_nonce($action) { return 'test-nonce'; }
function register_rest_route(...$args) { $GLOBALS['routes'][] = $args; }
class WP_Error { public $code, $message, $data; function __construct($code,$message,$data=[]) { $this->code=$code; $this->message=$message; $this->data=$data; } }
class WP_REST_Response { public $data, $headers=[]; function __construct($data) { $this->data=$data; } function header($key,$value) { $this->headers[$key]=$value; } }
class TestRequest extends ArrayObject { function get_param($key) { return $this[$key] ?? null; } }
require $theme.'/inc/studio.php';
